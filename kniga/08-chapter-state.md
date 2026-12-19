# Глава 8. Кэш, сессии, stateless

> Соавторская версия. Замысел и решения — Rikordi; черновик, редактура и техническая правка — Алиса Клемм. Соавторство — по умолчанию для всех файлов книги.
> Перекрёстные ссылки: глава 4 (карта портов 4.4 — двери 6379, 2049, 873; «одна дверь — один хозяин»), глава 5 (ловушка 5.9), глава 6 (VIP db-пары, смена ролей — учение №6), глава 7 (roundrobin без sticky), интерлюдия 5¾ (конвейер и мудрость №6), устав п. 10.

В конце главы 7 lb-пара отвела вопрос «какой из двух узлов меня запомнил» за пределы балансировщика: sticky не вшивали, потому что сессиям предстоит жить не в nginx, а в общем хранилище. В 6.9 мы записали то же словами честности: «сессии приедут в главу 8 вместе с NFS-шарой для uploads — вторая половина обещания устава п. 10». Приехали.

## 8.1. Что осталось на web-узле

Проследим состояние «витрины» с интерлюдии по этот вечер:

- **Заказы** — в базе (гл. 6): `/var/lib/vitrina/orders.jsonl` больше не пишется, журнал архивирован, `order.php` пишет через PDO.
- **Каталог** — в базе (гл. 6): товары читаются SQL-запросом с активной базы через VIP.
- **Сессии** — PHP по умолчанию кладёт их в файлы (`/var/lib/php/sessions`) **на каждом узле отдельно**. Вот и вся оставшаяся ловушка 5.9 в новой одежде: пользователь, которого встретил web-01, «забывается», если следующий запрос отдаст web-02. Пока lb раздаёт roundrobin — это не редкий сбой, а каждый второй клик.
- **Файлы** — каталога uploads в витрине ещё нет, но он появится: карточки товаров не обязаны быть статическим массивом в коде, и когда они перестанут быть такими, картинки должны лежать не в каталоге кода.

Пункт за пунктом убираем их с web-узлов — и в конце главы `rsync --delete` из конвейера впервые перестаёт быть опасным соседом состояния.

### Сессии: обещание пролога и выбор инструмента

Пролог обещал: «сессии пользователей живут в базе — тогда веб-узлы можно держать stateless». Обещание — про **место** (не на узлах), а не про **инструмент**. Время выбрать инструмент, и выбор начнём с честного сравнения вариантов:

- **Таблица в MariaDB.** Работает: таблица `sessions` с колонкой `data`, `REPLACE INTO`, GC по таймеру. Плюс: ничего нового, транзакции и репликация уже есть. Минус: каждая страница — запись в транзакционный журнал базы; сессия — самая частая запись в системе, и это мелочь, живущая в самом драгоценном месте лабы. Время жизни сессии пришлось бы гонять планировщиком — ещё один объект на обслуживание.
- **Redis.** Сервер структуры данных в памяти: запись и чтение — микросекунды, а главное — **истечение времени жизни из коробки** (TTL): сессия умирает сама, GC не нужен. Классический инструмент именно для этой задачи.

Выбираем Redis — по назначению. Так пересмотрели первоначальный план: пролог обещал именно базу, и словом Rikordi от 19.12 план пересмотрен — инструмент меняется, обещание остаётся (состояние не на web-узлах). Пролог поправлен в этой же сборке; обоснование пересмотра — разбор выше. Если вы — читатель — хотите держать сессии в MariaDB, это честный вариант Б: ничего не сломается, только база начнёт трудиться над тем, чем ей трудиться не положено.

Метафора на главу — **гардероб**: номерок в кармане, куртка — одна, а где вас обслужили — на первом этаже или на втором — не имеет значения. В любой кассе номерок принимают.

## 8.2. Redis в Trixie: версия, история форка, честная оговорка

В Debian 13 пакет живёт в репозитории дистрибутива: **redis-server 8.0.2** (пакет тянет `redis-tools` — `redis-cli` приедет сам). Это версия из main — устав п. 6, как MariaDB и HAProxy.

Отвергнуто с указанием плюса: репозиторий packages.redis.io держит свежую линейку 8.10.x — но это чужой репозиторий с ключом в keyring, ради которого нам пришлось бы ломать правило п. 6. Плюс отвергнутого: новее. Минус: цикл жизни продукта разрывается — обновления Redis перестают приходить с дистрибутивом.

Отдельная честность — **история форка**. С версии 7.4 Redis Ltd сменила лицензию (RSAL/SSPL), Debian это отразил: в репозитории Trixie живут и Redis 8.0.2, и **Valkey 8.1.1** — форк с лицензией BSD, который кластер Linux-дистрибутивов развивает как открытую альтернативу. Признаки применимости у обоих одинаковы: протокол совместим, расширение `php8.4-redis` (6.2.0 в main) работает и с тем, и с другим. Мы берём redis-server — потому что книга и лаба живут по именам Redis, а не потому, что Valkey чем-то хуже. Если однажды Debian свернёт Redis в сторону, переезд на valkey-server останется заменой двух пакетов и одного имени службы — и это тоже запишем честно.

```bash
sudo apt install -y redis-server
redis-server --version     # ожидаем: 8.0.x
```

## 8.3. Роль redis: живёт в паре базы, а не свою пару

Redis не заводит собственный VIP и собственную пару (устав п. 15: одна ответственность — одна роль; своя пара — это ответственность роли `vip`, а не Redis). Он живёт в **паре базы**: `db_role` из инвентаря решает всё.

- `db_role: active` → Redis — мастер.
- `db_role: replica` → Redis — реплика (`replicaof` на партнёра).

Смена ролей при учении №6 — тот же коммит `host_vars`, что и для базы: одна декларация узла, три последствия (MariaDB, Redis, NFS). Вспомните 6.8: «смена роли пары — правка инвентаря». Redis лишь подчиняется той же декларации.

```yaml
# roles/redis/defaults/main.yml
---
# Декларация по карте портов (гл. 4): сессии и кэш — только для web
redis_fw_ports:
  - { port: 6379, proto: tcp, from: "10.10.20.21" }   # web-01 (карта 4.4)
  - { port: 6379, proto: tcp, from: "10.10.20.22" }   # web-02 (карта 4.4)
  - { port: 6379, proto: tcp, from: "10.10.20.31" }   # репликация: дверь партнёра (правка карты по факту главы)
  - { port: 6379, proto: tcp, from: "10.10.20.32" }   # репликация: дверь партнёра (правка карты по факту главы)

# Боевой пароль — vault (group_vars/all/vault.yml, создан на mon);
# по умолчанию пуст — песочница молекулы и локальные тесты живут без пароля
redis_requirepass: ""
```

Двери 6379 от пары базы — правка карты по факту главы, как в 6.6 с дверями VRRP: карта 4.4 держала 6379 только у db-01 (мастер), но реплика должна слышать мастера, а значит, дверь нужна у обоих. Ловушка та же, лечение то же.

```yaml
# roles/redis/tasks/main.yml
---
- name: Пакеты Redis
  ansible.builtin.apt:
    name: redis-server       # тянет redis-tools — redis-cli приедет сам
    state: present

- name: Конфиг Redis — шаблон
  ansible.builtin.template:
    src: redis.conf.j2
    dest: /etc/redis/redis.conf
    owner: root
    group: redis
    mode: "0640"             # пароль внутри — читать может только служба
  notify: Перезагрузить Redis

- name: Служба Redis работает и живёт после ребута
  ansible.builtin.systemd_service:
    name: redis-server
    state: started
    enabled: true
```

```jinja
# roles/redis/templates/redis.conf.j2
bind 0.0.0.0
port 6379
protected-mode yes

{% if redis_requirepass %}
# Пароль — из vault; masterauth — тот же ключ: реплике нужен доступ к мастеру,
# на мастере эта директива безвредна (она включается, когда узел сам реплика)
requirepass {{ redis_requirepass }}
masterauth {{ redis_requirepass }}
{% else %}
# Боевой пароль приходит из vault (гл. 8); здесь его нет — песочница молекулы
# и локальные тесты работают с protected-mode без пароля (доступ — только с узла)
{% endif %}

dir /var/lib/redis
# Персистентность: RDB-снапшоты по умолчанию. Redis хранит то, что потерять можно:
# сессия — перелогин, кэш — пересчёт. Снапшот — уступка на перезапуск, не гарантия.
loglevel notice
logfile /var/log/redis/redis-server.log

{% if db_role | default('active') == 'replica' %}
# Роль пары — из инвентаря (гл. 6): реплика догоняет партнёра
replicaof {{ vip_peer }} 6379
{% endif %}
```

```yaml
# roles/redis/handlers/main.yml
---
- name: Перезагрузить Redis
  ansible.builtin.systemd_service:
    name: redis-server
    state: restarted
```

Почему `bind 0.0.0.0` при закрытом фаерволе — тот же ответ, что в 6.10 про MariaDB: периметр — nftables, а не каждый сервис. Redis должен отвечать и с локального адреса, и с VIP `.20` (к нему и пойдут сессии), а 0.0.0.0 не превращает открытость в уязвимость, пока input-цепь держит policy drop.

Пароль в vault — второй секрет лабы (после пароля репликации из гл. 6). Новая строка в договоре секретов: **vault может быть несколько** — по группам. Файл `group_vars/all/vault.yml` (создаётся на mon, в наборе — только шифровка):

```bash
ansible-vault create inventories/dev/group_vars/all/vault.yml
```

с переменной:

```yaml
vault_redis_pass: "..."
```

Файл в группе `all` — потому что секрет нужен и web-парe (приложение предъявляет ключ Redis), и db-парe (requirepass/masterauth). Секрет один — источник один.

## 8.4. php-redis: сессии через VIP

Расширение — пакет `php8.4-redis` (6.2.0) из того же репозитория. Оно даёт PHP два инструмента: session handler (PHP сам пишет сессии в Redis) и класс `Redis` для рук (им мы воспользуемся кэшем в 8.5).

Session handler настраивается в пуле витрины — туда же, где живут уже проверенные `php_admin_value` из гл. 5:

```jinja
# roles/app/templates/php-fpm-vitrina.conf.j2 — добавления
; сессии — в Redis через VIP db-пары (гл. 8):
; смены ролей пары не меняют конфиг web — на то VIP
php_value[session.save_handler] = redis
php_value[session.save_path] = "tcp://{{ vip_db }}:6379?auth={{ vault_redis_pass }}"
```

Обратите внимание на адрес: **VIP db-пары**, а не адрес узла. Приложение не знает, кто сейчас мастер Redis, — за выбор отвечают keepalived и инвентарь, ровно как с базой в гл. 6. А следом за паролем приходят и права: в пуле теперь живёт секрет, поэтому файл пула меняет режим с `0644` на `0640` (читать его может только служба) — одна правка, о которой молчать нельзя:

```yaml
# roles/app/tasks/main.yml — режим пула ужесточён (гл. 8)
- name: Пул vitrina — шаблон
  ansible.builtin.template:
    src: php-fpm-vitrina.conf.j2
    dest: /etc/php/8.4/fpm/pool.d/vitrina.conf
    owner: root
    group: root
    mode: "0640"     # секрет Redis внутри — было 0644 (гл. 5)
  notify: Перезагрузить php-fpm
```

TTL сессии handler берёт из `session.gc_maxlifetime` (по умолчанию 1440 с) — истекание времени жизни PHP заботится само, Redis лишь держит ключ ровно столько, сколько договорено.

## 8.5. Кэш чтения: карточки товаров

Redis в главе не для сессий только. Карточка товара — самый частый запрос витрины (клики), а её источник — запрос к базе через VIP. Кэшируем чтение: один ключ на товар, TTL — **60 секунд**.

```php
<?php
// item.php — карточка товара: кэш чтения в Redis (гл. 8)
$cfg = require '/etc/vitrina/db.php';
$rc  = require '/etc/vitrina/redis.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit("Плохой товар"); }

$row = null;
try {
    $r = new Redis();
    $r->connect($rc['host'], 6379, 2);      // VIP db-пары; таймаут — 2 секунды
    if ($rc['pass'] !== '') { $r->auth($rc['pass']); }
    $hit = $r->get('item:' . $id);
    if ($hit === false) {
        $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $q = $db->prepare('SELECT id, name, price FROM items WHERE id = ?');
        $q->execute([$id]);
        $row = $q->fetch();
        if ($row) { $r->setex('item:' . $id, 60, json_encode($row)); }
    } else {
        $row = json_decode($hit, true);
    }
} catch (RedisException $e) {
    // Кэш умирает — витрина не умирает (устав п. 5): читаем из базы напрямую
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $q = $db->prepare('SELECT id, name, price FROM items WHERE id = ?');
    $q->execute([$id]);
    $row = $q->fetch();
}
if (!$row) { http_response_code(404); exit("Товар не найден"); }
header('Content-Type: text/html; charset=utf-8');
echo "<h1>" . htmlspecialchars($row['name']) . "</h1><p>{$row['price']} руб.</p>"
   . "<form method=\"post\" action=\"/order.php\"><input type=\"hidden\" name=\"item\" value=\"{$row['id']}\">"
   . "<input type=\"submit\" value=\"Купить\"></form>";
```

Конфиг для кэша — по тому же принципу «секрет вне git», что `db.php` в гл. 6:

```php
<?php
// генерируется ролью app из vault (гл. 8); в git не живёт (мудрость №6)
return [
    'host' => '{{ vip_db }}',
    'pass' => '{{ vault_redis_pass }}',
];
```

Три честных примечания к кэшу:

- **TTL 60 секунд — цена кэша.** Товар, изменённый в базе, до минуты отдаётся старым. Это не баг, а договор: кэш покупает скорость чтения за свежесть. Если понадобится мгновенная инвалидация — это отдельная история (публикация изменений — отдельная тема главы 12), а не флаг `flushall`.
- **Каталог на главной мы кэшировать не стали.** Он тоже читался бы из кэша, но одна страница — один массив товаров; смысл демо не в том, чтобы закэшировать всё, а в том, чтобы показать механизм на самом горячем месте. Хотите — добавите сами; код не спрячет.
- **Падение Redis не роняет витрину**: `RedisException` пойман, карточка читается из базы. Кэш — оптимизация, а не зависимость.

## 8.6. NFS: шара через VIP (устав п. 10)

Вторая половина обещания — файлы. Устав п. 10 описан в мастере дословно: «состояние приложения живёт в NFS-шаре на паре баз: активная — db-01, реплика — db-02; шара монтируется через VIP db-пары (10.10.20.20), а не по адресу узла — переключение пары не переопределяет ничего в конфигах web».

Куда монтируем: `/var/www/vitrina/uploads` — **внутрь каталога кода, но отдельной файловой системой**. Это решение не случайно: nginx отдаёт картинки как статику без наших стараний, а код обращается к `$document_root/uploads`, как к соседу. И это решение наложило долг на конвейер — см. 8.8.

### 8.6.1. Сервер: NFSv4-only

```yaml
# roles/nfs/defaults/main.yml
---
nfs_dir: /srv/vitrina
# Декларация по карте портов (гл. 4): шара — только web через VIP, транспорт — пара
nfs_fw_ports:
  - { port: 2049, proto: tcp, from: "10.10.20.21" }   # web-01 — через VIP .20
  - { port: 2049, proto: tcp, from: "10.10.20.22" }   # web-02 — через VIP .20
  - { port: 873,  proto: tcp, from: "10.10.20.31" }   # транспорт lsyncd/rsync внутри db-пары
  - { port: 873,  proto: tcp, from: "10.10.20.32" }
```

```yaml
# roles/nfs/tasks/main.yml
---
- name: Пакеты шары
  ansible.builtin.apt:
    name:
      - nfs-kernel-server    # NFSv4-сервер: nfs-utils 2.8.3 в Trixie
      - rsync                # и клиент, и демон (873 — транспорт lsyncd)
      - lsyncd               # догоняет реплику по inotify (2.2.3 в Trixie)
    state: present

- name: Каталог состояния — вне каталога кода
  ansible.builtin.file:
    path: "{{ nfs_dir }}"
    state: directory
    owner: www-data
    group: www-data
    mode: "0750"

- name: Экспорт — отдельным файлом, как договорились (гл. 6-стиль)
  ansible.builtin.template:
    src: vitrina.exports.j2
    dest: /etc/exports.d/vitrina.exports
    owner: root
    group: root
    mode: "0644"
  notify: Перечитать экспорты

- name: Только NFSv4 — конфиг nfsd
  ansible.builtin.copy:
    dest: /etc/nfs.conf.d/vitrina.conf
    content: |
      [nfsd]
      vers3=n
    owner: root
    group: root
    mode: "0644"
  notify: Перезагрузить nfs-server

- name: rpcbind не нужен NFSv4 — молчит и не слушает
  ansible.builtin.systemd_service:
    name: "{{ item }}"
    masked: true
  loop:
    - rpcbind.service
    - rpcbind.socket
    - rpc-statd.service

- name: Демон rsync — транспорт шары внутри пары
  ansible.builtin.template:
    src: rsyncd.conf.j2
    dest: /etc/rsyncd.conf
    owner: root
    group: root
    mode: "0644"
  notify: Перезагрузить rsync

- name: Служба rsync работает и живёт после ребута
  ansible.builtin.systemd_service:
    name: rsync
    state: started
    enabled: true

- name: lsyncd — конфиг для первичного узла
  ansible.builtin.template:
    src: lsyncd.conf.lua.j2
    dest: /etc/lsyncd/lsyncd.conf.lua
    owner: root
    group: root
    mode: "0644"
  when: nfs_export_state == 'primary'    # однонаправленный: гоняет только актив
  notify: Перезагрузить lsyncd

- name: Служба lsyncd работает и живёт после ребута
  ansible.builtin.systemd_service:
    name: lsyncd
    state: started
    enabled: true
  when: nfs_export_state == 'primary'

- name: Служба NFS работает и живёт после ребута
  ansible.builtin.systemd_service:
    name: nfs-server
    state: started
    enabled: true
  # В контейнере молекулы ядра nfsd нет (docker не пробрасывает модули) —
  # честная граница: след проверяем файлами, поведение — на живом парке
  when: ansible_virtualization_type != 'docker'
```

```jinja
# roles/nfs/templates/vitrina.exports.j2
{{ nfs_dir }} 10.10.20.21(rw,sync,no_subtree_check) 10.10.20.22(rw,sync,no_subtree_check)
```

Экспорт одинаков у обоих узлов пары — дверь следует за ролью узла, не за моментом (тот же ход, что с 3306 в гл. 6). Служит шара через VIP: web монтируют `.20`, keepalived решает, чей nfsd встанет за адресом.

```jinja
# roles/nfs/templates/rsyncd.conf.j2
uid = www-data
gid = www-data
[vitrina]
    path = {{ nfs_dir }}
    hosts allow = 10.10.20.31 10.10.20.32
    read only = false
```

```jinja
# roles/nfs/templates/lsyncd.conf.lua.j2
settings {
    logfile = "/var/log/lsyncd/lsyncd.log",
    statusFile = "/var/log/lsyncd-status.log",
    statusInterval = 10,
    insist = true,          -- партнёр может быть внизу: терпим и повторяем
}
sync {
    default.rsync,
    source = "{{ nfs_dir }}/",
    -- Транспорт — rsync-демон партнёра на 873 (карта 4.4), не ssh:
    -- демон нагляден и не путается с ssh-сессиями джамп-хоста
    target = "rsync://{{ vip_peer }}:873/vitrina",
    delay = 1,
}
```

```yaml
# roles/nfs/handlers/main.yml
---
- name: Перечитать экспорты
  ansible.builtin.command: exportfs -ra
  changed_when: true

- name: Перезагрузить nfs-server
  ansible.builtin.systemd_service:
    name: nfs-server
    state: restarted

- name: Перезагрузить rsync
  ansible.builtin.systemd_service:
    name: rsync
    state: restarted

- name: Перезагрузить lsyncd
  ansible.builtin.systemd_service:
    name: lsyncd
    state: restarted
```

Три примечания к серверу:

- **UID/GID один — совпадение, на которое нельзя полагаться.** `www-data` на обеих парах имеет один и тот же UID (33) в Debian — счастье, но не договор. Полная согласованность учёток между db- и web-парой — отдельная задача главы 11 (мы о ней помним с первого дня — не потеряем).
- **Аутентификации rsync-демона нет.** Двери 873 открыты только внутри пары (nftables), модуль принимает только адреса `.31`/`.32`. Для лабы честно; боевой вариант — пароль модуля и `secrets file` — вернёмся в главе 13 вместе с бэкапами.
- **`no_subtree_check`** — потому что шара экспортируется целиком, не поддерево; а `sync` — потому что «лаг в секунды» обещал устав п. 10, а не «лаг в минуты».

### 8.6.2. Клиент: монтирование на web-парe

Монтирование — забота роли `app` (пользователь состояния — приложение):

```yaml
# roles/app/tasks/main.yml — добавления (гл. 8)
- name: Расширение Redis для PHP
  ansible.builtin.apt:
    name: php8.4-redis      # 6.2.0 из репозитория Debian 13
    state: present
  notify: Перезагрузить php-fpm

- name: Секрет Redis — вне git, по образцу db.php
  ansible.builtin.template:
    src: redis.php.j2
    dest: /etc/vitrina/redis.php
    owner: root
    group: www-data
    mode: "0640"
  notify: Перезагрузить php-fpm

- name: Клиент NFS
  ansible.builtin.apt:
    name: nfs-common
    state: present

- name: Шара состояния — через VIP db-пары (устав п. 10)
  ansible.posix.mount:
    src: "{{ vip_db }}:/srv/vitrina"
    path: /var/www/vitrina/uploads
    fstype: nfs4
    opts: _netdev,x-systemd.automount,nofail,soft,timeo=50
    state: mounted
```

Опции монтирования — четыре осознанных решения:

- **`x-systemd.automount`** — монтирование ленивое: fstab запись есть, реальный mount происходит при первом обращении. Web-узел, проснувшийся раньше db-пары, не виснет на загрузке — это же лечит и обратный порядок включения парка.
- **`nofail`** — если шары нет, узел всё равно грузится: витрина без uploads откроется, а каталог станет орать на запросах (лояльнее, чем пустой экран).
- **`soft,timeo=50`** — при смерти NFS-сервера операции отвалятся по таймауту (5 секунд), а не повиснут навсегда (`hard` — классическая грабля: web-узел превращается в кладбище процессов, ждущих бесконечности).
- **`_netdev`** — systemd понимает: монтировать после сети, размонтировать перед её смертью.

## 8.7. Stateless web: проверка честности

Что осталось на web-узле? Код (из git) и конфиги (из репозитория Ansible). Состояния — ни байта:

- журнал заказов — в базе (гл. 6);
- сессии — в Redis (8.4);
- uploads — на шаре через VIP (8.6).

А теперь — проверка, которая делает `roundrobin` безопасным (обещание гл. 7, 7.10): пользователь, пришедший через lb, в первый клик «запомнен» одним узлом, а запоминается сессией — и его можно уложить, показав, что узел сменился, а память — нет. В `index.php` это делает одна строчка и одна строка вывода:

```php
<?php
// index.php — каталог; сессия — в Redis (гл. 8)
session_start();
$db = require __DIR__ . '/db.php';
if (!isset($_SESSION['seen_by'])) {
    $_SESSION['seen_by'] = gethostname();   // вас встретил этот узел — один раз
}
header('Content-Type: text/html; charset=utf-8');
echo "<h1>Витрина</h1><p>Вас встретил {$_SESSION['seen_by']}, "
   . "сейчас обслуживает " . gethostname() . "</p><ul>";
foreach ($db->query('SELECT id, name, price FROM items ORDER BY id') as $it) {
    echo "<li><a href=\"/item.php?id={$it['id']}\">" . htmlspecialchars($it['name'])
       . "</a> — {$it['price']} руб.</li>";
}
echo "</ul>";
```

Строки «вас встретил / облуживает» — это не украшение, а **демонстрация stateless в живую**: если второй узел отдаёт «seen_by» первого узла — сессия живёт не в его памяти. Так ловушка 5.9 гаснет окончательно: не «журнал в базе», а «вся память вне узла».

`healthz.php` тоже взрослеет: приложение дышит, слышит базу и помнит сессии:

```php
<?php
// healthz.php — здоровье: база и Redis (гл. 8)
$ok = true;
try {
    $cfg = require '/etc/vitrina/db.php';
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $ok = $ok && (bool) $db->query('SELECT 1');
} catch (PDOException $e) { $ok = false; }
try {
    $rc = require '/etc/vitrina/redis.php';
    $r = new Redis();
    $r->connect($rc['host'], 6379, 2);
    if ($rc['pass'] !== '') { $r->auth($rc['pass']); }
    $r->ping();
} catch (RedisException $e) { $ok = false; }
header('Content-Type: text/plain; charset=utf-8');
echo $ok ? "OK" : "DEGRADED";
http_response_code($ok ? 200 : 503);
```

## 8.8. Конвейер v2: ловушка `rsync --delete`

Старый конвейер интерлюдии выглядел так:

```bash
rsync -a --delete "$STAGE/" "$NODE:/var/www/vitrina/"
```

Пока весь `/var/www/vitrina` был одной файловой системой, `--delete` был безопасен: он удаляет из приёмника то, чего нет в источнике, — а в источнике и приёмнике был только код. С появлением монтирования `/var/www/vitrina/uploads` внутри приёмника ловушка щёлкнула: rsync **не знает про границы файловых систем** и, рекурсируя, зашёл бы в uploads — и почистил бы содержимое шары при первом же push без картинки в staging. Состояние померло бы молча (мудрость №6 при жизни всё-таки добавила одну зазубрину).

Лечение — один флаг:

```bash
rsync -a --delete -x "$STAGE/" "$NODE:/var/www/vitrina/"
```

`-x` (`--one-file-system`) запрещает rsync пересекать границы файловых систем — и при копировании, и при сканировании на удаление. Mountpoint шары не зайдёт никуда: он не на той файловой системе. Альтернатива — `--exclude '/uploads'`: работает, но требует помнить про каталог по имени; `-x` защищает **любое** будущее монтирование, не только этот каталог. Поэтому в конвейере `-x` — плюс одна строка-комментарий:

```bash
#!/bin/bash
# vitrina-deploy — конвейер витрины: из bare-репозитория на web-пару (интерлюдия 5¾).
# Мастер-копия; на mon живёт в /usr/local/bin/vitrina-deploy, владелец deploy.
# Вызывается из hooks/post-receive (по push) или руками (после пересборки узла).
# v2 (гл. 8): -x — код не пересекает границы файловых систем; uploads — отдельная
# шара (устав п. 10), rsync --delete без -x вычистил бы её содержимое при первом push.
REV="${1:-HEAD}"
STAGE=/srv/git/vitrina-stage
mkdir -p "$STAGE"                           # первый прогон: staging ещё не создан

git --work-tree="$STAGE" checkout -f "$REV"
rm -rf "$STAGE/.git"                        # узлам история не нужна — только код

FAIL=""
for NODE in deploy@web-01.lab.home deploy@web-02.lab.home; do
    if rsync -a --delete -x "$STAGE/" "$NODE:/var/www/vitrina/"; then
        echo "OK: $NODE"
    else
        echo "СБОЙ: $NODE"
        FAIL="$FAIL $NODE"
    fi
done

if [ -n "$FAIL" ]; then
    echo "Развёрнуто частично: $FAIL"
    exit 1
fi
echo "Развёрнуто: $REV → web-01, web-02"
```

Заметим: интерлюдия 5¾ осталась утверждённой — мы не переписываем её текст; конвейер повзрослел **в этой главе**, и путь этого повзросления — код выше.

## 8.9. Почему так (сводка решений главы)

- **Redis 8.0.2 из репозитория Debian** — цикл жизни с дистрибутивом; valkey 8.1.1 из того же репо — честная альтернатива, совместимая по протоколу; выбор — по месту, не по религии.
- **Сессии — Redis, не MariaDB** (по сравнению 8.1): запись в базу на каждый тик сессии — трата драгоценного; expiry из коробки — то, что база даёт с усилием. Обещание пролога держим по смыслу: состояние не на узлах. Уточнение формулировки пролога — слово Rikordi.
- **bind 0.0.0.0 + пароль + периметр** — согласовано с гл. 6: периметр — nftables, а не каждый сервис; пароль — vault; режимы файлов ужесточены (`0640` у пула и конфигов).
- **Сессии и кэш — через VIP `.20`**: смена ролей пары не меняет конфиг web (тот же ход, что с базой в гл. 6); смена ролей пары — тот же коммит `host_vars` — Redis подчиняется `db_role`.
- **Кэш TTL 60 с** — цена честности: до минуты старости; падение Redis не роняет витрину.
- **NFSv4-only** — один порт (2049), rpcbind замаскирован: периметр чище, а не «оставим всё и посмотрим».
- **Экспорт одинаковый у обоих, шара через VIP** — дверь следует за ролью узла, не за моментом (гл. 6).
- **lsyncd однонаправленный** (актив → реплика): договор п. 10 — «лаг в секунды, окно потери названо честно»; догон при возврате — командой rsync, автоматика — отдельная тема гл. 11.
- **Конвейер v2 (`rsync -x`)** — код не пересекает границы файловых систем; это же решение защитит любые будущие монтирования, а не только uploads.
- **UID/GID `www-data`** — совпали случайно (Debian); доверять совпадению нельзя — вернёмся к этому в гл. 11.

## 8.10. Проверки главы

Договор прежний: команда и ожидаемый ответ. Пароль Redis ниже — `<pass>` (в vault на mon).

```bash
# 1. Redis жив, пароль принят
ssh db-01 "redis-cli -a '<pass>' ping"
# ожидаем: PONG (с warning про пароль в командной строке — норма; это не секрет в логе)

# 2. Сессия переживает перескок узла: два запроса через lb — память одна
curl -s -c /tmp/jar http://172.30.10.50/ | grep -o 'Вас встретил [a-z0-9-]*'
curl -s -b /tmp/jar http://172.30.10.50/ | grep -o 'Вас встретил [a-z0-9-]*'
# ожидаем: одно и то же имя в обеих строках (roundrobin может сменить обслуживающий узел — это и есть демонстрация)

# 3. Смерть web-01 — пользователь не замечает (обещание гл. 7 вживую)
ssh web-01 'sudo systemctl stop php8.4-fpm'
curl -s -b /tmp/jar http://172.30.10.50/ | grep -o 'Вас встретил [a-z0-9-]*'
# ожидаем: та же строка, что в проверке 2 — lb уводит на живого, сессия в Redis
ssh web-01 'sudo systemctl start php8.4-fpm'

# 4. Кэш: TTL виден, срочность — честная цена
ssh db-01 "redis-cli -a '<pass>' TTL 'item:1'"
# ожидаем: число от 0 до 60 (живёт до минуты; сразу после miss — 60)

# 5. Шара сквозная: db → web → реплика
ssh db-01 'echo привет > /srv/vitrina/demo.txt'
ssh web-01 'cat /var/www/vitrina/uploads/demo.txt'    # ожидаем: привет
ssh db-02 'cat /srv/vitrina/demo.txt'                 # ожидаем: привет (lsyncd догнал)
ssh web-01 'rm /var/www/vitrina/uploads/demo.txt'     # чистим за собой
ssh db-01 'rm /srv/vitrina/demo.txt'
ssh db-02 'rm /srv/vitrina/demo.txt'

# 6. Конвейер не трогает состояние: push без uploads — шара цела
#    (из рабочего каталога витрины на mon): git push lab
ssh web-01 'ls /var/www/vitrina/uploads'              # ожидаем: то, что было до push

# 7. stateless: на узле не осталось состояния
ssh web-01 'ls -A /var/lib/vitrina'
# ожидаем: только архив журнала (orders.jsonl.2026-12-18) — и больше ничего
```

Проверка 7 — та, что стоит держать в голове навсегда: узел, который можно стереть и пересоздать без потери, — узел, который можно обновить в бою (гл. 12–13) без страха.

## 8.11. Что дальше

Состояние собрано в двух местах, о которых теперь можно заботиться направленно: база (гл. 6) и шара (эта глава). Оставшийся периметр — за мониторингом и сертификатами: глава 9 подведёт к парку Zabbix (7 узлов увидят себя на картах), а HTTPS-раздел 4.7/9.6–9.14 превратит 443 из декларации в замок.

---

*Глава 8, v1.1 — 19.12: УТВЕРЖДЕНА словом Rikordi (вердикт 19.12 — глава целиком, включая формулировку пролога); по требованию вердикта в 8.1 вшито упоминание исходного плана («в базе») и пересмотра. Пролог → v2.2 (сессии — Redis). Факты главы: redis-server 8.0.2 и valkey-server 8.1.1, php8.4-redis 6.2.0, nfs-kernel-server (nfs-utils) 2.8.3, lsyncd 2.2.3 — все из репозитория Debian 13 Trixie. Двери 6379 дополнены репликационной парой — правка карты 4.4 по факту главы (прецедент — 6.6). Конвейер v2 (`rsync -x`) — правка по факту главы, интерлюдия не тронута. v1.2 — слову Rikordi 19.12 (20:53): «фонари» сняты (пять упоминаний).*

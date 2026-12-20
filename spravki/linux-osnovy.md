# Справочник команд Linux: Debian 13 (Trixie)

> Соавторская версия. Замысел и решения — Rikordi; черновик, редактура
> и техническая правка — Алиса Клемм. Соавторство — по умолчанию для всех
> файлов книги.
> Самостоятельный справочник командной строки для администрирования Debian 13.
> Актуальность на конец 2026 года: точечный релиз 13.8 (21.11.2026, пин лабы), ядро 6.12 LTS, systemd 257,
> Bash 5.2, OpenSSH 10.0 (ключи DSA не работают), APT 3.0 (формат deb822), MariaDB 11.8, PHP 8.4.
> Имена, адреса и пароли в примерах — плейсхолдеры: копипаст в реальную систему не сработает,
> подставляйте свои значения. Факты о системе проверять по `man` самой машины — она точнее любого справочника.

## 1. Первые минуты на машине

```bash
whoami                          # кто я
hostname                        # имя машины
uname -a                        # ядро и архитектура
cat /etc/os-release             # дистрибутив и версия — точнее uname
uptime                          # как долго живёт и load average
free -h                         # память, по-человечески
df -hT                          # диски и место
sudo apt update && sudo apt upgrade -y   # первое обновление — всегда в начале
```

## 2. Где искать помощь

```bash
man ls                          # руководство; выход — q, поиск — /слово
man 5 fstab                     # секция 5 — форматы конфигов; 1 — команды, 5 — файлы, 8 — админ-утилиты
man -k пароль                   # поиск по описаниям (то же: apropos пароль)
ls --help                       # краткая справка, без man
dpkg -S /usr/sbin/nginx         # какой пакет владеет файлом → его man-страница
apt show nginx                  # версия, зависимости, описание пакета
type -a ll                      # что это: алиас, функция или файл
ls /usr/share/doc/<пакет>/      # README.Debian — Debian-специфика пакета
```

Мнемоника секций `man`: 1 — обычные команды, 5 — форматы файлов, 7 — прочее, 8 —
администрирование. Без номера `man` берёт первую попавшуюся секцию — `man fstab`
и `man 5 fstab` — разные вещи.

## 3. Терминал и Bash

### 3.1. Навигация и просмотр

```bash
pwd                             # где я
cd /etc && cd -                 # туда и обратно (cd - — предыдущий каталог)
ls -lah                         # всё, по-человечески, с скрытыми
ls -lt | head                   # свежие файлы первыми
mkdir -p путь/в/глубину         # создать всю цепочку каталогов сразу
```

### 3.2. Сочетания клавиш и история

```bash
Ctrl-R                          # поиск по истории (жать, вводить, Enter — запустить)
Ctrl-A / Ctrl-E                 # начало / конец строки
Ctrl-U / Ctrl-K                 # стереть до начала / до конца строки
Ctrl-L                          # очистить экран
history | tail -20              # последние 20 команд
!$                              # последний аргумент прошлой команды
!! | less                       # вся прошлая команда в less
```

### 3.3. Конвейеры и редиректы

```bash
команда 2>&1 | tee журнал.log    # stdout и stderr на экран и в файл
grep -rl "TODO" каталог/ | xargs -r wc -l      # -r: не звать xargs на пустоту
cat > файл.txt <<EOF            # многострочная запись в файл
текст
EOF
```

### 3.4. Скрипт с боевой дисциплиной

```bash
#!/bin/bash
set -euo pipefail   # ошибка = стоп; unset-переменная = ошибка; сбой в конвейере = сбой

SRC="/var/lib/данные"
DST="backup@192.0.2.10:/srv/backup"
rsync -aHAX --delete "$SRC"/ "$DST"/ || { echo "rsync упал" >&2; exit 1; }
echo "готово"
```

`set -e` без `pipefail` пропускает сбои в середине конвейера — классический сорванный
бэкап. Отладка: `bash -x скрипт.sh` печатает каждую команду перед исполнением.

### 3.5. tmux: долгие задачи не боятся разрыва связи

```bash
tmux new -s lab                 # новая сессия
Ctrl-b, d                       # отцепиться (сессия живёт)
tmux a -t lab                   # вернуться
tmux ls                         # список сессий
```

## 4. Файлы и каталоги

```bash
cp -a источник/ приёмник/       # копия со всем: права, время, ссылки (archive)
mv старое новое                 # переименовать/переместить
rm -i файл                      # удалить с вопросом; rm -rf — только осознанно
ln -s /цель /ссылка             # симлинк; читать: readlink /ссылка
file файл                       # тип файла по содержимому, не по имени
wc -l файл                      # строки (wc — bytes/lines/words)
head -20 / tail -20 файл        # начало/конец; tail -f — хвост вживую
```

### 4.1. Карта FHS: где что живёт

| Каталог | Что там |
|---|---|
| `/etc` | конфиги всей системы — текстом, правим руками |
| `/var/log` | журналы |
| `/var/lib` | данные сервисов (базы, очереди) |
| `/home` | домашние каталоги людей |
| `/root` | дом root |
| `/opt` | сторонний софт цельными пакетами |
| `/usr/local` | софт, поставленный руками (make install) |
| `/srv` | данные сервисов (сайты, шары) |
| `/tmp` | временные файлы — в Trixie на tmpfs, чистится при перезагрузке! |
| `/proc`, `/sys` | живое окно в ядро и устройства — читать, не править |
| `/dev` | устройства |
| `/run` | живое состояние системы, исчезает при выключении |

## 5. Поиск

### 5.1. find

```bash
find /var/log -name "*.log" -mtime -1 -size +10M -ls      # за сутки, крупнее 10 МБ
find . -type f -name "*.bak" -print0 | xargs -0 rm -f     # имена с пробелами — через NUL
find /etc -name "*.conf" -exec grep -l "порт" {} \;       # найти и заглянуть внутрь
find /var/www -maxdepth 2 -type d -ls                     # только каталоги, глубина 2
find . -user <учётка> -ls                                 # всё чужое: что останется после deluser
```

### 5.2. locate и grep

```bash
sudo apt install plocate         # база обновляется таймером пакета
locate nginx.conf                # мгновенно по всей системе
grep -rn "somaxconn" /etc/       # рекурсивно, с номерами строк
grep -rli "ошибка" /var/log/     # без учёта регистра, только имена файлов
grep -rn --exclude-dir=proc "ключ" /
```

### 5.3. xargs — вместо бездумных циклов

```bash
find /путь -name "*.tmp" | xargs -r rm -f        # -r: не звать на пустой список
cat список.txt | xargs -P 4 -I{} cp {} /приём/   # 4 потока, {} — подстановка
```

## 6. Текст

### 6.1. Просмотр: less — главный инструмент

```bash
less +F файл                     # как tail -f, но с прокруткой (Ctrl-C — отцепиться)
# внутри less: /слово — поиск, n — следующее, G — конец, g — начало, q — выход
```

### 6.2. Правка и разбор: sed и awk

```bash
sed -i 's/старое/новое/g' файл                  # замена прямо в файле (без -i — только показать)
sed -n '10,20p' файл                            # строки 10–20
awk -F: '{print $1, $6}' /etc/passwd            # поля 1 и 6 по разделителю :
awk '$3 > 1000 {print $1}' /etc/passwd          # фильтр по полю
ps -eo user,pid,cmd | awk 'NR>1 {c[$1]++} END {for (u in c) print c[u], u}'   # процессов на пользователя
```

### 6.3. Сортировка и счёт

```bash
sort -u файл                     # уникальные строки
sort -n -k2 файл                 # по второму полю числом
uniq -c                          # после sort: с количеством повторов
cut -d: -f1 /etc/passwd          # первое поле по разделителю
column -t таблица.tsv            # выровнять колонки по-человечески
diff -u старый новый             # разница с контекстом (unified)
watch -n 2 "df -h /var"          # повторять каждые 2 секунды
```

## 7. Архивы

```bash
tar -czf архив.tar.gz каталог/   # упаковать с gzip
tar -xzf архив.tar.gz -C /цель/  # распаковать в каталог
tar -tf архив.tar.gz             # посмотреть содержимое, ничего не распаковывая
tar --zstd -cf архив.tar.zst каталог/          # zstd: быстрее gzip, сжимает лучше
tar -cJf архив.tar.xz каталог/                 # xz: максимально плотно, медленно
cat большой.tar | ssh <хост> "tar -x -C /приём/"   # архив через трубу прямо на другой хост
tar -czf инкремент.tar.gz -T список-файлов.txt # упаковать по готовому списку
```

Правило читателя: `-с` создать, `-х` извлечь, `-t` просмотреть, `-f` файл (перед именем),
`-z`/`--zstd`/`-J` — сжатие. Распаковывать чужой архив лучше сначала через `-tf`,
затем `-x` в отдельный каталог — в архиве может лежать что угодно.

## 8. Пользователи и группы

### 8.1. Создание и правка

```bash
sudo adduser <учётка>                      # человек: пароль, домашний каталог
sudo adduser --system --group --no-create-home деплой   # сервисная учётка без пароля и каталога
sudo usermod -aG docker <учётка>           # добавить в группу (-a — добавить, не заменить!)
sudo deluser --remove-home <учётка>        # удалить вместе с каталогом
sudo passwd <учётка>                       # сменить пароль
sudo passwd -l <учётка>                    # заморозить пароль (вход по ключу ssh остаётся)
sudo chage -l <учётка>                     # сроки пароля
```

`-aG` — самое частое место ошибки: без `-a` пользователь потеряет все прочие группы.

### 8.2. Кто есть кто: разбор /etc/passwd

```bash
id <учётка>                     # uid, gid, все группы
getent passwd <учётка>          # строка из passwd (работает и для LDAP-миров)
who / w                         # кто сейчас в системе и что делает
loginctl list-users             # сеансы в терминах systemd
```

Поля `/etc/passwd` через двоеточие: имя:хэш-заглушка:uid:gid:комментарий:домашний:оболочка.
Оболочка `/usr/sbin/nologin` — учётка сервисная, вход запрещён. uid < 1000 — системные,
1000 и выше — люди.

### 8.3. sudo: механизм в sudoers.d

```bash
sudo visudo -c -f /etc/sudoers.d/<учётка>   # ВАЛИДАЦИЯ перед применением — всегда
```

Файл `/etc/sudoers.d/<учётка>` со строкой вида `<учётка> ALL=(ALL) NOPASSWD: ALL`
даёт безпарольный sudo. Проверка `visudo -c -f` обязательна: файл с опечаткой, уложенный
без проверки, блокирует sudo целиком — и на машине остаётся только root-консоль.
`run0` (systemd 257) — современный сосед sudo: запускает процесс от root через
systemd-run, без setuid-бинарника. Знать его стоит, работать пока по классике sudo.

## 9. Права доступа

### 9.1. Язык прав: чтение ls -l

```bash
ls -l файл
# -rw-r----- 1 root adm 1234 дата файл
#  ^^^ владелец rw-    группа r--    остальные ---
chmod 640 файл                  # rw- r-- ---: цифры по триадам (r=4, w=2, x=1)
chmod o-r файл                  # символически: вычесть чтение у остальных
chmod g+w файл                  # добавить запись группе
chown <учётка>:<группа> файл    # сменить владельца и группу
chown :<группа> каталог         # сменить только группу
```

### 9.2. Спец-биты

| Бит | На файле | На каталоге |
|---|---|---|
| setuid (`chmod 4xxx`, `u+s`) | программа исполняется с правами владельца — избегать, использовать sudo | — |
| setgid (`chmod 2xxx`, `g+s`) | программа — с правами группы | новые файлы наследуют группу каталога |
| sticky (`chmod 1xxx`, `o+t`) | — | чужое не удалять (классика: `/tmp`, права `1777`) |

Практика для общего каталога: `mkdir /srv/общее && chmod 2770 /srv/общее` — группа
наследуется, чужие не убивают чужие файлы.

### 9.3. umask: для демонов — там, где живёт демон

umask — маска «по умолчанию вычесть»: `umask 022` даёт файлам 644, каталогам 755.
Для людей — в `/etc/profile` или оболочке. Для демонов (php-fpm, redis) — не в профиле,
а в конфиге сервиса: в юните systemd — `UMask=0002` в секции `[Service]`. Правило:
umask демона задаётся там, где живёт демон.

### 9.4. ACL: точечная выдача прав

```bash
getfacl файл                                  # полная картина: владелец, группа, записи, маска
setfacl -m u:<учётка>:rw файл                 # дать пользователю право чтения-записи
setfacl -m d:u:<учётка>:rwx каталог           # наследуемая запись для новых файлов
setfacl -b файл                               # снять всё добавленное
```

Маска ACL — потолок прав, выдаваемых ACL-записями; в `ls -l` видна на месте группы
со знаком `+`. При добавлении записи маска пересчитывается сама.

### 9.5. Capabilities: обход setuid

```bash
sudo setcap cap_net_bind_service=+ep /usr/local/bin/мой-веб   # позволить слушать 80/443 без root
getcap -r /usr 2>/dev/null                                    # все файлы с capabilities
```

## 10. Процессы и ресурсы

### 10.1. Просмотр и поиск

```bash
ps -eo pid,ppid,user,%cpu,%mem,cmd --sort=-%mem | head -15   # топ по памяти
ps -eo pid,ppid,user,%cpu,%mem,cmd --sort=-%cpu | head -15   # топ по CPU
pgrep -a nginx            # найти процессы по имени, с командной строкой
top                       # живая картина; внутри: 1 — по ядрам, M — память, P — CPU, q — выход
htop                      # то же живее (пакет htop, ставить отдельно)
lsof -i :3306             # кто слушает/держит порт
lsof /var/log/syslog      # кто держит файл открытым
```

### 10.2. Сигналы: вежливость прежде силы

| Сигнал | Команда | Смысл |
|---|---|---|
| `SIGTERM` (15) | `kill 1234` | умолчание: «завершись корректно» — сервис допишет файлы и закроется |
| `SIGHUP` (1) | `kill -HUP 1234` | у демонов — «перечитай конфиг» (если демон это умеет) |
| `SIGINT` (2) | Ctrl-C в терминале | прервать вежливо |
| `SIGKILL` (9) | `kill -9 1234` | убить без спроса — не сохраняет данные, последнее средство |
| `SIGSTOP`/`SIGCONT` | `kill -STOP` / `kill -CONT` | заморозить и продолжить — без убийства |

Порядок всегда один: `TERM`, подождать, и только потом `KILL`. После `KILL` демон не успеет
дописать журналы и данные — а вот redis или база этого не простят.

```bash
pkill -f php-fpm          # по шаблону командной строки
killall nginx             # по точному имени
```

### 10.3. Приоритеты: CPU и диск

```bash
nice -n 10 tar -czf ~/big.tar.gz /var/lib    # запустить уступчиво (+10 — уступает всем)
ionice -c2 -n7 rsync -a /data/ /backup/      # и по диску уступчиво — пара к nice
renice +5 -p 4321                            # изменить приоритет живого процесса
```

`nice`-значение от −20 (главный) до +19 (самый уступчивый). Обычный пользователь может
только увеличивать своё уступчивость — поднять приоритет (меньше число) может root.

### 10.4. Нагрузка: как читать

```bash
uptime                    # load average: 1, 5 и 15 минут
nproc                     # число ядер CPU
free -h                   # память; колонка available — честный остаток
vmstat 2 5                # срез раз в 2 секунды, 5 срезов: CPU, swap, io
```

Правило чтения load average: сравнивать с `nproc`. Нагрузка 4.0 на 8 ядрах — полупусто;
на 2 ядрах — очередь. Память: Linux кэширует дисками всё, что может, — `buff/cache` не
«занятая» память; смотреть на `available`.

### 10.5. cgroups v2: потолки для разового и для сервиса

```bash
# разовый процесс с потолком памяти и CPU
systemd-run --scope -p MemoryMax=512M -p CPUQuota=50% stress-test
# наблюдение за группами
systemd-cgtop
```

Лимиты для сервисов задаются в юните теми же свойствами: `MemoryMax=`, `CPUQuota=`,
`LimitNOFILE=` — см. раздел 11.

## 11. systemd: init, юниты, таймеры

systemd — единственный init в Debian 13. Всё, что раньше называлось «сервисом», — юнит.

### 11.1. systemctl — рабочий набор

```bash
systemctl status nginx --no-pager     # состояние одним взглядом: запущен, PID, свежие строки журнала
systemctl start nginx                 # запустить
systemctl stop nginx                  # остановить
systemctl restart nginx               # перезапустить (рвёт соединения)
systemctl reload nginx                # перечитать конфиг без перезапуска (если умеет)
systemctl enable --now nginx          # включить в автозапуск и запустить одной командой
systemctl disable nginx               # убрать из автозапуска (не останавливая)
systemctl mask bluetooth              # запретить запуск полностью — «законсервировать»
systemctl unmask bluetooth
systemctl list-units --failed         # кто не смог — первый подозреваемый после сбоя
systemctl list-unit-files --state=enabled
systemctl cat nginx                   # показать, как реально собран юнит (с учётом drop-in)
systemctl daemon-reload               # после правки unit-файлов вручную — обязательно
```

### 11.2. Drop-in: оригинал — пакет, надстройка — наша

Главный паттерн работы с чужими юнитами. Править файл из `/usr/lib/systemd/system/` нельзя —
обновление пакета сотрёт правку. Правильный ход — drop-in:

```bash
systemctl edit nginx
```

Откроется пустой файл `/etc/systemd/system/nginx.service.d/override.conf`. В нём пишут
только то, что переопределяется:

```ini
[Service]
Restart=on-failure
RestartSec=5
LimitNOFILE=16384
```

Проверить сборку — `systemctl cat nginx`: видны и оригинал, и надстройка. После правки —
`systemctl daemon-reload` и `systemctl restart nginx`.

### 11.3. Пример боевого unit-файла

```ini
[Unit]
Description=Мой сервис: обработчик очереди
After=network-online.target
Wants=network-online.target

[Service]
Type=notify
User=www-data
ExecStart=/usr/local/bin/my-worker --nodaemonize
Restart=on-failure
RestartSec=3
UMask=0002
NoNewPrivileges=yes
ProtectSystem=full
ReadWritePaths=/var/lib/my-worker

[Install]
WantedBy=multi-user.target
```

Разбор по элементам: `After=`/`Wants=` — стартовать после сети, но не падать, если сети нет;
`Type=notify` — сервис сам сообщает, когда готов; `NoNewPrivileges`, `ProtectSystem`,
`ReadWritePaths` — санитарный минимум: запрет нового setuid-эскалации, корень только на чтение,
запись — по белому списку. Санитарные опции — то, чего в старых руководствах почти не было.

### 11.4. Таймеры вместо cron

```ini
# /etc/systemd/system/backup-daily.service
[Unit]
Description=Ночной бэкап

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/backup.sh
```

```ini
# /etc/systemd/system/backup-daily.timer
[Unit]
Description=Таймер ночного бэкапа

[Timer]
OnCalendar=*-*-* 04:30:00
Persistent=true
RandomizedDelaySec=300

[Install]
WantedBy=timers.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now backup-daily.timer
systemctl list-timers                     # все таймеры — и когда следующее срабатывание
```

`Persistent=true` — пропущенный ночью запуск (машина была выключена) догонит при загрузке;
cron об этом не знает. Cron остаётся жив для мелочей — учить оба, возводить в культ ни тот ни другой.

### 11.5. Диагностика загрузки

```bash
systemd-analyze                       # сколько заняла загрузка
systemd-analyze blame                 # кто тянул время
systemd-analyze critical-chain        # цепочка критических юнитов
systemd-analyze verify /etc/systemd/system/my.service   # проверка юнита на синтаксис ДО запуска
```

## 12. Логи: journalctl

Первый источник правды о системе. Журнал держит всё: ядро, демоны, cron, ssh — и с структурой.

```bash
journalctl -u nginx                   # журнал одной службы
journalctl -u nginx -f                # хвост вживую (Ctrl-C — выйти)
journalctl -u nginx --since -1h       # последний час
journalctl -p err --since today       # только ошибки за сегодня
journalctl -b                         # с момента текущей загрузки
journalctl -b -1                      # предыдущая загрузка — после сбоя идти сюда
journalctl -k                         # ядро (то, что раньше читали в dmesg)
journalctl -k | grep -i oom           # убийства процессов из-за памяти
journalctl --disk-usage               # сколько журнал занимает
sudo journalctl --vacuum-size=200M    # сжать журнал до 200 МБ
journalctl _SYSTEMD_UNIT=nginx.service   # по имени юнита без -u — то же самое
```

Окно времени — отдельный навык:

```bash
journalctl --since "2026-12-20 14:00" --until "2026-12-20 15:30"
journalctl -u mariadb --since yesterday --until now
```

Журналы переживают перезагрузку, если в `/etc/systemd/journald.conf` стоит
`Storage=persistent` (дефолтный `auto` пишет в `/var/log/journal`, если каталог есть).

Файловые логи пакетов (`/var/log/`) никуда не делись — читать их так же, как всегда:
`tail -f /var/log/...`, по старым ротациям — `zgrep`/`zless` по сжатым `.gz`.

## 13. Сеть

### 13.1. ip и ss — новый язык

```bash
ip -br addr                           # кратко: интерфейс, состояние, адреса
ip addr show dev eth0                 # подробно по интерфейсу
ip route show                         # таблица маршрутов и шлюз
ip -s link show dev eth0              # счётчики пакетов и ошибок
ss -tlnp                              # кто слушает TCP-порты и чем
ss -ulpn                              # то же для UDP
ss -tn state established '( dport = :3306 )'   # живые соединения к базам
```

`net-tools` (`ifconfig`, `route`, `netstat`) в Trixie не ставится по умолчанию — считать мёртвым.
`/etc/resolv.conf` руками не правят: его держит резолвер, и любая ручная правка — гонка.
Кто отвечает за DNS — `resolvectl status`; проверка разрешения — `resolvectl query имя`.

### 13.2. Диагностика

```bash
ping -c 4 192.0.2.10                  # 4 пакета и выйти
mtr 192.0.2.10                        # traceroute + ping в одном, живо (пакет mtr)
dig example.com A +short              # DNS-ответ коротко
dig -x 192.0.2.10 +short              # обратная зона
curl -I http://192.0.2.10/            # только заголовки ответа
curl -o /dev/null -s -w '%{http_code} %{time_total}\n' http://192.0.2.10/   # код и время
sudo tcpdump -i any -nn port 22       # дамп пакетов по порту, Ctrl-C остановить
sudo tcpdump -i eth0 -nn -w /tmp/capture.pcap    # дамп в файл для разбора в Wireshark
```

### 13.3. Статика и имя хоста

Debian-сервер обычно живёт на `ifupdown` — файлы в `/etc/network/interfaces.d/`:

```ini
# /etc/network/interfaces.d/eth0
auto eth0
iface eth0 inet static
    address 192.0.2.10/24
    gateway 192.0.2.1
    dns-nameserver 192.0.2.53
```

После правки — `sudo systemctl restart networking` (или перезагрузка интерфейса `ifdown/ifup`).
Имя хоста и время — из одной ручки:

```bash
sudo hostnamectl set-hostname <хост>
timedatectl set-timezone Europe/Moscow
timedatectl status                    # время, зона, синхронизация NTP
chronyc tracking                      # chrony — дефолтный NTP в Trixie
chronyc sources                       # какие серверы времени отвечают
```

## 14. Диски и файловые системы

### 14.1. Что на машине

```bash
lsblk -f                              # дерево дисков + файловые системы + UUID
blkid                                 # UUID и типы ФС без дерева
df -hT                                # смонтированное: размер, тип ФС, место
df -i                                 # то же по inode — классическая причина «диск полон» на файлах
du -sh /var/log                       # итог каталога
du -xhd1 /var                         # верхний уровень, не вылезая за файловую систему
findmnt                               # дерево монтирований с опциями
stat /etc/hostname                    # время, inode, права одним числом
```

### 14.2. fstab: только по UUID

```fstab
# /etc/fstab
UUID=7f3a-51a4-...  /var/lib/data  ext4  defaults,noatime  0  2
```

`noatime` — не обновлять время чтения при доступе: меньше грязных метаданных при работе с
файлами только на чтение. Проверка перед ребутом обязательна:

```bash
sudo mount -a                         # примонтирует всё из fstab; ошибка видна сразу, до перезагрузки
sudo findmnt --verify                 # проверка fstab без монтирования
```

Имена дисков (`/dev/sda1`) — не судьба: после перетыкания дисков имя может смениться,
UUID — нет. Поэтому только UUID.

### 14.3. LVM — рабочий минимум

```bash
sudo pvcreate /dev/vdb1                      # физический том
sudo vgcreate vgdata /dev/vdb1               # группа томов
sudo lvcreate -n lv-share -L 20G vgdata      # логический том
sudo mkfs.ext4 /dev/vgdata/lv-share          # файловая система
sudo lvextend -r -L +5G /dev/vgdata/lv-share # расширить и ФС сразу (-r — главный лайфхак)
sudo resize2fs /dev/vgdata/lv-share          # расширить ФС отдельно, если без -r
```

Классическая ошибка без `-r`: расширили LV, забыли расширить файловую систему — место не появилось.

### 14.4. Здоровье диска

```bash
sudo smartctl -a /dev/sda             # SMART целиком (пакет smartmontools)
sudo smartctl -H /dev/sda             # вердикт: PASSED / FAILED
sudo smartctl -t short /dev/sda       # короткий тест — запуск, результат в -a
```

## 15. Пакеты: apt

### 15.1. Рабочий цикл

```bash
sudo apt update                       # обновить списки пакетов (не сами пакеты!)
apt list --upgradable                 # что можно обновить
sudo apt upgrade                      # обновить (без смены зависимостей)
sudo apt full-upgrade                 # обновить с перестройкой зависимостей
sudo apt install -y nginx mariadb-server
sudo apt remove nginx                 # удалить пакет (конфиги остаются)
sudo apt purge nginx                  # удалить вместе с конфигами
sudo apt autoremove --purge           # убрать осиротевшие зависимости
apt search rsync                      # поиск по названию и описанию
apt show nginx                        # версия, зависимости, описание
apt policy nginx                      # установленная и доступная версии — вердикт по пину
sudo apt-mark hold nginx              # заморозить пакет от обновлений
sudo apt-mark unhold nginx            # разморозить
sudo apt clean                        # вычистить кэш скачанных .deb
dpkg -l | grep '^ii' | wc -l          # число установленных пакетов
dpkg -S /usr/sbin/nginx               # какой пакет владеет файлом — самый быстрый путь к man-странице
```

`apt` — человекочитаемый фронтенд; `apt-get` — для скриптов (стабильный интерфейс).

### 15.2. Источники: deb822 вместо sources.list

Trixie использует формат `.sources` (deb822) в `/etc/apt/sources.list.d/`:

```ini
Types: deb
URIs: http://deb.debian.org/debian
Suites: trixie
Components: main contrib non-free non-free-firmware
Signed-By: /usr/share/keyrings/debian-archive-keyring.gpg
```

Старый монолитный `/etc/apt/sources.list` в Trixie пуст по умолчанию. Перевод старых
источников в новый формат — `sudo apt modernize-sources`. Плюс формата: подпись
репозитория ключом целиком и никакой путаницы со строками `deb-src`.
## 16. SSH

### 16.1. Ключи: Ed25519 — стандарт

```bash
ssh-keygen -t ed25519 -a 100 -C "<учётка>@<хост>"   # новый ключ: Ed25519, 100 раундов деривации
ssh-copy-id <учётка>@<хост>                          # положить публичный ключ на сервер
ssh <учётка>@<хост>                                  # вход — должен быть без пароля
```

RSA 2048 ещё работает, но Ed25519 — короче, быстрее и современная норма. Ключи DSA в
OpenSSH 10.0 больше не работают вообще — если где-то остался старый DSA-ключ, он молча
не примется.

### 16.2. Сервер: sshd_config — современный минимум

```conf
# /etc/ssh/sshd_config.d/10-hardening.conf
PermitRootLogin no
PasswordAuthentication no
AllowUsers <учётка>
ClientAliveInterval 300
ClientAliveCountMax 2
```

**Порядок действий жёсткий:** править конфиг → проверять `sudo sshd -t` (тишина — всё
чисто; ошибка — строка и колонка) → только после этого `sudo systemctl reload ssh`.
Классическая ошибка — перезапустить sshd с битым конфигом и потерять вход.

### 16.3. Клиент: конфиг вместо длинных команд

```conf
# ~/.ssh/config
Host web01
    HostName 192.0.2.10
    User <учётка>
    IdentityFile ~/.ssh/lab_ed25519
```

После этого просто `ssh web01`. Проверка без входа — `ssh -G web01` покажет всю
собранную конфигурацию хоста. Подозрительный сервер, смена ключа —
`ssh-keygen -R <хост>` убирает старую запись из `known_hosts`.

### 16.4. Копирование: rsync вместо scp

`scp` — тупой перенос: копирует всё целиком. `rsync` — дельта, докачка обрыва, контроль:

```bash
rsync -avz --info=progress2 ./каталог/ <учётка>@<хост>:/srv/каталог/
rsync -avz --delete --dry-run ./каталог/ <учётка>@<хост>:/srv/каталог/   # сперва репетиция!
```

Флаги по частям: `-a` — рекурсивно + права + время + владелец; `-H` — жёсткие ссылки;
`-A` — ACL; `-X` — расширенные атрибуты; `--delete` — зеркалирование (удаляет на приёмнике
лишнее); `--partial` — докачка обрыва; `--info=progress2` — общий прогресс. Без ACL/атрибутов
(`-A`, `-X`) синхронизация молча теряет тонкую настройку прав.

## 17. Фаервол: nftables

`iptables` в Trixie — legacy-надстройка поверх nftables; учить надо `nft`.

```bash
sudo nft list ruleset                 # всё, что сейчас действует
```

Рабочий набор правил — `/etc/nftables.conf`:

```ini
#!/usr/sbin/nft -f
flush ruleset

table inet filter {
    chain input {
        type filter hook input priority 0; policy drop;
        ct state established,related accept
        iif "lo" accept
        tcp dport 22 accept
        tcp dport { 80, 443 } accept
        ip protocol icmp accept
    }
    chain forward {
        type filter hook forward priority 0; policy drop;
    }
    chain output {
        type filter hook output priority 0; policy accept;
    }
}
```

Проверка **до** применения — ключ к безопасности:

```bash
sudo nft -c -f /etc/nftables.conf     # проверка синтаксиса, ничего не меняя
sudo systemctl enable --now nftables  # включить и запустить
```

Логика набора: всё входящее — запрещено по умолчанию (`policy drop`), открыты только
 established-соединения, локальный интерфейс, ssh, web и ping. Исходящее — свободно.
Правило простое: разрешили 22 — забыли закрыть всё остальное.

## 18. Ядро и тюнинг

### 18.1. sysctl: drop-in вместо монолитного файла

Монолитный `/etc/sysctl.conf` в Trixie больше **не читается** — параметры живут в
`/etc/sysctl.d/*.conf`:

```bash
# временное применение (до перезагрузки)
sudo sysctl -w net.core.somaxconn=4096

# постоянное: файл в /etc/sysctl.d/99-tune.conf, затем:
sudo sysctl --system
sysctl net.core.somaxconn               # проверить текущее значение
```

```conf
# /etc/sysctl.d/99-tune.conf — типичный сетевой и мемори-тюнинг
net.core.somaxconn = 4096
net.ipv4.tcp_max_syn_backlog = 8192
net.core.rmem_max = 16777216
net.core.wmem_max = 16777216
vm.swappiness = 10
```

### 18.2. Лимиты файлов

Для systemd-сервисов лимиты задаются в юните (`LimitNOFILE=16384` в drop-in, раздел 11.2).
Файл `/etc/security/limits.conf` действует для оболочек и PAM — сервис, стартованный
systemd, его **не видит**. Это классическая ловушка: настраивают лимит в limits.conf,
а сервис всё равно упирается в 1024.

## 19. Бэкапы: restic и rsync

Строительные блоки — `tar` и `rsync` (раздел 7 и 16.4). Система бэкапов — `restic`:
шифрование, дедупликация, снапшоты.

```bash
sudo apt install -y restic
restic init --repo /srv/backup/restic                                  # один раз
restic -r /srv/backup/restic backup /var/lib/data --tag данные         # снять снапшот
restic -r /srv/backup/restic snapshots                                 # список снапшотов
restic -r /srv/backup/restic restore latest --target /tmp/restore-test # проверка восстановления
restic -r /srv/backup/restic forget --keep-daily 7 --keep-weekly 4 --prune   # очистка по политике
```

Железное правило: **бэкап без восстановленного из него файла — гипотеза, а не бэкап.**
Проверка восстановления — обязательная часть любого цикла, не опция.

## 20. Переводчик старых привычек

Руководства 2010-х учат именам, которые в Trixie умерли или переехали. Таблица:

| В старых руководствах | В Debian 13 (Trixie) | Что изменилось |
|---|---|---|
| `init`, `/etc/init.d/скрипт` | `systemctl`, юниты | systemd — единственный init; SysV-скрипты — совместимость |
| `service nginx restart` | `systemctl restart nginx` | обёртка жива, но не учим её |
| `chkconfig` | `systemctl enable/disable` | rpm-мир, в Debian никогда не было |
| `iptables` | `nftables` (`nft`) | iptables — legacy-надстройка поверх nftables |
| `ifconfig`, `route` | `ip addr`, `ip route` | net-tools — мёртв, не ставится по умолчанию |
| `netstat -tlnp` | `ss -tlnp` | тот же мёртвый net-tools |
| `/etc/resolv.conf` руками | `resolvectl`, systemd-resolved | управляется резолвером — правка руками гонка |
| `ntpd` | `chrony` | дефолт Debian, точнее по логике |
| syslog как первый источник | `journalctl` | journald — первый источник, rsyslog — надстройка |
| `cron` для всего | `systemd timer` (+ cron остаётся) | таймеры видны в `list-timers`, логируются в журнал |
| `mysqldump`, `mysql` | `mariadb-dump`, `mariadb` | MariaDB вернула родной префикс |
| `mkfs.ext4 /dev/sda1` | по `lsblk -f` и UUID | имена дисков — не судьба, UUID обязателен |
| `scp` | `rsync` через ssh | дельта, докачка, контроль |
| RSA 2048 ключи | `ssh-keygen -t ed25519` | короче, быстрее; DSA в OpenSSH 10 мёртв |
| SELinux | AppArmor | Debian несёт AppArmor по умолчанию |
| PPTP/OpenVPN | WireGuard | вне повседневной настройки сервера |
| `screen` | `tmux` | живее, скриптуемее |
| `sysctl` в `/etc/sysctl.conf` | `sysctl --system` + `sysctl.d/` | монолит больше не читается |
| лимиты в `limits.conf` | `LimitNOFILE=` в юните | сервис, стартованный systemd, PAM не видит |
| `last`, `lastlog` | `wtmpdb`, `lastlog2` | старые команды заменены в Trixie |
| `/tmp` на диске | `/tmp` на tmpfs | чистится при перезагрузке, в памяти |
| `sources.list` монолит | deb822 `.sources` | `apt modernize-sources` переводит формат |

## 21. Сценарии диагностики

### 21.1. Служба не стартует

```bash
systemctl status <служба> --no-pager          # вердикт: failed? inactive? последние строки журнала
journalctl -xeu <служба>                      # полный журнал юнита с пояснениями (-x) от конца (-e)
systemd-analyze verify /etc/systemd/system/<служба>.service   # синтаксис юнита
systemctl cat <служба>                        # как реально собран юнит — ошибка часто в drop-in
```

Типовая цепочка: правка конфига → `systemctl daemon-reload` → `systemctl restart <служба>`.
Если конфиг правит пакет — править drop-in, не оригинал (раздел 11.2).

### 21.2. Диск полон

```bash
df -hT                                        # где именно кончилось
df -i                                         # может кончиться inode, а не байты
du -xhd1 /var                                 # кто ест (х — не вылезать за файловую систему)
sudo lsof +L1                                 # удалённые, но открытые файлы — место не освободилось
sudo journalctl --vacuum-size=200M            # сжать журнал
```

Классика: лог-файл удалили, а место не появилось — потому что процесс держит файл открытым.
`lsof +L1` показывает таких держателей; лечится перезапуском процесса.

### 21.3. Порт занят

```bash
ss -tlnp | grep :8080                         # кто слушает порт
sudo lsof -i :8080                            # то же по lsof, с PID
```

### 21.4. Машина тормозит

```bash
uptime                                        # load average vs nproc
ps -eo pid,ppid,user,%cpu,%mem,cmd --sort=-%cpu | head -15
free -h                                       # available — честный остаток
journalctl -k | grep -i oom                   # убийства из-за нехватки памяти
systemd-cgtop                                 # кто ест по группам
```

### 21.5. Что изменилось после ребута

```bash
systemctl --failed                            # кто не смог
systemctl list-timers                         # все таймеры и их расписание
journalctl -b -1 -p err                       # ошибки предыдущей загрузки
journalctl -b -p warning                      # предупреждения текущей
```

### 21.6. Кто заходил

```bash
w                                             # кто сейчас в системе и что делает
wtmpdb last                                   # журнал входов (замена last в Trixie)
lastlog2                                      # последний вход каждой учётки (замена lastlog)
journalctl -u ssh --since -24h                # попытки входа за сутки
```

## 22. Шпаргалка

| Задача | Команда |
|---|---|
| Что за система | `uname -a`, `cat /etc/os-release` |
| Помощь по команде | `man <команда>`, `man 5 fstab`, `apropos слово` |
| Кому принадлежит файл | `dpkg -S файл` |
| Что в каталоге | `ls -lah`, `tree -L 2` |
| Найти файл | `find /путь -name "*.conf"`, `locate файл` |
| Найти в тексте | `grep -rn "строка" /путь` |
| Объём | `df -hT`, `du -sh каталог`, `du -xhd1 /var` |
| Пользователь | `id`, `who`, `getent passwd <учётка>` |
| Права | `ls -l`, `chmod 640 файл`, `chown <учётка>: группа файл` |
| ACL | `getfacl файл`, `setfacl -m u:<учётка>:rw файл` |
| Процессы | `ps -eo ... --sort=-%mem`, `pgrep -a имя`, `kill PID` |
| Кто держит порт | `ss -tlnp`, `lsof -i :порт` |
| Службы | `systemctl status/start/restart/enable --now <служба>` |
| Журнал | `journalctl -u <служба> -f`, `-b -1`, `--since` |
| Сеть | `ip -br addr`, `ip route`, `ss -tlnp`, `dig`, `mtr` |
| Диски | `lsblk -f`, `blkid`, `findmnt`, `smartctl -H /dev/sda` |
| Пакеты | `apt update && apt list --upgradable`, `apt policy <пакет>` |
| Заморозить пакет | `apt-mark hold <пакет>` |
| SSH-конфиг | `sudo sshd -t` до reload — всегда |
| Фаервол | `nft list ruleset`, `nft -c -f файл` до применения |
| Параметры ядра | `sysctl ключ`, `sysctl --system` после правки `sysctl.d/` |
| Бэкап | `restic backup`, `restic restore latest` — проверять всегда |
| Долгая задача | `tmux new -s сессия`, отцепиться — Ctrl-b d |
| Скрипт | `#!/bin/bash` + `set -euo pipefail` — всегда |

---

*Справочник самодостаточен: для настройки свежей машины, ручной правки стендов,
чтения журналов и поиска по процессам, пользователям, правам и файлам. Меняется
система — проверять факты по `man` самой машины: она точнее любого справочника.*

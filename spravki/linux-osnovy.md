# Справка: Linux — основы по Кофлеру, переработанная до Debian 13 (Trixie)

> Соавторская версия. Замысел и решения — Rikordi; черновик, редактура и техническая правка — Алиса Клемм.
> Источник: М. Кофлер, «Linux. Установка, настройка, администрирование» (Питер, 2014; оригинал 2013).
> Статус: справка «растёт». Пара истины: master_kontekst v28 ↔ kniga_struktura v13.
> Назначение: фундамент администрирования для читателя книги; каркас — главы Кофлера,
> надстройка — современный синтаксис Debian 13 (Trixie) и перенос в лабу.
> Версии дистрибутивных пакетов указаны по памяти — см. реестр кандидатов (раздел 18).

## 1. Метод справки

Кофлер фундаментален там, где механика: права, процессы, файловые системы, синхронизация.
Он устарел там, где имена: init, iptables, ifconfig, MySQL, PPTP, запись CD. Справка не
пересказывает книгу — она переводит её на язык 2026 года. Для каждой темы три слоя:

1. **Каркас Кофлера** — что читать и почему (номер главы);
2. **Замена** — что изменилось с 2013-го и почему (правило п. 6: живём по циклу жизни);
3. **Пример** — современный синтаксис, пригодный для копирования в лабу.

Темы, которые в лабе не встретятся (GNOME, KDE, запись CD/DVD, Squid, VPN), — перечислены
одной строкой с пометкой «мимо». Их нет и в карте чтения.

## 2. Быстрый переводчик: было → стало

| Кофлер (2013) | Сегодня (Debian 13) | Что изменилось |
|---|---|---|
| `init`, `/etc/init.d` | `systemctl`, юниты | systemd — единственный init; скрипты SysV — совместимость |
| `service nginx restart` | `systemctl restart nginx` | обёртка жива, но не учим её |
| `chkconfig` | `systemctl enable/disable` |.rpm-мир |
| `iptables` | `nftables` (`nft`) | iptables в Trixie — legacy-надстройка поверх nftables (правило п. 11) |
| `ifconfig`, `route` | `ip addr`, `ip route` | net-tools — мёртв, не ставится по умолчанию |
| `netstat -tlnp` | `ss -tlnp` | тот же net-tools |
| `/etc/resolv.conf` руками | `resolvectl`, systemd-resolved | управляется резолвером, править руками — гонка |
| `ntpd` | `chrony` | дефолт Debian и трижды точнее по логике фонарей |
| `uptime`-логика в syslog | `journalctl` | journald — первый источник, rsyslog — надстройка |
| `cron` для всего | `systemd timer` (+ cron остаётся) | таймеры видны в `systemctl list-timers`, логируются в журнал |
| `mysqldump`, `mysql` | `mariadb-dump`, `mariadb` | MariaDB сменила префикс на родной |
| `mysql_secure_installation` | `mariadb-install-db` + SQL | утилита переименована; логика — в роли `mariadb` |
| `mkfs.ext4 /dev/sda1` | `mkfs.ext4 /dev/vdb1` по `lsblk -f` | имена дисков — не судьба: UUID обязателен |
| `scp` (тупой перенос) | `rsync` через ssh | дельта, докачка, контроль |
| RSA 2048 ключи | Ed25519 (`ssh-keygen -t ed25519`) | короче, быстрее, современный стандарт |
| `hacker-proof` SELinux | AppArmor (в Debian — по умолчанию) | SELinux — мир RHEL |
| PPTP/OpenVPN | WireGuard | вне лабы, одна строка |
| запись CD/DVD | мимо | носителей таких почти нет |
| `screen` | `tmux` | живее, скриптуемее |
| `sysctl -w` в файл `/etc/sysctl.conf` | `sysctl --system` + `/etc/sysctl.d/*.conf` | drop-in-паттерн, как у юнитов |

## 3. Терминал и Bash (Кофлер, гл. 5–6)

Кофлер честен: Bash механически тот же, что в 2013-м. Что изменилось — Bash стал умнее
в автодополнении и истории, а окружение терминала переехало на `tmux`. Bash в Trixie —
ветка 5.2 (версия — кандидат).

### 3.1. Что стоит из Кофлера как есть

- сочетания: `Ctrl-R` (поиск по истории), `Ctrl-A/E` (начало/конец строки),
  `Ctrl-U/K` (убрать до/после курсора), `Ctrl-Z` + `fg`/`bg`;
- сокращения: `!!` (вся прошлая команда), `!$` (последний аргумент), `cd -` (туда-обратно);
- `history`, `alias ll='ls -lAhF'`.

### 3.2. Конвейеры и редиректы — рабочий набор

```bash
# stdout и stderr в один поток, с tee на экран и в файл
make 2>&1 | tee build.log

# xargs вместо бездумных циклов: имя файла приходит аргументом, а не строкой
grep -rl "TODO" src/ | xargs -r wc -l

# обрабатывать только существующее: -r спасает от вызова без аргументов
ls /var/log/*.gz 2>/dev/null | xargs -r du -sh
```

### 3.3. Скрипт с боевой дисциплиной

Кофлер приводит скрипты без защитных заголовков — стиль его времени. Сегодняшний
минимум — три флага в первой строке кода:

```bash
#!/bin/bash
set -euo pipefail   # ошибка = стоп; unset-переменная = ошибка; сбой в трубе = сбой

SRC="/var/lib/vitrina"
DST="backup@mon.lab.home:/srv/backup/vitrina"
LOG="$(mktemp)"

rsync -aHAX --delete --info=progress2 "$SRC"/ "$DST"/ >"$LOG" 2>&1 \
  || { echo "rsync упал, журнал: $LOG" >&2; exit 1; }

echo "готово: $(wc -l < "$LOG") строк отчёта"
```

**Почему так:** `set -e` без `pipefail` пропускает сбои в середине конвейера —
это не теория, а классический сорванный бэкап. Кофлер этого не оговаривает; книга — оговорит
(гл. 13, роль `backup`).

### 3.4. tmux вместо screen

```bash
tmux new -s lab            # новая сессия
tmux a -t lab              # вернуться; отцепиться — Ctrl-b, d
```

Для лабы (долгие плейбуки, разрывы ssh) — маст-хэв на `mon`.

## 4. Файлы и поиск (Кофлер, гл. 7)

### 4.1. find — жив, синтаксис тот же, примеры боевые

```bash
# файлы, изменённые за сутки, крупнее 10 МБ
find /var/log -mtime -1 -size +10M -ls

# найти и выполнить безопасно: {} для пути, экранирование включено
find /var/lib/vitrina -name "*.tmp" -delete          # -- delete на свой страх
find . -name "*.bak" -print0 | xargs -0 rm -f        # имена с пробелами — через NUL

# глубина и тип: сначала каталоги, потом файлы — отладка прав
find /var/www -maxdepth 2 -type d -ls
```

### 4.2. Объёмы и счётчики

```bash
df -hT                  # по-человечески + тип ФС
du -sh /var/log         # итог каталога
du --inodes -d2 /var    # inode живут отдельно от байтов — классика серверов
stat /etc/nftables.conf # время, inode, права одним числом
```

### 4.3. rsync — куда уходит половина гл. 13

```bash
# ежедневная синхронизация каталога состояния
rsync -aHAX --delete --partial --info=progress2 \
  /var/lib/vitrina/ backup@mon.lab.home:/srv/backup/vitrina/

# через ssh с ключами и записью журнала — и с --dry-run перед первым прогоном
rsync -aHAX --delete --dry-run /var/lib/vitrina/ mon:/tmp/proba/
```

Флаги по частям: `-a` (рекурсивно + права + время + владелец), `-H` (жёсткие ссылки),
`-A` (ACL), `-X` (расширенные атрибуты), `--delete` (зеркалирование), `--partial`
(докачка обрыва). Слагаемое `-A` и `-X` — прямой мост к ACL из раздела 5: без них
синхронизация молча теряет тонкую настройку прав.

**Горизонт (мимо лабы, названо честно):** `restic` — шифрование, дедупликация, снапшоты;
роль `backup` (гл. 13) построена вокруг него, а не вокруг `tar`.

## 5. Права доступа (Кофлер, гл. 7.6–7.7)

### 5.1. Базовый язык — не изменился

```bash
chmod 640 file.conf        # rw-r-----
chmod o-r file.conf        # вычесть право чтения у «остальных»
chown :webadm /shared      # сменить только группу
chmod 2770 /shared         # setgid на каталог: новые файлы наследуют группу
chmod 1777 /tmp-подобный   # sticky-бит: чужое не удалять
```

Setuid Кофлер описывает верно и сегодня: програм­ма с `s`-битом исполняется с правами
владельца файла. Его совет «избегать, использовать sudo» — современный канон. Таблица
владельцев/прав из Кофлера (пример с `/shared-data`, chown `:group` + chmod `770`)
— рабочий шаблон для общих каталогов.

### 5.2. umask — где Кофлер сбился с пути

Кофлер: «umask обычно настраивается в `/etc/profile` или `/etc/bashrc`». Для серверной
практики сегодня это полуправда: umask демонов (php-fpm, redis) задаётся не профилем
оболочки, а конфигом сервиса (в php-fpm — параметр `umask` в блоке `[www]`, в юните —
`UMask=` в `[Service]`). Правило книги: **umask для демонов — там, где живёт демон**
(в нашем случае — в роли), а не в профиле оболочки.

### 5.3. ACL — не «довесок», а рабочий инструмент

Кофлер прав в механике, но две детали обновились:

1. «ACL неактивны на ext по умолчанию» — устарело: современные ext4 в Debian монтируются
   с ACL и xattr по умолчанию (кандидат на проверку: `getfacl` на свежей ФС);
2. «ACL нужны в основном для Samba» — сегодня они важны для **NFS-шары состояния**
   (роль `nfs`, гл. 8/11) и для точечного доступа к логам.

```bash
# дать пользователю ansible доступ на чтение/запись в каталог шары
setfacl -m u:ansible:rwx /srv/share
# сделать право наследуемым для новых файлов
setfacl -m d:u:ansible:rwx /srv/share
# посмотреть полную картину (владелец, группа, записи, маска)
getfacl /srv/share
# снять всё добавленное (без минимального ACL)
setfacl -b /srv/share
```

**Маска ACL** (Кофлер объясняет верно) — потолок прав, выдаваемых ACL-записями;
`ls -l` показывает её на месте группы со знаком `+`. При добавлении записи маска
пересчитывается сама — Кофлер верно предупреждает, что ручная `m::r` продержится
до следующей записи.

### 5.4. Capabilities — способ обходить setuid

```bash
# пускать nginx на 443 без root-владельца бинарника
sudo setcap cap_net_bind_service=+ep /usr/sbin/nginx
getcap -r /usr 2>/dev/null
```

В лабе не используется (nginx пускается от root и меняет владельца сам), но это тот
инструмент, который в бою заменяет половину setuid-хаков.

## 6. Пользователи и группы (Кофлер, гл. 11.4)

### 6.1. Создание — современный минимум

```bash
# человек (с паролем и каталогом)
sudo adduser ansible

# сервисная учётка без пароля и с системным UID
sudo adduser --system --group --no-create-home deploy

# добавить в группу (не забыть перелогиниться)
sudo usermod -aG docker ansible
```

В нашем проекте: роль `common` использует `ansible.builtin.user` с проверяемыми
списками (правило п. 14) — ручные `adduser` здесь для понимания механизма, а не для
привычки. `deluser --remove-home` — удалить учётку вместе с каталогом.

### 6.2. sudo — механизм в `/etc/sudoers.d/`

Кофлер описывает `sudoers` одним файлом. Сегодня:

```bash
# фрагмент с валидацией перед применением — ровно то, что делает роль common
echo 'ansible ALL=(ALL) NOPASSWD: ALL' \
  | sudo tee /etc/sudoers.d/ansible && sudo visudo -c -f /etc/sudoers.d/ansible
```

`visudo -c -f` — обязательный шаг: файл с опечаткой не блокирует sudo целиком, если
его проверили до укладки. Роль `common` вшивает этот приём с `validate: visudo -c -f %s`.

### 6.3. Пароли и сроки

```bash
sudo chage -l ansible                  # посмотреть сроки
sudo passwd -l некоторые               # заморозить пароль (ssh по ключу остаётся)
```

## 7. Пакеты (гл. Кофлера про apt)

### 7.1. apt — современный фронтенд

```bash
sudo apt update && apt list --upgradable
sudo apt install -y nginx mariadb-server
apt policy nginx                 # установленная и доступная версии — вердикт по пину
sudo apt-mark hold nginx         # не обновлять до вердикта (пин вручную)
sudo apt-mark unhold nginx
sudo apt autoremove --purge
apt search rsync
dpkg -l | grep '^ii' | wc -l     # число установленных пакетов
```

`apt` — человекочитаемый фронтенд; `apt-get` — для скриптов (стабильный интерфейс).
В Ansible используется модуль `ansible.builtin.apt` — синтаксис не таскаем в плейбуки.

### 7.2. Источники — deb822 вместо sources.list

Кофлер описывает `/etc/apt/sources.list` одним файлом. Trixie использует формат
`.sources` (deb822) в `/etc/apt/sources.list.d/`:

```ini
Types: deb
URIs: http://deb.debian.org/debian
Suites: trixie
Components: main contrib non-free non-free-firmware
Signed-By: /usr/share/keyrings/debian-archive-keyring.gpg
```

Смена формата — не косметика: deb822 подписывает репозиторий ключом целиком и
исключает классические ошибки со строкой `deb ... sources`.

### 7.3. unattended-upgrades

В боевом парке стоящая вещь: security-обновления тихо уезжают сами. В лабе — за вердиктом:
обновление версий в лабе — осознанный шаг, не сюрприз.

## 8. systemd и init (Кофлер, гл. 16) — центральный раздел справки

Кофлер в гл. 16 описывает три эпохи init рядом — редкий шанс понять, *почему* systemd
победил, а не только как он устроен. Здесь — только сегодняшняя жизнь.

### 8.1. systemctl — рабочий набор

```bash
systemctl status nginx --no-pager
systemctl enable --now nftables        # включить и запустить одной командой
systemctl restart mariadb
systemctl cat nginx                    # показать, как реально собран юнит
systemctl edit nginx                   # открыть drop-in (см. 8.2)
systemctl list-units --failed          # кто не смог
systemctl list-timers                  # все таймеры — cron тоже здесь виден
systemctl mask bluetooth               # запретить запуск полностью
systemctl --user list-units            # пользовательские юниты (для полноты)
```

### 8.2. Drop-in: паттерн «оригинал — пакет, надстройка — наша»

```bash
systemctl edit nginx
```

открывает пустой файл `/etc/systemd/system/nginx.service.d/override.conf`:

```ini
[Service]
Restart=on-failure
RestartSec=5
LimitNOFILE=16384
```

Это ровно тот паттерн, что у фаервола (правило п. 11) и ролей: **оригинал — пакет,
надстройка — наша**. Роль рендерит не весь unit-файл, а drop-in — и обновление
пакета не вытирает настройки.

### 8.3. Пример боевого unit-файла

```ini
[Unit]
Description=Vitrina php-fpm pool
After=network-online.target
Wants=network-online.target

[Service]
Type=notify
User=www-data
ExecStart=/usr/sbin/php-fpm8.4 --nodaemonize --fpm-config /etc/php/8.4/fpm/php.ini
Restart=on-failure
RestartSec=3
UMask=0002
NoNewPrivileges=yes
ProtectSystem=full
ReadWritePaths=/var/lib/vitrina

[Install]
WantedBy=multi-user.target
```

Разбор за Кофлером: `Type=notify` — сервис сам говорит, когда готов (для php-fpm —
правильно); `NoNewPrivileges` и `ProtectSystem` — санитарные опции, которых в 2013-м
почти не существовало; `ReadWritePaths` — белый список записи вместо «всё подряд».
Санитарный минимум для наших демонов — материал роли `common`/`web`.

### 8.4. Таймеры против cron — с примером

Кофлер объясняет cron. Таймеры systemd — тот же долг, но с логом в журнале:

```ini
# /etc/systemd/system/backup-rsync.service
[Unit]
Description=Синхронизация состояния vitrina в бэкап

[Service]
Type=oneshot
ExecStart=/usr/local/sbin/backup-rsync.sh
```

```ini
# /etc/systemd/system/backup-rsync.timer
[Unit]
Description=Ночной бэкап vitrina

[Timer]
OnCalendar=*-*-* 04:30:00
Persistent=true
RandomizedDelaySec=300

[Install]
WantedBy=timers.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now backup-rsync.timer
```

`Persistent=true` — пропущенный ночью запуск догонит при загрузке; cron об этом
не знает. Cron остаётся жив для мелочей — учить оба, возводить в культ ни тот ни другой.

### 8.5. journald — журналы вместо файлов

```bash
journalctl -u nginx -f                     # хвост журнала сервиса
journalctl -u mariadb --since -1h
journalctl -p err --since today            # только ошибки
journalctl -k                              # ядро (dmesg без него)
journalctl --disk-usage --vacuum-size=200M # размер и чистка
```

`Storage=persistent` в `/etc/systemd/journald.conf` — журналы переживают перезагрузку
(дефолтный `auto` пишет в `/var/log/journal`, если каталог есть). Проверка — кандидат.

## 9. Процессы и ресурсы (Кофлер, гл. ~13)

### 9.1. Просмотр и поиск

```bash
ps -eo pid,ppid,user,%cpu,%mem,cmd --sort=-%mem | head -15
pgrep -a nginx
kill -TERM 1234          # graceful: сначала вежливость, потом -9
pkill -f fpm
lsof -i :3306            # кто слушает/держит порт (для отладки)
ss -tlnp                 # слушающие сокеты (наш фаервол сверяет карту 4.4)
```

### 9.2. Приоритеты: nice/ionice

```bash
nice -n 10 rsync -a /data/ /backup/     # CPU-уступчивый rsync
ionice -c2 -n7 rsync ...                # и I/O-уступчивый — пара к первому
renice +5 -p 4321
```

Готовый приём для учения «записной замер» (гл. 11): замерить запись — потом запустить
ту же нагрузку с `ionice` и замерить снова.

### 9.3. cgroups v2 — управление памятью и CPU без init-магии

Кофлер описывает cgroups фрагментарно (v1). Сегодня:

```bash
# запустить разовый процесс в новой группе с потолком памяти
systemd-run --scope -p MemoryMax=512M -p CPUQuota=50% stress-test
# наблюдение за группами
systemd-cgtop
ls /sys/fs/cgroup/system.slice/     # все группы в файловой системе
```

Лимиты сервисов — в юните теми же свойствами: `MemoryMax=`, `CPUQuota=`,
`LimitNOFILE=`. Это фундамент для гл. 10 (лимитируем нагрузку), а не «сырая магия».

## 10. Сеть (Кофлер, гл. ~17)

### 10.1. ip и ss — новый язык

```bash
ip -br addr                       # кратко: интерфейс, состояние, адреса
ip addr show dev eth1
ip route show
ip -s link show dev eth0          # счётчики пакетов — фонарь для гл. 10
ss -tlnp                          # слушатели (внутренняя карта 4.4)
ss -tn state established '( dport = :3306 )'   # живые соединения к базам
mtr 10.10.20.1                    # traceroute+ping в одном, интерактивно
```

### 10.2. Кто управляет сетью

В Debian 13 возможны два мира: `ifupdown` (`/etc/network/interfaces` + `.d`)
для серверов и `NetworkManager`/`systemd-networkd` для прочего. В наших виртуалках
VMware Network Adapter — статика через `interfaces.d`. Разобрать в гл. 1–2 лабы,
в справке — один пример:

```ini
# /etc/network/interfaces.d/eth1
auto eth1
iface eth1 inet static
    address 10.10.20.21/24
    gateway 10.10.20.1
    dns-nameserver 10.10.20.10
```

**systemd-resolved** и `resolvectl` — в Trixie установлен по умолчанию; `resolvectl status`
показывает, кто отвечает за `/etc/resolv.conf`. Править `/etc/resolv.conf` руками —
гонка с резолвером; правильный путь — конфигурация сети, а не файл. (Что именно
выбрано в наших ВМ — кандидат на проверку.)

### 10.3. hostname и время

```bash
hostnamectl set-hostname web-01
timedatectl set-timezone Europe/Moscow
timedatectl status
chronyc tracking            # chrony: наш NTP (ntp в 2013-м)
```

## 11. Хранилище и ФС (Кофлер, гл. 14)

### 11.1. Диски и UUID — где Кофлер безнадёжно прав

```bash
lsblk -f                        # дерево дисков + ФС + UUID
blkid                           # UUID без дерева
df -hT /var                     # тип ФС и место
```

`/etc/fstab` — по UUID, не по имени диска:

```fstab
UUID=7f3a-...  /var/lib/vitrina  ext4  defaults,noatime  0  2
```

`noatime` — прямой мост к роли `fs-tune` (правило п. 8): не обновлять время чтения —
меньше грязных метаданных при чтении.

### 11.2. LVM — краткий рабочий минимум

```bash
sudo pvcreate /dev/vdb1
sudo vgcreate vgdata /dev/vdb1
sudo lvcreate -n lv-share -L 20G vgdata
sudo mkfs.ext4 /dev/vgdata/lv-share
sudo lvextend -r -L +5G /dev/vgdata/lv-share   # -r = и ФС расширить сразу
```

`-r` — главный современный лайфхак против классической ошибки «расширил LV, забыл
расширить ФС».

### 11.3. Шифрование (гл. 14 у Кофлера)

Мимо лабы: в наших виртуалках нет диска с чужими данными;_named кратко — `cryptsetup`,
дальше не идём.

## 12. Синхронизация и бэкапы (мост в гл. 13)

Кофлер описывает `tar` + `rsync` — это правильные строительные блоки, но не система
бэкапов. Современный ответ — `restic`:

```bash
restic init --repo /srv/backup/restic
restic -r /srv/backup/restic backup /var/lib/vitrina --tag vitrina
restic -r /srv/backup/restic snapshots
restic -r /srv/backup/restic restore latest --target /tmp/restore-test
```

Роль `backup` (гл. 13) — вокруг restic и таймеров из 8.4; бэкап без восстановления —
гипотеза (мудрость №8): учения — обязательная часть главы.

## 13. SSH (Кофлер, гл. ~19)

### 13.1. Ключи — Ed25519

```bash
ssh-keygen -t ed25519 -a 100 -C "ansible@mon.lab.home"
ssh-copy-id ansible@web-01
```

`-a 100` — больше раундов деривации ключа; RSA 2048 из Кофлера жив, но Ed25519 — норма.

### 13.2. sshd_config — современный минимум

```conf
PermitRootLogin no
PasswordAuthentication no
AllowUsers ansible
ClientAliveInterval 300
ClientAliveCountMax 2
```

В лабе: root не пускаем по ssh (роль `common` — боевой), пароли отключаем, вход —
по ключу с `mon`. Кофлер описывает `sshd_config` верно по механике, но с RSA-дефолтами.

### 13.3. Конфиг клиента — вместо длинных команд

```conf
# ~/.ssh/config
Host web-01
    HostName 10.10.20.21
    User ansible
    IdentityFile ~/.ssh/lab_ed25519
```

## 14. Серверы Кофлера → наш стек

- **Apache (гл. 23)** — мимо: наша витрина на nginx (гл. 5), разбор выбора — там;
- **MySQL (гл. 25)** → **MariaDB 11.8**: утилиты переименованы (`mariadb-dump`,
  `mariadb`), `bind-address` — только «кухня», аутентификация `unix_socket` для root
  вместо пароля (наша роль `mariadb`, гл. 6);
- **DHCP/DNS (гл. ~24)** → **dnsmasq** (роль `dns`): зона `lab.home`, сплит-зона,
  hosts-мост — Кофлер описывает bind/ISC-DHCP, не совпадает ни с каким из них;
- **VPN (гл. 27)** — мимо; современный ответ — WireGuard, в лабе не нужен;
- **Squid (гл. 28)** — мимо;
- **SELinux/AppArmor (гл. 29)** — Debian несёт AppArmor по умолчанию; для лабы —
  знать, что он есть и как отключить подозрение при отладке; глубина — вне книги;
- **Брандмауэры (гл. 26)** — Кофлер строит главу на iptables; наш ответ — nftables
  (правило п. 11), разбор — гл. 4, не здесь.

## 15. Ядро и тюнинг (мост к `net-tune`/`fs-tune`)

### 15.1. sysctl — drop-in вместо монолитного файла

```bash
# временное применение (до перезагрузки)
sudo sysctl -w net.core.somaxconn=4096

# постоянное: файл в /etc/sysctl.d/99-lab.conf
sudo sysctl --system
```

```conf
# /etc/sysctl.d/99-lab.conf — образец для роли net-tune
net.core.somaxconn = 4096
net.ipv4.tcp_max_syn_backlog = 8192
net.core.rmem_max = 16777216
net.core.wmem_max = 16777216
vm.swappiness = 10
vm.dirty_ratio = 20
vm.dirty_background_ratio = 5
```

Роль `net-tune` рендерит этот файл шаблоном и применяет `sysctl --system` —
тягать значения руками в лабе не надо, но видеть, где они живут, надо.

### 15.2. Лимиты файлов — старый и новый механизмы

Кофлер описывает `/etc/security/limits.conf`. Для systemd-сервисов сегодня работает
другое: `LimitNOFILE=` в юните (или в drop-in, 8.2), а `limits.conf` — для оболочек
и PAM. Роль `fs-tune` (правило п. 8) вшивает лимит через системный механизм, а не
через PAM — иначе сервис не увидит лимита.

## 16. Порядок чтения под главы книги

| Глава книги | Читать у Кофлера | Пропустить |
|---|---|---|
| гл. 1 (возвращение) | 1, 5, 6 | 2, 3, 4 (GNOME/KDE/VirtualBox — гипервизор у нас другой) |
| гл. 2 (виртуализация) | 4 (VirtualBox — только для сравнения образов) | — |
| гл. 3 (Ansible) | 6 (Bash), 7 (файлы) | — |
| гл. 4 (безопасность) | 11 (пользователи), 14 (ФС) | 26 (iptables — мимо, наш путь nftables) |
| гл. 5 (web) | 7 (права), 14 (fstab) | 23 (Apache) |
| гл. 6 (база) | 11 (пользователи), 25 (MySQL — только концепции) | — |
| гл. 9–10 (мониторинг/сеть) | 13 (процессы), 17 (сеть) | — |
| гл. 11 (хранилище) | 14 (LVM, fstab) | — |
| гл. 12 (CI/CD) | 16 (init/systemd) | — |
| гл. 13 (бэкапы) | 7 (rsync), 8 (tar) | — |
| вне карты | 26 (брандмауэры — читать только как сравнение) | 2, 3, 28 (GNOME/KDE/Squid) |

## 17. Инструктивные кандидаты (реестр)

Все пункты ниже — **гипотезы**: написаны по памяти, не проверены руками на Trixie.
Проверяются на web-01/db-01 одной командой, по регламенту реестра `instruktivnye-kandidaty.md`:

1. **Bash 5.2 в Trixie** — `bash --version`;
2. **systemd 257 в Trixie** — `systemd --version`;
3. **MariaDB 11.8 в Trixie** — `mariadb --version` после установки;
4. **ACL включены на ext4 по умолчанию** — `getfacl /tmp` без параметров mount;
5. **deb822-формат** — `ls /etc/apt/sources.list.d/` и содержимое файла;
6. **journalctl Storage=persistent** — есть ли `/var/log/journal` после установки;
7. **systemd-resolved в Trixie по умолчанию** — `resolvectl status` на свежем клоне;
8. **cron жив рядом с таймерами** — `systemctl list-timers` и `crontab -l`;
9. **ssd-ов владельцы портов** — `ss -tlnp` сверить с картой 4.4 после первого подъёма;
10. **AppArmor активен** — `aa-status`.

## 18. Вопросы на вердикт Rikordi

1. Строка в манифесте: файл остаётся `spravki/linux-osnovy.md`, статус «растёт», связь
   с гл. 1–14, 16, 26 — обновлённая строка.
2. Глубина раздела 8 (systemd): оставить здесь или растить отдельную справку
   `systemd-osnovy.md` (мост в гл. 12 и 13)?
3. Судьба тем «мимо» (GNOME, Squid, VPN, CD): в карте чтения (раздел 16) они названы;
   оставляем одной строкой в справке или вычистить совсем?

*Версия справки: v2 (переработка: примеры и синтаксис по каждому разделу), 18.12.*

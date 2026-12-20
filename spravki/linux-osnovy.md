# Справочник команд Linux — Debian 13 (Trixie)

> Справочник по установке и администрированию Debian 13.
> Актуальная линейка на момент сборки (декабрь 2026): точечный релиз **13.8** (21.11.2026),
> ядро 6.12.117 LTS, systemd 257.13, Bash 5.2.37, OpenSSH 10.0, APT 3.0.
> Дистрибутивные версии: MariaDB 11.8, PHP 8.4, QEMU 10.0, Git 2.51.
> Принцип: пины — на поддерживаемую линейку, никаких «древних».
> Всё, где нужен конкретный адрес, имя или порт, — плейсхолдер: `<учётка>`, `<хост>`, `<служба>`, `<порт>`.

## Содержание

1. Первые минуты на машине
2. Помощь и документация
3. Терминал и Bash
4. Файлы и каталоги
5. Поиск
6. Текст
7. Архивы
8. Пользователи
9. Права
10. Процессы
11. systemd
12. Логи
13. Сеть
14. Диски и файловые системы
15. Пакеты
16. SSH
17. Фаервол (nftables)
18. Ядро и тюнинг
19. Бэкапы
20. Переводчик старых привычек
21. Сценарии диагностики
22. Шпаргалка

---

## 1. Первые минуты на машине

```bash
uname -a                  # ядро и архитектура одной строкой
cat /etc/debian_version   # точечный релиз дистрибутива (ожидаем 13.8)
lsb_release -a            # кодовое имя (trixie) и описание — из пакета lsb-release
hostnamectl               # хост, ОС, ядро, виртуализация, загрузка в одном снимке
uptime                    # аптайм и load average
free -h                   # память: human, без пересчёта в байты в голове
df -h /                   # корень: сколько места и сколько занято
```

```bash
# обновиться до свежего состояния линейки (13.8) — первым делом после установки
sudo apt update && sudo apt full-upgrade
```

Что стоит сделать до работы: сверить релиз, включить sudo-учётку (раздел 8), настроить ssh-доступ (раздел 16), поставить `plocate` (раздел 5) и `mtr` с `curl` — три инструмента, которые нужны раньше всех.

---

## 2. Помощь и документация

```bash
man ls                    # руководство; навигация: PgUp/PgDn, поиск /слово, выход q
man 5 crontab             # пятая секция — формат файлов; без номера man показывает 1-ю
man -f passwd             # в каких секциях живёт слово passwd
apropos partition         # поиск по коротким описаниям man-страниц
dpkg -S /etc/nftables.conf  # какой пакет принёс этот файл
dpkg -l | grep -i ssh     # установлены ли пакеты с таким словом
ls /usr/share/doc/<пакет>/  # README и changelog пакетов — часто там суть
```

Мнемоника секций man: **1** — команды пользователя, **5** — форматы файлов (`man 5 fstab`), **7** — концепции (`man 7 signal`), **8** — команды администратора (`man 8 systemctl`).

---

## 3. Терминал и Bash

### 3.1. Сочетания, которые окупаются сразу

```text
Ctrl-R     поиск по истории (повтор — следующее совпадение вверх)
Ctrl-A / E в начало / в конец строки
Ctrl-U / K убрать до курсора / после курсора
Ctrl-L     очистить экран
Ctrl-Z     приостановить; fg — вернуть, bg — пустить в фон
!!         вся прошлая команда (sudo !!)
!$         последний аргумент прошлой команды
cd -       туда-обратно между каталогами
```

### 3.2. Конвейеры и редиректы

```bash
make 2>&1 | tee build.log            # stdout+stderr на экран и в файл
grep -rl TODO src/ | xargs -r wc -l   # -r: не звать xargs на пустой ввод
sudo dmesg | less                    # длинный вывод — сразу в пейджер
command >out.log 2>err.log           # потоки раздельно
command >>out.log                    # дозапись, не перезапись
```

### 3.3. Скрипт с боевой дисциплиной

```bash
#!/bin/bash
set -euo pipefail   # ошибка = стоп; unset-переменная = ошибка; сбой в трубе = сбой

SRC="/srv/data"
DST="/mnt/backup/data"
LOG="$(mktemp)"

rsync -aHAX --delete --info=progress2 "$SRC"/ "$DST"/ >"$LOG" 2>&1 \
  || { echo "rsync упал, журнал: $LOG" >&2; exit 1; }

echo "готово: $(wc -l < "$LOG") строк отчёта"
```

`set -e` без `pipefail` пропускает сбои в середине конвейера — классическая причина молча сорвавшегося бэкапа. Три флага в первой строке — минимум, не роскошь.

### 3.4. tmux — работа, переживаемая разрыв связи

```bash
sudo apt install tmux
tmux new -s lab          # новая сессия
tmux a -t lab            # вернуться; отцепиться — Ctrl-b, d
tmux ls                  # список сессий
```

Любая долгая работа (миграция, большой rsync, плейбук) — внутри tmux: обрыв ssh не убивает сессию.

---

## 4. Файлы и каталоги

```bash
pwd                      # где я
ls -lAhF                 # подробный список, скрытые файлы, человекочитаемые размеры
cd /etc/network          # переход; ~ — дом; .. — на уровень выше
mkdir -p a/b/c           # цепочка каталогов разом
cp -a источник/ приемник/   # -a: права, время, рекурсивно — копия «как было»
mv старое новое          # и перенос, и переименование
rm -rf каталог/          # необратимо; перечитать путь перед Enter — правило
rmdir пустой/            # удаляет только пустой каталог — безопаснее rm
ln -s /цель ссылка       # символическая ссылка
stat файл                # права, владелец, время — всё одним взглядом
file подозрительный      # что это за файл на самом деле
tree -L 2 /etc/apt       # два уровня вложенности деревом (пакет tree)
```

### 4.1. Карта FHS — что где живёт

| Путь | Что там |
|---|---|
| `/etc` | конфигурация всей системы, текстом |
| `/var/log` | логи (в Trixie журнал прежде всего в journald, но файлы живы) |
| `/var/lib` | состояние сервисов: базы, docker, libvirt |
| `/var/tmp` | большие временные файлы — переживают ребут (в отличие от `/tmp`) |
| `/tmp` | временные файлы; в Trixie — tmpfs, чистится при ребуте |
| `/opt` | самостоятельные пакеты, поставленные мимо apt |
| `/usr/local` | то, что поставлено руками: скрипты, собранное из исходников |
| `/home` | домашние каталоги людей |
| `/root` | дом root — отдельный, не в `/home` |
| `/boot` | ядро и загрузчик |
| `/dev`, `/proc`, `/sys` | устройства, процессы, ядро — виртуальные ФС |

### 4.2. Объёмы и счётчики

```bash
df -hT                   # по-человечески + тип файловой системы
du -sh /var/log          # итог каталога одной строкой
du -h --max-depth=2 /var | sort -h   # кто съел место, сверху вниз
du --inodes -d2 /var     # inode живут отдельно от байтов — классика серверов
```

---

## 5. Поиск

```bash
# locate: мгновенно, но по индексу (обновляется таймером plocate)
sudo apt install plocate
locate -i nginx.conf

# find: живой поиск по месту, без индекса
find /var/log -mtime -1 -size +10M -ls        # изменённые за сутки, крупнее 10 МБ
find /etc -name "*.conf" -mtime -30           # тронутые за месяц конфиги
find . -name "*.bak" -print0 | xargs -0 rm -f # имена с пробелами — только через NUL
find /var/www -maxdepth 2 -type d -ls         # каталоги, два уровня

# grep: поиск по содержимому
grep -rn "Listen" /etc/apache2/               # рекурсивно, с номерами строк
grep -rn --include="*.conf" proxy /etc/       # только по нужным файлам
grep -rli "password" /etc | head              # где упоминается (без содержимого)

# xargs: результат одной команды — аргументы другой
find . -name "*.log" -print0 | xargs -0 du -ch | tail -1
```

Правило: `locate` — «где этот файл вообще», `find` — «что изменилось здесь и сейчас», `grep` — «что внутри». `-print0 | xargs -0` — единственный безопасный способ передачи имён с пробелами.

---

## 6. Текст

```bash
cat файл | wc -l                  # строк; nl -ba — со номерами
head -20 / tail -20 файл          # начало/конец; tail -f — следить живьём
less +F файл                      # то же, что tail -f, но с возможностью Ctrl-C и поиском
column -t -s',' таблица.csv       # выровнять колонки по разделителю
diff -u старый новый              # разница в человекочитаемом виде
sort -h -k5                       # сортировка по human-размерам (du | sort -h)
cut -d: -f1 /etc/passwd           # первая колонка разделителя ':'
tr -s ' ' ' ' < файл              # сжать повторяющиеся пробелы
```

### 6.1. sed — правка строкой

```bash
sed -n '10,20p' файл                       # показать строки 10–20
sed 's/старое/новое/g' файл > новый        # замена в поток
sudo sed -i 's/PORT=3000/PORT=3001/' app.conf   # правка на месте (сначала без -i — на просмотр!)
sudo sed -i.bak 's/да/нет/' файл           # на месте + автоматический бэкап .bak
```

### 6.2. awk — разбор колонок

```bash
awk -F: '{print $1, $3}' /etc/passwd       # имя и UID через разделитель ':'
awk -F: '$3 >= 1000 {print $1}' /etc/passwd  # только «человеческие» учётки
df -h | awk 'NR>1 && $5+0 > 80 {print $6, $5}'   # файловые системы, где занято > 80%
```

---

## 7. Архивы

```bash
sudo apt install zstd

tar -czf archive.tar.gz каталог/          # создать gzip-архив
tar -cJf archive.tar.xz каталог/          # xz: плотнее, медленнее
tar --zstd -cf archive.tar.zst каталог/   # zstd: быстро и плотно — выбор по умолчанию
tar -tf archive.tar.zst | head            # СНАЧАЛА содержимое, потом распаковка
tar --zstd -xf archive.tar.zst -C /tmp/приём/   # распаковать в указанный каталог
tar --zstd -xf archive.tar.zst путь/внутри/архива   # достать один путь

# распаковка прямо из потока — для больших образов и дампов
curl -o - https://<хост>/образ.tar.zst | tar --zstd -xf - -C /tmp/

xz -9 -k большой.log                      # сжать файл; -k — оставить оригинал
zstd -19 файл                             # то же на zstd
```

Правило «сначала `-tf`» спасает от классической ловушки: архив распакован в текущий каталог, а внутри — тысяча файлов без обёртки-каталога.

---

## 8. Пользователи

```bash
sudo adduser <учётка>                     # создать учётку (спросит пароль)
sudo usermod -aG sudo <учётка>            # добавить в группу sudo — ОБЯЗАТЕЛЬНО с -a
sudo usermod -c "Комментарий" <учётка>    # полное имя в GECOS
sudo passwd <учётка>                      # сменить пароль
sudo passwd -l <учётка>                   # заблокировать (l — lock)
sudo deluser --remove-home <учётка>       # удалить вместе с домом
who / w                                   # кто на машине сейчас
last -n 10                                # последние входы (в Trixie — по wtmpdb)
getent passwd <учётка>                    # найти учётку по любому источнику
id <учётка>                               # UID, GID и группы разом
```

Ловушка: `usermod -G` **без** `-a` заменяет список групп целиком — учётка выпадает из `sudo` и прочих групп. Всегда `-aG`.

### 8.1. Как читать /etc/passwd

```text
user:x:1000:1000:Имя,,,:/home/user:/bin/bash
   │    │  │   │          │            │           └── оболочка входа
   │    │  │   │          │            └── домашний каталог
   │    │  │   │          └── поле комментария
   │    │  │   └── GID основной группы
   │    │  └── UID: 0 — root, 1–999 — системные, от 1000 — люди
   │    └── x — пароль живёт в /etc/shadow
   └── имя учётки
```

### 8.2. sudo через фрагменты

```bash
echo '<учётка> ALL=(ALL) NOPASSWD: ALL' | \
  sudo tee /etc/sudoers.d/<учётка> >/dev/null
sudo visudo -c -f /etc/sudoers.d/<учётка>   # проверка ДО перезапуска — всегда
```

Ничего в правах самого файла не менять вручную: фрагмент обязан принадлежать root и быть нечитаемым остальным. Синтаксическую ошибку без `visudo -c -f` вы узнаете по сломанному sudo — дешевле проверять заранее.

### 8.3. run0 — запуск под root без suid

```bash
run0 systemctl restart nginx     # как sudo, но механизм — polkit, не suid-бинарник
run0 --user=<учётка> command     # под другой учёткой
```

В Trixie `run0` — легальный сосед `sudo`; держать в голове, что оба работают, а политика — в конфигах polkit и sudoers.

---

## 9. Права

### 9.1. Язык chmod

```bash
chmod 640 file.conf        # rw- r-- ---: владелец пишет, группа читает
chmod o-r file.conf        # вычесть чтение у «остальных»
chown <учётка>:<группа> файл        # владелец и группа разом
chown -R www-data:www-data /var/www   # рекурсивно — вдумчиво
chgrp <группа> файл        # только группа
chmod 755 каталог          # rwx r-x r-x: вход и обход всем, запись только владельцу
```

### 9.2. Специальные биты

| Бит | Символ | На файле | На каталоге |
|---|---|---|---|
| setuid | `4xxx`, `u+s` | процесс получает права владельца файла | (не имеет смысла) |
| setgid | `2xxx`, `g+s` | процесс получает права группы файла | новые файлы наследуют группу каталога |
| sticky | `1xxx`, `+t` | (устарело) | чужое в каталоге нельзя удалить (`/tmp`: 1777) |

```bash
chmod 2770 /shared         # общий каталог группы: наследование группы
chmod 1777 /tmp-подобный   # кто угодно пишет, чужое удалить нельзя
find / -perm -4000 -type f 2>/dev/null   # инвентаризация setuid — ревизия поверхности
find / -perm -2000 -type f 2>/dev/null   # и setgid
```

### 9.3. umask — что новый файл получает по умолчанию

```bash
umask                      # текущая маска (обычно 022: файлы 644, каталоги 755)
umask 027                  # на сессию: файлы 640, каталоги 750
```

Для демона umask задаётся в юните (`UMask=027` в drop-in), а не в профиле оболочки: `/etc/profile` на него не влияет. Правило: «демону — в юнит».

### 9.4. ACL — права сверх базовой модели

```bash
sudo apt install acl
setfacl -m u:<учётка>:rw файл              # дать конкретной учётке rw сверх группы
getfacl файл                               # посмотреть все права, включая ACL
setfacl -R -m g:<группа>:rX каталог/       # рекурсивно; X — «x только каталогам»
setfacl -x u:<учётка> файл                 # снять запись
```

Запись `mask` в выводе `getfacl` — потолок прав именованных записей; при изменениях следите, чтобы она не съела задуманное.

### 9.5. capabilities — тонкая сила без root

```bash
getcap -r / 2>/dev/null                    # какие бинарники имеют особые полномочия
sudo setcap cap_net_bind_service=+ep /usr/sbin/nginx   # слушать :80 без root
sudo setcap -r /путь                       # снять
```

---

## 10. Процессы

```bash
ps aux                     # всё живое
ps aux | grep -v grep | grep nginx   # свой grep отфильтровать — иначе он сам в выборке
ps -ef --forest            # дерево родительских связей
pgrep -a nginx             # PID и полная командная строка по имени
pidof systemd              # PID по точному имени
lsof -i :22                # кто слушает/держит порт
lsof +D /var/lib/mysql     # кто держит файлы каталога (медленно, но честно)
```

### 10.1. Сигналы — вежливость прежде насилия

| Сигнал | Команда | Смысл |
|---|---|---|
| TERM (15) | `kill PID` | «завершайся аккуратно» — умоляющая по умолчанию |
| HUP (1) | `kill -HUP PID` | «перечитай конфиг» — не все демоны понимают |
| INT (2) | Ctrl-C в терминале | прервать |
| KILL (9) | `kill -9 PID` | «умри немедленно» — ядро не даёт процессу слова |

Порядок всегда один: TERM → подождать → KILL. KILL не даёт процессу шанс закрыть файлы и базу — после него чистить следы.

```bash
kill -TERM $(pgrep -f '<служба>')   # вежливо по имени
pkill -TERM -f '<служба>'           # то же короче
killall <служба>                    # по точному имени
nice -n 10 тяжелая_задача           # запустить с низким приоритетом CPU
renice -n 5 -p PID                  # поменять на ходу
ionice -c3 rsync ...                # только в простой диск — не мешать диску
```

### 10.2. Нагрузка и cgroups

```bash
uptime                     # load average против числа ядер: nproc
nproc                      # 4 ядра и load 6 — очереди есть; load 2 — простаиваем
top                        # живой срез; M — по памяти, P — по CPU, q — выход
systemd-cgls               # дерево cgroups — кто в каком «поздраве» живёт
systemd-cgtop              # потребление по cgroups в реальном времени
systemd-run --scope -p MemoryMax=512M тяжелая_задача   # запустить с потолком памяти
```

---

## 11. systemd

### 11.1. Службы — полный набор

```bash
systemctl status <служба>            # состояние, PID, последние строки журнала
systemctl start|stop|restart <служба>
systemctl reload <служба>            # перечитать конфиг без остановки — если умеет
systemctl restart <служба>           # жестче reload; когда умеет только он
systemctl enable --now <служба>      # в автозагрузку и запустить разом
systemctl disable <служба>           # из автозагрузки (работающая — продолжает)
systemctl mask <служба>              # запретить вообще, включая зависимости
systemctl unmask <служба>
systemctl list-units --type=service --state=running   # что сейчас бегает
systemctl list-unit-files --state=enabled             # что в автозагрузке
systemctl daemon-reload              # после правки юнитов — обязательно
systemctl is-active / is-enabled <служба>
```

### 11.2. Drop-in — главный паттерн правок

Юнит не переписывают: правят drop-in. Апгрейд пакета не убьёт ваши правки.

```bash
sudo systemctl edit --full <служба>    # полная копия юнита на правку
sudo systemctl edit <служба>           # только переопределяемые поля (рекомендуется)
```

```ini
# что окажется в /etc/systemd/system/<служба>.service.d/override.conf
[Service]
MemoryMax=512M
Restart=on-failure
RestartSec=5
UMask=027
LimitNOFILE=65535
```

```bash
systemctl cat <служба>     # показать итоговую сборку: базовый юнит + все drop-in
systemd-delta               # что в системе переопределено относительно пакетного
```

### 11.3. Пример юнита с санитарными опциями

```ini
[Unit]
Description=Моё приложение
After=network-online.target
Wants=network-online.target

[Service]
User=<учётка>
WorkingDirectory=/opt/app
ExecStart=/usr/bin/python3 /opt/app/main.py
Restart=on-failure
RestartSec=5
# санитарная обвязка — минимум для интернет-службы
NoNewPrivileges=yes
ProtectSystem=strict
ProtectHome=yes
ReadWritePaths=/var/lib/app
PrivateTmp=yes
LimitNOFILE=65535

[Install]
WantedBy=multi-user.target
```

### 11.4. Таймеры вместо cron

```ini
# /etc/systemd/system/backup.timer
[Unit]
Description=Ежедневный бэкап

[Timer]
OnCalendar=*-*-* 03:30:00
Persistent=true          # пропущенный по выключению запуск — догнать при старте
RandomizedDelaySec=300

[Install]
WantedBy=timers.target
```

```ini
# /etc/systemd/system/backup.service
[Unit]
Description=Задача бэкапа

[Service]
Type=oneshot
ExecStart=/usr/local/bin/backup.sh
```

```bash
sudo systemctl enable --now backup.timer
systemctl list-timers --all     # все таймеры: когда и что в последний раз
```

### 11.5. Проверки и отладка

```bash
systemd-analyze                  # сколько заняла загрузка
systemd-analyze blame            # кто тормозил
systemd-analyze verify <служба>.service   # проверка юнита на ошибки ДО старта
systemd-analyze security <служба>         # оценка санитарной обвязки, 0–10
systemctl get-default / set-default multi-user.target   # режим загрузки без GUI
systemctl reboot / poweroff
```

---

## 12. Логи

```bash
journalctl -u <служба>            # журнал службы целиком
journalctl -u <служба> -f         # следить живьём
journalctl -u <служба> -n 50      # последние 50 строк
journalctl -p err -b              # всё ошибочное с момента загрузки
journalctl -p warning..alert -b --since "1 hour ago"
journalctl -b -1                  # предыдущая загрузка — после сбоя это первое место
journalctl --since "2026-12-20 20:00" --until "2026-12-20 21:00"   # окно времени
journalctl -k                     # сообщения ядра
journalctl -f                     # всё живьём
journalctl --disk-usage           # сколько занимает журнал
sudo journalctl --vacuum-time=30d # почистить старше месяца
sudo journalctl --vacuum-size=2G  # почистить до 2 ГБ
```

Постоянный журнал (переживает ребут) включается каталогом: `sudo mkdir -p /var/log/journal` + `sudo systemctl restart systemd-journald`. Без него журнал — только с момента загрузки.

---

## 13. Сеть

```bash
ip -br addr                       # адреса всех интерфейсов, кратко
ip addr show eth0                 # подробно по интерфейсу
ip -br link                       # состояние интерфейсов (UP/DOWN)
ip route                          # таблица маршрутов; default — шлюз
ip -s link show eth0              # счётчики: ошибки, дропы
ss -tlnp                          # TCP-слушатели: кто и на каком порту, с процессом
ss -tlnp | grep -E ':22|:80|:443' # фильтр по портам
ss -s                             # сводка соединений
ss -tnp state established         # установленные соединения с процессами
```

### 13.1. Диагностика

```bash
ping -c 3 <хост>                  # тройка пингов, не бесконечность
mtr -rw <хост>                    # трассировка + потери по хопам за отчёт
dig <имя>                         # прямое разрешение; dig -x <IP> — обратное
dig @192.0.2.10 <имя>             # спросить конкретный сервер
curl -I http://<хост>/            # заголовки ответа без тела
curl -o /dev/null -sw '%{http_code} %{time_total}\n' http://<хост>/   # код и время
nc -zv <хост> <порт>              # открыт ли порт (пакет netcat-openbsd)
tcpdump -i eth0 -nn port 80 -c 50 # 50 пакетов по порту, без разрешений имён
tcpdump -i eth0 -nn host <IP> -w файл.pcap   # сессию в файл (читать в Wireshark)
```

### 13.2. Статическая адресация

Debian 13 управляет сетью через `ifupdown` по каталогу:

```ini
# /etc/network/interfaces.d/eth0
auto eth0
iface eth0 inet static
    address 192.0.2.10/24
    gateway 192.0.2.1
    dns-nameservers 192.0.2.53
```

```bash
sudo ifdown eth0; sudo ifup eth0    # применить (осторожно по ssh: ifdown отрежет дверь)
sudo ifreload -a                    # мягче: применить изменения
resolvectl status                   # кто сейчас разрешает имена
resolvectl query <имя>              # как резолвится прямо сейчас
```

---

## 14. Диски и файловые системы

```bash
lsblk -f                          # дерево дисков с ФС и UUID
lsblk -o NAME,SIZE,FSTYPE,MOUNTPOINT,UUID
df -hT                            # смонтированное и заполнение
findmnt /srv                      # как именно смонтировано
```

### 14.1. fstab по UUID — и проверка до ребута

```bash
sudo blkid                        # UUID устройств
sudo mkfs.ext4 /dev/vdb1          # создать ФС (дважды проверить устройство!)
```

```text
# /etc/fstab: только по UUID — имена устройств не судьба
UUID=<uuid-раздела>  /srv/data  ext4  defaults,noatime  0 2
```

```bash
sudo mount -a                     # применить fstab без ребута
findmnt --verify                  # проверить fstab на согласованность — ДО перезагрузки
```

Железное правило: после правки fstab — `mount -a` и `findmnt --verify` до ребута. Опечатка в fstab — машина, которая не грузится.

### 14.2. LVM

```bash
sudo apt install lvm2
sudo pvcreate /dev/vdb            # физический том
sudo vgcreate vg_data /dev/vdb    # группа томов
sudo lvcreate -n lv_app -L 10G vg_data    # логический том
sudo mkfs.ext4 /dev/vg_data/lv_app
sudo lvextend -r -L +2G /dev/vg_data/lv_app   # расширить И продлить ФС одной командой (-r!)
sudo lvs / vgs / pvs              # снимки состояния
```

### 14.3. Здоровье диска

```bash
sudo apt install smartmontools
sudo smartctl -H /dev/vda         # вердикт: PASSED / FAILED
sudo smartctl -a /dev/vda | grep -i reallocated   # переназначенные сектора
```

---

## 15. Пакеты (APT)

```bash
sudo apt update                   # обновить списки, не сами пакеты
apt list --upgradable             # что можно поднять
sudo apt full-upgrade             # поднять всё, включая смены зависимостей
sudo apt install <пакет>
sudo apt remove <пакет>           # убрать, конфиги остаются
sudo apt purge <пакет>            # убрать вместе с конфигами
sudo apt autoremove --purge       # мусор от зависимостей — периодически
apt search <слово>                # поиск в репозиториях
apt show <пакет>                  # описание, зависимости, размер
apt policy <пакет>                # какая версия стоит и откуда доступна
dpkg -l | grep -i nginx           # установлен ли
dpkg -L <пакет>                   # файлы пакета по местам
dpkg -S /etc/hosts                # чей это файл
sudo apt-mark hold <пакет>        # заморозить версию (не тянуть апгрейдом)
sudo apt-mark unhold <пакет>
sudo debconf -f readline <пакет>  # диалоги установки в терминале
```

### 15.1. Формат deb822 — новые списки источников

Trixie идёт с deb822-форматом:

```yaml
# /etc/apt/sources.list.d/debian.sources
Types: deb
URIs: http://deb.debian.org/debian
Suites: trixie
Components: main contrib non-free non-free-firmware
Signed-By: /usr/share/keyrings/debian-archive-keyring.gpg
```

```bash
sudo apt modernize-sources        # перевести старые sources.list в deb822 с бэкапом
```

Старый монолитный `/etc/apt/sources.list` после `modernize-sources` остаётся с комментарием-заглушкой; источники правят в `sources.list.d/*.sources`.

### 15.2. Держать систему честной

```bash
sudo apt install unattended-upgrades   # автообновления безопасности
sudo dpkg-reconfigure unattended-upgrades
apt list --upgradable | wc -l          # размер backlog'а апгрейдов
```

---

## 16. SSH

### 16.1. Ключи — Ed25519, не RSA

```bash
ssh-keygen -t ed25519 -f ~/.ssh/lab_key -C "комментарий"
ssh-copy-id -i ~/.ssh/lab_key.pub <учётка>@<хост>   # доставить ключ на машину
ssh -i ~/.ssh/lab_key <учётка>@<хост>
```

В OpenSSH 10 ключи DSA больше не работают вообще — мигрировать старые на Ed25519.

### 16.2. Порядок правок сервера — железный

```bash
sudo nano /etc/ssh/sshd_config.d/50-hardening.conf   # правки — в drop-in каталоге
sudo sshd -t                      # ПРОВЕРКА конфига — всегда до перезапуска
sudo systemctl reload ssh         # только после чистой проверки
```

```text
# пример 50-hardening.conf
PasswordAuthentication no
PermitRootLogin no
X11Forwarding no
MaxAuthTries 3
AllowUsers <учётка>
```

`sshd -t` перед перезапуском — единственная защита от отрезания себя по ssh кривым конфигом.

### 16.3. Конфиг клиента — короче, чем флаги

```text
# ~/.ssh/config
Host mon
    HostName <хост>
    User <учётка>
    IdentityFile ~/.ssh/lab_key
```

```bash
ssh mon                           # теперь одной командой
scp файл mon:/tmp/                # и адреса становятся человеческими
```

### 16.4. rsync — перенос с умом

```bash
rsync -aHAX --delete --info=progress2 src/ mon:/srv/backup/src/
# -a рекурсивно+права+время  -H жёсткие ссылки  -A ACL  -X xattr
rsync -aHAX --delete --dry-run src/ mon:/srv/backup/src/   # СНАЧАЛА репетиция --delete
rsync -av --partial --progress большие/ файлы/            # докачка после обрыва
```

`--delete` без предварительного `--dry-run` — самая дорогая опечатка администратора. Репетируйте.

---

## 17. Фаервол (nftables)

В Trixie nftables — нативный брандмауэр; iptables — legacy-надстройка над ним. Работаем в nftables.

```bash
sudo apt install nftables
sudo nft list ruleset              # что в ядре прямо сейчас
```

### 17.1. Рабочий набор правил

```text
# /etc/nftables.conf
flush ruleset

table inet filter {
    chain input {
        type filter hook input priority 0; policy drop;
        iif lo accept
        ct state established,related accept
        tcp dport 22 ip saddr <кухня>/24 accept      # ssh — только из кухни
        tcp dport {80, 443} accept
        icmp type echo-request limit rate 5/second accept
    }
    chain forward {
        type filter hook forward priority 0; policy drop;
        # здесь же — NAT-правила для шлюза, если машина им является
    }
    chain output {
        type filter hook output priority 0; policy accept;
    }
}
```

```bash
sudo nft -c -f /etc/nftables.conf   # проверка синтаксиса ДО применения — всегда
sudo systemctl reload nftables      # применить из файла
sudo systemctl enable nftables      # пережить ребут — без enable правила в файле мертвы
```

Правило тех же фигур: правила правятся в файле, проверяются `nft -c -f`, применяются reload'ом. Править вживую `nft add rule` — способ потерять конфиг при первом ребуте.

---

## 18. Ядро и тюнинг

### 18.1. sysctl — в каталоге, не в монолите

В Trixie `/etc/sysctl.conf` системной загрузкой не читается — только `--system`. Живые файлы: `/etc/sysctl.d/*.conf`.

```bash
sudo sysctl -a | grep somaxconn    # посмотреть текущее значение
sudo tee /etc/sysctl.d/50-net.conf <<'EOF'
net.core.somaxconn = 4096
net.ipv4.tcp_congestion_control = bbr
EOF
sudo sysctl --system               # применить всё дерево конфигов
sudo sysctl net.core.somaxconn     # проверить конкретное
```

### 18.2. Лимиты файлов

Не через `/etc/security/limits.conf` для сервисов — они systemd-службам безразличны. Для демона — в юните:

```ini
[Service]
LimitNOFILE=65535
```

```bash
ulimit -n                          # лимит текущей оболочки
cat /proc/<PID>/limits             # фактические лимиты живого процесса
```

---

## 19. Бэкапы

```bash
sudo apt install restic
restic init --repo /srv/backup/restic    # инициализировать репозиторий
restic -r /srv/backup/restic backup /srv/data --tag daily
restic -r /srv/backup/restic snapshots    # список снапшотов
restic -r /srv/backup/restic restore latest --target /tmp/restore   # ПРОВЕРКА восстановления
restic -r /srv/backup/restic forget --keep-daily 7 --keep-weekly 4   # ротация
```

Правило честное: бэкап, который ни разу не восстанавливался, — это гипотеза. Периодическая проверка `restore` — часть процедуры, а не сверхусилие.

Ручная синхронизация каталога состояния — rsync по образу раздела 16.4: `-aHAX --delete` с предварительным `--dry-run`.

---

## 20. Переводчик старых привычек

| В старых руководствах | В Debian 13 (Trixie) | Что изменилось |
|---|---|---|
| `ifconfig`, `route` | `ip addr`, `ip route` | net-tools мёртв и не ставится |
| `netstat -tlnp` | `ss -tlnp` | тот же мёртвый пакет |
| `service <служба> restart` | `systemctl restart <служба>` | обёртка жива, но не учим её |
| `chkconfig` | `systemctl enable/disable` | rpm-мир |
| `iptables` | `nftables` (`nft`) | iptables в Trixie — legacy-надстройка |
| правка `/etc/sysctl.conf` | `/etc/sysctl.d/*.conf` + `sysctl --system` | монолит в Trixie не читается |
| `limits.conf` для демонов | `LimitNOFILE` в юните | limconf до systemd не доходит |
| `last`, `lastlog` | `wtmpdb last`, `lastlog2` | в Trixie смена механизмов учёта |
| правка `/etc/resolv.conf` руками | `resolvectl`, systemd-resolved | правится резолвером, руками — гонка |
| `/etc/network/interfaces` монолитом | `interfaces.d/*.cfg` | drop-in-паттерн повсюду |
| `mkfs.ext4 /dev/sda1` вслепую | сначала `lsblk -f`, потом mkfs по UUID | имена дисков не судьба |
| RSA 2048 для ssh | Ed25519 | короче, быстрее, стандарт |
| `apt list --installed | grep` | `dpkg -l \| grep` | работает всегда, apt-вариант бывает лукавит |
| `/tmp` на диске | `/tmp` — tmpfs | в Trixie по умолчанию; чистится при ребуте |
| `crontab` для всего | systemd timers (+ cron жив) | таймеры видны в `list-timers` и в журнале |
| DSA-ключи | только Ed25519/RSA | в OpenSSH 10 DSA выключен окончательно |
| `mysql_secure_installation` | настройка MariaDB руками/ролью | утилита переименована, логика у сервиса |
| `mysqldump`, `mysql` | `mariadb-dump`, `mariadb` | MariaDB сменила префикс |
| `screen` | `tmux` | живее и скриптуемее |
| `ntpd` | `chrony` | дефолт Debian |

---

## 21. Сценарии диагностики

### 21.1. Служба не стартует

```bash
systemctl status <служба> -n 30        # состояние и хвост журнала
journalctl -u <служба> -b -n 100       # журнал с момента загрузки
systemd-analyze verify <служба>.service   # юнит на ошибки
# если упало с exit-code — сверить код с документацией службы,
# если конфиг — временно запустить вручную с теми же правами и прочитать stderr
```

### 21.2. Диск полон

```bash
df -hT                                     # где именно
du -h --max-depth=1 /var | sort -h | tail  # спускаться вглубь по самому толстому
lsof +L1                                   # файлы, УДАЛЁННЫЕ, но держимые процессами —
                                           # место не освободилось, хотя rm прошёл
lsof +D /var/log 2>/dev/null | head        # кто держит логи
# удалили лог, место не ушло → рестарт держащего процесса (или truncate: : > файл)
sudo journalctl --vacuum-size=1G           # журнал — частый виновник
```

### 21.3. Порт занят

```bash
ss -tlnp | grep ':<порт>'                  # кто слушает
lsof -i :<порт>                            # то же с полными путями
fuser -v <порт>/tcp                        # PID по порту (пакет psmisc)
```

### 21.4. Машина тормозит

```bash
uptime                                     # load против nproc
top                                        # M — память, P — CPU
free -h                                    # память и swap
iostat -x 2 5                              # диск: await и util (пакет sysstat)
systemd-cgtop                              # потребление по cgroups
dmesg -T | tail -50                        # ядро о OOM и ошибках говорит здесь
```

### 21.5. Что изменилось после ребута

```bash
systemctl --failed                         # что не поднялось
journalctl -b -1 -p err                    # ошибки предыдущей загрузки
systemd-delta                              # что переопределено в конфигах
sudo diff /etc/nftables.conf.bak /etc/nftables.conf   # сверка с бэкапом, если он есть
```

### 21.6. Кто заходил

```bash
w                                          # сейчас на машине
wtmpdb last -n 20                          # последние входы (Trixie)
sudo lastlog2 | grep -v "Never"            # последние входы каждой учётки
journalctl -u ssh -n 100                   # история ssh-доступа
```

---

## 22. Шпаргалка

| Задача | Команда |
|---|---|
| Система | `hostnamectl`, `cat /etc/debian_version`, `uname -a` |
| Помощь | `man 5 файл`, `apropos слово`, `dpkg -S путь` |
| Обновление | `sudo apt update && sudo apt full-upgrade` |
| Файлы | `ls -lAhF`, `cp -a`, `stat`, `df -hT`, `du -sh` |
| Поиск | `locate`, `find`, `grep -rn`, `xargs -0` |
| Текст | `less +F`, `sed -i.bak`, `awk -F:`, `column -t` |
| Архивы | `tar --zstd -cf/xf/-tf` |
| Учётки | `adduser`, `usermod -aG`, `getent`, `id` |
| sudo | фрагмент в `/etc/sudoers.d/` + `visudo -c -f` |
| Права | `chmod 640/755/2770`, `getfacl`/`setfacl`, `getcap` |
| Процессы | `ps aux`, `pgrep -a`, `lsof -i :<порт>`, `kill -TERM` |
| Нагрузка | `uptime` vs `nproc`, `top`, `systemd-cgtop` |
| Службы | `systemctl status/enable --now`, `systemctl cat` |
| Drop-in | `systemctl edit <служба>` |
| Таймеры | `systemctl list-timers --all` |
| Юниты | `systemd-analyze verify` |
| Логи | `journalctl -u <служба> -f`, `-b -1`, `--vacuum-size` |
| Сеть | `ip -br addr`, `ss -tlnp`, `mtr -rw`, `dig`, `nc -zv` |
| Диски | `lsblk -f`, `fstab` по UUID, `mount -a`, `findmnt --verify` |
| LVM | `lvextend -r`, `lvs/vgs/pvs` |
| Диск здоровье | `smartctl -H /dev/vda` |
| Пакеты | `apt policy`, `dpkg -S`, `apt-mark hold`, `modernize-sources` |
| SSH | ключ Ed25519, `sshd -t` ДО reload, `~/.ssh/config` |
| rsync | `-aHAX --delete` после `--dry-run` |
| Фаервол | файл → `nft -c -f` → `reload` → `enable` |
| sysctl | `/etc/sysctl.d/*.conf` + `sysctl --system` |
| Бэкап | `restic backup` + периодический `restore`-тест |

---

*Справочник собран 20.12.2026 под Debian 13.8. Проверяйте версии пакетов через `apt policy` — точечные релизы живут своей жизнью.*

# Справка: Р-2, этап 3 — lint-проход ролей (18.12)

> Соавторская версия. Замысел и решения — Rikordi; прогон и правки — Алиса Клемм.
> Решение Rikordi 18.12: молекула — на mon (docker там же, где Ansible);
> ноутбук — только виртуализация и git. Прогонов molecule в песочнице не было
> (драйвер требует docker) — lint и синтаксис проверены статически.

## Баг, найденный первым же прогоном
- `ansible.cfg`: `vault_password_file = ~/.vault-pass   # комментарий…` —
  inline-комментарий входит в значение: Ansible искал файл с таким именем.
  Каждый запуск плейбуков падал бы до vault. Комментарий перенесён на
  отдельную строку. (host_key_checking был исправлен так же в v11.4.)

## Роль mariadb: фантомные модули и параметры
- `community.mysql.db/user/replication/query` — таких имён не существует:
  в 2026-м коллекция переименована в `ansible.mysql` (модули `mysql_*`),
  `community.mysql` — шим из redirect-ов (снимут в 6.0).
- Параметры подписки в 5.x переименованы: `master_*` → `primary_*`.
- Выправлено: роль `mariadb`, `requirements.yml` (пин ansible.mysql >=5.2,<6.0),
  гл. 3 (список коллекций) и гл. 6 (6.5, строка в 6.10). Кандидат 5 — в реестре.
- Прогон `molecule`/плейбуков на mon подтвердит resolving — за Rikordi.

## Линт: было 84 нарушения → 0 (после осознанных пропусков)
- **Правки:** режимы файлов (07 задач) — vitrina.cnf 0640 root:www-data,
  nftables/keepalived/лог-формат/udev 0644; капитализация имён задач (4);
  `role_name` в meta fs/net-tune → `fs_tune`/`net_tune` (каталог не трогали).
- **Пропуски — осознанные (`.ansible-lint`):** `var-naming[no-role-prefix]` —
  переменные сред (lab_users, fw_base, fw_role_ports, db_master_host) —
  инвентарные декларации по договору гл. 4; переименование разрушило бы
  главы 3–6. `schema[meta]` — каталог роли по уставу п. 12.
- **`.yamllint`:** выравнивание потока-таблицы разрешено (commas/braces).

## Мина fs-tune разряжена
- Было: task replace с regexp «(?<!noatime,)\s+» → « noatime,» и when: false —
  при включении корёжил бы fstab (каждый пробельный пропуск → « noatime,»).
- Стало: корректный механизм — декларативный список `fs_tune_noatime_paths`
  (default []), replace добавляет `noatime` в поле opts строки fstab с
  lookahead-защитой от дубля, backup: true, when: false сохранён (включит
  гл. 11 по замерам). Регэксп проверен на тестовых fstab-строках.

## molecule на mon — методика (из Р-2 этапа 2)
- `pipx inject ansible` уже на mon; коллекции — `ansible-galaxy collection
  install -r requirements.yml`.
- Прогоны: по одной роли (`molecule test` из каталога роли), после каждого —
  `docker system prune -f`; параллельные прогоны на 2 ГБ — нет.
- Заготовки Rikordi не менялись (driver docker, образ docker-debian13-ansible);
  содержательные проверки в боевых ролях — по следам из листов Р-2 этапа 1.

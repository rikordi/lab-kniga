# group_vars/all — секреты, нужные двум парам (гл. 8)

Файл `vault.yml` создаётся на `mon` и в набор не входит: в репозитории живёт
только шифровка. Команда (от Rikordi, на mon):

    ansible-vault create inventories/dev/group_vars/all/vault.yml

Ожидаемые переменные:

- `vault_redis_pass` — пароль Redis (гл. 8): нужен и db-паре (`requirepass`/
  `masterauth`), и web-паре (session.save_path, redis.php) — потому и живёт
  в `all`, а не в `db`: секрет один, источник один.

Секреты db-пары (база, реплика) — в `group_vars/db/vault.yml` (README рядом).
Ключ vault — на `mon`: `~/.vault-pass` (chmod 600, вне git); копия — вне лабы.

- `vault_zabbix_db` — пароль учётки БД мониторинга Zabbix (гл. 9; вердикт
  Rikordi 19.12, 20:22: БД — на боевых мощностях, паре MariaDB). Учётка `zabbix`
  с правами только на базу `zabbix`, вход — только с `mon`.

# group_vars/all — секреты, нужные всем (гл. 8–9)

Файл `vault.yml` создаётся на `mon` и в набор не входит: в репозитории живёт
только шифровка. Команда (от Rikordi, на mon):

    ansible-vault create inventories/dev/group_vars/all/vault.yml
    # или правка существующего:
    ansible-vault edit inventories/dev/group_vars/all/vault.yml

Ожидаемые переменные:

- `vault_redis_pass` — пароль Redis (гл. 8): нужен и db-паре (`requirepass`/
  `masterauth`), и web-паре (session.save_path, redis.php) — потому и живёт
  в `all`, а не в `db`: секрет один, источник один.
- `vault_zabbix_db` — пароль пользователя БД мониторинга (гл. 9): база и
  пользователь `zabbix` в PostgreSQL на mon.

Секреты db-пары (база, реплика, пользователь наблюдения `vault_zabbix_mon`) —
в `group_vars/db/vault.yml` (README рядом).
Ключ vault — на `mon`: `~/.vault-pass` (chmod 600, вне git); копия — вне лабы.

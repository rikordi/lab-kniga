# group_vars/db — секреты db-пары (гл. 6)

Файл `vault.yml` создаётся на `mon` и в набор не входит: в репозитории живёт
только шифровка. Команда (от Rikordi, на mon):

    ansible-vault create inventories/dev/group_vars/db/vault.yml

Ожидаемые переменные (имена — договор роли mariadb и шаблона db.php.j2):

- `vault_repl_pass` — пароль учётки репликации (`repl`);
- `vault_vitrina_db` — имя базы витрины (`vitrina`);
- `vault_vitrina_pass` — пароль учётки приложения (`vitrina`).

Ключ vault — на `mon`: `~/.vault-pass` (chmod 600, вне git); путь прописан в
`ansible.cfg`. Копия ключа — вне лабы: если `mon` сгорит вместе с ключом,
шифровки в git станут камнем.

- `vault_zabbix_mon` — пароль пользователя наблюдения `zabbixmon` (гл. 9):
  читать отставание реплики агенту нужно без чужих прав — роль `zabbix` создаёт
  пользователя с `REPLICATION SLAVE ADMIN` и этим паролем.

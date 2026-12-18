# Роль mariadb

> Соавторская версия. Замысел и решения — Rikordi; черновик и техническая правка — Алиса Клемм.

- **Назначение:** MariaDB-пара: репликация GTID, read_only, учётки по наименьшим правам
- **Статус:** боевая (гл. 6).- **Ключевые переменные:** `db_role`, `db_server_id`, `db_bind_addr`, `vault_repl_pass`, `vault_vitrina_db`, `vault_vitrina_pass` (полная декларация — в `defaults/main.yml` и инвентаре).
- molecule: сценарий в `molecule/default/` — converge применяет роль, verify проверяет след.
Рефакторинг (этап 1, 18.12): единый скелет — `meta/`, `README.md`, `molecule/` — по решению Р-2.

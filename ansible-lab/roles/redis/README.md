# Роль redis

> Соавторская версия. Замысел и решения — Rikordi; черновик и техническая правка — Алиса Клемм.

- **Назначение:** Redis 8.0.2 из репозитория Debian 13 — сессии PHP (через VIP db-пары, гл. 8) и кэш чтения карточек.
- **Статус:** боевая (гл. 8). Роль живёт в паре базы: `db_role` из инвентаря решает master/replica — смена ролей пары (учение №6) тот же коммит `host_vars`, что и для MariaDB.
- **Ключевые переменные:** `redis_fw_ports` (6379 для web и двери репликации), `redis_requirepass` (vault — `group_vars/all/vault.yml`), `db_role`, `vip_peer` (инвентарь).
- molecule: converge (с vars молекулы: `db_role: active`), verify — `redis-cli ping` → PONG, конфиг на месте, служба активна.

## Соседство с nftables
Redis слушает 0.0.0.0:6379, периметр — nftables (двери из `redis_fw_ports` рендерит common). Пароль из vault; в песочнице — protected-mode без пароля.

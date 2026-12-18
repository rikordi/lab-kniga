# Роль vip

> Соавторская версия. Замысел и решения — Rikordi; черновик и техническая правка — Алиса Клемм.

- **Назначение:** keepalived: VIP пар по декларации, health-check сервиса
- **Статус:** боевая для db-пары (гл. 6); lb-пара — гл. 7.- **Ключевые переменные:** `db_role`, `vip_db`, `vip_iface`, `vip_src`, `vip_peer`, `vip_priority` (полная декларация — в `defaults/main.yml` и инвентаре).
- molecule: сценарий в `molecule/default/` — converge применяет роль, verify проверяет след.
Рефакторинг (этап 1, 18.12): единый скелет — `meta/`, `README.md`, `molecule/` — по решению Р-2.

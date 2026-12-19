# Роль zabbix

> Соавторская версия. Замысел и решения — Rikordi; черновик и техническая правка — Алиса Клемм.

- **Назначение:** диспетчерская (гл. 9): агент Zabbix 2 на всех узлах, серверный стек — только mon
- **Статус:** боевая (гл. 9).
- **Ключевые переменные:** `zabbix_mode` (agent/server), `zabbix_server_addr`, `zabbix_ui_root`,
  `zabbix_fw_ports` (декларация 10051/80), `vault_zabbix_db`, `vault_zabbix_mon` (vault — README рядом).
- **Компоненты (репо Debian 13, п. 6):** zabbix-agent2 и zabbix-server-pgsql 7.0.22 LTS, PostgreSQL 17,
  морда — nginx + php8.4-fpm. Zabbix 8.0 LTS (11.2026, repo.zabbix.com) — вариант Б, на вердикте.
- **molecule:** агентный режим (полная проверка следа); серверный стек — учением на mon (БД-импорт в контейнере — граница молекулы).
- Рефакторинг (этап 1, 18.12): единый скелет — `meta/`, `README.md`, `molecule/` — по решению Р-2.

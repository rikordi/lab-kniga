# Лист прохода — глава 9 (v1.0 → v1.1)

Глава 9 написана (v1.0, сборка v11.13) и утверждена словом Rikordi 19.12 (20:22). Файл: `kniga/09-chapter-monitoring.md` (переименован по вердикту п. 3).

## Вердикты Rikordi 19.12 (20:22) — вшито в v11.14

- п. 1 — Zabbix 8.0 LTS из официального репозитория Zabbix (repo.zabbix.com; Deb822 + ключ); БД мониторинга — на паре базы (MariaDB, GTID-репликация), PostgreSQL — упоминание при отдельных мощностях; `community.postgresql` из requirements.yml снята.
- п. 2 — ACME: отдельная дверь 9000 (`https://mon:9000/acme/`); pki defaults согласованы.
- п. 3 — файл главы переименован везде, включая план стенда (правится на месте).
- п. 4 — морда Zabbix по 80 с ноутбука до УЦ.
- п. 6 (уточнение) — «из репо дистрибутива» — приоритет, не запрет (9.2).

## Вопросы на вердикт (из v1.0)

1. Схема `server.sql.gz` ищется ролью по двум путям (8.0: `/usr/share/zabbix/sql-scripts/mysql/`, Debian-пакет: `/usr/share/zabbix-sql-scripts/mysql/`) — ок ли find-подход?
2. `zabbix-nginx-conf` НЕ ставим — роль рендерит свой vhost (80) и symlink к нему; ок?
3. Импорт схемы — от root через сокет на первичном узле (SUPER в сессии; `log_bin_trust_function_creators` не нужен) — ок?
4. Дверь 3306 от mon уже в декларации mariadb («mon — мониторинг, гл. 9») — роль zabbix отдельную дверь не объявляет.
5. Учётка `zabbixmon@localhost` с `REPLICATION SLAVE ADMIN` (не `REPLICATION SLAVE`) — на db-узлах, для `vitrina.repl.lag`.
6. База `zabbix` — utf8mb4 / utf8mb4_bin; таблица `users` — маркер «схема уже на месте» (idempotent).
7. В утверждённых гл. 3 и гл. 6 остались упоминания `community.postgresql` в списке коллекций — после снятия коллекции из requirements.yml это расходится с репо; правка — по строке в каждой главе, на ваш вердикт.

## Прогон

- Роль zabbix: molecule — агентный режим (пакет, Server/ServerActive, 10050, репозиторий на месте, zabbix_server.conf отсутствует).
- Серверный стек (zabbix_mode: server) — учение на mon (гл. 9.14): пинги 7/7, морда 80, схема, UserParameters.
- Линт: yamllint 0, ansible-lint 0 (сборка v11.14).

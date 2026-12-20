# Карта архива — 20.12

> Пара истины: **master_kontekst v44 ↔ kniga_struktura v28**. Прежние пары v43/v27, v42/v26, v41/v25, v40/v24, v39/v23, v38/v22, v37/v21, v36/v20, v35/v19, v34/v18, v33/v17, v31/v15, v30/v15, v29/v14, v28/v13 и v26/v11 — в `archive/`.

| Раздел | Файлы | Примечание |
|---|---|---|
| kniga/ | пролог (`prolog.md`, v2.3), toc, главы 0–11 (гл. 9 — `09-chapter-monitoring.md`; 8¾ — `08.75-chapter-kvm.md`; гл. 10 — `10-chapter-network.md`; гл. 11 — `11-chapter-storage.md`), интерлюдия 5¾, мудрости | позывной Rikordi везде; шапки чисты |
| docs/ | master v44, struktura v28, karta-arkhiva, stand_build_plan (без версионности в имени — Rikordi 19.12) | истина; карта архива и план стенда живут здесь (слово Rikordi 19.12) и версионируются; план — без версионности в имени (Rikordi 19.12, ~22:00), правится на месте по слову 21:18 |
| progon/ | prohod-0-1 … prohod-9 (8 листов) | слово Rikordi 19.12: листы прохода переехали из spravki/ |
| spravki/ | cheklist-klon-boot.md, git-osnovy.md, ansible-osnovy.md, kvm-instrukciya.md, kvm-glava-predlozhenie.md, kubernetes-instrukciya.md, replikaciya-async-semisync.md и др. | версия чек-листа снята; kvm-пара — ответвление Rikordi; rol-refaktoring-3/4.md и stil-prohoda.md списаны (19.12, ~22:30) |
| ansible-lab/ | инвентарь, плейбуки, 17 ролей | боевые 13: common, web, app, mariadb, vip, lb, redis, nfs, docker, dns, zabbix + сквозные net-tune (гл. 10), fs-tune (гл. 11); заготовки: pki, wordpress, backup, deploy |
| archive/ | master v43, struktura v27, master v42, struktura v26, master v41, struktura v25, master v40, struktura v24, master v39, struktura v23, master v38, struktura v22, master v37, struktura v21, master v36, struktura v20, master v35, struktura v19, master v34, struktura v18, master v33, struktura v17, master v32, struktura v16, master v31, struktura v15, master v30, master v29, struktura v14, master v28, struktura v13, master v26, struktura v11, cheklist-klon-boot-v5.md | пара v41/v25 сменена словом Rikordi 20.12 (20:52 — сборка v11.22); пара v40/v24 сменена словом Rikordi 19.12 (23:01 — сборка v11.21); пара v39/v23 сменена словом Rikordi 19.12 (22:41 — сборка v11.20); пара v38/v22 сменена словом Rikordi 19.12 (22:31 — сборка v11.19); пара v37/v21 сменена словом Rikordi 19.12 (22:11 — сборка v11.18); пара v36/v20 сменена словом Rikordi 19.12 (21:37 — сборка v11.17); пара v35/v19 сменена словом Rikordi 19.12 (21:18 — сборка v11.16); пара v34/v18 сменена словом Rikordi 19.12 (20:53 — сборка v11.15); пара v33/v17 сменена вердиктом Rikordi 19.12 (20:22 — сборка v11.14); v32/v16 — истина набора v11.12, переехала при сборке v11.14; пара v31/v15 сменена 19.12 (сборка v11.12); v26/v11 восстановлены по решению Rikordi; точка отсчёта 17.12 |

## Пометки

- Глава 5, раздел 5.8 — Битрикс-рассказ вшит дословно (сверка с заготовкой пройдена).
- Ловушка 5.9: заказы web-01 и web-02 не видят друг друга — заделы глав 6 и 8.
- Адресация по истине (раздел 5): mon .10, web .21/.22, db .31/.32, lb .41/.42, VIP db .20, VIP lb 172.30.10.50.
- Интерлюдия 5¾ утверждена 18.12: bare на mon, деплой mon → web, роль `app` — окружение; код — конвейер `/usr/local/bin/vitrina-deploy` (мастер-копия — `ansible-lab/roles/deploy/files/`).
- Глава 6 утверждена 18.12: MariaDB 11.8 (GTID), vault — Р-1.2, VIP db-пары 10.10.20.20, учение №6 вшито (6.8), ловушка 5.9 погашена (6.11).
- Рефакторинг ролей (Р-2, этап 1, 18.12): скелет meta/README/molecule на всех ролях; прогоны — этап 2.
- Глава 8 утверждена 19.12: сессии — Redis через VIP, кэш карточек, NFSv4-шара, конвейер v2 (`rsync -x`); пролог v2.2 — «сессии — Redis» (пересмотр первоначального плана, слово Rikordi 19.12).
- Глава 9 утверждена словом Rikordi 19.12 (20:22), v1.1: Zabbix 8.0 LTS из официального репозитория Zabbix (repo.zabbix.com; Deb822 + ключ), БД мониторинга — на боевых мощностях (пара MariaDB, схема `zabbix` реплицируется GTID; PostgreSQL — упоминание при отдельных мощностях), ACME — отдельная дверь 9000, морда по 80 до УЦ, файл главы — `09-chapter-monitoring.md` (везде, включая план v5). Роли `dns`/`zabbix` — боевые.
- Режим docs (слово Rikordi 19.12, 01:19): karta-arkhiva и план стенда живут в `docs/` и версионируются; просмотр и обновление — на каждой сборке.
- Батч 4 этапа Р-3 вшит (v11.21, слово Rikordi 19.12 23:01): гл. 7 v1.1 (+27%), гл. 8 v1.3 (+27%), гл. 9 v1.2 (+27%).
- Заметка v11.23: строки пары и каталогов в этой карте на сборке v11.22 не
  обновились (остались v41/v25) — догонено в v11.23: пара v43/v27, архив — v42/v26.
- Сборка v11.23 (слово Rikordi 20.12 21:49): повторный прогон 8¾ (v1.3, 4 дефекта
  сняты); гл. 10 «Сеть под нагрузкой» написана v1.0; роли net-tune (переработка,
  декларация в /etc/sysctl.d) и web (лимиты с примеркой) обновлены; мост гл. 9
  исправлен (бэкапы — гл. 13); очередь — главы 11–14. Гит: пуша v11.22 в репо нет
  (main = v11.21 + git-osnovy) — сборка на моей v11.22, сверить после пуша Rikordi.
- Батч 5 этапа Р-3 вшит (v11.22, слово Rikordi 20.12 20:52): 8¾ v1.2 (+39%); вердикт по 8¾ получен; термин «устав» → «правила» на всём живом наборе; справки git-osnovy (переработка Rikordi) и cheklist-klon-boot вычитаны; этап Р-3 по написанным главам завершён.
- Что ожидает глав: гл. 10–14; kvm-ответвление (вариант А или Б — вердикт Rikordi); включение DNS как resolver на узлах — следующий проход.

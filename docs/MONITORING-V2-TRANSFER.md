# Monitoring V2: пакет перенесення й тестування — 2026-10-06

Готовий локальний пакет; на хостингу нічого не виконано. Призначення — перейти з V1 на нову структуру, перевірити роботу, потім окремо змінювати візуал.

## Звідки взято файли

Перевірено фактичний Git: останній коміт `dbe2997` (`[upd] lang supbot fix`, 2026-10-06 11:35 Kyiv) містить **58 змінених файлів**, включно з великим патчем V2. Його батьківський baseline — `d793da4` від 2026-10-05. Окремого коміту V2 між ними немає.

До runtime пакета відібрано **36 файлів** V2 та інтеграції Site/HTTP/API. **7 старих runtime файлів треба видалити на хостингу окремо.** ZIP не видаляє старі файли.

Взято поточний working tree, а не просто export HEAD: чотири Monitoring файли також містять актуальне виправлення Kyiv display (`MonitoringTime.php`, `MonitorEvents.php`, `MonitoringController.php`, `show.blade.php`). Відтак V2 не повертає старі часові preferences поверх Києва.

`lang/en/portal.php` і `lang/uk/portal.php` у цьому коміті лише змінюють текст `support.request.company_hint` і не є залежностями V2. До пакета їх не включено. Також не включено tests/docs, `.env`, vendor, storage, cache і вже перенесений основний мініпатч часу. Існуючі файли core часу лишаються на хостингу.

## Що переносити

Архів `monitoring-v2-runtime.zip` містить тільки файли для роботи застосунку, зі шляхами від кореня Laravel:

| Область | Що перенести | Кількість |
| --- | --- | ---: |
| `app/Modules/Monitoring/` | Усі актуальні файли модуля в архіві | 25 |
| `resources/views/portal/monitoring/` | П'ять актуальних шаблонів | 5 |
| `app/Modules/Site/` | Тільки три файли інтеграції зі списку нижче | 3 |
| `app/Modules/Shared/Http/SafeHttp.php` | Оновлений спільний HTTP helper | 1 |
| `routes/api.php` | Підключення Heartbeat API | 1 |
| `database/migrations/2026_10_05_000001_install_monitoring_v2.php` | Єдина нова міграція | 1 |

Розпакувати й перенести із збереженням структури. Для Site/Shared/routes/database замінювати конкретні файли, не цілі папки. Старі історичні міграції не видаляти. Немає змін composer/npm dependencies: новий frontend build для цього пакета не потрібен. `AppServiceProvider`, `app/Console/Kernel.php` і `routes/web.php` уже підключають модуль у baseline, їх додатково переносити не потрібно за умови, що на хостингу є актуальний V1 baseline.

`UPLOAD-FILES.txt` — точний перелік; `DELETE-FILES.txt` — лише сім застарілих файлів; `SHA256SUMS.txt` — hashes файлів; `SOURCE.txt` — provenance. MD/TXT матеріали зберігати локально, у webroot вони не потрібні. На хостингу не повинно бути окремих локальних змін, яких немає в поточному проєкті; якщо є, спочатку звірити конкретні файли.

## Єдина міграція і старі дані

Міграція `2026_10_05_000001_install_monitoring_v2.php` викликає `MonitoringInstaller`. Вона сама виконує очищення й установлення V2 — окремі DROP/UPDATE або ручне видалення таблиць не потрібні.

1. До видалення зберігає durable manifest: non-deleted Site enabled intent, explicit URL/status/content/recipients та global recipient IDs.
2. Видаляє тільки allowlist таблиць V1: `monitoring_notifications`, `monitoring_checks`, `monitoring_daily`, `monitoring_metrics`, `monitoring_periods`, `monitoring_spans`, `monitoring_states`, `monitoring_incidents`, `monitoring_runs`, `monitoring_settings`.
3. Створює нові Monitoring таблиці. Деякі назви повторно використовуються, але з V2 schema; чотири legacy таблиці notifications/checks/daily/metrics більше не потрібні й не відновлюються.
4. Для чинних сайтів створює Primary HTTP monitors; старий disabled intent збережено. Нові states починаються з UNKNOWN, інтервал успадковується від global default 300s; старі custom interval/timeout/threshold не переносяться. Soft-deleted Site отримує primary після restore.
5. Прибирає дев'ять старих monitoring columns із `sites`: `monitoring_enabled`, `monitoring_interval`, `monitoring_timeout`, `monitoring_failure_threshold`, `monitoring_status_codes`, `monitoring_content`, `monitoring_url`, `monitoring_recipient_ids`, `monitoring_revision`. `monitoring_enabled` надалі працює через relation/input projection.

**V1 історія перевірок, інцидентів і статистика видаляються; статистика V2 починається з activation.** Бізнесові Site IDs/URLs/credentials/company/FTP/Hosting relations, users, Support, audit, ревізії й історія керування не видаляються. Моніторинг не надсилає команди remote control.

Нові основні сутності: `monitoring_monitors`, `monitoring_states`, `monitoring_periods`, `monitoring_spans`, `monitoring_rollups`, `monitoring_incidents`, `monitoring_diagnostics`, `monitoring_events`, `monitoring_deliveries`, `monitoring_certificates`, `monitoring_heartbeat_credentials`, settings/default/monitor recipient relations і runs. `monitoring_v2_install` та manifest — службові markers для завершення/повтору cutover, їх не видаляти вручну.

## Порядок на хостингу

Команди виконуються з кореня Laravel застосунку, через hosting PHP CLI. Нижче `php` означає перевірений hosting PHP binary; `/private/...` — існуючий приватний writable каталог поза webroot, замінити на свій абсолютний шлях.

### 1. Перед перенесенням

- Зробити consistent backup усієї DB і копію поточного коду, приватно зберегти `.env` та незмінний `APP_KEY`; перевірити відновлення на копії.
- Виконати `php artisan migrate:status`. Усі попередні міграції baseline, включно з `2026_09_19_000001_extend_site_monitoring.php`, мають бути applied. Якщо ні — зупинитися й звірити hosting baseline; не запускати весь pending migration list навмання.
- Зупинити старий Monitoring cron і maintenance workers, дочекатися завершення процесів. Заблокувати Site create/edit/delete/restore, Monitoring writes і ручні перевірки на час upload/cutover; не відкривати сторінки з новим кодом до готової schema. Для простого FTP upload допустиме коротке maintenance window всього порталу (`php artisan down` до upload, `php artisan up` після verify). У цьому варіанті webhooks тимчасово отримуватимуть 503; налаштування ботів/URLs не змінювати.
- PHP web/CLI ≥8.2, MySQL ≥5.7, curl/openssl/PDO MySQL, `proc_open`, доступний PHP CLI для DNS worker, `stream_socket_client`, вихідний DNS/HTTP(S)/TCP/Telegram API, коректний CA/TLS. Локально MySQL 5.7.44 перевірений раніше, hosting runtime ще не перевірено.
- Якщо PHP CLI для DNS worker не знаходиться з web PHP, встановити тільки `MONITORING_PHP_CLI=/actual/absolute/path/to/php` у чинному `.env`. Сам `.env` не замінювати. SSL lifecycle потребує verified PEM certinfo у hosting cURL; TLS verification не вимикати.

### 2. Перенести код і видалити obsolete файли

Перенести всі 36 файлів архіву, потім видалити рівно 7 файлів `DELETE-FILES.txt`. Не копіювати старі Monitoring services назад. Не запускати old/new workers одночасно. ZIP розпаковується в корінь застосунку, де лежить `artisan`, а не в public.

Якщо autoloader встановлений у authoritative mode, виконати `composer dump-autoload --optimize` зі вже встановленими залежностями. Потім:

```sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan monitoring:verify --save=/private/monitoring-v2-before.json
```

Нова verify команда підтримує `--save` до V2 schema. Вона зберігає counts/hashes бізнесових таблиць і не замінює backup. Якщо шлях уже існує — вибрати новий приватний filename, не затирати baseline. Не продовжувати при помилці команди.

### 3. Перейти на V2 і перевірити

```sh
php artisan migrate --path=database/migrations/2026_10_05_000001_install_monitoring_v2.php --force
php artisan monitoring:verify --baseline=/private/monitoring-v2-before.json
php artisan migrate:status
```

Очікується: migration applied; `monitoring_v2_install.stage=complete`; verify `Business baseline and V2 initialization verified; credentials decrypt.`

Якщо відбувся частковий MySQL DDL збій, виправити причину й повторити **ту саму path migration command**. Installer продовжує з marker stage. Не видаляти markers, не робити `migrate:fresh`, rollback старих міграцій, `db:seed`, UserSeeder або `key:generate`. Успішно завершений installer повторно не очищає V2.

Якщо baseline differs — перевірити конкретні таблиці. Support/webhooks/cron можуть легітимно змінювати business rows між snapshots, але це не підстава автоматично ігнорувати відмінність. Оцінювати реальні зміни окремо.

Після успішної перевірки повернути доступ/`php artisan up`, якщо застосовували maintenance mode. Відновити config/route cache, якщо так робить ваш hosting deployment; restart існуючих довгоживучих workers/OPcache відповідно до hosting setup. Monitoring cron поки лишити вимкненим.

### 4. Перевірити портал і почати тестування

1. Зайти Admin/PM у Monitoring: список, Primary HTTP, UNKNOWN/paused відповідно до збереженого enabled intent, Settings і відповідальні. Звірити кількість чинних Site primary monitors. Відкрити старі Site картки й перевірити Primary toggle та manual diagnostic.
2. Admin/PM мають доступ до Monitoring; Developer — до дозволених Site форм і manual diagnostic без monitoring.read/sites.control. Перевірити незмінність URL, company, FTP/Hosting/password access, support, revisions/control history.
3. Спершу перевірити runtime ручною HTTP diagnostic на контрольованому test Site. Manual check лише діагностика: він не переводить automatic state в UP і не створює автоматичний інцидент. Якщо DNS/proc_open/CA/certinfo недоступні — усунути runtime проблему до cron.
4. Для автоматичних сценаріїв створити контрольований test monitor із власним linked Telegram recipient. **`monitoring:run` обробляє всі due enabled monitors і може доставляти Telegram, а не тільки тестовий.** Перед першими runner запусками переглянути enabled/recipient policies: на час тестування pause нетестові monitors або встановити для них mute/explicit-empty recipients; зафіксувати потрібні налаштування для повернення після тесту. Старі одержувачі перенесені, їх не слід ненавмисно сповіщати тестовими outage.

Ручний запуск runner і доставки (після перевірки recipient policies):

```sh
php artisan monitoring:run
php artisan monitoring:maintenance --deliver
```

Перша автоматична перевірка відбувається за phased `next_due_at`, тому запуск одразу після cutover може не мати due probes. Повторити після належного due; не змінювати schedule вручну в DB. Failure retry — 60s, normal interval — 300s за замовчуванням.

| Сценарій | Очікуваний результат |
| --- | --- |
| HTTP 200 після automatic due | UP, наступний due; немає raw success rows |
| 503 двічі на контрольованому endpoint | Спершу UNKNOWN/confirming без down alert; через retry — DOWN, один incident/event |
| Повернення 200 після DOWN | UP, закритий incident, одна recovery event |
| Зупинка runner довше двох intervals | Display freshness UNKNOWN, а не нескінченне UP/DOWN |
| Kyiv time | UI/Telegram Europe/Kyiv; UTC у DB; добові rollups за календарем Києва |
| HTTPS | Реальні fingerprint/expiry/verified time або явна certinfo/runtime error; renewal не вигаданий |
| Heartbeat | HTTPS POST із bearer header; latest duplicate job_run_id не продовжує deadline; missed/recovered, rotate/revoke |
| TCP | Public allowed hostname+port; latency/failure; private/loopback/mixed targets заблоковані |
| Storage | Success update State/spans/rollups; `monitoring_checks` відсутня; diagnostics bounded |

SSL 14/3 days/renewal тестувати на контрольованому short-lived certificate з valid CA; не вимикати TLS verify. Для outage не перемикати remote control: тестувати HTTP endpoint, який повертає 503. Секрет Heartbeat не вставляти в URL або logs. `monitoring:maintenance --prune` — retention cleanup; спершу зрозуміти налаштування detail watermark/retention.

Після цих перевірок V2 готовий до окремої роботи над візуалом: core scheduler/storage/incidents уже можна тестувати, поточний UI базовий. Нова статистика накопичується від cutover, старий V1 графік не відновлюється.

### 5. Cron після успішного canary

Замінити placeholders на перевірені hosting paths. Старий Monitoring cron замінити/налаштувати без дублювання, Support jobs не переписувати.

```cron
* * * * * cd /absolute/portal && /absolute/php artisan monitoring:run >> /private/logs/monitoring-run.log 2>&1
* * * * * cd /absolute/portal && /absolute/php artisan monitoring:maintenance --deliver >> /private/logs/monitoring-delivery.log 2>&1
*/5 * * * * cd /absolute/portal && /absolute/php artisan monitoring:maintenance --prune >> /private/logs/monitoring-prune.log 2>&1
```

За потреби hosting capacity tuning — `MONITORING_BATCH_SIZE` (default100) / `MONITORING_MAX_SECONDS` (default45). Відстежувати failed runs, due lag, delivery queue та suppression. Cron цією локальною задачею не створено.

## Якщо треба відкотити

Після V2 schema code-only rollback до V1 не працює. V2 migration `down()` свідомо відмовляє. Зупинити Monitoring jobs, виконати forward repair або узгоджене відновлення code+DB backup зі збереженням `.env`/`APP_KEY`; врахувати бізнесові writes після backup, щоб не втратити їх.

## Локальна перевірка пакета

36 upload і 7 delete шляхів звірено з `git diff d793da4 dbe2997`, deploy doc та фактичним деревом модуля/шаблонів. Lang excluded. Повний актуальний PHPUnit запуск: **64 tests / 2746 assertions — PASS**, PHP8.3/SQLite :memory:, HTTP/Telegram/socket підмінені. Раніше documented isolated MySQL5.7.44 cutover/partial-DDL/concurrent claims PASS; в цій задачі MySQL server повторно не запускали. Hosting runtime/canary ще треба виконати оператору.

Повний попередній runbook: [MONITORING-V2-DEPLOY.md](MONITORING-V2-DEPLOY.md). Деталі реалізації: [MONITORING-V2-IMPLEMENTATION.md](MONITORING-V2-IMPLEMENTATION.md). Time patch: [KYIV-TIME-PATCH.md](KYIV-TIME-PATCH.md).

## Exact upload inventory

```text
app/Modules/Monitoring/config.php
app/Modules/Monitoring/Console/MonitoringMaintenance.php
app/Modules/Monitoring/Console/RunMonitoring.php
app/Modules/Monitoring/Console/VerifyMonitoring.php
app/Modules/Monitoring/dns-resolve.php
app/Modules/Monitoring/Http/Controllers/HeartbeatController.php
app/Modules/Monitoring/Http/Controllers/MonitoringController.php
app/Modules/Monitoring/Http/Middleware/MonitoringReady.php
app/Modules/Monitoring/Models/Monitor.php
app/Modules/Monitoring/routes/api.php
app/Modules/Monitoring/routes/web.php
app/Modules/Monitoring/Services/HttpProbe.php
app/Modules/Monitoring/Services/MonitorCertificates.php
app/Modules/Monitoring/Services/MonitorEvents.php
app/Modules/Monitoring/Services/MonitorHeartbeat.php
app/Modules/Monitoring/Services/MonitorHistory.php
app/Modules/Monitoring/Services/MonitoringAddressPolicy.php
app/Modules/Monitoring/Services/MonitoringInstaller.php
app/Modules/Monitoring/Services/MonitoringOptions.php
app/Modules/Monitoring/Services/MonitoringSettings.php
app/Modules/Monitoring/Services/MonitoringTime.php
app/Modules/Monitoring/Services/MonitorManager.php
app/Modules/Monitoring/Services/MonitorRetention.php
app/Modules/Monitoring/Services/MonitorRunner.php
app/Modules/Monitoring/Services/TcpProbe.php
app/Modules/Shared/Http/SafeHttp.php
app/Modules/Site/Http/Controllers/SiteController.php
app/Modules/Site/Models/Site.php
app/Modules/Site/Services/SiteMetadataService.php
database/migrations/2026_10_05_000001_install_monitoring_v2.php
resources/views/portal/monitoring/fields.blade.php
resources/views/portal/monitoring/index.blade.php
resources/views/portal/monitoring/options.blade.php
resources/views/portal/monitoring/settings.blade.php
resources/views/portal/monitoring/show.blade.php
routes/api.php
```

## Exact delete inventory

```text
app/Modules/Monitoring/Services/CheckAlreadyRunning.php
app/Modules/Monitoring/Services/MonitoringHistory.php
app/Modules/Monitoring/Services/MonitoringNotifications.php
app/Modules/Monitoring/Services/MonitoringReport.php
app/Modules/Monitoring/Services/SiteMonitor.php
app/Modules/Monitoring/Services/SiteProbe.php
resources/views/portal/monitoring/report.blade.php
```

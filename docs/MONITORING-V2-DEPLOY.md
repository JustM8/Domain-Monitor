# Monitoring V2 deployment

## HTTP stability update, 2026-12-10

Для інсталяції з завершеним V2 cutover і застосованою міграцією від 2026-12-08. Потрібні наявний MySQL/InnoDB, PHP CLI, cURL, OpenSSL, DOM/libxml, робочий DNS worker і одна БД для CLI та вебпроцесів.

1. Призупиніть чинні Monitoring cron і ручні HTTP-перевірки на час викладки. Дочекайтеся завершення процесів. Збережіть резервну копію коду, БД і чинного `.env` із `APP_KEY`.
2. Викладіть runtime-файли з [переліку патча](MONITORING-V2-HTTP-STABILITY.md#файли). Якщо затверджено публічну пошту для технічних звернень, задайте її в `MONITORING_INFO_CONTACT`. Решта нових змінних має значення за замовчуванням. Для Composer authoritative classmap перебудуйте autoload.
3. З кореня порталу, тим самим PHP CLI, що й cron, виконайте команди.

~~~sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate --path=database/migrations/2026_12_10_000001_add_monitoring_http_admission.php --force
php artisan migrate:status
php artisan monitoring:verify
~~~

Міграція додає дві операційні таблиці й nullable поля без переписування історії. Якщо MySQL перервав DDL, після усунення причини повторіть ту саму targeted migration. Для відкату коду additive schema можна залишити після повного відновлення попередніх runtime-файлів.

4. Відкрийте `/monitoring-info` без входу, перемкніть мову та звірте `noindex` в обох версіях. Перевірте `mailto:` за наявності затвердженої адреси або відсутність контактного блоку за порожнього значення. На власному контрольованому `prod`-сайті з увімкненим Primary HTTP запустіть probe з картки Site і Monitoring. Перевірте User-Agent, IP/таймінги, очищення URL у звіті та копіювання. Одночасний запит для того самого монітора має отримати відкладення без зміни автоматичного стану.
5. На контрольованому 429 або 503 із `Retry-After` звірте, що до завершення паузи немає повторного запиту до origin відповіді. Перевірте 503 без заголовка, підтвердження інциденту, відновлення й Telegram на контрольованому одержувачі. Для Cloudflare challenge очікуйте `UNKNOWN`.
6. Відновіть чинні `monitoring:run`, `monitoring:maintenance --deliver` і `--prune`. У Monitoring відкрийте діагностику останнього запуску. Протягом кількох повних інтервалів звірте заплановані, виконані та прострочені перевірки, найстаріший due lag, p95, кількість відмов у допуску та вік Telegram-доставок. Підбирайте batch, бюджет і м’які IP-ліміти за вимірами на контрольованому парку.

## Update Sites / Monitoring, 2026-12-08

Ця послідовність призначена для інсталяції з уже завершеним V2 cutover. Секції нижче описують первинний перехід з V1.

1. Звірте php artisan migrate:status. Міграція 2026_10_05_000001_install_monitoring_v2 має бути застосована, а monitoring_v2_install.stage має значення complete. PHP Web і CLI потребують DOM/libxml, cURL, OpenSSL і чинного DNS worker V2.
2. Зупиніть наявні Monitoring cron і дочекайтеся їх завершення. На час викладки призупиніть зміни Sites і Monitoring, включно з прийманням Heartbeat. Збережіть узгоджені копії коду та БД і чинний .env/APP_KEY. Нові cron не потрібні.
3. Викладіть файли з переліку оновлення в implementation doc. Видаліть тільки TcpProbe.php із пакета застосунку. Якщо інсталяція використовує Composer authoritative classmap, виконайте composer dump-autoload --optimize.
4. Виконайте команди з кореня порталу.

~~~sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate --path=database/migrations/2026_12_08_000001_update_sites_monitoring_eligibility.php --force
php artisan migrate:status
php artisan monitoring:verify
~~~

5. На резервній копії звірте кількість і ID Sites та зв’язки. У перенесених записів єдина зміна поля Site — status_id. Перевірте, що partner відсутній, а збережені TCP monitors мають enabled=0. До baseline попереднього cutover зміна status_id навмисно дасть відмінність. Якщо MySQL додав http_context, але завершення DML перервалося, повторіть ту саму targeted migration після усунення причини.
6. Поверніть HTTP/Heartbeat traffic. На контрольованому Production-сайті з увімкненим Primary HTTP перевірте послідовно коректний HTTP 200, достовірну сторінку збою з HTTP 200, підміну на Cloudflare challenge і відновлення. На due слотах запускайте php artisan monitoring:run. Для доставки за потреби виконайте php artisan monitoring:maintenance --deliver. Одночасно перевірте відсутність non-production та вимкнених сайтів у KPI, архів TCP, чинний SSL certinfo та приймання Heartbeat. Потім відновіть наявні Monitoring cron.

Міграція додає nullable JSON http_context одним ALTER і транзакційно переносить Partner, закриває виключені періоди та деактивує TCP. Для повного відкату потрібні сумісна версія коду й перевірена копія БД з узгодженням пізніших записів. Команда php artisan migrate:rollback для цієї зміни зупиниться з повідомленням.

### Діагностика відсутнього Telegram DOWN

Підтвердження HTTP-інциденту створює monitor_down у тій самій транзакції. Рядки deliveries створюються тільки для одержувачів, визначених на момент події. Inherit бере глобальних відповідальних, explicit бере відповідальних монітора, mute не створює доставок. Призначення, додані пізніше, не створюють рядки для минулої події. Перед надсиланням знову перевіряються поточні відповідальні, права, прив’язка Access-бота й допуск монітора. Причина empty_content використовується для тексту повідомлення.

Виконайте з кореня Production-порталу в SSH командою того самого PHP CLI, який використовує Monitoring cron. Вона читає дані в read-only транзакції та виводить лише службові поля, внутрішні ID і перевірки доступу. Імена сайтів у фільтрі можна замінити на точні назви з реєстру.

~~~sh
php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Modules\Monitoring\Services\MonitoringEligibility;
use App\Modules\Monitoring\Services\MonitorEvents;
use App\Modules\TelegramAccess\Services\TelegramBotService;
use Illuminate\Support\Facades\DB;

$connection = DB::connection();
$connection->statement('SET TRANSACTION READ ONLY');
$connection->beginTransaction();
try {
    $emit = fn ($data) => print(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL);
    $utc = DB::selectOne('SELECT UTC_TIMESTAMP(6) AS utc')->utc;
    $ready = DB::table('monitoring_deliveries')->whereIn('status', ['pending', 'retry_wait', 'claimed'])
        ->where(fn ($q) => $q->whereNull('lease_until')->orWhere('lease_until', '<=', $utc))
        ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', $utc))->count();
    $emit(['utc' => $utc, 'ready_deliveries' => $ready, 'access_bot_configured' => app(TelegramBotService::class)->enabled()]);
    $sites = DB::table('sites')->whereIn('name', ['bc-nexpo', 'collection674', 'mountainstreamquechee'])->get(['id', 'name']);
    $emit(['matching_sites' => $sites]);
    foreach ($sites as $site) {
        foreach (DB::table('monitoring_monitors')->where('site_id', $site->id)->where('type', 'http')
            ->get(['id', 'site_id', 'type', 'enabled', 'recipient_mode']) as $monitor) {
            $assigned = app(MonitorEvents::class)->recipients($monitor);
            $eligible = MonitoringEligibility::allows($monitor);
            $emit(['site' => $site->name, 'monitor' => $monitor, 'eligible_now' => $eligible, 'assigned_now' => $assigned]);
            $incidents = DB::table('monitoring_incidents')->where('monitor_id', $monitor->id)->latest('id')->limit(5)
                ->get(['id', 'cause', 'detected_at', 'closed_at', 'close_reason']);
            foreach ($incidents as $incident) {
                $events = DB::table('monitoring_events')->where('incident_id', $incident->id)->where('type', 'monitor_down')
                    ->get(['id', 'type', 'occurred_at']);
                $deliveries = DB::table('monitoring_deliveries')->whereIn('event_id', $events->pluck('id'))
                    ->get(['id', 'event_id', 'user_id', 'status', 'attempts', 'next_attempt_at', 'lease_until', 'sent_at', 'terminal_at']);
                $checks = User::with('role')->findMany(array_unique(array_merge($assigned, $deliveries->pluck('user_id')->all())))
                    ->map(fn (User $u) => ['id' => $u->id, 'assigned' => in_array((int) $u->id, $assigned, true),
                        'monitoring_read' => $u->canPortal('monitoring.read'), 'access_bot' => $u->canUseAccessBot(),
                        'linked' => $u->telegramIsLinked()])->values();
                $emit(['incident' => $incident, 'down_events' => $events, 'deliveries' => $deliveries, 'recipients_now' => $checks]);
            }
        }
    }
} finally {
    $connection->rollBack();
}
PHP
~~~

Перевірте наявність виклику --deliver у crontab користувача, від якого працює портал. Якщо розклад керується панеллю хостингу, перегляньте відповідне завдання та час його останнього запуску в панелі.

~~~sh
crontab -l | awk '!/^[[:space:]]*#/ && /monitoring:maintenance.*--deliver/ {n++} END {print "delivery cron entries:", n+0}'
grep -hE 'telegram_access\.api\.(disabled|failed|exception)' storage/logs/laravel*.log \
  | grep -F '"method":"sendMessage"' | tail -n 30 \
  | sed -nE 's/^(\[[^]]+\]).*telegram_access\.api\.([a-z]+).*"status":([0-9]+).*"error_code":([0-9]+).*/\1 \2 http=\3 telegram=\4/p; t; s/^(\[[^]]+\]).*telegram_access\.api\.([a-z]+).*/\1 \2/p'
~~~

- Відкритий HTTP-інцидент без DOWN event вказує на невідповідність між даними й очікуваною транзакцією. DOWN event без доставки вказує, що не було рядків для одержувачів або вони вже відсутні. Поточний список не доводить, кого було призначено на момент події.
- Pending із нульовими спробами та минулим next_attempt_at вказує на чергу, до якої виконавець ще не дійшов. Окремий monitoring:maintenance --deliver обробляє до 20 записів у межах свого бюджету, а monitoring:run використовує спільний бюджет перевірок і обробляє до 2. Код виходу --deliver сам по собі не підтверджує доставку. Для збору даних команду --deliver не запускайте, бо вона змінює чергу й може надіслати Telegram.
- Cancelled перевіряйте за eligible_now та прапорцями одержувача. Retry_wait означає, що поточна спроба не завершилася доставкою. Зіставте час і доступність конфігурації Access-бота з логом. Failed_terminal може означати відповідь Telegram 400/403, ліміт спроб або давність події. Сам рядок не містить причини відмови. Sent означає підтвердження від Telegram API.

### Початковий cutover, 2026-10-05

Актуальний пакет для FTP, відділений від lang і вже перенесеного core time patch: [MONITORING-V2-TRANSFER.md](MONITORING-V2-TRANSFER.md), 2026-10-06. 36 upload / 7 delete / одна міграція. До архіву входять актуальні Kyiv display corrections.

Локальний patch від 2026-10-05. Це інструкція для оператора; production deployment/cron не виконані. Міграція свідомо видаляє V1 Monitoring history, але не бізнес-дані. Не запускайте старий код із V2 schema.

## Before

1. Повний consistent DB backup і code backup, перевірений restore на копії. Приватно зберегти `.env`, незмінний `APP_KEY`, current deployment revision. Не друкувати keys/passwords у logs.
2. `php artisan migrate:status`: усі попередні міграції, включно з 2026_09_19_000001, мають бути applied. V2 path не замінює відсутні prerequisites.
3. Hosting PHP≥8.2, MySQL≥5.7 (локально перевірено 5.7.44 strict). curl, openssl, PDO MySQL, stream_socket_client, proc_open і доступний PHP CLI для DNS worker. У `.env` встановити `MONITORING_PHP_CLI=/absolute/path/to/php`, якщо web PHP_BINARY/PHP_BINDIR не вказує на робочий CLI. Перевірити CLI/web runtime окремо.
4. Egress public HTTP(S), DNS, configured TCP ports, Telegram API; valid CA/TLS verification. cURL handler stats повинні містити verified PEM `certinfo[0].Cert` для SSL lifecycle. Не вимикати TLS verify.

## Stop / coordinated upload

Зупинити тільки Monitoring cron і Monitoring maintenance workers, дочекатися завершення in-flight V1/V2 процесів. Не змінювати Telegram webhook/Support cron. Коротко заборонити Site create/edit/delete/restore і Monitoring settings writes під час extraction/cutover; Support може працювати. Не запускати old і new writers разом.

Завантажити всі runtime файли з exact inventory нижче, видалити тільки перелічені obsolete файли. Зберегти .env/APP_KEY. Якщо autoloader authoritative: `composer dump-autoload --optimize` зі встановленими залежностями; dependencies не змінювались. Clear лише відповідні Laravel caches:

```sh
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan monitoring:verify --save=/private/outside-webroot/monitoring-v2-before.json
```

Нова verify команда працює до cutover у --save mode. Snapshot містить counts/hashes business rows, credentials тільки всередині hashes. Перевіряйте actual counts/IDs/relations і приватний backup; поточний PHP-код не забезпечує DB backup.

## Migration

```sh
php artisan migrate --path=database/migrations/2026_10_05_000001_install_monitoring_v2.php --force
php artisan monitoring:verify --baseline=/private/outside-webroot/monitoring-v2-before.json
php artisan migrate:status
```

При частковому MySQL DDL повторити ТУ САМУ migrate command після виправлення причини. Не видаляти monitoring_v2_install/manifest markers. States `extracted/resetting/schema/initialized/complete` дозволяють forward retry. Після complete повтор нічого не resets. Missing prerequisites/corrupt manifest — stop і forward repair/backup restore, не global reset.

Business verify порівнює counts+hashes sites (без видалених Monitoring columns), users, companies, FTP/Hosting/accounts/relations, revisions, control attempts, audit і Support tables/receipts. Перевіряє decryptability та primary/state counts. Якщо живі Support/webhooks легітимно змінювали свої rows між baseline і verify, команда може повідомити відмінність: дослідити конкретні записи/время, не ігнорувати business differences автоматично. Site IDs/company relations/credentials/is_active/control versions/confirmed state/history повинні збігтися з baseline. Не запускати db:seed/UserSeeder/key:generate/migrate:fresh/старі mixed down().

Після verification повернути Site writes. У Monitoring → Settings перевірити перенесені global default responsible users, explicit recipients та inherit/explicit-empty/mute. Existing primary interval NULL і UNKNOWN, old disabled intent лишається disabled. Soft-deleted Sites не ініціалізуються до restore.

## Canary — до scheduled cron

Використати окремий контрольований Site й власного linked Admin/PM recipient. Не перемикати remote control для симуляції outage.

- HTTP expected 200: запустити `php artisan monitoring:run` вручну після phased due; UP і правильний next due. Manual check — лише diagnostic, не incident.
- Змінити test endpoint на 503. Перший auto probe UNKNOWN/confirming, retry 60s, без down Telegram; наступний due probe DOWN/один incident/одна down event. `php artisan monitoring:maintenance --deliver` → власний Telegram down.
- Повернути 200, наступний auto due → UP/closed recovered/одна recovery event. Звірити actual UTC DB event time → Kyiv UI/Telegram один conversion; У поточному порталі display завжди Europe/Kyiv; історичні timezone preferences не перевизначають його.
- Healthy routine successes не збільшують monitoring_diagnostics/check rows. monitoring_checks не існує; State один, spans compressed, rollup samples ростуть. Перевірити UNKNOWN після зупинки runner довше 2 intervals.
- HTTPS: fingerprint/not_before/not_after/verified_at з configured target; certinfo unavailable/error показаний, без invented renewal. Перевірити SSL 14/3/renewal на контрольованому short-lived certificate; не вимикати TLS verification для цього.
- Heartbeat: створити Backup monitor, issue secret один раз, HTTPS POST з bearer у header і optional JSON job_run_id. Не вставляти secret у URL/logs. Повтор того самого latest job_run_id не продовжує deadline; missed → down; valid ping → recovery. Rotation/revoke і pause eligibility.
- TCP: дозволений public hostname+port на контрольованому target. Перевірити successful connect latency й failure; private/loopback/mixed/metadata блокуються. Не сканувати internal DB/Redis.
- Перевірити actual web/CLI DNS worker launch/timeout/termination, stream_socket_client egress, CA/certinfo і Telegram. Перевірити due lag/lease recovery, batches і тривалість на hosting capacity; локальний тест не доводить hosting throughput.

Після canary відновити тільки Monitoring scheduled jobs. При runtime failure лишити cron stopped і forward repair; code-only rollback після reset не працює.

## Recommended cron

Замість placeholders використати перевірені absolute CLI PHP і portal paths. Operator створює ці cron entries; patch їх автоматично не вмикає.

```cron
* * * * * cd /absolute/portal && /absolute/php artisan monitoring:run >> /private/logs/monitoring-run.log 2>&1
* * * * * cd /absolute/portal && /absolute/php artisan monitoring:maintenance --deliver >> /private/logs/monitoring-delivery.log 2>&1
*/5 * * * * cd /absolute/portal && /absolute/php artisan monitoring:maintenance --prune >> /private/logs/monitoring-prune.log 2>&1
```

Dispatcher default 45s budget/100 candidates, with heartbeat evaluator and preserved ancillary Support/control cleanup. Delivery окремий 45s/20-candidate budget, 90s leases; prune 100 monitors/pass. Large fleet/outage може потребувати capacity tuning MONITORING_BATCH_SIZE/MONITORING_MAX_SECONDS і частоти prune; cadence не catch-up stream. Стежити за oldest due/queue age, failed runs, diagnostics_suppressed, detail watermark. Telegram duplicates після crash possible; exactly-once не обіцяється.

## Rollback

Зупинити Monitoring jobs. Restore coordinated code+consistent DB backup, original .env/APP_KEY. Врахувати легітимні Support/business writes після backup — не відновлювати live DB поверх них без окремого reconciliation plan. V2 down() deliberate refusal; forward repair рекомендований після успішного cutover. Backup rollback не виконано цією development задачею.

## Exact upload / delete inventory

Перелік додається нижче з фактичного git diff. Tests/docs можна завантажити як review artifacts; для runtime потрібні app/routes/migration/views. Historical migrations не видаляти. `docs/MONITORING-V2-ARCHITECTURE.md` уже існував як наданий contract, збережений.

### Upload runtime files

- `app/Modules/Monitoring/Console/RunMonitoring.php`
- `app/Modules/Monitoring/Http/Controllers/MonitoringController.php`
- `app/Modules/Monitoring/Services/MonitoringOptions.php`
- `app/Modules/Monitoring/config.php`
- `app/Modules/Monitoring/routes/web.php`
- `app/Modules/Shared/Http/SafeHttp.php`
- `app/Modules/Site/Http/Controllers/SiteController.php`
- `app/Modules/Site/Models/Site.php`
- `app/Modules/Site/Services/SiteMetadataService.php`
- `resources/views/portal/monitoring/index.blade.php`
- `resources/views/portal/monitoring/options.blade.php`
- `resources/views/portal/monitoring/show.blade.php`
- `routes/api.php`
- `app/Modules/Monitoring/Console/MonitoringMaintenance.php`
- `app/Modules/Monitoring/Console/VerifyMonitoring.php`
- `app/Modules/Monitoring/Http/Controllers/HeartbeatController.php`
- `app/Modules/Monitoring/Http/Middleware/MonitoringReady.php`
- `app/Modules/Monitoring/Models/Monitor.php`
- `app/Modules/Monitoring/Services/HttpProbe.php`
- `app/Modules/Monitoring/Services/MonitorCertificates.php`
- `app/Modules/Monitoring/Services/MonitorEvents.php`
- `app/Modules/Monitoring/Services/MonitorHeartbeat.php`
- `app/Modules/Monitoring/Services/MonitorHistory.php`
- `app/Modules/Monitoring/Services/MonitorManager.php`
- `app/Modules/Monitoring/Services/MonitorRetention.php`
- `app/Modules/Monitoring/Services/MonitorRunner.php`
- `app/Modules/Monitoring/Services/MonitoringAddressPolicy.php`
- `app/Modules/Monitoring/Services/MonitoringInstaller.php`
- `app/Modules/Monitoring/Services/MonitoringSettings.php`
- `app/Modules/Monitoring/Services/MonitoringTime.php`
- `app/Modules/Monitoring/Services/TcpProbe.php`
- `app/Modules/Monitoring/dns-resolve.php`
- `app/Modules/Monitoring/routes/api.php`
- `database/migrations/2026_10_05_000001_install_monitoring_v2.php`
- `resources/views/portal/monitoring/fields.blade.php`
- `resources/views/portal/monitoring/settings.blade.php`

### Delete obsolete runtime files

- `app/Modules/Monitoring/Services/CheckAlreadyRunning.php`
- `app/Modules/Monitoring/Services/MonitoringHistory.php`
- `app/Modules/Monitoring/Services/MonitoringNotifications.php`
- `app/Modules/Monitoring/Services/MonitoringReport.php`
- `app/Modules/Monitoring/Services/SiteMonitor.php`
- `app/Modules/Monitoring/Services/SiteProbe.php`
- `resources/views/portal/monitoring/report.blade.php`

Review-only files/tests/docs — повний перелік у MONITORING-V2-IMPLEMENTATION.md. Existing architecture contract не входить до цього diff.

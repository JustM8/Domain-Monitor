# Monitoring V2 · стабільність HTTP-перевірок

Патч від 2026-12-10 використовує чинні MySQL, cron і Laravel HTTP/Guzzle/cURL. Допуск стосується HTTP-перевірок Monitoring. [Викладка та контрольна перевірка](MONITORING-V2-DEPLOY.md#http-stability-update-2026-12-10)

## Мережевий допуск і розклад

- `HttpAdmission` координує cron, ручні й підтверджувальні перевірки через коротку MySQL-транзакцію зі службовим рядком `FOR UPDATE`. Глобальний дозвіл і 120-секундний lease на монітор охоплюють весь probe. DNS і HTTP виконуються поза транзакцією. Токен захищає звільнення від простроченого власника. Прострочені lease і хешовані ключі темпу видаляє чинний `--prune`.
- Перед кожним кроком, включно з редиректом, перевіряється паралельність за hostname та закріпленою `IP:port`. Коротке рознесення за адресою застосовується між окремими probe. Один ланцюг може продовжити власне вікно темпу, щоб same-host редиректи виконувалися в обмеженому HTTP-бюджеті. Кожний крок проходить чинні перевірки адрес, TLS і ліміту переходів.
- Автоматичний fenced commit записує строк і причину відкладення окремо від `next_due_at`, звільняє claim і не створює спостереження, інциденту чи події. Ручний шлях не змінює автоматичного розкладу. Якщо ліміт спрацював до першого HTTP-кроку, ручний резерв квоти повертається. Якщо частина ланцюга вже запитана, спроба зараховується.
- Зберігаються фазування за ID, регулярний інтервал і пропуск старих слотів. Серед кандидатів однієї due-хвилини runner чергує групи за попередньою закріпленою IP:port або hostname. Вибірка обмежена подвійним batch і максимумом 500 кандидатів, запуск — чинним batch. Новий probe стартує, коли його ефективний total поміщається в залишок бюджету з резервом 3 с на завершення прогону. Послідовний runner може бути зайнятий одним повільним probe до його таймауту.
- Підтверджувальний probe отримує детерміноване зміщення типово 0–15 с. Для 429/503 валідний `Retry-After` у секундах або HTTP-date встановлює паузу з конфігураційною стелею. Для 429 без валідного заголовка типова пауза 30 с, для 503 діє чинне підтвердження. Пауза охоплює лише origin відповіді (`scheme + hostname + port`). Вона не переноситься на інші домени зі спільною CDN IP. Після відкладеного редиректу probe починається з налаштованого URL, тому попередні дозволені кроки можуть повторитися.
- Реальна 429/503 лишається HTTP-невдачею або `UNKNOWN` за чинним правилом challenge. Відкладена спроба не додає невдачі. Якщо відповідь містила `Retry-After`, строк підтвердження враховує цю паузу, а публічна свіжість лишається `2 × interval`. Довга пауза може дати `UNKNOWN` і пізніше підтвердження. Нових прикладних HTTP retries немає. Внутрішня гілка Guzzle rewind і TCP retransmit можуть створити додаткові спроби всередині логічного HTTP-кроку.

## Конфігурація

Значення задаються в `.env`. Межі нижче застосовуються в коді. Чинний total — типово 6 с із діапазоном 2–10 с і per-monitor override. Підвищення connect timeout може подовжити невдалі TCP/TLS-спроби навіть за незмінного total.

| Змінна | Типово | Призначення і межі |
|---|---:|---|
| `MONITORING_CONNECT_TIMEOUT` | 3 с | 1–10 с, обмежено ефективним total і залишком спільного бюджету DNS/редиректів/HTTP |
| `MONITORING_HTTP_CONCURRENCY` | 4 | 1–16 одночасних probe глобально для веб і CLI |
| `MONITORING_HTTP_HOST_CONCURRENCY` | 1 | 1–16 активних кроків на hostname |
| `MONITORING_HTTP_HOST_GAP_MS` | 500 мс | 0–5000 мс між стартами окремих probe на hostname |
| `MONITORING_HTTP_IP_CONCURRENCY` | 2 | 1–16 активних кроків на IPv4/IPv6 і порт |
| `MONITORING_HTTP_IP_GAP_MS` | 100 мс | 0–5000 мс між стартами окремих probe на IP і порт |
| `MONITORING_HTTP_BUSY_RETRY_SECONDS` | 5 с | 1–60 с до можливого повторного допуску після зайнятого lease або межі паралельності |
| `MONITORING_HTTP_CONFIRMATION_JITTER_SECONDS` | 15 с | 0–30 с, верхня межа зміщення підтвердження |
| `MONITORING_HTTP_MAX_RETRY_AFTER_SECONDS` | 86400 с | 1–604800 с, максимальна пауза за заголовком |
| `MONITORING_HTTP_429_BACKOFF_SECONDS` | 30 с | 0–300 с, пауза для 429 без валідного заголовка |
| `MONITORING_INFO_CONTACT` | порожньо | Затверджена публічна email-адреса для технічних звернень. Без валідної адреси блок контакту приховано. |

Чинні `MONITORING_BATCH_SIZE=100` і `MONITORING_MAX_SECONDS=45` збережено. Кожен cron працює послідовно, а глобальний ліміт охоплює й одночасні вебзапити. За 1000 моніторів із 5-хвилинним інтервалом потрібно 200 probe/хв, що перевищує типовий batch навіть без мережевих затримок. Синтетичні тести 300/500/1000 перевіряють межі пачок і пропуск минулих слотів. Production-місткість потрібно виміряти.

## Діагностика і метрики

- `http_context` містить останнє автоматичне спостереження. Інциденти та відібрані діагностики використовують ті самі очищені поля під чинними квотами і retention. `selected_ip` — адреса, передана cURL. `ip` — фактична `primary_ip`, якщо відома. Тривалість DNS включає власний worker і перевірку його результату. cURL фазові таймінги, HTTP-статус та errno додаються за наявності. Лічильник редиректів рахує виконані переходи. Ланцюг може також містити незавершений крок.
- Підтипи 403/429, refused/unreachable та TLS handshake timeout є додатковим діагностичним полем. Причини й сигнатури інцидентів зберігають чинну класифікацію. Refused/unreachable потребують конкретної ознаки cURL. За браку даних відображається загальна мережева причина.
- У картці Site та Monitoring доступний копійований ручний звіт навіть за вичерпаної квоти записів. Звіт має UTC і Kyiv, очищені origin без шляхів і query, ознаки транспорту та строк відкладення. Публічна сторінка Smarto Monitoring пояснює технічні перевірки Smarto Agency українською на `/monitoring-info` і англійською на `/monitoring-info?lang=en`. Обидві версії мають `noindex`. Ручний та автоматичний шляхи використовують однаковий User-Agent.
- `monitoring_runs.http_metrics` містить один компактний JSON на прогін під наявним retention. `scheduled` охоплює всі монітори зі строком, що настав. `ready`, `overdue` (відставання від 60 с) і `due_lag_seconds` виключають активні lease й свідомі відкладення. Окремо видно завершення, відкладення, логічні HTTP-кроки, паузи 429/503 і mean/p50/p95. `shared_denials_total` рахує всі відмови допуску від запуску патча, включно з вебом. Окремі сирі рядки на кожний probe не створюються.

## Файли

Нові runtime-файли

- `database/migrations/2026_12_10_000001_add_monitoring_http_admission.php`
- `app/Modules/Monitoring/Services/{HttpAdmission,HttpProbeDeferred,HttpProbeDiagnostics}.php`
- `app/Modules/Monitoring/Http/ManualCheckResponse.php`
- `lang/{uk,en}/monitoring_http.php`
- `resources/views/portal/monitoring/{info,manual-report}.blade.php`

Змінені runtime-файли

- `app/Modules/Monitoring/Console/{RunMonitoring,MonitoringMaintenance}.php`
- `app/Modules/Monitoring/Services/{HttpProbe,MonitorManager,MonitorRunner,MonitoringSettings}.php`
- `app/Modules/Monitoring/Http/Controllers/MonitoringController.php`
- `app/Modules/Monitoring/{config.php,routes/web.php}`
- `app/Modules/Shared/Http/SafeHttp.php`
- `app/Modules/Site/Http/Controllers/SiteController.php`
- `resources/views/components/monitoring/evidence.blade.php`
- `resources/views/portal/monitoring/{detail,index}.blade.php`
- `resources/views/portal/sites/show.blade.php`

Довідкові й тестові файли — `.env.example`, `docs/MONITORING-V2-{HTTP-STABILITY,IMPLEMENTATION,DEPLOY}.md`, `tests/Feature/MonitoringV2Test.php` і `tests/monitoring-v2-mysql.php`. Публічна сторінка і копіювання звіту використовують чинний вебстек без нового frontend build.

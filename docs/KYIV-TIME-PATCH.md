# Точковий патч часу Києва — 2026-10-06

Реалізовано й перевірено локально. Хостинг і production DB не змінювалися.

## Причина й результат

`config/app.php` задає UTC. Верхній годинник, профілі/користувачі, підтримка, аудит, ревізії, історія керування й кошик раніше показували UTC без конвертації. У жовтні 08:46 UTC = 11:46 Europe/Kyiv. У зимовий період різниця становить дві години, тому додавати постійні +3 не можна.

`Shared/Support/PortalTime.php` конвертує UTC у Europe/Kyiv лише для відображення. DateTime/Carbon копіюється: показ дати не змінює Eloquent-значення і подальше збереження. Рядки без offset трактуються як UTC; рядки з offset зберігають свій абсолютний момент. Верхній годинник має підпис «Київ». Форматування Access-бота також виправлено.

UTC лишається форматом збереження. `config/database.php` явно задає MySQL session timezone `+00:00` для узгодження SQL TIMESTAMP з UTC у PHP, включно з web/CLI/reconnect. `config/app.php`, .env і дані не змінюються. Production timezone/session і давні записи дистанційно не перевірені; масового зсуву історії патч не робить. У SQL-клієнті UTC-час може й далі виглядати як 08:46 — це очікувано. Для перегляду TIMESTAMP за Києвом SQL-клієнт потребує власного timezone, окремо від застосунку; DATETIME не конвертується налаштуванням session.

У Monitoring V2 UTC scheduler/lease/heartbeat, абсолютні строки SSL та Kyiv day/month buckets збережено. За новою вимогою всі портальні сторінки й нові/очікуючі повідомлення показуються за Києвом: історичні Site/Company display preferences більше не перевизначають зону. Незмінні snapshots подій не переписуються. Endpoint preferences приймає лише Kyiv або порожнє значення, форму вибору іншої зони прибрано.

Відносні «N хвилин тому», тривалості відповідей/закриття, Unix timestamps протоколу дочірнього керування та retry/expiry порівняння не потребують зміни часового поясу. У поточному коді не знайдено додаткових фільтрів календарного дня Support чи JS-годинників, що потребують конвертації. Legacy checks view також виправлено, хоча він не входить до чинного моніторингу.

## Основний пакет — 13 файлів

Відносно кореня застосунку на хостингу. Новий helper перенести обов'язково разом із шаблонами.

```text
app/Modules/Shared/Support/PortalTime.php
config/database.php
app/Modules/TelegramAccess/Services/AccessUpdateHandler.php
resources/views/layouts/portal.blade.php
resources/views/portal/activity/index.blade.php
resources/views/portal/profile/edit.blade.php
resources/views/portal/users/edit.blade.php
resources/views/portal/support/index.blade.php
resources/views/portal/support/show.blade.php
resources/views/portal/support/clients/index.blade.php
resources/views/portal/sites/show.blade.php
resources/views/portal/trash/index.blade.php
resources/views/checks/index.blade.php
```

Архів `kyiv-time-core.zip` містить тільки ці 13 файлів зі збереженням структури директорій. Останній legacy checks файл можна пропустити, якщо його немає на хостингу й legacy checks не використовуються. Пакет зроблений із поточного локального коду; перед заміною звірити файли, якщо на хостингу є окремі правки, яких немає локально. `kyiv-time-only.patch` містить лише зміни цієї задачі для звірки/перенесення на іншу версію коду.

## Доповнення лише для вже встановленого Monitoring V2 — 4 файли

```text
app/Modules/Monitoring/Services/MonitoringTime.php
app/Modules/Monitoring/Services/MonitorEvents.php
app/Modules/Monitoring/Http/Controllers/MonitoringController.php
resources/views/portal/monitoring/show.blade.php
```

Вони містяться в окремому `kyiv-time-monitoring-v2.zip`. Якщо V2 ще не викладений, ці чотири файли окремо НЕ переносити: вони не встановлюють V2. Основний пакет не потребує schema V2. Чинний локальний код V1 більше не містить його сервісів/шаблонів; коректність V1 на хостингу цими тестами не перевірена. При викладці V2 використовувати актуальні локальні версії відповідно до MONITORING-V2-DEPLOY.md. Для точкового виправлення відмінної hosting-версії моніторингу потрібне звіряння її коду; весь V2 заради годинника не встановлювати.

## Після перенесення

З кореня Laravel застосунку на хостингу:

```sh
php artisan config:clear
php artisan view:clear
```

Якщо deployment використовує config cache, після очищення зібрати його знову `php artisan config:cache`. Якщо є довгоживучі queue workers — перезапустити їх звичайним deployment способом. Якщо PHP OPcache не перевіряє зміни файлів — застосувати звичайний hosting PHP/OPcache reload. Відкрити портал заново й звірити годинник, підтримку та журнал: дата й година мають відповідати Києву. Clock у каркасі обчислюється під час відкриття сторінки; для поточного часу сторінку оновити.

Міграції, SQL UPDATE історії, composer/npm build, .env, APP_KEY і cron для цього патчу не потрібні. Не переносити vendor, storage, bootstrap/cache або всю папку проєкту. Тести й документація на хостингу не потрібні.

## Перевірка

Повний наявний набір: 59 tests / 2710 assertions PASS. Додатково PortalTimeTest: 5 tests / 36 assertions PASS. Разом перевірено 64 tests / 2746 assertions. SQLite :memory:, реальні HTTP/Telegram не використовуються.

Нові сценарії: приклад 08:46→11:46; зимове +2; наступна дата біля опівночі; обидва DST переходи; offset input без подвійної конвертації; інший PHP default timezone; відсутня дата; незмінність Carbon і сирого UTC у DB; реальні HTTP-відповіді профілю/годинника, аудиту, ревізій, команд керування, підтримки/повідомлень/клієнтів та кошика; pending event із старою New York snapshot відображається за Києвом. Existing MonitoringV2Test перевіряє, що старі Site/Company preferences більше не заміняють Kyiv calendar, а latency histogram і календар не змінюються.

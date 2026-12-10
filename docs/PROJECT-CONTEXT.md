# Контекст проєкту

Актуалізовано 2026-10-05 після локального [Monitoring V2](MONITORING-V2-IMPLEMENTATION.md). Продакшен, робоча база, реальні боти й hosting cron не змінювалися. Попередній патч від 19 вересня описує V1.

## Призначення й архітектура

Внутрішній портал обліку сайтів, компаній, хостингів, FTP-доступів, підтримки клієнтів, моніторингу й дистанційного керування. Це модульний Laravel-моноліт: модулі у `app/Modules`, серверні Blade-шаблони у `resources/views/portal`, переклади у `lang`.

Стек із маніфестів: PHP >=8.2, Laravel ^10.10, Guzzle, Sanctum, Laravel UI; Bootstrap 5, Vite 5, Chart.js 4. Наявність Chart.js не означає, що графіки моніторингу вже реалізовані.

`routes/web.php` та `routes/api.php` явно підключають маршрути модулів. `AppServiceProvider` реєструє конфігурації Monitoring, TelegramAccess і TelegramSupport. `app/Console/Kernel.php` реєструє команди. Документація розгортання орієнтується на PHP-хостинг і MySQL; фактичну робочу БД не перевірено. Тести використовують SQLite у пам’яті.

## Основні поняття

| Поле/сутність | Значення |
| --- | --- |
| Site / sites | Основний реєстр сайтів; компанія, статус, технічні параметри, доступи, soft delete |
| site_type | site / 3d / devbase: категорія проєкту |
| environment | prod / dev: середовище; автоматичні перевірки визначаються enabled у Monitor relation |
| status_id | Бізнес-статус; не результат перевірки й не команда вимкнення |
| remote_control_enabled | Дозвіл надсилати дистанційні команди |
| is_active | Бажаний стан керованого сайту, не виміряна доступність |
| confirmed_state, confirmed_control_version | Останній підтверджений дочірнім сайтом стан і версія |
| monitoring_states.availability | unknown / up / down / planned |
| display_mode, embed_origins | Спосіб показу та дозволені origins для iframe |

Компанія має пов’язані сайти. FTP та акаунти хостингів можуть бути пов’язані з кількома сайтами. SiteRevision — історія змін картки; ActivityLog — аудит; site_control_attempts — історія окремих спроб керування.

## Права

Джерело: `app/Modules/Shared/Support/PortalAccess.php`, middleware маршрутів і модель User. Права залежать також від активності/погодження користувача.

| Роль | Основні можливості |
| --- | --- |
| Admin | Усі визначені портальні права |
| PM | Читання порталу, керування сайтами, моніторинг і відповідальні, частина операцій із компаніями та погодженням користувачів |
| Developer | Додавання/редагування сайтів, довідників і доступів; без sites.control та monitoring.read |
| Manager | Читання підтримки й відповіді |

PM має sites.control, але не sites.write: це важливо для нової форми. Developer може запустити перевірку через маршрут картки з sites.read, хоча не має доступу до розділу моніторингу.

Локальне оновлення Companies, 2026-10-16: company_support_assignments пов’язує компанію, наявний SupportTopic і User; Manager/PM можуть мати кілька напрямів. Admin/PM керують через чинне companies.assign; Profile показує унікальні власні компанії та власні напрями. Неактивні призначення зберігаються; глобальна support_topic_user і робота ботів не змінені. Нова міграція 2026_10_16_000001_replace_company_support_manager_with_assignments.php перевіряє відсутність старих призначень перед видаленням support_manager_id; rollback із новими призначеннями заборонений. FTP-пакет та порядок викладки — deploy-update/DEPLOY.txt; production цим оновленням не змінювався.

Локальні read-only екрани Support/Users: Support → Звернення → «Мої компанії» показує Manager лише власні компанії/напрями; Admin/PM можуть вибрати співробітника або всі компанії. Users → «Перегляд» доступний Admin/PM через users.read без надання PM users.write. Дані Support Clients беруться лише за реальним company_id; зіставлення назв відсутнє. Нові маршрути portal.support.companies.index/show та portal.users.show; міграції не потрібні. Старі Support/Tickets, призначення Companies та permissions не змінено.

## Основні потоки

1. Створення сайту: SiteController перевіряє дані, шифрує доступи/ключ, створює запис, ревізію та аудит. Команда керування автоматично не відправляється.
2. Керування: SiteControlService змінює бажаний стан/версію; SiteSyncService надсилає HTTPS-команду та перевіряє збіг підтвердженого стану й версії. Невдала доставка не доводить виконання команди.
3. Monitoring V2: cron → monitoring:run → MonitorRunner/Heartbeat evaluator → DB claim → HTTP/TCP probe → fenced state/span/Kyiv rollup commit → immutable events → persistent deliveries через Access-бот. Routine success не створює raw row. Monitoring Settings typed; nullable Monitor overrides; UTC DATETIME(6), Europe/Kyiv calendar і, з 2026-10-06, обов’язкове Kyiv display у всьому порталі. UTC storage збережено; docs/KYIV-TIME-PATCH.md — точковий список файлів. Site checkbox керує primary HTTP relation; старі Monitoring Site columns видаляються cutover migration.
4. Підтримка: окремий Telegram webhook → inbox/обробник → клієнти, сесії, тікети й повідомлення → сервіс доставки відповідей. Staff-відповіді з Telegram-груп атрибутуються до підтверджених портал-користувачів через `users.telegram_chat_id`; відповідальні за напрям (`support_topic_user`) і фактичні виконавці в аналітиці розділені.
5. Підтвердження пошти: якщо гість відкриває підписаний маршрут `verification.verify`, портал зберігає URL у сесії без нормалізації параметрів. Після входу повертається до нього лише для адреси цього акаунта, якщо origin і підпис збігаються та строк дії не минув. Сам маршрут записує `email_verified_at` і перенаправляє за роллю. Лист верифікації має окремий Markdown-шаблон із кнопкою в HTML та повним URL у plain-text.

## Експлуатаційний контекст

- Керування потребує інтеграції дочірнього сайту; звичайний HTTP-моніторинг — ні. Див. [CHILD-SITES.md](CHILD-SITES.md) і каталог child-site.
- Дочірній сайт зберігає останній стан локально. Вимкнення дозволу керування в порталі не скасовує попереднє блокування.
- monitoring:run додатково позначає перервані операції підтримки та керування; зважати на це під час рефакторингу.
- [DEPLOYMENT-STATUS.md](DEPLOYMENT-STATUS.md) містить попередню нотатку про неналаштований cron. Це історичний запис, а не перевірений стан на дату аналізу.
- Міграція 2026_09_09_000003 виводить старі domains/checks/settings з експлуатації. Залишковий шаблон resources/views/checks не є основою нового моніторингу.
- Зберігати APP_KEY: ним зашифровані доступи. Не переносити секрети в документацію. На наявній базі не запускати загальний UserSeeder повторно.

## Робота з документацією

Для V2 deployment: [MONITORING-V2-DEPLOY.md](MONITORING-V2-DEPLOY.md), exact upload/delete inventory, targeted cutover migration, read-only business baseline verification та hosting runtime canary. [MONITORING-DEPLOY.md](MONITORING-DEPLOY.md) — історичний V1 runbook.

Початок задачі: [AGENTS.md](../AGENTS.md) → [карта модулів](MODULE-MAP.md) → потрібний сервіс і тести. Для моніторингу — [аналіз і план](MONITORING-PLAN.md). Після реалізації оновлювати факти й статус плану.

V2 implementation і validation: [MONITORING-V2-IMPLEMENTATION.md](MONITORING-V2-IMPLEMENTATION.md). HTTP/SSL/Heartbeat/TCP реалізовані локально, cutover/retry/1000-success storage перевірені також на isolated MySQL 5.7.44. Ancillary Support/control recovery у RunMonitoring збережено. Патч V1 мав 54 тести/389 assertions; це історичний результат, не поточна schema. [MONITORING-PATCH.md](MONITORING-PATCH.md) і [PATCH-VALIDATION.md](PATCH-VALIDATION.md) не переписані під V2.

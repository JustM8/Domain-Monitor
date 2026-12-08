# ADM Portal — результат першої UI-ітерації

12.10.2026. Реалізовано локально за погодженими UI-UX-AUDIT.md та уточненим scope користувача. Роботу з редизайну зупинено після Monitoring V2 для оцінки результату. Production не оновлювався.

## Що готово

- Спільна оболонка: Sidebar 280/80 px зі збереженням desktop стану, offcanvas для mobile/tablet, Header, breadcrumbs, наявні permission checks, меню користувача й останні реальні події журналу.
- Light / Dark / System: застосування теми в head до CSS, підтримка наявного portal-theme, зміни системної теми й storage events. Bootstrap отримує data-bs-theme; графік Monitoring оновлює кольори.
- Локальні Bootstrap та bootstrap-icons через Vite, системний шрифт; TailAdmin Free використано як візуальний референс. MIT notice збережено в docs/licenses/tailadmin-MIT.txt. Laravel/Bootstrap/Vite/Chart.js не оновлювалися; додано лише bootstrap-icons@1.11.3.
- Reusable Blade components: кнопки, badges, KPI, поля, toolbar, таблиця, dropdown, confirmation/modal, toast, empty/loading states, pagination, tabs, breadcrumbs, field-error, validation-summary і контекстна допомога.
- Monitoring overview: вісім KPI з початкових backend totals, останній запуск, пошук за назвою, фільтр типу, пагінація 30, чесний empty state. На mobile/tablet один набір рядків перетворюється на картки без дублювання forms/IDs.
- Деталізація: шість блоків — поточний стан, що контролюємо, статистика, інциденти та діагностика, останні збережені дані SSL, налаштування.
- Українські підписи, стани/фази, одиниці, налаштування, пояснення та відомі validation/flash повідомлення в Monitoring. Невідомі технічні повідомлення й escaped evidence залишаються доступними; назви користувачів/сайтів/моніторів і API values не перекладаються.
- Статистика 7/30 календарних дат за Києвом, графік із прогалинами, окремі uptime і coverage, p95 як верхня межа histogram bucket. NULL не підміняється нулем; доступна таблиця денних підсумків і keyboard tabs.
- SSL: дата збереженого підтвердження, строк, помилка, поточні пороги та оцінка збереженого строку (сплив / критичний / попередження / поза порогом). Видиме пояснення не видає старий запис за актуальну перевірку зміненої цілі.
- HTTP/TCP/Heartbeat forms зберігають names, routes, methods, CSRF та server validation. Видимі лише поля відповідного типу. Confirmation/loading зберігають original submitter, зокрема revoke=1, без відключення потрібних form controls. Ключ Heartbeat показується тільки з наявного одноразового session flash.

## Межі та сумісність

Нові стилі контенту обмежені `.monitoring-ui`; спільна оболонка — `body.portal-shell-v2`. Для решти порталу збережено початкові inline styles/handlers у legacy-styles та legacy-scripts, а також public/css/portal-ui.css і public/js/portal-ui.js. Bootstrap bundle підключається один раз у portal layout; guest/auth layout не змінено.

Views, форми та модульний JavaScript Sites, FTP, Hosting, Support, Dashboard, Users, Companies, Profile, Activity, Trash та інших модулів не редагувалися. `portal/monitoring/options.blade.php` використовується у формах Sites, тому теж збережений без змін. Там залишаються попередні тексти й оформлення до окремого погодження наступної ітерації.

SHA256-порівняння зі збереженим початковим станом у task/ui-iteration1-baseline підтверджує незмінність app/**, routes/**, database/**, config/**, composer manifests, vite.config.js, legacy public assets та шаблонів інших модулів. Наявні до задачі незакомічені зміни збережені. Загальний git diff містить і попередні патчі, тому inventory цієї ітерації визначено за baseline, а не за всім git status.

Робоча база, .env, API, маршрути, cron, Monitoring algorithms і permissions не змінювалися. Нових бізнесових метрик, timestamp останньої успішної перевірки, повної історії, SSL issuer/SAN або нових checks UI не імітує. Усі дати відображаються через наявні PortalTime/MonitoringTime.

## Перевірки

| Перевірка | Результат і межі |
| --- | --- |
| Повний PHPUnit suite | **80 tests, 3158 assertions — PASS**, PHP 8.3.30 / PHPUnit 10.5.63; SQLite memory, fake networking |
| Нові UI tests | Form/enum/CSRF/role contracts, scoped localization, config/bare/array errors, immutable error bags, escaping, API English validation boundary, NULL statistics, PAUSED/PLANNED, unique IDs, saved SSL expiry/current thresholds/read-only rendering |
| Production build | **PASS**, Vite 5.4.21, 121 modules. app CSS 346.55 kB / gzip 51.72; app JS 343.87 kB / gzip 115.54; fonts і manifest згенеровано |
| Build diagnostics | Наявні Sass/Bootstrap deprecation notices; помилок збірки немає. Upgrade залежностей поза scope |
| Desktop 1440 px | Overview, detail, light/dark, chart, filters, pagination 30/23, empty search; немає page overflow |
| Breakpoint 1024 px | Sidebar visible; складний список має внутрішній горизонтальний scroll, page overflow відсутній |
| Tablet 768 px | Картки списку, TCP filter, Heartbeat detail, settings, confirmation cancel; немає page overflow |
| Mobile 320 px | Overview/detail, українські тексти, cards/forms/help; немає page overflow |
| Navigation/accessibility | Sidebar collapse 80 px persisted after reload; mobile main inert, initial focus на close button, keyboard navigation, Escape + focus return; tooltip click/focus/Escape і viewport placement; tabs ArrowRight + 7/30 panels/table rows |
| Themes | Dark persisted after reload, light і System selection; dark surfaces і chart візуально перевірено. Зовнішню зміну OS theme вручну не симулювали |
| Legacy compatibility smoke | Sites detail/edit visibility/delete confirmation cancel, FTP list, Support list, Dashboard і legacy dark surface; старі assets підключено; views не переписані |
| Browser console | У фінальних перевірених UI сторінках warn/error не виявлено |

Команда тестів:

```powershell
& 'D:\OSPanel6\modules\PHP-8.3\php.exe' -d 'sys_temp_dir=C:\Users\Mate\Documents\ChatGPT\adm.ck' vendor/bin/phpunit
```

Для збірки використано наявний bundled Node і `node_modules/vite/bin/vite.js build`; результат відповідає `npm run build`. Результати збережено в task/ui-iteration1-phpunit.log, ui-iteration1-phpunit.xml та ui-iteration1-build.log.

Браузерний QA виконувався на **ізольованому localhost preview** з 35 синтетичними Sites і 53 Monitors. SQLite realpath guard обмежує DB точним task/ui-iteration1-preview/preview.sqlite; мережеві probes/cron не запускаються; router блокує мутації, окрім локального login/logout. CRUD, credential submission і permissions перевірені тестами, а в браузері — тільки presentation/confirmation cancel. Робочі записи не використовувалися. Інструкція запуску: [README](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/README.md).

## Файли та матеріали

Точний перелік MODIFY/CREATE/KEEP/GENERATE: [UI-UX-FILES.txt](UI-UX-FILES.txt). Нові frontend модулі розміщені у resources/js/portal, стилі — resources/sass/portal, UI components — resources/views/components, спільні partials — resources/views/layouts/partials. Переклади залишаються в lang/uk/portal.php і lang/en/portal.php; глобальний validation.php не додавався.

Знімки з синтетичними локальними даними:

- [Overview, light desktop](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/screenshots/monitoring-light-desktop.jpg)
- [Overview, dark desktop](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/screenshots/monitoring-dark-desktop.jpg)
- [Статистика, dark](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/screenshots/monitoring-statistics-dark.jpg)
- [Overview, mobile 320](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/screenshots/monitoring-mobile-320.jpg)
- [Detail, mobile 320](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/screenshots/monitoring-detail-mobile-320.jpg)

Наступний крок — оцінка цієї першої ітерації користувачем. Масовий редизайн інших модулів і production deployment не розпочато.

# ADM Portal — фактичний стан frontend і UI/UX

Дата аудиту: **16.10.2026**, Europe/Kyiv. Об’єкт: локальний код `D:/OSPanel6/home/adm.chk`.

Це аналіз, а не реалізація. Супровідні документи: [responsive-аудит](UI-UX-RESPONSIVE-AUDIT.md), [open-source дослідження](UI-UX-OPEN-SOURCE-RESEARCH.md), [план](UI-UX-IMPLEMENTATION-PLAN.md). У запиті названо «три» документи, але перелічено чотири; створено всі чотири.

## 1. Джерела та межі достовірності

Прочитано актуальні AGENTS.md, PROJECT-CONTEXT.md, MODULE-MAP.md та профільні UI-UX-IMPLEMENTATION.md і UI-UX-AUDIT.md. Останні описують попередню ітерацію від 12 жовтня. Поточні routes, controller view references, Blade, Sass, JS, public assets і lock-файли перевірялися безпосередньо. Старі висновки про Monitoring V1 не переносилися на V2; повторного аудиту scheduler/storage не проводили.

Позначення в усіх звітах:

- **Код** — факт у поточних файлах; це не браузерний результат.
- **Браузер** — відтворено 16 жовтня в Codex In-app Browser.
- **Оцінка** — висновок про зручність або ризик, який потребує перевірки під час майбутньої реалізації.
- **Не перевірено** — немає потрібного стану, даних або доступу.

Захищені екрани переглянуто через наявний `C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-iteration1-preview/router.php` на `http://127.0.0.1:8787`. Він читає шаблони/готові assets цього проєкту, використовує окремий існуючий SQLite fixture, забороняє HTTP-мутації, окрім login/logout, підміняє Http і блокує socket/process functions. Fixture не перестворювався, міграції/seed/refine не запускалися. Дата fixture зафіксована на 12.10.2026; дати й числові приклади у знімках — синтетичні, не стан production.

У fixture є 35 Sites, 53 Monitors, чотири ролі, але немає нової `company_support_assignments` та заповнених FTP/Hosting/Tickets/Clients/Statuses. Тому Companies index/edit, Support company index/show і Users show не вдалося відрендерити; їх проаналізовано за кодом. Помилка старого fixture **не є доказом помилки робочої БД**. Profile перевірено під Admin; блок призначень Manager/PM потребує нового ізольованого fixture в окремій задачі.

`http://adm.chk` відкривається без авторизованої сесії. На цьому origin перевірено лише welcome, login, registration, reset-email. Після окремого дозволу користувача виконано звичайний вхід і read-only огляд **https://access.smarto.agency**. Паролі/дані входу у звіти не включено. Email/Telegram, probes, видача ключів і збереження бізнесових форм не виконувалися; звичайний login може оновлювати службовий час входу та сесію.

### Доповнення після доступу до хостингу

На хостингу фактично працюють новий shell, site-oriented Monitoring і нові Companies/Support company/User show views. CSS/JS мають ті самі імена `app-Dx8VrkZn.css` / `app-CmeyzGCY.js`, що локальний manifest. Це підтверджує видиму frontend-версію, але не тотожність усіх backend-файлів. Додатково спостерігається Cloudflare Insights beacon; його вплив на швидкість/політики не вимірювався.

Перевірено на всіх восьми ширинах 18 основних сторінок, 20 create/detail/edit/scoped станів і Statuses edit. Зокрема, успішно відкрито Companies index/edit, Support company index/show, Users show — обмеження SQLite preview компенсоване реальним браузером. FTP список порожній і там; заповненого FTP edit не перевірено. HTTP Monitoring перевірено на реальних даних, TCP/Heartbeat — у preview. Перевірки ролей у браузері обмежені наданим Admin-акаунтом; інші ролі вивчено за gates/routes/tests, без зміни ролей чи impersonation.

Реальні дані дали додаткові дефекти: Companies toolbar переповнює сторінку на 98/168 px при 390/320; довгий URL у Site detail — на 21 px при 320; custom status badge має білий текст на світлому `rgb(215,221,229)`. Заповнений Tickets list потребує внутрішнього scroll уже на 1920 px. Кількісні докази без contents полів збережено в [hosting-measurements.json](ui-ux-audit-evidence/hosting-measurements.json). Під час огляду знімки production із контактами/доступами до документації не копіювалися; ілюстрації звіту містять лише синтетичні дані.

## 2. Реальний стек

| Частина | Факт | Доказ |
| --- | --- | --- |
| Backend | Laravel **10.50.2**, laravel/ui **4.6.3**, PHP constraint >=8.2; preview PHP 8.3.30 | composer.json, composer.lock; запуск існуючого preview |
| CSS | Bootstrap **5.3.8**, Sass **1.99.0**, власні `--adm-*` і `--portal-*` tokens | package-lock.json, resources/sass/app.scss |
| Build | Vite **5.4.21**, laravel-vite-plugin **1.3.0** | package-lock.json, vite.config.js |
| JS | Vanilla ES modules, Bootstrap + Popper **2.11.8**, Axios **1.15.0**, Chart.js **4.5.1** | package-lock.json, resources/js/bootstrap.js, app.js |
| Icons | bootstrap-icons **1.11.3**, локальні woff/woff2 через build | package.json, public/build/manifest.json |
| Guest/auth | Окремі CDN Bootstrap **5.3.3** і icons **1.11.3** | resources/views/layouts/app.blade.php:8, :88 |
| Dashboard charts | Додатковий CDN Chart.js **4.4.3** | resources/views/portal/dashboard.blade.php:348 |
| Tailwind / Alpine / Flowbite / Preline / daisyUI | У dependency lock та активних entry points відсутні | package-lock.json, resources/sass/app.scss, resources/js/app.js |
| TailAdmin | Візуальний референс першої ітерації; не встановлена frontend-тема | docs/UI-UX-IMPLEMENTATION.md; docs/licenses/tailadmin-MIT.txt |

Версії в таблиці — resolved versions з lock, а не діапазони package.json. Наявність npm dependency не означає її використання на кожній сторінці. Mix, Tailwind pipeline і SPA-framework у чинному build не знайдені. `resources/css/app.css` порожній і не входить у Vite input. Власний CSS порталу пишеться у Sass; це важливіше за назву каталогу `resources/css`.

### Підключення assets

`vite.config.js` має два inputs: `resources/sass/app.scss` і `resources/js/app.js`. Sass підключає variables → Bootstrap → bootstrap-icons → tokens → shell → components → responsive. JS завантажує Bootstrap/Axios, Chart.js, Support analytics та модулі `portal/{theme,shell,forms,help,monitoring,charts}.js`.

`layouts/portal.blade.php` визначає `$monitoringUi` через `request()->routeIs('portal.monitoring.*')`:

| Сторінки | CSS | JS |
| --- | --- | --- |
| Увесь portal | Vite app CSS, shell, `--adm-*`; body `portal-shell-v2` | Vite app JS, theme/shell |
| Monitoring | Контент під `.monitoring-ui` | forms/help/monitoring/charts, confirmation modal |
| Решта portal | Додатково inline `legacy-styles`, public/css/portal-ui.css | public/js/portal-ui.js, inline `legacy-scripts`, локальні stacks |
| Guest/auth | Власний layout, inline CSS, CDN | CDN Bootstrap bundle |

Portal завантажує Bootstrap JS один раз через Vite. Guest — окремий документ, тому різні версії Bootstrap тут не означають подвійного завантаження на одній portal-сторінці. Dashboard натомість справді завантажує Chart.js 4.4.3 додатково до 4.5.1 у загальному bundle. Це дублювання байтів і окремі chart lifecycles, а не доведене взаємне перезаписування одного JS import.

Готовий manifest посилається на `assets/app-CmeyzGCY.js` (343 910 B), `assets/app-Dx8VrkZn.css` (355 085 B), два fonts (176 032 і 130 396 B). Це розміри файлів, не виміряний network transfer/gzip. Build під час аудиту не запускався; повна відповідність кожної зміни source готовому bundle не доводилася. У браузері перевірено саме поточні assets manifest, включно з новим site-oriented Monitoring.

В активних шаблонах немає імпорту Google Fonts; legacy CSS лише називає Manrope у font-family. Старі нотатки про Nunito/зовнішній шрифт не описують поточний Sass. Нові shell/Monitoring використовують системний стек; typography legacy успадковується окремо.

## 3. Оболонка й бібліотека компонентів

Знайдено **99 Blade-файлів**: 53 у portal, 25 `components/ui`, два `components/monitoring`, шість auth, два layouts, дев’ять layout partials, welcome та історичний checks. Із portal 40 є повними views з `@extends('layouts.portal')`, решта — includes. Це інвентар шаблонів, не число незалежних URL.

### Що вже працює добре

- Sidebar 280 px, desktop collapse до 80 px, mobile offcanvas нижче 1024 px. Є `aria-current`, доступні назви іконок, збереження desktop collapse.
- Мобільне меню має initial focus, `main[inert]`, Escape, обмеження Tab та повернення фокуса до opener. Відкриття/Escape/повернення фокуса підтверджено на 320 px.
- Light/Dark/System застосовуються в head до CSS; Bootstrap отримує data-bs-theme. Є обробка system/storage events у theme.js.
- Header має поточний розділ, breadcrumbs, theme/user menus. «Останні події» беруться з реального ActivityLog; це не модель непрочитаних notification.
- Таблиці legacy переважно вже загорнуті в `.table-responsive`; JS додає wrapper іншим, region/tabindex і мобільну підказку. Це корисна база, яку не потрібно винаходити заново.

### Наявні UI components

Кнопка, badge, alert/toast, KPI, page-header, breadcrumbs, table, filter-toolbar, input/select/textarea/checkbox, dropdown/modal/confirm-dialog, tabs, pagination, empty/loading, tooltip/info-tooltip/info-help, field-error, validation-summary. HTML таблиці має caption/`scope` у component API; button підтримує type, href, disabled і варіанти.

Поки це **початок спільної дизайн-системи**, а не готовий нейтральний пакет:

1. Стилі майже всіх `adm-*` components обмежені `.monitoring-ui` у `_components.scss`.
2. `initForms()` повертається для не-Monitoring; help.js шукає лише `.monitoring-ui`.
3. `components/ui/field-error.blade.php` та validation-summary безпосередньо включають `portal.monitoring.presentation-message`; загальний UI залежить від конкретного модуля.
4. Monitoring detail створює власні таблиці, не використовує `x-ui.table`; таблиці історії не отримують його tabindex/caption API.
5. Новий `tabs.blade.php` задає тільки оболонку tablist; повний keyboard behavior живе в monitoring.js. Не можна обіцяти його роботу в довільному модулі без адаптера.

Legacy `portal-ui.js` містить старий nav initializer, але шукає `.portal-nav-open/.portal-nav-backdrop`; поточний layout має `.adm-nav-*`. За відсутності старого opener цей блок не встановлює nav handlers. Наявність двох реалізацій у source — борг супроводу, **не підтверджена подвійна обробка кліку**. Breakpoints 991.98 у legacy та 1023.98 у shell все одно слід узгодити при поетапному перенесенні.

## 4. Повна карта модулів і сторінок

У колонці «Джерело» всі шляхи відносні до `resources/views/portal/`. **B8**: DOM/layout preview виміряно на всіх восьми заданих ширинах; **B1**: окремий браузерний огляд; **H8**: усі вісім ширин на хостингу; **S**: статичний аналіз. Порожній список у fixture не підтверджує поведінку заповнених рядків.

| Модуль / усі повні views | Тип і поточний responsive | Стан дизайну, проблеми та потрібні компоненти | Перевірка |
| --- | --- | --- | --- |
| Dashboard — `dashboard` | KPI, recent-site lists, п’ять режимів status overview; Bootstrap grid | Старі portal cards; «Додати сайт» веде в index. Числові кнопки 1–5 не пояснюють режими; Chart.js CDN, charts/theme lifecycle окремі. Зберегти сценарії, стандартизувати KPI/tabs/empty/chart palette | B8; populated recent Sites |
| Sites — `sites/index,add,show`; includes operation-mode/presentation-fields | Шість вимірів пошуку/фільтрів; список, create, detail з inline edit, дві історії, secrets, control forms | Внутрішній scroll; на 390 px таблиця 1003 px / контейнер 309 px. URL обрізаний до 260 px; actions праворуч. Label/for і edit validation потребують доопрацювання. Detail actions не можна плутати з monitoring state | B8; 35 Sites, detail 1; inline edit аналіз за кодом |
| FTP — `ftp/index,add,edit` | Таблиця п’яти колонок; grid form; detail/edit, secrets, FileZilla link | Мобільний toolbar переповнює сторінку; tags picker має keyboard defect; read-only secret/copy потребують спільного feedback. Оптимальний compact list/card + detail | index/add B8; edit S, немає FTP rows |
| Hosting — `hosting/index,add,edit` | Невеликий directory, provider/panel URL, form half-width на desktop | Toolbar overflow; add використовує portal-card, edit — plain card і placeholders без видимих labels. Уніфікувати directory/form, розумну максимальну ширину полів | index/add B8; усі H8 |
| Hosting accounts — `hosting-accounts/index,add,edit` | Шість колонок, зв’язки із Sites, login/SSH | Toolbar overflow; ті самі tags і форми; credentials у detail. Уніфікувати selector/secret control, зберегти permission gates та names | index/add B8; усі H8 |
| Companies — `companies/index,add,edit`; support-manager-field | Directory з контактами/зв’язками, form і topic→people assignments | Змішаний legacy UI. Index має такий самий min-width toolbar; довгі списки відповідальних розширюють рядок. Новий details+checkbox picker уже має пошук, count, tags, empty, no-JS fallback; варто зберегти | add B8; усі H8; index/edit у preview — fixture error |
| Statuses — `statuses/index,add,edit` | Inline edit table, color controls, archive/default sync; 4/8 grid | Мобільний scroll; прості edit inputs без labels. Білий текст на довільному custom color не гарантує контраст. Зберегти зовнішні `form=` associations при перебудові рядків | index/add B8; усі H8, шість реальних статусів |
| Users — `users/index,add,edit,show` | Широкий administration grid, forms, role/approval/Telegram blocks; read-only company detail | На 390 px page overflow 129 px і таблиця fixture 1472 px. Без labels/for у багатьох полях; дрібні inline actions. Show — окреме read-only право users.read, не підміняти edit | index/add B8, edit B1; усі H8; show у preview — fixture error |
| Profile — `profile/edit` | Особисті дані/password, Telegram lifecycle, security, власні компанії для PM/Manager | Responsive grid працює; labels/feedback і довжина сторінки потребують стандарту. Призначення не редагуються тут. Не міняти access-link protocol заради UI | B8 під Admin; company block S |
| Support tickets — `support/index,show` | KPI, search/status/type filters, таблиця восьми колонок; ticket facts + message thread + reply | Index scroll 976 px / 341 px у fixture на mobile; real list ширший. Два select не запускають legacy auto-collapse (>2), немає єдиного filter layout. Reply textarea без пов’язаного label; локальний loading/retry UX відсутній | index B8; index/show H8 із реальними даними |
| Support analytics — `support/analytics` | KPI, чотири canvas charts, managers table | Inline CSS, широка таблиця. Dark charts використовують root legacy colors; візуально слабка читабельність. Кожен canvas потребує доступної текстової альтернативи за змістом | B8, dark B1; нульові ticket metrics |
| Support clients — `support/clients/index,add,edit`; `_form` | Directory, contacts/Telegram/company form | Toolbar overflow на 320; довгий description обрізається, actions крайні; form labels/типи полів потребують узгодження. Company name і реальний company_id лишаються окремими | index/add B8; усі H8 із реальними даними |
| Support → Мої компанії — `support/companies/index,show`; clients/assignments | Read-only company table, employee/scope/search, grouped assignments | Вдалі явні labels і повернення filter context. На mobile доцільні cards з дією «Перегляд»; специфічного shell breadcrumb немає, sidebar активує тільки Tickets index/show | H8, mine/all та detail; у preview — fixture error |
| Monitoring — `monitoring/index,site,show,settings`; create/detail/fields/options/help/ssl-status | Site-oriented overview; Site→checks; HTTP/TCP/Heartbeat detail, settings, charts/history | Найближчий до нового стандарту контент; критична оцінка нижче. options включається в Sites, тому ізоляція потребує уваги | B8, populated Sites/Monitors |
| Activity — `activity/index` | Read-only п’ять колонок, search, pagination | Контейнер table scroll; long changeSummary зараз globally nowrap на mobile. Потрібен читабельний summary/detail, named scroll, заголовок h1 | B8, шість log rows |
| Trash — `trash/index` | П’ять груп таблиць + payload modal | Scroll/hint навіть для empty tables. Modal без aria-labelledby; payload pre лише pre-wrap, довгі tokens окремий ризик. Restore/Purge routes не означають наявності цих кнопок у цьому UI | B8 empty; populated modal S |
| Pending approval — `pending-approval` | Status/instructions/profile/logout, grid | Інший життєвий стан, його слід зберегти; немає потреби міняти approval workflow заради стилів | B1 на synthetic Admin, тільки presentation |
| Auth — `auth/login,register,verify,passwords/email,reset,confirm`; welcome | Bootstrap guest forms/cards, переважно коректні label/for | Інший дизайн, версія Bootstrap і theme behavior; browser title «Laravel». Login/register/reset-email не переповнюють сторінку у width matrix | welcome/login/register/email B8; reset-token/confirm/verify S |

### Telegram та інші маршрути

Окремого Access Bot dashboard/settings view немає: request/link у Profile, approve/revoke у Users, API/webhook і CLI команди не є сторінками порталу. Support Bot має Tickets/Clients/Analytics/Settings. Глобального окремого Settings розділу не знайдено: є Monitoring Settings, Support Settings та Statuses. `/home` — redirect до portalHome; `/portal/sites/create`/edit routes, де застосовано redirect, не додають нових повних UI-шаблонів. FileZilla — download, не екран. `resources/views/checks/index.blade.php` не має актуального route/controller reference; не рахувати його Monitoring V2 і не видаляти в UI-пакеті.

## 5. Monitoring V2 як орієнтир

Поточний index **вже групує список за Site**, а не за Monitor: `MonitoringController.php:26–51`, `monitoring/index.blade.php`. Є 30 Sites на сторінку, пошук Site name/URL/Monitor name, фільтр за типом наявної перевірки. Global counters рахують Monitors; поруч є явне пояснення різниці. Site overview показує primary HTTP/SSL, 7/30 uptime+coverage, latency/incidents та додаткові HTTP/TCP/Heartbeat checks.

Вдалі рішення: один DOM запис на Site замість дублювання forms для desktop/mobile; minmax(0,1fr), min-width:0, wrapping URL; cards нижче 1024; progressive disclosure create/help/technical data; явні PAUSED/PLANNED/UNKNOWN; окреме uptime і coverage; графік з null gaps, денна таблиця; local tooltips для focus/click/Escape; type-specific disabled fieldsets; збереження original submitter у confirmation; історичні SSL дані не видаються за гарантовано поточні.

Повторно застосовні presentation-патерни: page-header, actions, badges, facts, KPI, adaptive card/list, errors, loading, confirmations, help placement, chart theme event, pagination. Переносити їх варто до нейтрального UI scope/API, зберігаючи окремими `MonitorHistory`, `MonitoringTime`, enums, recipient policies, `data-monitoring-*`, HTTP/TCP/Heartbeat forms та scheduler logic.

Обмеження: на 320 px перший запис overview починається приблизно на y=985; історія має min-width 640 px; таблиці detail не використовують focusable component; settings/read-only і create/edit errors потребують перевірки ізоляції; global paused/SSL counters мають інші правила, ніж точні status/SSL summaries. Це не причина переписувати Monitoring, але й не підстава копіювати його цілком у кожен модуль.

## 6. Архітектурний висновок

Портал працездатний і вже має хорошу основу оболонки, проте контент живе у двох поколіннях UI. Найбільший виграш дадуть локальні виправлення toolbar, доступні таблиці/форми, нейтральна бібліотека existing components і поступове перенесення модулів. Повний перехід на Tailwind або новий application template поточними проблемами не обґрунтований.

Модульні routes, names, methods, CSRF, roles, PortalAccess, API, jobs/cron, бізнесові state distinctions і UTC/Kyiv contract є незмінними контрактами майбутніх UI-задач. Читати потрібні дані можна через чинні контролери; створювати shared UI service, який знає всі модулі й права, не потрібно.

## 7. Перевірка незмінності під час аудиту

Порівняно SHA-256 **350 файлів** до й після роботи: app, routes, resources, неігноровані public файли, config, database, tests, root manifests/lock, vite.config.js, AGENTS.md та .env. Доданих, видалених чи змінених файлів у цьому наборі немає. Готовий build не перезбирався і не редагувався. SHA-256 окремого preview.sqlite також залишився тим самим; fixture/міграції не запускалися. Робоча БД через CLI не відкривалася.

У фактичному проєкті додано тільки чотири документи цього аудиту та супровідні геометричні JSON/чотири synthetic JPEG у docs/ui-ux-audit-evidence. Preview використовував власні службові view caches/logs/sessions поза кодом застосунку; його тимчасовий сервер зупинено після огляду. Існуючі UI-UX-AUDIT.md/UI-UX-IMPLEMENTATION.md збережено як історію попередньої ітерації. Звичайний авторизований login на хостингу розглядається окремо від незмінності локальних файлів/fixture.

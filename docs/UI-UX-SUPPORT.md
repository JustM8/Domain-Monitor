# Telegram Support — UI/UX modernization

20.10.2026, Europe/Kyiv. Завершено локально в `D:/OSPanel6/home/adm.chk`.
Production deploy, робоча БД, реальний Telegram та cron не змінювалися.

## Результат за сторінками

| Сторінка | Що змінилося |
|---|---|
| Звернення | Компактні KPI, підписаний пошук, reset, видимий стан фільтрів. На телефоні — один DOM рядка як картка з кнопкою «Відкрити» вгорі. На desktop — усі 10 колонок, Stage 3 scroll navigation та закріплена колонка дій разом із заголовком. |
| Деталі звернення | Тема в заголовку, переписка перед довідковими даними на телефоні; клієнт і Support візуально розділені. Збережені абзаци, довгі URL, verified/unverified автори, delivery errors/retry. Вкладення показують наявні type/file_name/mime/caption, без нового завантаження файлів. Явний перехід до підписаної форми відповіді. |
| Аналітика | KPI, просторіші графіки у дві колонки, адаптивні підписи, theme-aware текст/легенди/сітка. Повні точні значення наявного chartData доступні в disclosure; таблиця всіх 9 метрик збережена. Нульові дані мають явний empty state. |
| Клієнти | На desktop — directory, на телефоні — картки. Видно внутрішню Company та окрему назву клієнта. Повний опис відкривається в named modal із поверненням фокуса. Форми поділені на клієнт/компанія, Telegram, контакти; shared labeled fields/errors/old values, readonly перегляд за чинними правами. |
| Налаштування | Компактні disclosure-картки напрямів із назвою, Chat ID, статусом і кількістю відповідальних. Замість select multiple — пошуковий checkbox picker, вибрані імена, зняття вибору, порожній стан. Одна кнопка збереження всіх напрямів. |
| Мої компанії | Адаптивні картки, читабельні компанії, пов’язані клієнти, напрями й відповідальні. Повернення до списку з employee/scope/search. Різниця між власним і ширшим переглядом збережена. |

Використано `.adm-ui`, ADM tokens Light/Dark, Bootstrap, Vite, Chart.js,
`x-ui.table` Stage 3, `page-header`, `button`, `modal`, `empty-state`,
`input/select/textarea`, `validation-summary` та `field-error`.
Новий `_support.scss` обмежений `.support-ui`. Shared компоненти, Monitoring CSS/JS,
Companies assignments picker та legacy portal handlers не переписувалися.
Support chart renderer винесений із `app.js`; він більше не змінює глобальні
Chart.defaults і оновлює власні графіки на чинний `portal:theme-changed`.
Нових залежностей немає.

## Статус кожного Blade view

Шляхи відносні до `resources/views/portal/support/`.

| View | Статус | Перевірка |
|---|---|---|
| `index.blade.php` | Оновлено | Заповнені 20/8 рядків, filters/search/pagination, empty, mobile open |
| `show.blade.php` | Оновлено | 3 повідомлення, verified/unverified staff, attachment, failed delivery, reply draft |
| `analytics.blade.php` | Оновлено | Заповнені 4 графіки / 3 manager rows; окремо zero fixture |
| `settings.blade.php` | Оновлено | 4 напрями, selections, add row, keyboard, read-only ролі |
| `topic-row.blade.php` | Додано | Existing/new row, string old IDs, sparse index 7, errors |
| `clients/index.blade.php` | Оновлено | Заповнені 20 рядків, search, modal |
| `clients/add.blade.php` | Оновлено | Уся форма, labels, permissions |
| `clients/edit.blade.php` | Оновлено | Заповнена форма Admin; Manager readonly без save |
| `clients/_form.blade.php` | Оновлено | Shared fields, company link, усі request names, state read-only |
| `companies/index.blade.php` | Оновлено | All/mine/employee, 14 власних компаній Manager/PM, populated clients |
| `companies/show.blade.php` | Оновлено | Long name, два напрями, linked client, back context |
| `companies/assignments.blade.php` | Оновлено | Групи напрямів, inactive і no assignments; Users smoke |
| `companies/clients.blade.php` | Оновлено | Внутрішня компанія / client brand / contact; no linked clients; Users smoke |

Усі 12 попередніх views охоплено; додано один include. Свідомо незмінених або
недоступних для локального render Support views немає.

## Незмінні контракти

Контролери, моделі, routes, migrations, permissions, аналітичні запити/формули,
Telegram/webhook/delivery/attribution, Company assignments і Monitoring незмінені.
SHA-256 перевірив **202 файли app/routes/config/database/lang** відносно початку
цієї задачі. Час далі виводить чинний PortalTime (Europe/Kyiv).

Збережені GET `search/status/type`, employee/scope/search та query-string пагінації;
POST status/reply/retry/PM/settings, PUT client update, CSRF, усі field names.
Picker надсилає лише checked `topics[index][responsible_user_ids][]`; порожній
вибір лишає поле відсутнім, як порожній multiple select. Native checkboxes —
єдине джерело submitted IDs. Рядки old input зі string ID коректно позначені.
Назви/IDs нових рядків унікальні, підсумкова кнопка save одна.

Фактично перевірені чинні ролі:

| Роль | Support UI |
|---|---|
| Admin | Reply/retry, дві status-форми, PM, settings save; ширший company scope |
| Manager | Reply/retry; без status/PM/settings save; лише власні company directions; spoof `scope=all` →403 |
| PM | Read-only Support без reply/status/PM/settings save за поточним PortalAccess; власні компанії та дозволений all/employee перегляд |

Нових прав PM або Manager UI не надає. Дозволені дії показуються тими самими gates.

## Браузерна перевірка та screenshots

Ізольована **копія** наявного SQLite preview: точний path guard, окремі sessions/views,
fake HTTP та disabled socket/process functions; бізнесові POST заблоковані router.
Додано лише synthetic дані цієї копії: 28 клієнтів/звернень/компаній, 4 теми,
різні статуси, довгі назви/URL, автори, caption і delivery error. Existing Sites/Monitors
fixture збережено. Дата fixture — 12.10.2026; це не production дані.
Збереження та Telegram операції перевірені PHPUnit із підмінами, не браузером production.

**120 Support responsive вимірювань:** 9 повних views × Light/Dark ×1920/1366/390/320
=72, ще 6 головних views ×дві теми ×2560/1440/1024/768 =48. Усі page overflow=0.
Поля мають programmatic labels. У mobile карток Open доступний без horizontal scroll.
**16 regression smoke:** Monitoring index/settings, Sites, Users show ×дві теми ×1920/320;
page overflow=0, `.support-ui` поза Support відсутній. Console warn/error у фінальному smoke порожній.

Перевірено реальні UI-сценарії: search/status, pagination з search (page2=8), reset,
empty результат, відкриття ticket із mobile, reply draft без submit; пошук client=11;
company search→detail→back із filters; вибір/зняття/clear-all відповідальних, no results,
Space на checkbox, Escape і focus на summary, dynamic row і single save;
modal open/Tab boundary/Escape/close/focus return після завершення Bootstrap transition;
зміна теми без зміни chartData; окремий zero analytics state.
Script-free SSR settings (`document.scripts.length=0`) показав 32 native choices,
8 checked, доступні details і одну save. Це перевірка fallback, не browser-wide JS disable.

[Повна галерея 24 screenshots](ui-ux-support-evidence/index.html) — оригінальні views/assets
до задачі та фінальний UI, та сама SQLite копія й роль Admin, viewport 1920/390×1000.
Для company gallery в обох станах однаковий `scope=all&search=Демо`, 28 компаній,
перша — з реальним synthetic company_id/client. Скриншоти не видають empty state за populated QA.

| Розділ | Desktop | Mobile |
|---|---|---|
| Звернення | [До](ui-ux-support-evidence/before-tickets-1920.jpg) · [Після](ui-ux-support-evidence/after-tickets-1920.jpg) | [До](ui-ux-support-evidence/before-tickets-390.jpg) · [Після](ui-ux-support-evidence/after-tickets-390.jpg) |
| Деталі | [До](ui-ux-support-evidence/before-ticket-1920.jpg) · [Після](ui-ux-support-evidence/after-ticket-1920.jpg) | [До](ui-ux-support-evidence/before-ticket-390.jpg) · [Після](ui-ux-support-evidence/after-ticket-390.jpg) |
| Аналітика | [До](ui-ux-support-evidence/before-analytics-1920.jpg) · [Після](ui-ux-support-evidence/after-analytics-1920.jpg) | [До](ui-ux-support-evidence/before-analytics-390.jpg) · [Після](ui-ux-support-evidence/after-analytics-390.jpg) |
| Клієнти | [До](ui-ux-support-evidence/before-clients-1920.jpg) · [Після](ui-ux-support-evidence/after-clients-1920.jpg) | [До](ui-ux-support-evidence/before-clients-390.jpg) · [Після](ui-ux-support-evidence/after-clients-390.jpg) |
| Налаштування | [До](ui-ux-support-evidence/before-settings-1920.jpg) · [Після](ui-ux-support-evidence/after-settings-1920.jpg) | [До](ui-ux-support-evidence/before-settings-390.jpg) · [Після](ui-ux-support-evidence/after-settings-390.jpg) |
| Компанії | [До](ui-ux-support-evidence/before-companies-1920.jpg) · [Після](ui-ux-support-evidence/after-companies-1920.jpg) | [До](ui-ux-support-evidence/before-companies-390.jpg) · [Після](ui-ux-support-evidence/after-companies-390.jpg) |

Додатково: [Dark analytics 320](ui-ux-support-evidence/after-dark-analytics-320.jpg),
[Dark desktop](ui-ux-support-evidence/after-dark-analytics-1920.jpg),
[Modal 320](ui-ux-support-evidence/modal-320.jpg), [reply/error](ui-ux-support-evidence/reply-error-320.jpg).
Дані: [light](ui-ux-support-evidence/responsive-light.json),
[dark](ui-ux-support-evidence/responsive-dark.json), [extra widths](ui-ux-support-evidence/responsive-extra.json),
[interactions](ui-ux-support-evidence/interactions.json), [roles](ui-ux-support-evidence/roles.json),
[regressions](ui-ux-support-evidence/regressions.json).

## Тести та build

**67 tests / 1076 assertions PASS:** Support*, PortalPermissions, PortalUiContracts,
NeutralUi, TableNavigation, MonitoringUiPresentation, PortalTime. Два нові SupportUiTest
перевіряють submitted checkbox arrays/clear, sparse old values/errors і readonly/labels/
client update/state contract; це не перевірки CSS selectors.
Після фінальної правки двох views повторено SupportUi + SupportCompanyViews:
**11 / 202 PASS**. [Основний лог](ui-ux-support-evidence/phpunit-relevant.txt),
[фінальні views](ui-ux-support-evidence/phpunit-final-views.txt).

Окремо **PortalDetailsTest:36 — known failure**, очікує Monitoring redirect,
отримує200. [Лог](ui-ux-support-evidence/phpunit-known.txt). Monitoring не виправляли.
Повний suite не запускався: shared components/handlers не змінені; виконано relevant
tests і regression smoke спільного bundle.

Vite build PASS, без dependency/lock updates. Existing Bootstrap/Sass deprecation
warnings non-blocking. [Build log](ui-ux-support-evidence/vite-build.txt),
[повний inventory та SHA-256](ui-ux-support-evidence/build-provenance.json).
Manifest/assets/fonts URLs та SHA-256 копій пакета перевірені.

## Production Stage 3 та окрема викладка

За окремим read-only дозволом перевірено production
`https://access.smarto.agency/build/manifest.json`:
**app-BIwrUmHA.css / app-C5rdie5E.js**, точний frontend fingerprint Stage 3.
[Збережений manifest](ui-ux-support-evidence/production-manifest.json).
Серверні Blade-файли через публічний manifest не підтверджені; повний upload Stage 3
потребує підтвердження або preflight SHA-256 перевірки з DEPLOY.txt.
Support-пакет **не містить** table component, tables.js, Sites index, public portal-ui.js
або інших source-змін Stage 3. Зібраний bundle природно містить уже наявні shared primitives.

Якщо повний Stage 3 уже встановлений — можна окремо викладати Support за DEPLOY.txt.
Якщо ні/не підтверджено — спочатку окремий Stage 3, smoke, потім Support.
Попередній пакет збережений у папці задачі `support-ui/stage3-deploy-update/`;
Support і Stage 3 не об’єднані потай. Production deploy не виконувався.

`deploy-update/`: **23 application files + DEPLOY.txt =24**.
18 source-файлів, manifest + CSS/JS/два referenced fonts. Production npm/composer/build,
migrations/seed не потрібні. Backup, FTP-order, view:clear та rollback —
[DEPLOY.txt](../deploy-update/DEPLOY.txt). Повний перелік нижче.

```text
resources/js/app.js
resources/js/portal/support-charts.js
resources/js/portal/support.js
resources/sass/app.scss
resources/sass/portal/_support.scss
resources/views/portal/support/analytics.blade.php
resources/views/portal/support/clients/_form.blade.php
resources/views/portal/support/clients/add.blade.php
resources/views/portal/support/clients/edit.blade.php
resources/views/portal/support/clients/index.blade.php
resources/views/portal/support/companies/assignments.blade.php
resources/views/portal/support/companies/clients.blade.php
resources/views/portal/support/companies/index.blade.php
resources/views/portal/support/companies/show.blade.php
resources/views/portal/support/index.blade.php
resources/views/portal/support/settings.blade.php
resources/views/portal/support/show.blade.php
resources/views/portal/support/topic-row.blade.php
public/build/assets/app-BSlP_Tqz.css
public/build/assets/app-By-MWfOG.js
public/build/assets/bootstrap-icons-BOrJxbIo.woff
public/build/assets/bootstrap-icons-BtvjY1KL.woff2
public/build/manifest.json
```

Поза FTP додано `tests/Feature/SupportUiTest.php`, цей документ та evidence gallery/JSON/logs.
Нові source-файли: `resources/js/portal/support.js`, `support-charts.js`,
`resources/sass/portal/_support.scss`, `resources/views/portal/support/topic-row.blade.php`.
Решта 14 source-файлів inventory — змінені. Два font assets включені як referenced
частина повного manifest set; їхній вміст незмінний.
Fixtures/scripts/sessions/SQLite зберігаються лише в папці задачі, не в deploy-update.

## Межі перевірки

Actual iOS/Android touch, екранна клавіатура, screen reader та browser zoom 200/400%
не перевірялися; viewport simulation не видається за real-device QA.
Реальне надсилання/повтор доставки, збереження налаштувань і переходи статусів
не запускалися на production; їх перевіряють fake-backed тести. Файли Telegram
не завантажуються через новий UI: показуються лише вже наявні metadata.
Усі існуючі Support views оновлені; нових бізнес-функцій/аналітики не додано.

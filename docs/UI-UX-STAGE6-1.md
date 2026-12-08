# Stage 6.1 — Support UX Polish + Telegram Attachments

Завершено локально 20.10.2026 з поточного стану після переривання. Stage 1–6 уже встановлені на production за підтвердженням користувача. Production у цій задачі не змінено.

## Видимі зміни

- Support Index: компактні номер, перша відповідь, час закриття, оцінка і дата; більше місця клієнту та зверненню. Після фінальної правки повної ширини на 1920 px: короткі колонки 96 / 92 / 64 / 104 px; клієнт 314 px, відповідали 202.5 px, відповідальний 154.5 px, звернення 340 px. «Відкрити» не розривається. Статус, тип і назва видимі постійно. Збережені мобільні картки Stage 4 та Europe/Kyiv. Тривалість понад добу не обертається на 24 годинах; backend-обчислення не змінено.
- Перше саме клієнтське повідомлення й коментар оцінки відкриваються в одному text-only Bootstrap popover: hover/click/touch, Enter/Space, внутрішній скрол, переноси й повний екранований текст. Body-mounted popup не обрізається таблицею; Escape повертає фокус, натискання зовні закриває. Курсор може перейти всередину для читання/скролу. Один popup одночасно. Без JS працює native details; порожніх trigger немає. Оцінка 0 не губиться, відсутня оцінка має нейтральний стан.
- Support Detail: filename/MIME/caption та дії «Відкрити файл» / «Завантажити». Без file_id — пояснення замість непрацюючого посилання.

## Вкладення та межі змін

Додано тільки авторизований GET `portal.support.attachment`: чинні auth/active.user/support.read, перевірка належності message до ticket, throttle 20/хв. Доступ збігається з Detail: Admin/PM/Manager дозволені, Developer без support.read — ні; нової role/company policy немає.

Server-side getFile щоразу отримує актуальний шлях за збереженим file_id. Браузер бачить лише portal URL з IDs, без bot token. Фіксований Telegram origin, TLS verification, redirects заборонені, довільні URL/обхід шляхів відхиляються. Є обмеження 20 МБ за metadata/header/реальними байтами, timeouts і request-scoped temporary spool без постійного зберігання. Помилки не містять transport URL/token. Private/no-store, nosniff і безпечний Content-Disposition; inline тільки визначені з байтів JPEG/PNG/GIF/WebP/PDF, решта download. Для byte-verified inline PDF CSP дозволяє native PDF object; download та інші відповіді залишаються sandboxed.

Наявного payload достатньо: incoming photo/document/video вже мають Telegram file_id та metadata. Моделі, міграції, webhook/attribution, delivery/retry, статуси, аналітика, призначення й permissions не змінені. Збереження size handler не додає; актуальний розмір отримується через getFile і перевіряється під час читання. Старі/службові вкладення без ID не відновлюються.

## Перевірки

- Уже пройдений релевантний batch: **56 PHP tests / 995 assertions PASS** (Support, PortalPermissions, PortalUiContracts, PortalTime). Повторно не запускався. Після останньої правки PDF CSP повторено тільки **SupportAttachmentTest: 10 tests / 138 assertions PASS**.
- **23 JS assertions PASS**: escaped full text, hover bridge, pin, keyboard/focus/Escape/outside, single preview, scroll/resize, touch guard, idempotency. Повний test suite не запускався; старий сторонній збій PortalDetailsTest:36 не зачіпався.
- Vite production build **PASS, 128 modules**; наявні Sass/Bootstrap deprecations. Dependencies/lock-файли незмінні. Поточні bundles: `app-DN7ddrKh.css`, `app-B4pX8mJ-.js`.
- Коротка browser QA на ізольованому SQLite fixture і fake Telegram: desktop 1920/1366, mobile 390/320, Light/Dark, компактні колонки, мобільні картки, повний текст 3726 символів і rating comment 2478, viewport positioning, внутрішній скрол, Enter/Space/Escape/outside та hover→popup. Фактична ширина записана в JSON. Помилково підписані раніше viewport-captures вилучені з доказів і збережені поза проєктом; нова велика матриця не запускалася.
- Status=closed + type=error дають 3 записи; пошук «Клієнт» зберігається на page 2 (8 записів). Основні дії і attachment actions доступні на 320/390; page overflow немає. Верхній/нижній край popup коректні.
- Native PNG відкрився як image/png. PDF реально завантажено браузером і перевірено: 602 байти, 1 сторінка, коректні PDF header/EOF. Permission/membership/guest/inactive/expired/rate/timeout/oversize/redirect/path/MIME-spoof/token-leak сценарії покриті новими endpoint tests. Реальних Telegram-повідомлень/бота або production networking для QA не було.
- SHA-256 baseline: **377 захищених файлів незмінні**, зокрема Stage 6 views/Site Picker/Access UI, Sites, Monitoring, інші business handlers, БД/migrations, .env і lock-файли. Shared app.js відрізняється лише import Bootstrap Popover, import/init нового Support preview. Збірка новіша за змінені JS/Sass; усі Stage 6 entrypoints збережені.

## Відомі обмеження

PDF inline-preview у Codex IAB залишився порожнім при коректному application/pdf і успішному download. Це обмеження тестового середовища; без підтвердженої помилки реалізація додатково не переписувалася. Перегляд у звичайному браузері/на фізичних Android/iOS не підтверджено; доступний download. Mobile QA використовує viewport і стандартний click шлях, а не touch hardware. Telegram може відмовити для старих/великих файлів; без збереженого file_id отримання неможливе. Production-бот не тестувався.

## Фінальна правка повної ширини Support Index

Попереднє обмеження `max-width: 1760px` прибрано: desktop table card заповнює 100% доступної ширини. За `table-layout: fixed` вільний простір понад базові 1540 px розподілено між «Клієнт» / «Відповідали» / «Відповідальний» у пропорції 40/30/30. Container units `cqw` визначають абсолютні computed lengths колонок. «Звернення» лишається 340 px, номер 88 px, перша відповідь 96 px, до закриття 92 px, оцінка 64 px, дата 104 px, дії 120 px. Colgroup відсутній; переробка розмітки не потрібна.

| Viewport | Card / доступно | Table / wrapper | Клієнт | Відповідали | Відповідальний | Звернення |
| --- | --- | --- | ---: | ---: | ---: | ---: |
| 1920 | 1577 / 1577 px | 1575 / 1575 px | 314 | 202.5 | 154.5 | 340 |
| 2560 | 2217 / 2217 px | 2215 / 2215 px | 570 | 394.5 | 346.5 | 340 |
| 1366 | 1023 / 1023 px | 1540 / 1021 px; внутрішній scroll | 300 | 192 | 144 | 340 |

Перевірено реальні getBoundingClientRect та computed widths кожної колонки. Page overflow відсутній на всіх трьох ширинах. CSS-зміна обмежена одним desktop media block: mobile cards, preview/popover, attachments і решта presentation/business source-файлів не змінені відносно попереднього встановленого Stage 6.1. Vite build PASS, 128 modules; JS/fonts hash-identical попереднім, manifest змінив лише CSS entry. Backend-тести/великі матриці повторно не запускалися. Один новий desktop-скриншот. Production не змінено.

## Поточний FTP-пакет — тільки фінальна CSS-правка

Stage 6.1 та попередня desktop-правка вже встановлені на production за підтвердженням користувача. Поточний `deploy-update/` містить **3 змінені файли застосунку + український DEPLOY.txt = 4 файли**: `_support.scss`, новий production CSS та `public/build/manifest.json`. Незмінні JS/fonts/backend/views у пакет не включені. Це delta поверх встановленого Stage 6.1; існування незмінних manifest assets треба звірити перед перенесенням.

Повний попередній 17-file package збережено поза проєктом у папці задачі `stage6-1/complete-stage6-1-before-full-width-patch`. Усі 3 файли мінімального пакета hash-identical поточним source/assets. У DEPLOY.txt зазначені backup, CSS-first/manifest-last, smoke-check і rollback. Artisan-команди й міграції не потрібні. Пакет готовий до FTP.

[Фактичні computed widths](ui-ux-stage6-1-evidence/desktop-full-width.json) · [Один desktop-скриншот](ui-ux-stage6-1-evidence/after-index-full-width-1920.jpg) · [Inventory / SHA-256](ui-ux-stage6-1-evidence/package-check.json) · [До / Після](ui-ux-stage6-1-evidence/index.html) · [PHP batch Stage 6.1](ui-ux-stage6-1-evidence/phpunit-support.txt) · [Attachment tests Stage 6.1](ui-ux-stage6-1-evidence/phpunit-attachments.txt) · [JS tests Stage 6.1](ui-ux-stage6-1-evidence/popover-tests.txt).

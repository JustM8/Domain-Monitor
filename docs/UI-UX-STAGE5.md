# Stage 5 — Sites UI/UX та повний Stage 3 у FTP-пакеті

Завершено локально 2026-10-20. Production не змінювався. Пакет готовий до ручного FTP; Stage 1–2 та Stage 4 уже викладені за підтвердженням замовника.

## Оновлені екрани

- `portal/sites/index`: компактна таблиця на desktop, закріплені дії; нижче 1024 px той самий DOM перетворюється на картки. Пошук завжди доступний, mobile-фільтри розкриваються та лишаються відкритими при активному виборі. Бізнес-статус і бажаний стан підписані окремо. HTTP check має зрозумілий підпис.
- `portal/sites/show`: швидка інформація, доступи, FTP/Hosting і керування розкладені по окремих блоках. Бажаний стан, підтвердження команди, дозвіл дистанційних команд та помилки синхронізації не видаються за Monitoring. Причина вимкнення видима; дії мають природну ширину й порядок. На телефоні керування передує інформаційним блокам.
- `portal/sites/add` і редактор у `show`: один include `form-fields`, секції основних/технічних даних, розміщення, керування, Monitoring options і доступів. Підписи, підказки, summary та inline-помилки, old values. Після помилки метаданих редактор відкривається; помилка керувальної причини не ховає керування. Відкриття/скасування переносить фокус.
- `operation-mode` і `presentation-fields`: ті самі поля, значення, права й поведінка; додані зрозумілі підписи/помилки. Monitoring options включається без змін, покращено лише контейнер у Sites.

Використано UI Stage 2–3. Нові Sites стилі ізольовані `.sites-ui`, JS виконує лише disclosure/фокус, без business actions. Без JS уповноваженому користувачеві доступна звичайна форма. Routes/controllers/models/DB/migrations/permissions/HTTP methods/CSRF/request names не змінені. Support і Monitoring V2 sources незмінні за SHA-256 baseline.

## Stage 3

Локальний wrapper і navigation залишені без переписування. `scroll-navigation` є у Sites index та двох таблицях історії Detail. Поточний `app.js` викликає `initTables`; `public/js/portal-ui.js` пропускає `[data-ui-table-region]`, запобігаючи дублюванню wrapper. Loader читає актуальний Vite manifest.

Браузер: на 1366 px із sidebar region має 973 px, таблиця 1180 px, реальне переповнення 207 px; права стрілка доходить до 207, Home/End повертають до країв (допуск 1 px). На 1920 px переповнення немає. На 390/320 список є картками, тому стрілки для нього закономірно приховані. Історія керування на 320 px має 441 px переповнення; три натискання праворуч доходять до кінця. Фокус і disabled edges працюють. Native scroll збережений.

Production-наявність Blade Stage 3 цією перевіркою не підтверджується: фінальна перевірка після FTP описана в DEPLOY.txt. Неповну попередню викладку усуває включення всіх поточних залежностей:

- `resources/views/components/ui/table.blade.php`
- `resources/js/portal/tables.js`
- `public/js/portal-ui.js`
- `resources/sass/portal/_ui.scss`
- `resources/views/layouts/partials/assets.blade.php`
- `lang/en/ui.php`
- `lang/uk/ui.php`

Також Stage 3 перетинається з `sites/index.blade.php`, `resources/js/app.js` та production assets: включено тільки нові версії Stage 5 із збереженим Stage 4 Support.

## Перевірки

- PHP: 33 тести, 670 assertions PASS. Існуючі PortalUiContracts/PortalPermissions/PortalTime/TableNavigation/NeutralUi/SupportUi/ChildControlIntegration — 31/610; нові SitesUi — 2/60 (validation/old input/методи/CSRF/roles/reasons).
- Node TableNavigation — 16 assertions PASS: idempotency, edges, keyboard guard, reduced motion, resize/focus, RTL.
- Vite production build PASS, 125 modules. Лише наявні Sass/Bootstrap deprecation warnings. Підсумкові assets: `assets/app-CAZWuAzZ.css`, `assets/app-DP4UeJKz.js`, дві bootstrap-icons fonts і manifest.
- Sites Index, Detail, Add, Edit × 1920/1366/390/320 × Light/Dark = 32 стани: без горизонтального overflow сторінки, повторних ID чи видимих полів без підпису. Після остаточного коригування кнопок 320 px відповідні 8 станів повторно перевірено.
- GET-форми/POST-форми порівняні з baseline: action/method/набори request names збігаються для всіх чотирьох екранів. Перевірені всі шість фільтрів разом, reset, empty search. Валідація add/edit/control видима; old values збережені. Довгі URL/назви та active site без дистанційних команд не ламають mobile.
- Admin/PM/Developer: UI і payload gates перевірені браузером і PHPUnit. Manager не має доступу до Sites за чинною моделлю прав; права не розширені.
- Support: 6 екранів × 1366/320 × Light/Dark = 24 стани без нового overflow/помилок; SupportUi та permissions tests PASS. Спільна збірка зберігає всі Support imports. Бізнес-код, Monitoring V2, Support views/JS/Sass і залежності незмінні за baseline hashes.
- Браузерні перевірки виконані на ізольованій SQLite fixture: business POST і зовнішні HTTP заблоковані. Реальні команди й дані production не чіпалися. Фізичні iOS/Android пристрої не перевірялися. Повний глобальний suite не запускався; раніше відома невідповідність Monitoring redirect у PortalDetailsTest:36 поза scope і не змінювалася.

## До / Після та докази

[Галерея Index / Detail / Add / Edit](ui-ux-stage5-evidence/index.html) — desktop 1920 і mobile 390 До/Після, додатково Dark 1366/320. Дані синтетичні, секрети замасковані.

[32 стани](ui-ux-stage5-evidence/matrix.json), [взаємодії/валідація](ui-ux-stage5-evidence/interactions.json), [контракти/ролі](ui-ux-stage5-evidence/contracts-roles.json), [Support](ui-ux-stage5-evidence/support-regression.json), [PHP existing](ui-ux-stage5-evidence/phpunit-relevant.txt), [PHP Sites](ui-ux-stage5-evidence/phpunit-sites.txt), [Node](ui-ux-stage5-evidence/table-navigation.txt).

## FTP-пакет

`deploy-update/` повністю перескладений: 10 файлів Stage 5, 7 поточних залежностей Stage 3, manifest + 4 assets = **22 файли застосунку**, плюс український `DEPLOY.txt` із точним inventory, backup, порядком перенесення та rollback. SHA-256 усіх 22 файлів збігається з актуальним проєктом; немає зайвих assets, документації, fixtures/tests/.env/vendor/node_modules. Попередній пакет збережено поза проєктом у папці задачі `stage5/previous-deploy-update`.

[Контроль inventory/контрольні суми](ui-ux-stage5-evidence/package-check.json). Пакет готовий до FTP. На hosting не потрібно npm/composer/migrations; manifest переноситься після assets і Blade, далі штатний view:clear. Backup для rollback має бути саме поточним станом після Stage 4 Support.

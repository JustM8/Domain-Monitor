# ADM Portal — Stage 3: Responsive Table Wrapper & Scroll Navigation

16.10.2026. Завершено локально. Stage 1/2 уже встановлені на production за
підтвердженням користувача. Production у цій задачі не змінювався; робоча БД,
боти й cron не використовувалися. Stage 4/5 не розпочато.

## Що бачить користувач

Sites Index отримав смугу керування над таблицею: дві контрастні стрілки з
44 px touch targets, підказку про колонки зліва/справа та progress indicator.
На початку ліва стрілка disabled, у середині активні обидві, в кінці — права
disabled. Видима підказка змінюється відповідно до доступних колонок.
М'які індикатори на краях не перекривають взаємодію (pointer-events:none).
Коли все вміщується, controls і підказка ховаються. Ширина таблиці та її
колонки не змінилися; user отримує явний шлях до дій праворуч.

Природний scrollbar/touch/horizontal wheel збережені. Вертикальне wheel
прокручування не перехоплюється. З фокусом саме на region ArrowLeft/Right
прокручують приблизно 80% області, Home/End — до країв; клавіші вкладених
inputs/selects/textarea/links не перехоплюються. Плавність враховує
prefers-reduced-motion. При resize активний toolbar не зникає з-під фокуса:
якщо overflow зник, він aria-disabled і ховається після виходу фокуса. Сфокусовану стрілку не переводимо в native disabled, бо Chromium втрачає фокус; після blur повертається native disabled. Click на aria-disabled блокується.

## Компонент та ізоляція

Розвинено наявний `x-ui.table`, без окремого дублюючого компонента.
Новий API є opt-in; default rendering/props/slots залишаються сумісними:

```blade
<x-ui.table caption="Назва таблиці" scroll-navigation region-id="unique-region"
            table-class="" class="table align-middle">
    <x-slot:head><tr><th scope="col">Назва</th><th scope="col">Дії</th></tr></x-slot:head>
    <tr><td>Значення</td><td>Чинні links/forms модуля</td></tr>
</x-ui.table>
```

`region-id` необов'язковий (за замовчуванням UUID); для кількох таблиць caption
та explicit IDs мають бути різними. `headers`, `head`, `foot`, default body slot
і table attributes збережені. `table-class` за замовчуванням adm-table;
новий opt-in wrapper має для нього базові theme-aware table styles. Для Sites
передано порожній table-class і чинні Bootstrap classes — клітинки/кнопки
не переводилися на нову дизайн-систему. `.adm-ui` застосований лише до controls,
без масового restyle вкладених legacy actions.

У region є role=region, tabindex=0, caption/aria-label, aria-describedby;
кнопки type=button мають локалізовані aria-label та aria-controls.
Ідентифікатори/переклади generic, без залежностей від Monitoring.
Новий tables.js працює лише з data-ui-table. Idempotency marker не дає повторно
прив'язати handlers. Scroll updates зведені через requestAnimationFrame;
ResizeObserver спостерігає region/table, MutationObserver — зміну rows/text;
fonts/load також запускають перевірку. Polling і UI dependencies не додано.

Legacy portal-ui.js пропускає table всередині data-ui-table-region і не додає
свій wrapper/hint до opt-in navigation. Для старих wrappers доданий ready marker.
Cache token public JS оновлено до 20261016-stage3, CSS token Stage 1 збережено.
Інші legacy interactions не переписані. Monitoring views/JS/business logic
не змінювалися, його таблиці не opt-in і не отримують нові handlers.

Sites GET form та весь forelse-блок рядків побайтово однакові після нормалізації
line endings щодо baseline; пагінація `$sites->links()` збережена. Колонок шість,
permissions, POST check form, CSRF, routes, request fields і business badges
не змінено. Нових sticky columns/headers, dropdowns або mobile cards немає.
Новий wrapper не створює додаткового вертикального scroll container.
У Sites немає popup overlays у клітинках; overlay manager/portal не додавався.
При майбутньому впровадженні dropdown/help overlay розміщувати поза scroll area
або окремо перевіряти позиціонування: z-index не усуває native overflow clipping.

## До / після — та сама synthetic база

Використано копію наявного isolated SQLite preview з guard точного шляху.
35 synthetic Sites / 2 сторінки, довгі company token/name/domain, різні business
statuses/environment. Дані змінювалися лише в task preview, не в робочій БД.
Веб-проксі дозволяє лише GET/HEAD та login/logout; реальні Site check/control
POST вимкнені. Production credentials не потрібні для цих порівнянь і в код,
звіти чи пакет не записувалися.

CSS viewport означає innerWidth; clientWidth може бути меншим на 15 px через
вертикальну scrollbar. Метрика page overflow: scrollWidth − clientWidth.

| CSS viewport | Таблиця / область до, px | Після, px | Page overflow до → після | Нові controls |
|---:|---:|---:|---:|---|
| 1920 | 1527 / 1527 | 1527 / 1527 | 0 → 0 | Приховані: усе вміщується |
| 1366 | 1491 / 973 | 1491 / 973 | 0 → 0 | Стрілки, progress, підказка |
| 390 | 1755 / 309 | 1755 / 309 | 0 → 0 | Стрілки, progress, підказка |
| 320 | 1755 / 239 | 1755 / 239 | 0 → 0 | Стрілки, progress, підказка |

На Full HD synthetic таблиця вміщується — додатковий toolbar не займає місце.
При 1366 та mobile він з'являється, а горизонтальний scroll залишається локальним.

| Viewport | До | Після |
|---|---|---|
| 1920 | ![До 1920](ui-ux-stage3-evidence/before-1920.jpg) | ![Після 1920](ui-ux-stage3-evidence/after-1920.jpg) |
| 1366 | ![До 1366](ui-ux-stage3-evidence/before-1366.jpg) | ![Після 1366](ui-ux-stage3-evidence/after-1366.jpg) |
| 390 | ![До 390](ui-ux-stage3-evidence/before-390.jpg) | ![Після 390](ui-ux-stage3-evidence/after-390.jpg) |
| 320 | ![До 320](ui-ux-stage3-evidence/before-320.jpg) | ![Після 320](ui-ux-stage3-evidence/after-320.jpg) |

На 320 px table scrollWidth=1755, region clientWidth=239. Перехід:
0 → 191 px після right arrow → 1516 px після End; у кінці Деталі повністю
в межах region (x=201.70…259.53 при межах 33…272).

![Кінець таблиці, Dark 320: controls і доступні дії](ui-ux-stage3-evidence/end-dark-320.jpg)

## Браузерна матриця та сценарії

- **32 Sites заміри**: дві теми × (8 expanded/mobile-closed ширин + 5 desktop
  collapsed + 3 mobile drawer-open). Ширини 2560/1920/1440/1366/1024/768/390/320.
  Усі page overflow=0, nested scroll wrappers=0.
- Перевірені no-overflow та початок/середина/кінець, Home/End, Tab від controls
  до named region, resize до вміщення, input keyboard boundary.
- Disclosure fixture: hidden→open; короткий table 679/679 — controls hidden;
  wide row → scrollWidth3601/679 — controls видимі; видалення wide row знову
  ховає controls. Після Initialize twice один arrow step=543 px (80% від679),
  без дублювання handlers. End у Cell input не пересунув table (543→543).
- Native horizontal wheel через Cua пересунув довгий filtered table до780 px.
  Це синтетична wheel-подія, не фізичний touch/trackpad-тест.
- **Без application JS**: preview router вилучає всі script tags з HTML.
  document.scripts.length=0, marker init відсутній, controls приховані, native
  tabindex region і links/forms присутні. Native ArrowRight дав scrollLeft=40,
  page overflow0. Це script-free SSR preview, а не твердження про browser-wide
  JavaScript disable чи фізичний мобільний пристрій.
- **6 GET/search/pagination сценаріїв**: довгий Stage3 Site; усі шість fields
  разом; filtered page1=20/page2=8 з company/type/environment/display_mode/search
  у query string; Порожньо; reset → 20 рядків першої сторінки. Назви/значення,
  Server pagination і збереження query string не змінювалися.
- **32 regression заміри**: Monitoring overview/HTTP detail/settings, FTP,
  Hosting, Companies, Users, Status Add × Light/Dark ×1920/320. Усі page overflow0;
  нових navigation roots поза Sites немає; legacy hint count=wrapper count,
  подвійних legacy wrappers немає. Popup/sticky поведінку інших модулів не міняли.

Дані: [before](ui-ux-stage3-evidence/before.json),
[responsive](ui-ux-stage3-evidence/responsive.json),
[interactions](ui-ux-stage3-evidence/interactions.json),
[GET/pagination](ui-ux-stage3-evidence/search-pagination.json),
[regressions](ui-ux-stage3-evidence/regressions.json),
[no-JS screenshot](ui-ux-stage3-evidence/nojs-768.jpg).

## Автоматизовані тести

28 existing UI/permission tests / 598 assertions PASS;
4 нові TableNavigationTest / 29 assertions PASS. Разом **32 / 627 PASS**.
Нові PHP тести перевіряють default backward compatibility, named opt-in region,
no-JS fallback/controls, escaping/unique IDs та Sites columns/GET/CSRF/actions.
**16 Node assertions PASS**: один handler після повторного init, step та edges,
Home/End, nested-input/modifier guard, reduced motion auto проти smooth,
resize/focus retention і RTL scroll offset calculations. Фінальна браузерна перевірка підтвердила: при resize 320→1920 focus лишився на right arrow з aria-disabled=true, toolbar видимий; native Tab перевів focus на region і сховав toolbar. Після суто JS-правки повторені Node assertions і цей browser сценарій; PHP views не змінювалися. Node mock tests не
видаються за RTL/reduced-motion тест реального browser media emulation.

Повний suite: **129 tests / 4014 assertions, 128 PASS, 1 known failure**.
PortalDetailsTest:36 очікує redirect Monitoring, отримує200 — відома до Stage3
невдача, відтворена раніше на початковому шаблоні. Monitoring не виправляли.

```powershell
& 'D:/OSPanel6/modules/PHP-8.3/php.exe' -d 'sys_temp_dir=C:/Users/Mate/Documents/ChatGPT/adm.ck' vendor/bin/phpunit
& 'C:/Users/Mate/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/bin/node.exe' tests/Frontend/TableNavigation.test.mjs
```

Логи: [existing UI tests](ui-ux-stage3-evidence/phpunit-relevant.txt),
[new PHP tests](ui-ux-stage3-evidence/phpunit-table.txt),
[full suite](ui-ux-stage3-evidence/phpunit-full.txt),
[Node handlers](ui-ux-stage3-evidence/node-tests.txt).

## Build, змінені файли та FTP

Production Vite build успішний. Контрольна збірка в окремий task-каталог дала
байт-ідентичні manifest і всі чотири assets. Усі referenced files і CSS font URLs
перевірені. Нових dependencies/lock changes немає. Відомі Sass deprecation
warnings Bootstrap/@import лишаються non-blocking.

Пакет **14 файлів застосунку + DEPLOY.txt =15 файлів**:
9 нових/змінених source-файлів, 5 build-файлів (manifest/CSS/JS/2fonts).

```text
lang/en/ui.php
lang/uk/ui.php
public/build/assets/app-BIwrUmHA.css
public/build/assets/app-C5rdie5E.js
public/build/assets/bootstrap-icons-BOrJxbIo.woff
public/build/assets/bootstrap-icons-BtvjY1KL.woff2
public/build/manifest.json
public/js/portal-ui.js
resources/js/app.js
resources/js/portal/tables.js
resources/sass/portal/_ui.scss
resources/views/components/ui/table.blade.php
resources/views/layouts/partials/assets.blade.php
resources/views/portal/sites/index.blade.php
```

Окремо додано tests/Feature/TableNavigationTest.php і
 tests/Frontend/TableNavigation.test.mjs; tests/docs/evidence до FTP не включені.
Попередній Stage2 пакет збережено поза застосунком у task stage3/stage2-deploy-update.zip.
Копії FTP звірено SHA-256. Перевірка baseline366 підтвердила незмінність
app/routes/config/database/.env, dependencies і public CSS Stage1.
Весь старий `_ui.scss` є незміненим prefix нового; інші module views не змінені.
[Source/build hashes](ui-ux-stage3-evidence/build-provenance.json).

[DEPLOY.txt](../deploy-update/DEPLOY.txt): backup; 4 assets спочатку зі збереженням
старих hashed assets; коротке maintenance-вікно; переклади, public JS і sources,
компонент → Sites view → assets partial; manifest останнім. Із кореня Laravel:

```sh
php artisan down --retry=60
# FTP змінені sources/views/public JS, manifest останнім
php artisan view:clear
php artisan up
```

npm/composer/migrations/seed на production не потрібні. Rollback повертає source,
views/public JS/lang та попередній manifest; старі assets уже залишені на сервері.
Production deploy не виконувався.

## Межі

Блокуючих нових проблем у Stage3 не виявлено. Known PortalDetailsTest залишається
red. Actual mobile touch/trackpad, browser zoom та real-device keyboard не
перевірялися; native wheel/keyboard і mocks описані окремо вище. Sticky actions,
mobile cards, picker і глобальний redesign належать наступним окремим задачам.
Для майбутніх overlay всередині table потрібна перевірка clipping у модулі.

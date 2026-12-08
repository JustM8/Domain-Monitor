# ADM Portal — responsive та UI/UX audit

**16.10.2026.** Локальний код + реальний браузерний перегляд хостингу за окремим дозволом користувача. [Поточний стек і повна карта сторінок](UI-UX-CURRENT-STATE.md), [план виправлень](UI-UX-IMPLEMENTATION-PLAN.md).

## 1. Методика та фактичне покриття

Спочатку перевірено source всіх модулів, активні layouts/includes/components і frontend assets. Потім використано існуючий ізольований preview з синтетичними даними. Після надання доступу виконано звичайний login на `https://access.smarto.agency` та GET-навігацію основними й детальними сторінками. Поля secrets не розкривали/не копіювали, бізнесові форми не відправляли, manual checks/Telegram/credentials/control не запускали. Звичайний login має власні штатні session/last-login side effects; це не перевірка CRUD.

Матриця: **2560, 1920, 1440, 1366, 1024, 768, 390, 320 CSS px**, висота 1000. `innerWidth` перевірявся після resize. Основна геометрична метрика — `documentElement.scrollWidth − documentElement.clientWidth`. У частині сторінок scrollbar займає 15 px, тому 320 innerWidth дає 305 clientWidth. Це не переповнення.

На хостингу виміряно 18 основних сторінок, 20 create/edit/detail/scoped станів і окремо Statuses edit. У preview — 28 доступних portal станів на восьми ширинах, Monitoring index окремою матрицею, додаткові перевірки keyboard/menu/modal/theme. Welcome/login/register/reset-email перевірено на `adm.chk` на восьми ширинах. Вимірювання виконані в браузері; самі по собі вони не є повним interaction/accessibility pass.

Докази: [локальні вимірювання](ui-ux-audit-evidence/measurements.json), [хостинг](ui-ux-audit-evidence/hosting-measurements.json). У JSON збережено геометрію/маршрути/кількість рядків, а не значення полів доступів чи login credentials.

### Що залишилося неперевіреним

- Заповнений FTP edit: і preview, і hosting FTP list порожні. Source переглянуто, сценарій потрібно пройти із synthetic record пізніше.
- Browser behavior під PM/Developer/Manager, pending/blocked account, невалідними form submissions та різними error bags. Вивчено gates/routes і наявні тести; ролі не перемикали.
- Real touch, iOS Safari/Android, екранна клавіатура, screen reader, OS text scaling, browser zoom 200/400%, короткий landscape viewport. Звуження viewport не називаємо фактичним тестом цих режимів.
- Reset-token/confirm-password/email-verification у потрібному auth state; expired-link/auth-failure flows — source only.
- Реальні create/update/delete, retries/replies, rotate/revoke, FileZilla export із secrets. Modal відкривали й скасовували **лише в ізольованому preview**.
- Full performance/network waterfall та повна WCAG conformance. Console smoke у фінальних перевірених Monitoring/analytics views не показав warn/error; це не твердження про всі можливі сторінки/стани.

## 2. Матриця переповнення на хостингу

Числа — надлишкова ширина **всієї сторінки**, px. Нуль означає лише відсутність page overflow у переглянутому стані. Наявність внутрішнього table scroll показано окремо нижче.

| Сторінка | 2560 | 1920 | 1440 | 1366 | 1024 | 768 | 390 | 320 |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Dashboard | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Sites index | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Site detail, довгий URL | 0 | 0 | 0 | 0 | 0 | 0 | 0 | **21** |
| FTP index, навіть empty | 0 | 0 | 0 | 0 | 0 | 0 | **84** | **154** |
| Hosting index | 0 | 0 | 0 | 0 | 0 | 0 | **103** | **173** |
| Hosting accounts index | 0 | 0 | 0 | 0 | 0 | 0 | **97** | **167** |
| Companies index | 0 | 0 | 0 | 0 | 0 | 0 | **98** | **168** |
| Users index | 0 | 0 | 0 | 0 | 0 | 0 | **129** | **199** |
| Support clients index | 0 | 0 | 0 | 0 | 0 | 0 | **2** | **72** |
| Statuses, Activity, Trash | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Profile, Tickets index/detail, Support analytics/settings | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Support companies mine/all/detail, Users show | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Monitoring index/site/HTTP detail/settings | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Доступні create/edit forms з JSON inventory | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

Зведені рядки охоплюють тільки явно перелічені успішні GET states у hosting-measurements.json. Site inline edit відкрито без збереження на 320: форма видима, page overflow 21 px зберігається через заголовок/URL. TCP/Heartbeat detail у preview не мали page overflow на всіх восьми ширинах.

### Реальна ширина таблиць

| Сторінка / viewport | Table / wrapper, px | Практичний наслідок |
| --- | --- | --- |
| Sites / 390 | **918 / 309** | Дії праворуч потребують значного внутрішнього scroll |
| Sites / 320 | **918 / 239** | Видимою лишається мала частина рядка |
| Tickets / 1920 | **1598 / 1575** | Навіть Full HD не гарантує вміщення заповненого списку |
| Tickets / 390 | **1876 / 341** | Mobile nowrap збільшує таблицю; весь рядок неможливо швидко прочитати |
| Users / 390 | **1401 / 309** | Administrative actions далеко від ідентифікації користувача |
| Companies / 390 | **850 / 309** | Contacts/assignments і actions потребують скролу |
| Monitoring HTTP history / 320, preview | **640 / 239** | Скрол локалізований, але бракує явного керування та keyboard region API |

Переповнення таблиці всередині wrapper не є автоматично помилкою. Проблема — пошук дій і даних, непрозора можливість прокручування, page overflow toolbar і відсутність відповідного mobile representation для конкретного сценарію.

### Доступна ширина shell

Expanded sidebar займає 280 px; content padding — 24 px на desktop. У preview content при 1024 innerWidth становить 729 px, простір внутрішнього Monitoring list — 679 px. При 1440 — 1145/1095, при 1920 — 1625/1575, при 2560 — 2265/2215. Collapse до 80 px звільняє ще 200 px, але користувач не повинен вручну згортати navigation, щоб знайти дозволену дію.

На 768/390/320 sidebar переходить у drawer. Новий shell використовує 1023.98 breakpoint, legacy toolbar/table rules — 991.98; Monitoring site-row має ще max-width:1023. Узгоджувати ці правила потрібно за реальною шириною контенту, включно з fractional CSS px при zoom. На 2560 таблиці можуть використовувати простір, але коротким формам потрібна максимальна читабельна ширина.

## 3. Реєстр суттєвих проблем

**P1** — перешкоджає пошуку/виконанню основної дозволеної дії або читанню важливого стану. **P2** — помітно погіршує роботу чи створює ризик регресії. **P3** — покращення послідовності/супроводу. P0 у межах цього UI-аудиту не встановлено. Шляхи відносні до кореня проєкту; номери — орієнтири поточного source.

### U01 · P1 · Toolbar переповнює сторінку

**Браузер + код.** `resources/views/portal/{ftp,hosting,hosting-accounts,companies,users}/index.blade.php:10–13`, `support/clients/index.blade.php:11–13`: form `d-flex gap-2` без wrap, search `min-width:260px`. У FTP на 320 form має right=459 при clientWidth=305; input — 260 px. Це відтворюється навіть без records, отже первинна причина не в ширині таблиці.

**Рекомендація:** shrinkable search (`min-width:0`), flex/grid wrap і mobile stacking; search повинен мати label. Не приховувати page overflow на body: це просто сховає кнопку. Activity має wrap і не показав цього дефекту; не виправляти всі списки сліпим глобальним selector.

### U02 · P1 · Дії далеко за горизонтальним краєм таблиці

**Браузер + код.** `sites/index.blade.php:71–124`, `users/index:19–89`, `support/index:76+`, `companies/index:32+`, FTP/Hosting lists: actions у останньому td; wrapper дає тільки scrollbar/текстову підказку. Sticky actions і scroll buttons відсутні. У реальному Tickets на mobile таблиця 1876 px; toolbar поміщається, але це не робить список зручним.

**Рекомендація:** універсальний enhancer для scroll controls плюс локальний вибір представлення. Для мобільного Tickets/Users/Sites — compact cards з завжди видимим view action; для статистики — таблиця. На desktop можна вибірково sticky identity/action; не фіксувати багатокнопковий блок на 320 px.

### U03 · P1 · Багато form controls не мають programmatic label

**Браузер + код.** `ftp/add:15–53`, `hosting/edit:9–12`, `statuses/edit:9–11`, `sites/add:18+`, `users/add:18+`, `users/edit:28+`, `profile/edit:27+`, `support/clients/_form:7+`, `support/show:196`. Видимі label є сусідніми елементами без `for` і control id; іноді є лише placeholder. У FTP add accessibility tree показує порожньо названі text fields.

**Рекомендація:** stable unique ids, label/for, help/error associations, правильні input types/autocomplete. У repeated topic/status rows включати record/index у id. Не перейменовувати POST names. Auth labels уже кращі; зберегти їх.

### U04 · P1 · Legacy site picker не обирає виділений варіант через Enter

**Відтворено в preview:** FTP add → ввести «Проєкт» → ArrowDown → Enter. Виділено перший із восьми suggestions, hidden selected inputs = 0. `layouts/partials/legacy-scripts.blade.php:249,316–340`: selection прив’язаний до mousedown; Enter додає тільки коли filtered.length===1, ігнорує activeIndex. ArrowDown рахує весь filtered list, а показуються лише перші вісім. Немає combobox/listbox/active-descendant contract.

**Рекомендація:** виправити existing picker, включно з click/touch, keyboard selection, visible active option, Escape і доступною назвою. Зберегти hidden `site_ids[]`. Спочатку це; Tom Select — резерв після pilot, а не обов’язкова нова залежність.

### U05 · P1 · Контраст custom status badge

**Браузер + код.** `sites/show.blade.php:23`, `sites/index:95`, `statuses/index:57`: білий текст на довільному DB color. На хостингу custom badge має foreground `rgb(255,255,255)`, background `rgb(215,221,229)`, font 12 px. Розрахований контраст **1.37:1**, читабельність низька.

**Рекомендація:** не змінюючи збережений бізнес-колір, обирати контрастний foreground у presentation helper або показувати color dot + стандартний текстовий badge. Перевірити light/dark, усі default/custom colors. Для звичайного тексту орієнтир — [WCAG contrast 4.5:1](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html); великому тексту відповідає інший поріг. Формальної conformance оцінки всього сайту не виконували.

### U06 · P2 · Довгі URL і глобальне mobile nowrap

**Браузер + код.** `sites/show.blade.php:15–28`: header flex child і URL не мають локального break/min-width contract; реальна картка переповнюється на 21 px при 320. `public/css/portal-ui.css`, останній mobile block: всім td `white-space:nowrap`, для `.fw-semibold` скасовано wrapping; усім cell `.d-flex` — nowrap!important. Це розширює tickets, contacts, assignments і change summaries.

**Рекомендація:** nowrap лишити timestamps/compact codes; назви, URL, email, notes — wrapping/читабельний preview з доступом до повного значення. Не покладатися на hover title як єдиний доступ для touch. Secret inputs можуть мати внутрішній scroll за задумом; це не доказ їх витоку чи page overflow.

### U07 · P2 · Спільні components залежать від Monitoring

**Код.** `_components.scss:1+` scope `.monitoring-ui`; `portal/forms.js:5`, `portal/help.js:6`; `components/ui/field-error.blade.php` і `validation-summary.blade.php` включають `portal.monitoring.presentation-message`. Просте використання `x-ui.input/modal` в Companies не дає всіх стилів/поведінки; додавання `.monitoring-ui` всім модулям переносить доменний coupling.

**Рекомендація:** нейтральний opt-in UI scope, generic error rendering за замовчуванням; Monitoring передає свій formatter у presentation boundary. Розділити shared tabs/help/forms від `data-monitoring-*`. Не переносити Monitoring services або backend semantics до UI core.

### U08 · P2 · Monitoring detail обходить focusable table component

**Браузер + код.** `monitoring/detail.blade.php:110–140` вручну створює `.adm-table-wrap`, тоді як `components/ui/table.blade.php:2` має tabindex/caption. На всіх трьох detail history wrappers у preview — tabindex=null, aria-label=null, min-width 640 px (`_components.scss:947–957`). Новий JS enhancer тут не запускається; legacy region enhancer на Monitoring не завантажений.

**Рекомендація:** підключити neutral table enhancer/component, явну назву та focusable overflow region, scroll controls. Денну таблицю не перетворювати автоматично на 30 карток; incidents/diagnostics можуть мати compact mobile summaries.

### U09 · P2 · Error summary і edit old values неузгоджені між модулями

**Код.** `layouts/partials/flash.blade.php:7` для legacy бере лише `$errors->first()` у toast із delay 6500. Edit inputs `companies/edit:13–25`, `hosting/edit:9–12`, `ftp/edit:102+`, `users/edit:29+` часто читають record замість `old(field,record)`. Користувач після validation fail може не бачити всіх помилок і введених значень; Sites edit panel початково d-none.

**Рекомендація:** постійний validation summary + field-level errors і фокус/посилання на поле; збереження old non-secret values, відкриття потрібного disclosure. Паролі/секрети не повертати автоматично за аналогією зі звичайним текстом. Не змінювати server validation rules. Invalid POST у цьому аудиті не надсилали: це source finding.

### U10 · P2 · Dark charts використовують неправильний token scope

**Браузер + код.** `resources/js/app.js:4,35–47` читає `--portal-*` із documentElement; dark overrides у legacy-styles задані на body. У preview root muted = #6e746f, body muted = #93a0b3. Chart labels залишаються темними на темному тлі. Для суцільного #161c26 приблизний контраст #6e746f — **3.57:1**; фактичний card background має alpha. Це розрахунок для прикладу, не аудит кожного canvas pixel. Support charts не слухають `portal:theme-changed`; Monitoring charts слухають.

**Рекомендація:** читати palette з container/body, оновлювати chart instance на theme event; зберегти values/labels. Для Support додати змістовну текстову альтернативу chart, не тільки canvas. [Знімок](ui-ux-audit-evidence/support-analytics-dark-1440.jpg).

### U11 · P2 · Confirmation cancel не має явного focus return

**Preview + код.** Heartbeat detail → «Видати / замінити ключ» відкриває modal шириною 304 px при 320, без page overflow. «Скасувати» закриває його; нового credential немає. Після cancel accessibility focus — WebArea. `portal/forms.js` викликає programmatic Modal.show і зберігає pending submitter для submit, але hidden handler лише скидає pending; explicit restore focus немає. Legacy confirm має таку саму presentation прогалину. На production операцію не відкривали.

**Рекомендація:** зберігати trigger до hidden event і повертати focus на доступний елемент; verify Tab/Shift+Tab/Escape. `layouts/portal.blade.php` legacy delete modal і `trash/index` modal також потребують aria-labelledby. Не змінювати підтверджувані actions чи payload.

### U12 · P2 · Breadcrumbs/page metadata не враховують нові екрани

**Код + hosting.** `layouts/portal.blade.php:4–21`: загальне `portal.support.*` підписує Мої компанії як Tickets; sidebar активує Support link тільки index/show. `portal/users/show`/edit та численні create/edit не всюди задають page_title; header може повторювати section замість назви дії. Більшість legacy full views починаються з h2 без h1. Skip-to-main link відсутній.

**Рекомендація:** явні page titles/breadcrumb entries, Support Companies subcontext, один h1 сторінки, keyboard skip link. Зберегти той самий permission filtering; новий sidebar пункт не є підставою розширювати права.

### U13 · P2 · Незрозумілі назви дій

**Код + browser.** `dashboard.blade.php:18` «Додати сайт» веде до Sites index; overview buttons 1–5 не описують подання. `sites/show.blade.php:36–37` action має постійний підпис «200» і може виглядати як фактичний HTTP status. Notifications bubble показує кількість останніх записів, а не unread state.

**Рекомендація:** узгодити назву і чинний route/action: Dashboard CTA до existing add route, button «Перевірити» замість імітації результату, осмислені labels режимів. Для bubble явно пояснювати recent events; не вводити unread model у UI-патч.

### U14 · P2 · Надлишковий верхній блок Monitoring на mobile

**Preview + оцінка.** При 320×1000 перша Site card починається на **y≈985**, навіть із закритими global counters. Header/subtitle/settings, run metadata, help і вертикальні filters відсувають робочий список. На 1024 expanded sidebar лишає вузьку п’ятиколонкову grid row.

**Рекомендація:** компактні run metadata, короткі пояснення з disclosure, зручний mobile filter summary і видимий applied state. KPI disclosure — зберегти. Перемикання list/card визначати за доступним місцем. Не видаляти зміст чи приховувати errors заради щільності.

### U15 · P2 · Monitoring aggregates потребують явної семантики

**Код, без зміни даних.** `MonitoringController.php:36–51`: disabled monitors враховані у global unknown; SSL counter рахує rows з not_after<=warning threshold без такого ж current-target/freshness відбору, який використовується у Site SSL summary. UI правильно розрізняє paused/planned у рядках, але global counters не тотожні цим precise badges. Global vs filtered пояснення вже є — це плюс.

**Рекомендація:** спочатку погодити визначення показників і пояснення. Не міняти scheduler/incident semantics під виглядом CSS. Якщо потрібен counter актуальних SSL warnings, це окремий read-model/query contract із тестом stale/changed-target, а не перенесення сертифікатної логіки в Blade інших модулів.

### U16 · P2 · Дві Monitoring форми можуть показувати одну validation помилку

**Код, умовний defect path.** `monitoring/site.blade.php` включає create і detail/edit; `fields.blade.php:7+` використовує shared old names, а `field-error.blade.php` створює `field-error-name` тощо лише за назвою поля. За помилки, наприклад name, обидві форми потенційно рендерять той самий error id/old value. Healthy render ids не доводить коректність error render. Invalid POST не виконували.

**Рекомендація:** перевірити error render тестом, локально ізолювати active form/error presentation і додати form prefix у error IDs/aria-describedby. Не перейменовувати request fields. Labels допомоги «Пояснення» також варто доповнити контекстом відповідного поля.

### U17 · P2 · Empty/loading/touch правила непослідовні

**Браузер + код.** `public/js/portal-ui.js` додає tabIndex/region і підказку всім wrappers незалежно від реального overflow; п’ять порожніх Trash tables на mobile мають min-width 580 і окремі scrollbars. Existing `initForms` loading працює тільки в Monitoring. `.adm-button--small` має 36 px, pager 38 px, helper/tag close дрібні; це різні рівні touch comfort.

**Рекомендація:** empty state без зайвого wide grid, overflow controls тільки коли вони потрібні; per-form busy/status і idempotent handlers. Практична ціль частих touch actions — 44 px; [WCAG 2.2 AA minimum target](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) — 24×24 CSS px або відповідні винятки/spacing, **не обов’язкові 44 px для кожної кнопки**.

### U18 · P3 · Assets і життєві цикли розпорошені

**Код.** `dashboard.blade.php:348` CDN Chart.js 4.4.3 додатково до Vite 4.5.1; `app.js` глобально імпортує Chart.js і Support setup. Inline CSS у Support analytics, inline scripts у Dashboard/Sites/Trash/Support settings, окремий company-support-assignments.js. Static `?v=20260914` у assets не зміниться автоматично при правках public assets.

**Рекомендація:** поступово перенести touched handlers у Vite modules, reuse Chart.js/palette; не робити одночасну чистку всіх legacy assets. Для FTP-викладки майбутнього build — повний manifest/assets set і cache strategy. Dependencies/build зараз не змінювати.

## 4. Універсальний table wrapper: конкретний контракт

Він має бути **невеликим progressive enhancement** над наявними таблицями, а не новою model/data layer. Scope — тільки opt-in components; permission decisions і request forms залишаються у views модулів.

1. **Контейнер.** Обмежена ширина, native horizontal overflow, min-width:0 у flex/grid ancestors. Читабельний caption/назва; `role=region` і tabindex для overflow region. Різні таблиці мають різні назви, не п’ять однакових «Таблиця з прокручуванням».
2. **Явні controls.** Ліва/права labeled кнопки поза scroll area, не поверх cells. Показувати navigation лише коли scrollWidth>clientWidth з tolerance; availability оновлювати за scrollLeft і залишком справа. Не прибирати focused control раптово: disabled state на краю, стабільне focus behavior.
3. **Вимірювання.** ResizeObserver для viewport/content, scroll handler через requestAnimationFrame; первинне вимірювання після ready, повторне при disclosure/tab open чи зміні вмісту. Idempotent init marker. Не потрібен polling timer і нова UI dependency.
4. **Input methods.** Зберегти scrollbar/touch/trackpad, не перехоплювати вертикальне wheel scrolling. Arrow/Home/End лише коли focus у region і не в input/select/textarea. Smooth scroll враховує reduced-motion. Native scroll і всі links/forms працюють без JS.
5. **Sticky header.** Opt-in. Визначити scroll container і sticky offset; один `overflow-x:auto` ancestor сам по собі не гарантує viewport sticky header. Перевірити короткий/довгий список та sticky shell. Не робити всім таблицям вкладений vertical scroll.
6. **Sticky actions.** Лише компактна колонка з opaque theme surface і border/shadow; не перекриває data/focus outline. При малій ширині — card actions або один view/menu trigger, а не зафіксовані 150 px кількох кнопок. Dropdown у wrapper перевірити на clipping; z-index не вирішує overflow clipping. Цей ризик документовано й у [Bootstrap tables](https://getbootstrap.com/docs/5.3/content/tables/#responsive-tables).
7. **Columns/cards.** Приховані другорядні поля доступні у row detail/card або через існуючий detail route. Не видаляти дозволені actions. Один набір forms/ids; якщо markup потрібно дублювати, форми/interactive IDs мають лишатися єдиними. Пріоритет — один DOM, як у Monitoring.
8. **Server state.** Не додавати client sorting/search поверх лише поточної сторінки так, ніби це весь dataset. Зберегти GET filters, withQueryString і paginator route parameters.

### Представлення для кожного типу даних

| Дані | Desktop / tablet | Mobile | Доступ до дій |
| --- | --- | --- | --- |
| Sites | Порівняльна table, identity і компактні actions за потреби sticky | Compact card: назва, URL, type/environment, business state, company | View завжди видимий; тільки наявні дозволені manual/control actions |
| FTP, Hosting accounts | Directory table, без розкриття secrets у list | Список коротких карток, host/company/login summary | Detail/edit + FileZilla link де вже дозволено; secrets тільки в чинному detail сценарії |
| Hosting providers | Проста table, без надмірних min-width | Compact list | View/edit без горизонтального пошуку |
| Companies, Support My companies, Users show companies | Table для зв’язків/напрямів | Cards з count і disclosure assignment/client summary | View завжди видимий; assign/edit тільки за existing gates |
| Users | Table для порівняння ролей/statuses | User summary card, видимий view; secondary actions у доступному menu/detail | Не змішувати read та write/approve/Telegram grants |
| Tickets | Table на достатній content width; скрол із controls | Compact ticket list: номер, client/company, topic/state, age/reply context | Open ticket видимий; reply/retry тільки у detail |
| Support Clients | Directory table | Compact contacts list, повний опис у existing edit/read view | Open завжди доступний |
| Monitoring index / Site checks | Зберегти чинний adaptive single-DOM list | Поліпшити щільність cards | Overview/details/configure за existing gates |
| Monitoring daily summaries | Table + graph; optional sticky date | Внутрішній scroll, controls, пріоритет uptime/coverage; повний рядок доступний | Тут немає потреби у CRUD actions чи 30 картках |
| Monitoring incidents/diagnostics | Table; evidence disclosure | Summary list або scroll за кількістю полів | Збережені details доступні без fake full-history UI |
| Activity | Table/chronological list, wrapping summary | Compact event list | Read-only повний summary |
| Statuses inline editor | Table при достатній ширині | Один status-editor card на запис | Зберегти form=id association, save/archive/restore gates |
| Trash | Груповані compact lists | Без порожніх wide tables | Existing payload view; не додавати restore/purge лише через редизайн |

## 5. Єдина дизайн-система без повного переписування

| Компонент | Зберегти | Доопрацювати / замінити |
| --- | --- | --- |
| Shell/navigation | shell.js, theme bootstrap, offcanvas/inert/focus, permissions | Page metadata, skip link, Support Companies context, breakpoint cleanup після міграції |
| Buttons/action groups | x-ui.button, 44 px default, реальні routes | Small/touch contract, labels, visible mobile primary action; semantic variants |
| Tables | Native table semantics, Laravel server pagination, наявні wrappers | Named overflow enhancer, arrows, локальні cards, per-column wrapping |
| Filters | GET values/reset/withQueryString | Stable responsive toolbar, applied-filter state; не heuristic select count |
| Fields/errors | Existing Bootstrap controls, names/rules; нові field components як база | labels/IDs/old/error summary, domain-neutral formatter, form-scoped IDs |
| Select/multiselect | Native selects; Companies checkbox picker | Виправити старий tags picker; Tom Select тільки за доведеної потреби |
| Modals | Bootstrap один раз | accessible title, scrollable body за потреби, trigger focus return, original submitter |
| Alerts/loading/empty | Існуючі x-ui компоненти | Постійні validation errors, busy states за opt-in, відмінність no-data/no-results |
| Status/badges | Semantic tone tokens, текстові стани Monitoring | Контраст DB colors, не кодувати стан лише кольором; не змішувати business/desired/observed |
| Charts | Chart.js, Monitoring theme-event pattern, data tables | Єдина palette/lifecycle; Support fallback та empty states |

Нові залежності для цих змін не обов’язкові. Найважливіші глобальні виправлення — toolbar, нейтральні компоненти, wrapper, labels/errors/theme. Локальними лишаються порядок полів/колонок, ticket conversation, credential flows, Monitoring metrics та assignment presentation.

## 6. Ілюстрації та критерії майбутньої перевірки

Усі наведені знімки — **локальний synthetic preview**, не скопійовані робочі дані.

![Monitoring 1440 — нова оболонка та site list](ui-ux-audit-evidence/monitoring-1440.jpg)

![FTP 320 — toolbar виходить за межі сторінки](ui-ux-audit-evidence/ftp-320.jpg)

[Monitoring 320](ui-ux-audit-evidence/monitoring-320.jpg): відсутність overflow не усуває надмірної висоти верхнього блоку. [Support analytics dark](ui-ux-audit-evidence/support-analytics-dark-1440.jpg): chart labels мають неправильну palette.

Для кожного майбутнього пакета: усі вісім ширин, expanded/collapsed/mobile sidebar, довгі назви/URL/email, empty/no-results/populated/error states, keyboard і permitted actions. Для wrapper — mouse/trackpad/touch, left/middle/right scroll, resize/no-overflow, dropdown clipping, без JS. Для forms — linked labels/errors, old values, disabled/read-only та правильний submitter. Actual zoom 200/400% і справжній mobile browser залишаються обов’язковим QA перед завершенням модернізації.

[W3C Reflow](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) допускає окремі двовимірні data tables, але звичайні toolbars/text мають reflow; internal table scroll не виправдовує обрізану кнопку пошуку або URL у заголовку.

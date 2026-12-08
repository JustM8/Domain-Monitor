# ADM Portal — план UI/UX модернізації

**16.10.2026. Stage 1/2 встановлені на production за підтвердженням користувача. Stage 3 завершено локально; етапи 4–16 заплановані.** [Stage 1](UI-UX-STAGE1.md), [Stage 2](UI-UX-STAGE2.md), [Stage 3 — результати й FTP](UI-UX-STAGE3.md). Stage 3 на production не викладався. Підстава: [поточний стан](UI-UX-CURRENT-STATE.md), [дефекти U01–U18](UI-UX-RESPONSIVE-AUDIT.md), [дослідження бібліотек](UI-UX-OPEN-SOURCE-RESEARCH.md).

## 1. Послідовність і межі

Рекомендовано **16 невеликих етапів**. Почати з **1 — усунення реального mobile page overflow**. Після цього 2–4 створюють нейтральну основу для наступних модулів. Потім переносити модулі по одному; кожен має review і самостійний rollback. Це не пропозиція однієї великої frontend міграції.

Залишити Laravel 10, Blade, Bootstrap, Sass, Vite, Chart.js. Нові npm/composer залежності за замовчуванням не потрібні. Бібліотека Tom Select може стати окремим рішенням після етапу 4; зміна dependency lock не повинна потрапити в пакет випадково.

Шляхи в цьому документі відносні до `D:/OSPanel6/home/adm.chk`. Файли з позначкою **новий** — запропоновані; у поточному аудиті вони не створювалися. Списки файлів — цільовий scope, не готовий deploy inventory. Для текстів використовувати наявні `lang/uk/portal.php`, `lang/en/portal.php`, не змінювати глобальну validation мову API.

### Незмінні контракти всіх етапів

- Existing route names/URLs, HTTP methods, CSRF, request field names/enums, server validation і permissions. UI не надає нові права.
- Site business status, desired control state, remote-control permission і observed Monitoring state лишаються різними поняттями.
- Не змінювати схему БД, моделі призначень, access-link/auth/webhook, Support delivery/attribution, FTP/Hosting credential storage, API, cron/jobs, Monitoring scheduler/storage/accounting.
- UTC storage і display Europe/Kyiv лишаються; presentation components не вводять власний timezone parser.
- Спільний UI не завантажує моделі інших модулів і не обчислює domain states. Передавати готові values/slots; gates лишати у module views.
- У migration UI scope legacy assets залишаються для ще не перенесених views. Один DOM handler має одного власника; не вмикати старий і новий enhancer на одному control.

## 2. Спільні критерії завершення і тестова політика

Кожен етап містить scoped diff, актуальний перелік файлів, before/after evidence, браузерний результат і перевірку непорушення contracts. Орієнтовний обсяг нижче — engineering estimate включно з локальною перевіркою, без очікування узгоджень; 1 робочий день ≈6–8 год. Наявні hidden dependencies можуть змінити оцінку.

**Браузерний набір B:** ширини 2560/1920/1440/1366/1024/768/390/320, sidebar expanded/collapsed/drawer, light/dark, довгі тексти, empty/no-results/populated. Відсутність page overflow, усі дозволені actions доступні. Перевірити keyboard Tab/Shift+Tab/Enter/Escape і видимий focus; для модифікованих controls — touch/trackpad та reduced motion. Actual zoom 200/400% і mobile keyboard перевіряти для touched layout, фінально на реальному телефоні. Не видавати viewport simulation за touch/zoom.

**Автоматизація:** для чистого CSS/copy виправлення достатньо B і наявних релевантних render/permission tests; не створювати тести, що просто повторюють CSS selectors. Для поведінки wrapper/picker/modal потрібні meaningful browser interaction checks. Для форм — existing PHP feature tests names/method/CSRF/permissions/validation. Використовувати SQLite memory і fake HTTP/Telegram/socket, а не робочу БД. Запускати релевантні тести, а після shared UI changes — повний suite; не повторювати весь suite без нової причини.

Безпечна чинна команда з AGENTS.md:

```powershell
& 'D:/OSPanel6/modules/PHP-8.3/php.exe' -d 'sys_temp_dir=C:/Users/Mate/Documents/ChatGPT/adm.ck' vendor/bin/phpunit
```

Це інструкція для **майбутньої реалізації**. У поточному аудиті PHPUnit/build/migrations не запускалися. Історичні «80 tests PASS» не є результатом цього аудиту.

Існуючий preview не містить `company_support_assignments`. Перед browser QA етапів 8–10 потрібен актуальний **окремий synthetic fixture** із реальним schema contract і тими самими DB guards; його підготовка — майбутня тестова робота поза production. Не мігрувати старий fixture чи робочу БД автоматично в UI-задачі.

## 3. Етапи

### 1. Прибрати mobile overflow toolbar та довгого Site URL

**Мета / проблеми:** швидко повернути доступ до пошуку й тексту, U01/U06. **Scope:** `resources/views/portal/{ftp,hosting,hosting-accounts,companies,users}/index.blade.php`, `support/clients/index.blade.php`, `sites/show.blade.php:15–28`; за потреби `public/css/portal-ui.css` та cache version у `layouts/partials/assets.blade.php`.

**Компоненти:** shrinkable/wrapping GET search toolbar, mobile stacking; localized long-text wrapper/min-width:0 для Site header. Можна використати наявні Bootstrap utilities і дуже малий opt-in selector, не чекати нового kit. Не робити глобальний overflow-x:hidden.

**Залежності:** немає. **Ризики:** новий wrap на desktop, кнопка create/Find міняє порядок, зачеплені legacy styles. **Тести:** B, передусім 390/320 з довгим URL; GET search/reset зберігають parameters; наявні PortalPermissions/PortalDetails smoke. Нові PHP тести для самих відступів не потрібні.

**Готово:** page delta=0 для шести списків і long-URL detail; Find/create видимі; table scroll лишається локальним. **Обсяг:** 3–5 год. **FTP окремо:** так; Blade/public assets і cache bump, без міграції. Якщо торкнулися Sass — потрібен узгоджений build set, описаний нижче.

### 2. Зробити існуючі UI components нейтральними

**Мета / проблеми:** повторне використання без domain leakage, U05/U07/U11/U12. **Scope:** `resources/sass/portal/{_tokens,_components,_responsive,_shell}.scss`, **новий** `resources/sass/portal/_ui.scss`, `resources/sass/app.scss`; `resources/views/components/ui/{field-error,validation-summary,modal,confirm-dialog,button}.blade.php`; `resources/js/portal/{forms,help}.js`, `resources/js/app.js`; shell partials. Для контрасту — невеликий presentation helper/partial **новий** `resources/views/components/ui/business-status.blade.php` і existing Site/Statuses badge call sites.

**Компоненти:** explicit neutral opt-in scope; generic text errors з formatter/slot для Monitoring; named modal і focus return; semantic status badge з контрастним foreground або dot/text; shared typography/touch tokens; skip-to-main. Виносити лише primitives, які вже потрібні двом модулям. Не переносити весь 1300-line Monitoring Sass без розбору.

**Залежності:** 1 бажаний, функціонально незалежний. **Ризики:** CSS specificity, Monitoring localization, приховані fieldsets, duplicate submit; середній shared regression risk. **Тести:** B на Monitoring і одному legacy pilot; PortalUiContractsTest, MonitoringUiPresentationTest, PortalPermissionsTest, далі suite. Meaningful browser checks: cancel focus return, disabled controls і original submitter. Generic component render не повинен потребувати Monitoring models/translations.

**Готово:** ті самі компоненти працюють у двох UI scopes; neutral errors не імпортують Monitoring partial; контраст 12 px badge ≥4.5:1 на конкретних samples; legacy не перейменовано масово. **Обсяг:** 1–1.5 дня; якщо diff росте, розділити styles і form/modal behavior на два review, завершити обидва до широкого adoption. **FTP:** так, shared base package + повний build; вимагає smoke старих і нових сторінок.

### 3. Responsive table wrapper з pilot у Sites list

**Мета / проблеми:** U02/U08/U17. **Scope:** `components/ui/table.blade.php`, **новий** `resources/js/portal/tables.js`, `_ui.scss`, `resources/js/app.js`, `portal/sites/index.blade.php`; legacy auto-wrapper у `public/js/portal-ui.js` — тільки exclusion/idempotency для pilot.

**Компоненти:** named overflow region, arrows + edge disabled states, ResizeObserver, native input methods, reduced-motion; optional sticky identity/action API. Спочатку table, без одночасного cards redesign. Політика і edge cases — розділ 4 responsive-аудиту.

**Залежності:** 2. **Ризики:** duplicate wrappers, scroll focus, overlay clipping, sticky ancestor behavior. **Тести:** B; no-overflow/left/middle/right, resize, hidden→open, no JS, search/pagination, keyboard, touch/trackpad; одна interaction-перевірка на кожний реальний edge case, не snapshots усіх CSS rules. Existing Site permissions.

**Готово:** кінець Sites row досяжний усіма input methods; arrows відповідають фактичному scroll; page delta=0; без JS лишається читабельна table. **Обсяг:** 0.75–1 день. **FTP:** так, залежить від shared package 2 і узгодженого build.

### 4. Виправити keyboard/touch site picker

**Мета / проблеми:** U03/U04. **Scope:** tags block у `layouts/partials/legacy-scripts.blade.php`, за потреби **новий** `resources/js/portal/selectors.js`, `portal/{ftp,hosting-accounts}/{add,edit}.blade.php`, `_ui.scss`/legacy CSS. На першому кроці не міняти Companies assignment picker.

**Компоненти:** accessible name, active option, Arrow/Enter/Escape, bounded visible options, click/touch; зберегти hidden `site_ids[]`, selected IDs і read-only behavior. Простий selector лишається native. Якщо ремонт уже дає надійний UX, завершити без npm install.

**Залежності:** 2 для нового scope; сам keyboard fix можна виконати раніше. **Ризики:** випадковий submit, втрата selected values, readonly UI дозволяє локальну зміну. **Тести:** 0/1/багато збігів, понад 8 results, Enter на selected row, remove, duplicate prevention, no-JS fallback, existing FTP/Hosting permissions. Browser перевірка відтворення U04 обов’язкова.

**Готово:** всі дозволені selection actions працюють з клавіатури й touch; request shape незмінна. **Обсяг:** 0.5–1 день. **FTP:** так; без нових dependencies. Tom Select adoption, якщо його окремо оберуть, — окремий lock/build/package з 1–2 днями pilot QA.

### 5. Sites: mobile list, detail і форми

**Мета:** довести основний робочий модуль до нового стандарту, U02/U03/U06/U09/U13. **Scope:** `portal/sites/{index,add,show,presentation-fields,operation-mode}.blade.php`, Site include `portal/monitoring/options.blade.php`; за потреби **новий** `resources/js/portal/sites.js` для поточного edit toggle, `_ui.scss`.

**Компоненти:** adaptive compact Site cards, full URL access, facts/actions, linked labels/errors, old values, automatic error disclosure. «200» перейменувати як дію, не вигадувати current measurement. Зберегти control reason fields і відмінність sites.write/sites.control.

**Залежності:** 2–4. **Ризики:** inline-edit visibility/validation, PM control без write, primary monitoring checkbox, duplicated forms/IDs. **Тести:** B із довгими URLs; PortalDetailsTest, PortalPermissionsTest, PortalUiContracts/Monitoring integration tests; actions contracts перевіряти із fake networking, не на живих сайтах.

**Готово:** view і дозволені actions доступні при 320; error відкриває потрібний блок; credentials masked; business/control/availability не об’єднані. **Обсяг:** 1–1.5 дня. **FTP:** так, module-only поверх base; без routes/schema change.

### 6. FTP: compact list і доступні create/edit

**Scope:** `portal/ftp/{index,add,edit}.blade.php`, reusable secret/picker UI; **новий** `components/ui/secret-field.blade.php` за реального дублювання, shared JS adapter. **Мета:** list→detail без горизонтального пошуку action, однакові labels/error/secret feedback. Зберегти FileZilla route і чинні права, не виносити password до list.

**Залежності:** 2–4; Site presentation не обов’язковий. **Ризики:** password unchanged vs replace, empty selection, clipboard status, credential leakage через debugging. **Тести:** B з окремим synthetic FTP record, masked read/edit/no-write, copy feedback без реальних credentials, existing PortalDetails/AccessAuthorization. FileZilla contract тестувати fake/synthetic, браузером не експортувати робочі доступи.

**Готово:** populated і empty list коректні, keyboard picker/labels працюють, усі старі forms/CSRF/gates збережені. **Обсяг:** 0.75–1 день. **FTP пакет:** так, одна незалежна модульна викладка після base.

### 7. Hosting та Hosting accounts

**Scope:** `portal/hosting/{index,add,edit}.blade.php`, `portal/hosting-accounts/{index,add,edit}.blade.php`, shared secret/selector. **Мета:** один directory/form pattern; видимі labels замість placeholders, адекватна максимальна ширина коротких полів, compact mobile accounts.

**Залежності:** 2–4 і secret primitive 6, якщо він потрібен. **Ризики:** required hosting_id, sites associations, password/SSH readonly/replace semantics, CSS plain card→UI card. **Тести:** B з довгими provider/login/site назвою, порожні accounts, read/write role contracts; PortalDetails/AccessAuthorization і відповідні validation tests.

**Готово:** усі шість views узгоджені, зв’язки й secret submission не змінені. **Обсяг:** 1–1.5 дня. Для коротших Codex задач виконувати provider views і accounts views послідовно двома review. **FTP:** два самостійні пакети поверх base; без schema.

### 8. Companies і topic assignments

**Scope:** `portal/companies/{index,add,edit,support-manager-field}.blade.php`, `public/js/company-support-assignments.js` або його окремий Vite adapter. **Мета:** cards/summary для списку, доступні форми та існуючий details+checkbox picker у єдиному оформленні.

**Залежності:** 2–3; актуальний synthetic fixture для browser QA. **Ризики:** multiple assignments, clear vs omitted field, inactive assignments preservation, Manager/PM eligibility. Не замінювати picker/collection model тільки заради зовнішнього вигляду.

**Тести:** B із кількома topic/user, довгими іменами, inactive/unavailable rows, zero results; CompanySupportManagerTest, PortalPermissionsTest. Скасування локальних змін не повинно створювати request. **Готово:** видимі view/edit actions, readable assignments, усі shape/permission/omission contracts збережені. **Обсяг:** 0.75–1 день. **FTP:** так, UI поверх уже сумісного Companies backend; не змішувати з його schema deployment.

### 9. Support → Мої компанії та Users read-only detail

**Scope:** `portal/support/companies/{index,show,clients,assignments}.blade.php`, `portal/users/show.blade.php`, `layouts/portal.blade.php`, `layouts/partials/sidebar.blade.php` для breadcrumb/active context. **Мета:** compact read-only cards/facts, явні employee/scope/search, доступний повний список clients/directions.

**Залежності:** 2–3, 8 бажаний; актуальний fixture. **Ризики:** Manager бачить тільки своє, Admin/PM all scope, real company_id vs name, users.read не стає users.write. **Тести:** B; SupportCompanyViewsTest, CompanySupportManagerTest, PortalPermissionsTest; pagination/filters/back navigation, mine/all/selected employee, empty assignments.

**Готово:** view action видно на 320, правильні breadcrumb і active context; обмежені дані не показуються через shared UI slots. **Обсяг:** 0.5–1 день. **FTP:** так; template/nav package, routes/migrations не змінюються.

### 10. Users, Profile і Access Bot presentation

**Scope:** `portal/users/{index,add,edit}.blade.php`, `portal/profile/edit.blade.php`, shared fields/errors/secret controls. **Мета:** user mobile cards, читабельні approval/email/active/Telegram states, доступні форми; Profile company block зберегти read-only.

**Залежності:** 2–4, 9 для узгодженого show. **Ризики:** approval vs role vs active; self-protection, password confirmation, Telegram one-time request. **Тести:** B; PortalPermissionsTest, AccessAuthorizationTest, AccessBotPermissionsTest, EmailVerificationTest, CompanySupportManagerTest. Тести запитів із fakes; у браузері реальні Telegram request/approve/revoke не виконувати.

**Готово:** дозволені read/actions доступні; поля й status labels однозначні; read-only/write distinction не послаблено; errors не губляться. **Обсяг:** 1–1.5 дня. **FTP:** так, без auth/access protocol change.

### 11. Support tickets і conversation

**Scope:** `portal/support/{index,show}.blade.php`, за потреби **новий** `resources/js/portal/support-tickets.js` для presentation busy/feedback. **Мета:** compact ticket list, стабільні filters, conversation hierarchy, доступний composer і читабельна delivery/error/retry інформація.

**Залежності:** 2–3. **Ризики:** sender attribution, delivery pending/failed/sent, retry double-send, disabled closed-ticket action. Не додавати polling, autosend або optimistic sent status. **Тести:** B з довгими текстами та failed delivery; SupportDeliveryTest, SupportClosureRegressionTest, SupportTelegramAttributionTest. Browser — тільки synthetic submit/confirmation; реальні відповіді не надсилати.

**Готово:** open action завжди видимий, composer має label/errors, busy зберігає payload, повідомлення/автори не переінтерпретовані. **Обсяг:** 1 день. **FTP:** так, module package без зміни bots/webhooks.

### 12. Support Clients і Settings

**Scope:** `portal/support/clients/{index,add,edit,_form}.blade.php`, `portal/support/settings.blade.php`; за потреби **новий** `resources/js/portal/support-settings.js` замість локального dynamic-row script. **Мета:** compact contact list, linked labels/types/errors; dynamic topic row доступна з keyboard; native multiple select має чіткі інструкції або existing checkbox presentation.

**Залежності:** 2–4. **Ризики:** array names/topics indices, is_active checkbox omission, responsible_user_ids, company_name відокремлений від company_id. **Тести:** B, add/remove synthetic topic row без save, multi-selection keyboard/no-JS; existing Support/Company view tests та request shape validation.

**Готово:** unique ids у repeated rows, правильні POST names/disabled states, усі контакти доступні без horizontal action hunt. **Обсяг:** 0.75–1 день. **FTP:** так; Clients і Settings можна викласти окремо.

### 13. Dashboard і Support analytics

**Scope:** `portal/dashboard.blade.php`, `portal/support/analytics.blade.php`, `resources/js/app.js`, **нові** `resources/js/portal/{dashboard,support-analytics}.js`, спільний palette adapter поряд із `portal/charts.js`. **Мета:** забрати додатковий Chart.js CDN, коректна темна palette, semantic mode controls, зрозумілі empty/chart text alternatives; правильний Dashboard add CTA.

**Залежності:** 2; shared chart primitive використовує event, не Monitoring payload. **Ризики:** п’ять режимів Dashboard, hidden-canvas resize, подвійна chart initialization, metrics не можна «покращувати» зміною формул. **Тести:** B у всіх п’яти режимах, dark/light switch без reload, null/zero/no-data, chart vs text/table consistency; browser console/network smoke, відповідні Dashboard/Support/attribution render contracts.

**Готово:** один Chart.js runtime у portal bundle, charts readable після theme switch, режими мають осмислені labels, значення незмінні. **Обсяг:** 1–1.5 дня. **FTP:** так, обов’язково Blade+manifest+assets як узгоджений набір.

### 14. Statuses, Activity і Trash

**Scope:** `portal/statuses/{index,add,edit}.blade.php`, `portal/activity/index.blade.php`, `portal/trash/index.blade.php`; за потреби **новий** `resources/js/portal/trash.js`. **Мета:** mobile status editor cards із єдиними forms, wrapping audit summaries, compact trash empty/group state та доступний payload modal.

**Залежності:** 2–3, контрастний badge з 2. **Ризики:** input form= association при cards, archive/default-sync contracts, permission-purge boundaries, довгі JSON tokens/escaping. **Тести:** B, synthetic long payload modal keyboard/title/scroll, empty groups, external-form submission shape, existing PortalPermissions/PortalTime contracts; жодних real archive/purge/default-sync у browser QA.

**Готово:** усі старі дії зберегли methods/names/gates, summary читабельний, modal не переповнює viewport, нових destructive actions немає. **Обсяг:** 0.75–1 день. **FTP:** так, можливі три менші незалежні module packages.

### 15. Guest/auth і pending approval consistency

**Scope:** `layouts/app.blade.php`, `auth/{login,register,verify,passwords/email,passwords/reset,passwords/confirm}.blade.php`, `welcome.blade.php`, `portal/pending-approval.blade.php`. **Мета:** вирівняти visual tokens, page titles, form/help/feedback; зберегти кращі існуючі label/for. Guest asset alignment — окреме явне рішення: використовувати наявний Vite Bootstrap або залишити pinned CDN до наступного пакета.

**Залежності:** 2; 10 бажаний для статусів. **Ризики:** auth templates різних states, autocomplete/current-password vs new-password, reset token, mail send. Не вмикати нові auth/approval flows і не підключати генератор паролів сліпим selector до login.

**Тести:** B, keyboard/autofill/errors, correct guest/auth redirects; EmailVerificationTest і auth/permission contracts із fake mail. Реальні registration/reset-email/verification requests не надсилати. **Готово:** titles/themes/fields узгоджені, routes/tokens/auth behavior незмінні. **Обсяг:** 0.5–1 день. **FTP:** так; asset switching лише узгодженим set, без backend config.

### 16. Monitoring polish і фінальна міжмодульна перевірка

**Scope:** `portal/monitoring/{index,site,detail,fields,settings}.blade.php`, `_components.scss`/`_responsive.scss`, shared table/errors/help та вузькі adapters `portal/{monitoring,charts}.js`. **Мета:** застосувати випробуваний shared wrapper, compact mobile top/filter state, form-scoped errors/IDs, контекстні help labels. Зберегти site-oriented overview, single DOM і чесні metrics/SSL explanations.

**Залежності:** 2–4; перевірені contracts усіх touched модулів. **Ризики:** primary/additional forms, HTTP/TCP/Heartbeat, paused/planned/unknown, unavailable history, SSL stale evidence, repeat submitter. **Тести:** B для трьох типів, create/edit validation errors в одному Site overview, keyboard tabs/modal/table, null coverage/p95 і changed-target SSL; PortalUiContractsTest, MonitoringUiPresentationTest, MonitoringV2Test, потім повний suite із fakes.

**Окрема межа:** U15 global counters — спочатку погодити визначення. Якщо змінюється aggregate query, оформити окремий read-model subtask із тестами disabled/stale/changed-target і explicit review; не включати scheduler/storage changes. UI polish може завершитися без цього, якщо підписи чесно описують наявний counter.

**Готово:** Monitoring не регресував, errors мають unique IDs/правильний form context; усі модулі проходять спільний B, true zoom/mobile та allowed-action audit; немає domain dependency у neutral UI. **Обсяг:** 1 день плюс 0.5 дня фінального cross-module QA. **FTP:** так, module polish package; фінальний regression gate не вимагає одночасної викладки решти модулів.

## 4. Deployment strategy для майбутньої реалізації

Жодного FTP-пакета зараз не створено. Для кожного реалізованого етапу пізніше:

1. Окремий exact inventory create/modify/delete, prerequisites, QA evidence і rollback. Не замінювати цілі app/Modules або resources/views каталоги.
2. Якщо змінено тільки Blade/public assets — викладати лише ці файли й відповідний cache version. Не включати сторонні незакомічені зміни з інших задач.
3. Якщо змінено Sass/JS — локально зібрати чинним toolchain; доставити весь потрібний **новий manifest + hashed CSS/JS/fonts/chunks**. Node/npm на hosting для цього не потрібні. Нові hashed assets завантажуються до переключення manifest; старі assets тримати до перевірки/rollback, не видаляти wildcard.
4. Existing compiled views/cache handling описати цільово. Не чіпати APP_KEY/.env, production DB, cron/webhook; migrations/seed не потрібні для UI phases.
5. Для shared base спочатку smoke на old і new content; для module package — цей модуль плюс shell/Monitoring compatibility. Rollback повертає попередні views/manifest/asset set, не відкочує бізнесові дані.

Незалежність FTP-пакета означає можливість окремої викладки **після його prerequisites**, а не відсутність залежності від shared base. Для спільних lang/components files потрібна послідовна інтеграція, щоб пізніший пакет не повернув старі рядки попереднього.

## 5. Рішення користувача до реалізації

| Рішення | Рекомендований default | Що змінює |
| --- | --- | --- |
| Bootstrap чи обов’язковий Tailwind | **Залишити Bootstrap**, розвиток чинного shell/Monitoring style | Перехід на Tailwind — інший scope/build/migration plan, не додаткова маленька бібліотека |
| Mobile lists | Cards/compact list для operational directories; таблиця для порівняльної статистики | Пріоритет полів, кількість visible actions; запропонований mapping уже в аудиті |
| Видима дія рядка | Завжди view/detail, решта за правами й потребою | Sticky actions/mobile menu density |
| Щільність великого екрана | Повна ширина tables; обмеження коротких форм | Без глобального max-width для всього порталу |
| Multiselect | Спочатку виправити existing picker; Tom Select лише після оцінки | Чи з’явиться нова dependency і окремий pilot |
| Monitoring counters | Погодити значення paused/unknown і актуального SSL warning | Лише якщо змінюється зміст counter/query; UI не має змінювати його мовчки |
| Guest asset strategy | Узгодити перед 15; за замовчуванням вирівняти на наявний local build після auth QA | Прибирання CDN та підтримка теми |

Ці рішення не блокують сам аудит. Для старту етапу 1 вибору нової бібліотеки не потрібно. Перед реалізацією достатньо визначити scope конкретного пакета; затверджувати весь 16-етапний бюджет наперед не обов’язково.

## 6. Основа промпта для окремої Codex Medium задачі

```text
Виконай тільки етап N з docs/UI-UX-IMPLEMENTATION-PLAN.md.
Спочатку AGENTS.md, потім потрібні розділи UI-UX-CURRENT-STATE.md
і findings з UI-UX-RESPONSIVE-AUDIT.md. Звір актуальний код.
Працюй лише в переліченому scope. Збережи routes/methods/names/CSRF,
permissions, domain semantics, UTC/Kyiv та інтеграції.
Не оновлюй залежності, не мігруй БД, не запускай production actions/cron.
Застосуй browser set B і релевантні existing tests із fake networking.
Надай diff, exact file inventory, результати й межі перевірки.
Не створюй FTP-пакет і не викладай на hosting, якщо це окремо не замовлено.
```

Після кожної реалізації оновлювати фактичний статус відповідного етапу та профільну документацію. Stage 1 **завершено локально**, перевірки й FTP inventory: [UI-UX-STAGE1.md](UI-UX-STAGE1.md). Stage 2 **завершено локально**: [результати й FTP](UI-UX-STAGE2.md). Stage 3 **завершено локально**: [результати й FTP](UI-UX-STAGE3.md). Етапи 4–16 лишаються **запланованими**.

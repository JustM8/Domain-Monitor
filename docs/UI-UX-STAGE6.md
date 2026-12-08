# Stage 6 — FTP, Hosting, Hosting Accounts

Завершено локально 20.10.2026. Production не змінювався. Stage 1–5 на production — за підтвердженням користувача. Чистий FTP-пакет готовий.

## Повне покриття views

| Модуль | Оновлені views | Видимий результат |
| --- | --- | --- |
| FTP | `portal/ftp/index`, `add`, `edit`; новий `fields` | Compact desktop table / mobile cards; host, company, sites, login і дії доступні. Add/Edit з секціями зв’язків, FTP, IP access, приміток. Поточні дані та редактор розділені, FileZilla лишився окремою доступною дією. |
| Hosting | `portal/hosting/index`, `add`, `edit`; новий `fields` | Таблиця/картки провайдерів, читабельна panel URL і account count. Однакова форма до 760 px з labels, підказками та errors замість placeholders-only edit. |
| Hosting Accounts | `portal/hosting-accounts/index`, `add`, `edit`; новий `fields` | Картки показують account → hosting → sites, у списку до трьох sites і count решти, усі зв’язки видно в detail. Секції зв’язків/акаунта/SSH/приміток, короткий port і адаптивні password controls. |

Усі дев’ять повних views оновлено. Застосовано `.adm-ui`, нейтральні form/error components, Stage 3 `x-ui.table scroll-navigation` і поточні tokens. CSS ізольований `.access-ui`; Light/Dark чинної системи. Основні дії видимі в mobile cards. Desktop actions закріплені праворуч, пошук/скидання не розтягують сторінку. Нових server-side фільтрів або бізнес-функцій не додано.

## Site Picker і паролі

- Виправлено відтворений старий дефект: пошук «Проєкт» → ArrowDown → Enter раніше давав 0 вибраних сайтів при наявних результатах. Новий handler обирає активний варіант, зокрема десятий із 33 результатів.
- Немає межі вісім невидимих результатів: список прокручується, active option доводиться до видимої області. Arrow Up/Down, Enter, Escape, Tab, click; результат вибирається стандартним click handler, придатним для touch. Enter у пошуку не надсилає форму. Є combobox/listbox/active-descendant, counts, empty state, removable chips і duplicate prevention.
- `site_ids[]` лишився контрактом. Збережено порядок початкових IDs (важливо для FTP primary site); native select має fallback без JS, після enhancement disabled, щоб не дублювати submitted IDs. Old selected values і errors відновлюються. PM не може локально змінювати read-only picker.
- Компонент `components/ui/site-picker` використовується тільки чотирма формами FTP/Hosting Accounts. Старий initializer вилучено з `legacy-scripts`; інші handlers не змінені. Companies/Support picker лишився окремим і незмінним; нових npm dependencies немає.
- Спільний `components/ui/secret-field`: поточні password/SSH values приховані, окремі show/hide/copy, доступні labels і copy feedback без значення секрету. Password replacement поля початково порожні, з підказкою «порожнє збереже поточний». У списках секретів немає. Controllers і encryption не змінені.

## Перевірки

- **39 PHP tests / 1024 assertions PASS**: PortalUiContracts, PortalPermissions, AccessAuthorization, NeutralUi, SupportUi, SitesUi, TableNavigation (30/638) + AccessPickerUi та AccessBotPermissions (9/386). Нові 2/31 захищають validation selection/native fallback/read-only/secret-free lists. Access Bot/FileZilla перевіряються лише з fake/synthetic даними.
- **35 JS assertions PASS**: SitePicker 19 (active Enter, >8, association order, duplicates, remove, empty, Escape, composition guard, readonly, idempotency), TableNavigation 16. Тести запускають реальні handlers на ізольованих DOM fixtures без БД/мережі.
- Vite production build PASS, 127 modules. Поточні bundles: `assets/app-DezQGfjS.css` і `assets/app-Di3gLuBC.js`. Лише наявні Sass/Bootstrap deprecations, dependencies незмінні.
- **72 browser states**: 9 views × 1920/1366/390/320 × Light/Dark. Немає page overflow, duplicate IDs, видимих полів без labels, початково показаних паролів. Репрезентативні скриншоти, а не сотні зображень.
- Пошук/скидання/пагінація всіх трьох списків: один потрібний запис у search і 4 записи на page 2. Empty state працює. На 1366 FTP/Accounts мають реальне table overflow 207 px, права стрілка доходить до кінця. Hosting при цій ширині вміщується; mobile lists є картками.
- Шість add/edit validation states: summary, inline errors, old note і selected sites збережені. Після validation відновлюється також знятий IP access checkbox. Native multiselect без JS видимий і має 5 початкових зв’язків. Усі 9 form contracts (action/method/набори successful request names) збігаються з baseline, CSRF/PUT/DELETE лишилися.
- Roles: Admin/Developer мають чинний edit; PM тільки read, picker не редагується й save немає; Manager має чинну відмову доступу. Права не розширені.
- Password show/hide працює; copy повертає «Скопійовано», replacement поле порожнє. У QA logs немає значень паролів. Браузером FileZilla credentials не експортувалися.
- **40 regression states Sites/Support** (1366/320 Light/Dark) чисті; Sites edit і Support відповідальні picker також перевірені. SHA-256 baseline підтвердив незмінність їхніх views/JS/Sass, business code, Monitoring, permissions, routes/models/DB/migrations/.env/lock-файлів.

Браузер працював тільки з окремим синтетичним SQLite fixture; business POST і зовнішній networking заблоковані. Фізичні iOS/Android/touch hardware не перевірено — перевірені mobile viewports і стандартний click шлях. Real production deploy/credentials/DB/FTP/SSH з’єднання поза Stage 6. Повний suite не запускався повторно; відоме старе падіння PortalDetailsTest:36 не виправлялося і не включалося в targeted run.

## Докази та FTP

[Галерея До / Після](ui-ux-stage6-evidence/index.html): усі дев’ять views на 1920/390, picker відкритий і з вибраним сайтом, додаткові Dark 320 і mobile edit/errors.

[Матриця](ui-ux-stage6-evidence/matrix.json) · [Взаємодії](ui-ux-stage6-evidence/interactions.json) · [Контракти](ui-ux-stage6-evidence/form-contracts.json) · [Ролі](ui-ux-stage6-evidence/roles.json) · [Sites/Support](ui-ux-stage6-evidence/regression.json) · [PHP base](ui-ux-stage6-evidence/phpunit-relevant.txt) · [PHP access](ui-ux-stage6-evidence/phpunit-access.txt) · [JS picker](ui-ux-stage6-evidence/site-picker.txt) · [JS table](ui-ux-stage6-evidence/table-navigation.txt).

`deploy-update/` повністю перескладений: **25 application files + DEPLOY.txt = 26 файлів**. 12 views/includes, 8 shared presentation sources, manifest і 4 current assets. Exact FTP paths, backup, порядок assets→includes/views→manifest, view:clear і rollback описані в українському DEPLOY.txt. Старий Stage 5 пакет збережено поза проєктом у папці задачі `stage6/previous-deploy-update`. У пакеті немає tests/fixtures/docs/.env/vendor/node_modules або старих assets; Sites/Support views не перепаковувалися.

[Inventory і SHA-256](ui-ux-stage6-evidence/package-check.json): усі 25 application files тотожні поточним локальним версіям. Пакет готовий до production FTP після штатного backup, без npm/composer/migrations на hosting. Production не змінено.

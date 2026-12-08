# ADM Portal — аудит UI/UX і план редизайну

Дата: 12.10.2026. Фактичний проєкт: `D:/OSPanel6/home/adm.chk`.
Статус: користувач погодив реалізацію першої ітерації: спільна оболонка порталу та Monitoring V2 з українською локалізацією, поясненнями й адаптивністю. Локальну реалізацію та перевірки описано в [UI-UX-IMPLEMENTATION.md](UI-UX-IMPLEMENTATION.md).
**Межа першої ітерації:** Sidebar, Header, навігація, Light/Dark/System, reusable UI components і Monitoring V2. Views, форми та JavaScript Sites, FTP, Hosting, Support, Dashboard, Users та інших модулів не переписуються. Нове оформлення контенту ізольоване в `.monitoring-ui`; legacy assets і handlers збережені для інших сторінок. Після Monitoring робота з редизайну зупиняється для оцінки користувачем; production викладка потребує окремого підтвердження.

## Джерела і поточний стан

Прочитано AGENTS.md фактичного проєкту, PROJECT-CONTEXT.md, MODULE-MAP.md, MONITORING-PLAN.md; перевірено актуальні views, assets, маршрути, контролери відповідних модулів і frontend handlers.

**На хостингу вже працює новий Monitoring V2.** Це підтверджено в браузері на [access.smarto.agency](https://access.smarto.agency/portal/monitoring): під час огляду список містив 25 моніторів, були last cron, інциденти, SSL, деталізація та статистика 7/30 днів. Стара примітка документації про невикладений моніторинг не описує побачений стан. Відповідність усіх production backend-файлів локальному checkout не перевірялася.

Локальна сторінка входу працює через http://adm.chk. Обліковий запис із сідера після входу потрапляє на pending approval, тому для захищених сторінок використано наданий користувачем хостинг. Сідери, підтвердження акаунтів і production записи не змінювалися.

TailAdmin використовується як безкоштовний візуальний референс:
[Laravel repository](https://github.com/TailAdmin/tailadmin-laravel),
[MIT license](https://raw.githubusercontent.com/TailAdmin/tailadmin-laravel/main/LICENSE),
[signin demo](https://laravel-demo.tailadmin.com/signin).
Перенесення його Laravel-проєкту або ключових залежностей не потрібне.

## Фактичний стек і охоплення

| Частина | Виявлено |
| --- | --- |
| Backend | Laravel 10.50.2, PHP >=8.2; локальний runtime PHP 8.3.30 |
| Templates | Blade; 51 файл, із них 50 активних |
| UI | Bootstrap 5.3.8 у lock; окремо CDN Bootstrap 5.3.3 |
| Frontend build | Vite 5.4.21, laravel-vite-plugin 1.3.0, Sass 1.99.0 |
| JavaScript | Bootstrap/Popper, Axios, Chart.js 4.5.1; додатковий CDN Chart.js 4.4.3 у Dashboard |
| Icons/fonts | CDN bootstrap-icons 1.11.3, Google Manrope; Sass також містить зовнішній Nunito |
| Routes | 121 загалом; 96 portal routes; 38 portal GET, із яких 36 відображають сторінки |
| Активні views | 36 portal pages + 6 auth + welcome + 5 partials + 2 layouts |

Історичний `resources/views/checks/index.blade.php` не має актуальних route/controller references. Його не використовуємо як основу Monitoring V2 і не видаляємо разом із UI-патчем.

## Карта сторінок і сценаріїв

| Модуль | Сторінки / частини | Поведінка, яку зберігаємо |
| --- | --- | --- |
| Dashboard | 1 | Реальні KPI, всі 5 режимів подання, посилання на списки/сайти |
| Sites / Shared Site | index, add, show; operation-mode, presentation-fields | Пошук, 6 фільтрів, пагінація, inline edit, контроль сайту, причини ввімкнення/вимкнення, перевірка, sync, історія спроб/ревізій, standalone/iframe origins |
| Companies | index, add, edit | Пошук, пагінація, контакти, зв’язки із сайтами й технічними доступами, видалення |
| Statuses | index, add, edit | Пошук, inline forms, колір, порядок, архів/відновлення, sync defaults |
| FTP | index, add, edit | Компанія, site tags, IP-access, masked secret/copy, FileZilla export, видалення |
| Hosting | index, add, edit | Провайдер, panel URL, нотатки, пошук, пагінація |
| Hosting accounts | index, add, edit | Зв’язки, login/password, SSH, site tags, пошук, пагінація |
| Monitoring V2 | index, show, settings; fields, options | HTTP/TCP/Heartbeat, поточний стан, статистика, SSL, інциденти, діагностика, налаштування, recipients, одноразові heartbeat credentials |
| Telegram Support | index, show, analytics, settings | Статуси тікетів, reply/retry, фактичні автори відповідей, доставка, 4 графіки, dynamic topic rows |
| Support clients | index, add, edit; _form | Компанія, контакти, Telegram, пошук і пагінація |
| Users / Telegram Access | index, add, edit | Ролі, активність, approval, email verification, password confirmation, Telegram approve/revoke |
| Profile | edit | Особисті дані, пароль, email verification, Telegram request/one-time link, security dates |
| Activity | index | Пошук, 50 рядків на сторінку, change summary, час за Києвом |
| Trash | index + modal | П’ять груп і перегляд payload; поточний UI не містить Restore/Purge, нові дії не додаємо |
| Pending approval | 1 | Поточний стан доступу, profile/logout |
| Auth / Welcome | 6 auth + welcome | Login, registration, reset email/token, confirm password, verify email, validation/CSRF |

Повний перелік наявних і нових файлів: [UI-UX-FILES.txt](D:/OSPanel6/home/adm.chk/docs/UI-UX-FILES.txt).

## Виявлені проблеми

1. **Темна тема не покриває весь UI.** У production Monitoring картка KPI лишається білою, текст стає світлим; таблиці й поля лишаються світлими. System mode відсутній. Поточна тема застосовується наприкінці сторінки, що створює ризик початкового мерехтіння.
2. **Мобільне подання переважно зводиться до scroll таблиць.** На 320 px таблиця моніторів має ширину близько 777 px при контейнері 284 px; список сайтів — 924 px при контейнері 250 px. Дії й частина статусів потребують прокручування. Загальне переповнення сторінки в цих перевірках не зафіксовано.
3. **Monitoring подано як технічну сторінку.** KPI — вертикальний текстовий список; стан UP без оформлення badge; деталізація змішує конфігурацію, SSL, історію та статистику без чіткої ієрархії. Частина підписів англійською.
4. **Порожні результати не пояснюються.** Пошук Monitoring без збігів і порожні історії інцидентів/діагностики залишають таблицю без рядків.
5. **Стилі й handlers розподілені між кількома джерелами.** Portal layout має близько 1110 рядків, з inline CSS/JS; додаткові public CSS/JS дублюють частину відповідальності. Guest layout має інше оформлення.
6. **Production залежить від CDN.** Layout підключає Vite JS без Sass entry; Bootstrap JS є одночасно в CDN і bundle. Dashboard має окремий CDN Chart.js.
7. **Навігація неповна за UX.** Немає desktop collapse persistence і breadcrumbs; частина сторінок має загальний header замість контексту розділу.
8. **Повідомлення потребують уточнення.** Header показує 6 останніх ActivityLog, не кількість непрочитаних. Validation не має покладатися лише на toast, що зникає.
9. **Неповна локалізація.** У production списку клієнтів показано ключ `PORTAL.CLIENT`; пагінація Sites містить Previous/Next.
10. **Chart.js не реагує на зміну теми.** Support читає кольори під час init; Dashboard має інше джерело бібліотеки. У Welcome є статичні маркетингові числа, які не є метриками системи.

## Запропонована структура UI

**Зберігаємо Bootstrap, Blade і поточний Vite; відтворюємо стиль TailAdmin Free через спільні компоненти й Sass tokens.** Поточний TailAdmin Laravel використовує інший стек (Laravel 12 / Tailwind 4), тому його повне підключення створило б зайву міграцію і конфлікти класів/preflight. Оновлення Laravel, PHP, Vite та Chart.js не планується.

- Tokens: бренд indigo, спокійні сірі поверхні, тонкі borders, однакові відступи/радіуси, читабельні semantic colors. Орієнтири TailAdmin: brand #465fff, light background #f9fafb, dark #101828/#1a2231. Контраст перевіряється під час реалізації.
- Typography: системний шрифт із підтримкою української; без обов’язкового font CDN.
- Layout: sidebar близько 280 px, згорнутий близько 80 px на desktop; off-canvas на ширині до 1023 px. State desktop зберігається окремо від тимчасового mobile menu. Active route і поточні permission checks залишаються.
- Header: контекст сторінки, компактні breadcrumbs, події журналу за наявного доступу, тема, user menu і час за Києвом.
- Sidebar groups: Огляд; Проєкти; Технічні доступи; Підтримка; Адміністрування; Особисте.
- Theme: Light / Dark / System, head bootstrap до CSS, localStorage з обробкою недоступного storage, підтримка зміни system preference. Використати наявний ключ `portal-theme`, підтримати попередні значення. CSS variables і `data-bs-theme` покривають Bootstrap components; charts оновлюють кольори.
- Shared UI: button, badge, KPI, input/select/textarea/checkbox, filter toolbar, table/actions, dropdown, confirmation, modal, toast, empty/loading, pagination, tooltip, tabs, alert, breadcrumbs, page header; info-help/info-tooltip, field-error і validation-summary для локалізованої доступної допомоги.
- Responsive: 320–767 mobile, 768–1023 tablet, 1024+ desktop. KPI grid, одно-/двоколонкові форми, доступні touch actions, видимий keyboard focus.
- Lists: desktop table; mobile картки/адаптивні рядки з disclosure деталей. Зберегти всі дії та один DOM-набір форм/IDs. Для складних аналітичних таблиць прокручування може бути додатковим способом огляду, але не єдиним поданням основних списків.
- UX: explicit labels, field errors, зрозумілі empty states, loading без втрати submitter parameters, доступні confirmation/menus, persistent validation summaries.

## Monitoring V2 — перший повний модуль

Overview: 8 окремих KPI з існуючих totals, incidents count і SSL warnings; пояснення, що це загальні метрики всіх моніторів, а не результат фільтра. Last cron — компактний блок із наявними status/kind/started_at/finished_at/checked/error; не вигадувати стан черги або нові health signals.

Toolbar: лише `search` (назва монітора) та `type` (HTTP/TCP/Heartbeat), поточна пагінація 30 і query string. Нових непідтриманих фільтрів/сортування не додаємо.

List: сайт/монітор, type badge, state + phase, last observation, next due / фактичний heartbeat deadline, latency, active incident. PAUSED у рядку і UNKNOWN у наявному totals не перераховуємо за новими UI-правилами.

Mobile card: назва, status, latency, last observation; disclosure з типом, next due/deadline та incident; посилання на деталізацію доступне без горизонтального скролу.

Details: шість блоків — «Поточний стан», «Що контролюємо», «Статистика», «Інциденти та діагностика», «SSL», «Налаштування». Українські пояснення статусів/метрик і mobile-friendly help є обов’язковими; вкладки групують лише вже наявні дані й не потребують нових routes.

Графік можна будувати з наявних daily rollups. Відсутні дні — прогалини; NULL — «—». Uptime лишається UP/(UP+DOWN), coverage показується окремо. p95 позначається як верхня межа histogram bucket, не точне вимірювання. Зберігається пояснення detail watermark.

Config: показувати відповідні поля HTTP/TCP/Heartbeat, зберігаючи їх names і server validation. Recipient mode inherit/explicit/mute, recipient_ids[], readonly permissions лишаються. Heartbeat secret показується одноразово, без постійного client storage.

## Доповнення Monitoring V2: українська мова та пояснення для менеджерів

Це обов’язкова частина погодженої першої UI-ітерації, без нового функціонального етапу Monitoring або змін backend. Початкове обмеження «лише документація» завершилося після прямого погодження реалізації користувачем.

### Повна українська локалізація

Охоплення першої ітерації: `index`, `show`, `settings`, `fields` та їхні допоміжні компоненти, scoped flash/errors, pagination, tooltips, chart labels і тексти presentation JavaScript. `options` використовується формами Sites і збережений без змін відповідно до останнього обмеження scope. Заголовки, KPI, статуси/фази, таблиці, кнопки, пошук, форми Monitoring, конфігурація, SSL, інциденти, діагностика, статистика, повідомлення та empty/loading states локалізуються.

Використати наявні `lang/uk/portal.php` і `lang/en/portal.php` з узгодженими ключами `portal.monitoring.*`: labels, states, phases, types, causes, close reasons, run statuses, settings, help, messages, validation і units. Shared portal keys використовувати повторно. Locale уже `uk`, fallback — `en`; зміни config/app.php не потрібні.

- У Blade/JS не залишати захардкоджених англійських **UI-рядків**. JavaScript одержує перекладені тексти з Blade/data attributes/JSON, а не дублює словник.
- Перекладаються видимі labels; enum/status значення, API payload, field names, error-bag keys, chart/data keys і дані БД залишаються початковими.
- **Критичний form contract:** поточні type/recipient options не всюди мають `value`. До перекладу підписів явно задати незмінні `value="http|tcp|heartbeat"` і `value="inherit|explicit|mute"`, кожен option зі своїм значенням. Український label не може стати submitted value.
- Назви моніторів/сайтів/користувачів, URL, hostname, інтеграційні приклади та технічні identifiers є даними. Зокрема, запис `Primary HTTP` не перейменовувати; перекласти окремий підпис ролі основного монітора.
- Для незнайомого code показувати нейтральне українське пояснення й оригінал у доступних «Технічних деталях». Наявний escaped JSON зберігається поряд із поясненнями вже відомих полів; не вигадувати причину помилки.

**Безпечна локалізація backend-повідомлень:** використати scoped presentation adapter у Monitoring partial і shared field-error/validation-summary components. Інвентаризовано flash/custom validation у MonitoringController, MonitorManager, MonitoringSettings та manual-monitoring integration SiteController. Adapter відображає точні відомі повідомлення/контрольовані шаблони українськими translation keys, зберігаючи тип success/warning/error, параметри, факт квоти й зміст validation. Стандартні повідомлення поточних правил зіставляються з перевіреними шаблонами Laravel; це лише відображення отриманих помилок, не повторна клієнтська валідація.

Не застосовувати довільний переклад, substring-заміни чи автоматичну зміну невідомих помилок. Для нерозпізнаного повідомлення залишити український контекст та доступний оригінал; не підміняти його успіхом або вигаданою причиною. Зберігати original session/error bag, escape значень і прив’язку до поля. Config validation має як bare keys `url/hostname/port`, так і `config.port`; UI повинен прив’язати обидві форми до видимого поля без зміни backend keys.

**Не додавати глобальний lang/uk/validation.php у цьому scope:** він змінить тексти validation також у Heartbeat API. Українські повідомлення portal UI тримати в scoped `portal.monitoring.validation`; API responses залишаються без змін. Pagination перекладається запланованим `ui/pagination` component через portal keys. Якщо конкретне backend-повідомлення неможливо коректно відобразити в цих межах, зафіксувати його як окреме питання до погодження; не редагувати app/** автоматично.

Тексти винятків у HttpProbe/TcpProbe не перекладати: наявна класифікація використовує англійські підрядки. Не змінювати catches, error_kind, signature/evidence, алгоритми або правила валідації заради мови.

### Єдина термінологія

| Внутрішнє значення / метрика | Видимий український термін | Контекстне пояснення |
| --- | --- | --- |
| `up` | Доступний | Умови перевірки цього типу виконано; це не гарантія роботи всіх функцій сайту |
| `down` | Недоступний | Збій підтверджено за правилами цього типу моніторингу |
| `unknown` | Стан не підтверджено | Немає свіжого підтвердженого результату: початок спостереження, підтвердження переходу або застарілі дані |
| PAUSED presentation | Моніторинг призупинено | Автоматичні спостереження цього монітора вимкнено; це окремо від стану сайту |
| `planned` | Планово вимкнено | Підтверджене вимкнення Site за конкретною HTTP-політикою; не календар планових робіт |
| `confirming_failure` | Підтвердження збою | Ще не досягнуто налаштованого порога невдалих перевірок |
| `confirming_recovery` | Підтвердження відновлення | Ще не досягнуто налаштованого порога успішних перевірок |
| HTTP | Перевірка HTTP-відповіді | URL, допустимий код відповіді й налаштований фрагмент тексту |
| TCP | Перевірка TCP-з’єднання | З’єднання з хостом і портом; не перевірка вмісту застосунку |
| Heartbeat | Сигнал завершення завдання | Портал очікує повідомлення зовнішнього завдання, а не запускає його |
| latency / response_ms | Час перевірки | Тривалість HTTP/TCP-перевірки, включно з підготовкою/DNS; не час завантаження сторінки браузером |
| uptime | Доступність за спостереженнями | Частка UP серед часу UP+DOWN |
| downtime | Час підтвердженої недоступності | Сумарний DOWN у статистиці, не обов’язково вся тривалість інциденту |
| coverage | Покриття спостереженнями | Частка активного непланового часу з відомим результатом UP або DOWN |
| Heartbeat misses | Монітори Heartbeat без сигналу | Наявний KPI рахує Heartbeat-монітори зі свіжим DOWN; це не кількість пропущених запусків |
| p95 | 95% успішних перевірок, оцінка | Верхня межа histogram bucket, не точний percentile |
| `inherit / explicit / mute` | Загальні одержувачі / Вибрані одержувачі / Без сповіщень | Переклад лише підписів існуючих режимів |

Перекласти також відомі `cause/error_kind`, `close_reason`, diagnostic kind `manual/failed`, run status `running/completed/failed/interrupted`, `checks`, SSL errors, одиниці часу та `overflow`. Для кодів HTTP/TCP/SSL лишаються звичні технічні скорочення з українськими поясненнями.

### Інформаційна структура деталізації монітора

| Блок | Інформація та пояснення |
| --- | --- |
| **Поточний стан** | Status badge + видиме коротке пояснення, фаза, тип, фактичний інтервал і його джерело, останнє автоматичне спостереження/прийнятий Heartbeat, наступний scheduled due або deadline, час перевірки де застосовний |
| **Що контролюємо** | Опис HTTP/TCP/Heartbeat, фактична ціль і перевірювані параметри, умови успіху/невдачі, підтвердження переходів і налаштовані пороги; Site control описано окремо |
| **Статистика** | Uptime, downtime, coverage; 7/30 календарних днів за Києвом; daily rollups; короткі видимі пояснення формул, неповного поточного дня, прогалин і меж деталізації |
| **Інциденти та діагностика** | Перша зафіксована невдача, час підтвердження, закриття та відновлення якщо воно є, причина закриття; останні доступні записи з чесними empty states; окреме пояснення ручної діагностики |
| **SSL** | Останні збережені підтверджені дані, термін дії, дата підтвердження, поточна відома помилка й рівні попереджень за збереженими порогами; дата перевірки лишається видимою |
| **Налаштування** | Поточні поля, одиниці та індивідуальні/успадковані значення, допомога щодо timeout/порогів/одержувачів/Heartbeat, наслідки збереження конфігурації й зміни глобальних параметрів |

Cards/tabs/info sections групують уже наявні дані, без нових routes. Пріоритетні пояснення видимі відразу; довші технічні дані можна розкрити. На mobile всі блоки, налаштування й пояснення доступні без hover.

Поля detail не містять окремого timestamp останньої успішної HTTP/TCP-перевірки. `last_observed_at` включає успішні та невдалі автоматичні результати. Не називати його «Остання успішна перевірка» і не відновлювати цей показник із вибіркової діагностики. Для Heartbeat використовувати наявні `last_ping_at/last_observed_at`, `next_expected_at`, `deadline_at` і окремий `last_evaluated_at` із точними підписами.

Global/effective values безпосередньо не передані в detail, але наявні `MonitoringSettings::get()/effective($monitor)` **лише читають** збережені дані. Запланувати один read-only виклик через Blade injection на сторінку, без зміни controller і без копії алгоритму успадкування. HTTP/TCP показують ці effective values; Heartbeat — власні interval/grace з config. За відсутності settings не підставляти DEFAULTS як нібито поточні значення та не приховувати інші runtime помилки.

### Факти, з якими потрібно звіряти тексти

- HTTP: за відсутності custom status codes приймає 2xx; за потреби перевіряє обов’язковий фрагмент тексту. Порожній власний URL використовує Site URL. TCP перевіряє дозволене публічне з’єднання; Heartbeat очікує повідомлення про завершення.
- HTTP/TCP успадковують поточні global interval/timeout/failure/recovery settings, коли overrides порожні. DEFAULTS — лише стандарт коду; UI не вважає їх поточними значеннями БД. Retry застосовується під час підтвердження збою/відновлення, після підтвердженого DOWN діє звичайний інтервал.
- `next_due_at` — момент готовності до автоматичної перевірки через cron, не гарантія виконання рівно в цю секунду. Стартові слоти рознесені, пропущені слоти не програються по черзі. Новий cron або scheduler у UI-етапі не додається.
- HTTP/TCP freshness — 2 × фактичний інтервал; застаріле спостереження дає UNKNOWN, не вигадану поточну доступність. Причину UNKNOWN пояснювати за наявними phase/timestamps, а за браком доказу — нейтрально.
- DOWN підтверджується налаштованими порогами. Інцидент починається першою зафіксованою невдачею, а виявляється при підтвердженні; це не доказ точного фізичного початку збою. Час між ними може обліковуватися UNKNOWN, тому incident duration і DOWN duration не зобов’язані збігатися.
- Закриття інциденту через паузу, зміну налаштувань/цілі або PLANNED не означає відновлення доступності. «Відновлено» показувати лише за фактичним `recovered_at/recovered`; інші причини перекласти окремо.
- PLANNED стосується лише HTTP із порожнім власним URL, увімкненим `respect_site_control` і підтвердженим дочірнім сайтом поточним вимкненням. Monitoring не надсилає команд керування. PAUSED означає disabled Monitor. Бізнес-статус/бажаний стан Site не видавати за результат Monitoring; UNKNOWN у totals для disabled лишається чинним контрактом.
- Heartbeat interval + grace незалежні від pull-порогів; початково UNKNOWN, прийнятий distinct completion робить UP до deadline. Прострочення підтверджує evaluator; час виявлення може бути пізнішим за deadline. Duplicate останнього job_run_id не подовжує строк. За відсутності свіжої оцінки стан також може бути UNKNOWN.
- Uptime = `UP / (UP + DOWN)`; coverage = `(UP + DOWN) / (expected - PLANNED)`. Expected — активний час спостереження; паузи не додають expected. UNKNOWN зменшує coverage; високий uptime за низького coverage не доводить повну історію. Нульовий знаменник → «Недостатньо даних», не 0%/100%.
- 7/30 — календарні дати Europe/Kyiv, включно з неповним поточним днем. Тривалість київської доби через DST не завжди 86400 секунд. Відсутні daily rows — прогалини, не UP і не нульові значення.
- Average/p95 включають лише успішні автоматичні HTTP/TCP samples поза PLANNED. Ручні/невдалі результати не входять, Heartbeat не має latency samples. `overflow` показувати як «Понад 120 000 мс» відповідно до наявних buckets, не як `overflow ms`. Не створювати TTFB/DNS/connect metrics, яких view inputs не містять.
- Detail має останні 10 інцидентів і 20 збережених вибіркових діагностик; ці списки не прив’язані до 7/30 summary. Empty state не стверджує «за 30 днів проблем не було»: коректно «У доступному списку інцидентів немає записів», «Збережених діагностичних записів немає; зберігаються лише вибрані перевірки».
- Watermark `detail_available_from` пояснює межу доступних деталей; давні агрегати можуть лишатися. `diagnostics_suppressed` — накопичений лічильник незбережених деталей, не downtime і не кількість пропусків у показаній двадцятці.
- Ручна діагностика не змінює automatic state, schedule, uptime/rollups, incidents/events або certificate projection. Для Heartbeat її немає. Деталі можуть не зберегтися через квоту без втрати обліку інцидентів/часу.
- SSL збирається з перевіреного configured HTTPS origin host:port, з TLS verification. Не є незалежною перевіркою SSL для TCP/Heartbeat/HTTP URL; сертифікат іншого origin після redirect не приписується вихідному.
- SSL warning/critical thresholds отримувати з поточних settings; DEFAULTS 14/3 дні не зашивати як чинні значення. Renewal — виявлення іншого fingerprint з пізнішим not_after для тієї самої цілі, а не автоматичне продовження сертифіката.
- Missing certinfo не стирає останній reliable certificate. Немає запису → «Немає підтверджених даних про сертифікат»; давній запис показувати з verified_at/last_error. Current detail query не гарантує збіг certificate зі зміненою ціллю, тому назва блоку — «Останні збережені дані SSL». Issuer/SAN/renewal history не імітуються.
- SSL KPI рахує збережені certificate rows у межах warning threshold, включно з простроченими; не обіцяти кількість активних проблемних сайтів чи поточних targets.

### Контекстна допомога та mobile доступ

Спільні `ui/info-help` (видима коротка довідка) і `ui/info-tooltip` (інформаційна кнопка) використовують translations, наявні tokens і Bootstrap. `portal/help.js` забезпечує hover, keyboard focus, click/tap, Escape і коректне закриття/фокус без нової важкої бібліотеки. Help-кнопка має зрозумілу aria-label, зв’язок із текстом, доступний focus і touch area. Допомогу можна прочитати без миші й без переходу на нову сторінку.

Видимими лишаються: пояснення поточного стану, відмінність uptime/coverage, призначення ручної діагностики, наслідки збереження config, джерело інтервалу й межі доступної історії. Tooltip містить коротку довідку про конкретне поле, не великий посібник. Підказки налаштувань охоплюють одиниці, timeout, failure/recovery, retry, Site-follow policy, Heartbeat interval/grace, recipients, SSL levels і retention/quotas за фактичними правилами.

### Джерела перевірки пояснень і критерії приймання

Тексти звірено з поточними моделлю, controllers і сервісами, лише читанням коду:

| Область | Основне джерело |
| --- | --- |
| Monitor config і дані detail | [Monitor.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Models/Monitor.php), [MonitoringController.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Http/Controllers/MonitoringController.php:52) |
| Глобальні/індивідуальні параметри | [MonitoringSettings.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitoringSettings.php:16) |
| HTTP / TCP | [HttpProbe.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/HttpProbe.php:12), [TcpProbe.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/TcpProbe.php:7) |
| Scheduler, transitions, incidents, manual | [MonitorRunner.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitorRunner.php:86), [MonitorManager.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitorManager.php:92) |
| Heartbeat | [MonitorHeartbeat.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitorHeartbeat.php:36) |
| Freshness, rollups, формули | [MonitorHistory.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitorHistory.php:12) |
| SSL | [MonitorCertificates.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitorCertificates.php:13) |
| Retention / watermark | [MonitorRetention.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Services/MonitorRetention.php:21) |
| Portal/API validation boundary | [HeartbeatController.php](D:/OSPanel6/home/adm.chk/app/Modules/Monitoring/Http/Controllers/HeartbeatController.php:23) |

Regression checklist першої ітерації:

1. Чотири Monitoring views та нові допоміжні components, повідомлення і поля мають українські labels/help/errors; немає unresolved translation keys або відомих англійських UI-шаблонів. Технічні/user data не перекладаються. Site integration `options` залишається поза цією ітерацією.
2. Перекладені select labels передають початкові enum values; unchanged field names/CSRF/permissions, `config.port`/bare field-error mapping і API validation responses перевірені.
3. Known flash/custom/standard-validation adapter перевірено на справжніх fixtures; невідомі помилки не приховуються, raw evidence доступне й escaped.
4. Стан/пороги/інтервали/Heartbeat/PLANNED/PAUSED, нульові знаменники, низьке coverage, p95 overflow, partial day/DST, limited histories і SSL відсутність/давність пояснені за реальною реалізацією.
5. Help працює hover/focus/click/tap/Escape; видимі пояснення доступні на 320/768/1024+ px, у світлій/темній темах і з клавіатури.
6. Усі шість блоків деталізації використовують тільки існуючі дані. Жодних нових checks, cron, DB tables, APIs, Monitoring algorithms або backend behavior.
7. Цільові перевірки в запланованому `MonitoringUiPresentationTest.php` і browser regression доповнюють наявні tests; самі production CRUD/manual probes для перевірки текстів не запускаються.

Результати розділу «Фактична перевірка до реалізації» нижче є історичним baseline. Нові перевірки та їхні межі наведено в UI-UX-IMPLEMENTATION.md; повторний повний backend-аудит не потрібний.

## Контракти, критичні для сумісності

- Кожна форма зберігає route, HTTP method, CSRF, method spoofing, field names, old(), validation і flash.
- Site registry/control та measured availability показуються окремо. PM має monitoring.write і sites.control, але не sites.write; Developer має sites.write без monitoring.read/sites.control; Manager — наявні support.read/reply.
- Усі permission checks і дозволені server actions залишаються; UI не розширює доступ через приховані елементи.
- Час display — Europe/Kyiv через PortalTime/MonitoringTime; UTC storage не змінюється.
- Delete confirmation підтримує поточні data attributes, title/subject/message/action і повторний submit без циклу.
- Loading/confirmation зберігають submitter name/value, зокрема heartbeat revoke=1; не відключають важливі successful form controls перед submit.
- Маскування/показ/копіювання секретів, password show/generator і password confirmation зберігаються без логування значень.
- Site tags підтримують site_ids[], keyboard navigation, suggestions і chips.
- Status inline controls із form="status-edit-ID" лишаються прив’язаними до відповідної форми.
- Support dynamic rows зберігають __INDEX__, topics[index][...], old('topics') і responsible_user_ids[].
- Site edit panel, Trash JSON modal, Dashboard 5 modes, Support 4 charts, pagination attempts_page і наявні notifications/toasts лишаються працездатними.
- У хостингу під час аудиту не запускалися manual diagnostics/check, save/delete, sync, remote control, Telegram reply/retry або credential issue/rotation.

## Погоджений порядок першої ітерації

На початку реалізації зафіксувати словник Monitoring, inventory повідомлень/validation і відповідність пояснень поточним алгоритмам. Нові вимоги деталізовано вище; всі пояснення реалізуються через дозволений presentation scope.

1. Tokens, локальні assets, portal layout і shared components. Зберегти legacy контент і assets інших модулів; guest/auth layout не змінювати.
2. Sidebar/Header, breadcrumbs, themes, menus, notification labels, confirmations і handlers.
3. Monitoring V2: overview, шість блоків detail, settings/fields, forms, mobile cards, статистика, українська локалізація й доступні пояснення; звірка текстів із реальними алгоритмами.
4. Перевірка зворотної сумісності спільного layout з legacy сторінками без їхнього редизайну.
5. Mobile/tablet/desktop polishing, regression tests, production build і локальна браузерна перевірка.
6. Фінальний список змін/перевірок/обмежень у UI-UX-IMPLEMENTATION.md. Зупинка після Monitoring для оцінки результату користувачем.

Масовий редизайн решти модулів, Auth і Welcome відкладено. Повний початковий inventory 50 активних templates є картою проєкту, а не дозволом змінювати їх у першій ітерації.

## Фактична перевірка до реалізації

| Перевірка | Результат / межі |
| --- | --- |
| Локальний login | Відкривається; 320/768 перевірені; seeded account має pending approval |
| Production навігація | Відкрито Dashboard, Monitoring, Sites, Companies, Statuses, FTP, Hosting, Hosting accounts, Support, Analytics, Clients, Support settings, Users, Activity, Trash, Profile |
| Monitoring details | Відкрито HTTP monitor; видно SSL, 7/30, daily rollups, порожні incidents/diagnostics |
| Responsive Monitoring | Перевірено 1440, 768, 320 px; mobile list лишається scroll table |
| Responsive Sites | Перевірено 320 px; дії за межами видимих колонок |
| Theme | Light і Dark переключаються; дефект контрасту KPI підтверджено. Повернуто Light |
| Mobile menu | Відкриття і закриття Escape перевірено; повний focus-trap audit ще потрібен |
| Search Monitoring | GET-пошук без збігів працює; загальні KPI лишаються загальними; empty message відсутній |
| Support charts | Чотири графіки фактично відрендерені |
| JS console | У перевірених сторінках warn/error не зафіксовано |
| Existing PHPUnit suite | **67 tests, 2769 assertions — успішно**, PHP 8.3.30 / PHPUnit 10.5.63 |
| CRUD / role browser matrix | На production не виконувалася; рольові сценарії покриті наявними tests, browser regression після реалізації ще потрібна |
| New production assets | Ще не зібрані: редизайн не розпочато |

Наявні Laravel tests використовують withoutVite(), SQLite in-memory і fake networking: їх успіх не доводить працездатність JS, responsive UI чи production assets.

Для першої ітерації: повний PHPUnit suite; цільові form/permission UI contracts у PortalUiContractsTest.php; Vite production build; локальні browser checks Monitoring, themes, filters/pagination, modals/dropdowns і keyboard navigation, плюс smoke перевірка спільної оболонки на legacy сторінках. CRUD із зовнішніми ефектами перевіряти через fixtures/fakes, не на робочих production даних. Повна браузерна матриця інших модулів належить їхнім наступним ітераціям.

## Браузерні матеріали

Знімки відображають поточний UI до редизайну, не макет майбутнього результату:

- [Monitoring, світла тема, desktop](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-audit/monitoring-light-desktop.jpg)
- [Monitoring, темна тема, desktop](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-audit/monitoring-dark-desktop.jpg)
- [Monitoring, mobile 320 px](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-audit/monitoring-mobile.jpg)
- [Структурний огляд розділів](C:/Users/Mate/Documents/ChatGPT/adm.ck/ui-audit/module-inventory.json)

Credentials і значення секретних полів у звіт/матеріали не записувалися. Тимчасовий viewport override скинуто; Monitoring лишено відкритим.

## Погодження

Користувач прямо погодив початок реалізації за цими документами й обмежив першу ітерацію спільною оболонкою та Monitoring V2. Наявні незакомічені зміни збережені; бізнес-логіка, база даних, API, маршрути, cron, Monitoring algorithms і permissions не змінюються. Після завершення Monitoring потрібна оцінка цього проміжного результату перед наступною ітерацією; на production нічого не викладається.


# ADM Portal — Stage 2: Neutral Shared UI Components

16.10.2026. Реалізація завершена локально; production не змінювався.
Stage 1 уже викладений за підтвердженням користувача. Stage 3–16 не розпочиналися.
Відновлення після закриття Codex: вихідні зміни збережені, повторна реалізація
не виконувалася. Завершено перевірку наявних результатів, build, документацію
та підготовку окремого FTP-пакета.

## Нейтральний UI та межі

Opt-in `.adm-ui` містить типографіку, кнопки, поля, help, badges, alerts і modal.
`_ui.scss` виділяє лише спільні primitives; `.monitoring-ui` залишається
сумісним selector alias. Domain layouts/cards/metrics лишилися в `_components`
і `_responsive`. Нові стилі не застосовані до всіх legacy views.

`_tokens.scss` додає спільні font/line-height, spacing, focus width і touch target
44 px; чинні кольори Light/Dark збережено. `app.scss` підключає новий шар.
Pilot — `/portal/statuses/add`: один h1, явний page title, ті самі POST/action,
CSRF і name/color/color_value/sort_order; generic fields, errors, help і button.
Інші модулі масово не переводилися на нову систему.

U07: generic `field-error` і `validation-summary` більше не включають Monitoring
partial або доменні translations. За замовчуванням показують екранований текст.
`x-ui.scope` передає лише `messageView` як presentation context без DOM-wrapper.
Monitoring сам обирає formatter `portal.monitoring.ui-message`, який викликає
наявний formatter із явним Monitoring context. Scope заданий і в content sections,
і в layout: Blade sections обчислюються до layout. Немає імпорту моделей або
сервісів Monitoring до generic UI. Збережені field error IDs/config/array aliases.

U11: нейтральні modal/confirm мають accessible name, Bootstrap focus trap/Escape
і явне повернення фокуса на видиму доступну початкову кнопку після hidden event.
Доданий boundary Tab/Shift+Tab trap, щоб остання кнопка не переводила фокус
у browser chrome. Legacy delete modal отримав назву й той самий focus-return
handler, але зберіг окремого власника submit. Форми `data-delete-confirm`
виключені зі shared submit handler.

Forms opt-in — `data-ui-form`; modal — `data-ui-modal`; help — `data-info-trigger`;
validation summary — `data-ui-validation-summary`; toasts — `data-ui-toast`.
`initForms` має одноразовий guard; help має global/per-trigger guards.
Monitoring-specific type/recipients/statistics/charts JS залишився окремим.
Shared forms/help працюють поза Monitoring. Original submitter передається через
requestSubmit; duplicate submit блокується; при відсутньому confirm dialog
непідтверджена форма не надсилається. Invalidated/disabled submitter не обходить
перевірку; повернення з BFCache очищує loading state. CSRF/методи/параметри не змінені.

U05: `x-ui.business-status` валідовує шестизначний HEX, обчислює relative luminance
і вибирає чорний або білий foreground з вищим контрастом. Background залишається
збереженим кольором. Невалідний CSS має безпечний presentation fallback #64748b.
Замінені badge call sites Sites index/show і default previews Statuses index/add.
Це лише бізнес-статус, без зміни Monitoring state/desired control semantics або БД.

U12 у межах shared foundation: skip-to-main з focusable main, правильний Support
Companies breadcrumb/context і active navigation; pilot отримав явний title/h1.
Повна міграція metadata/h1 усіх legacy форм не входила у Stage 2.

## Як повторно використовувати

```blade
<div class="adm-ui">
    <x-ui.validation-summary />
    <form method="POST" action="{{ route('existing.route') }}" data-ui-form>
        @csrf
        <x-ui.input name="name" label="Назва" required />
        <x-ui.info-tooltip text="Коротке пояснення" />
        <x-ui.button type="submit">Зберегти</x-ui.button>
    </form>
</div>
<x-ui.modal id="uniqueModal" title="Назва">Вміст</x-ui.modal>
<x-ui.business-status :color="$background">Назва бізнес-статусу</x-ui.business-status>
```

Приклад є документаційним: route/name замінити на чинний контракт модуля;
нові маршрути для UI kit не додавалися. Button/input/select/checkbox/textarea
зберігають наявний API. `button` не потребував зміни Blade — потрібні стилі
стали доступні в neutral scope. Disabled links не отримують href/keyboard tab.

Для власної presentation локалізації обгорніть компонентний вміст у
`<x-ui.scope message-view="module.ui-message">…</x-ui.scope>`; formatter view
отримує `$message` і відповідає за безпечне екранування. Без scope текст generic.
Validation summary підтримує bag/id/title; задавайте унікальний id, якщо їх кілька.
Для confirm додайте `data-ui-confirm` до `data-ui-form`, локалізовані
`data-confirm-title/message/action` і один `x-ui.confirm-dialog` з default
id admConfirmModal на сторінку. Не поєднуйте з legacy data-delete-confirm.
Звичайний modal відкривається чинними Bootstrap data-bs-toggle/target attributes.

## Браузерні результати

Ізольовані SQLite preview: чинні views/assets і збережений до Stage 2 snapshot.
Кожен bootstrap перевіряє власний SQLite path. Робоча БД/.env/production не
змінені. Зовнішня мережа заблокована. Тестові POST перехоплювалися router до
контролера як synthetic receipts; реальні credentials/control actions не виконані.

- **256 responsive замірів**, page overflow **0 px**: 8 сторінок × дві теми ×
  (8 ширин expanded/mobile-closed + 5 desktop collapsed + 3 mobile drawer-open).
  Ширини: 2560, 1920, 1440, 1366, 1024, 768, 390, 320.
  Сторінки: Monitoring overview, HTTP/Heartbeat detail, settings, Status Add,
  Site Detail, Statuses index і окрема synthetic neutral fixture.
- **32 open-modal/confirm заміри**, усі 0 px overflow, кожне вікно дійсно відкрите:
  два типи modal × дві теми × вісім ширин.
- **Monitoring before/after: 16 станів, 852 controls, 0 відмінностей**.
  Чотири Monitoring екрани × Light/Dark × 1920/320. Порівняні computed font family,
  size, weight, line-height, foreground/background, padding, radius, min-height
  кнопок, inputs/selects, badges і help triggers. Це підтвердження обраних
  primitives, а не твердження про pixel equality кожного елемента всього порталу.
- Keyboard Tab/Shift+Tab утримується в modal; Cancel через Enter і Escape
  закривають вікно; focus повертається на Archive/Save/Open modal/Monitoring issue
  trigger. Підтверджений original submitter: neutral intent=archive; Monitoring
  revoke=1 лише для revoke; issue без revoke. Після double-click на issue отримано
  один новий receipt. Відсутній confirm dialog блокує submit.
- Generic/pilot validation summary отримує focus, поле aria-invalid=true,
  generic повідомлення екрановані. Monitoring field error зберіг власну локалізацію.
  Readonly залишається focusable/submitted; disabled пропускається Tab і не
  надсилається. Help відкривається з keyboard focus, Escape закриває.
- Monitoring recipient explicit/mute і tabs 7/30 із keyboard ArrowLeft працюють.
  Skip link через Enter фокусує main; Support Companies title/active navigation правильні.
- **34 контрастні зразки** Light/Dark (default, custom та extreme colors):
  мінімум **4.6894998900:1**, усі ≥4.5:1. Колір #d7dde5 більше не має білого тексту.

Докази: [responsive](ui-ux-stage2-evidence/responsive.json),
[open modals](ui-ux-stage2-evidence/modal-responsive.json),
[interactions](ui-ux-stage2-evidence/interactions.json),
[submit receipts](ui-ux-stage2-evidence/submit-receipts.json),
[contrast](ui-ux-stage2-evidence/contrast.json),
[Monitoring before](ui-ux-stage2-evidence/monitoring-style-before.json),
[after](ui-ux-stage2-evidence/monitoring-style-after.json),
[diff — порожній](ui-ux-stage2-evidence/monitoring-style-diff.json).

## Автоматизовані тести

Останні збережені результати: **28 tests / 598 assertions PASS** для
NeutralUiTest, MonitoringUiPresentationTest, PortalUiContractsTest,
PortalPermissionsTest. Додано сім meaningful NeutralUiTest сценаріїв: escaping,
explicit formatter isolation, modal naming/disabled controls, contrast/CSS safety,
Monitoring field formatter у content section, pilot POST/CSRF/old input.
MonitoringUiPresentationTest адаптований до явного formatter scope;
перевірки raw/API semantics збережено.

Повний suite: **125 tests / 3985 assertions, 1 failure** (124 PASS).
Єдина невдача — відомий до Stage 2 PortalDetailsTest:36, Monitoring site route
повертає 200 замість redirect. У Stage 1 вона відтворювалася на початковому
шаблоні. Monitoring controller/route/test expectation не виправлялися.
Під час відновлення повний suite безпідставно не повторювався.
[Повний лог](ui-ux-stage2-evidence/phpunit-full.txt),
[релевантний лог](ui-ux-stage2-evidence/phpunit-relevant.txt).

Команда повного suite (SQLite :memory:, fake HTTP; з кореня проєкту):

```powershell
& 'D:/OSPanel6/modules/PHP-8.3/php.exe' -d 'sys_temp_dir=C:/Users/Mate/Documents/ChatGPT/adm.ck' vendor/bin/phpunit
```

## Build і FTP inventory

Production build Vite успішний. При відновленні виконана лише контрольна збірка
в новий task-каталог verified-build: усі п'ять файлів байт-ідентичні public/build
за SHA-256. Поточний build не перезаписаний. Manifest entries/CSS font URLs
перевірені: усі referenced файли існують. Source/build hashes:
[build-provenance](ui-ux-stage2-evidence/build-provenance.json).
Наявні Sass deprecation warnings Bootstrap/@import не блокують build;
залежності й lock-файли не оновлювалися.

Пакет: **36 файлів застосунку + DEPLOY.txt = 37 файлів**. 31 source-файл і
5 build-файлів. Копії перевірені за SHA-256; точний перелік:

```text
lang/en/ui.php
lang/uk/ui.php
public/build/assets/app-Co_I-p1V.css
public/build/assets/app-CVZ3GNGz.js
public/build/assets/bootstrap-icons-BOrJxbIo.woff
public/build/assets/bootstrap-icons-BtvjY1KL.woff2
public/build/manifest.json
resources/js/app.js
resources/js/portal/forms.js
resources/js/portal/help.js
resources/sass/app.scss
resources/sass/portal/_components.scss
resources/sass/portal/_responsive.scss
resources/sass/portal/_shell.scss
resources/sass/portal/_tokens.scss
resources/sass/portal/_ui.scss
resources/views/components/ui/business-status.blade.php
resources/views/components/ui/confirm-dialog.blade.php
resources/views/components/ui/field-error.blade.php
resources/views/components/ui/modal.blade.php
resources/views/components/ui/scope.blade.php
resources/views/components/ui/validation-summary.blade.php
resources/views/layouts/partials/flash.blade.php
resources/views/layouts/partials/sidebar.blade.php
resources/views/layouts/portal.blade.php
resources/views/portal/monitoring/create.blade.php
resources/views/portal/monitoring/detail.blade.php
resources/views/portal/monitoring/index.blade.php
resources/views/portal/monitoring/settings.blade.php
resources/views/portal/monitoring/show.blade.php
resources/views/portal/monitoring/site.blade.php
resources/views/portal/monitoring/ui-message.blade.php
resources/views/portal/sites/index.blade.php
resources/views/portal/sites/show.blade.php
resources/views/portal/statuses/add.blade.php
resources/views/portal/statuses/index.blade.php
```

Пакет не містить vendor/node_modules/.env, тестів, документації, SQLite/preview,
логів або незмінених файлів Stage 1. Стара public/.htaccess від 2024 року
не змінювалась і не включена. Sites index/show повторно включені через U05.
Fonts включені як referenced assets. Попередній Stage 1 FTP-пакет збережено
поза застосунком у папці задачі stage2/stage1-deploy-update.zip.

Незмінність бізнесових файлів перевірена щодо baseline 357 файлів:
app/routes/config/database/.env не змінені; також не змінені permissions,
залежності, public CSS/JS Stage 1 та його assets partial.

## Production та rollback

Детальна українська інструкція: [deploy-update/DEPLOY.txt](../deploy-update/DEPLOY.txt).
Спочатку backup і всі чотири hashed assets (без видалення старих), коротке
maintenance-вікно для shared views, нові translations/components/formatter,
решта source/views, manifest останнім. Із фактичного кореня Laravel:

```sh
php artisan down --retry=60
# FTP: lang / components / formatter / решта views і source, manifest останнім
php artisan view:clear
php artisan up
```

Build/npm/composer/migrations/seed на production не потрібні. Для rollback
відновити попередні source/views/manifest і очистити views; старі assets
залишаються на сервері. Production не змінювався.

## Відомі обмеження

У перевіреній локальній матриці нових UI-регресій не виявлено. CSS viewport
simulation не є фізичним iOS/Android, touch/trackpad або actual browser zoom
200/400% тестом; ці перевірки не заявляються як виконані. Production runtime
після викладки тут не перевірявся. Наявний PortalDetailsTest лишається red.
Generic errors навмисно не отримують Monitoring translations; це raw message
presentation, а не зміна validation language API. Подальша модернізація tables,
pickers і всіх legacy forms/metadata належить окремим етапам; Stage 3 не розпочато.

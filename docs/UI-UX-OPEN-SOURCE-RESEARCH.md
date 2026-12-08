# ADM Portal — open-source UI research

Перевірено **16.10.2026**. Дослідження виконано через офіційні GitHub repositories, LICENSE/package manifests, release pages та документацію авторів. Нічого не клонували, не завантажували до application assets і не встановлювали. Наведені витрати інтеграції — оцінка для цього проєкту, а не обіцянка бібліотеки.

## 1. Рекомендований вибір

**Продовжити Bootstrap 5.3.8 + Blade + Sass + існуючий vanilla JS.** Наявні компоненти й Monitoring patterns покривають переважну частину потреб. Для table scroll arrows достатньо невеликого native enhancement. Підписка або повна нова UI-бібліотека для цього не потрібні.

Tom Select — єдиний вузький запасний кандидат, якщо після виправлення існуючого picker залишиться підтверджена потреба у складному autocomplete. TailAdmin залишається референсом композиції; Flowbite/Preline/daisyUI не додавати паралельно Bootstrap. Alpine не потрібен лише для заміни вже працюючих click/keyboard handlers. Tabulator залишити для майбутнього справжнього data-grid сценарію.

Фактичний ADM стек не містить Tailwind. Тому «скопіювати Tailwind HTML» не означає отримати робочий компонент: потрібні CSS pipeline, resets/theme і відповідний JS. Витрати на це суттєво більші за виправлення поточних toolbar/table/forms.

## 2. TailAdmin: що реально доступне

В [офіційній організації TailAdmin](https://github.com/TailAdmin) доступні HTML, Laravel, React, Next.js, Vue та Angular repositories. Для Blade доречні насамперед перші два. Framework-specific React/Next/Vue/Angular компоненти не є drop-in Blade UI; додавати відповідний framework через них не виправдано.

### TailAdmin Free HTML

- GitHub: [tailadmin-free-tailwind-dashboard-template](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template).
- Версія у [package.json](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template/blob/main/package.json): **2.4.0**; [README changelog](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template#update-logs) називає 13.09.2026. [GitHub Releases](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template/releases) окремих release packages не показав. Package version і published release розрізняємо.
- [LICENSE — MIT](https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template/blob/main/LICENSE): зберігати copyright/license notice у копіях чи суттєвих частинах.
- Стек: HTML, Tailwind 4, Alpine, Webpack; залежності для charts/calendar/date picker та інших прикладів. Це template application, не Bootstrap plugin.
- Free repository містить layouts/sidebar, базові tables/forms, alerts/dropdowns/modals/buttons, dark mode. Платні dashboards/Figma/support не стають MIT лише через їх присутність на загальному сайті; джерелом для запозичення є конкретний public file.
- Для ADM: використовувати композицію сторінок, відступи, hierarchy/card patterns. Переписувати вибраний markup на існуючі Blade/Sass components; не переносити Webpack, reset або весь dependency tree.
- Сумісність: висока як референс, низька як готовий runtime. Оцінка адаптації одного простого патерну: 1–3 години плюс QA.

### TailAdmin Laravel

- GitHub: [tailadmin-laravel](https://github.com/TailAdmin/tailadmin-laravel); [MIT LICENSE](https://github.com/TailAdmin/tailadmin-laravel/blob/main/LICENSE).
- [package.json](https://github.com/TailAdmin/tailadmin-laravel/blob/main/package.json): **1.1.2**, Tailwind ^4.1.12, Vite ^7, Node 22.x, Alpine ^3.14.9; [composer.json](https://github.com/TailAdmin/tailadmin-laravel/blob/main/composer.json): Laravel ^12 і PHP ^8.3. [Releases](https://github.com/TailAdmin/tailadmin-laravel/releases) окремого published release не показав. Є чинний public source; це не гарантія строків підтримки.
- Free: Blade layouts/components і приклади dashboard UI, forms/tables/navigation. Наявність Blade робить приклади ближчими до ADM, але не усуває різницю framework/runtime.
- Для ADM на Laravel 10/Vite 5: вибірковий presentation reference; не копіювати composer setup, auth, routes чи database. Наявний `docs/licenses/tailadmin-MIT.txt` уже зберігає notice першої ітерації.
- Вартість: 1–3 години для адаптації простого компонента; перенесення template цілком — велика окрема міграція, тут не рекомендується. Ліцензія template не замінює перевірку ліцензій усіх його залежностей; ADM уже має Chart.js, тому заміна charts на залежності TailAdmin не потрібна.

## 3. Порівняння бібліотек

### Flowbite

| Питання | Результат |
| --- | --- |
| Repository / version / maintenance | [themesberg/flowbite](https://github.com/themesberg/flowbite), [latest release v4.0.2](https://github.com/themesberg/flowbite/releases/tag/v4.0.2). Release й source доступні; перед майбутнім adoption повторити перевірку pinned version |
| License | [MIT](https://github.com/themesberg/flowbite/blob/main/LICENSE.md), зі збереженням notice; Pro blocks/templates — окремий продукт |
| CSS/JS | Tailwind 4 + Flowbite JS; у [manifest](https://github.com/themesberg/flowbite/blob/main/package.json) також Popper, datepicker та інші dependencies |
| Відкрите | Tables, sidebar, dropdown, modal, tabs, form elements; [офіційний source tables](https://github.com/themesberg/flowbite/blob/main/content/components/tables.md) містить responsive wrapper приклади |
| ADM compatibility | Blade сумісний як HTML; поточному build бракує Tailwind. Popper уже є, але інший lifecycle/attributes дублюватимуть Bootstrap |
| Вибіркове використання | Запозичити layout і column/action hierarchy, адаптувати до наявного CSS. Готові table scroll arrows або повноцінний multiselect не вважати гарантовано включеними |
| Ризик / витрати | Другий reset, utilities/theme та JS initialization; окремий isolated proof 1–2 дні, локальна адаптація markup — години. Повне підключення не рекомендується |

Сторінка Flowbite docs/tables повернула 403; перевірено public Markdown source офіційного repository. Це не перевірка demo у браузері.

### Preline UI

| Питання | Результат |
| --- | --- |
| Repository / version / maintenance | [htmlstreamofficial/preline](https://github.com/htmlstreamofficial/preline), [release v5.0.0](https://github.com/htmlstreamofficial/preline/releases/tag/v5.0.0); release notes містять fixes select/focus traps |
| License | [LICENSE](https://github.com/htmlstreamofficial/preline/blob/main/LICENSE) містить MIT **і додаткову Preline UI Fair Use License**: зокрема обмеження конкуруючих продуктів, attribution/redistribution conditions. Не позначати весь пакет як безумовно permissive MIT; перед використанням потрібне визначення застосовних умов конкретної версії |
| CSS/JS | Tailwind 4, Preline JS/Floating UI; [manifest](https://github.com/htmlstreamofficial/preline/blob/main/package.json) містить також DataTables, ApexCharts, Dropzone та інші dependencies для розширених прикладів |
| Відкрите | Sidebar, overlays/modal, tabs/forms/tables, [Advanced Select](https://preline.co/docs/components/advanced-select.html) з search/tag/multiple; JS plugin обов’язковий |
| ADM compatibility | Blade-friendly HTML, але інший CSS/JS ecosystem; UI потребує isolation і dark tokens adapter |
| Вибіркове використання | Як досліджений UX reference; не включати код в ADM автоматично. Pro/MCP/animated features не зараховувати до вільного core |
| Ризик / витрати | License clarity, lifecycle, theme, transitive dependencies. Для цього аудиту кандидат відкладений; додатковий framework не виправдовується одним select |

Це висновок з опублікованого LICENSE, не припущення за GitHub license badge. Копій Pro чи сторонніх «nulled» distributions не використовували.

### daisyUI

| Питання | Результат |
| --- | --- |
| Repository / version / maintenance | [saadeghi/daisyui](https://github.com/saadeghi/daisyui), [release v5.7.47](https://github.com/saadeghi/daisyui/releases/tag/v5.7.47), узгоджується з package manifest |
| License | [MIT](https://github.com/saadeghi/daisyui/blob/master/LICENSE), notice зберігається; комерційні themes/templates не прирівнювати до core |
| CSS/JS | Tailwind plugin/CSS; core не дає JS-контролера складного combobox або server-side table |
| Відкрите | Buttons, forms/native select, dropdown/modal/tabs/table/drawer styles і themes |
| ADM compatibility | Низька без isolation: класи btn, table, modal, badge, dropdown збігаються з Bootstrap. [Config](https://daisyui.com/docs/config/) дозволяє prefix/root/include/exclude, але це не скасовує другого design system |
| Вибіркове використання | Лише референс. Підключення заради тем або таблиці не додає потрібної table-scroll поведінки |
| Ризик / витрати | Theme/reset/selector collisions. Scoped pilot 1–2 дні; для ADM виграш менший, ніж у розвитку існуючих tokens/components |

### Alpine.js

| Питання | Результат |
| --- | --- |
| Repository / version / maintenance | [alpinejs/alpine](https://github.com/alpinejs/alpine), [release v3.17.4](https://github.com/alpinejs/alpine/releases/tag/v3.17.4) |
| License | [MIT](https://github.com/alpinejs/alpine/blob/main/LICENSE.md), notice; не плутати core з платними component collections |
| CSS/JS | JS runtime, не вимагає Tailwind і не постачає CSS. Focus/persist тощо — окремі plugins |
| Відкрите | State/event/show/bind primitives; можна створювати dropdown/filter/disclosure; готова доступність кожного патерну не виникає автоматично |
| ADM compatibility | Висока для Blade islands; низька додаткова користь поверх існуючих ES modules |
| Вибіркове використання | Лише якщо з’явиться складний локальний interactive state. Table resize/scroll buttons простіше лишити native |
| Ризик / витрати | Подвійні handlers/bootstrap control ownership, hidden/inert transitions. Pilot 0.5–1 день; зараз dependency не потрібна |

### Tom Select — вузький резерв для autocomplete

| Питання | Результат |
| --- | --- |
| Repository / version / maintenance | [orchidjs/tom-select](https://github.com/orchidjs/tom-select), [release v2.6.2](https://github.com/orchidjs/tom-select/releases/tag/v2.6.2), чинні docs/manifest |
| License | [Apache-2.0](https://github.com/orchidjs/tom-select/blob/master/LICENSE), не MIT. Зберігати license/потрібні notices, позначати зміни розповсюджуваних modified files; NOTICE, якщо входить у обраний distribution |
| CSS/JS | Framework-independent JS + CSS, є Bootstrap 5 styling; [manifest](https://github.com/orchidjs/tom-select/blob/master/package.json) має Sifter/unicode dependencies; jQuery/Tailwind не потрібні |
| Відкрите | Search/tagging/multiple, keyboard navigation, plugins і [API](https://tom-select.js.org/docs/) |
| ADM compatibility | Вища за Tailwind kits. Потрібні dark tokens, disabled/read-only, IDs і збереження `site_ids[]` та validation contract |
| Вибіркове використання | Спочатку тільки FTP/Hosting site picker; не замінювати прості native selects і справний Companies checkbox picker автоматично |
| Ризик / витрати | Перенесення старих hidden inputs/selection, dropdown clipping/focus у modal. 1–2 дні на pilot і перевірку; рішення лише після оцінки existing-picker fix |

### Tabulator — резерв для data grid

| Питання | Результат |
| --- | --- |
| Repository / version / maintenance | [tabulator-tables/tabulator](https://github.com/tabulator-tables/tabulator) — чинний redirect зі старого olifolkerd URL; [main manifest](https://github.com/tabulator-tables/tabulator/blob/master/package.json) **6.6.1**. `releases/latest` не вдалося прочитати; не видаємо main version за підтверджений latest published release |
| License | [MIT](https://github.com/tabulator-tables/tabulator/blob/master/LICENSE), notice |
| CSS/JS | Власні JS/CSS modules; Tailwind/Blade-specific framework не потрібен |
| Відкрите | Virtualized grid, filters, responsive collapse, [frozen columns/rows](https://www.tabulator.info/docs/6.x/layout/) |
| ADM compatibility | Технічно придатний, але server-rendered forms/permissions/pagination доведеться адаптувати до grid data/lifecycle |
| Вибіркове використання | Майбутній екран масового порівняння великої кількості даних, якщо з’явиться вимога. Поточні 20/30/50-row paginated lists не обґрунтовують міграцію |
| Ризик / витрати | Доступність, hidden columns/actions, server query parameters і progressive enhancement. Pilot 2–4 дні; для універсального wrapper надмірний |

## 4. Що використати з уже наявного Bootstrap

[Bootstrap repository](https://github.com/twbs/bootstrap), [MIT LICENSE](https://github.com/twbs/bootstrap/blob/main/LICENSE). У ADM вже зафіксовано 5.3.8; оновлення до іншої версії не входить у рекомендацію.

Зберегти dropdown/modal JavaScript, Popper, form/grid utilities, pagination semantics і icon set. [Responsive tables](https://getbootstrap.com/docs/5.3/content/tables/#responsive-tables) уже дають native horizontal scroll. Вони не додають автоматично arrows, sticky action column, card mode або search multiselect. Документація також прямо описує ризик clipping dropdown у scroll wrapper; це потрібно перевірити на pilot, а не вирішувати випадковим z-index.

У modal не запускати Bootstrap і нову бібліотеку одночасно. Для загального confirm зберегти original submitter і відновлювати focus після cancel. Для tooltip можна використати наявний `help.js`, зробивши його selector/API нейтральним. Для CSS themes достатньо існуючих `--adm-*` і event `portal:theme-changed`.

## 5. Відповідність конкретним потребам ADM

| Потреба | Вибір зараз | Коли переглядати рішення |
| --- | --- | --- |
| Table scroll navigation | Native overflow + маленький `tables.js`, ResizeObserver, дві labeled кнопки | Якщо з’явиться справжній grid зі складною взаємодією |
| Sticky header / action | Вибірковий CSS sticky; width budget і clipping QA | Не застосовувати всім таблицям, особливо 320 px |
| Мобільні списки | Адаптувати single-DOM Monitoring card/list pattern | Зберігати таблицю для порівняльних статистичних даних |
| Sidebar | Зберегти чинний shell.js і 1024 breakpoint | Точкові навігаційні дефекти/zoom, не заміна теми |
| Dropdown / Modal | Поточний Bootstrap, нейтральні Blade wrappers | Лише підтверджений дефект, який неможливо локально виправити |
| Select / multiselect | Native select; існуючий details+checkbox; виправити tags Enter/ARIA | Tom Select pilot для великого autocomplete |
| Tabs / filters / forms | Наявні компоненти, винести general behavior із Monitoring | Alpine лише за появи суттєвого нового state |
| Empty/loading/alerts | Існуючі Blade components після усунення domain coupling | Новий kit не потрібен |

У досліджених джерелах не підтверджено універсальний беззалежнісний drop-in wrapper, який одночасно розв’язує arrows, sticky actions, server pagination, Blade permissions і mobile cards. Flowbite/Preline — collections patterns, daisyUI — styling, Tabulator — інший grid. Це не доказ, що таких рішень ніде немає; для ADM додавання пакета не зменшує основної інтеграційної роботи.

## 6. Правило майбутнього запозичення

Зафіксувати конкретний repository/file + tag/commit, LICENSE цього snapshot і потрібні notices; перевірити його реальні dependencies, free/Pro межу й сумісність build. Для вибраної функції мати одного власника DOM/event handlers. Не підключати готовий Tailwind CDN/reset поруч із Bootstrap на всіх сторінках. Не створювати subscription dependency для компонентів, які вже є в порталі.

Рекомендації про вартість, відсутність потреби у новому kit та порядок інтеграції — висновки цього аудиту на основі локального коду. Версії й умови — спостережений стан офіційних джерел на дату читання; перед встановленням їх слід звірити повторно.

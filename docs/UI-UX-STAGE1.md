# ADM Portal — Stage 1, локальна реалізація

16.10.2026. Виконано лише Mobile Toolbar & Long URL Overflow Fix.
Production не змінювався. Етапи 2–16 не розпочиналися.

## Зміни U01/U06

U01: у шести списках toolbar може переноситися; його flex-елементи мають
min-width:0 і max-width:100%. При ширині до 575.98 px форма займає рядок,
поле стискається поруч зі Знайти, а кнопка створення переноситься за потреби.
На desktop поле зберігає ширину 260 px і компактну композицію.

U06 у межах Stage 1: Site Detail отримав обмеження ширини інформаційного
flex-блоку та overflow-wrap:anywhere для повного URL. Текст не обрізується;
початковий href кнопки Відкрити збережено. Наявні table-responsive залишені.
Глобальний overflow-x:hidden не додано. Зміни стилів таблиць з інших етапів
плану не виконувалися.

## Дев'ять змінених runtime-файлів / склад FTP

- public/css/portal-ui.css — 11 рядків scoped CSS.
- resources/views/layouts/partials/assets.blade.php — cache token CSS 20261016-stage1.
- resources/views/portal/ftp/index.blade.php
- resources/views/portal/hosting/index.blade.php
- resources/views/portal/hosting-accounts/index.blade.php
- resources/views/portal/companies/index.blade.php
- resources/views/portal/users/index.blade.php
- resources/views/portal/support/clients/index.blade.php
- resources/views/portal/sites/show.blade.php

Сім module views змінені тільки в class/style. Порівняння з baseline після
видалення presentation-атрибутів підтвердило однакові Blade/HTML-контракти:
форми, GET fields/values, routes, @can, CSRF та тексти не змінені.
SHA-256 звірка 358 початкових файлів підтвердила лише дев'ять runtime-змін;
контролери, моделі, маршрути, БД/міграції, JS, Sass, lock-файли та Vite build
не змінені. Попередні Companies/Support/User оновлення збережено.

## Браузерна перевірка до / після

Поточні Laravel views та assets перевірено через локальний HTTP preview
127.0.0.1:8788. Окремий bootstrap примусово використовує SQLite у папці
задачі; .env і робоча БД не змінювалися. Дані синтетичні, зовнішні HTTP
запити заблоковані. Веб-preview допускає лише GET/HEAD і login/logout;
модифікаційні дії модулів не запускалися.

Для Site Detail використаний однаковий до/після URL довжиною 218 символів
із довгими неперервними hostname/path. Це stress fixture, а не production URL.

Метрика: document.documentElement.scrollWidth − clientWidth, CSS px.
У кожній клітинці нижче значення до → після; baseline Light, expanded sidebar
на desktop / закритий mobile drawer. У всіх перевірених після станах також 0.

| Сторінка | 2560 | 1920 | 1440 | 1366 | 1024 | 768 | 390 | 320 |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| /portal/ftp | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 84 → 0 | 154 → 0 |
| /portal/hosting | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 103 → 0 | 173 → 0 |
| /portal/hosting-accounts | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 97 → 0 | 167 → 0 |
| /portal/companies | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 98 → 0 | 168 → 0 |
| /portal/users | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 129 → 0 | 199 → 0 |
| /portal/support/clients | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 0 → 0 | 72 → 0 |
| /portal/sites/1 | 0 → 0 | 343 → 0 | 823 → 0 | 897 → 0 | 1239 → 0 | 1203 → 0 | 1577 → 0 | 1647 → 0 |

224 після заміри: 7 сторінок × (8 ширин у двох темах + 5 desktop-ширин зі
згорнутим sidebar у двох темах + 3 mobile-ширини з відкритим drawer у двох
темах). Усі 224: page overflow 0 px. Окремі 56 перевірок меж пошуку,
кнопок і посилань toolbar: усі видимі controls у межах clientWidth.
Для URL DOM text повністю збігається з href Відкрити на кожній ширині.

Таблиці зберігають внутрішній scrollWidth більший за clientWidth на mobile;
наприклад Site Detail на 320 px: контейнер 239 px, таблиця 580 px,
сторінка clientWidth=scrollWidth=305 px (15 px вертикальна scrollbar).
Desktop FTP 1920 px: input 260 px, Знайти 76 px, без page overflow до/після.
Візуальна перевірка мобільних сторінок і desktop не виявила змін теми,
кольорів, стилів полів/кнопок; висота toolbar росте лише за потреби переносу.

18 GET сценаріїв на 320 px: для кожного із шести списків пошук існуючого,
неіснуючого запису та порожній запит. Query string і value зберігаються,
неіснуючий дає Порожньо, очищення поля + Знайти повертає початкові записи.
Новий reset control не додавався: перевірено чинний спосіб скидання.

Сирі дані: [before](ui-ux-stage1-evidence/before.json),
[after](ui-ux-stage1-evidence/after.json), [controls](ui-ux-stage1-evidence/controls.json),
[GET search/reset](ui-ux-stage1-evidence/search.json).

Скриншоти: [FTP до 320](ui-ux-stage1-evidence/ftp-before-320.jpg),
[FTP після 320](ui-ux-stage1-evidence/ftp-after-320.jpg),
[FTP Dark 320](ui-ux-stage1-evidence/ftp-after-dark-320.jpg),
[FTP до 1920](ui-ux-stage1-evidence/ftp-before-1920.jpg),
[FTP після 1920](ui-ux-stage1-evidence/ftp-after-1920.jpg),
[Site до 320](ui-ux-stage1-evidence/site-before-320.jpg),
[Site після 320](ui-ux-stage1-evidence/site-after-320.jpg).
Також збережені окремі mobile after screenshots усіх семи сторінок.

## Автоматизовані перевірки

З кореня проєкту у PowerShell:

```powershell
& 'D:\OSPanel6\modules\PHP-8.3\php.exe' -d 'sys_temp_dir=C:\Users\Mate\Documents\ChatGPT\adm.ck' vendor/bin/phpunit --filter 'PortalPermissionsTest|SupportCompanyViewsTest|CompanySupportManagerTest|AccessAuthorizationTest|PortalUiContractsTest'
```

OK: 34 tests, 734 assertions. SQLite :memory:, без робочої БД.

Додатково запущений PortalDetailsTest: на рядку 36 очікує redirect від
/portal/monitoring/sites/{id}, але отримує 200. Невдача відтворена з початковим
Site Detail і зі Stage 1; тест/Monitoring не змінювалися. Початковий запуск
разом з чотирма іншими класами: 30 tests, 438 assertions, 1 failure.
Контрольний запуск PortalDetailsTest із початковим Site Detail: 1 test,
7 assertions, та сама 1 failure. Це наявне обмеження автоматизованого suite,
а не нова регресія Stage 1. Полагодження Monitoring не входить у цей етап.

## Build і викладка

Sass/Vite не змінені; build не потрібен і не виконувався. Public CSS
підключений окремо, cache token змінено; public/build і manifest перевірені
за SHA-256 та не відрізняються від baseline. Нових залежностей немає.

deploy-update повністю перескладено: дев'ять runtime-файлів вище плюс
[DEPLOY.txt](../deploy-update/DEPLOY.txt) українською. Байти дев'яти копій
звірено з вихідними файлами. Старі app-файли та незмінені шаблони попередніх
пакетів не включені. Старий пакет збережено у stage1/previous-deploy-update.zip
у папці задачі (поза застосунком/FTP). Документація, докази, SQLite preview,
.env, vendor/node_modules та build не включені.

Production: з фактичного кореня Laravel зробити backup дев'яти файлів,
завантажити public/resources зі збереженням структури, останнім assets partial,
потім виконати `php artisan view:clear`. Точна команда tar backup, порядок
FTP, перевірка й rollback наведені в DEPLOY.txt. Абсолютний шлях хостингу
невідомий, тому не підставлявся вигаданий cd. Production deploy не виконувався.

## Межі та залишки

У межах U01 та URL-частини U06 Stage 1 невиправлених переповнень у перевіреній
матриці немає. Перевірка виконана в локальному desktop browser з CSS viewport,
а не на фізичних iOS/Android пристроях. Production runtime не перевірявся
після змін, оскільки викладка заборонена завданням. Інші проблеми U06
(композиція таблиць) та наступні етапи плану залишені за межами Stage 1.
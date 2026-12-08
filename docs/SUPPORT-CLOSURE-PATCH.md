# Support: аналітика та повторне закриття

Дата: 2026-10-06. Реалізовано й перевірено локально; хостинг і робоча база не змінювалися.

## Причина

Повторне натискання «Закрити звернення» на вже закритому зверненні перезаписувало closed_by_user_id, closed_at і closed_note та повторно надсилало повідомлення клієнту й запит оцінки.

Якщо новий автор закриття не мав призначених напрямів підтримки, SupportAnalyticsController::managerTopicList отримував порожню Eloquent Collection після map. Її merge очікував моделі, але отримував рядки назв напрямів, що спричиняло «Call to a member function getKey() on string». Це могло траплятися також із фактичним автором відповіді без призначених напрямів.

## Зміни

- Список призначених напрямів явно перетворено на базову Collection перед map/merge.
- Кнопка закриття для status=closed має btn-outline-secondary та disabled.
- Портальне закриття виконує один умовний UPDATE тільки для status != closed. Лише запит, який змінив стан, надсилає повідомлення й синхронізує сесію. Повторний запит не змінює дані закриття, updated_at чи сесію.
- Явне переведення в «В роботі» й наступне закриття збережено.
- Призначення прав та Telegram webhook не змінювалися. Наявні дані автоматично не переписуються.

## Викладка

Завантажити з локального проєкту три файли:

1. app/Modules/TelegramSupport/Http/Controllers/SupportAnalyticsController.php
2. app/Modules/TelegramSupport/Http/Controllers/SupportTicketController.php
3. resources/views/portal/support/show.blade.php

Шаблон show.blade.php уже містить попередній Kyiv time patch і використовує App\Modules\Shared\Support\PortalTime. Якщо цей патч ще не викладений, також завантажити app/Modules/Shared/Support/PortalTime.php (див. docs/KYIV-TIME-PATCH.md); його потрібно мати на хостингу до відкриття картки. Наявні зміни часової зони збережено.

Міграції та збірка Vite не потрібні. Якщо Blade views кешуються, виконати php artisan view:clear. Якщо hosting OPcache не перевіряє зміни файлів, скинути його штатним способом.

Перевірити аналітику, картку відкритого й закритого звернення. Закрите звернення повинно мати неактивну сіру кнопку. Повторний POST status=closed повинен зберігати початкового автора, час і примітку та не дублювати повідомлення.

## Перевірка

Новий tests/Feature/SupportClosureRegressionTest.php перевіряє авторів відповідей/закриття без призначених напрямів, повторне закриття іншим адміністратором зі збереженням даних звернення й сесії, відсутність повторних повідомлень, повторне відкриття й стан кнопки.

Разом із SupportDeliveryTest та SupportTelegramAttributionTest: **9 tests, 60 assertions — PASS**, PHP 8.3.30, SQLite :memory:, HTTP/Telegram підмінені.

Команда:

```powershell
& 'D:\OSPanel6\modules\PHP-8.3\php.exe' -d sys_temp_dir=C:\Users\Mate\Documents\ChatGPT\adm.ck vendor/bin/phpunit --filter 'SupportClosureRegressionTest|SupportDeliveryTest|SupportTelegramAttributionTest'
```

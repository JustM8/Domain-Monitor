@php($readOnly = !auth()->user()->canPortal('support.write'))
<fieldset class="support-form-section">
    <legend>Клієнт і компанія</legend>
    <p class="portal-soft small">Назва клієнта та внутрішня компанія порталу зберігаються окремо.</p>
    <div class="row g-3">
        <div class="col-lg-6"><x-ui.input name="full_name" id="support-client-full-name" label="ПІБ клієнта" :value="$client->full_name" :readonly="$readOnly" /></div>
        <div class="col-lg-6"><x-ui.input name="company_name" id="support-client-company-name" label="Компанія клієнта" :value="$client->company_name" :readonly="$readOnly" placeholder="Наприклад: Смарт Груп" /></div>
        <div class="col-12"><x-ui.select name="company_id" id="support-client-company" label="Внутрішня компанія (валідація)" :selected="$client->company_id" :disabled="$readOnly" help="Якщо компанія вже є в списку, прив’яжіть її тут.">
            <option value="">{{ __('portal.empty') }}</option>
            @foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $client->company_id) === (string) $company->id)>{{ $company->name }}</option>@endforeach
        </x-ui.select></div>
    </div>
</fieldset>
<fieldset class="support-form-section">
    <legend>Telegram</legend>
    <div class="row g-3">
        <div class="col-lg-6"><x-ui.input name="telegram_user_id" id="support-client-telegram-user" label="Telegram ID користувача" :value="$client->telegram_user_id" :readonly="$readOnly" required /></div>
        <div class="col-lg-6"><x-ui.input name="telegram_chat_id" id="support-client-telegram-chat" label="Telegram chat ID" :value="$client->telegram_chat_id" :readonly="$readOnly" required /></div>
        <div class="col-lg-4"><x-ui.input name="telegram_username" label="Telegram username" :value="$client->telegram_username" :readonly="$readOnly" placeholder="@username" /></div>
        <div class="col-lg-4"><x-ui.input name="telegram_first_name" label="Ім’я в Telegram" :value="$client->telegram_first_name" :readonly="$readOnly" /></div>
        <div class="col-lg-4"><x-ui.input name="telegram_last_name" label="Прізвище в Telegram" :value="$client->telegram_last_name" :readonly="$readOnly" /></div>
        <div class="col-12"><div class="portal-surface p-3"><span class="small portal-soft">{{ __('portal.support.state') }}</span><div class="fw-semibold">Бот працює на кроці: {{ $client->stateLabel() }}</div><p class="small portal-soft mb-0">Службове поле тільки для перегляду. Воно потрібне боту, щоб знати наступний крок з клієнтом.</p></div></div>
    </div>
</fieldset>
<fieldset class="support-form-section">
    <legend>Контакти та примітки</legend>
    <div class="row g-3">
        <div class="col-lg-4"><x-ui.input name="email" label="Email" :value="$client->email" :readonly="$readOnly" /></div>
        <div class="col-lg-4"><x-ui.input name="phone" label="Телефон" :value="$client->phone" :readonly="$readOnly" /></div>
        <div class="col-lg-4"><x-ui.input name="position" label="Посада" :value="$client->position" :readonly="$readOnly" /></div>
        <div class="col-12"><x-ui.textarea name="description" label="Опис клієнта" :value="$client->description" :readonly="$readOnly" rows="4" placeholder="Короткі примітки про клієнта, нюанси чи домовленості" /></div>
    </div>
</fieldset>

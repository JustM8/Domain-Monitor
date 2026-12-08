@php
    $siteRecord = $site ?? null;
    $readOnly = !auth()->user()->canPortal('sites.write');
@endphp
<fieldset class="sites-form-section">
    <legend>Основні дані</legend>
    <p class="portal-soft small">Назва, адреса та бізнесова належність сайту.</p>
    <div class="row g-3">
        <div class="col-lg-6"><x-ui.input name="name" label="Назва сайту" :value="$siteRecord?->name" :readonly="$readOnly" required /></div>
        <div class="col-lg-6"><x-ui.input name="url" label="URL сайту" :value="$siteRecord?->url" :readonly="$readOnly" required help="Повна адреса з https:// або http://." /></div>
        <div class="col-lg-6"><x-ui.select name="company_id" label="Компанія" :selected="$siteRecord?->company_id" :disabled="$readOnly">
            <option value="">{{ __('portal.company') }}</option>
            @foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $siteRecord?->company_id) === (string) $company->id)>{{ $company->name }}</option>@endforeach
        </x-ui.select></div>
        <div class="col-lg-6"><x-ui.select name="status_id" label="Бізнес-статус" :selected="$siteRecord?->status_id" :disabled="$readOnly" help="Статус проєкту в реєстрі. Доступність і команди керування відображаються окремо.">
            <option value="">{{ __('portal.status') }}</option>
            @foreach($statuses as $status)<option value="{{ $status->id }}" @selected((string) old('status_id', $siteRecord?->status_id) === (string) $status->id)>{{ __($status->name) }}</option>@endforeach
        </x-ui.select></div>
    </div>
</fieldset>
<fieldset class="sites-form-section">
    <legend>Тип і розміщення</legend>
    <div class="row g-3">
        <div class="col-md-6"><x-ui.select name="site_type" :label="__('portal.site_product_type')" :options="$siteTypeOptions" :selected="$siteRecord?->site_type ?? 'site'" :disabled="$readOnly" /></div>
        <div class="col-md-6"><x-ui.select name="environment" :label="__('portal.environment')" :options="$environmentOptions" :selected="$siteRecord?->environment ?? 'dev'" :disabled="$readOnly" /></div>
        @include('portal.sites.presentation-fields')
    </div>
</fieldset>
<fieldset class="sites-form-section">
    <legend>Дистанційне керування</legend>
    <div class="row g-3">@include('portal.sites.operation-mode')</div>
</fieldset>
<section class="sites-form-section sites-monitoring-options" aria-label="Автоматичні перевірки">
    <div class="row g-3">@include('portal.monitoring.options', ['monitoringReadOnly' => $readOnly])</div>
</section>
<fieldset class="sites-form-section">
    <legend>Доступ до адміністративної панелі</legend>
    <div class="row g-3">
        <div class="col-12"><x-ui.input name="admin_url" :label="__('portal.admin_url')" :value="$siteRecord?->admin_url" :readonly="$readOnly" /></div>
        <div class="col-md-6"><x-ui.input name="admin_login" :label="__('portal.admin_login')" :value="$siteRecord?->admin_login" :readonly="$readOnly" /></div>
        <div class="col-md-6"><x-ui.input name="admin_password" type="password" :label="__('portal.admin_password')" :help="__('portal.admin_password_hint')" :readonly="$readOnly" autocomplete="new-password" spellcheck="false" :placeholder="$siteRecord ? 'Порожнє поле збереже поточний пароль' : ''" /></div>
    </div>
</fieldset>
<fieldset class="sites-form-section">
    <legend>Технічні дані та примітки</legend>
    <div class="row g-3">
        <div class="col-md-8"><x-ui.input name="repo_url" :label="__('portal.repo_url')" :value="$siteRecord?->repo_url" :readonly="$readOnly" /></div>
        <div class="col-md-4"><x-ui.input name="branch" :label="__('portal.branch')" :value="$siteRecord?->branch" :readonly="$readOnly" /></div>
        <div class="col-md-6"><x-ui.input name="cms" :label="__('portal.cms')" :value="$siteRecord?->cms" :readonly="$readOnly" :placeholder="__('portal.cms_hint')" /></div>
        <div class="col-md-6"><x-ui.input name="version" :label="__('portal.version')" :value="$siteRecord?->version" :readonly="$readOnly" /></div>
        <div class="col-12"><x-ui.textarea name="note" :label="__('portal.note')" :value="$siteRecord?->note" :readonly="$readOnly" rows="4" /></div>
    </div>
</fieldset>

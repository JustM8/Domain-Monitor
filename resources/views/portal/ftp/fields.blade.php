@php($record = $account ?? null)
@php($readOnly = !auth()->user()->canPortal('ftp.write'))
<fieldset class="access-form-section"><legend>Зв’язки та призначення</legend><div class="row g-3">
<div class="col-md-6"><x-ui.select name="company_id" :label="__('portal.company')" :disabled="$readOnly">
<option value="">{{ __('portal.company') }}</option>
@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $record?->company_id) === (string) $company->id)>{{ $company->name }}</option>@endforeach
</x-ui.select></div>
<div class="col-12"><x-ui.site-picker :sites="$sites" :selected="$record?->sites->pluck('id')->all() ?? []" :readonly="$readOnly" /></div>
</div></fieldset>
<fieldset class="access-form-section"><legend>FTP-підключення</legend><div class="row g-3">
<div class="col-md-8"><x-ui.input name="host" :label="__('portal.host')" :value="$record?->host" :readonly="$readOnly" required help="Адреса FTP-сервера без пароля." /></div><div class="col-md-4"><x-ui.input name="port" label="Port" :value="$record?->port ?? 21" :readonly="$readOnly" type="number" /></div><div class="col-md-6"><x-ui.input name="login" :label="__('portal.login_label')" :value="$record?->login" :readonly="$readOnly"  /></div><div class="col-md-6"><x-ui.input name="path" :label="__('portal.path')" :value="$record?->path" :readonly="$readOnly"  help="Каталог на сервері, наприклад /public_html." /></div><div class="col-12"><x-ui.secret-field id="access-password" name="password" :label="__('portal.password')" :readonly="$readOnly" :help="$record ? 'Залиште порожнім, щоб зберегти поточний пароль. Введене значення замінить його після збереження.' : 'Пароль для нового підключення.'" /></div>
<div class="col-12"><x-ui.checkbox name="requires_ip_access" id="ftp-ip-access" :label="__('portal.requires_ip_access')" :checked="session()->hasOldInput() ? (bool) old('requires_ip_access', false) : ($record?->requires_ip_access ?? false)" :disabled="$readOnly" /></div></div></fieldset>
<fieldset class="access-form-section"><legend>Примітки</legend><x-ui.textarea name="note" :label="__('portal.note')" :value="$record?->note" :readonly="$readOnly" rows="4" /></fieldset>

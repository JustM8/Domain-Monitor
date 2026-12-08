@php($record = $account ?? null)
@php($readOnly = !auth()->user()->canPortal('hosting-accounts.write'))
<fieldset class="access-form-section"><legend>Зв’язки та призначення</legend><div class="row g-3">
<div class="col-md-6"><x-ui.select name="company_id" :label="__('portal.company')" :disabled="$readOnly">
<option value="">{{ __('portal.company') }}</option>
@foreach($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $record?->company_id) === (string) $company->id)>{{ $company->name }}</option>@endforeach
</x-ui.select></div>
<div class="col-md-6"><x-ui.select name="hosting_id" :label="__('portal.hosting')" :disabled="$readOnly" required help="Провайдер, у якому розміщено цей акаунт.">
@foreach($hostings as $hosting)<option value="{{ $hosting->id }}" @selected((string) old('hosting_id', $record?->hosting_id) === (string) $hosting->id)>{{ $hosting->name }}</option>@endforeach
</x-ui.select></div>
<div class="col-12"><x-ui.site-picker :sites="$sites" :selected="$record?->sites->pluck('id')->all() ?? []" :readonly="$readOnly" required /></div>
</div></fieldset>
<fieldset class="access-form-section"><legend>Облікові дані акаунта</legend><div class="row g-3">
<div class="col-12"><x-ui.input name="title" :label="__('portal.name')" :value="$record?->title" :readonly="$readOnly" required /></div><div class="col-12"><x-ui.input name="login" :label="__('portal.login_label')" :value="$record?->login" :readonly="$readOnly"  /></div><div class="col-12"><x-ui.secret-field id="access-password" name="password" :label="__('portal.password')" :readonly="$readOnly" :help="$record ? 'Залиште порожнім, щоб зберегти поточний пароль. Введене значення замінить його після збереження.' : 'Пароль для нового підключення.'" /></div></div></fieldset>
<fieldset class="access-form-section"><legend>SSH-доступ</legend><p class="adm-field-help">Наявні параметри SSH. Залиште необов’язкові поля порожніми, якщо доступ не використовується.</p><div class="row g-3"><div class="col-md-8"><x-ui.input name="ssh_host" :label="__('portal.ssh_host')" :value="$record?->ssh_host" :readonly="$readOnly"  /></div><div class="col-md-4"><x-ui.input name="ssh_port" :label="__('portal.ssh_port')" :value="$record?->ssh_port" :readonly="$readOnly" type="number" /></div><div class="col-12"><x-ui.input name="ssh_login" :label="__('portal.ssh_login')" :value="$record?->ssh_login" :readonly="$readOnly"  /></div><div class="col-12"><x-ui.secret-field id="access-ssh_password" name="ssh_password" :label="__('portal.ssh_password')" :readonly="$readOnly" :help="$record ? 'Залиште порожнім, щоб зберегти поточний пароль. Введене значення замінить його після збереження.' : 'Пароль для нового підключення.'" /></div></div></fieldset>
<fieldset class="access-form-section"><legend>Примітки</legend><x-ui.textarea name="note" :label="__('portal.note')" :value="$record?->note" :readonly="$readOnly" rows="4" /></fieldset>
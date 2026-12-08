<div class="col-12">
    @can('sites.control')
    <label class="form-label" for="site-operation-mode">Режим керування</label>
    <select id="site-operation-mode" name="remote_control_enabled" class="form-select" @disabled(isset($site) && ! auth()->user()->canPortal('sites.write'))>
        <option value="0" @selected(! old('remote_control_enabled', $site->remote_control_enabled ?? false))>Без дистанційних команд</option>
        <option value="1" @selected(old('remote_control_enabled', $site->remote_control_enabled ?? false))>Дистанційні команди дозволені</option>
    </select>
    @else
    <div class="fw-semibold">Режим: {{ ($site->remote_control_enabled ?? false) ? 'Дистанційні команди дозволені' : 'Без дистанційних команд' }}</div>
    @endcan
    <div class="small portal-soft mt-1">Дозвіл команд не є бізнес-статусом або результатом Monitoring. Для звичайних перевірок інтеграція на сайті не потрібна. Керування дозволяє надсилати команди підключеному дочірньому сайту. Перед від’єднанням вимкненого сайту підтвердьте його ввімкнення.</div>
    <x-ui.field-error name="remote_control_enabled" />
</div>

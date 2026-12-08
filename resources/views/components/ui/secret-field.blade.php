@props(['id', 'label', 'name' => null, 'secret' => null, 'displayOnly' => false, 'readonly' => false, 'help' => null])
@php($errorId = 'field-error-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name ?? ''), '-'))
<div class="adm-field access-secret" data-access-secret>
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="access-secret-controls">
        <input id="{{ $id }}" type="password" class="form-control{{ $name && $errors->has($name) ? ' is-invalid' : '' }}" @if($name) name="{{ $name }}" @endif value="{{ $displayOnly ? $secret : old($name) }}" @readonly($displayOnly || $readonly) autocomplete="{{ $displayOnly ? 'off' : 'new-password' }}" spellcheck="false" aria-describedby="{{ $id }}-help{{ $name && $errors->has($name) ? ' '.$errorId : '' }}" @if($name && $errors->has($name)) aria-invalid="true" @endif>
        <button type="button" class="btn btn-outline-secondary" data-access-secret-toggle aria-controls="{{ $id }}" aria-label="Показати: {{ $label }}" aria-pressed="false" @disabled($readonly && !$displayOnly)>Показати</button>
        @if($displayOnly)<button type="button" class="btn btn-outline-secondary" data-access-secret-copy aria-controls="{{ $id }}" aria-label="Копіювати: {{ $label }}">{{ __('portal.copy') }}</button>@endif
    </div>
    <span class="adm-field-help" id="{{ $id }}-help">{{ $help ?: ($displayOnly ? 'Збережене значення. Показати або скопіювати можна окремою дією.' : 'Введіть новий пароль.') }}</span>
    @if($name)<x-ui.field-error :name="$name" />@endif
    <span class="adm-field-help" role="status" data-access-secret-status></span>
</div>

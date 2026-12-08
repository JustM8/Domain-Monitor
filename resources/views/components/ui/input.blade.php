@props(['name', 'id' => null, 'label' => null, 'help' => null, 'value' => null, 'type' => 'text', 'required' => false, 'disabled' => false, 'readonly' => false])
@php
    $fieldId = $id ?: 'adm-input-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-');
    $oldName = trim(str_replace(['[',']'], ['.',''], $name), '.');
    $errorId = 'field-error-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-');
    $description = trim(($help ? $fieldId.'-help ' : '').($errors->has($oldName) ? $errorId : ''));
@endphp
<div class="adm-field">
    @if($label)<label for="{{ $fieldId }}">{{ $label }}@if($required)<span aria-hidden="true"> *</span>@endif</label>@endif
    <input {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($oldName)])->merge(['id' => $fieldId, 'name' => $name, 'type' => $type, 'value' => old($oldName, $value), 'aria-describedby' => $description ?: null, 'aria-invalid' => $errors->has($oldName) ? 'true' : null]) }} @required($required) @disabled($disabled) @readonly($readonly)>
    @if($help)<span class="adm-field-help" id="{{ $fieldId }}-help">{{ $help }}</span>@endif
    <x-ui.field-error :name="$name" />
</div>

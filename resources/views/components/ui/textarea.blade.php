@props(['name', 'id' => null, 'label' => null, 'help' => null, 'value' => null, 'required' => false, 'disabled' => false, 'readonly' => false, 'rows' => 4])
@php
    $fieldId = $id ?: 'adm-textarea-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-');
    $oldName = trim(str_replace(['[',']'], ['.',''], $name), '.');
    $errorId = 'field-error-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-');
    $description = trim(($help ? $fieldId.'-help ' : '').($errors->has($oldName) ? $errorId : ''));
@endphp
<div class="adm-field">
    @if($label)<label for="{{ $fieldId }}">{{ $label }}@if($required)<span aria-hidden="true"> *</span>@endif</label>@endif
    <textarea {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($oldName)])->merge(['id' => $fieldId, 'name' => $name, 'rows' => $rows, 'aria-describedby' => $description ?: null, 'aria-invalid' => $errors->has($oldName) ? 'true' : null]) }} @required($required) @disabled($disabled) @readonly($readonly)>{{ old($oldName, $value ?? trim((string) $slot)) }}</textarea>
    @if($help)<span class="adm-field-help" id="{{ $fieldId }}-help">{{ $help }}</span>@endif
    <x-ui.field-error :name="$name" />
</div>

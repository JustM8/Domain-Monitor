@props(['name', 'id' => null, 'label' => null, 'help' => null, 'options' => [], 'selected' => null, 'required' => false, 'disabled' => false, 'multiple' => false])
@php
    $fieldId = $id ?: 'adm-select-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-');
    $oldName = trim(str_replace(['[',']'], ['.',''], $name), '.');
    $selectedValues = array_map('strval', (array) old($oldName, $selected));
    $errorId = 'field-error-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $name), '-');
    $description = trim(($help ? $fieldId.'-help ' : '').($errors->has($oldName) ? $errorId : ''));
@endphp
<div class="adm-field">
    @if($label)<label for="{{ $fieldId }}">{{ $label }}@if($required)<span aria-hidden="true"> *</span>@endif</label>@endif
    <select {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($oldName)])->merge(['id' => $fieldId, 'name' => $name, 'aria-describedby' => $description ?: null, 'aria-invalid' => $errors->has($oldName) ? 'true' : null]) }} @required($required) @disabled($disabled) @if($multiple) multiple @endif>
        @foreach($options as $optionValue => $optionLabel)<option value="{{ $optionValue }}" @selected(in_array((string) $optionValue, $selectedValues, true))>{{ $optionLabel }}</option>@endforeach
        {{ $slot }}
    </select>
    @if($help)<span class="adm-field-help" id="{{ $fieldId }}-help">{{ $help }}</span>@endif
    <x-ui.field-error :name="$name" />
</div>

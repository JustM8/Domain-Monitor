@props(['name', 'id' => null, 'label' => null, 'help' => null, 'value' => '1', 'checked' => false, 'disabled' => false, 'required' => false, 'uncheckedValue' => null])
@php
    $fieldId = $id ?: 'adm-checkbox-'.\Illuminate\Support\Str::uuid();
    $oldName = trim(str_replace(['[',']'], ['.',''], $name), '.');
    $oldValue = old($oldName);
    $isChecked = $oldValue === null ? $checked : (is_array($oldValue) ? in_array((string) $value, array_map('strval', $oldValue), true) : (string) $oldValue === (string) $value);
@endphp
<div class="adm-field">
    @if($uncheckedValue !== null)<input type="hidden" name="{{ $name }}" value="{{ $uncheckedValue }}" @disabled($disabled)>@endif
    <label class="adm-checkbox" for="{{ $fieldId }}"><input {{ $attributes->class(['form-check-input'])->merge(['id' => $fieldId, 'type' => 'checkbox', 'name' => $name, 'value' => $value, 'aria-describedby' => $help ? $fieldId.'-help' : null]) }} @checked($isChecked) @disabled($disabled) @required($required)><span>{{ $label ?: $slot }}</span></label>
    @if($help)<span class="adm-field-help" id="{{ $fieldId }}-help">{{ $help }}</span>@endif
    <x-ui.field-error :name="$name" />
</div>

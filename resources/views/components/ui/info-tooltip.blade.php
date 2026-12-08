@props(['text', 'label' => null, 'id' => null])
@php($popoverId = $id ?: 'adm-help-'.\Illuminate\Support\Str::uuid())
<span {{ $attributes->class(['adm-info-tooltip']) }}>
    <button class="adm-info-trigger" data-info-trigger type="button" aria-label="{{ $label ?: __('portal.shell.info') }}" aria-expanded="false" aria-controls="{{ $popoverId }}" aria-describedby="{{ $popoverId }}"><i class="bi bi-info-circle" aria-hidden="true"></i></button>
    <span class="adm-help-popover" role="tooltip" id="{{ $popoverId }}" hidden>{{ $text }}</span>
</span>

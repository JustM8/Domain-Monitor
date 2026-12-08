@props(['label' => null])
<div {{ $attributes->class(['adm-tabs']) }} role="tablist" @if($label) aria-label="{{ $label }}" @endif>{{ $slot }}</div>

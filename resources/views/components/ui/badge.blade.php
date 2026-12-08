@props(['tone' => 'neutral', 'icon' => null])
@php($tone = in_array($tone, ['neutral','success','danger','warning','info'], true) ? $tone : 'neutral')
<span {{ $attributes->class(['adm-badge'])->merge(['data-tone' => $tone]) }}>@if($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}</span>

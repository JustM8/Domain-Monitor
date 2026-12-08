@props(['href' => null, 'type' => 'button', 'variant' => 'primary', 'icon' => null, 'disabled' => false])
@php($variant = in_array($variant, ['primary','secondary','danger','outline'], true) ? $variant : 'secondary')
@if($href)
    <a {{ $attributes->class(['adm-button', 'adm-button--'.$variant])->merge(['href' => $disabled ? null : $href, 'aria-disabled' => $disabled ? 'true' : null, 'tabindex' => $disabled ? '-1' : null]) }}>@if($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}</a>
@else
    <button {{ $attributes->class(['adm-button', 'adm-button--'.$variant])->merge(['type' => $type]) }} @disabled($disabled)>@if($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}</button>
@endif

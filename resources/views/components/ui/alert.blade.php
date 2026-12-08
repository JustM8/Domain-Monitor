@props(['tone' => 'info', 'title' => null, 'icon' => null])
@php($tone = in_array($tone, ['success','danger','warning','info'], true) ? $tone : 'info')
<div {{ $attributes->class(['alert', 'alert-'.$tone, 'adm-alert']) }} role="{{ $tone === 'danger' || $tone === 'warning' ? 'alert' : 'status' }}">@if($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif @if($title)<strong>{{ $title }}</strong>@endif{{ $slot }}</div>

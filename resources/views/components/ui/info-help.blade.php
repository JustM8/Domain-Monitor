@props(['text' => null, 'title' => null])
<div {{ $attributes->class(['adm-info-help']) }} role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <div>@if($title)<strong>{{ $title }}</strong>@endif @if($text)<p>{{ $text }}</p>@endif{{ $slot }}</div>
</div>

@props(['title', 'description' => null, 'icon' => 'inbox'])
<div {{ $attributes->class(['adm-empty-state']) }} role="status">
    @if($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif
    <h3>{{ $title }}</h3>@if($description)<p>{{ $description }}</p>@endif
    {{ $slot }}
</div>

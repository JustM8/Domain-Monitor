@props(['title', 'subtitle' => null])
<div {{ $attributes->class(['adm-page-header']) }}>
    <div><h1 class="adm-page-title">{{ $title }}</h1>@if($subtitle)<p>{{ $subtitle }}</p>@endif{{ $slot }}</div>
    @isset($actions)<div class="adm-page-actions">{{ $actions }}</div>@endisset
</div>

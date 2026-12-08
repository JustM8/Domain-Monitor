@props(['label', 'value', 'icon' => null, 'tone' => 'neutral', 'help' => null, 'note' => null])
<article {{ $attributes->class(['adm-kpi-card']) }}>
    @if($icon)<span class="adm-kpi-icon" data-tone="{{ $tone }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>@endif
    <div class="adm-kpi-label"><span>{{ $label }}</span>@if($help)<x-ui.info-tooltip :text="$help" />@endif</div>
    <div class="adm-kpi-value">{{ $value }}</div>
    @if($note)<p class="adm-kpi-note">{{ $note }}</p>@endif
    {{ $slot }}
</article>

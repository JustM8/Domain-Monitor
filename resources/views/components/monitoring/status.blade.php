@props(['status' => 'unknown', 'phase' => null])
@php
    $tones = ['up' => 'success', 'down' => 'danger', 'unknown' => 'neutral', 'planned' => 'info', 'paused' => 'warning'];
    $knownStatus = array_key_exists($status, $tones) ? $status : 'unknown';
    $knownPhases = ['confirming_failure', 'confirming_recovery', 'heartbeat_missed', 'configuration_changed', 'settings_changed', 'target_changed', 'paused', 'resumed', 'deleted'];
@endphp
<div {{ $attributes->class(['adm-status-line']) }}>
    <x-ui.badge :tone="$tones[$knownStatus]">{{ __('portal.monitoring.status.'.$knownStatus) }}</x-ui.badge>
    @if($phase && $phase !== 'paused')
        <span class="adm-monitor-meta">{{ __('portal.monitoring.phase.'.(in_array($phase, $knownPhases, true) ? $phase : 'unknown')) }}</span>
    @endif
    @if($status !== $knownStatus || ($phase && ! in_array($phase, $knownPhases, true)))
        <details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><code>{{ $status }} {{ $phase }}</code></details>
    @endif
</div>

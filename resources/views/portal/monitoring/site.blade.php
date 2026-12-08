@extends('layouts.portal')
@inject('settingsReader', 'App\Modules\Monitoring\Services\MonitoringSettings')
@section('content')
<x-ui.scope message-view="portal.monitoring.ui-message">
@php
    $now = \App\Modules\Monitoring\Services\MonitoringTime::now();
    $primaryState = $primary ? $siteStates->get($primary->id) : null;
    $primaryStatus = $siteEligible && $primaryState ? \App\Modules\Monitoring\Services\MonitorHistory::availability($primaryState) : 'paused';
    $additional = $site->monitors->filter(fn($m) => $m->slot !== 'primary_http');
    $groups = ['http' => $additional->where('type', 'http'), 'heartbeat' => $additional->where('type', 'heartbeat')];
    $percent = fn($value) => $value === null ? __('portal.monitoring.site_overview.no_data') : number_format($value, 2, ',', ' ').'%';
    $today = $now->setTimezone('Europe/Kyiv')->startOfDay();
@endphp
<div class="monitoring-ui">
    <section class="adm-card adm-site-overview" aria-labelledby="site-overview-title">
        <header class="adm-card-header">
            <div><h1 id="site-overview-title">{{ $site->name }}</h1><span class="adm-monitor-meta adm-break-word">{{ $site->url }}</span></div>
            <x-ui.button :href="route('portal.monitoring.index')" variant="secondary" icon="arrow-left">{{ __('portal.monitoring.site_overview.back_sites') }}</x-ui.button>
        </header>
        <div class="adm-card-body">
            @if($siteEligible)
            <div class="adm-site-kpis">
                <x-ui.kpi-card :label="__('portal.monitoring.site_overview.primary_http')" value="" icon="globe2" :tone="$primaryStatus === 'up' ? 'success' : ($primaryStatus === 'down' ? 'danger' : 'neutral')">
                    <x-monitoring.status :status="$primaryStatus" :phase="$primaryState?->phase" />
                </x-ui.kpi-card>
                <x-ui.kpi-card label="SSL" value="" icon="shield-check" :note="__('portal.monitoring.site_overview.primary_http')">
                    @if($primary)@include('portal.monitoring.ssl-status', ['sslMonitor'=>$primary, 'sslSite'=>$site, 'sslState'=>$primaryState, 'sslCertificate'=>$currentCertificates->get($primary->id), 'sslNow'=>$now, 'sslSettings'=>$globalSettings])@else<x-ui.badge>{{ __('portal.monitoring.site_overview.no_data') }}</x-ui.badge>@endif
                </x-ui.kpi-card>
                @foreach([7,30] as $days)
                    @php($summary = \App\Modules\Monitoring\Services\MonitorHistory::summary(array_values(array_filter($rollups ?? [], fn($r) => $r['bucket_key'] >= $today->subDays($days-1)->toDateString()))))
                    <x-ui.kpi-card :label="__('portal.monitoring.statistics.uptime').' · '.__('portal.monitoring.statistics.period', ['days'=>$days])" :value="$percent($summary['uptime'])" icon="bar-chart" tone="info" :note="__('portal.monitoring.statistics.coverage').': '.$percent($summary['coverage'])" />
                @endforeach
                <x-ui.kpi-card :label="__('portal.monitoring.labels.latency')" :value="$primaryState?->response_ms === null ? __('portal.monitoring.site_overview.no_data') : __('portal.monitoring.units.milliseconds', ['value'=>$primaryState->response_ms])" icon="speedometer2" :note="__('portal.monitoring.site_overview.last_result')" />
                <x-ui.kpi-card :label="__('portal.monitoring.site_overview.active_incidents')" :value="$activeIncidents" icon="activity" :tone="$activeIncidents ? 'danger' : 'success'" :note="__('portal.monitoring.site_overview.all_checks')" />
            </div>
            <div class="adm-site-context">
                <div><span class="adm-monitor-meta">{{ __('portal.monitoring.labels.last_observed') }}</span><strong>{{ \App\Modules\Monitoring\Services\MonitoringTime::display($primaryState?->last_observed_at) }}</strong><span class="adm-monitor-meta">{{ __('portal.monitoring.site_overview.primary_http') }} · Europe/Kyiv</span></div>
                <div><span class="adm-monitor-meta">{{ __('portal.monitoring.site_overview.additional') }}</span><div class="adm-check-chips">@foreach($groups as $type=>$items)<x-ui.badge :tone="$items->where('enabled', true)->isNotEmpty() ? 'info' : 'neutral'">{{ $type === 'http' ? __('portal.monitoring.site_overview.additional_http') : strtoupper($type) }}: {{ $items->where('enabled', true)->count() }} / {{ $items->count() }}</x-ui.badge>@endforeach</div></div>
            </div>
            <p class="adm-field-help">{{ __('portal.monitoring.site_overview.separate_states') }}</p>
            <p class="adm-field-help"><strong>{{ __('portal.monitoring.site_overview.not_configured') }}:</strong>
                @php($missing = collect($groups)->filter(fn($items) => $items->isEmpty())->keys()->map(fn($type) => ($type === 'http' ? __('portal.monitoring.site_overview.additional_http') : __('portal.monitoring.types.'.$type))))
                @if(!$primary){{ __('portal.monitoring.site_overview.primary_http') }} · @endif
                {{ $missing->isEmpty() ? __('portal.monitoring.site_overview.none') : $missing->implode(', ') }}
                @if($primary && strtolower(parse_url($primary->config['url'] ?? $site->url, PHP_URL_SCHEME) ?? '') !== 'https') · {{ __('portal.monitoring.site_overview.ssl_not_configured') }}@endif
            </p>
            @else
                <x-ui.info-help :text="__('portal.monitoring.causes.site_ineligible')" />
            @endif
        </div>
    </section>

    <section id="site-checks" class="adm-card">
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.site_overview.checks') }}</h2>@if($siteEligible)@can('monitoring.write')<a href="#add-check">{{ __('portal.monitoring.site_overview.add') }}</a>@endcan @endif</header>
        <div class="adm-card-body">
            @foreach($site->monitors as $check)
                @php($checkState = $siteStates->get($check->id))
                <article class="adm-check-row">
                    <div><strong>{{ $check->slot === 'primary_http' ? __('portal.monitoring.site_overview.primary_http') : $check->name }}</strong><span class="adm-monitor-meta">{{ __('portal.monitoring.types.'.$check->type) }}</span><span class="adm-monitor-meta adm-break-word">{{ $check->type === 'http' ? ($check->config['url'] ?? $site->url) : __('portal.monitoring.site_overview.producer') }}</span></div>
                    <x-monitoring.status :status="$siteEligible && $check->enabled ? ($checkState ? \App\Modules\Monitoring\Services\MonitorHistory::availability($checkState) : 'unknown') : 'paused'" :phase="$siteEligible ? $checkState?->phase : null" />
                    <div class="adm-check-actions">@if($checkState?->active_incident_id)<a href="{{ route('portal.monitoring.show', $check) }}#history">{{ __('portal.monitoring.labels.incident') }} #{{ $checkState->active_incident_id }}</a>@endif<x-ui.button class="adm-button--small" variant="secondary" :href="route('portal.monitoring.show', $check)">{{ __('portal.monitoring.site_overview.details') }}</x-ui.button>@can('monitoring.write')<x-ui.button class="adm-button--small" variant="outline" :href="route('portal.monitoring.show', $check).'#settings'" icon="gear">{{ __('portal.monitoring.site_overview.configure') }}</x-ui.button>@endcan</div>
                </article>
                @if($siteEligible && $check->type === 'http' && strtolower(parse_url($check->config['url'] ?? $site->url, PHP_URL_SCHEME) ?? '') === 'https')
                    <div class="adm-check-row adm-check-ssl"><div><strong>SSL</strong><span class="adm-monitor-meta">{{ __('portal.monitoring.site_overview.ssl_with', ['name'=>$check->name]) }}</span></div>@include('portal.monitoring.ssl-status', ['sslMonitor'=>$check, 'sslSite'=>$site, 'sslState'=>$checkState, 'sslCertificate'=>$currentCertificates->get($check->id), 'sslNow'=>$now, 'sslSettings'=>$globalSettings])<a href="{{ route('portal.monitoring.show', $check) }}#ssl">{{ __('portal.monitoring.site_overview.details') }}</a></div>
                @endif
            @endforeach
            @if($siteEligible && collect($groups)->contains(fn($items) => $items->isEmpty()))
                <div class="adm-unconfigured-checks">
                    <h3>{{ __('portal.monitoring.site_overview.not_configured') }}</h3>
                    <div class="adm-unconfigured-grid">
                        @foreach($groups as $type=>$items)
                            @if($items->isEmpty())<article class="adm-unconfigured-card"><div><strong>{{ $type === 'http' ? __('portal.monitoring.site_overview.additional_http') : __('portal.monitoring.types.'.$type) }}</strong><x-ui.badge>{{ __('portal.monitoring.site_overview.not_configured') }}</x-ui.badge></div><p>{{ __('portal.monitoring.site_overview.setup_'.$type) }}</p></article>@endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
    @if($siteEligible)@include('portal.monitoring.create', ['forSite'=>$site])@endif
    @if($retired->isNotEmpty())
        <details class="adm-card">
            <summary class="adm-card-header">{{ __('portal.monitoring.types.archived') }}</summary>
            <ul class="adm-card-body">
                @foreach($retired as $check)<li><a href="{{ route('portal.monitoring.show', $check) }}#history">{{ $check->name }}</a></li>@endforeach
            </ul>
        </details>
    @endif
    @if($primary)
        <details class="adm-card adm-primary-details" @if($errors->any() && old('_monitor_edit')) open @endif>
            <summary class="adm-card-header">{{ __('portal.monitoring.site_overview.primary_details') }}</summary>
            <div class="adm-card-body">@include('portal.monitoring.detail', ['siteOverview'=>true])</div>
        </details>
    @endif
</div>
</x-ui.scope>
@endsection

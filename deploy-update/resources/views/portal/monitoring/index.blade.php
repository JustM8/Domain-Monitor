@extends('layouts.portal')
@section('content')
<x-ui.scope message-view="portal.monitoring.ui-message">
<div class="monitoring-ui">
    <x-ui.page-header :title="__('portal.monitoring.title')" :subtitle="__('portal.monitoring.subtitle')"><x-slot:actions><x-ui.button :href="route('portal.monitoring.settings')" variant="secondary" icon="gear">{{ __('portal.monitoring.actions.settings') }}</x-ui.button></x-slot:actions></x-ui.page-header>
    <details class="adm-card">
        <summary class="adm-card-header">{{ __('portal.monitoring.site_overview.global_counters') }} · {{ $totals['total'] }}</summary>
        <div class="adm-card-body">
    <div class="adm-kpi-grid">
        @foreach(['total' => ['collection','neutral'], 'up' => ['check-circle','success'], 'down' => ['exclamation-circle','danger'], 'unknown' => ['question-circle','neutral'], 'planned' => ['pause-circle','info'], 'incidents' => ['activity','danger'], 'heartbeat_misses' => ['clock-history','warning'], 'ssl_warnings' => ['shield-exclamation','warning']] as $key => [$icon, $tone])
            <x-ui.kpi-card :label="__('portal.monitoring.labels.'.$key)" :value="$key === 'incidents' ? $incidents : ($key === 'ssl_warnings' ? $sslWarnings : $totals[$key])" :icon="$icon" :tone="$tone" :help="match ($key) { 'ssl_warnings' => __('portal.monitoring.help.ssl_kpi'), 'heartbeat_misses' => __('portal.monitoring.help.heartbeat_kpi'), 'unknown' => __('portal.monitoring.help.overview'), default => null }" />
        @endforeach
    </div>
    <x-ui.info-help :text="__('portal.monitoring.help.overview')" />
        </div>
    </details>
    <div class="adm-run-summary">
        <span><strong>{{ __('portal.monitoring.labels.last_run') }}:</strong> {{ $lastRun ? \App\Modules\Monitoring\Services\MonitoringTime::display($lastRun->started_at) : __('portal.monitoring.labels.no_run') }}</span>
        @if($lastRun)@php
            $runStatus = in_array($lastRun->status, ['running','completed','failed','interrupted'], true) ? $lastRun->status : 'unknown';
        @endphp<x-ui.badge :tone="$runStatus === 'failed' ? 'danger' : ($runStatus === 'completed' ? 'success' : 'neutral')">{{ __('portal.monitoring.run_status.'.$runStatus) }}</x-ui.badge>@endif
        <x-ui.info-tooltip :text="__('portal.monitoring.help.run')" />
        <span class="adm-monitor-meta">{{ __('portal.monitoring.labels.kyiv') }}</span>
        @if(! empty($lastRun?->http_metrics))
            @php
                $httpMetrics = json_decode($lastRun->http_metrics, true);
            @endphp
            <details class="adm-technical-details">
                <summary>{{ __('monitoring_http.network_detail') }}</summary>
                <dl class="adm-facts">
                    @foreach(__('monitoring_http.metrics') as $metric => $label)
                        <div><dt>{{ $label }}</dt><dd>{{ $httpMetrics[$metric] ?? '—' }}</dd></div>
                    @endforeach
                </dl>
            </details>
        @endif
        @if($lastRun)<details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><dl class="adm-facts"><div><dt>{{ __('portal.monitoring.labels.finished') }}</dt><dd>{{ \App\Modules\Monitoring\Services\MonitoringTime::display($lastRun->finished_at) }}</dd></div><div><dt>{{ __('portal.monitoring.labels.checked') }}</dt><dd>{{ $lastRun->checked }}</dd></div></dl>@if($runStatus === 'unknown' || $lastRun->error)<code>{{ $lastRun->status }} {{ $lastRun->error }}</code>@endif</details>@endif
    </div>
    <section class="adm-card">
        <form data-ui-form method="GET" action="{{ route('portal.monitoring.index') }}" class="adm-filter-toolbar">
            <div class="adm-field"><label for="monitor-search">{{ __('portal.monitoring.labels.search') }}</label><input id="monitor-search" class="form-control" name="search" maxlength="255" placeholder="{{ __('portal.monitoring.labels.search_placeholder') }}" value="{{ request('search') }}"></div>
            <div class="adm-field"><label for="monitor-type-filter">{{ __('portal.monitoring.labels.type') }}</label><select id="monitor-type-filter" class="form-select" name="type"><option value="">{{ __('portal.monitoring.labels.all_types') }}</option>@foreach(['http','heartbeat'] as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ __('portal.monitoring.types.'.$type) }}</option>@endforeach</select></div>
            <div class="adm-form-actions"><x-ui.button type="submit" icon="funnel">{{ __('portal.monitoring.actions.filter') }}</x-ui.button><x-ui.button :href="route('portal.monitoring.index')" variant="secondary">{{ __('portal.monitoring.actions.reset') }}</x-ui.button></div>
        </form>
        <p class="adm-field-help adm-card-body">{{ __('portal.monitoring.site_overview.list_help') }}</p>
        @if($siteRows->isEmpty())
            <x-ui.empty-state :title="__('portal.monitoring.empty.monitors')" :description="__('portal.monitoring.empty.monitors_description')" icon="search" />
        @else
            <div class="adm-site-list" role="list">
                <div class="adm-site-head" aria-hidden="true"><span>{{ __('portal.monitoring.labels.site') }}</span><span>{{ __('portal.monitoring.site_overview.primary_http') }}</span><span>{{ __('portal.monitoring.site_overview.active_checks') }}</span><span>{{ __('portal.monitoring.labels.last_observed') }}</span><span>{{ __('portal.monitoring.site_overview.actions') }}</span></div>
                @foreach($siteRows as $site)
                    @php
                        $primary = $site->monitors->firstWhere('slot', 'primary_http');
                        $s = $primary ? $states->get($primary->id) : null;
                        $status = $primary && $s ? ($primary->enabled ? \App\Modules\Monitoring\Services\MonitorHistory::availability($s) : 'paused') : 'unknown';
                    @endphp
                    <article class="adm-site-row" role="listitem" data-monitoring-site="{{ $site->id }}">
                        <div class="adm-monitor-title"><a class="adm-monitor-name" href="{{ route('portal.monitoring.site', $site) }}">{{ $site->name }}</a><span class="adm-monitor-meta adm-break-word">{{ $site->url }}</span></div>
                        <div class="adm-site-cell" data-label="{{ __('portal.monitoring.site_overview.primary_http') }}">
                            <x-monitoring.status :status="$status" :phase="$s?->phase" />
                            @if($s?->error_kind && in_array($status, ['down','unknown'], true))
                                <span class="adm-monitor-meta">{{ \App\Modules\Monitoring\Services\MonitorRunner::reason($s->error_kind) }}</span>
                            @endif
                        </div>
                        <div class="adm-site-cell" data-label="{{ __('portal.monitoring.site_overview.active_checks') }}"><span class="adm-check-count">{{ $site->monitors->where('enabled', true)->count() }} / {{ $site->monitors->count() }} {{ __('portal.monitoring.site_overview.enabled_count') }}</span></div>
                        <div class="adm-site-cell" data-label="{{ __('portal.monitoring.labels.last_observed') }}">{{ \App\Modules\Monitoring\Services\MonitoringTime::display($s?->last_observed_at) }}</div>
                        <div class="adm-check-actions"><x-ui.button class="adm-button--small" variant="secondary" :href="route('portal.monitoring.site', $site)">{{ __('portal.monitoring.site_overview.overview') }}</x-ui.button><a href="{{ route('portal.monitoring.site', $site) }}#site-checks">{{ __('portal.monitoring.site_overview.checks') }}</a></div>
                        <details class="adm-site-check-names"><summary>{{ __('portal.monitoring.site_overview.checks') }}</summary>@foreach($site->monitors as $m)<div><a href="{{ route('portal.monitoring.show', $m) }}">{{ $m->name }}</a> <x-monitoring.status :status="$m->enabled && $states->get($m->id) ? \App\Modules\Monitoring\Services\MonitorHistory::availability($states->get($m->id)) : ($m->enabled ? 'unknown' : 'paused')" /></div>@endforeach</details>
                    </article>
                @endforeach
            </div>
            <x-ui.pagination :paginator="$siteRows" />
        @endif
    </section>
    @include('portal.monitoring.create')
    @include('portal.monitoring.help')
</div>
</x-ui.scope>
@endsection

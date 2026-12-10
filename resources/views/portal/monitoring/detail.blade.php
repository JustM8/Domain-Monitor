@php
    $globalSettings = $settingsReader->get();
    $effective = $settingsReader->effective($monitor);
    $c = $monitor->config ?? [];
    $supported = in_array($monitor->type, \App\Modules\Monitoring\Services\MonitoringEligibility::TYPES, true);
    $typeLabel = $supported ? $monitor->type : 'archived';
    $httpContext = json_decode($state->http_context ?? 'null', true);
    $status = $monitorActive ? \App\Modules\Monitoring\Services\MonitorHistory::availability($state) : 'paused';
    $now = \App\Modules\Monitoring\Services\MonitoringTime::now();
    $today = $now->setTimezone('Europe/Kyiv')->startOfDay();
    $displayTime = fn($time) => \App\Modules\Monitoring\Services\MonitoringTime::display($time, $zone);
    $percent = fn($value) => $value === null ? __('portal.monitoring.labels.no_data') : number_format($value, 2, ',', ' ').'%';
    $duration = function ($seconds) {
        $seconds = max(0, (int) $seconds);
        return __('portal.monitoring.units.duration', ['hours' => intdiv($seconds,3600), 'minutes' => intdiv($seconds % 3600,60), 'seconds' => $seconds % 60]);
    };
    $rollupsByDate = collect($rollups)->keyBy('bucket_key');
    $dailyRows = [];
    for ($offset = 29; $offset >= 0; $offset--) {
        $date = $today->subDays($offset);
        $key = $date->toDateString();
        $dailyRows[] = ['date' => $key, 'label' => $date->format('d.m'), 'row' => $rollupsByDate->get($key)];
    }
    $chartRows = array_map(fn($entry) => ['date' => $entry['date'], 'label' => $entry['label'], 'uptime' => isset($entry['row']) ? $entry['row']['uptime'] : null, 'coverage' => isset($entry['row']) ? $entry['row']['coverage'] : null], $dailyRows);
    $chartPayload = ['rows' => $chartRows, 'labels' => ['uptime' => __('portal.monitoring.statistics.uptime'), 'coverage' => __('portal.monitoring.statistics.coverage'), 'noData' => __('portal.monitoring.labels.no_data')]];
    $knownCloseReasons = ['recovered','planned','paused','configuration_changed','settings_changed','target_changed','deleted','resumed','site_ineligible','tcp_retired'];
    if ($certificate) {
        $savedExpiry = \App\Modules\Monitoring\Services\MonitoringTime::parse($certificate->not_after);
        [$expiryLabel, $expiryTone] = $savedExpiry <= $now ? ['ssl_saved_expired', 'danger']
            : ($savedExpiry <= $now->addDays($globalSettings->ssl_critical_days) ? ['ssl_saved_critical', 'danger']
            : ($savedExpiry <= $now->addDays($globalSettings->ssl_warning_days) ? ['ssl_saved_warning', 'warning'] : ['ssl_saved_outside', 'neutral']));
    }
@endphp
    <nav class="adm-section-nav" aria-label="{{ __('portal.monitoring.title') }}">@foreach($supported ? ['current','target','statistics','history','ssl','settings'] : ['current','target','statistics','history'] as $section)<a href="#{{ $section }}">{{ __('portal.monitoring.sections.'.$section) }}</a>@endforeach</nav>
    <p class="adm-monitor-meta">{{ __('portal.monitoring.labels.kyiv') }}</p>
    @include('portal.monitoring.manual-report')

    <section id="current" class="adm-card">
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.current') }}</h2><x-monitoring.status :status="$status" :phase="$monitorActive ? $state->phase : null" /></header>
        <div class="adm-card-body">
            <x-ui.info-help :text="__('portal.monitoring.help.'.$status)" />
            @if(in_array($state->phase, ['confirming_failure','confirming_recovery'], true))<x-ui.info-help :text="__('portal.monitoring.help.'.$state->phase)" />@endif
            <dl class="adm-facts">
                <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.last_observed') }} <x-ui.info-tooltip :text="__('portal.monitoring.help.observation')" /></dt><dd>{{ $displayTime($state->last_observed_at) }}</dd></div>
                <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.next_due') }} <x-ui.info-tooltip :text="__('portal.monitoring.help.schedule')" /></dt><dd>{{ $displayTime($state->next_due_at) }}</dd></div>
                <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.valid_until') }} <x-ui.info-tooltip :text="__('portal.monitoring.help.freshness')" /></dt><dd>{{ $displayTime($state->valid_until) }}</dd></div>
                <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.incident') }}</dt><dd>@if($state->active_incident_id)<a href="#history">#{{ $state->active_incident_id }}</a>@else — @endif</dd></div>
                @if($monitor->type !== 'heartbeat')
                    @if($monitor->type === 'http')<div class="adm-fact"><dt>{{ __('portal.monitoring.labels.http_status') }}</dt><dd>{{ $state->http_status ?? '—' }}</dd></div>@endif
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.latency') }}</dt><dd>{{ $state->response_ms === null ? '—' : __('portal.monitoring.units.milliseconds', ['value' => $state->response_ms]) }}</dd></div>
                    @if($state->error_kind)<div class="adm-fact"><dt>{{ __('portal.monitoring.labels.cause') }}</dt><dd>{{ \App\Modules\Monitoring\Services\MonitorRunner::reason($state->error_kind) }}</dd></div>@endif
                @else
                    @foreach(['last_ping_at'=>'last_ping','next_expected_at'=>'next_expected','deadline_at'=>'deadline','last_evaluated_at'=>'last_evaluated'] as $property=>$label)<div class="adm-fact"><dt>{{ __('portal.monitoring.labels.'.$label) }}</dt><dd>{{ $displayTime($state->$property) }}</dd></div>@endforeach
                @endif
            </dl>
            @if($httpContext && $monitorActive)<x-monitoring.evidence :data="['http_context' => $httpContext]" />@endif
            @if($monitorActive && ! empty($state->http_deferred_until) && \App\Modules\Monitoring\Services\MonitoringTime::parse($state->http_deferred_until)->gt($now))
                <p>{{ __('monitoring_http.manual_deferred', ['reason' => __('monitoring_http.reasons.'.$state->http_defer_reason), 'time' => $displayTime($state->http_deferred_until)]) }}</p>
            @endif
            @if($manualAvailable)
                <x-ui.info-help :text="__('portal.monitoring.help.manual')" />
                <form data-ui-form method="POST" action="{{ route('portal.monitoring.check', $monitor) }}" class="adm-form-actions">@csrf<x-ui.button type="submit" variant="secondary" icon="activity">{{ __('portal.monitoring.actions.manual') }}</x-ui.button></form>
            @endif
        </div>
    </section>

    <section id="target" class="adm-card">
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.target') }}</h2><x-ui.badge tone="info">{{ __('portal.monitoring.types.'.$typeLabel) }}</x-ui.badge></header>
        <div class="adm-card-body">
            @if($supported)<x-ui.info-help :text="__('portal.monitoring.help.'.$monitor->type)" />@endif
            <dl class="adm-facts">
                <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.site') }}</dt><dd>{{ $monitor->site->name }}</dd></div>
                <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.name') }}</dt><dd>{{ $monitor->name }}<span class="adm-monitor-meta">{{ __('portal.monitoring.labels.'.($monitor->slot === 'primary_http' ? 'primary' : 'additional')) }}</span></dd></div>
                @if($monitor->type === 'http')
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.'.(empty($c['url']) ? 'site_url' : 'http_url')) }}</dt><dd class="adm-break-word">{{ $c['url'] ?? $monitor->site->url }}</dd></div>
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.http_statuses') }} <x-ui.info-tooltip :text="__('portal.monitoring.help.statuses')" /></dt><dd>{{ ! empty($c['status_codes']) ? implode(', ', $c['status_codes']) : '2xx' }}</dd></div>
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.http_content') }}</dt><dd>{{ $c['content'] ?? '—' }}</dd></div>
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.follow_site') }}</dt><dd>{{ __('portal.monitoring.labels.'.(($c['respect_site_control'] ?? false) ? 'on' : 'off')) }}</dd></div>
                @elseif($monitor->type === 'heartbeat')
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.expected_interval') }}</dt><dd>{{ __('portal.monitoring.units.seconds', ['value'=>$c['expected_interval_seconds']]) }}</dd></div>
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.grace') }}</dt><dd>{{ __('portal.monitoring.units.seconds', ['value'=>$c['grace_seconds']]) }}</dd></div>
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.job_run_id') }}</dt><dd>{{ $state->last_job_run_id ?? '—' }}</dd></div>
                @endif
                @if($monitor->type === 'http')
                    @foreach(['interval'=>'custom_interval_seconds','timeout'=>'timeout_seconds','failures'=>'failure_threshold','recoveries'=>'recovery_threshold'] as $setting=>$override)
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.'.$setting) }}</dt><dd>{{ in_array($setting,['interval','timeout'],true) ? __('portal.monitoring.units.seconds',['value'=>$effective[$setting]]) : $effective[$setting] }}<span class="adm-monitor-meta">{{ __('portal.monitoring.labels.'.($monitor->$override === null ? 'global' : 'individual')) }}</span></dd></div>
                    @endforeach
                    <div class="adm-fact"><dt>{{ __('portal.monitoring.labels.retry') }} <x-ui.info-tooltip :text="__('portal.monitoring.help.retry')" /></dt><dd>{{ __('portal.monitoring.units.seconds',['value'=>$effective['retry']]) }}<span class="adm-monitor-meta">{{ __('portal.monitoring.labels.global') }}</span></dd></div>
                @endif
            </dl>
            @if($monitor->type === 'http')<x-ui.info-help :text="__('portal.monitoring.help.interval')" />@endif
        </div>
    </section>

    <section id="statistics" class="adm-card" data-monitoring-statistics>
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.statistics') }}</h2><div class="adm-tabs" role="tablist" aria-label="{{ __('portal.monitoring.sections.statistics') }}">@foreach([7,30] as $days)<button type="button" class="adm-tab" role="tab" id="stats-tab-{{ $days }}" aria-controls="stats-panel-{{ $days }}" aria-selected="{{ $days === 30 ? 'true' : 'false' }}" tabindex="{{ $days === 30 ? '0' : '-1' }}" data-monitoring-days="{{ $days }}">{{ __('portal.monitoring.statistics.period',['days'=>$days]) }}</button>@endforeach</div></header>
        <div class="adm-card-body">
            <x-ui.info-help :text="__('portal.monitoring.help.uptime').' '.__('portal.monitoring.help.coverage')" />
            @foreach([7,30] as $days)
                @php($summary = \App\Modules\Monitoring\Services\MonitorHistory::summary(array_values(array_filter($rollups, fn($r) => $r['bucket_key'] >= $today->subDays($days-1)->toDateString()))))
                <div id="stats-panel-{{ $days }}" role="tabpanel" aria-labelledby="stats-tab-{{ $days }}" data-monitoring-panel="{{ $days }}" @if($days !== 30) hidden @endif>
                    <div class="adm-stat-grid">
                        @unless($siteOverview ?? false)
                        <x-ui.kpi-card :label="__('portal.monitoring.statistics.uptime')" :value="$percent($summary['uptime'])" tone="success" :help="__('portal.monitoring.help.uptime')" />
                        <x-ui.kpi-card :label="__('portal.monitoring.statistics.coverage')" :value="$percent($summary['coverage'])" tone="info" :help="__('portal.monitoring.help.coverage')" />
                        @endunless
                        <x-ui.kpi-card :label="__('portal.monitoring.statistics.downtime')" :value="$summary['expected_us'] ? $duration($summary['down_us']/1000000) : __('portal.monitoring.labels.no_data')" tone="danger" :help="__('portal.monitoring.help.incident')" />
                        <x-ui.kpi-card :label="__('portal.monitoring.statistics.p95')" :value="$summary['p95'] === null ? __('portal.monitoring.labels.no_data') : ($summary['p95'] === 'overflow' ? __('portal.monitoring.units.overflow') : __('portal.monitoring.units.milliseconds',['value'=>$summary['p95']]))" :help="__('portal.monitoring.help.p95')" />
                    </div>
                    <p class="adm-monitor-meta">{{ __('portal.monitoring.statistics.average') }}: {{ $summary['sample_count'] ? __('portal.monitoring.units.milliseconds',['value'=>round($summary['latency_sum']/$summary['sample_count'])]) : __('portal.monitoring.labels.no_data') }} <x-ui.info-tooltip :text="__('portal.monitoring.help.latency')" /></p>
                </div>
            @endforeach
            @if(count($rollups))
                <figure class="adm-chart"><figcaption>{{ __('portal.monitoring.statistics.chart') }}</figcaption><p data-monitoring-chart-empty hidden>{{ __('portal.monitoring.statistics.no_chart') }}</p><div class="adm-chart-wrap"><canvas data-monitoring-chart role="img" aria-label="{{ __('portal.monitoring.statistics.chart_description') }}"></canvas></div><p class="adm-chart-caption">{{ __('portal.monitoring.help.calendar') }}</p></figure>
                <script type="application/json" data-monitoring-chart-data>@json($chartPayload)</script>
                <details class="adm-daily-details"><summary>{{ __('portal.monitoring.statistics.table') }}</summary><div class="adm-table-wrap"><table class="adm-table"><caption>{{ __('portal.monitoring.statistics.table') }} · {{ __('portal.monitoring.labels.kyiv') }}</caption><thead><tr>@foreach(['day','up_time','down_time','unknown_time','planned_time','uptime','coverage','average'] as $column)<th scope="col">{{ __('portal.monitoring.statistics.'.$column) }}</th>@endforeach</tr></thead><tbody>
                    @foreach($dailyRows as $entry)@php($r = $entry['row'])<tr data-monitoring-day="{{ $entry['date'] }}"><th scope="row">{{ \Carbon\CarbonImmutable::parse($entry['date'], 'Europe/Kyiv')->format('d.m.Y') }}</th>@foreach(['up_us','down_us','unknown_us','planned_us'] as $key)<td>{{ $r ? number_format($r[$key]/1000000, 0, ',', ' ') : '—' }}</td>@endforeach<td>{{ $r ? $percent($r['uptime']) : '—' }}</td><td>{{ $r ? $percent($r['coverage']) : '—' }}</td><td>{{ $r && $r['sample_count'] ? __('portal.monitoring.units.milliseconds',['value'=>round($r['latency_sum']/$r['sample_count'])]) : '—' }}</td></tr>@endforeach
                </tbody></table></div></details>
            @else
                <x-ui.empty-state :title="__('portal.monitoring.empty.statistics')" :description="__('portal.monitoring.empty.statistics_description')" icon="bar-chart" />
            @endif
            <p class="adm-field-help">{{ __('portal.monitoring.history.watermark',['time'=>$displayTime($state->detail_available_from)]) }}</p>
        </div>
    </section>

    <section id="history" class="adm-card">
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.history') }}</h2></header><div class="adm-card-body">
            <h3>{{ __('portal.monitoring.history.incidents') }}</h3><x-ui.info-help :text="__('portal.monitoring.help.incident').' '.__('portal.monitoring.help.closure')" />
            @if($incidents->isEmpty())<x-ui.empty-state :title="__('portal.monitoring.empty.incidents')" :description="__('portal.monitoring.empty.incidents_description')" icon="check-circle" />
            @else
                <div class="adm-table-wrap"><table class="adm-table"><thead><tr><th scope="col">{{ __('portal.monitoring.labels.incident') }}</th><th scope="col">{{ __('portal.monitoring.history.started') }} / {{ __('portal.monitoring.history.detected') }}</th><th scope="col">{{ __('portal.monitoring.history.closed') }}</th><th scope="col">{{ __('portal.monitoring.history.duration') }}</th><th scope="col">{{ __('portal.monitoring.labels.cause') }}</th></tr></thead><tbody>
                @foreach($incidents as $i)
                    @php($incidentSeconds = \App\Modules\Monitoring\Services\MonitoringTime::parse($i->started_at)->diffInSeconds($i->closed_at ? \App\Modules\Monitoring\Services\MonitoringTime::parse($i->closed_at) : $now))
                    <tr><th scope="row">#{{ $i->id }}</th><td>{{ $displayTime($i->started_at) }}<span class="adm-monitor-meta">{{ $displayTime($i->detected_at) }}</span></td><td>@if($i->closed_at){{ $displayTime($i->closed_at) }}<span class="adm-monitor-meta">{{ __('portal.monitoring.close_reasons.'.(in_array($i->close_reason,$knownCloseReasons,true) ? $i->close_reason : 'unknown')) }}</span>@if($i->recovered_at)<span class="adm-monitor-meta">{{ __('portal.monitoring.history.recovered') }}: {{ $displayTime($i->recovered_at) }}</span>@endif @else<x-ui.badge tone="danger">{{ __('portal.monitoring.history.active') }}</x-ui.badge>@endif</td><td>{{ $duration($incidentSeconds) }}</td><td>{{ \App\Modules\Monitoring\Services\MonitorRunner::reason($i->cause) }}<x-monitoring.evidence :data="$i->evidence" />@if(! \Illuminate\Support\Facades\Lang::has('portal.monitoring.causes.'.$i->cause) || ($i->close_reason && !in_array($i->close_reason,$knownCloseReasons,true)))<details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><code>{{ $i->cause }} {{ $i->close_reason }}</code></details>@endif</td></tr>
                @endforeach
                </tbody></table></div>
            @endif
            <h3>{{ __('portal.monitoring.history.diagnostics') }}</h3><x-ui.info-help :text="__('portal.monitoring.help.diagnostics')" />
            <p class="adm-monitor-meta">{{ __('portal.monitoring.history.suppressed',['count'=>$state->diagnostics_suppressed]) }}</p>
            @if($diagnostics->isEmpty())<x-ui.empty-state :title="__('portal.monitoring.empty.diagnostics')" :description="__('portal.monitoring.empty.diagnostics_description')" icon="clipboard-data" />
            @else
                <div class="adm-table-wrap"><table class="adm-table"><thead><tr><th scope="col">{{ __('portal.monitoring.history.recorded') }}</th><th scope="col">{{ __('portal.monitoring.history.kind') }}</th><th scope="col">{{ __('portal.monitoring.history.evidence') }}</th></tr></thead><tbody>@foreach($diagnostics as $d)<tr><td>{{ $displayTime($d->recorded_at) }}</td><td>{{ __('portal.monitoring.diagnostics.'.(in_array($d->kind,['manual','failed','success'],true) ? $d->kind : 'unknown')) }}@if(!in_array($d->kind,['manual','failed','success'],true))<details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><code>{{ $d->kind }}</code></details>@endif</td><td><x-monitoring.evidence :data="$d->evidence" /></td></tr>@endforeach</tbody></table></div>
            @endif
        </div>
    </section>

    @if($supported)
    <section id="ssl" class="adm-card">
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.ssl') }}</h2></header><div class="adm-card-body">
            <x-ui.info-help :text="__('portal.monitoring.help.ssl')" />
            @if($certificate)
                <p>{{ __('portal.monitoring.labels.ssl_saved_assessment') }}: <x-ui.badge :tone="$expiryTone">{{ __('portal.monitoring.labels.'.$expiryLabel) }}</x-ui.badge></p>
                <x-ui.info-help :text="__('portal.monitoring.help.ssl_saved_assessment')" />
                <dl class="adm-facts"><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.ssl_expires') }}</dt><dd>{{ $displayTime($certificate->not_after) }}</dd></div><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.ssl_verified') }}</dt><dd>{{ $displayTime($certificate->verified_at) }}</dd></div><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.ssl_error') }}</dt><dd>{{ $certificate->last_error ? \App\Modules\Monitoring\Services\MonitorRunner::reason($certificate->last_error) : '—' }}</dd></div></dl>
                <details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><dl><dt>{{ __('portal.monitoring.labels.ssl_fingerprint') }}</dt><dd><code>{{ $certificate->fingerprint }}</code></dd>@if($certificate->last_error)<dt>{{ __('portal.monitoring.labels.ssl_error') }}</dt><dd><code>{{ $certificate->last_error }}</code></dd>@endif</dl></details>
            @else<x-ui.empty-state :title="__('portal.monitoring.empty.ssl')" :description="__('portal.monitoring.empty.ssl_description')" icon="shield" />@endif
            <dl class="adm-facts"><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.ssl_warning_threshold') }}</dt><dd>{{ __('portal.monitoring.units.days',['value'=>$globalSettings->ssl_warning_days]) }}</dd></div><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.ssl_critical_threshold') }}</dt><dd>{{ __('portal.monitoring.units.days',['value'=>$globalSettings->ssl_critical_days]) }}</dd></div><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.ssl_renewal') }}</dt><dd>{{ __('portal.monitoring.labels.'.($globalSettings->ssl_renewal_enabled ? 'on' : 'off')) }}</dd></div></dl>
            <x-ui.info-help :text="__('portal.monitoring.help.ssl_renewal')" />
        </div>
    </section>

    <section id="settings" class="adm-card">
        <header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.settings') }}</h2></header><div class="adm-card-body">
            @can('monitoring.write')
                <x-ui.info-help :text="__('portal.monitoring.help.configuration')" />
                <form data-ui-form method="POST" action="{{ route('portal.monitoring.update', $monitor) }}">@csrf @method('PUT')<input type="hidden" name="_monitor_edit" value="1">@include('portal.monitoring.fields')<div class="adm-form-actions"><x-ui.button type="submit" icon="check-lg">{{ __('portal.monitoring.actions.save') }}</x-ui.button></div></form>
                @if($monitor->type === 'heartbeat')
                    <hr><h3>{{ __('portal.monitoring.labels.credential') }}</h3><x-ui.info-help :text="__('portal.monitoring.help.credentials')" />
                    <dl class="adm-facts"><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.endpoint') }}</dt><dd><code>HTTPS POST {{ url('/api/monitoring/heartbeat') }}</code></dd></div></dl>
                    <details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><pre>Authorization: Bearer PUBLIC_ID.SECRET
{"job_run_id":"JOB_RUN_ID"}</pre></details>
                    @if(session('heartbeatCredential'))<div class="adm-credential"><strong>{{ __('portal.monitoring.labels.credential') }}</strong><pre class="adm-secret">{{ session('heartbeatCredential') }}</pre></div>@endif
                    <form data-ui-form method="POST" action="{{ route('portal.monitoring.credential', $monitor) }}" data-ui-confirm data-confirm-title="{{ __('portal.monitoring.labels.credential') }}" data-confirm-message="{{ __('portal.monitoring.help.credentials') }}">@csrf<div class="adm-field"><label for="heartbeat-overlap">{{ __('portal.monitoring.labels.overlap') }}</label><input id="heartbeat-overlap" class="form-control" type="number" name="overlap_seconds" value="{{ old('overlap_seconds',0) }}" min="0" max="3600"><x-ui.field-error name="overlap_seconds" /></div><div class="adm-form-actions"><x-ui.button type="submit" icon="key">{{ __('portal.monitoring.actions.issue') }}</x-ui.button><x-ui.button type="submit" variant="danger" name="revoke" value="1" icon="x-circle">{{ __('portal.monitoring.actions.revoke') }}</x-ui.button></div></form>
                @endif
            @else
                <dl class="adm-facts"><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.enabled') }}</dt><dd>{{ __('portal.monitoring.labels.'.($monitor->enabled ? 'on' : 'off')) }}</dd></div><div class="adm-fact"><dt>{{ __('portal.monitoring.labels.recipients') }}</dt><dd>{{ __('portal.monitoring.recipients.'.$monitor->recipient_mode) }}</dd></div></dl>
                <x-ui.info-help :text="__('portal.monitoring.help.configuration')" />
            @endcan
        </div>
    </section>
    @endif

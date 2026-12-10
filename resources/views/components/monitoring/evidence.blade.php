@props(['data' => null])
@php
    $evidence = is_array($data) ? $data : (is_string($data) ? json_decode($data, true) : []);
    $evidence = is_array($evidence) ? $evidence : [];
    $hasKnown = array_intersect(['up', 'error_kind', 'http_status', 'response_ms', 'first', 'confirmation', 'http_context'], array_keys($evidence));
@endphp
@if(array_key_exists('first', $evidence) || array_key_exists('confirmation', $evidence))
    @foreach(['first', 'confirmation', 'latest'] as $part)
        @if(isset($evidence[$part]))<div class="adm-evidence-part"><strong>{{ __('portal.monitoring.history.'.$part) }}</strong><x-monitoring.evidence :data="$evidence[$part]" /></div>@endif
    @endforeach
@else
    <dl class="adm-evidence-grid">
        @if(array_key_exists('up', $evidence))<div><dt>{{ __('portal.monitoring.history.evidence') }}</dt><dd>{{ __('portal.monitoring.diagnostics.'.(($evidence['unknown'] ?? false) ? 'unknown' : ($evidence['up'] ? 'up' : 'down'))) }}</dd></div>@endif
        @if(! empty($evidence['error_kind']) && $evidence['error_kind'] !== 'probe_deferred')<div><dt>{{ __('portal.monitoring.labels.cause') }}</dt><dd>{{ \App\Modules\Monitoring\Services\MonitorRunner::reason($evidence['error_kind']) }}</dd></div>@endif
        @if(isset($evidence['http_status']))<div><dt>{{ __('portal.monitoring.labels.http_status') }}</dt><dd>{{ $evidence['http_status'] }}</dd></div>@endif
        @if(isset($evidence['response_ms']))<div><dt>{{ __('portal.monitoring.labels.latency') }}</dt><dd>{{ __('portal.monitoring.units.milliseconds', ['value' => $evidence['response_ms']]) }}</dd></div>@endif
        @foreach(['requested_url', 'final_url', 'redirect_count'] as $field)
            @if(isset($evidence['http_context'][$field]))<div><dt>{{ __('portal.monitoring.labels.'.$field) }}</dt><dd class="adm-break-word">{{ $evidence['http_context'][$field] }}</dd></div>@endif
        @endforeach
        @if(isset($evidence['http_context']['source']))<div><dt>{{ __('monitoring_http.source') }}</dt><dd>{{ __('monitoring_http.sources.'.$evidence['http_context']['source']) }}</dd></div>@endif
        @if(isset($evidence['http_context']['retry_after_until_utc']))<div><dt>{{ __('monitoring_http.retry_after_until_utc') }}</dt><dd>{{ \App\Modules\Monitoring\Services\MonitoringTime::display($evidence['http_context']['retry_after_until_utc']) }}</dd></div>@endif
        @foreach(['retry_after_seconds', 'backoff_seconds'] as $field)
            @if(isset($evidence['http_context'][$field]))<div><dt>{{ __('monitoring_http.'.$field) }}</dt><dd>{{ $evidence['http_context'][$field] }}</dd></div>@endif
        @endforeach
        @if(! $hasKnown)<div><dt>{{ __('portal.monitoring.history.evidence') }}</dt><dd>{{ __('portal.monitoring.labels.unavailable') }}</dd></div>@endif
    </dl>
    @php
        $context = $evidence['http_context'] ?? [];
    @endphp
    @if(isset($context['deferral']))
        <p>{{ __('monitoring_http.manual_deferred', ['reason' => __('monitoring_http.reasons.'.$context['deferral']['reason']), 'time' => \App\Modules\Monitoring\Services\MonitoringTime::display($context['deferral']['until_utc'])]) }} {{ __('monitoring_http.deferred_seconds', ['seconds' => $context['deferral']['seconds']]) }}</p>
    @endif
    @if(isset($context['network_detail']) && \Illuminate\Support\Facades\Lang::has('monitoring_http.reasons.'.$context['network_detail']))
        <p>{{ __('monitoring_http.reasons.'.$context['network_detail']) }}</p>
    @endif
    @if(! empty($context['network']))
        <details class="adm-technical-details">
            <summary>{{ __('monitoring_http.network_detail') }}</summary>
            @foreach($context['network'] as $hop)
                <p class="adm-break-word">{{ $hop['origin'] ?? '—' }}</p>
                <dl class="adm-evidence-grid">
                    @foreach(__('monitoring_http.network_fields') as $field => $label)
                        @if(isset($hop[$field]))<div><dt>{{ $label }}</dt><dd>{{ $hop[$field] }}</dd></div>@endif
                    @endforeach
                </dl>
            @endforeach
        </details>
    @endif
@endif
<details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><pre>{{ is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></details>

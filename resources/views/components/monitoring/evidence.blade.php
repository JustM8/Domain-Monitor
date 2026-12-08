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
        @if(! empty($evidence['error_kind']))<div><dt>{{ __('portal.monitoring.labels.cause') }}</dt><dd>{{ \App\Modules\Monitoring\Services\MonitorRunner::reason($evidence['error_kind']) }}</dd></div>@endif
        @if(isset($evidence['http_status']))<div><dt>{{ __('portal.monitoring.labels.http_status') }}</dt><dd>{{ $evidence['http_status'] }}</dd></div>@endif
        @if(isset($evidence['response_ms']))<div><dt>{{ __('portal.monitoring.labels.latency') }}</dt><dd>{{ __('portal.monitoring.units.milliseconds', ['value' => $evidence['response_ms']]) }}</dd></div>@endif
        @foreach(['requested_url', 'final_url', 'redirect_count'] as $field)
            @if(isset($evidence['http_context'][$field]))<div><dt>{{ __('portal.monitoring.labels.'.$field) }}</dt><dd class="adm-break-word">{{ $evidence['http_context'][$field] }}</dd></div>@endif
        @endforeach
        @if(! $hasKnown)<div><dt>{{ __('portal.monitoring.history.evidence') }}</dt><dd>{{ __('portal.monitoring.labels.unavailable') }}</dd></div>@endif
    </dl>
@endif
<details class="adm-technical-details"><summary>{{ __('portal.monitoring.actions.technical') }}</summary><pre>{{ is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></details>

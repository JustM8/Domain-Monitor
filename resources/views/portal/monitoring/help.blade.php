<details class="adm-card adm-monitoring-help">
    <summary class="adm-card-header">{{ __('portal.monitoring.sections.help') }}</summary>
    <div class="adm-card-body adm-help-grid">
        <section><h3>{{ __('portal.monitoring.labels.status') }}</h3>@foreach(['up','down','unknown','planned','paused'] as $helpStatus)<p><strong>{{ __('portal.monitoring.status.'.$helpStatus) }}</strong> — {{ __('portal.monitoring.help.'.$helpStatus) }}</p>@endforeach</section>
        <section><h3>{{ __('portal.monitoring.labels.type') }}</h3>@foreach(['http','heartbeat'] as $helpType)<p><strong>{{ __('portal.monitoring.types.'.$helpType) }}</strong> — {{ __('portal.monitoring.help.'.$helpType) }}</p>@endforeach</section>
        <section><h3>{{ __('portal.monitoring.sections.statistics') }}</h3>@foreach(['uptime','coverage','calendar','latency','p95'] as $helpKey)<p>{{ __('portal.monitoring.help.'.$helpKey) }}</p>@endforeach</section>
        <section><h3>{{ __('portal.monitoring.sections.history') }}</h3>@foreach(['incident','closure','diagnostics','retention'] as $helpKey)<p>{{ __('portal.monitoring.help.'.$helpKey) }}</p>@endforeach</section>
        <section><h3>{{ __('portal.monitoring.labels.interval') }}</h3>@foreach(['interval','retry','schedule','freshness'] as $helpKey)<p>{{ __('portal.monitoring.help.'.$helpKey) }}</p>@endforeach</section>
        <section><h3>{{ __('portal.monitoring.sections.ssl') }}</h3><p>{{ __('portal.monitoring.help.ssl') }}</p><p>{{ __('portal.monitoring.help.ssl_renewal') }}</p></section>
    </div>
</details>
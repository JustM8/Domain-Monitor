@if(is_array($manualEvidence = session('monitoringManualEvidence')))
    <section class="adm-card mb-3" aria-labelledby="monitoring-manual-report-title">
        <header class="adm-card-header"><h2 id="monitoring-manual-report-title">{{ __('monitoring_http.report') }}</h2></header>
        <div class="adm-card-body">
            <x-monitoring.evidence :data="$manualEvidence" />
            <textarea id="monitoring-manual-report" class="form-control mb-2" rows="4" spellcheck="false" readonly aria-labelledby="monitoring-manual-report-title">{{ json_encode($manualEvidence, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</textarea>
            <x-ui.button type="button" variant="secondary" icon="clipboard" data-secret-copy="#monitoring-manual-report">{{ __('monitoring_http.copy') }}</x-ui.button>
        </div>
    </section>
@endif

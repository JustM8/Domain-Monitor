@php
    $sslUrl = $sslMonitor->config['url'] ?? $sslSite->url;
    $sslFresh = $sslMonitor->enabled && $sslState && $sslState->valid_until && \App\Modules\Monitoring\Services\MonitoringTime::parse($sslState->valid_until)->gt($sslNow);
    $sslLabel = 'no_data';
    $sslTone = 'neutral';
    if (strtolower(parse_url($sslUrl, PHP_URL_SCHEME) ?? '') !== 'https') {
        $sslLabel = 'ssl_not_configured';
    } elseif ($sslFresh && $sslState->error_kind === 'tls') {
        $sslLabel = 'problem'; $sslTone = 'danger';
    } elseif ($sslFresh && $sslCertificate && !$sslCertificate->last_error && $sslCertificate->verified_at &&
        \App\Modules\Monitoring\Services\MonitoringTime::parse($sslCertificate->verified_at)->addSeconds(2 * app(\App\Modules\Monitoring\Services\MonitoringSettings::class)->effective($sslMonitor)['interval'])->gt($sslNow)) {
        $expiry = \App\Modules\Monitoring\Services\MonitoringTime::parse($sslCertificate->not_after);
        if ($expiry->lte($sslNow->addDays($sslSettings->ssl_critical_days))) {
            $sslLabel = 'problem'; $sslTone = 'danger';
        } elseif ($expiry->lte($sslNow->addDays($sslSettings->ssl_warning_days))) {
            $sslLabel = 'expiring'; $sslTone = 'warning';
        } else {
            $sslLabel = 'valid'; $sslTone = 'success';
        }
    }
@endphp
<x-ui.badge :tone="$sslTone">{{ __('portal.monitoring.site_overview.'.$sslLabel) }}</x-ui.badge>

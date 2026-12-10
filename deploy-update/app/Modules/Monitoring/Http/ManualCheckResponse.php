<?php

namespace App\Modules\Monitoring\Http;

use App\Modules\Monitoring\Services\MonitoringTime;
use App\Modules\Monitoring\Services\MonitorRunner;
use Illuminate\Http\RedirectResponse;

final class ManualCheckResponse
{
    public static function back(callable $check): RedirectResponse
    {
        try {
            $result = $check();
        } catch (\OverflowException) {
            return back()->with('warning', __('monitoring_http.manual_quota'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('monitoring_http.manual_error'));
        }

        $deferred = $result['deferred'] ?? null;
        if ($deferred) {
            $message = __('monitoring_http.manual_deferred', [
                'reason' => __('monitoring_http.reasons.'.$deferred['reason']),
                'time' => MonitoringTime::display($deferred['until_utc']),
            ]);
        } else {
            $reason = $result['up'] ? 'UP' : MonitorRunner::reason($result['error_kind']);
            $message = __('portal.monitoring.messages.manual_result', ['result' => $reason]);
            if (! $result['persisted'] && $result['error_kind'] !== 'site_ineligible') {
                $message .= ' '.__('portal.monitoring.messages.detail_quota');
            }
        }
        $response = back()->with($result['up'] ? 'success' : 'warning', $message);
        if (! isset($result['http_context'])) {
            return $response;
        }

        $now = MonitoringTime::now();
        $evidence = MonitorRunner::evidence($result);
        $evidence['checked_at_utc'] = $now->format('Y-m-d\TH:i:s\Z');
        $evidence['checked_at_kyiv'] = $now->setTimezone(MonitoringTime::CALENDAR)->format('Y-m-d\TH:i:sP');

        return $response->with('monitoringManualEvidence', $evidence);
    }
}

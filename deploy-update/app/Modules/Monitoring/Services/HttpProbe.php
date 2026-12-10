<?php

namespace App\Modules\Monitoring\Services;

use App\Modules\Shared\Http\SafeHttp;
use GuzzleHttp\TransferStats;
use Illuminate\Database\QueryException;

class HttpProbe
{
    public const USER_AGENT = 'SmartoMonitor/2.0 (+https://access.smarto.agency/monitoring-info)';

    public function __construct(private MonitoringAddressPolicy $addresses, private HttpResponseInspector $inspector = new HttpResponseInspector()) {}

    public function run(string $url, array $config, int $timeout, ?string $token = null, string $source = 'automatic', ?int $connectTimeout = null): array
    {
        $start = hrtime(true);
        $cert = null;
        $status = null;
        $trace = [];
        $detail = null;
        $retryUntil = null;
        $retryReason = null;
        $deferred = null;
        $unknown = false;
        $this->addresses->budget($start / 1e9 + $timeout);
        $http = new SafeHttp($this->addresses);
        try {
            $response = $http->get($url, $timeout, function (TransferStats $stats) use (&$cert, &$trace, $url) {
                $trace[array_key_last($trace)]['transfer'] = HttpProbeDiagnostics::transfer($stats);
                if (! $stats->hasResponse() || $stats->getHandlerErrorData()) {
                    return;
                }
                $uri = $stats->getEffectiveUri();
                $target = strtolower($uri->getHost()).':'.($uri->getPort() ?? 443);
                $configured = strtolower(parse_url($url, PHP_URL_HOST)).':'.(parse_url($url, PHP_URL_PORT) ?? 443);
                if ($uri->getScheme() !== 'https' || $target !== $configured) {
                    return;
                }
                $cert = null;
                $pem = $stats->getHandlerStats()['certinfo'][0]['Cert'] ?? null;
                if (! $pem) {
                    return;
                }
                $parsed = @openssl_x509_parse($pem);
                $fingerprint = @openssl_x509_fingerprint($pem, 'sha256');
                if ($parsed && $fingerprint && isset($parsed['validFrom_time_t'], $parsed['validTo_time_t'])) {
                    $cert = ['target_key' => hash('sha256', $target), 'fingerprint' => $fingerprint,
                        'not_before' => MonitoringTime::store(\Carbon\CarbonImmutable::createFromTimestamp($parsed['validFrom_time_t'], 'UTC')),
                        'not_after' => MonitoringTime::store(\Carbon\CarbonImmutable::createFromTimestamp($parsed['validTo_time_t'], 'UTC'))];
                }
            }, true, $trace, [
                'user_agent' => self::USER_AGENT,
                'connect_timeout' => $connectTimeout ?? HttpAdmission::setting('connect_timeout', 1, 10),
                'before_hop' => $token === null ? null : fn ($target, $hopUrl) => app(HttpAdmission::class)->startHop($token, $target, $hopUrl),
                'after_hop' => function ($target, $hopUrl, $response) use ($token, &$retryUntil, &$retryReason) {
                    if (in_array($response->status(), [429, 503], true)) {
                        $now = MonitoringTime::now();
                        $retryUntil = HttpProbeDiagnostics::retryUntil($response->header('Retry-After'), $now);
                        if ($retryUntil !== null) {
                            $retryReason = 'retry_after';
                        } elseif ($response->status() === 429 && ($seconds = HttpAdmission::setting('fallback_429_seconds', 0, 300)) > 0) {
                            $retryUntil = $now->addSeconds($seconds);
                            $retryReason = 'rate_limit_backoff';
                        }
                    }
                    if ($token !== null) {
                        app(HttpAdmission::class)->finishHop($token, $target, $hopUrl, $retryUntil, $retryReason);
                    }
                },
            ]);
            $status = $response->status();
            [$kind, $unknown] = $this->inspector->inspect($response, $config, $this->hasExternalRedirect($url, $trace));
            $detail = $kind === 'http' ? ([403 => 'http_forbidden', 429 => 'rate_limited', 503 => 'service_unavailable'][$status] ?? $kind) : $kind;
        } catch (\Exception $e) {
            if ($e instanceof QueryException || $e instanceof \RuntimeException && (
                str_contains($e->getMessage(), 'requires proc_open') || str_contains($e->getMessage(), 'worker')
                || $e->getMessage() === 'Monitoring HTTP admission migration missing')) {
                throw $e;
            }
            $last = array_key_last($trace);
            $transfer = $trace[$last]['transfer'] ?? [];
            $status = $trace[$last]['status'] ?? $transfer['received_status'] ?? null;
            if ($e instanceof HttpProbeDeferred) {
                $deferred = self::deferral($e);
                $kind = 'probe_deferred';
                $detail = $e->reason;
                $unknown = true;
            } else {
                [$kind, $detail, $errno] = HttpProbeDiagnostics::failure($e, $transfer, parse_url($trace[$last]['url'] ?? $url, PHP_URL_SCHEME) === 'https');
                if ($last !== null && $errno !== null) {
                    $trace[$last]['transfer']['curl_errno'] = $errno;
                }
                $unknown = in_array($kind, ['policy', 'body_limit'], true);
            }
        }
        $network = array_map(function (array $hop) {
            $transfer = $hop['transfer'] ?? [];
            unset($transfer['received_status']);
            $ip = $transfer['ip'] ?? $hop['target']['ip'] ?? null;

            return $transfer + array_filter([
                'origin' => self::origin($hop['url']),
                'status' => $hop['status'] ?? $hop['transfer']['received_status'] ?? null,
                'port' => $hop['target']['port'] ?? null,
                'selected_ip' => $hop['target']['ip'] ?? null,
                'ip_version' => $ip === null ? null : (str_contains($ip, ':') ? 'IPv6' : 'IPv4'),
                'dns_ms' => $hop['dns_ms'] ?? null,
            ], fn ($value) => $value !== null);
        }, $trace);
        $dispatched = array_filter($trace, fn (array $hop) => $hop['dispatched'] ?? false);
        $chain = array_map(fn (array $hop) => ['url' => self::origin($hop['url']), 'status' => $hop['status']], $trace);

        return ['up' => $kind === null, 'unknown' => $unknown, 'error_kind' => $kind, 'http_status' => $status,
            'deferred' => $deferred, 'dispatched' => count($dispatched), 'retry_until' => $retryUntil, 'retry_reason' => $retryReason,
            'response_ms' => (int) round((hrtime(true) - $start) / 1000000), 'certificate' => $cert, 'http_context' => [
                'requested_url' => self::origin($url), 'final_url' => $chain[array_key_last($dispatched)]['url'] ?? null,
                'redirect_count' => max(0, count($dispatched) - 1), 'redirect_chain' => $chain,
                'source' => $source, 'network_detail' => $detail, 'network' => $network,
                'retry_after_until_utc' => $retryReason === 'retry_after' ? MonitoringTime::store($retryUntil) : null,
                'retry_after_seconds' => $retryReason === 'retry_after' ? max(0, (int) ceil(MonitoringTime::now()->floatDiffInSeconds($retryUntil, false))) : null,
                'backoff_seconds' => $retryReason === 'rate_limit_backoff' ? max(0, (int) ceil(MonitoringTime::now()->floatDiffInSeconds($retryUntil, false))) : null,
                'deferral' => $deferred,
            ]];
    }

    public static function deferral(HttpProbeDeferred $e): array
    {
        return ['reason' => $e->reason, 'until_utc' => MonitoringTime::store($e->until),
            'seconds' => max(0, (int) ceil(MonitoringTime::now()->floatDiffInSeconds($e->until, false)))];
    }

    public static function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (! isset($parts['host'], $parts['scheme']) || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || ! preg_match('/^[a-z0-9.\-\[\]:]{1,253}$/i', $parts['host'])) {
            return null;
        }

        return strtolower($parts['scheme'].'://'.$parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '').'/';
    }

    private function hasExternalRedirect(string $url, array $trace): bool
    {
        $host = fn (string $target) => preg_replace('/^www\./', '', rtrim(strtolower(parse_url($target, PHP_URL_HOST) ?? ''), '.'));
        $origin = $host($url);
        foreach ($trace as $hop) {
            $target = $host($hop['url']);
            if ($target !== $origin && ! str_ends_with($target, '.'.$origin)) {
                return true;
            }
        }

        return false;
    }
}

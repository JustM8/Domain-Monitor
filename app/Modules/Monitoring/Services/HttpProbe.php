<?php

namespace App\Modules\Monitoring\Services;

use App\Modules\Shared\Http\HttpRedirectException;
use App\Modules\Shared\Http\SafeHttp;
use GuzzleHttp\TransferStats;

class HttpProbe
{
    public function __construct(private MonitoringAddressPolicy $addresses, private HttpResponseInspector $inspector = new HttpResponseInspector()) {}

    public function run(string $url, array $config, int $timeout): array
    {
        $start = hrtime(true);
        $cert = null;
        $status = null;
        $trace = [];
        $transfer = [];
        $unknown = false;
        $this->addresses->budget($start / 1e9 + $timeout);
        $http = new SafeHttp($this->addresses);
        try {
            $response = $http->get($url, $timeout, function (TransferStats $stats) use (&$cert, &$transfer, $url) {
                $transfer = $stats->getHandlerStats();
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
            }, true, $trace);
            $status = $response->status();
            [$kind, $unknown] = $this->inspector->inspect($response, $config, $this->hasExternalRedirect($url, $trace));
        } catch (\Exception $e) {
            if ($e instanceof \RuntimeException && (str_contains($e->getMessage(), 'requires proc_open') || str_contains($e->getMessage(), 'worker'))) {
                throw $e;
            }
            $status = $trace[array_key_last($trace)]['status'] ?? null;
            preg_match('/cURL error (\d+):/', $e->getMessage(), $curl);
            $code = (int) ($curl[1] ?? 0);
            $kind = match (true) {
                $e instanceof HttpRedirectException => $e->getMessage(),
                in_array($code, [35, 51, 58, 59, 60, 77, 83, 90, 91], true) => 'tls',
                $code === 6, str_contains($e->getMessage(), 'DNS-адресу не знайдено'), $e->getMessage() === 'Monitoring DNS timeout' => 'dns',
                $e instanceof \InvalidArgumentException => 'policy',
                $code === 28 && ($transfer['connect_time'] ?? 0) > 0 => 'response_timeout',
                $code === 28 => 'connection_timeout',
                str_contains($e->getMessage(), 'timeout') => 'timeout',
                in_array($code, [16, 18, 52, 56, 61, 92], true) => 'incomplete_response',
                str_contains($e->getMessage(), '2 МБ') => 'body_limit',
                default => 'connection',
            };
            $unknown = in_array($kind, ['policy', 'body_limit'], true);
        }
        $chain = array_map(fn (array $hop) => ['url' => self::origin($hop['url']), 'status' => $hop['status']], $trace);

        return ['up' => $kind === null, 'unknown' => $unknown, 'error_kind' => $kind, 'http_status' => $status,
            'response_ms' => (int) round((hrtime(true) - $start) / 1000000), 'certificate' => $cert, 'http_context' => [
                'requested_url' => self::origin($url), 'final_url' => $chain[array_key_last($chain)]['url'] ?? null,
                'redirect_count' => count(array_filter($chain, fn ($hop) => in_array($hop['status'], [301, 302, 303, 307, 308], true))),
                'redirect_chain' => $chain,
            ]];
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

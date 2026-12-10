<?php

namespace App\Modules\Monitoring\Services;

use Carbon\CarbonImmutable;
use GuzzleHttp\TransferStats;

final class HttpProbeDiagnostics
{
    public static function retryUntil(?string $header, CarbonImmutable $now): ?CarbonImmutable
    {
        $header = trim($header ?? '');
        $limit = HttpAdmission::setting('max_retry_after_seconds', 1, 86400 * 7);
        if ($header !== '' && ctype_digit($header)) {
            return $now->addSeconds((int) min((float) $header, $limit));
        }
        if ($header === '' || strlen($header) > 64 || preg_match('/[^\x20-\x7e]/', $header)) {
            return null;
        }
        foreach ([
            'D, d M Y H:i:s \G\M\T',
            'l, d-M-y H:i:s \G\M\T',
            'D M j H:i:s Y',
        ] as $format) {
            $normalized = preg_replace('/ {2,}/', ' ', $header);
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $normalized, new \DateTimeZone('UTC'));
            if (! $date || \DateTimeImmutable::getLastErrors() !== false || $date->format($format) !== $normalized) {
                continue;
            }
            $until = CarbonImmutable::instance($date);
            if (str_contains($format, '-y') && $until->gt($now->addYears(50))) {
                $until = $until->subYears(100);
            }

            return $until->max($now)->min($now->addSeconds($limit));
        }

        return null;
    }

    public static function transfer(TransferStats $stats): array
    {
        $v = $stats->getHandlerStats();
        $ip = $v['primary_ip'] ?? null;
        $tcp = (float) ($v['connect_time'] ?? 0);
        $tls = (float) ($v['appconnect_time'] ?? 0);
        $firstByte = (float) ($v['starttransfer_time'] ?? 0);
        $ms = fn (float $seconds) => round(1000 * $seconds, 2);
        $errno = $stats->getHandlerErrorData();

        return array_filter([
            'ip' => filter_var($ip, FILTER_VALIDATE_IP) ?: null,
            'tcp_ms' => $tcp > 0 ? $ms(max(0, $tcp - ($v['namelookup_time'] ?? 0))) : null,
            'tls_ms' => $tls > 0 ? $ms(max(0, $tls - $tcp)) : null,
            'ttfb_ms' => $firstByte > 0 ? $ms($firstByte) : null,
            'total_ms' => isset($v['total_time']) ? $ms($v['total_time']) : null,
            'curl_errno' => is_int($errno) && $errno > 0 ? $errno : null,
            'received_status' => $stats->hasResponse() ? $stats->getResponse()->getStatusCode() : null,
        ], fn ($value) => $value !== null);
    }

    public static function failure(\Exception $e, array $hop, bool $https): array
    {
        $message = $e->getMessage();
        preg_match('/cURL error (\d+):/', $message, $curl);
        $code = (int) ($hop['curl_errno'] ?? $curl[1] ?? 0);
        $tcp = isset($hop['tcp_ms']);
        $tls = isset($hop['tls_ms']);
        $kind = match (true) {
            $e instanceof \App\Modules\Shared\Http\HttpRedirectException => $message,
            in_array($code, [35, 51, 58, 59, 60, 77, 83, 90, 91], true) => 'tls',
            $code === 6, str_contains($message, 'DNS-адресу не знайдено'), $message === 'Monitoring DNS timeout' => 'dns',
            $e instanceof \InvalidArgumentException => 'policy',
            $code === 28 && $tcp => 'response_timeout',
            $code === 28 => 'connection_timeout',
            str_contains($message, 'timeout') => 'timeout',
            in_array($code, [16, 18, 52, 56, 61, 92], true) => 'incomplete_response',
            str_contains($message, '2 МБ') => 'body_limit',
            default => 'connection',
        };
        // Detail stays outside the incident reason/signature contract.
        $detail = match (true) {
            $code === 28 && $https && $tcp && ! $tls && ! isset($hop['ttfb_ms']) => 'tls_handshake_timeout',
            $code === 7 && preg_match('/\bconnection refused\b/i', $message) => 'connection_refused',
            $code === 7 && preg_match('/\b(network is unreachable|no route to host)\b/i', $message) => 'network_unreachable',
            $kind === 'dns' && $message === 'Monitoring DNS timeout' => 'dns_timeout',
            default => $kind,
        };

        return [$kind, $detail, $code ?: null];
    }
}

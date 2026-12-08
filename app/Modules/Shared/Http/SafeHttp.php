<?php

namespace App\Modules\Shared\Http;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SafeHttp
{
    public function __construct(private OutboundAddressPolicy $addresses) {}

    public function get(string $url, int $timeout = 6, ?callable $onStats = null, bool $totalBudget = false, ?array &$trace = null): Response
    {
        $deadline = $totalBudget ? hrtime(true) / 1e9 + $timeout : null;
        $origin = fn (string $u) => [strtolower(parse_url($u, PHP_URL_SCHEME) ?? ''), strtolower(parse_url($u, PHP_URL_HOST) ?? ''), parse_url($u, PHP_URL_PORT) ?? (strtolower(parse_url($u, PHP_URL_SCHEME) ?? '') === 'https' ? 443 : 80)];
        $initialOrigin = $origin($url);
        $visited = [];
        for ($hop = 0; $hop <= 3; $hop++) {
            if ($trace !== null) {
                try {
                    $uri = (new Uri($url))->withFragment('');
                    $key = (string) $uri->withPath($uri->getPath() ?: '/');
                } catch (\InvalidArgumentException) {
                    throw new HttpRedirectException('invalid_redirect');
                }
                if (isset($visited[$key])) {
                    throw new HttpRedirectException('redirect_loop');
                }
                $visited[$key] = true;
                $trace[] = ['url' => $url, 'status' => null];
            }
            $response = $this->request('GET', $url, [], [], $origin($url) === $initialOrigin, $timeout, $onStats, $deadline, $trace !== null);
            if ($trace !== null) {
                $trace[$hop]['status'] = $response->status();
            }
            if (! in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                return $response;
            }
            $location = trim($response->header('Location') ?? '');
            if ($trace === null && (! $location || $hop === 3)) {
                throw new RuntimeException('Забагато перенаправлень.');
            }
            if ($trace === null) {
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));

                continue;
            }
            try {
                $reference = new Uri($location);
                $next = UriResolver::resolve(new Uri($url), $reference)->withFragment('');
                if ($location === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $location)
                    || ($reference->getScheme() && ! $reference->getHost())
                    || ! in_array($next->getScheme(), ['http', 'https'], true) || ! $next->getHost()) {
                    throw new \InvalidArgumentException();
                }
            } catch (\InvalidArgumentException) {
                throw new HttpRedirectException('invalid_redirect');
            }
            if (isset($visited[(string) $next->withPath($next->getPath() ?: '/')])) {
                throw new HttpRedirectException('redirect_loop');
            }
            if ($hop === 3) {
                throw new HttpRedirectException('too_many_redirects');
            }
            $url = (string) $next;
        }
        throw new RuntimeException('Не вдалося перевірити адресу.');
    }

    public function postControl(string $url, string $token, array $payload): Response
    {
        return $this->request('POST', $url, $payload, ['X-Site-Token' => $token]);
    }

    private function request(string $method, string $url, array $data = [], array $headers = [], bool $allowInternal = false, int $timeout = 6, ?callable $onStats = null, ?float $deadline = null, bool $boundedInspection = false): Response
    {
        $target = $this->addresses->target($url, $method === 'POST', $allowInternal);
        $remaining = $deadline === null ? max(2, min(10, $timeout)) : $deadline - hrtime(true) / 1e9;
        if ($remaining <= 0) {
            throw new RuntimeException('Monitoring timeout');
        }
        $ip = str_contains($target['ip'], ':') ? '['.$target['ip'].']' : $target['ip'];
        $options = [
            'allow_redirects' => false, 'verify' => true, 'proxy' => '',
            'curl' => [CURLOPT_RESOLVE => [$target['host'].':'.$target['port'].':'.$ip], CURLOPT_FRESH_CONNECT => true, CURLOPT_CERTINFO => true],
            'progress' => function ($downloadTotal, $downloaded) {
                if ($downloadTotal > 2 * 1024 * 1024 || $downloaded > 2 * 1024 * 1024) {
                    throw new RuntimeException('Відповідь перевищує 2 МБ.');
                }
            },
        ];
        if ($onStats !== null) {
            $options['on_stats'] = $onStats;
        }
        if ($boundedInspection) {
            // Keep the download limit meaningful even when a server ignores Accept-Encoding: identity.
            $options['decode_content'] = false;
        }
        // Guzzle accepts fractional seconds; Laravel 10 timeout() casts to int,
        // which would turn a sub-second remainder into an unlimited timeout.
        $request = Http::withOptions($options + ['connect_timeout' => min(3, $remaining), 'timeout' => $remaining])
            ->withHeaders($headers + ['User-Agent' => 'Portal-Monitor/1.0', 'Accept-Encoding' => 'identity']);

        return $method === 'POST' ? $request->asJson()->post($url, $data) : $request->get($url);
    }
}

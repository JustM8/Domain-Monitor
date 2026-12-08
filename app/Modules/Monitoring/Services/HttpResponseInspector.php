<?php

namespace App\Modules\Monitoring\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Response;

final class HttpResponseInspector
{
    private const SAMPLE_BYTES = 131072;

    // Ordered by specificity. Match page headings/titles, never keywords in arbitrary copy.
    private const ERROR_HEADINGS = [
        'database_error' => '/^(?:error establishing a database connection|database connection (?:error|failed)|could not connect to (?:the )?database)[.!]?$/i',
        'application_error' => '/^(?:there has been a critical error on (?:this|your) website|whoops, looks like something went wrong|500\s*[-|:]?\s*(?:server error|internal server error)|502\s*[-|:]?\s*bad gateway|503\s*[-|:]?\s*service unavailable|504\s*[-|:]?\s*gateway time-?out)[.!]?$/i',
        'hosting_suspended' => '/^(?:(?:this )?account (?:has been )?suspended|(?:this )?website (?:has been )?suspended)[.!]?$/i',
        'domain_expired' => '/^(?:this domain (?:has )?expired|domain registration (?:has )?expired)[.!]?$/i',
        'parked_domain' => '/^(?:this domain is parked|this domain (?:name )?is for sale)[.!]?$/i',
        'hosting_default' => '/^(?:welcome to nginx!|apache2 (?:debian|ubuntu) default page|default web site page|plesk default page)[.!]?$/i',
        'maintenance_page' => '/^(?:briefly unavailable for scheduled maintenance(?:\. check back in a minute)?|(?:this )?site is (?:currently )?(?:under maintenance|down for maintenance)|(?:we are|we.re) down for (?:scheduled )?maintenance)[.!]?$/i',
        'website_unavailable' => '/^(?:(?:this )?website is (?:currently |temporarily )?unavailable|web site is temporarily unavailable)[.!]?$/i',
    ];

    /** @return array{?string, bool} Reason and whether the result is inconclusive. */
    public function inspect(Response $response, array $config, bool $externalRedirect): array
    {
        $status = $response->status();
        if ($status >= 520 && $status <= 527) {
            return ['cloudflare_error', false];
        }
        if (strtolower(trim($response->header('cf-mitigated') ?? '')) === 'challenge') {
            return ['cloudflare_challenge', true];
        }

        $encoding = strtolower(trim($response->header('Content-Encoding') ?? ''));
        if ($encoding !== '' && $encoding !== 'identity') {
            return $status >= 400 ? ['http', false] : ['content_unverified', true];
        }
        $stream = $response->toPsrResponse()->getBody();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $body = $stream->read(self::SAMPLE_BYTES);
        $truncated = ! $stream->eof();
        $body = str_starts_with($body, "\xEF\xBB\xBF") ? substr($body, 3) : $body;
        $html = str_contains(strtolower($response->header('Content-Type') ?? ''), 'text/html')
            || preg_match('/^\s*(?:<!--|<!doctype\s+html\b|<[a-z][\w:-]*(?:\s|>))/i', $body);
        $visible = $this->normalize($body);
        if ($html && $visible !== '') {
            $document = new DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">'.$body, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);
            $reason = $this->htmlError($xpath, $body, $status);
            if ($reason !== null) {
                return [$reason, $reason === 'cloudflare_challenge'];
            }
            $spa = (($xpath->query('//*[@id="app" or @id="root" or @id="__next" or @id="__nuxt"] | //app-root')->length > 0)
                && ($xpath->query('//script[@src or @type="module"]')->length > 0)) || $this->isS3dShell($xpath);
            foreach ($xpath->query('//script | //style | //template | //noscript | //head | //*[@hidden]') as $node) {
                $node->parentNode?->removeChild($node);
            }
            $visible = $this->normalize($document->textContent);
            if ($visible === '' && ($spa || $xpath->query('//img[@src] | //svg/* | //video[@src] | //video/source | //iframe[@src]')->length)) {
                $visible = 'application';
            }
        } else {
            if (preg_match('/^(?:PHP\s+)?(?:Fatal error|Parse error|Uncaught (?:[\w\\\\]*Exception|Error))\s*:/i', $visible)) {
                return ['application_error', false];
            }
            foreach (self::ERROR_HEADINGS as $reason => $pattern) {
                if (preg_match($pattern, $visible)) {
                    return [$reason, false];
                }
            }
        }

        if ($status >= 300 && $status < 400 && $status !== 304) {
            return ['invalid_redirect', false];
        }
        if (! $response->successful() || (! empty($config['status_codes']) && ! in_array($status, $config['status_codes'], true))) {
            return ['http', false];
        }
        $content = $config['content'] ?? '';
        if ($externalRedirect && ($content === '' || ! str_contains($body, $content))) {
            return ['unexpected_redirect', true];
        }
        if ($visible === '') {
            return $truncated ? ['content_unverified', true] : [$this->normalize($body) === '' ? 'empty_response' : 'empty_content', false];
        }
        if ($content !== '' && ! str_contains($body, $content)) {
            return $truncated ? ['content_unverified', true] : ['content', false];
        }

        return [null, false];
    }

    private function isS3dShell(DOMXPath $xpath): bool
    {
        if (! $xpath->query('//body//*[@id="js-s3d__wrapper" and not(ancestor::template or ancestor::noscript)]')->length) {
            return false;
        }

        foreach ($xpath->query('//script[@src and normalize-space(@type)="module" and not(ancestor::template or ancestor::noscript)]') as $script) {
            $source = parse_url(trim($script->getAttribute('src')));
            if (isset($source['path']) && in_array(strtolower($source['scheme'] ?? ''), ['', 'http', 'https'], true)
                && str_ends_with('/'.$source['path'], '/index-app.js')) {
                return true;
            }
        }

        return false;
    }

    private function htmlError(DOMXPath $xpath, string $body, int $status): ?string
    {
        $title = $this->normalize($xpath->evaluate('string(//title[1])'));
        if ($xpath->query('//*[@id="cf-error-details" or @id="cf-wrapper"]')->length) {
            if (preg_match('/\b(?:52[0-7]|web server is down|connection timed out|origin is unreachable|ssl handshake failed)\b/i', $this->normalize($xpath->document->textContent))) {
                return 'cloudflare_error';
            }
            if ($status === 403 || preg_match('/\b(?:error 10(?:10|15|20)|access denied|attention required)\b/i', $title)) {
                return 'cloudflare_challenge';
            }
        }
        if (preg_match('/^(?:just a moment|attention required|checking your browser)(?:[.!…]+|\s*\|\s*cloudflare)?$/iu', $title)
            && (str_contains($body, '/cdn-cgi/challenge-platform/') || $xpath->query('//*[@id="challenge-form" or @id="cf-challenge-running"]')->length)) {
            return 'cloudflare_challenge';
        }
        $bodyText = $this->normalize($xpath->evaluate('string(//body[1])'));
        if (preg_match('/^\s*(?:<br\s*\/?>\s*)*(?:<b>)?(?:Fatal error|Parse error)(?:<\/b>)?\s*:\s*[^<\r\n]+/i', $body)
            || preg_match('/^(?:PHP\s+)?(?:Fatal error|Parse error|Uncaught (?:[\w\\\\]*Exception|Error))\s*:.*\b(?:Stack trace|on line \d+)\b/i', $bodyText)
            || ($xpath->query('//*[@id="laravel-exception-renderer" or @id="ignition-app"]')->length && preg_match('/exception|server error/i', $title))) {
            return 'application_error';
        }
        if (str_contains(strtolower($title), 'wordpress') && $xpath->query('//body[@id="error-page"]')->length
            && preg_match('/^there has been a critical error on (?:this|your) website\\./i', $bodyText)) {
            return 'application_error';
        }
        $heading = $this->normalize($xpath->evaluate('string((//body//h1 | //body//h2)[1])'));
        foreach (self::ERROR_HEADINGS as $reason => $pattern) {
            if (preg_match($pattern, $title) || preg_match($pattern, $heading) || preg_match($pattern, $bodyText)) {
                return $reason;
            }
        }

        return null;
    }

    private function normalize(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', ' ', $text) ?? $text);
    }
}

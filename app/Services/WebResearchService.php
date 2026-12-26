<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class WebResearchService
{
    /**
     * Real web search using DuckDuckGo HTML endpoint (no API key needed, zero CAPTCHA bypass).
     *
     * @return array{ok:bool, query:string, results:array<int, array{title:string, url:string, snippet:string}>, error:?string}
     */
    public function search(string $query, int $limit = 5): array
    {
        $clean = trim($query);
        if (mb_strlen($clean) < 2) {
            return ['ok' => false, 'query' => $clean, 'results' => [], 'error' => 'Search query is too short.'];
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; DEVFORGE-AI-Research/1.0)',
                    'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                ])
                ->asForm()
                ->post('https://html.duckduckgo.com/html/', [
                    'q' => mb_substr($clean, 0, 200),
                ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'query' => $clean,
                    'results' => [],
                    'error' => 'Search endpoint returned HTTP '.$response->status(),
                ];
            }

            $html = $response->body();
            if (str_contains($html, 'anomaly-modal') || str_contains($html, 'bots use DuckDuckGo')) {
                return [
                    'ok' => false,
                    'query' => $clean,
                    'results' => [],
                    'error' => 'Search endpoint requested bot verification (blocked). Retry later or browse directly.',
                ];
            }

            $results = $this->parseDuckDuckGoHtml($html, max(1, min(8, $limit)));
            if ($results === []) {
                return ['ok' => false, 'query' => $clean, 'results' => [], 'error' => 'No web results parsed for query.'];
            }

            return ['ok' => true, 'query' => $clean, 'results' => $results, 'error' => null];
        } catch (Throwable $e) {
            return ['ok' => false, 'query' => $clean, 'results' => [], 'error' => mb_substr($e->getMessage(), 0, 200)];
        }
    }

    /**
     * Fetch readable text from a public HTTP(S) URL with strict SSRF protection.
     *
     * @return array{ok:bool, url:string, title:?string, text:?string, error:?string}
     */
    public function fetchPage(string $url): array
    {
        $cleanUrl = trim($url);
        $validationError = $this->validatePublicUrl($cleanUrl);
        if ($validationError !== null) {
            return ['ok' => false, 'url' => $cleanUrl, 'title' => null, 'text' => null, 'error' => $validationError];
        }

        try {
            $response = Http::timeout(10)
                ->withOptions(['allow_redirects' => ['max' => 3, 'strict' => true]])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; DEVFORGE-AI-Reader/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9',
                ])
                ->get($cleanUrl);

            if ($response->failed()) {
                return ['ok' => false, 'url' => $cleanUrl, 'title' => null, 'text' => null, 'error' => 'HTTP '.$response->status()];
            }

            $raw = substr($response->body(), 0, 200000);
            $title = null;
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $raw, $m)) {
                $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }

            $stripped = preg_replace('/<(script|style|noscript|svg|header|footer|nav)[^>]*>.*?<\/\1>/is', ' ', $raw) ?? $raw;
            $text = html_entity_decode(strip_tags($stripped), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');

            return [
                'ok' => true,
                'url' => $cleanUrl,
                'title' => $title ? mb_substr($title, 0, 140) : null,
                'text' => mb_substr($text, 0, 3500),
                'error' => null,
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'url' => $cleanUrl, 'title' => null, 'text' => null, 'error' => mb_substr($e->getMessage(), 0, 200)];
        }
    }

    public function formatSearchSummary(array $search): string
    {
        if (! $search['ok']) {
            return 'Web search failed honestly: '.($search['error'] ?? 'unknown error');
        }

        $lines = ["Web search results for \"{$search['query']}\":"];
        foreach ($search['results'] as $i => $r) {
            $num = $i + 1;
            $lines[] = "{$num}. {$r['title']} ({$r['url']})\n   {$r['snippet']}";
        }

        return implode("\n", $lines);
    }

    private function validatePublicUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return 'Invalid URL format.';
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return 'Only HTTP and HTTPS URLs are allowed.';
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'URLs with embedded credentials are blocked.';
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return 'Local/internal hostnames are blocked by SSRF guard.';
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $this->isPublicIp($host) ? null : 'Private or reserved IP addresses are blocked by SSRF guard.';
        }

        $ips = gethostbynamel($host);
        if ($ips === false || $ips === []) {
            return 'Could not resolve hostname.';
        }

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                return 'Hostname resolves to a private or reserved IP address (blocked).';
            }
        }

        return null;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /** @return array<int, array{title:string, url:string, snippet:string}> */
    private function parseDuckDuckGoHtml(string $html, int $limit): array
    {
        $results = [];
        if (! preg_match_all('/class="result__a"[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is', $html, $links, PREG_SET_ORDER)) {
            return [];
        }

        preg_match_all('/class="result__snippet"[^>]*>(.*?)<\/(?:a|div)>/is', $html, $snippets);

        foreach ($links as $idx => $link) {
            if (count($results) >= $limit) {
                break;
            }
            $href = html_entity_decode($link[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (str_contains($href, 'uddg=')) {
                parse_str((string) parse_url($href, PHP_URL_QUERY), $q);
                if (! empty($q['uddg']) && is_string($q['uddg'])) {
                    $href = $q['uddg'];
                }
            }
            $title = trim(html_entity_decode(strip_tags($link[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $snippet = isset($snippets[1][$idx])
                ? trim(html_entity_decode(strip_tags($snippets[1][$idx]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : '';

            if ($title !== '' && $href !== '') {
                $results[] = [
                    'title' => mb_substr($title, 0, 140),
                    'url' => $href,
                    'snippet' => mb_substr($snippet, 0, 260),
                ];
            }
        }

        return $results;
    }
}

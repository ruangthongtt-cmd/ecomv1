<?php
declare(strict_types=1);

/**
 * ChangSiam ERP Webservice client (read-only).
 *
 * Wraps GET requests to a single PHP webservice that returns
 *   { ok: bool, data: mixed, meta?: object }
 *
 * Behavior:
 *  - Base URL + optional API key come from `settings` (admin/settings.php → ERP tab).
 *  - Retries transient network failures up to 2 times with linear backoff.
 *  - Honors a per-call timeout; never blocks the request indefinitely.
 *  - Throws RuntimeException on hard failures; returns the parsed array otherwise.
 *
 * IMPORTANT: This client never writes to the ERP. It is safe to call from cron
 * or admin pages even if the ERP is down (callers should catch and log).
 */
final class ErpClient
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeoutSeconds;
    private int $maxRetries;

    public function __construct(?string $baseUrl = null, ?string $apiKey = null, int $timeoutSeconds = 30, int $maxRetries = 2)
    {
        $this->baseUrl = trim($baseUrl ?? (function_exists('setting') ? (string) setting('erp_api_base_url', '') : ''));
        $this->apiKey = trim($apiKey ?? (function_exists('setting') ? (string) setting('erp_api_key', '') : ''));
        $this->timeoutSeconds = max(5, $timeoutSeconds);
        $this->maxRetries = max(0, $maxRetries);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && preg_match('#^https?://#i', $this->baseUrl) === 1;
    }

    /**
     * GET a single resource. Throws RuntimeException on hard error.
     *
     * @param string $resource ERP resource name (e.g. "products")
     * @param string $action   Resource action (e.g. "list")
     * @param array<string, scalar|null> $params Extra query params
     * @return array{ok: bool, data: mixed, meta?: array<string, mixed>}
     */
    public function get(string $resource, string $action, array $params = []): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('ERP API base URL is not configured.');
        }

        $query = ['resource' => $resource, 'action' => $action];
        foreach ($params as $k => $v) {
            if ($v === null || $v === '') continue;
            $query[$k] = $v;
        }
        $url = $this->baseUrl . (str_contains($this->baseUrl, '?') ? '&' : '?') . http_build_query($query);

        $attempt = 0;
        $lastErr = '';
        do {
            $attempt++;
            try {
                $body = $this->httpGet($url);
                $json = json_decode($body, true);
                if (!is_array($json)) {
                    throw new RuntimeException('Invalid JSON from ERP: ' . substr($body, 0, 200));
                }
                if (!empty($json['ok']) || array_key_exists('data', $json)) {
                    return $json;
                }
                $errMsg = isset($json['error']) ? (string) $json['error'] : 'Unknown ERP error';
                throw new RuntimeException($errMsg);
            } catch (Throwable $e) {
                $lastErr = $e->getMessage();
                if ($attempt > $this->maxRetries) {
                    break;
                }
                usleep(($attempt * 500) * 1000);
            }
        } while ($attempt <= $this->maxRetries);

        throw new RuntimeException(sprintf('ERP GET %s/%s failed after %d attempts: %s', $resource, $action, $attempt, $lastErr));
    }

    /**
     * Iterate every page of a paginated resource. Yields one page (array of rows) per iteration.
     * Stops when an empty page is returned or `meta.total` is reached.
     *
     * @param array<string, scalar|null> $params Filter params (excluding page/limit)
     * @param int $pageSize ERP page size (max recommended: 500)
     * @return Generator<int, list<array<string, mixed>>>
     */
    public function paginate(string $resource, string $action, array $params = [], int $pageSize = 200): Generator
    {
        $pageSize = max(1, min($pageSize, 1000));
        $page = 1;
        $totalSeen = 0;
        $expectedTotal = null;

        while (true) {
            $resp = $this->get($resource, $action, $params + ['page' => $page, 'limit' => $pageSize]);
            $rows = is_array($resp['data'] ?? null) ? $resp['data'] : [];
            $meta = is_array($resp['meta'] ?? null) ? $resp['meta'] : [];

            if ($expectedTotal === null && isset($meta['total'])) {
                $expectedTotal = (int) $meta['total'];
            }

            if (empty($rows)) {
                break;
            }

            yield $rows;

            $totalSeen += count($rows);
            $page++;

            if (count($rows) < $pageSize) {
                break;
            }
            if ($expectedTotal !== null && $totalSeen >= $expectedTotal) {
                break;
            }

            // Hard safety: cap at 200 pages (~40,000 rows with default page size).
            if ($page > 200) {
                break;
            }
        }
    }

    /**
     * Simple TTL cache on disk (used for dashboard widgets so we never hammer the ERP).
     * Returns the cached array if fresh, otherwise calls $fetcher and caches the result.
     *
     * @param callable():array $fetcher Closure that returns the live data array.
     */
    public static function cached(string $cacheKey, int $ttlSeconds, callable $fetcher): array
    {
        $cacheDir = dirname(__DIR__) . '/assets/uploads/erp_cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $safeKey = preg_replace('/[^a-z0-9_\-]/i', '_', $cacheKey);
        $cacheFile = $cacheDir . '/' . $safeKey . '.json';
        $ttl = max(10, $ttlSeconds);
        $stale = null;

        if (is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                if ((time() - filemtime($cacheFile)) < $ttl) {
                    return $decoded;
                }
                $stale = $decoded;
            }
        }

        try {
            $data = $fetcher();
            if (is_array($data)) {
                @file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE));
                return $data;
            }
        } catch (Throwable $e) {
            if (is_array($stale)) {
                return $stale;
            }
        }

        return is_array($stale) ? $stale : [];
    }

    /**
     * Force-invalidate one cache key (used after manual sync).
     */
    public static function purgeCache(string $cacheKey): void
    {
        $safeKey = preg_replace('/[^a-z0-9_\-]/i', '_', $cacheKey);
        $cacheFile = dirname(__DIR__) . '/assets/uploads/erp_cache/' . $safeKey . '.json';
        if (is_file($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    // --- Internals --------------------------------------------------------

    private function httpGet(string $url): string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => min(10, $this->timeoutSeconds),
                CURLOPT_USERAGENT => '100BahtShop-ERPClient/1.0',
                CURLOPT_HTTPHEADER => $this->buildHeaders(),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errMsg = $errno ? curl_error($ch) : '';
            curl_close($ch);

            if ($errno) {
                throw new RuntimeException('cURL error: ' . $errMsg);
            }
            if ($status < 200 || $status >= 300) {
                throw new RuntimeException("HTTP $status from ERP");
            }
            return is_string($body) ? $body : '';
        }

        // Fallback: file_get_contents
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeoutSeconds,
                'header' => implode("\r\n", $this->buildHeaders()),
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            throw new RuntimeException('HTTP GET failed (fopen wrapper)');
        }
        return $body;
    }

    /** @return list<string> */
    private function buildHeaders(): array
    {
        $headers = ['Accept: application/json'];
        if ($this->apiKey !== '') {
            $headers[] = 'X-API-Key: ' . $this->apiKey;
        }
        return $headers;
    }
}

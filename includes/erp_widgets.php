<?php
declare(strict_types=1);

/**
 * Storefront widgets backed by ChangSiam ERP API.
 *
 * Every function in this file is cache-first and silently no-ops when the ERP
 * integration is disabled (settings.erp_sync_enabled = 0) or unreachable.
 * Callers can use the results directly in templates without try/catch.
 *
 * Cache TTL is read from settings.erp_sync_dashboard_cache_seconds (default 300).
 */

require_once __DIR__ . '/erp_client.php';

if (!function_exists('erp_widgets_enabled')) {
    /**
     * True when ERP integration is configured + enabled.
     */
    function erp_widgets_enabled(): bool
    {
        static $cached = null;
        if ($cached !== null) return $cached;
        if (!function_exists('setting')) return $cached = false;
        if ((string) setting('erp_sync_enabled', '0') !== '1') return $cached = false;
        $base = trim((string) setting('erp_api_base_url', ''));
        return $cached = ($base !== '' && preg_match('#^https?://#i', $base) === 1);
    }
}

if (!function_exists('erp_widgets_cache_ttl')) {
    function erp_widgets_cache_ttl(): int
    {
        if (!function_exists('setting')) return 300;
        return max(30, (int) setting('erp_sync_dashboard_cache_seconds', '300'));
    }
}

if (!function_exists('erp_top_sellers')) {
    /**
     * Top selling products in the last N days.
     *
     * Each item: id, sku, name, price, qty_sold, revenue, orders, image_url
     * Falls back to [] if disabled / down.
     *
     * @return list<array<string, mixed>>
     */
    function erp_top_sellers(int $days = 7, int $limit = 8): array
    {
        if (!erp_widgets_enabled()) return [];
        $days = max(1, min(90, $days));
        $limit = max(1, min(50, $limit));

        $cacheKey = 'top_sellers_' . $days . 'd_' . $limit;
        $ttl = erp_widgets_cache_ttl();

        try {
            $payload = ErpClient::cached($cacheKey, $ttl, static function () use ($days, $limit): array {
                $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
                $to = date('Y-m-d');
                $client = new ErpClient(null, null, 8);
                $resp = $client->get('sales', 'top_products', ['from' => $from, 'to' => $to, 'limit' => $limit]);
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
            return is_array($payload) ? $payload : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('erp_dashboard_summary')) {
    /**
     * Live revenue + counts for admin dashboards.
     *
     * Shape: {revenue: {today, week, month, year}, orders_today, counts: {products,branches,...}, trend30: [...]}.
     * Returns [] on failure.
     *
     * @return array<string, mixed>
     */
    function erp_dashboard_summary(): array
    {
        if (!erp_widgets_enabled()) return [];
        try {
            return ErpClient::cached('dashboard_summary', erp_widgets_cache_ttl(), static function (): array {
                $client = new ErpClient();
                $resp = $client->get('dashboard', 'summary');
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('erp_sales_by_branch')) {
    /**
     * Sales aggregated per branch in a date range.
     *
     * @return list<array{id:int, name:string, shortcode:string, orders:int, revenue:float, avg_ticket:float}>
     */
    function erp_sales_by_branch(string $from, string $to): array
    {
        if (!erp_widgets_enabled()) return [];
        $cacheKey = 'sales_branch_' . md5($from . '_' . $to);
        try {
            $rows = ErpClient::cached($cacheKey, erp_widgets_cache_ttl(), static function () use ($from, $to): array {
                $client = new ErpClient();
                $resp = $client->get('sales', 'by_branch', ['from' => $from, 'to' => $to]);
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('erp_sales_timeseries')) {
    /**
     * Daily / weekly / monthly revenue series.
     *
     * @param 'day'|'week'|'month' $bucket
     * @return list<array{d:string, revenue:float, orders:int}>
     */
    function erp_sales_timeseries(string $from, string $to, string $bucket = 'day'): array
    {
        if (!erp_widgets_enabled()) return [];
        $cacheKey = 'sales_ts_' . $bucket . '_' . md5($from . '_' . $to);
        try {
            $rows = ErpClient::cached($cacheKey, erp_widgets_cache_ttl(), static function () use ($from, $to, $bucket): array {
                $client = new ErpClient();
                $resp = $client->get('sales', 'timeseries', ['from' => $from, 'to' => $to, 'bucket' => $bucket]);
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('erp_sales_by_hour')) {
    /**
     * Peak-hour heatmap helper.
     *
     * @return list<array{h:int, orders:int, revenue:float}>
     */
    function erp_sales_by_hour(string $from, string $to): array
    {
        if (!erp_widgets_enabled()) return [];
        $cacheKey = 'sales_hour_' . md5($from . '_' . $to);
        try {
            $rows = ErpClient::cached($cacheKey, erp_widgets_cache_ttl(), static function () use ($from, $to): array {
                $client = new ErpClient();
                $resp = $client->get('sales', 'by_hour', ['from' => $from, 'to' => $to]);
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('erp_product_detail_live')) {
    /**
     * Live product detail (includes per-branch stock and sales 30 days).
     *
     * @return array<string, mixed> ['product' => array, 'stocks' => array, 'sales30' => array]
     */
    function erp_product_detail_live(int $erpProductId): array
    {
        if (!erp_widgets_enabled()) return [];
        if ($erpProductId <= 0) return [];
        $cacheKey = 'product_detail_' . $erpProductId;
        try {
            $data = ErpClient::cached($cacheKey, max(60, erp_widgets_cache_ttl()), static function () use ($erpProductId): array {
                $client = new ErpClient();
                $resp = $client->get('products', 'detail', ['id' => $erpProductId]);
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('erp_stock_badges_for_product')) {
    /**
     * Branch-by-branch availability for a single web product. Returns []
     * if ERP API is disabled, product has no erp_product_id, or stocks are
     * empty/unavailable. UI should hide the section silently in those cases.
     *
     * @param array<string, mixed> $product Row from products table
     * @return list<array{branch_name:string, shortcode:string, qty:int, web_store_id:?int, web_slug:?string, low:bool}>
     */
    function erp_stock_badges_for_product(array $product): array
    {
        if (!erp_widgets_enabled()) return [];
        $erpId = (int) ($product['erp_product_id'] ?? 0);
        if ($erpId <= 0) {
            // Fallback: look up by erp_sku once via search list (cached longer to avoid spam).
            $sku = trim((string) ($product['erp_sku'] ?? ''));
            if ($sku === '') return [];
            try {
                $resp = ErpClient::cached('erp_sku_lookup_' . md5($sku), 86400, static function () use ($sku): array {
                    $client = new ErpClient();
                    $r = $client->get('products', 'list', ['q' => $sku, 'limit' => 1]);
                    return is_array($r['data'] ?? null) ? $r['data'] : [];
                });
                $erpId = (int) (($resp[0]['id'] ?? 0) ?: 0);
            } catch (Throwable $e) {
                return [];
            }
            if ($erpId <= 0) return [];
        }

        $detail = erp_product_detail_live($erpId);
        $stocks = is_array($detail['stocks'] ?? null) ? $detail['stocks'] : [];
        if (empty($stocks)) return [];

        // Build branch_id → web store mapping (cached for the request).
        static $branchMap = null;
        if ($branchMap === null) {
            global $pdo;
            $branchMap = [];
            try {
                $rows = $pdo->query('
                    SELECT m.erp_branch_id, m.erp_name, m.erp_shortcode, sl.id AS web_store_id, sl.slug AS web_slug, sl.name_en, sl.name_th
                      FROM erp_branch_map m
                      LEFT JOIN store_locations sl ON sl.id = m.local_store_location_id
                ')->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $branchMap[(int) $r['erp_branch_id']] = $r;
                }
            } catch (Throwable $e) {
                $branchMap = [];
            }
        }

        $out = [];
        foreach ($stocks as $s) {
            $erpBranchId = (int) ($s['branch_id'] ?? 0);
            $qty = (int) round((float) ($s['quantity_balance'] ?? $s['qty'] ?? 0));
            if ($qty <= 0) continue;
            $map = $branchMap[$erpBranchId] ?? null;
            $rawName = trim((string) ($s['branch_name'] ?? ''));
            $name = '';
            if ($map) {
                $name = trim((string) ($map['name_en'] ?? '')) ?: trim((string) ($map['name_th'] ?? '')) ?: trim((string) ($map['erp_name'] ?? ''));
            }
            if ($name === '') $name = $rawName !== '' ? $rawName : 'Branch ' . $erpBranchId;
            if (stripos($name, '_DEMO') !== false) continue;

            $out[] = [
                'branch_name' => $name,
                'shortcode'   => $map['erp_shortcode'] ?? '',
                'qty'         => $qty,
                'web_store_id'=> $map ? (int) ($map['web_store_id'] ?? 0) ?: null : null,
                'web_slug'    => $map['web_slug'] ?? null,
                'low'         => $qty <= 5,
            ];
        }

        usort($out, static fn ($a, $b) => $b['qty'] <=> $a['qty']);
        return $out;
    }
}

if (!function_exists('erp_stock_summary_for_product')) {
    /**
     * Compact summary string for a product card: "Available at N branches".
     *
     * @return array{available_branches:int, total_qty:int, low_branches:int}
     */
    function erp_stock_summary_for_product(array $product): array
    {
        $badges = erp_stock_badges_for_product($product);
        $branches = 0; $total = 0; $low = 0;
        foreach ($badges as $b) {
            $branches++;
            $total += (int) $b['qty'];
            if (!empty($b['low'])) $low++;
        }
        return ['available_branches' => $branches, 'total_qty' => $total, 'low_branches' => $low];
    }
}

if (!function_exists('erp_low_stock_alerts')) {
    /**
     * Branch × product rows that are at or below ERP min_stock (for admin alerts).
     *
     * @return list<array<string, mixed>>
     */
    function erp_low_stock_alerts(int $limit = 50): array
    {
        if (!erp_widgets_enabled()) return [];
        try {
            $rows = ErpClient::cached('low_stock_' . $limit, erp_widgets_cache_ttl(), static function () use ($limit): array {
                $client = new ErpClient();
                $resp = $client->get('inventory', 'low_stock', ['limit' => $limit]);
                return is_array($resp['data'] ?? null) ? $resp['data'] : [];
            });
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

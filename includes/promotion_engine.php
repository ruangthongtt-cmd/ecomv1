<?php
declare(strict_types=1);

/**
 * Promotion Engine — GP-based product eligibility for buffet promotions.
 *
 * Core formula:
 *   promo_price_per_item = promotion.promo_price / promotion.items_per_deal
 *   GP% = (promo_price_per_item - cost) / promo_price_per_item × 100
 *
 * Products are classified:
 *   pass   → GP% ≥ min_gp_percent
 *   border → GP% within 5 pp below min_gp_percent  (show with warning)
 *   fail   → GP% more than 5 pp below min_gp_percent (hidden by default)
 *
 * Source of product cost:
 *   1. ERP API (products/list with cost field) — preferred, real-time
 *   2. Local products table (cost column, if present)
 *   3. Skip product if cost is unknown
 */

require_once __DIR__ . '/erp_client.php';

class PromotionEngine
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ── Public API ───────────────────────────────────────────────────────

    /**
     * Re-analyze a promotion: pull products from ERP + local DB,
     * calculate GP%, and upsert into promotion_products.
     *
     * @return array{analyzed:int, pass:int, border:int, fail:int, errors:list<string>}
     */
    public function analyze(int $promotionId): array
    {
        $promo = $this->getPromotion($promotionId);
        if (!$promo) {
            throw new InvalidArgumentException("Promotion #$promotionId not found.");
        }

        $pricePerItem = $promo['items_per_deal'] > 0
            ? round((float) $promo['promo_price'] / (int) $promo['items_per_deal'], 4)
            : (float) $promo['promo_price'];

        $minGp = (float) $promo['min_gp_percent'];
        $borderThreshold = 5.0; // pp below min = "border"

        // Use top_sellers (real COGS from POS) by default for analyze too.
        $opts = $this->normalizeOpts([]);
        $products = $this->fetchProducts($opts);
        $errors = [];
        $counts = ['pass' => 0, 'border' => 0, 'fail' => 0];

        $upsert = $this->pdo->prepare("
            INSERT INTO promotion_products
                (promotion_id, erp_product_id, local_product_id, erp_sku, product_name,
                 cost, regular_price, promo_price_per_item, gp_percent, gp_status, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'suggested')
            ON DUPLICATE KEY UPDATE
                product_name         = VALUES(product_name),
                cost                 = VALUES(cost),
                regular_price        = VALUES(regular_price),
                promo_price_per_item = VALUES(promo_price_per_item),
                gp_percent           = VALUES(gp_percent),
                gp_status            = VALUES(gp_status),
                updated_at           = NOW()
        ");

        foreach ($products as $p) {
            $cost = $p['cost'];
            if ($cost === null) {
                $errors[] = "No cost for: " . ($p['name'] ?? $p['sku'] ?? '?');
                continue;
            }

            $gp = $pricePerItem > 0
                ? round(($pricePerItem - $cost) / $pricePerItem * 100, 2)
                : -999.0;

            $gpStatus = $this->classifyGp($gp, $minGp, $borderThreshold);
            $counts[$gpStatus]++;

            try {
                $upsert->execute([
                    $promotionId,
                    $p['erp_product_id'],
                    $p['local_product_id'],
                    $p['sku'],
                    $p['name'],
                    $cost,
                    $p['regular_price'],
                    $pricePerItem,
                    $gp,
                    $gpStatus,
                ]);
            } catch (Throwable $e) {
                $errors[] = "DB insert: " . $e->getMessage();
            }
        }

        $total = $counts['pass'] + $counts['border'] + $counts['fail'];

        // Update promotion stats.
        $this->pdo->prepare("UPDATE promotions SET
                last_analyzed_at = NOW(),
                eligible_count = ?
              WHERE id = ?")
            ->execute([$counts['pass'] + $counts['border'], $promotionId]);

        return [
            'analyzed' => $total,
            'pass'     => $counts['pass'],
            'border'   => $counts['border'],
            'fail'     => $counts['fail'],
            'errors'   => array_slice($errors, 0, 20),
        ];
    }

    /**
     * Confirm or exclude a product in a promotion.
     */
    public function setProductStatus(int $promoProductId, string $status, int $adminId): bool
    {
        if (!in_array($status, ['confirmed', 'excluded', 'suggested'], true)) {
            return false;
        }
        $stmt = $this->pdo->prepare("UPDATE promotion_products
            SET status = ?, confirmed_by = ?, confirmed_at = NOW(), updated_at = NOW()
            WHERE id = ?");
        $stmt->execute([$status, $adminId, $promoProductId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Bulk confirm/exclude all 'suggested' products matching a GP status.
     *
     * @param string $gpStatus 'pass'|'border'|'fail'
     * @param string $newStatus 'confirmed'|'excluded'
     */
    public function bulkSetByGpStatus(int $promotionId, string $gpStatus, string $newStatus, int $adminId): int
    {
        $stmt = $this->pdo->prepare("UPDATE promotion_products
            SET status = ?, confirmed_by = ?, confirmed_at = NOW(), updated_at = NOW()
            WHERE promotion_id = ? AND gp_status = ? AND status = 'suggested'");
        $stmt->execute([$newStatus, $adminId, $promotionId, $gpStatus]);
        return $stmt->rowCount();
    }

    /**
     * Get products for display: filter by status, sort by GP% desc.
     *
     * @return list<array<string, mixed>>
     */
    public function getProducts(int $promotionId, string $filter = 'all', int $limit = 500, int $offset = 0): array
    {
        $where = 'pp.promotion_id = ?';
        $params = [$promotionId];

        if ($filter === 'confirmed') {
            $where .= " AND pp.status = 'confirmed'";
        } elseif ($filter === 'excluded') {
            $where .= " AND pp.status = 'excluded'";
        } elseif ($filter === 'suggested') {
            $where .= " AND pp.status = 'suggested'";
        } elseif ($filter === 'pass') {
            $where .= " AND pp.gp_status = 'pass' AND pp.status != 'excluded'";
        } elseif ($filter === 'border') {
            $where .= " AND pp.gp_status = 'border' AND pp.status != 'excluded'";
        } elseif ($filter === 'fail') {
            $where .= " AND pp.gp_status = 'fail'";
        }

        $sql = "SELECT pp.*, p.slug AS local_slug, p.image AS local_image
                  FROM promotion_products pp
             LEFT JOIN products p ON p.id = pp.local_product_id
                 WHERE {$where}
              ORDER BY pp.gp_percent DESC
                 LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Live preview — calculate GP eligibility without touching the DB.
     *
     * $opts:
     *   - source       'top_sellers' (default) | 'erp_products'
     *   - from         YYYY-MM-DD (default 30 days ago)            top_sellers only
     *   - to           YYYY-MM-DD (default today)                  top_sellers only
     *   - branch_id    int (optional)                              top_sellers only
     *   - min_price    float (default 0)
     *   - abc          'A'|'B'|'C'|'D'|''
     *   - include_raw  bool (default false) — keep "(วัตถุดิบ)" rows
     *   - search       string
     *   - limit        int (default 200)
     *   - refresh      bool — bust cache
     *
     * @return array{
     *   price_per_item:float,
     *   min_gp:float,
     *   summary:array<string,int>,
     *   products:list<array<string,mixed>>,
     *   source:string,
     *   cached_at:?int,
     *   opts:array<string,mixed>
     * }
     */
    public function preview(float $promoPrice, int $itemsPerDeal, float $minGp, array $opts = []): array
    {
        $pricePerItem = $itemsPerDeal > 0 ? round($promoPrice / $itemsPerDeal, 4) : $promoPrice;
        $borderThreshold = 5.0;

        $opts = $this->normalizeOpts($opts);
        [$products, $source, $cachedAt] = $this->getCachedProductPool($opts);

        $search = trim((string) ($opts['search'] ?? ''));
        $needle = $search !== '' ? mb_strtolower($search) : '';
        $minPrice = (float) $opts['min_price'];
        $abc = (string) $opts['abc'];
        $includeRaw = (bool) $opts['include_raw'];

        $rows = [];
        $counts = ['pass' => 0, 'border' => 0, 'fail' => 0, 'no_cost' => 0, 'filtered' => 0];

        foreach ($products as $p) {
            $cost = $p['cost'];
            if ($cost === null || $cost <= 0) { $counts['no_cost']++; continue; }

            // Post-filters (cheap, applied without re-fetching the pool).
            if ($minPrice > 0 && ($p['regular_price'] === null || (float)$p['regular_price'] < $minPrice)) {
                $counts['filtered']++; continue;
            }
            if ($abc !== '' && strtoupper((string)($p['abc_branch'] ?? '')) !== strtoupper($abc)) {
                $counts['filtered']++; continue;
            }
            if (!$includeRaw && $this->looksLikeRawMaterial((string)($p['name'] ?? ''))) {
                $counts['filtered']++; continue;
            }
            if ($needle !== '') {
                $hay = mb_strtolower(($p['name'] ?? '') . ' ' . ($p['sku'] ?? ''));
                if (!str_contains($hay, $needle)) continue;
            }

            $gp = $pricePerItem > 0
                ? round(($pricePerItem - $cost) / $pricePerItem * 100, 2)
                : -999.0;
            $st = $this->classifyGp($gp, $minGp, $borderThreshold);
            $counts[$st]++;

            $rows[] = [
                'erp_product_id' => $p['erp_product_id'] ?? null,
                'local_product_id' => $p['local_product_id'] ?? null,
                'sku' => $p['sku'] ?? '',
                'name' => $p['name'] ?? '',
                'cost' => $cost,
                'regular_price' => $p['regular_price'] ?? null,
                'promo_price_per_item' => $pricePerItem,
                'gp_percent' => $gp,
                'gp_status' => $st,
                // Extra fields from top_sellers (null when source=erp_products).
                'abc_branch' => $p['abc_branch'] ?? null,
                'category' => $p['category'] ?? null,
                'qty_sold' => $p['qty_sold'] ?? null,
                'gp_pct_erp' => $p['gp_pct_erp'] ?? null,
            ];
        }

        usort($rows, fn ($a, $b) => $b['gp_percent'] <=> $a['gp_percent']);

        $limit = max(1, (int) $opts['limit']);
        $total = $counts['pass'] + $counts['border'] + $counts['fail'];
        return [
            'price_per_item' => $pricePerItem,
            'min_gp' => $minGp,
            'summary' => array_merge($counts, ['total' => $total]),
            'products' => array_slice($rows, 0, $limit),
            'source' => $source,
            'cached_at' => $cachedAt,
            'opts' => $opts,
        ];
    }

    /**
     * Apply defaults and clamp ranges to user-supplied preview options.
     */
    private function normalizeOpts(array $opts): array
    {
        $source = ($opts['source'] ?? '') === 'erp_products' ? 'erp_products' : 'top_sellers';
        $today  = date('Y-m-d');
        $from   = (string) ($opts['from'] ?? '');
        $to     = (string) ($opts['to'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-d', strtotime('-30 days'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = $today;

        $abc = strtoupper(trim((string) ($opts['abc'] ?? '')));
        if (!in_array($abc, ['A', 'B', 'C', 'D'], true)) $abc = '';

        return [
            'source'      => $source,
            'from'        => $from,
            'to'          => $to,
            'branch_id'   => isset($opts['branch_id']) && $opts['branch_id'] > 0 ? (int) $opts['branch_id'] : 0,
            'min_price'   => max(0.0, (float) ($opts['min_price'] ?? 0)),
            'abc'         => $abc,
            'include_raw' => !empty($opts['include_raw']),
            'search'      => trim((string) ($opts['search'] ?? '')),
            'limit'       => max(10, min(500, (int) ($opts['limit'] ?? 200))),
            'refresh'     => !empty($opts['refresh']),
        ];
    }

    private function looksLikeRawMaterial(string $name): bool
    {
        if ($name === '') return false;
        $needles = ['(วัตถุดิบ)', 'วัตถุดิบ)', '(วัตถุดิบ', '(RAW)', '(raw)'];
        foreach ($needles as $n) {
            if (mb_strpos($name, $n) !== false) return true;
        }
        return false;
    }

    /**
     * Session-cached product pool. Key includes source+date+branch so each
     * combo gets its own slot. Returns [$products, $source, $cachedAt].
     */
    private function getCachedProductPool(array $opts): array
    {
        $ttl = 600;
        if (session_status() === PHP_SESSION_NONE) @session_start();

        $poolKey = 'promo_engine_pool_' . md5(json_encode([
            $opts['source'], $opts['from'], $opts['to'], $opts['branch_id']
        ]));

        $now = time();
        if (
            empty($opts['refresh'])
            && isset($_SESSION[$poolKey])
            && is_array($_SESSION[$poolKey])
            && ($now - (int) ($_SESSION[$poolKey]['at'] ?? 0)) < $ttl
        ) {
            return [
                $_SESSION[$poolKey]['products'] ?? [],
                (string) ($_SESSION[$poolKey]['source'] ?? 'cache'),
                (int) ($_SESSION[$poolKey]['at'] ?? 0),
            ];
        }

        $products = $this->fetchProducts($opts);
        $source = empty($products) ? 'empty' : ($_SESSION['promo_engine_last_source'] ?? 'unknown');

        $_SESSION[$poolKey] = [
            'products' => $products,
            'source'   => $source,
            'at'       => $now,
        ];
        return [$products, $source, $now];
    }

    /**
     * Force-clear all cached product pools.
     */
    public function clearProductCache(): void
    {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        foreach (array_keys($_SESSION) as $k) {
            if (is_string($k) && str_starts_with($k, 'promo_engine_pool_')) {
                unset($_SESSION[$k]);
            }
        }
        unset($_SESSION['promo_engine_last_source']);
    }

    /**
     * Summary counts for a promotion.
     */
    public function getSummary(int $promotionId): array
    {
        $rows = $this->pdo->prepare("SELECT status, gp_status, COUNT(*) AS cnt
                FROM promotion_products WHERE promotion_id = ?
                GROUP BY status, gp_status")
            ->execute([$promotionId]) ? [] : [];

        $stmt = $this->pdo->prepare("SELECT status, gp_status, COUNT(*) AS cnt
                FROM promotion_products WHERE promotion_id = ?
                GROUP BY status, gp_status");
        $stmt->execute([$promotionId]);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $out = [
            'total' => 0,
            'by_status' => ['suggested' => 0, 'confirmed' => 0, 'excluded' => 0],
            'by_gp' => ['pass' => 0, 'border' => 0, 'fail' => 0],
            'avg_gp_confirmed' => null,
        ];
        foreach ($raw as $r) {
            $out['total'] += (int) $r['cnt'];
            $out['by_status'][$r['status']] = ($out['by_status'][$r['status']] ?? 0) + (int) $r['cnt'];
            $out['by_gp'][$r['gp_status']] = ($out['by_gp'][$r['gp_status']] ?? 0) + (int) $r['cnt'];
        }

        $avg = $this->pdo->prepare("SELECT ROUND(AVG(gp_percent),1) FROM promotion_products WHERE promotion_id = ? AND status = 'confirmed'");
        $avg->execute([$promotionId]);
        $out['avg_gp_confirmed'] = $avg->fetchColumn();

        return $out;
    }

    // ── Product fetch (multi-source dispatcher) ─────────────────────────

    /**
     * Fetch the product pool for a given source.
     *
     * Sources:
     *   - top_sellers  → ERP sales/top_products (cost_per_unit from real bills)
     *   - erp_products → ERP products/list (purchase cost / fallback)
     *   - local        → website products table
     *
     * @param array<string,mixed> $opts (already normalized)
     * @return list<array<string,mixed>>
     */
    private function fetchProducts(array $opts = []): array
    {
        $source = 'empty';
        $products = [];

        $requested = (string) ($opts['source'] ?? 'top_sellers');

        try {
            if ($requested === 'top_sellers') {
                $products = $this->fetchTopSellersWithCost(
                    (string) $opts['from'],
                    (string) $opts['to'],
                    (int) $opts['branch_id']
                );
                if (!empty($products)) $source = 'top_sellers';
            }
        } catch (Throwable $e) {
            // fall through to erp_products
        }

        if (empty($products)) {
            try {
                $products = $this->fetchErpCatalogWithCost();
                if (!empty($products)) $source = 'erp_products';
            } catch (Throwable $e) {
                // fall through to local
            }
        }

        if (empty($products)) {
            $products = $this->fetchLocalProducts();
            if (!empty($products)) $source = 'local';
        }

        if (!empty($products) && $source !== 'local') {
            $this->matchLocalIds($products);
        }

        if (session_status() === PHP_SESSION_NONE) @session_start();
        $_SESSION['promo_engine_last_source'] = $source;

        return $products;
    }

    /**
     * Pull top-selling SKUs (cost_per_unit from real POS bills).
     *
     * @return list<array<string,mixed>>
     */
    private function fetchTopSellersWithCost(string $from, string $to, int $branchId = 0, int $limit = 1000): array
    {
        $client = new ErpClient();
        if (!$client->isConfigured()) return [];

        $params = ['from' => $from, 'to' => $to, 'limit' => $limit];
        if ($branchId > 0) $params['branch_id'] = $branchId;

        $resp = $client->get('sales', 'top_products', $params);
        $rows = is_array($resp['data'] ?? null) ? $resp['data'] : [];

        $out = [];
        foreach ($rows as $r) {
            if (!is_array($r)) continue;
            $cost = $this->parseNum($r['cost_per_unit'] ?? $r['cost'] ?? null);
            if ($cost === null || $cost <= 0) continue;
            $out[] = [
                'erp_product_id'   => (int) ($r['product_id'] ?? $r['id'] ?? 0) ?: null,
                'local_product_id' => null,
                'sku'              => trim((string) ($r['sku'] ?? '')),
                'name'             => trim((string) ($r['product_name'] ?? $r['name'] ?? '')),
                'cost'             => $cost,
                'regular_price'    => $this->parseNum($r['price'] ?? null),
                'abc_branch'       => trim((string) ($r['abc_branch'] ?? '')),
                'category'         => trim((string) ($r['category'] ?? '')),
                'qty_sold'         => $this->parseNum($r['qty_sold'] ?? $r['quantity_sold'] ?? null),
                'gp_pct_erp'       => $this->parseNum($r['gp_pct'] ?? null),
            ];
        }
        return $out;
    }

    /**
     * Pull from products/list (purchase cost) — used as fallback for SKUs
     * that have never been sold yet.
     *
     * @return list<array<string,mixed>>
     */
    private function fetchErpCatalogWithCost(): array
    {
        $client = new ErpClient();
        if (!$client->isConfigured()) return [];

        $products = [];
        $pageSize = 500;
        $page = 1;
        $maxPages = 40;

        while ($page <= $maxPages) {
            $resp = $client->get('products', 'list', [
                'page' => $page,
                'limit' => $pageSize,
                'include_cost' => 1,
            ]);
            $rows = is_array($resp['data'] ?? null) ? $resp['data'] : [];
            if (empty($rows)) break;

            foreach ($rows as $r) {
                if (!is_array($r)) continue;
                // Prefer cost_sales (selling cost / COGS) when available, fallback to cost.
                $costSales = $this->parseNum($r['cost_sales'] ?? null);
                $cost = ($costSales !== null && $costSales > 0)
                    ? $costSales
                    : $this->parseNum($r['cost'] ?? $r['purchase_price'] ?? null);
                if ($cost === null || $cost <= 0) continue;
                $products[] = [
                    'erp_product_id'   => (int) ($r['id'] ?? 0) ?: null,
                    'local_product_id' => null,
                    'sku'              => trim((string) ($r['sku'] ?? $r['barcode'] ?? '')),
                    'name'             => trim((string) ($r['name'] ?? $r['name_en'] ?? $r['name_th'] ?? '')),
                    'cost'             => $cost,
                    'regular_price'    => $this->parseNum($r['price'] ?? $r['sale_price'] ?? null),
                    'abc_branch'       => trim((string) ($r['abc_branch'] ?? '')),
                    'category'         => trim((string) ($r['category'] ?? '')),
                    'qty_sold'         => null,
                    'gp_pct_erp'       => null,
                ];
            }

            if (count($rows) < $pageSize) break;
            $page++;
        }
        return $products;
    }

    /** @return list<array<string, mixed>> */
    private function fetchLocalProducts(): array
    {
        try {
            $hasCost = true;
            try { $this->pdo->query('SELECT cost FROM products LIMIT 1'); }
            catch (Throwable $e) { $hasCost = false; }

            $costCol = $hasCost ? 'p.cost' : 'NULL';
            $sql = "SELECT p.id AS local_product_id,
                           p.erp_product_id,
                           p.erp_sku AS sku,
                           COALESCE(p.name_en, p.name_th, p.name) AS name,
                           {$costCol} AS cost,
                           p.price AS regular_price
                      FROM products p
                     WHERE p.is_active = 1";
            $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            $out = [];
            foreach ($rows as $r) {
                $cost = $this->parseNum($r['cost']);
                if ($cost === null || $cost <= 0) continue;
                $out[] = [
                    'erp_product_id' => $r['erp_product_id'] ? (int) $r['erp_product_id'] : null,
                    'local_product_id' => (int) $r['local_product_id'],
                    'sku' => (string) ($r['sku'] ?? ''),
                    'name' => (string) ($r['name'] ?? ''),
                    'cost' => $cost,
                    'regular_price' => $this->parseNum($r['regular_price']),
                ];
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Enrich ERP rows with local product IDs via erp_product_id / sku match. */
    private function matchLocalIds(array &$products): void
    {
        try {
            $erpIds = array_values(array_filter(array_map(fn ($p) => $p['erp_product_id'], $products)));
            $skus = array_values(array_filter(array_map(fn ($p) => $p['sku'], $products)));
            if (!$erpIds && !$skus) return;

            $p1 = $erpIds ? implode(',', array_fill(0, count($erpIds), '?')) : 'NULL';
            $p2 = $skus ? implode(',', array_fill(0, count($skus), '?')) : 'NULL';
            $stmt = $this->pdo->prepare(
                "SELECT id, erp_product_id, erp_sku FROM products
                  WHERE erp_product_id IN ($p1) OR erp_sku IN ($p2)"
            );
            $stmt->execute(array_merge($erpIds, $skus));
            $localMap = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ($row['erp_product_id']) $localMap['id:' . (int) $row['erp_product_id']] = (int) $row['id'];
                if ($row['erp_sku']) $localMap['sku:' . $row['erp_sku']] = (int) $row['id'];
            }
            foreach ($products as &$p) {
                $p['local_product_id'] =
                    $localMap['id:' . (int) $p['erp_product_id']] ??
                    ($p['sku'] ? ($localMap['sku:' . $p['sku']] ?? null) : null);
            }
            unset($p);
        } catch (Throwable $e) { /* ignore */ }
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function classifyGp(float $gp, float $min, float $borderThreshold): string
    {
        if ($gp >= $min) return 'pass';
        if ($gp >= $min - $borderThreshold) return 'border';
        return 'fail';
    }

    private function parseNum($v): ?float
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) return (float) $v;
        $clean = preg_replace('/[^\d.\-]/', '', (string) $v);
        return $clean !== '' ? (float) $clean : null;
    }

    private function getPromotion(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM promotions WHERE id = ?");
        $stmt->execute([$id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }
}

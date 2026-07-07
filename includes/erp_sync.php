<?php
declare(strict_types=1);

require_once __DIR__ . '/erp_client.php';
require_once __DIR__ . '/erp_price_markup.php';

/**
 * ERP → website sync orchestrator.
 *
 * Smart Field Rules (Phase 1):
 *   1. INSERT only ERP rows with enable='Y' AND (sell_online='Y' OR override disabled).
 *   2. ERP-owned fields (always overwritten): erp_price, cost, barcode, is_active.
 *      Web price = erp_apply_price_markup(erp_price, category_id) unless price_override=1.
 *   3. Insert-only fields (set on INSERT, ignored on UPDATE unless override flag is 0):
 *        - name (unless name_override=1)
 *   4. Images are web-owned — never synced from ERP.
 *   5. Web-owned fields (never touched): name_th, name_cn, description_*, seo_*,
 *      is_featured, is_new, deal_group_id, wholesale_price, image, product_images, etc.
 *
 * Logs every run into erp_sync_log; bumps settings keys
 *   erp_sync_<job>_last_run_at / _last_status / _last_message
 */
final class ErpSync
{
    private PDO $pdo;
    private ErpClient $client;

    public function __construct(PDO $pdo, ?ErpClient $client = null)
    {
        $this->pdo = $pdo;
        $this->client = $client ?? new ErpClient(
            null,
            null,
            max(5, (int) (function_exists('setting') ? setting('erp_sync_timeout_seconds', '30') : 30))
        );
    }

    public function client(): ErpClient
    {
        return $this->client;
    }

    // =================================================================
    // PRODUCTS
    // =================================================================

    /**
     * Sync every ERP product in pages.
     *
     * @param string $triggeredBy "cron" or "manual:<admin_id>"
     * @return array{ok: bool, log_id: int, inserted: int, updated: int, skipped: int, failed: int, fetched: int, message: string}
     */
    public function syncProducts(string $triggeredBy = 'cron'): array
    {
        $logId = $this->openLog('products', $triggeredBy);
        $stats = ['fetched' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $errors = [];

        try {
            products_ensure_markup_columns();
            categories_ensure_markup_columns();
            $onlySellOnline = $this->settingBool('erp_sync_only_sell_online', true);
            $defaultCategoryId = $this->resolveDefaultCategoryId();
            $defaultStock = max(0, (int) $this->settingStr('erp_sync_default_stock', '999'));
            $pageSize = max(50, min(500, (int) $this->settingStr('erp_sync_page_size', '200')));

            if ($defaultCategoryId <= 0) {
                throw new RuntimeException('Set a fallback category in ERP settings before running sync.');
            }

            $categoryMap = $this->loadCategoryMap();

            foreach ($this->client->paginate('products', 'list', ['all' => 1], $pageSize) as $page) {
                foreach ($page as $row) {
                    $stats['fetched']++;
                    try {
                        $result = $this->upsertProductRow($row, $categoryMap, $defaultCategoryId, $defaultStock, $onlySellOnline);
                        $stats[$result]++;
                    } catch (Throwable $e) {
                        $stats['failed']++;
                        $errors[] = sprintf('SKU %s: %s', (string) ($row['sku'] ?? '?'), $e->getMessage());
                        if (count($errors) > 50) {
                            $errors[] = '... (more errors suppressed)';
                            break 2;
                        }
                    }
                }
            }

            $status = $stats['failed'] > 0 ? 'partial' : 'success';
            $message = sprintf(
                'Fetched %d, inserted %d, updated %d, skipped %d, failed %d.',
                $stats['fetched'], $stats['inserted'], $stats['updated'], $stats['skipped'], $stats['failed']
            );
            if ($errors) {
                $message .= ' First errors: ' . implode(' | ', array_slice($errors, 0, 3));
            }

            $this->closeLog($logId, $status, $stats, $errors ? implode("\n", $errors) : null);
            $this->bumpSetting('products', $status, $message);

            return [
                'ok' => true,
                'log_id' => $logId,
                'inserted' => $stats['inserted'],
                'updated' => $stats['updated'],
                'skipped' => $stats['skipped'],
                'failed' => $stats['failed'],
                'fetched' => $stats['fetched'],
                'message' => $message,
            ];
        } catch (Throwable $e) {
            $this->closeLog($logId, 'error', $stats, $e->getMessage());
            $this->bumpSetting('products', 'error', $e->getMessage());
            return [
                'ok' => false,
                'log_id' => $logId,
                'inserted' => $stats['inserted'],
                'updated' => $stats['updated'],
                'skipped' => $stats['skipped'],
                'failed' => $stats['failed'] ?: 1,
                'fetched' => $stats['fetched'],
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param array<string, mixed> $row Raw ERP product row.
     * @param array<string, int> $categoryMap Cached map: "<erp_cat_id>:<erp_subcat_id>" → local category id (or "<erp_cat_id>:0" fallback).
     * @return 'inserted'|'updated'|'skipped'
     */
    private function upsertProductRow(array $row, array $categoryMap, int $defaultCategoryId, int $defaultStock, bool $onlySellOnline): string
    {
        $erpId = (int) ($row['id'] ?? 0);
        $erpSku = trim((string) ($row['sku'] ?? ''));
        if ($erpSku === '') {
            return 'skipped';
        }

        $enable = strtoupper(trim((string) ($row['enable'] ?? 'Y'))) === 'Y';
        $sellOnline = strtoupper(trim((string) ($row['sell_online'] ?? 'N'))) === 'Y';

        // Look up existing row by erp_product_id first, then by erp_sku.
        $existing = null;
        if ($erpId > 0) {
            $stmt = $this->pdo->prepare('SELECT * FROM products WHERE erp_product_id = ? LIMIT 1');
            $stmt->execute([$erpId]);
            $existing = $stmt->fetch();
        }
        if (!$existing) {
            $stmt = $this->pdo->prepare('SELECT * FROM products WHERE erp_sku = ? LIMIT 1');
            $stmt->execute([$erpSku]);
            $existing = $stmt->fetch();
        }

        $now = date('Y-m-d H:i:s');

        if (!$existing) {
            // ----- INSERT -----
            if ($onlySellOnline && !$sellOnline) {
                $this->touchErpLastSeen($erpId, $erpSku, $now);
                return 'skipped';
            }
            if (!$enable) {
                $this->touchErpLastSeen($erpId, $erpSku, $now);
                return 'skipped';
            }

            $categoryId = $this->resolveCategoryId($row, $categoryMap, $defaultCategoryId);
            $name = $this->pickName($row);
            $slug = $this->buildSlug($name, $erpSku);
            $erpPrice = (float) ($row['price'] ?? 0);
            $webPrice = erp_apply_price_markup($erpPrice, $categoryId);
            $cost = (float) ($row['cost'] ?? 0);
            $barcode = trim((string) ($row['barcode'] ?? ''));

            try {
                $ins = $this->pdo->prepare('
                    INSERT INTO products
                        (erp_sku, erp_product_id, barcode, category_id, name, slug, description,
                         price, erp_price, cost, stock, image,
                         is_active, is_synced_from_erp, name_override, image_override, price_override,
                         erp_last_seen_at, last_synced_at, created_at)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,0,0,0,?,?,NOW())
                ');
                $ins->execute([
                    $erpSku,
                    $erpId ?: null,
                    $barcode !== '' ? $barcode : null,
                    $categoryId,
                    $name,
                    $slug,
                    (string) ($row['detail'] ?? ''),
                    $webPrice,
                    $erpPrice > 0 ? $erpPrice : null,
                    $cost,
                    $defaultStock,
                    '',
                    1,
                    $now,
                    $now,
                ]);
                return 'inserted';
            } catch (PDOException $e) {
                // Duplicate slug or unique violation — retry with shorter unique slug.
                if ((int) $e->getCode() === 23000) {
                    $slug = $this->buildSlug($name, $erpSku . '-' . substr((string) microtime(true), -4));
                    $ins->execute([
                        $erpSku, $erpId ?: null, $barcode !== '' ? $barcode : null,
                        $categoryId, $name, $slug, (string) ($row['detail'] ?? ''),
                        $webPrice, $erpPrice > 0 ? $erpPrice : null, $cost, $defaultStock, '',
                        1, $now, $now,
                    ]);
                    return 'inserted';
                }
                throw $e;
            }
        }

        // ----- UPDATE (Smart Field Rules) -----
        $set = [];
        $bind = [];

        $erpPrice = (float) ($row['price'] ?? $existing['erp_price'] ?? $existing['price'] ?? 0);
        $categoryId = (int) ($existing['category_id'] ?? 0);

        // ERP reference price (always updated).
        if (array_key_exists('erp_price', $existing)) {
            $set[] = 'erp_price = ?';
            $bind[] = $erpPrice > 0 ? $erpPrice : null;
        }
        // Web retail price: manual lock, custom image = ERP raw, else markup.
        if ((int) ($existing['price_override'] ?? 0) === 1) {
            // keep admin-set price
        } elseif ((int) ($existing['image_override'] ?? 0) === 1) {
            $set[] = 'price = ?';
            $bind[] = $erpPrice > 0 ? $erpPrice : (float) ($existing['price'] ?? 0);
        } else {
            $set[] = 'price = ?';
            $bind[] = erp_apply_price_markup($erpPrice, $categoryId);
        }
        if (array_key_exists('cost', $existing)) {
            $set[] = 'cost = ?'; $bind[] = (float) ($row['cost'] ?? $existing['cost']);
        }
        $newBarcode = trim((string) ($row['barcode'] ?? ''));
        if ($newBarcode !== '') {
            $set[] = 'barcode = ?'; $bind[] = $newBarcode;
        }
        // ERP "enable=N" forces inactive; "Y" only flips inactive→active if admin
        // never manually disabled it. Simplest: mirror enable directly.
        $set[] = 'is_active = ?'; $bind[] = $enable ? 1 : 0;

        // Backfill erp_product_id when matched via erp_sku only.
        if ($erpId > 0 && (int) ($existing['erp_product_id'] ?? 0) !== $erpId) {
            $set[] = 'erp_product_id = ?'; $bind[] = $erpId;
        }

        // Insert-only fields: only refresh if web hasn't overridden.
        if ((int) ($existing['name_override'] ?? 0) !== 1) {
            $newName = $this->pickName($row);
            if ($newName !== '' && $newName !== (string) $existing['name']) {
                $set[] = 'name = ?'; $bind[] = $newName;
            }
        }
        // Images are web-owned — never synced from ERP.

        $set[] = 'erp_last_seen_at = ?'; $bind[] = $now;
        $set[] = 'last_synced_at = ?'; $bind[] = $now;

        $bind[] = (int) $existing['id'];
        $sql = 'UPDATE products SET ' . implode(', ', $set) . ' WHERE id = ?';
        $this->pdo->prepare($sql)->execute($bind);
        return 'updated';
    }

    /**
     * Mark erp_last_seen_at even when skipping (so we can tell "missing from feed" later).
     */
    private function touchErpLastSeen(int $erpId, string $erpSku, string $now): void
    {
        if ($erpId > 0) {
            $stmt = $this->pdo->prepare('UPDATE products SET erp_last_seen_at = ? WHERE erp_product_id = ?');
            $stmt->execute([$now, $erpId]);
        }
        if ($erpSku !== '') {
            $stmt = $this->pdo->prepare('UPDATE products SET erp_last_seen_at = ? WHERE erp_sku = ?');
            $stmt->execute([$now, $erpSku]);
        }
    }

    /**
     * Reset web-side overrides for a product so the next sync refills name/image from ERP.
     */
    public function resetProductOverrides(int $productId): bool
    {
        products_ensure_markup_columns();
        $stmt = $this->pdo->prepare('UPDATE products SET name_override = 0, price_override = 0 WHERE id = ?');
        return $stmt->execute([$productId]);
    }

    // =================================================================
    // BRANCHES
    // =================================================================

    /**
     * Sync ERP branches → erp_branch_map (and optionally upsert store_locations).
     *
     * @return array{ok: bool, log_id: int, inserted: int, updated: int, skipped: int, failed: int, fetched: int, message: string}
     */
    public function syncBranches(string $triggeredBy = 'cron'): array
    {
        $logId = $this->openLog('branches', $triggeredBy);
        $stats = ['fetched' => 0, 'inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];

        try {
            $resp = $this->client->get('branches', 'list');
            $rows = is_array($resp['data'] ?? null) ? $resp['data'] : [];
            $now = date('Y-m-d H:i:s');

            foreach ($rows as $row) {
                $stats['fetched']++;
                $erpId = (int) ($row['id'] ?? 0);
                if ($erpId <= 0) { $stats['skipped']++; continue; }

                $shortcode = trim((string) ($row['shortcode'] ?? ''));
                $code = trim((string) ($row['code'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));
                $nameEn = trim((string) ($row['name_en'] ?? ''));
                if ($shortcode === 'Sticker pr' || stripos($name, '_DEMO') !== false) {
                    // Skip ERP fixtures (sticker price holder + demo branches).
                    $stats['skipped']++;
                    continue;
                }

                $existing = $this->pdo->prepare('SELECT * FROM erp_branch_map WHERE erp_branch_id = ? LIMIT 1');
                $existing->execute([$erpId]);
                $row0 = $existing->fetch();

                if (!$row0) {
                    $this->pdo->prepare('
                        INSERT INTO erp_branch_map
                            (erp_branch_id, erp_branch_code, erp_shortcode, erp_name, auto_synced_at, created_at)
                        VALUES (?,?,?,?,?,NOW())
                    ')->execute([$erpId, $code, $shortcode, $name !== '' ? $name : $nameEn, $now]);
                    $stats['inserted']++;
                } else {
                    $this->pdo->prepare('
                        UPDATE erp_branch_map
                           SET erp_branch_code = ?, erp_shortcode = ?, erp_name = ?, auto_synced_at = ?
                         WHERE erp_branch_id = ?
                    ')->execute([$code, $shortcode, $name !== '' ? $name : $nameEn, $now, $erpId]);
                    $stats['updated']++;
                }
            }

            $message = sprintf(
                'Fetched %d, inserted %d, updated %d, skipped %d.',
                $stats['fetched'], $stats['inserted'], $stats['updated'], $stats['skipped']
            );
            $this->closeLog($logId, 'success', $stats, null);
            $this->bumpSetting('branches', 'success', $message);

            return [
                'ok' => true,
                'log_id' => $logId,
                'inserted' => $stats['inserted'],
                'updated' => $stats['updated'],
                'skipped' => $stats['skipped'],
                'failed' => 0,
                'fetched' => $stats['fetched'],
                'message' => $message,
            ];
        } catch (Throwable $e) {
            $this->closeLog($logId, 'error', $stats, $e->getMessage());
            $this->bumpSetting('branches', 'error', $e->getMessage());
            return [
                'ok' => false,
                'log_id' => $logId,
                'inserted' => $stats['inserted'],
                'updated' => $stats['updated'],
                'skipped' => $stats['skipped'],
                'failed' => 1,
                'fetched' => $stats['fetched'],
                'message' => $e->getMessage(),
            ];
        }
    }

    // =================================================================
    // INTERNALS
    // =================================================================

    private function openLog(string $jobType, string $triggeredBy): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO erp_sync_log (job_type, started_at, status, triggered_by)
            VALUES (?, NOW(), "running", ?)
        ');
        $stmt->execute([$jobType, $triggeredBy]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array{fetched:int, inserted:int, updated:int, skipped:int, failed:int} $stats
     */
    private function closeLog(int $logId, string $status, array $stats, ?string $errorMessage): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE erp_sync_log
               SET finished_at = NOW(), status = ?, items_fetched = ?, items_inserted = ?,
                   items_updated = ?, items_skipped = ?, items_failed = ?, error_message = ?
             WHERE id = ?
        ');
        $stmt->execute([
            $status,
            (int) ($stats['fetched'] ?? 0),
            (int) ($stats['inserted'] ?? 0),
            (int) ($stats['updated'] ?? 0),
            (int) ($stats['skipped'] ?? 0),
            (int) ($stats['failed'] ?? 0),
            $errorMessage,
            $logId,
        ]);
    }

    private function bumpSetting(string $job, string $status, string $message): void
    {
        $now = date('Y-m-d H:i:s');
        $keys = [
            'erp_sync_' . $job . '_last_run_at' => $now,
            'erp_sync_' . $job . '_last_status' => $status,
            'erp_sync_' . $job . '_last_message' => $message,
        ];
        $stmt = $this->pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($keys as $k => $v) {
            $stmt->execute([$k, $v]);
        }
    }

    /**
     * @return array<string, int>  "erp_cat_id:erp_subcat_id" → local_category_id
     */
    private function loadCategoryMap(): array
    {
        $out = [];
        $rows = $this->pdo->query('SELECT erp_cat_id, erp_subcat_id, local_category_id FROM erp_category_map WHERE local_category_id IS NOT NULL')->fetchAll();
        foreach ($rows as $r) {
            $key = (int) $r['erp_cat_id'] . ':' . (int) $r['erp_subcat_id'];
            $out[$key] = (int) $r['local_category_id'];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, int> $categoryMap
     */
    private function resolveCategoryId(array $row, array $categoryMap, int $fallbackId): int
    {
        $cat = (int) ($row['cat_id'] ?? 0);
        $sub = (int) ($row['subcat_id'] ?? 0);
        if (isset($categoryMap[$cat . ':' . $sub])) return $categoryMap[$cat . ':' . $sub];
        if (isset($categoryMap[$cat . ':0'])) return $categoryMap[$cat . ':0'];

        // Record an unmapped pairing so admin can resolve later.
        if ($cat > 0) {
            $label = trim((string) ($row['category'] ?? '') . (isset($row['sub_category']) && $row['sub_category'] ? ' / ' . $row['sub_category'] : ''));
            try {
                $this->pdo->prepare('
                    INSERT INTO erp_category_map (erp_cat_id, erp_subcat_id, erp_label, local_category_id)
                    VALUES (?, ?, ?, NULL)
                    ON DUPLICATE KEY UPDATE erp_label = VALUES(erp_label)
                ')->execute([$cat, $sub, $label !== '' ? $label : null]);
            } catch (Throwable $e) { /* non-fatal */ }
        }
        return $fallbackId;
    }

    private function resolveDefaultCategoryId(): int
    {
        $id = (int) $this->settingStr('erp_sync_default_category_id', '');
        if ($id > 0) {
            $stmt = $this->pdo->prepare('SELECT id FROM categories WHERE id = ? AND is_active = 1');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn()) return $id;
        }
        // Fall back to the first active category.
        $first = $this->pdo->query('SELECT id FROM categories WHERE is_active = 1 ORDER BY sort_order, id LIMIT 1')->fetchColumn();
        return (int) $first;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function pickName(array $row): string
    {
        // Prefer English name (cleaner), fall back to local name.
        $en = trim((string) ($row['name_en'] ?? ''));
        if ($en !== '') return $en;
        $name = trim((string) ($row['name'] ?? ''));
        return $name !== '' ? $name : 'Untitled product';
    }

    /**
     * @param array<string, mixed> $row
     */
    private function extractImageUrl(array $row): string
    {
        $url = trim((string) ($row['image_url'] ?? ''));
        if ($url !== '') return $url;
        $rel = trim((string) ($row['image'] ?? ''));
        return $rel !== '' ? $rel : '';
    }

    private function buildSlug(string $name, string $suffix): string
    {
        $base = function_exists('slugify') ? slugify($name) : strtolower(preg_replace('~[^a-z0-9]+~i', '-', $name));
        $base = trim((string) $base, '-');
        if ($base === '') $base = 'item';
        return substr($base . '-' . strtolower($suffix), 0, 190);
    }

    private function settingStr(string $key, string $default): string
    {
        return function_exists('setting') ? (string) setting($key, $default) : $default;
    }

    private function settingBool(string $key, bool $default): bool
    {
        $v = $this->settingStr($key, $default ? '1' : '0');
        return $v === '1' || strtolower($v) === 'true' || strtolower($v) === 'yes';
    }
}

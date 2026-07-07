<?php
declare(strict_types=1);

/**
 * ERP retail price → storefront price (global + per-category markup + rounding).
 */

function erp_price_markup_modes(): array
{
    return [
        'none'    => 'No markup (ERP price as-is)',
        'percent' => 'Percentage only (+%)',
        'fixed'   => 'Fixed amount only (+฿)',
        'both'    => 'Percentage + fixed amount',
    ];
}

function erp_price_round_modes(): array
{
    return [
        'nearest' => 'Round to nearest baht',
        'ceil'    => 'Round up (full baht)',
        'floor'   => 'Round down (full baht)',
        'up9'     => 'Round up to …9 (e.g. 112 → 119)',
        'up5'     => 'Round up to …5 or …0',
    ];
}

function erp_normalize_markup_mode(?string $mode): string
{
    $mode = strtolower(trim((string) $mode));
    $allowed = array_keys(erp_price_markup_modes());

    return in_array($mode, $allowed, true) ? $mode : 'both';
}

function erp_normalize_round_mode(?string $mode): string
{
    $mode = strtolower(trim((string) $mode));
    $allowed = array_keys(erp_price_round_modes());

    return in_array($mode, $allowed, true) ? $mode : 'nearest';
}

function erp_table_has_column(string $table, string $column): bool
{
    global $pdo;
    try {
        $st = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '` LIKE ' . $pdo->quote($column));

        return $st && (bool) $st->fetch();
    } catch (Throwable $e) {
        return false;
    }
}

function erp_add_column_if_missing(string $table, string $column, string $definition, ?string $after = null): void
{
    global $pdo;
    if (erp_table_has_column($table, $column)) {
        return;
    }
    $safeTable = str_replace('`', '', $table);
    $sql = 'ALTER TABLE `' . $safeTable . '` ADD COLUMN `' . str_replace('`', '', $column) . '` ' . $definition;
    if ($after !== null && erp_table_has_column($table, $after)) {
        $sql .= ' AFTER `' . str_replace('`', '', $after) . '`';
    }
    $pdo->exec($sql);
}

function products_ensure_markup_columns(): bool
{
    global $pdo;
    static $done = false;
    if ($done) {
        return true;
    }
    try {
        $afterErpPrice = erp_table_has_column('products', 'cost') ? 'cost' : 'price';
        erp_add_column_if_missing('products', 'erp_price', "DECIMAL(10,2) NULL COMMENT 'Last ERP retail price'", $afterErpPrice);

        $afterOverride = 'price';
        foreach (['image_override', 'name_override', 'is_synced_from_erp', 'price'] as $candidate) {
            if (erp_table_has_column('products', $candidate)) {
                $afterOverride = $candidate;
                break;
            }
        }
        erp_add_column_if_missing(
            'products',
            'price_override',
            "TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=do not overwrite price on sync'",
            $afterOverride
        );

        if (!erp_table_has_column('products', 'erp_price')) {
            throw new RuntimeException('Could not add products.erp_price. Import database_erp_price_markup.sql in phpMyAdmin.');
        }

        $done = true;

        return true;
    } catch (Throwable $e) {
        throw new RuntimeException('Product markup migration failed: ' . $e->getMessage(), 0, $e);
    }
}

function categories_ensure_markup_columns(): bool
{
    global $pdo;
    static $done = false;
    if ($done) {
        return true;
    }
    try {
        if (!erp_table_has_column('categories', 'erp_markup_use_global')) {
            $after = erp_table_has_column('categories', 'is_active') ? 'is_active' : null;
            erp_add_column_if_missing('categories', 'erp_markup_use_global', 'TINYINT(1) NOT NULL DEFAULT 1', $after);
            erp_add_column_if_missing('categories', 'erp_markup_mode', 'VARCHAR(20) NULL', 'erp_markup_use_global');
            erp_add_column_if_missing('categories', 'erp_markup_percent', 'DECIMAL(6,2) NULL', 'erp_markup_mode');
            erp_add_column_if_missing('categories', 'erp_markup_fixed', 'DECIMAL(10,2) NULL', 'erp_markup_percent');
            erp_add_column_if_missing('categories', 'erp_markup_round', 'VARCHAR(20) NULL', 'erp_markup_fixed');
        }
        $done = true;

        return true;
    } catch (Throwable $e) {
        throw new RuntimeException('Category markup migration failed: ' . $e->getMessage(), 0, $e);
    }
}

/** @return array{mode:string, percent:float, fixed:float, round:string, source:string} */
function erp_global_price_markup_rules(): array
{
    $mode = erp_normalize_markup_mode(function_exists('setting') ? (string) setting('erp_price_markup_mode', 'both') : 'both');
    $percent = max(0, (float) (function_exists('setting') ? setting('erp_price_markup_percent', '0') : 0));
    $fixed = max(0, (float) (function_exists('setting') ? setting('erp_price_markup_fixed', '0') : 0));
    $round = erp_normalize_round_mode(function_exists('setting') ? (string) setting('erp_price_markup_round', 'nearest') : 'nearest');

    return [
        'mode'    => $mode,
        'percent' => $percent,
        'fixed'   => $fixed,
        'round'   => $round,
        'source'  => 'global',
    ];
}

/**
 * @param array<string, mixed>|null $categoryRow
 * @return array{mode:string, percent:float, fixed:float, round:string, source:string, category_id:int, category_name:string}
 */
function erp_price_markup_rules_for_category(int $categoryId, ?array $categoryRow = null): array
{
    global $pdo;
    categories_ensure_markup_columns();

    $global = erp_global_price_markup_rules();
    if ($categoryId <= 0) {
        return $global + ['category_id' => 0, 'category_name' => ''];
    }

    if ($categoryRow === null) {
        try {
            $st = $pdo->prepare('SELECT id, name, erp_markup_use_global, erp_markup_mode, erp_markup_percent, erp_markup_fixed, erp_markup_round FROM categories WHERE id = ? LIMIT 1');
            $st->execute([$categoryId]);
            $categoryRow = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $categoryRow = null;
        }
    }

    if (!$categoryRow || (int) ($categoryRow['erp_markup_use_global'] ?? 1) === 1) {
        return $global + [
            'category_id'   => $categoryId,
            'category_name' => (string) ($categoryRow['name'] ?? ''),
        ];
    }

    $round = trim((string) ($categoryRow['erp_markup_round'] ?? ''));
    if ($round === '') {
        $round = $global['round'];
    }

    return [
        'mode'          => erp_normalize_markup_mode((string) ($categoryRow['erp_markup_mode'] ?? $global['mode'])),
        'percent'       => max(0, (float) ($categoryRow['erp_markup_percent'] ?? $global['percent'])),
        'fixed'         => max(0, (float) ($categoryRow['erp_markup_fixed'] ?? $global['fixed'])),
        'round'         => erp_normalize_round_mode($round),
        'source'        => 'category',
        'category_id'   => $categoryId,
        'category_name' => (string) ($categoryRow['name'] ?? ''),
    ];
}

function erp_round_price(float $amount, string $roundMode): float
{
    if ($amount <= 0) {
        return 0.0;
    }
    $roundMode = erp_normalize_round_mode($roundMode);

    if ($roundMode === 'up9') {
        $base = (int) floor($amount);
        $candidate = (int) (floor($base / 10) * 10 + 9);
        if ($candidate < $base) {
            $candidate += 10;
        }

        return (float) $candidate;
    }

    return match ($roundMode) {
        'ceil'  => (float) ceil($amount),
        'floor' => (float) floor($amount),
        'up5'   => (float) (ceil($amount / 5) * 5),
        default => (float) round($amount, 0),
    };
}

/** Apply markup rules (before rounding). */
function erp_calc_markup_amount(float $erpPrice, array $rules): float
{
    if ($erpPrice <= 0) {
        return 0.0;
    }
    $mode = erp_normalize_markup_mode($rules['mode'] ?? 'both');
    $percent = max(0, (float) ($rules['percent'] ?? 0));
    $fixed = max(0, (float) ($rules['fixed'] ?? 0));

    $amount = $erpPrice;
    if ($mode === 'percent' || $mode === 'both') {
        $amount = $erpPrice * (1 + $percent / 100);
    }
    if ($mode === 'fixed' || $mode === 'both') {
        $amount += $fixed;
    }

    return max(0, $amount);
}

function erp_apply_price_markup(float $erpPrice, int $categoryId): float
{
    if ($erpPrice <= 0) {
        return 0.0;
    }
    $rules = erp_price_markup_rules_for_category($categoryId);
    if (($rules['mode'] ?? 'none') === 'none') {
        return erp_round_price($erpPrice, $rules['round']);
    }
    $raw = erp_calc_markup_amount($erpPrice, $rules);

    return erp_round_price($raw, $rules['round']);
}

/** Custom image on product → sell at ERP price (no markup). Manual price edit → caller skips update. */
function erp_web_price_from_erp(float $erpPrice, int $categoryId, bool $imageOverride): float
{
    if ($erpPrice <= 0) {
        return 0.0;
    }
    if ($imageOverride) {
        return $erpPrice;
    }

    return erp_apply_price_markup($erpPrice, $categoryId);
}

function erp_price_markup_summary(array $rules): string
{
    $parts = [];
    $mode = $rules['mode'] ?? 'both';
    if ($mode === 'percent' || $mode === 'both') {
        $parts[] = '+' . rtrim(rtrim(number_format((float) ($rules['percent'] ?? 0), 2), '0'), '.') . '%';
    }
    if ($mode === 'fixed' || $mode === 'both') {
        $parts[] = '+฿' . number_format((float) ($rules['fixed'] ?? 0), 0);
    }
    if ($mode === 'none') {
        $parts[] = 'no markup';
    }
    $roundLabel = erp_price_round_modes()[$rules['round'] ?? 'nearest'] ?? '';
    if ($roundLabel !== '') {
        $parts[] = $roundLabel;
    }
    if (($rules['source'] ?? '') === 'category' && !empty($rules['category_name'])) {
        return implode(', ', $parts) . ' (' . $rules['category_name'] . ')';
    }

    return implode(', ', $parts) . ' (global default)';
}

/**
 * Recalculate storefront prices from stored ERP prices + current markup rules.
 * Respects price_override = 1 (skip). Custom image → ERP price without markup.
 *
 * @return array{updated:int, skipped_no_base:int}
 */
function erp_recalculate_product_prices(?int $categoryId = null, ?int $productId = null, bool $ignoreImageOverride = false): array
{
    global $pdo;
    @set_time_limit(120);

    products_ensure_markup_columns();
    categories_ensure_markup_columns();

    $hasErpPrice = erp_table_has_column('products', 'erp_price');
    $hasPriceOverride = erp_table_has_column('products', 'price_override');
    $hasImageOverride = erp_table_has_column('products', 'image_override');

    $selectCols = 'id, category_id, price';
    if ($hasErpPrice) {
        $selectCols .= ', erp_price';
    }
    if ($hasImageOverride) {
        $selectCols .= ', image_override';
    }

    if ($productId !== null && $productId > 0) {
        $sql = 'SELECT ' . $selectCols . ' FROM products WHERE id = ?';
        $params = [$productId];
    } else {
        $hasSyncedFlag = erp_table_has_column('products', 'is_synced_from_erp');
        $hasErpSku = erp_table_has_column('products', 'erp_sku');

        if ($hasSyncedFlag && $hasErpSku) {
            $sql = 'SELECT ' . $selectCols . ' FROM products WHERE (
                COALESCE(is_synced_from_erp, 0) = 1
                OR (erp_sku IS NOT NULL AND TRIM(erp_sku) <> \'\')
            )';
        } elseif ($hasSyncedFlag) {
            $sql = 'SELECT ' . $selectCols . ' FROM products WHERE COALESCE(is_synced_from_erp, 0) = 1';
        } elseif ($hasErpSku) {
            $sql = 'SELECT ' . $selectCols . ' FROM products WHERE erp_sku IS NOT NULL AND TRIM(erp_sku) <> \'\'';
        } else {
            $sql = 'SELECT ' . $selectCols . ' FROM products WHERE 1=0';
        }
        $params = [];
        if ($hasPriceOverride) {
            $sql .= ' AND COALESCE(price_override, 0) = 0';
        }
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND category_id = ?';
            $params[] = $categoryId;
        }
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($hasErpPrice) {
        $upd = $pdo->prepare(
            'UPDATE products SET price = ?, erp_price = COALESCE(NULLIF(erp_price, 0), ?) WHERE id = ?'
        );
    } else {
        $upd = $pdo->prepare('UPDATE products SET price = ? WHERE id = ?');
    }

    $updated = 0;
    $skippedNoBase = 0;

    foreach ($rows as $row) {
        $erpRef = $hasErpPrice ? ($row['erp_price'] ?? null) : null;
        $imageOverride = $hasImageOverride
            && (int) ($row['image_override'] ?? 0) === 1
            && !$ignoreImageOverride;

        if ($imageOverride) {
            if ($erpRef === null || $erpRef === '' || (float) $erpRef <= 0) {
                $skippedNoBase++;
                continue;
            }
            $base = (float) $erpRef;
        } else {
            $base = ($erpRef !== null && $erpRef !== '' && (float) $erpRef > 0)
                ? (float) $erpRef
                : (float) ($row['price'] ?? 0);
        }

        if ($base <= 0) {
            $skippedNoBase++;
            continue;
        }

        $catId = (int) ($row['category_id'] ?? 0);
        $newPrice = erp_web_price_from_erp($base, $catId, $imageOverride);

        if ($hasErpPrice) {
            $upd->execute([$newPrice, $base, (int) $row['id']]);
        } else {
            $upd->execute([$newPrice, (int) $row['id']]);
        }
        $updated++;
    }

    return ['updated' => $updated, 'skipped_no_base' => $skippedNoBase];
}

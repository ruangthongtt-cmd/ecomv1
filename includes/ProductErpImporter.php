<?php

declare(strict_types=1);

/**
 * ERP product export (.xlsx) → products table (upsert by erp_sku / Code).
 */
final class ProductErpImporter
{
    private const CHUNK = 200;

    /** @var array<string, list<string>> */
    private const MAP = [
        'code' => ['code', 'sku', 'product_code', 'item_code', 'รหัสสินค้า', 'รหัส'],
        'barcode' => ['barcode', 'bar_code', 'ean', 'บาร์โค้ด'],
        'name' => ['name', 'product_name', 'ชื่อสินค้า', 'ชื่อ'],
        'unit' => ['unit', 'uom', 'หน่วย'],
        'cost' => ['cost', 'cost_price', 'ราคาทุน', 'ทุน'],
        'price' => ['price', 'sale_price', 'retail_price', 'ราคาขาย', 'ราคา'],
        'last_purchase' => ['last_purchase', 'last_buy_price', 'ราคาซื้อล่าสุด'],
        'grade' => ['grade', 'เกรด'],
        'supplier' => ['supplier', 'vendor', 'ผู้จำหน่ายล่าสุด', 'ผู้จำหน่าย'],
        'brand' => ['brand', 'แบรนด์'],
        'registration' => ['registration', 'เลขจดแจ้ง'],
        'department' => ['department', 'แผนก'],
        'category' => ['category', 'หมวด', 'หมวดหมู่'],
        'group' => ['group', 'กลุ่ม'],
        'subgroup' => ['sub_group', 'subgroup', 'sub group', 'กลุ่มย่อย'],
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public static function vendorLoaded(): bool
    {
        return is_file(dirname(__DIR__) . '/vendor/autoload.php');
    }

    public static function requireVendor(): void
    {
        $a = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_file($a)) {
            throw new RuntimeException('Run composer install in project root.');
        }
        require_once $a;
    }

    /**
     * @return array{rows_ok: int, skipped: int, errors: list<string>}
     */
    public function import(
        string $filePath,
        int $defaultCategoryId,
        bool $autoCategoryFromColumn,
        int $defaultStock
    ): array {
        self::requireVendor();
        $chk = $this->pdo->query("SHOW COLUMNS FROM products LIKE 'erp_sku'")->fetch(PDO::FETCH_ASSOC);
        if (!$chk) {
            throw new InvalidArgumentException(
                'ยังไม่มีคอลัมน์ erp_sku — รันไฟล์ database_products_erp_import.sql ใน phpMyAdmin ก่อน'
            );
        }

        $prevMem = ini_get('memory_limit');
        ini_set('memory_limit', '1536M');

        try {
            /** @var \PhpOffice\PhpSpreadsheet\Reader\Xlsx $reader */
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);
            $spreadsheet = $reader->load($filePath);
            try {
                $sheet = $spreadsheet->getActiveSheet();
                $highestCol = $sheet->getHighestColumn();
                $highestRow = (int) $sheet->getHighestRow();
                if ($highestRow < 1) {
                    return ['rows_ok' => 0, 'skipped' => 0, 'errors' => ['Empty sheet']];
                }

                [$colIndex, $dataStartRow] = $this->resolveHeaderRow($sheet, $highestCol, $highestRow);

                $skipped = 0;
                $errors = [];
                $ok = 0;
                $batch = [];
                $slugUsed = [];

                $this->pdo->beginTransaction();
                try {
                    for ($r = $dataStartRow; $r <= $highestRow; $r++) {
                        $row = $sheet->rangeToArray('A' . $r . ':' . $highestCol . $r, null, true, false)[0] ?? [];
                        if (!$this->rowHasData($row)) {
                            continue;
                        }
                        $code = $this->cell($row, $colIndex, 'code');
                        $name = $this->cell($row, $colIndex, 'name');
                        if ($code === null || $code === '' || $name === null || $name === '') {
                            $skipped++;
                            continue;
                        }
                        $code = mb_substr($code, 0, 100);
                        $price = $this->decimalOrNull($this->rawCell($row, $colIndex, 'price'));
                        if ($price === null || $price < 0) {
                            $price = $this->decimalOrNull($this->rawCell($row, $colIndex, 'cost'));
                        }
                        if ($price === null || $price < 0) {
                            $errors[] = 'Row ' . $r . ': missing price (ราคาขาย) for ' . $code;
                            $skipped++;
                            continue;
                        }

                        $cost = $this->decimalOrNull($this->rawCell($row, $colIndex, 'cost'));
                        $wholesale = $cost;
                        $categoryId = $defaultCategoryId;
                        if ($autoCategoryFromColumn) {
                            $catName = $this->cell($row, $colIndex, 'category');
                            $categoryId = $this->getOrCreateCategoryId($catName ?? '', $defaultCategoryId);
                        }

                        $desc = $this->buildDescription($row, $colIndex);
                        $barcode = $this->cell($row, $colIndex, 'barcode');
                        $barcode = $barcode !== null ? mb_substr($barcode, 0, 100) : null;
                        $nameDb = mb_substr($name, 0, 200);
                        $slug = $this->ensureProductSlug($this->slugForProduct($nameDb, $code), $code, $slugUsed);

                        $batch[] = [
                            $categoryId,
                            $nameDb,
                            $slug,
                            $desc,
                            round($price, 2),
                            $wholesale !== null ? round($wholesale, 2) : null,
                            50,
                            $defaultStock,
                            '',
                            100,
                            0,
                            0,
                            1,
                            $code,
                            $barcode,
                        ];

                        if (count($batch) >= self::CHUNK) {
                            $ok += $this->flushUpsertBatch($batch);
                            $batch = [];
                        }
                    }
                    $ok += $this->flushUpsertBatch($batch);
                    $this->pdo->commit();
                } catch (Throwable $e) {
                    $this->pdo->rollBack();
                    throw $e;
                }

                return ['rows_ok' => $ok, 'skipped' => $skipped, 'errors' => $errors];
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
                gc_collect_cycles();
            }
        } finally {
            self::restoreMemoryLimit($prevMem);
        }
    }

    /** @return array{0: array<string, int>, 1: int} */
    private function resolveHeaderRow(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $highestCol,
        int $highestRow
    ): array {
        $maxScan = min(15, $highestRow);
        $last = '';

        for ($hr = 1; $hr <= $maxScan; $hr++) {
            $headerRow = $sheet->rangeToArray('A' . $hr . ':' . $highestCol . $hr, null, true, false)[0] ?? [];
            $last = $this->headersPreviewLine($headerRow);
            $colIndex = $this->buildColumnMap($headerRow, self::MAP);
            $priceOk = isset($colIndex['price']) || isset($colIndex['cost']);
            if (isset($colIndex['code'], $colIndex['name']) && $priceOk) {
                return [$colIndex, $hr + 1];
            }
        }

        throw new InvalidArgumentException(
            'ไม่พบหัวตารางสินค้า (ต้องมี Code + ชื่อสินค้า + ราคาขายหรือราคาทุน) ใน 15 แถวแรก. '
            . 'ล่าสุด: ' . ($last !== '' ? $last : '(ว่าง)')
        );
    }

    /** @param array<int, mixed> $row */
    /** @param array<string, int> $colIndex */
    private function buildDescription(array $row, array $colIndex): string
    {
        $lines = [];
        $pairs = [
            'unit' => 'หน่วย',
            'cost' => 'ราคาทุน',
            'last_purchase' => 'ราคาซื้อล่าสุด',
            'grade' => 'เกรด',
            'supplier' => 'ผู้จำหน่าย',
            'brand' => 'แบรนด์',
            'registration' => 'เลขจดแจ้ง',
            'department' => 'Department',
            'category' => 'Category',
            'group' => 'Group',
            'subgroup' => 'Sub Group',
        ];
        foreach ($pairs as $k => $label) {
            $v = $this->cell($row, $colIndex, $k);
            if ($v !== null && $v !== '') {
                $lines[] = $label . ': ' . $v;
            } elseif (in_array($k, ['cost', 'last_purchase'], true)) {
                $n = $this->decimalOrNull($this->rawCell($row, $colIndex, $k));
                if ($n !== null) {
                    $lines[] = $label . ': ' . $n;
                }
            }
        }

        $text = implode("\n", $lines);

        return $text === '' ? 'Imported from ERP.' : $text;
    }

    private function getOrCreateCategoryId(string $name, int $defaultId): int
    {
        $name = trim($name);
        if ($name === '') {
            return $defaultId;
        }

        $st = $this->pdo->prepare('SELECT id FROM categories WHERE LOWER(TRIM(name)) = LOWER(?) LIMIT 1');
        $st->execute([$name]);
        $id = $st->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        if (!function_exists('slugify')) {
            require_once dirname(__DIR__) . '/includes/functions.php';
        }
        $baseSlug = slugify($name);
        if ($baseSlug === '' || strlen($baseSlug) < 2) {
            $baseSlug = 'erp-' . bin2hex(substr(md5($name), 0, 8));
        }
        $slug = $baseSlug;
        $n = 0;
        while (true) {
            $check = $this->pdo->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
            $check->execute([$slug]);
            if (!$check->fetchColumn()) {
                break;
            }
            $n++;
            $slug = $baseSlug . '-' . $n;
        }

        $ins = $this->pdo->prepare(
            'INSERT INTO categories (name, name_th, slug, icon, sort_order, is_active) VALUES (?,?,?,?,?,1)'
        );
        $ins->execute([$name, $name, $slug, 'fa-tag', 500]);

        return (int) $this->pdo->lastInsertId();
    }

    private function slugForProduct(string $name, string $code): string
    {
        if (!function_exists('slugify')) {
            require_once dirname(__DIR__) . '/includes/functions.php';
        }
        $base = slugify($name . ' ' . $code);
        if ($base === '') {
            $base = 'product';
        }
        $codePart = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $code));
        $slug = trim($base . '-' . $codePart, '-');
        if (strlen($slug) > 190) {
            $slug = substr($slug, 0, 190);
        }

        return $slug;
    }

    /**
     * @param array<string, string> $slugUsed slug => erp_sku (รอบ import นี้)
     */
    private function ensureProductSlug(string $slug, string $erpSku, array &$slugUsed): string
    {
        $base = $slug;
        $n = 0;
        while (true) {
            $candidate = $slug;
            if (isset($slugUsed[$candidate])) {
                if ($slugUsed[$candidate] === $erpSku) {
                    return $candidate;
                }
                $n++;
                $slug = $base . '-' . $n;
                if (strlen($slug) > 200) {
                    $slug = substr($base, 0, 170) . '-' . $n;
                }

                continue;
            }

            $st = $this->pdo->prepare('SELECT erp_sku FROM products WHERE slug = ? LIMIT 1');
            $st->execute([$candidate]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $slugUsed[$candidate] = $erpSku;

                return $candidate;
            }
            if (($row['erp_sku'] ?? '') === $erpSku) {
                $slugUsed[$candidate] = $erpSku;

                return $candidate;
            }
            $n++;
            $slug = $base . '-' . $n;
            if (strlen($slug) > 200) {
                $slug = substr($base, 0, 170) . '-' . $n;
            }
        }
    }

    /**
     * @param list<list<mixed>> $batch
     */
    private function flushUpsertBatch(array $batch): int
    {
        if ($batch === []) {
            return 0;
        }

        $bySku = [];
        foreach ($batch as $row) {
            $bySku[(string) $row[13]] = $row;
        }
        $batch = array_values($bySku);

        $sql = 'INSERT INTO products (category_id, name, slug, description, price, wholesale_price, wholesale_min_qty, stock, image, weight_grams, is_featured, is_new, is_active, erp_sku, barcode) VALUES ';
        $parts = [];
        $params = [];
        foreach ($batch as $row) {
            $parts[] = '(' . implode(',', array_fill(0, count($row), '?')) . ')';
            foreach ($row as $v) {
                $params[] = $v;
            }
        }

        $sql .= implode(',', $parts) . ' ON DUPLICATE KEY UPDATE '
            . 'category_id=VALUES(category_id), name=VALUES(name), description=VALUES(description), '
            . 'price=VALUES(price), wholesale_price=VALUES(wholesale_price), barcode=VALUES(barcode)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return count($batch);
    }

    /** @param array<int, mixed> $headerRow */
    private function buildColumnMap(array $headerRow, array $map): array
    {
        $prepared = [];
        foreach ($map as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                $na = $this->normalizeHeader($alias);
                if ($na === '') {
                    continue;
                }
                $prepared[] = [
                    'canonical' => $canonical,
                    'norm' => $na,
                    'compact' => str_replace('_', '', $na),
                ];
            }
        }

        $colIndex = [];
        foreach ($headerRow as $i => $h) {
            $raw = $this->cleanRawHeader((string) $h);
            $norm = $this->normalizeHeader($raw);
            if ($norm === '') {
                continue;
            }
            $compact = str_replace('_', '', $norm);

            foreach ($prepared as $p) {
                if (isset($colIndex[$p['canonical']])) {
                    continue;
                }
                $match = $norm === $p['norm']
                    || ($compact !== '' && $p['compact'] !== '' && $compact === $p['compact']);
                if ($match) {
                    $colIndex[$p['canonical']] = (int) $i;
                    break;
                }
            }
        }

        return $colIndex;
    }

    /** @param array<int, mixed> $headerRow */
    private function headersPreviewLine(array $headerRow): string
    {
        $parts = [];
        foreach ($headerRow as $cell) {
            $s = $this->cleanRawHeader((string) $cell);
            if ($s !== '') {
                $parts[] = $s;
            }
        }
        $line = implode(' | ', $parts);

        return mb_strlen($line) > 300 ? mb_substr($line, 0, 300) . '…' : $line;
    }

    private function cleanRawHeader(string $h): string
    {
        $h = trim($h);
        if ($h === '') {
            return '';
        }
        $h = ltrim($h, "\xEF\xBB\xBF");
        $h = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}]/u', '', $h) ?? '';
        $h = trim($h);
        if ($h !== '' && class_exists(\Normalizer::class, false) && !\Normalizer::isNormalized($h, \Normalizer::FORM_C)) {
            $h = \Normalizer::normalize($h, \Normalizer::FORM_C) ?: $h;
        }

        return trim($h);
    }

    private function normalizeHeader(string $h): string
    {
        $h = trim($h);
        if ($h === '') {
            return '';
        }
        $h = function_exists('mb_strtolower') ? mb_strtolower($h, 'UTF-8') : strtolower($h);
        $h = str_replace([' ', '-', '/', '\\', "\xc2\xa0"], '_', $h);

        return preg_replace('/[^\p{L}\p{N}_]/u', '', $h) ?? '';
    }

    /** @param array<int, mixed> $row */
    private function rowHasData(array $row): bool
    {
        foreach ($row as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return true;
            }
        }

        return false;
    }

    /** @param array<int, mixed> $row */
    /** @param array<string, int> $colIndex */
    private function rawCell(array $row, array $colIndex, string $field): mixed
    {
        if (!isset($colIndex[$field])) {
            return null;
        }

        return $row[$colIndex[$field]] ?? null;
    }

    /** @param array<int, mixed> $row */
    /** @param array<string, int> $colIndex */
    private function cell(array $row, array $colIndex, string $field): ?string
    {
        $v = $this->rawCell($row, $colIndex, $field);
        if ($v === null) {
            return null;
        }
        $s = trim((string) $v);

        return $s === '' ? null : $s;
    }

    private function decimalOrNull(mixed $v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return round((float) $v, 2);
        }
        $s = preg_replace('/[^\d.,\-]/', '', (string) $v);
        $s = str_replace(',', '', $s);
        if ($s === '' || $s === '-' || !is_numeric($s)) {
            return null;
        }

        return round((float) $s, 2);
    }

    /**
     * @param string|false $previous
     */
    private static function restoreMemoryLimit(string|false $previous): void
    {
        if ($previous === false || $previous === '') {
            return;
        }
        if (trim($previous) === '-1') {
            ini_set('memory_limit', '-1');

            return;
        }
        $trim = trim((string) $previous);
        $prevBytes = self::iniMemoryLimitToBytes($trim);
        if ($prevBytes > 0 && memory_get_usage(true) <= $prevBytes) {
            ini_set('memory_limit', $previous);
        }
    }

    private static function iniMemoryLimitToBytes(string $limit): int
    {
        $limit = trim($limit);
        if ($limit === '' || strcasecmp($limit, '0') === 0) {
            return 0;
        }
        if (ctype_digit($limit)) {
            return max(0, (int) $limit);
        }
        $unit = strtolower($limit[strlen($limit) - 1]);
        if (!in_array($unit, ['g', 'm', 'k'], true)) {
            $n = (int) $limit;

            return $n > 0 ? $n : 0;
        }
        $num = (int) preg_replace('/\D+/', '', $limit);
        if ($num <= 0) {
            return 0;
        }

        return match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => 0,
        };
    }
}

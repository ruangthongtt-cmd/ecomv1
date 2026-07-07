<?php

declare(strict_types=1);

/**
 * Excel → sales_data / campaign_data (PhpSpreadsheet).
 * Designed so ERP/API can call the same insert logic later (batch_id + rows).
 */
final class AnalyticsExcelImporter
{
    private const CHUNK = 500;

    /** @var array<string, list<string>> canonical => normalized header synonyms (Unicode / Thai POS) */
    private const SALES_MAP = [
        'bill_no' => [
            'bill_no', 'billno', 'invoice_no', 'receipt_no', 'doc_no',
            'เลขที่บิล',
        ],
        'cycle_code' => ['cycle_code', 'batch_id', 'round_code', 'รหัสรอบ'],
        'cycle_date' => ['cycle_date', 'round_date', 'รอบวันที่'],
        'date' => [
            'date', 'sale_date', 'bill_date', 'transaction_date', 'order_date',
            'วันที่ขาย',
        ],
        'country' => ['country', 'nation', 'ประเทศ'],
        'branch' => ['branch', 'store', 'outlet', 'location', 'สาขา'],
        'cashier' => ['cashier', 'staff', 'seller', 'operator', 'ผู้ทำรายการ'],
        'customer_name' => ['customer_name', 'customer', 'client', 'ลูกค้า'],
        'total_before_discount' => [
            'total_before_discount', 'subtotal', 'gross', 'amount_before_discount',
            'มูลค่าก่อนลด',
        ],
        'discount_coupon' => ['discount_coupon', 'coupon_discount', 'ส่วนลดคูปอง'],
        'discount_requested' => ['discount_requested', 'requested_discount', 'ขอส่วนลด'],
        'discount_return' => ['discount_return', 'return_discount', 'ส่วนลดคืนสินค้า'],
        'discount_promo' => ['discount_promo', 'promotion_discount', 'promo_discount', 'ส่วนลดโปรโมชั่น'],
        'discount' => [
            'discount', 'disc', 'total_discount', 'ส่วนลดรวม', 'ส่วนลด',
        ],
        'goods_value' => ['goods_value', 'product_value', 'net_goods', 'มูลค่าสินค้า'],
        'vat_amount' => ['vat_amount', 'vat', 'ภาษีมูลค่าเพิ่ม', 'ภาษี'],
        'total_amount' => [
            'total_amount', 'total', 'net_total', 'grand_total',
            'รวมทั้งสิ้น',
        ],
        'payment_method' => ['payment_method', 'payment', 'pay_method', 'วิธีชำระ'],
        'card_last_digits' => ['card_last_digits', 'card_last4', 'เลขท้ายบัตร'],
        'cash_received' => ['cash_received', 'cash_in', 'รับเงินสด'],
        'change_amount' => ['change_amount', 'change', 'เงินทอน'],
        'cash' => ['cash', 'cash_paid', 'จ่ายเงินสด'],
        'transfer' => ['transfer', 'bank_transfer', 'promptpay', 'จ่ายเงินโอน'],
        'credit_card' => ['credit_card', 'creditcard', 'card', 'cc', 'card_paid', 'จ่ายบัตร'],
    ];

    private const CAMPAIGN_MAP = [
        'campaign_code' => ['campaign_code', 'code', 'promo_code', 'รหัสแคมเปญ'],
        'campaign_name' => ['campaign_name', 'name', 'campaign', 'ชื่อแคมเปญ'],
        'campaign_type' => ['campaign_type', 'type', 'ประเภทแคมเปญ'],
        'product' => ['product', 'sku', 'item', 'สินค้า'],
        'branch' => ['branch', 'store', 'outlet', 'สาขา'],
        'customer' => ['customer', 'client', 'ลูกค้า'],
        'start_date' => ['start_date', 'start', 'from_date', 'วันที่เริ่ม'],
        'end_date' => ['end_date', 'end', 'to_date', 'วันที่สิ้นสุด'],
        'cost' => ['cost', 'budget', 'ต้นทุน'],
        'total_sales' => ['total_sales', 'sales', 'gross_sales', 'ยอดขายรวม'],
        'total_discount' => ['total_discount', 'discount', 'ส่วนลดรวม'],
        'net_sales' => ['net_sales', 'net', 'revenue', 'ยอดขายสุทธิ'],
        'tax_amount' => ['tax_amount', 'vat', 'vat_amount', 'tax', 'ภาษี', 'ภาษีมูลค่าเพิ่ม'],
        'grand_total' => ['grand_total', 'total_all', 'sum_total', 'รวม'],
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public static function vendorLoaded(): bool
    {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';

        return is_file($autoload);
    }

    public static function requireVendor(): void
    {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Run: composer install (from project root) to enable Excel import.');
        }
        require_once $autoload;
    }

    private function createXlsxReader(): \PhpOffice\PhpSpreadsheet\Reader\IReader
    {
        /** @var \PhpOffice\PhpSpreadsheet\Reader\Xlsx $reader */
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $reader->setReadEmptyCells(false);

        return $reader;
    }

    /**
     * PHP emits a warning if memory_limit is set below current usage; skip restore in that case.
     *
     * @param string|false $previous ini_get('memory_limit') before import
     */
    private static function restoreMemoryLimit(string|false $previous): void
    {
        if ($previous === false || $previous === '') {
            return;
        }
        $trim = trim($previous);
        if ($trim === '-1') {
            ini_set('memory_limit', '-1');

            return;
        }
        $prevBytes = self::iniMemoryLimitToBytes($trim);
        if ($prevBytes <= 0) {
            return;
        }
        if (memory_get_usage(true) <= $prevBytes) {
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

    /**
     * @return array{rows:int, skipped:int, errors: list<string>}
     */
    public function importSales(string $filePath, string $batchId): array
    {
        self::requireVendor();
        $prevMem = ini_get('memory_limit');
        ini_set('memory_limit', '1536M');

        try {
            $spreadsheet = $this->createXlsxReader()->load($filePath);
            try {
                $sheet = $spreadsheet->getActiveSheet();
                $highestCol = $sheet->getHighestColumn();
                $highestRow = (int) $sheet->getHighestRow();
                if ($highestRow < 1) {
                    return ['rows' => 0, 'skipped' => 0, 'errors' => ['Empty sheet']];
                }

                [$colIndex, $dataStartRow] = $this->resolveSalesHeaderRow($sheet, $highestCol, $highestRow);

                $batch = [];
                $skipped = 0;
                $errors = [];
                $inserted = 0;

                $this->pdo->beginTransaction();
                try {
                    for ($r = $dataStartRow; $r <= $highestRow; $r++) {
                        $row = $sheet->rangeToArray('A' . $r . ':' . $highestCol . $r, null, true, false)[0] ?? [];
                        if (!$this->rowHasData($row)) {
                            continue;
                        }
                        $billNo = $this->cell($row, $colIndex, 'bill_no');
                        if ($billNo === null || $billNo === '') {
                            $skipped++;
                            continue;
                        }
                        $d = $this->parseDate($this->rawCell($row, $colIndex, 'date'));
                        if ($d === null) {
                            $errors[] = 'Row ' . $r . ': invalid date for bill ' . $billNo;
                            $skipped++;
                            continue;
                        }

                        $cycleD = $this->parseDate($this->rawCell($row, $colIndex, 'cycle_date'));
                        $cardLast = $this->cell($row, $colIndex, 'card_last_digits');
                        if ($cardLast !== null) {
                            $cardLast = mb_substr($cardLast, 0, 32);
                        }

                        $batch[] = [
                            $batchId,
                            mb_substr((string) $billNo, 0, 100),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'cycle_code')),
                            $cycleD,
                            $d,
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'country')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'branch')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'cashier')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'customer_name')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'total_before_discount')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'discount_coupon')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'discount_requested')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'discount_return')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'discount_promo')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'discount')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'goods_value')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'vat_amount')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'total_amount')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'payment_method')),
                            $cardLast,
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'cash_received')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'change_amount')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'cash')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'transfer')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'credit_card')),
                        ];

                        if (count($batch) >= self::CHUNK) {
                            $inserted += $this->insertSalesRows($batch);
                            $batch = [];
                        }
                    }
                    $inserted += $this->insertSalesRows($batch);
                    $this->pdo->commit();
                } catch (Throwable $e) {
                    $this->pdo->rollBack();
                    throw $e;
                }

                return ['rows' => $inserted, 'skipped' => $skipped, 'errors' => $errors];
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
                gc_collect_cycles();
            }
        } finally {
            self::restoreMemoryLimit($prevMem);
        }
    }

    /**
     * @return array{rows:int, skipped:int, errors: list<string>}
     */
    public function importCampaign(string $filePath, string $batchId): array
    {
        self::requireVendor();
        $prevMem = ini_get('memory_limit');
        ini_set('memory_limit', '1536M');

        try {
            $spreadsheet = $this->createXlsxReader()->load($filePath);
            try {
                $sheet = $spreadsheet->getActiveSheet();
                $highestCol = $sheet->getHighestColumn();
                $highestRow = (int) $sheet->getHighestRow();
                if ($highestRow < 1) {
                    return ['rows' => 0, 'skipped' => 0, 'errors' => ['Empty sheet']];
                }

                [$colIndex, $dataStartRow] = $this->resolveCampaignHeaderRow($sheet, $highestCol, $highestRow);

                $batch = [];
                $skipped = 0;
                $errors = [];
                $inserted = 0;

                $this->pdo->beginTransaction();
                try {
                    for ($r = $dataStartRow; $r <= $highestRow; $r++) {
                        $row = $sheet->rangeToArray('A' . $r . ':' . $highestCol . $r, null, true, false)[0] ?? [];
                        if (!$this->rowHasData($row)) {
                            continue;
                        }
                        $name = $this->cell($row, $colIndex, 'campaign_name');
                        $code = $this->cell($row, $colIndex, 'campaign_code');
                        if (($name === null || $name === '') && ($code === null || $code === '')) {
                            $skipped++;
                            continue;
                        }

                        $batch[] = [
                            $batchId,
                            $this->nullIfEmpty($code),
                            $this->nullIfEmpty($name),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'campaign_type')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'product')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'branch')),
                            $this->nullIfEmpty($this->cell($row, $colIndex, 'customer')),
                            $this->parseDate($this->rawCell($row, $colIndex, 'start_date')),
                            $this->parseDate($this->rawCell($row, $colIndex, 'end_date')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'cost')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'total_sales')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'total_discount')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'net_sales')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'tax_amount')),
                            $this->decimalOrNull($this->rawCell($row, $colIndex, 'grand_total')),
                        ];

                        if (count($batch) >= self::CHUNK) {
                            $inserted += $this->insertCampaignRows($batch);
                            $batch = [];
                        }
                    }
                    $inserted += $this->insertCampaignRows($batch);
                    $this->pdo->commit();
                } catch (Throwable $e) {
                    $this->pdo->rollBack();
                    throw $e;
                }

                return ['rows' => $inserted, 'skipped' => $skipped, 'errors' => $errors];
            } finally {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
                gc_collect_cycles();
            }
        } finally {
            self::restoreMemoryLimit($prevMem);
        }
    }

    /**
     * POS บางระบบใส่หัวชื่อรายงานที่แถว 1 และหัวคอลัมน์จริงที่แถว 2+
     *
     * @return array{0: array<string, int>, 1: int} column map, first data row index (1-based)
     */
    private function resolveSalesHeaderRow(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $highestCol,
        int $highestRow
    ): array {
        $maxScan = min(15, $highestRow);
        $lastPreview = '';

        for ($hr = 1; $hr <= $maxScan; $hr++) {
            $headerRow = $sheet->rangeToArray('A' . $hr . ':' . $highestCol . $hr, null, true, false)[0] ?? [];
            $lastPreview = $this->headersPreviewLine($headerRow);
            $colIndex = $this->buildColumnMap($headerRow, self::SALES_MAP);
            if (isset($colIndex['bill_no'], $colIndex['date'])) {
                return [$colIndex, $hr + 1];
            }
        }

        throw new InvalidArgumentException(
            'ไม่พบคอลัมน์บังคับ เลขที่บิล + วันที่ขาย ใน ' . $maxScan . ' แถวแรก '
            . '(หรือใช้ bill_no / date ภาษาอังกฤษ). '
            . 'ตัวอย่างหัวที่อ่านได้ล่าสุด: ' . ($lastPreview !== '' ? $lastPreview : '(ว่าง)')
        );
    }

    /**
     * @return array{0: array<string, int>, 1: int}
     */
    private function resolveCampaignHeaderRow(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $highestCol,
        int $highestRow
    ): array {
        $maxScan = min(15, $highestRow);
        $lastPreview = '';

        for ($hr = 1; $hr <= $maxScan; $hr++) {
            $headerRow = $sheet->rangeToArray('A' . $hr . ':' . $highestCol . $hr, null, true, false)[0] ?? [];
            $lastPreview = $this->headersPreviewLine($headerRow);
            $colIndex = $this->buildColumnMap($headerRow, self::CAMPAIGN_MAP);
            if (isset($colIndex['campaign_code']) || isset($colIndex['campaign_name'])) {
                return [$colIndex, $hr + 1];
            }
        }

        throw new InvalidArgumentException(
            'ไม่พบหัวตารางแคมเปญใน ' . $maxScan . ' แถวแรก '
            . '(ต้องมีคอลัมน์ รหัสแคมเปญ หรือ ชื่อแคมเปญ / campaign_code / campaign_name). '
            . 'ตัวอย่างหัวที่อ่านได้ล่าสุด: ' . ($lastPreview !== '' ? $lastPreview : '(ว่าง)')
        );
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

    /**
     * จับคู่ทั้งแบบตรงและแบบละเว้น underscore (รองรับ "เลขที่ บิล" → เลขที่_บิล vs alias เลขที่บิล)
     *
     * @param array<int, mixed> $headerRow
     * @param array<string, list<string>> $map
     * @return array<string, int> canonical => column index
     */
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
        $v = $row[$colIndex[$field]] ?? null;

        return $v;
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

    private function nullIfEmpty(?string $s): ?string
    {
        if ($s === null || $s === '') {
            return null;
        }

        return $s;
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

    private function parseDate(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            try {
                $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $v);

                return $dt->format('Y-m-d');
            } catch (Throwable $e) {
                return null;
            }
        }
        $s = trim((string) $v);
        foreach (['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'Y/m/d'] as $fmt) {
            $dt = DateTimeImmutable::createFromFormat($fmt, $s);
            if ($dt instanceof DateTimeImmutable) {
                return $dt->format('Y-m-d');
            }
        }
        $ts = strtotime($s);

        return $ts ? date('Y-m-d', $ts) : null;
    }

    /**
     * One INSERT batch (caller manages transaction). Chunk size ≤ self::CHUNK.
     *
     * @param list<list<mixed>> $batch
     */
    private function insertSalesRows(array $batch): int
    {
        if ($batch === []) {
            return 0;
        }
        $sql = 'INSERT IGNORE INTO sales_data (import_batch_id, bill_no, cycle_code, cycle_date, sale_date, country, branch, cashier, customer_name, total_before_discount, discount_coupon, discount_requested, discount_return, discount_promo, discount, goods_value, vat_amount, total_amount, payment_method, card_last_digits, cash_received, change_amount, cash, transfer, credit_card) VALUES ';
        $parts = [];
        $params = [];
        foreach ($batch as $row) {
            $parts[] = '(' . implode(',', array_fill(0, count($row), '?')) . ')';
            foreach ($row as $cell) {
                $params[] = $cell;
            }
        }
        $stmt = $this->pdo->prepare($sql . implode(',', $parts));
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /**
     * @param list<list<mixed>> $batch
     */
    private function insertCampaignRows(array $batch): int
    {
        if ($batch === []) {
            return 0;
        }
        $sql = 'INSERT INTO campaign_data (import_batch_id, campaign_code, campaign_name, campaign_type, product, branch, customer, start_date, end_date, cost, total_sales, total_discount, net_sales, tax_amount, grand_total) VALUES ';
        $parts = [];
        $params = [];
        foreach ($batch as $row) {
            $parts[] = '(' . implode(',', array_fill(0, count($row), '?')) . ')';
            foreach ($row as $cell) {
                $params[] = $cell;
            }
        }
        $stmt = $this->pdo->prepare($sql . implode(',', $parts));
        $stmt->execute($params);

        return $stmt->rowCount();
    }
}

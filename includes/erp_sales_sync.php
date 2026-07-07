<?php
declare(strict_types=1);

/**
 * ERP → sales_data bridge.
 *
 * Replaces the manual Excel upload path on a hot loop. Pulls bills from
 * ChangSiam ERP (`sales/recent`) page-by-page and upserts them into the
 * existing `sales_data` table so the analytics dashboard keeps working
 * without code changes.
 *
 * Design notes:
 *  - INSERT IGNORE on `bill_no` (UNIQUE) → idempotent. Running the sync
 *    twice yields the same DB state.
 *  - Branch name is resolved via `erp_branch_map` (Phase 1) so the
 *    storefront and ERP both see the same human-readable label.
 *  - Country is not in ERP — left NULL (dashboard treats NULL as Unknown).
 *  - Payment splits (cash/transfer/credit_card) are decoded from ERP
 *    `payments[]` array. If ERP only sends a single `payment_method`
 *    string, we attribute the full `total_amount` to the matching bucket.
 *  - Every run journals to `upload_logs` with file_type='erp_sales_sync'.
 */

require_once __DIR__ . '/erp_client.php';

final class ErpSalesSync
{
    private PDO $pdo;
    private ErpClient $client;

    /** @var array<int, array{name: ?string, shortcode: ?string}>|null Lazy cache for erp_branch_map */
    private ?array $branchMap = null;

    public function __construct(PDO $pdo, ?ErpClient $client = null)
    {
        $this->pdo = $pdo;
        $this->client = $client ?? new ErpClient();
    }

    public function client(): ErpClient
    {
        return $this->client;
    }

    /**
     * Pull the last N hours of bills from ERP and upsert.
     *
     * @return array{inserted:int, skipped:int, pages:int, batch_id:string, errors:list<string>}
     */
    public function syncRecent(int $lookbackHours = 48, string $triggeredBy = 'cron'): array
    {
        $lookbackHours = max(1, min($lookbackHours, 24 * 30));
        $from = date('Y-m-d', strtotime('-' . max(0, (int) ($lookbackHours / 24)) . ' days'));
        $to = date('Y-m-d');
        return $this->syncRange($from, $to, $triggeredBy, 'erp_sales_sync', "recent_{$lookbackHours}h");
    }

    /**
     * Backfill an arbitrary date range. Both dates inclusive.
     *
     * @return array{inserted:int, skipped:int, pages:int, batch_id:string, errors:list<string>}
     */
    public function backfill(string $from, string $to, string $triggeredBy = 'admin'): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            throw new InvalidArgumentException('Invalid from date.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            throw new InvalidArgumentException('Invalid to date.');
        }
        return $this->syncRange($from, $to, $triggeredBy, 'erp_sales_sync', "backfill_{$from}_to_{$to}");
    }

    /**
     * Core: iterate ERP sales/recent pages, upsert, and log.
     *
     * @return array{inserted:int, skipped:int, pages:int, batch_id:string, errors:list<string>}
     */
    private function syncRange(string $from, string $to, string $triggeredBy, string $logType, string $label): array
    {
        if (!$this->client->isConfigured()) {
            throw new RuntimeException('ERP API base URL is not configured.');
        }

        $pageSize = (int) (function_exists('setting') ? setting('erp_sales_sync_page_size', '500') : 500);
        $pageSize = max(50, min($pageSize, 1000));
        $maxPages = (int) (function_exists('setting') ? setting('erp_sales_sync_max_pages', '40') : 40);
        $maxPages = max(1, min($maxPages, 500));

        $batchId = $this->uuidv4();
        $logId = $this->openLog($logType, $triggeredBy, $batchId, $label);

        $inserted = 0;
        $skipped = 0;
        $pagesUsed = 0;
        $errors = [];

        try {
            $insertStmt = $this->prepareInsertStmt();

            for ($page = 1; $page <= $maxPages; $page++) {
                $resp = $this->client->get('sales', 'recent', [
                    'from' => $from,
                    'to' => $to,
                    'page' => $page,
                    'limit' => $pageSize,
                ]);
                $rows = is_array($resp['data'] ?? null) ? $resp['data'] : [];
                if (empty($rows)) {
                    break;
                }
                $pagesUsed++;

                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    try {
                        $params = $this->mapBill($row, $batchId);
                    } catch (Throwable $e) {
                        $errors[] = 'map: ' . $e->getMessage();
                        $skipped++;
                        continue;
                    }
                    if ($params === null) {
                        $skipped++;
                        continue;
                    }
                    try {
                        $insertStmt->execute($params);
                        if ($insertStmt->rowCount() > 0) {
                            $inserted++;
                        } else {
                            $skipped++;
                        }
                    } catch (Throwable $e) {
                        $errors[] = 'insert: ' . $e->getMessage();
                        $skipped++;
                    }
                }

                if (count($rows) < $pageSize) {
                    break;
                }
            }

            $stats = [
                'inserted' => $inserted,
                'skipped' => $skipped,
                'pages' => $pagesUsed,
                'batch_id' => $batchId,
                'errors' => array_slice($errors, 0, 20),
            ];

            $this->closeLog($logId, 'success', $stats, null);
            $this->bumpLastRun();

            return $stats;
        } catch (Throwable $e) {
            $this->closeLog($logId, 'error', [
                'inserted' => $inserted,
                'skipped' => $skipped,
                'pages' => $pagesUsed,
            ], $e->getMessage());
            throw $e;
        }
    }

    // ── ERP row → sales_data parameters ─────────────────────────────────

    /**
     * @param array<string, mixed> $row
     * @return list<mixed>|null Returns ordered values for prepareInsertStmt() or NULL if the
     *                          row is unusable (missing bill_no or sale_date).
     */
    private function mapBill(array $row, string $batchId): ?array
    {
        $billRaw = $row['bill'] ?? null;
        $bill = is_array($billRaw) ? $billRaw : $row;

        $billNo = trim((string) ($bill['no'] ?? $bill['bill_no'] ?? $bill['doc_no'] ?? $row['bill_no'] ?? ''));
        if ($billNo === '') {
            return null;
        }

        $saleDateRaw = (string) ($bill['date'] ?? $bill['sale_date'] ?? $row['date'] ?? $row['sale_date'] ?? '');
        $saleDate = $this->parseDate($saleDateRaw);
        if ($saleDate === null) {
            return null;
        }

        // Branch resolution: erp_branch_map → ERP-provided name → 'Branch #ID'
        $branchRaw = $row['branch'] ?? null;
        $erpBranchId = (int) (is_array($branchRaw) ? ($branchRaw['id'] ?? 0) : ($row['branch_id'] ?? 0));
        $branchName = is_array($branchRaw) ? trim((string) ($branchRaw['name'] ?? '')) : trim((string) ($row['branch_name'] ?? ''));
        $branchName = $this->resolveBranchName($erpBranchId, $branchName);

        $erpBillId = (int) ($bill['id'] ?? $row['bill_id'] ?? 0) ?: null;

        $customerName = '';
        if (isset($row['customer']) && is_array($row['customer'])) {
            $customerName = trim((string) ($row['customer']['name'] ?? ''));
        } elseif (isset($row['customer_name'])) {
            $customerName = trim((string) $row['customer_name']);
        }

        $cashier = trim((string) ($row['cashier_name'] ?? $row['user_name'] ?? $row['cashier'] ?? ''));

        $totalAmount = $this->num($bill['grand_total'] ?? $bill['total'] ?? $row['grand_total'] ?? $row['total_amount'] ?? null);
        $totalBefore = $this->num($bill['total_before_discount'] ?? $bill['subtotal'] ?? $row['subtotal'] ?? null);
        $discount    = $this->num($bill['discount_total'] ?? $bill['discount'] ?? $row['discount_total'] ?? $row['discount'] ?? null);
        $vat         = $this->num($bill['vat'] ?? $bill['vat_amount'] ?? $bill['tax_amount'] ?? $row['vat'] ?? null);
        $goodsValue  = $this->num($bill['goods_value'] ?? $bill['net_goods'] ?? $row['goods_value'] ?? null);

        // Payment split.
        [$cash, $transfer, $credit, $primaryMethod, $cardTail] = $this->splitPayments($row['payments'] ?? null, $row, $totalAmount);

        return [
            $batchId,                       // import_batch_id
            $billNo,                        // bill_no
            null,                           // cycle_code
            null,                           // cycle_date
            $saleDate,                      // sale_date
            null,                           // country (ERP does not provide)
            $branchName !== '' ? $branchName : null,
            $cashier !== '' ? $cashier : null,
            $customerName !== '' ? $customerName : null,
            $totalBefore,
            null,                           // discount_coupon (not split by ERP)
            null,                           // discount_requested
            null,                           // discount_return
            null,                           // discount_promo
            $discount,
            $goodsValue,
            $vat,
            $totalAmount,
            $primaryMethod,
            $cardTail,
            null,                           // cash_received
            null,                           // change_amount
            $cash,
            $transfer,
            $credit,
            $erpBillId,                     // erp_bill_id
            $erpBranchId > 0 ? $erpBranchId : null,
            1,                              // synced_from_erp
            date('Y-m-d H:i:s'),            // last_synced_at
        ];
    }

    /**
     * @param mixed $paymentsRaw ERP `payments[]` or null
     * @param array<string,mixed> $row
     * @return array{0:?float,1:?float,2:?float,3:?string,4:?string}
     */
    private function splitPayments($paymentsRaw, array $row, ?float $totalAmount): array
    {
        $cash = null; $transfer = null; $credit = null;
        $primaryMethod = null; $cardTail = null;

        if (is_array($paymentsRaw) && !empty($paymentsRaw)) {
            foreach ($paymentsRaw as $p) {
                if (!is_array($p)) continue;
                $method = strtolower(trim((string) ($p['method'] ?? $p['type'] ?? $p['channel'] ?? '')));
                $amount = $this->num($p['amount'] ?? $p['value'] ?? 0);
                if ($amount === null) continue;
                if ($primaryMethod === null) $primaryMethod = $method ?: null;
                if (!empty($p['card_last4']) && $cardTail === null) {
                    $cardTail = (string) $p['card_last4'];
                }
                $bucket = $this->classifyPaymentMethod($method);
                if ($bucket === 'cash')     $cash     = ($cash ?? 0) + $amount;
                elseif ($bucket === 'transfer') $transfer = ($transfer ?? 0) + $amount;
                elseif ($bucket === 'credit')   $credit   = ($credit ?? 0) + $amount;
            }
            return [$cash, $transfer, $credit, $primaryMethod, $cardTail];
        }

        // Fallback: single method string
        $methodStr = strtolower(trim((string) ($row['payment_method'] ?? '')));
        if ($methodStr !== '' && $totalAmount !== null) {
            $primaryMethod = $methodStr;
            $bucket = $this->classifyPaymentMethod($methodStr);
            if ($bucket === 'cash')     $cash = $totalAmount;
            elseif ($bucket === 'transfer') $transfer = $totalAmount;
            elseif ($bucket === 'credit')   $credit = $totalAmount;
        }
        return [$cash, $transfer, $credit, $primaryMethod, $cardTail];
    }

    private function classifyPaymentMethod(string $method): string
    {
        if ($method === '') return 'unknown';
        if (str_contains($method, 'cash') || str_contains($method, 'เงินสด')) return 'cash';
        if (str_contains($method, 'transfer') || str_contains($method, 'qr') || str_contains($method, 'promptpay') || str_contains($method, 'โอน')) return 'transfer';
        if (str_contains($method, 'card') || str_contains($method, 'credit') || str_contains($method, 'visa') || str_contains($method, 'master') || str_contains($method, 'บัตร')) return 'credit';
        return 'unknown';
    }

    private function resolveBranchName(int $erpBranchId, string $rawName): string
    {
        if ($this->branchMap === null) {
            $this->branchMap = [];
            try {
                $rows = $this->pdo->query('SELECT m.erp_branch_id, m.erp_name, m.erp_shortcode, sl.name_en, sl.name_th
                                             FROM erp_branch_map m
                                        LEFT JOIN store_locations sl ON sl.id = m.local_store_location_id')
                    ->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $name = trim((string) ($r['name_en'] ?? '')) ?: trim((string) ($r['name_th'] ?? '')) ?: trim((string) ($r['erp_name'] ?? ''));
                    $this->branchMap[(int) $r['erp_branch_id']] = [
                        'name' => $name ?: null,
                        'shortcode' => trim((string) ($r['erp_shortcode'] ?? '')) ?: null,
                    ];
                }
            } catch (Throwable $e) {
                $this->branchMap = [];
            }
        }
        if ($erpBranchId > 0 && isset($this->branchMap[$erpBranchId]['name']) && $this->branchMap[$erpBranchId]['name']) {
            return (string) $this->branchMap[$erpBranchId]['name'];
        }
        return $rawName;
    }

    private function prepareInsertStmt(): PDOStatement
    {
        $sql = 'INSERT IGNORE INTO sales_data
            (import_batch_id, bill_no, cycle_code, cycle_date, sale_date, country, branch,
             cashier, customer_name, total_before_discount, discount_coupon, discount_requested,
             discount_return, discount_promo, discount, goods_value, vat_amount, total_amount,
             payment_method, card_last_digits, cash_received, change_amount, cash, transfer, credit_card,
             erp_bill_id, erp_branch_id, synced_from_erp, last_synced_at)
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        return $this->pdo->prepare($sql);
    }

    // ── Helpers ─────────────────────────────────────────────────────────

    private function num($v): ?float
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) return (float) $v;
        $clean = preg_replace('/[^\d\.\-]/', '', (string) $v);
        return $clean === '' ? null : (float) $clean;
    }

    private function parseDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') return null;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function uuidv4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    // ── Log helpers (write to upload_logs to keep one timeline) ────────

    private function openLog(string $fileType, string $triggeredBy, string $batchId, string $label): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO upload_logs (filename, file_type, status, message, rows_imported, import_batch_id, uploaded_by)
                                     VALUES (?, ?, 'success', ?, 0, ?, NULL)");
        $stmt->execute([
            $label,
            $fileType,
            'Triggered by: ' . $triggeredBy . ' · in progress',
            $batchId,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    private function closeLog(int $logId, string $status, array $stats, ?string $errorMessage): void
    {
        $msg = sprintf(
            'ERP sales sync · inserted=%d · skipped=%d · pages=%d',
            (int) ($stats['inserted'] ?? 0),
            (int) ($stats['skipped'] ?? 0),
            (int) ($stats['pages'] ?? 0)
        );
        if (!empty($stats['errors'])) {
            $msg .= ' · errors: ' . implode(' | ', array_slice((array) $stats['errors'], 0, 5));
        }
        if ($errorMessage) {
            $msg .= ' · FATAL: ' . $errorMessage;
        }
        $this->pdo->prepare("UPDATE upload_logs SET status = ?, message = ?, rows_imported = ? WHERE id = ?")
            ->execute([$status, $msg, (int) ($stats['inserted'] ?? 0), $logId]);
    }

    private function bumpLastRun(): void
    {
        try {
            $this->pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('erp_sales_sync_last_run_at', ?)
                                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute([date('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            // ignore — non-fatal
        }
    }
}

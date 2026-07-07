<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$format = strtolower(trim((string) ($_GET['format'] ?? 'csv')));
if (!in_array($format, ['csv', 'xlsx'], true)) {
    $format = 'csv';
}

[$where, $params] = admin_products_list_filter($_GET);

$sql = "SELECT p.id, p.erp_sku, p.name, p.slug, c.name AS category_name,
               dg.name AS deal_group_name,
               p.price, p.wholesale_price, p.wholesale_min_qty,
               p.stock, p.weight_grams,
               p.is_featured, p.is_new, p.is_active, p.created_at
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN deal_groups dg ON dg.id = p.deal_group_id
        $where
        ORDER BY p.created_at DESC, p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$headerRow = [
    'id',
    'erp_sku',
    'name',
    'slug',
    'category',
    'deal_group',
    'price',
    'wholesale_price',
    'wholesale_min_qty',
    'stock',
    'weight_grams',
    'is_featured',
    'is_new',
    'is_active',
    'created_at',
];

$dataRows = [];
foreach ($rows as $r) {
    $dataRows[] = [
        (int) $r['id'],
        (string) ($r['erp_sku'] ?? ''),
        (string) ($r['name'] ?? ''),
        (string) ($r['slug'] ?? ''),
        (string) ($r['category_name'] ?? ''),
        (string) ($r['deal_group_name'] ?? ''),
        $r['price'] !== null ? (float) $r['price'] : 0,
        $r['wholesale_price'] !== null ? (float) $r['wholesale_price'] : 0,
        (int) ($r['wholesale_min_qty'] ?? 0),
        (int) ($r['stock'] ?? 0),
        (int) ($r['weight_grams'] ?? 0),
        (int) ($r['is_featured'] ?? 0),
        (int) ($r['is_new'] ?? 0),
        (int) ($r['is_active'] ?? 0),
        (string) ($r['created_at'] ?? ''),
    ];
}

$ts = date('Ymd_His');
$fname = "products_{$ts}.{$format}";

while (ob_get_level() > 0) {
    ob_end_clean();
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    echo "\xEF\xBB\xBF"; // UTF-8 BOM so Excel recognises Thai characters

    $out = fopen('php://output', 'w');
    fputcsv($out, $headerRow);
    foreach ($dataRows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// XLSX
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "XLSX export ต้องการ vendor/autoload.php (PhpSpreadsheet) ไม่พบในระบบ — โปรดใช้ Export CSV แทน";
    exit;
}
require_once $autoload;

$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Products');
$sheet->fromArray($headerRow, null, 'A1');
if (!empty($dataRows)) {
    $sheet->fromArray($dataRows, null, 'A2');
}
$sheet->freezePane('A2');

$lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headerRow));
$sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
$sheet->getStyle("A1:{$lastCol}1")->getFill()
    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('F3F4F6');

foreach (range(1, count($headerRow)) as $colIdx) {
    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
$writer->save('php://output');
exit;

<?php
$pageTitle = 'Orders';
require_once __DIR__ . '/includes/header.php';

$message = '';
$messageIcon = 'success';
if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $message = $adLang === 'th' ? 'ลบคำสั่งซื้อแล้ว' : 'Order deleted.';
}
if (isset($_GET['created']) && $_GET['created'] === '1') {
    $message = $adLang === 'th' ? 'สร้างคำสั่งซื้อเรียบร้อย' : 'Order created successfully.';
}
if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $message = $adLang === 'th' ? 'บันทึกการแก้ไขคำสั่งซื้อแล้ว' : 'Order updated successfully.';
}

// Channel display metadata (color + icon) — used in list + detail.
$channelMeta = [
    'online'    => ['label' => 'Online',    'icon' => 'fa-solid fa-globe',               'cls' => 'bg-gray-100 text-gray-600'],
    'line'      => ['label' => 'LINE',      'icon' => 'fa-brands fa-line',               'cls' => 'bg-green-100 text-green-700'],
    'whatsapp'  => ['label' => 'WhatsApp',  'icon' => 'fa-brands fa-whatsapp',           'cls' => 'bg-green-100 text-green-800'],
    'facebook'  => ['label' => 'Facebook',  'icon' => 'fa-brands fa-facebook-messenger', 'cls' => 'bg-blue-100 text-blue-700'],
    'instagram' => ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram',          'cls' => 'bg-pink-100 text-pink-700'],
    'tiktok'    => ['label' => 'TikTok',    'icon' => 'fa-brands fa-tiktok',             'cls' => 'bg-gray-800 text-white'],
    'shopee'    => ['label' => 'Shopee',    'icon' => 'fa-solid fa-bag-shopping',        'cls' => 'bg-orange-100 text-orange-700'],
    'lazada'    => ['label' => 'Lazada',    'icon' => 'fa-solid fa-bag-shopping',        'cls' => 'bg-purple-100 text-purple-700'],
    'phone'     => ['label' => 'Phone',     'icon' => 'fa-solid fa-phone',               'cls' => 'bg-sky-100 text-sky-700'],
    'walkin'    => ['label' => 'Walk-in',   'icon' => 'fa-solid fa-shoe-prints',         'cls' => 'bg-amber-100 text-amber-700'],
    'other'     => ['label' => 'Other',     'icon' => 'fa-solid fa-tag',                 'cls' => 'bg-gray-100 text-gray-600'],
];
$hasManualCols = orders_has_manual_columns();

// Payment method options (shared by the update panel + readable labels).
$payMethods = [
    'cash'        => $adLang === 'th' ? 'เงินสด (Cash)' : 'Cash',
    'transfer'    => $adLang === 'th' ? 'โอนเงิน (Transfer)' : 'Bank Transfer',
    'credit_card' => $adLang === 'th' ? 'บัตรเครดิต (Credit Card)' : 'Credit Card',
    'promptpay'   => $adLang === 'th' ? 'พร้อมเพย์ (PromptPay)' : 'PromptPay',
    'qr'          => 'QR Code',
];
$payMethodLabel = static function (?string $key) use ($payMethods): string {
    $key = (string) $key;
    return $payMethods[$key] ?? ($key !== '' ? ucfirst(str_replace('_', ' ', $key)) : '-');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $st = $pdo->prepare('SELECT id, order_number FROM orders WHERE id = ?');
        $st->execute([$orderId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $message = 'Order not found.';
        } else {
            restoreOrderStock($orderId);
            $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
            $qs = ['deleted' => '1'];
            $rs = trim((string) ($_POST['redirect_status'] ?? ''));
            $rb = trim((string) ($_POST['redirect_branch'] ?? ''));
            $rc = trim((string) ($_POST['redirect_channel'] ?? ''));
            $rq = trim((string) ($_POST['redirect_q'] ?? ''));
            if ($rs !== '') {
                $qs['status'] = $rs;
            }
            if ($rb !== '') {
                $qs['branch'] = $rb;
            }
            if ($rc !== '') {
                $qs['channel'] = $rc;
            }
            if ($rq !== '') {
                $qs['q'] = $rq;
            }
            header('Location: orders.php?' . http_build_query($qs));
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
    $orderId = intval($_POST['order_id']);
    $newStatus = $_POST['new_status'];
    $validStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    $validPayments = ['pending', 'paid', 'failed', 'refunded'];
    $st = $pdo->prepare('SELECT status, payment_status, payment_method FROM orders WHERE id = ?');
    $st->execute([$orderId]);
    $prevRow = $st->fetch();
    if (!$prevRow) {
        $message = 'Order not found.';
    } elseif (!in_array($newStatus, $validStatuses, true)) {
        $message = 'Invalid status.';
    } else {
        $oldStatus = $prevRow['status'];
        $pay = in_array($_POST['payment_status'] ?? '', $validPayments, true) ? $_POST['payment_status'] : 'pending';
        $payMethod = trim($_POST['payment_method'] ?? '');
        $notes = trim($_POST['admin_notes'] ?? '');
        $tracking = trim($_POST['tracking_number'] ?? '');

        $blocked = false;
        if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
            restoreOrderStock($orderId);
        } elseif ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
            $react = deductOrderStockForReactivate($orderId);
            if (!$react['ok']) {
                $message = $react['message'] ?? 'Cannot change status.';
                $blocked = true;
            }
        }

        if (!$blocked) {
            $prevPay = $prevRow['payment_status'] ?? null;
            $prevPayMethod = $prevRow['payment_method'] ?? null;
            try {
                $pdo->prepare('UPDATE orders SET status = ?, payment_status = ?, payment_method = ?, notes = ?, tracking_number = ? WHERE id = ?')
                    ->execute([$newStatus, $pay, $payMethod !== '' ? $payMethod : null, $notes, $tracking !== '' ? $tracking : null, $orderId]);
                $message = 'Order updated!';
            } catch (Throwable $e) {
                $pdo->prepare('UPDATE orders SET status = ?, payment_status = ?, notes = ? WHERE id = ?')
                    ->execute([$newStatus, $pay, $notes, $orderId]);
                $message = 'Order updated! (Run database_update.sql to enable tracking number column.)';
            }
            $adminId = (int) ($_SESSION['admin_id'] ?? 0) ?: null;
            if ($oldStatus !== $newStatus) {
                logOrderActivity($orderId, $adminId, 'status_change', $oldStatus, $newStatus);
            }
            if ((string) $prevPayMethod !== $payMethod) {
                logOrderActivity($orderId, $adminId, 'payment_update', $payMethodLabel($prevPayMethod), $payMethodLabel($payMethod), 'Payment method changed');
            }
            if ($prevPay !== null && $prevPay !== $pay) {
                logOrderActivity($orderId, $adminId, 'payment_update', $prevPay, $pay);
            }
        }
    }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_order_email'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
        $messageIcon = 'error';
    } else {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $st->execute([$orderId]);
        $orderRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$orderRow) {
            $message = 'Order not found.';
            $messageIcon = 'error';
        } else {
            $extra = [
                'shipping_cost' => trim((string) ($_POST['email_shipping_cost'] ?? '')),
                'payment_instructions' => trim((string) ($_POST['email_payment_instructions'] ?? '')),
                'valid_until' => trim((string) ($_POST['email_valid_until'] ?? '')),
            ];
            $templateKey = trim((string) ($_POST['email_template'] ?? 'custom'));
            $subject = trim((string) ($_POST['email_subject'] ?? ''));
            $bodyPlain = trim((string) ($_POST['email_body'] ?? ''));
            $toEmail = trim((string) ($_POST['email_to'] ?? ($orderRow['customer_email'] ?? '')));
            $adminId = (int) ($_SESSION['admin_id'] ?? 0) ?: null;
            $result = notifyOrderEmailToCustomer($orderRow, $toEmail, $subject, $bodyPlain, $adminId, $templateKey);
            if (!empty($result['success'])) {
                $message = $adLang === 'th' ? 'ส่งอีเมลถึงลูกค้าแล้ว' : 'Email sent to customer.';
                $messageIcon = 'success';
            } else {
                $message = $result['message'] ?? 'Failed to send email.';
                $messageIcon = 'error';
            }
        }
    }
}

$viewOrder = null;
$viewOrderMissing = false;
$orderEmailLog = [];
$orderEmailTemplates = function_exists('order_email_templates') ? order_email_templates() : [];
$orderEmailDefaultKey = 'custom';
$orderEmailDraft = ['subject' => '', 'body_plain' => ''];
$orderEmailSmtpReady = function_exists('order_customer_email_smtp_ready') ? order_customer_email_smtp_ready() : false;
$orderEmailClientTemplates = [];
if (isset($_GET['view'])) {
    $viewId = intval($_GET['view']);
    $viewOrder = orders_fetch_for_admin_view($viewId);
    if (!$viewOrder) {
        $viewOrderMissing = true;
    }
    if ($viewOrder) {
        $orderItems = $pdo->prepare("SELECT oi.*, p.image, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $orderItems->execute([$viewId]);
        $orderItems = $orderItems->fetchAll();

        // Activity log + creating admin name (only if tables/columns exist).
        $activityLog = [];
        if (function_exists('order_activity_log_exists') && order_activity_log_exists()) {
            $alStmt = $pdo->prepare("SELECT al.*, a.name AS admin_name FROM order_activity_log al LEFT JOIN admin_users a ON al.admin_id = a.id WHERE al.order_id = ? ORDER BY al.created_at ASC, al.id ASC");
            $alStmt->execute([$viewId]);
            $activityLog = $alStmt->fetchAll();
        }
        $createdByName = '';
        if ($hasManualCols && !empty($viewOrder['created_by_admin_id'])) {
            $cb = $pdo->prepare('SELECT name FROM admin_users WHERE id = ?');
            $cb->execute([(int) $viewOrder['created_by_admin_id']]);
            $createdByName = (string) $cb->fetchColumn();
        }
        try {
            $orderEmailLog = get_order_email_log($viewId);
            $orderEmailTemplates = order_email_templates();
            $orderEmailDefaultKey = order_email_default_template_key($viewOrder);
            $orderEmailDraft = order_email_render_template($orderEmailDefaultKey, $viewOrder);
            $orderEmailSmtpReady = order_customer_email_smtp_ready();
            foreach ($orderEmailTemplates as $tKey => $tMeta) {
                $orderEmailClientTemplates[$tKey] = [
                    'subject' => $tMeta['subject'],
                    'body' => $tMeta['body'],
                ];
            }
        } catch (Throwable $e) {
            $orderEmailLog = [];
        }
    }
}

$statusFilter = $_GET['status'] ?? '';
$branchFilter = trim($_GET['branch'] ?? '');
$channelFilter = trim($_GET['channel'] ?? '');
$searchQuery  = trim($_GET['q'] ?? '');
$intlFilter = isset($_GET['intl']) && $_GET['intl'] === '1';
$where  = "1=1";
$params = [];
if ($statusFilter) { $where .= " AND o.status = ?"; $params[] = $statusFilter; }
if ($intlFilter) {
    if (orders_has_delivery_columns()) {
        $where .= " AND (LOWER(TRIM(o.shipping_country)) NOT IN ('thailand','th','ไทย','ประเทศไทย') OR o.delivery_type = 'international') AND TRIM(o.shipping_country) != ''";
    } else {
        $where .= " AND LOWER(TRIM(o.shipping_country)) NOT IN ('thailand','th','ไทย','ประเทศไทย') AND TRIM(o.shipping_country) != ''";
    }
}
if ($branchFilter !== '') { $where .= " AND COALESCE(o.branch_code, 'main') = ?"; $params[] = $branchFilter; }
if ($channelFilter !== '' && $hasManualCols) { $where .= " AND o.source_channel = ?"; $params[] = $channelFilter; }
if ($searchQuery)  { $where .= " AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ?)"; $params[] = "%{$searchQuery}%"; $params[] = "%{$searchQuery}%"; $params[] = "%{$searchQuery}%"; }

$stmt = $pdo->prepare("SELECT o.* FROM orders o WHERE {$where} ORDER BY o.created_at DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusCounts = $pdo->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalOrders = array_sum($statusCounts);
$intlPendingCount = (int) $pdo->query(
    orders_has_delivery_columns()
        ? "SELECT COUNT(*) FROM orders WHERE status = 'pending' AND (LOWER(TRIM(shipping_country)) NOT IN ('thailand','th','ไทย','ประเทศไทย') OR delivery_type = 'international') AND TRIM(shipping_country) != ''"
        : "SELECT COUNT(*) FROM orders WHERE status = 'pending' AND LOWER(TRIM(shipping_country)) NOT IN ('thailand','th','ไทย','ประเทศไทย') AND TRIM(shipping_country) != ''"
)->fetchColumn();
$si = ['pending'=>'fa-hourglass-half','confirmed'=>'fa-check','processing'=>'fa-spinner','shipped'=>'fa-truck','delivered'=>'fa-check-double','cancelled'=>'fa-times'];
?>

<?php
if ($message) {
    $lower = strtolower($message);
    foreach (['fail', 'invalid', 'not found', 'cannot', 'error', 'security'] as $needle) {
        if (strpos($lower, $needle) !== false) { $messageIcon = 'error'; break; }
    }
}
?>
<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => { if (window.swalToast) { swalToast(<?= json_encode($message, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($messageIcon) ?>); } else { showToast(<?= json_encode($message, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($messageIcon) ?>); } });</script>
<?php endif; ?>

<?php if ($viewOrderMissing): ?>
<div class="max-w-5xl">
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 text-center">
        <i class="fas fa-exclamation-circle text-amber-500 text-3xl mb-3"></i>
        <p class="font-bold text-gray-800 mb-2"><?= $adLang === 'th' ? 'ไม่พบคำสั่งซื้อ' : 'Order not found' ?></p>
        <a href="orders.php" class="inline-flex items-center gap-2 text-brand-600 font-semibold text-sm hover:underline">
            <i class="fas fa-arrow-left"></i> <?= $adLang === 'th' ? 'กลับรายการคำสั่งซื้อ' : 'Back to orders' ?>
        </a>
    </div>
</div>
<?php elseif ($viewOrder): ?>
<!-- Order Detail View -->
<div class="max-w-5xl">
    <div class="flex items-center justify-between mb-5">
        <div class="flex items-center gap-3">
            <?php
            $ordersListQs = array_filter(['status' => $statusFilter ?: null, 'branch' => $branchFilter ?: null, 'channel' => $channelFilter ?: null, 'q' => $searchQuery ?: null]);
            $ordersListHref = 'orders.php' . ($ordersListQs ? '?' . http_build_query($ordersListQs) : '');
            ?>
            <a href="<?= htmlspecialchars($ordersListHref) ?>" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left text-lg"></i></a>
            <div>
                <h2 class="font-bold text-gray-800 text-lg">Order #<?= htmlspecialchars($viewOrder['order_number']) ?></h2>
                <p class="text-xs text-gray-400"><i class="fas fa-calendar mr-1"></i> <?= date('M j, Y H:i', strtotime($viewOrder['created_at'])) ?></p>
            </div>
            <a href="order-new.php?edit=<?= (int) $viewOrder['id'] ?>" class="ml-2 inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 px-3 py-1.5 rounded-xl text-xs font-bold transition">
                <i class="fas fa-pen-to-square"></i> <?= $adLang === 'th' ? 'แก้ไข' : 'Edit' ?>
            </a>
        </div>
        <div class="flex items-center gap-2">
            <?php
            $sc = ['pending'=>'bg-yellow-100 text-yellow-700 border-yellow-200','confirmed'=>'bg-blue-100 text-blue-700 border-blue-200','processing'=>'bg-indigo-100 text-indigo-700 border-indigo-200','shipped'=>'bg-purple-100 text-purple-700 border-purple-200','delivered'=>'bg-green-100 text-green-700 border-green-200','cancelled'=>'bg-red-100 text-red-700 border-red-200'];
            ?>
            <span class="px-3 py-1.5 rounded-xl text-sm font-bold border <?= $sc[$viewOrder['status']] ?? '' ?>">
                <i class="fas <?= $si[$viewOrder['status']] ?? 'fa-question' ?> mr-1"></i> <?= ucfirst($viewOrder['status']) ?>
            </span>
            <?php if ($viewOrder['is_wholesale']): ?>
            <span class="px-3 py-1.5 rounded-xl text-sm font-bold bg-purple-100 text-purple-700 border border-purple-200"><i class="fas fa-boxes-stacked mr-1"></i> Wholesale</span>
            <?php endif; ?>
            <?php if (order_is_international_order($viewOrder)): ?>
            <span class="px-3 py-1.5 rounded-xl text-sm font-bold bg-amber-100 text-amber-800 border border-amber-200"><i class="fas fa-globe-americas mr-1"></i> International</span>
            <?php elseif (order_get_delivery_type($viewOrder) === 'hotel'): ?>
            <span class="px-3 py-1.5 rounded-xl text-sm font-bold bg-blue-100 text-blue-800 border border-blue-200"><i class="fas fa-hotel mr-1"></i> Hotel</span>
            <?php endif; ?>
            <?php if (($viewOrder['branch_code'] ?? 'main') === 'ptn'): ?>
            <span class="px-3 py-1.5 rounded-xl text-sm font-bold bg-violet-100 text-violet-800 border border-violet-200"><i class="fas fa-qrcode mr-1"></i> PTN · Pratunam</span>
            <?php endif; ?>
            <?php
            $vch = $viewOrder['source_channel'] ?? 'online';
            $vcm = $channelMeta[$vch] ?? $channelMeta['other'];
            if ($vch !== 'online'):
            ?>
            <span class="px-3 py-1.5 rounded-xl text-sm font-bold <?= $vcm['cls'] ?>"><i class="<?= $vcm['icon'] ?> mr-1"></i> <?= $vcm['label'] ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($viewOrder['is_manual'])): ?>
    <div class="mb-5 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-800 flex flex-wrap items-center gap-x-4 gap-y-1">
        <span class="font-bold"><i class="fas fa-pen-to-square mr-1"></i> <?= $adLang === 'th' ? 'คำสั่งซื้อสร้างด้วยมือ' : 'Manual order' ?></span>
        <?php if (!empty($createdByName)): ?>
        <span><i class="fas fa-user-shield mr-1 text-amber-500"></i> <?= $adLang === 'th' ? 'สร้างโดย' : 'Created by' ?> <strong><?= htmlspecialchars($createdByName) ?></strong></span>
        <?php endif; ?>
        <?php if (!empty($viewOrder['source_reference'])): ?>
        <span class="break-all"><i class="fas fa-link mr-1 text-amber-500"></i>
            <?php $ref = (string) $viewOrder['source_reference']; ?>
            <?php if (preg_match('~^https?://~i', $ref)): ?>
            <a href="<?= htmlspecialchars($ref) ?>" target="_blank" rel="noopener" class="underline hover:text-amber-900"><?= htmlspecialchars($ref) ?></a>
            <?php else: ?>
            <?= htmlspecialchars($ref) ?>
            <?php endif; ?>
        </span>
        <?php endif; ?>
        <span class="text-[11px] text-amber-600"><i class="fas fa-circle-info mr-1"></i> <?= $adLang === 'th' ? 'ไม่ตัดสต็อกเว็บ (POS จัดการ)' : 'Website stock not deducted (handled by POS)' ?></span>
    </div>
    <?php endif; ?>

    <div class="grid md:grid-cols-3 gap-5 mb-5">
        <!-- Customer Info -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fas fa-user text-blue-600 text-xs"></i></div>
                Customer
            </h3>
            <div class="text-sm space-y-2 text-gray-600">
                <?php
                $viewPrefContact = trim((string) ($viewOrder['preferred_contact'] ?? ''));
                if ($viewPrefContact === '' && !empty($viewOrder['notes']) && preg_match('/Preferred contact:\s*(\w+)/i', (string) $viewOrder['notes'], $prefMatch)) {
                    $viewPrefContact = strtolower($prefMatch[1]);
                }
                $custEmail = (string) ($viewOrder['customer_email'] ?? '');
                $custPhone = (string) ($viewOrder['customer_phone'] ?? '');
                $waHref = order_whatsapp_href($custPhone);
                $mailHref = order_mailto_href($custEmail, (string) $viewOrder['order_number']);
                ?>
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($viewOrder['customer_name']) ?></p>
                <p class="flex items-center gap-2"><i class="fas fa-envelope text-gray-400 w-4"></i> <?= htmlspecialchars($custEmail) ?></p>
                <p class="flex items-center gap-2"><i class="fas fa-phone text-gray-400 w-4"></i> <?= htmlspecialchars($custPhone ?: '-') ?></p>
                <p class="flex items-center gap-2"><i class="fas fa-globe text-gray-400 w-4"></i> <?= htmlspecialchars($viewOrder['shipping_country']) ?></p>
                <?php if ($viewPrefContact !== ''): ?>
                <p class="flex items-center gap-2 text-xs"><i class="fas fa-comment-dots text-gray-400 w-4"></i> Preferred: <strong><?= htmlspecialchars(ucfirst($viewPrefContact)) ?></strong></p>
                <?php endif; ?>
                <div class="flex flex-wrap gap-2 pt-2">
                    <?php if ($custEmail !== ''): ?>
                    <a href="<?= htmlspecialchars($mailHref) ?>" class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-100 px-2.5 py-1 rounded-lg text-[11px] font-bold transition">
                        <i class="fas fa-envelope"></i> Email
                    </a>
                    <button type="button" class="copy-contact inline-flex items-center gap-1 bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 px-2.5 py-1 rounded-lg text-[11px] font-bold transition" data-copy="<?= htmlspecialchars($custEmail, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fas fa-copy"></i> Copy email
                    </button>
                    <?php endif; ?>
                    <?php if ($waHref !== ''): ?>
                    <a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 bg-green-50 hover:bg-green-100 text-green-700 border border-green-100 px-2.5 py-1 rounded-lg text-[11px] font-bold transition">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                    <?php endif; ?>
                    <?php if ($custPhone !== ''): ?>
                    <button type="button" class="copy-contact inline-flex items-center gap-1 bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 px-2.5 py-1 rounded-lg text-[11px] font-bold transition" data-copy="<?= htmlspecialchars($custPhone, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fas fa-copy"></i> Copy phone
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Shipping Info -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center"><i class="fas fa-truck text-green-600 text-xs"></i></div>
                Shipping
            </h3>
            <div class="text-sm space-y-2 text-gray-600">
                <p class="flex items-center gap-2"><i class="fas fa-shipping-fast text-gray-400 w-4"></i> <?= e(order_delivery_type_label(order_get_delivery_type($viewOrder))) ?></p>
                <?php if (!empty($viewOrder['hotel_name'])): ?>
                <p class="flex items-center gap-2"><i class="fas fa-hotel text-gray-400 w-4"></i> <?= htmlspecialchars($viewOrder['hotel_name']) ?><?php if (!empty($viewOrder['hotel_room'])): ?> · Rm <?= htmlspecialchars($viewOrder['hotel_room']) ?><?php endif; ?></p>
                <?php if (!empty($viewOrder['hotel_check_in'])): ?>
                <p class="flex items-center gap-2 text-xs"><i class="fas fa-calendar text-gray-400 w-4"></i> Check-in: <?= htmlspecialchars($viewOrder['hotel_check_in']) ?></p>
                <?php endif; ?>
                <?php endif; ?>
                <p class="flex items-center gap-2"><i class="fas fa-coins text-gray-400 w-4"></i> ฿<?= number_format($viewOrder['shipping_cost']) ?></p>
                <?php if (!empty($viewOrder['tracking_number'])): ?>
                <p class="flex items-center gap-2 font-mono text-sm font-bold text-brand-700"><i class="fas fa-barcode text-gray-400 w-4"></i> <?= htmlspecialchars($viewOrder['tracking_number']) ?></p>
                <?php endif; ?>
                <div class="mt-2 p-2 bg-gray-50 rounded-lg text-xs text-gray-500">
                    <i class="fas fa-map-marker-alt text-red-400 mr-1"></i> <?= nl2br(htmlspecialchars($viewOrder['shipping_address'])) ?>
                </div>
            </div>
        </div>

        <!-- Update Status -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center"><i class="fas fa-cog text-orange-600 text-xs"></i></div>
                Update
            </h3>
            <form method="POST" class="space-y-3">
                <?php csrf_field(); ?>
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="order_id" value="<?= $viewOrder['id'] ?>">
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Order Status</label>
                    <select name="new_status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-brand-600">
                        <?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $viewOrder['status'] == $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Payment</label>
                    <select name="payment_status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-brand-600">
                        <?php foreach (['pending','paid','failed','refunded'] as $s): ?>
                        <option value="<?= $s ?>" <?= $viewOrder['payment_status'] == $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block"><i class="fas fa-money-bill-wave mr-0.5"></i> <?= $adLang === 'th' ? 'วิธีชำระเงิน' : 'Payment method' ?></label>
                    <?php $vpm = (string) ($viewOrder['payment_method'] ?? ''); ?>
                    <select name="payment_method" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-brand-600">
                        <?php foreach ($payMethods as $pmKey => $pmLabel): ?>
                        <option value="<?= $pmKey ?>" <?= $vpm === $pmKey ? 'selected' : '' ?>><?= htmlspecialchars($pmLabel) ?></option>
                        <?php endforeach; ?>
                        <?php if ($vpm !== '' && !isset($payMethods[$vpm])): ?>
                        <option value="<?= htmlspecialchars($vpm) ?>" selected><?= htmlspecialchars($vpm) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block"><i class="fas fa-barcode mr-0.5"></i> <?= $adLang === 'th' ? 'เลขพัสดุ / Tracking' : 'Tracking number' ?></label>
                    <input type="text" name="tracking_number" value="<?= htmlspecialchars($viewOrder['tracking_number'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600" placeholder="TH1234567890">
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Notes</label>
                    <textarea name="admin_notes" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-xs focus:border-brand-600"><?= htmlspecialchars($viewOrder['notes'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-sm font-medium transition shadow">
                    <i class="fas fa-save mr-1"></i> Update
                </button>
            </form>
        </div>
    </div>

    <?php
    $custEmail = (string) ($viewOrder['customer_email'] ?? '');
    $isViewIntl = order_is_international_order($viewOrder);
    ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-5">
        <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
            <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center"><i class="fas fa-paper-plane text-indigo-600 text-xs"></i></div>
            <?= $adLang === 'th' ? 'ส่งอีเมลถึงลูกค้า' : 'Send email to customer' ?>
        </h3>

        <?php if (!$orderEmailSmtpReady): ?>
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 text-amber-900 text-xs px-3 py-2">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            <?= $adLang === 'th'
                ? 'ยังไม่ได้ตั้งค่า SMTP — ไปที่ Settings → Notifications ก่อนส่งอีเมลจากระบบ'
                : 'SMTP not configured — go to Settings → Notifications before sending from the system.' ?>
            <a href="settings.php" class="underline font-semibold ml-1">Settings</a>
        </div>
        <?php endif; ?>

        <?php if ($custEmail === ''): ?>
        <p class="text-sm text-gray-400"><?= $adLang === 'th' ? 'ไม่มีอีเมลลูกค้าในออเดอร์นี้' : 'No customer email on this order.' ?></p>
        <?php else: ?>
        <?php if ($isViewIntl && !empty($viewPrefContact) && $viewPrefContact !== 'email'): ?>
        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2 mb-3">
            <i class="fas fa-info-circle mr-1"></i>
            Customer prefers <strong><?= htmlspecialchars(ucfirst($viewPrefContact)) ?></strong> — email is still useful for formal quotes; consider WhatsApp for faster reply.
        </p>
        <?php endif; ?>

        <form method="POST" id="order-email-form" class="space-y-3">
            <?php csrf_field(); ?>
            <input type="hidden" name="send_order_email" value="1">
            <input type="hidden" name="order_id" value="<?= (int) $viewOrder['id'] ?>">

            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Template</label>
                    <select name="email_template" id="email-template" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-brand-600">
                        <?php foreach ($orderEmailTemplates as $tKey => $tMeta): ?>
                        <option value="<?= htmlspecialchars($tKey) ?>" <?= $tKey === $orderEmailDefaultKey ? 'selected' : '' ?>><?= htmlspecialchars($tMeta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">To</label>
                    <input type="email" name="email_to" value="<?= htmlspecialchars($custEmail) ?>" readonly
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50 text-gray-600">
                </div>
            </div>

            <div id="email-quote-fields" class="grid sm:grid-cols-3 gap-3 <?= in_array($orderEmailDefaultKey, ['intl_shipping_quote', 'intl_payment_reminder'], true) ? '' : 'hidden' ?>">
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Shipping cost (฿)</label>
                    <input type="text" name="email_shipping_cost" id="email-shipping-cost" value="<?= htmlspecialchars((string) ($viewOrder['shipping_cost'] ?? '')) ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600" placeholder="1500">
                </div>
                <div>
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Valid until</label>
                    <input type="date" name="email_valid_until" id="email-valid-until" value="<?= htmlspecialchars(date('Y-m-d', strtotime('+7 days'))) ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                </div>
                <div class="sm:col-span-1">
                    <label class="text-xs font-medium text-gray-500 mb-1 block">Payment instructions</label>
                    <input type="text" name="email_payment_instructions" id="email-payment-instructions"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600"
                        placeholder="PayPal / bank transfer details">
                </div>
            </div>

            <div>
                <label class="text-xs font-medium text-gray-500 mb-1 block">Subject</label>
                <input type="text" name="email_subject" id="email-subject" required value="<?= htmlspecialchars($orderEmailDraft['subject']) ?>"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
            </div>
            <div>
                <label class="text-xs font-medium text-gray-500 mb-1 block">Message</label>
                <textarea name="email_body" id="email-body" required rows="10"
                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:border-brand-600"><?= htmlspecialchars($orderEmailDraft['body_plain']) ?></textarea>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="email-preview-btn" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">
                    <i class="fas fa-eye mr-1"></i> Preview
                </button>
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-bold transition shadow-sm" <?= !$orderEmailSmtpReady ? '' : '' ?>>
                    <i class="fas fa-paper-plane mr-1"></i> <?= $adLang === 'th' ? 'ส่งอีเมล' : 'Send email' ?>
                </button>
            </div>
        </form>

        <?php if (!empty($orderEmailLog)): ?>
        <div class="mt-5 pt-4 border-t border-gray-100">
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2"><?= $adLang === 'th' ? 'ประวัติอีเมล' : 'Sent emails' ?> (<?= count($orderEmailLog) ?>)</h4>
            <ul class="space-y-2">
                <?php foreach ($orderEmailLog as $elog): ?>
                <li class="text-xs text-gray-600 flex flex-wrap items-baseline gap-x-2 gap-y-1 bg-gray-50 rounded-lg px-3 py-2">
                    <span class="font-mono text-gray-400"><?= date('M j, H:i', strtotime($elog['created_at'])) ?></span>
                    <span class="font-semibold text-gray-800"><?= htmlspecialchars($elog['subject']) ?></span>
                    <span class="<?= ($elog['status'] ?? '') === 'sent' ? 'text-green-600' : 'text-red-600' ?> font-bold"><?= htmlspecialchars($elog['status']) ?></span>
                    <?php if (!empty($elog['admin_name'])): ?>
                    <span class="text-gray-400">· <?= htmlspecialchars($elog['admin_name']) ?></span>
                    <?php endif; ?>
                    <?php if (($elog['status'] ?? '') === 'failed' && !empty($elog['error_message'])): ?>
                    <span class="text-red-500 w-full"><?= htmlspecialchars($elog['error_message']) ?></span>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($custEmail !== ''): ?>
    <div id="email-preview-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/40">
        <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full max-h-[80vh] overflow-hidden flex flex-col">
            <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
                <h4 class="font-bold text-gray-800 text-sm">Email preview</h4>
                <button type="button" id="email-preview-close" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="p-5 overflow-y-auto text-sm" id="email-preview-content"></div>
        </div>
    </div>
    <script>
    (function () {
        const RAW_TPL = <?= json_encode($orderEmailClientTemplates ?? [], JSON_UNESCAPED_UNICODE) ?>;
        const ORDER = <?= json_encode([
            'order_number' => $viewOrder['order_number'] ?? '',
            'customer_name' => $viewOrder['customer_name'] ?? '',
            'customer_email' => $viewOrder['customer_email'] ?? '',
            'customer_phone' => $viewOrder['customer_phone'] ?? '',
            'country' => $viewOrder['shipping_country'] ?? '',
            'total' => number_format((float) ($viewOrder['total'] ?? 0)),
            'subtotal' => number_format((float) ($viewOrder['subtotal'] ?? 0)),
            'shipping_cost' => number_format((float) ($viewOrder['shipping_cost'] ?? 0)),
            'status' => ucfirst((string) ($viewOrder['status'] ?? 'pending')),
            'shop_email' => trim((string) setting('contact_email', '')) ?: 'info@100bahtshop.com',
            'shop_whatsapp' => trim((string) setting('contact_whatsapp', '')) ?: '(see our website)',
        ], JSON_UNESCAPED_UNICODE) ?>;

        const tplSel = document.getElementById('email-template');
        const subjEl = document.getElementById('email-subject');
        const bodyEl = document.getElementById('email-body');
        const quoteBox = document.getElementById('email-quote-fields');
        const quoteKeys = ['intl_shipping_quote', 'intl_payment_reminder'];

        function quoteExtra() {
            const ship = document.getElementById('email-shipping-cost')?.value || '0';
            const shipNum = parseFloat(String(ship).replace(/,/g, '')) || 0;
            const subNum = parseFloat(String(ORDER.subtotal).replace(/,/g, '')) || 0;
            let valid = document.getElementById('email-valid-until')?.value || '';
            if (valid) {
                try {
                    valid = new Date(valid + 'T12:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                } catch (e) {}
            }
            return {
                '{{shipping_cost}}': Number(shipNum).toLocaleString(),
                '{{grand_total}}': Number(subNum + shipNum).toLocaleString(),
                '{{payment_instructions}}': document.getElementById('email-payment-instructions')?.value || 'We will send payment details separately.',
                '{{valid_until}}': valid || '',
            };
        }

        function mergeText(text, extra) {
            let out = text;
            const vars = Object.assign({}, ORDER, extra);
            Object.keys(vars).forEach(function (k) {
                const key = k.startsWith('{{') ? k : '{{' + k + '}}';
                out = out.split(key).join(vars[k]);
            });
            return out;
        }

        function applyTemplate(key, force) {
            const tpl = RAW_TPL[key];
            if (!tpl) return;
            if (!force && subjEl.dataset.userEdited === '1') return;
            const extra = quoteExtra();
            subjEl.value = mergeText(tpl.subject, extra);
            bodyEl.value = mergeText(tpl.body, extra);
            quoteBox.classList.toggle('hidden', quoteKeys.indexOf(key) === -1);
        }

        tplSel?.addEventListener('change', function () {
            subjEl.dataset.userEdited = '0';
            bodyEl.dataset.userEdited = '0';
            applyTemplate(tplSel.value, true);
        });
        ['email-shipping-cost', 'email-valid-until', 'email-payment-instructions'].forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', function () {
                if (quoteKeys.indexOf(tplSel.value) !== -1) applyTemplate(tplSel.value, true);
            });
        });
        subjEl?.addEventListener('input', function () { subjEl.dataset.userEdited = '1'; });
        bodyEl?.addEventListener('input', function () { bodyEl.dataset.userEdited = '1'; });

        document.getElementById('email-preview-btn')?.addEventListener('click', function () {
            const subject = subjEl.value;
            const body = bodyEl.value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>');
            document.getElementById('email-preview-content').innerHTML =
                '<p class="text-xs text-gray-400 mb-2">Subject: <strong class="text-gray-700">' + subject.replace(/</g, '&lt;') + '</strong></p>'
                + '<div class="prose prose-sm max-w-none text-gray-700">' + body + '</div>';
            document.getElementById('email-preview-modal').classList.remove('hidden');
        });
        document.getElementById('email-preview-close')?.addEventListener('click', function () {
            document.getElementById('email-preview-modal').classList.add('hidden');
        });
        document.getElementById('email-preview-modal')?.addEventListener('click', function (e) {
            if (e.target === this) this.classList.add('hidden');
        });
    })();
    </script>
    <?php endif; ?>

    <!-- Order Items -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center gap-2">
            <div class="w-8 h-8 bg-brand-100 rounded-lg flex items-center justify-center"><i class="fas fa-list text-brand-600 text-xs"></i></div>
            <h3 class="font-bold text-gray-800 text-sm">Order Items (<?= count($orderItems) ?>)</h3>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500">Product</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500">Qty</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Price</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($orderItems as $oi): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0 border border-gray-200">
                                <img src="<?= productImage($oi['image'] ?? '', 80) ?>" class="w-full h-full object-cover" alt="">
                            </div>
                            <div>
                                <div class="font-medium text-gray-800"><?= htmlspecialchars($oi['product_name']) ?></div>
                                <?php if ($oi['deal_applied']): ?>
                                <span class="text-[10px] bg-brand-100 text-brand-700 px-1.5 py-0.5 rounded font-medium"><?= htmlspecialchars($oi['deal_applied']) ?></span>
                                <?php endif; ?>
                                <?php
                                $oOrig = $oi['unit_price_original'] ?? null;
                                $hasOverride = $oOrig !== null && (float) $oOrig != (float) $oi['unit_price'];
                                if ($hasOverride && !empty($oi['price_override_reason'])):
                                ?>
                                <div class="text-[10px] text-amber-700 mt-0.5"><i class="fas fa-tag mr-0.5"></i> <?= htmlspecialchars($oi['price_override_reason']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-center font-medium"><?= $oi['quantity'] ?></td>
                    <td class="px-4 py-3 text-right text-gray-600">
                        <?php if ($hasOverride): ?>
                        <span class="text-gray-400 line-through text-xs mr-1">฿<?= number_format((float) $oOrig) ?></span>
                        <span class="text-amber-700 font-semibold">฿<?= number_format($oi['unit_price']) ?></span>
                        <?php else: ?>
                        ฿<?= number_format($oi['unit_price']) ?>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right font-bold text-gray-800">฿<?= number_format($oi['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="border-t-2 border-gray-200 bg-gray-50/50">
                <tr><td colspan="3" class="px-4 py-2 text-right text-gray-500 text-sm">Subtotal</td><td class="px-4 py-2 text-right font-medium">฿<?= number_format($viewOrder['subtotal']) ?></td></tr>
                <?php if ($viewOrder['discount'] > 0): ?>
                <tr><td colspan="3" class="px-4 py-1 text-right text-green-600 text-sm">Discount<?php if (!empty($viewOrder['manual_discount_reason'])): ?> <span class="text-[11px] text-gray-400">(<?= htmlspecialchars($viewOrder['manual_discount_reason']) ?>)</span><?php endif; ?></td><td class="px-4 py-1 text-right text-green-600 font-medium">-฿<?= number_format($viewOrder['discount']) ?></td></tr>
                <?php endif; ?>
                <tr><td colspan="3" class="px-4 py-1 text-right text-gray-500 text-sm">Shipping</td><td class="px-4 py-1 text-right font-medium">฿<?= number_format($viewOrder['shipping_cost']) ?></td></tr>
                <tr><td colspan="3" class="px-4 py-3 text-right font-black text-gray-800 text-lg">Total</td><td class="px-4 py-3 text-right font-black text-brand-700 text-lg">฿<?= number_format($viewOrder['total']) ?></td></tr>
            </tfoot>
        </table>
    </div>

    <!-- Payment Info -->
    <div class="mt-5 bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center gap-2 mb-3">
            <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center"><i class="fas fa-credit-card text-green-600 text-xs"></i></div>
            <h3 class="font-bold text-gray-800 text-sm">Payment</h3>
        </div>
        <div class="grid grid-cols-3 gap-4 text-sm">
            <div>
                <span class="text-xs text-gray-400">Method</span>
                <p class="font-medium text-gray-800"><?= htmlspecialchars($payMethodLabel($viewOrder['payment_method'] ?? '')) ?></p>
            </div>
            <div>
                <span class="text-xs text-gray-400">Status</span>
                <p class="font-bold <?= $viewOrder['payment_status'] === 'paid' ? 'text-green-600' : ($viewOrder['payment_status'] === 'failed' ? 'text-red-600' : 'text-yellow-600') ?>"><?= ucfirst($viewOrder['payment_status']) ?></p>
            </div>
            <div>
                <span class="text-xs text-gray-400">Date</span>
                <p class="text-gray-600"><?= date('M j, Y H:i', strtotime($viewOrder['created_at'])) ?></p>
            </div>
        </div>
    </div>

    <?php if (!empty($activityLog)): ?>
    <!-- Activity Log -->
    <div class="mt-5 bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center"><i class="fas fa-clock-rotate-left text-indigo-600 text-xs"></i></div>
            <h3 class="font-bold text-gray-800 text-sm"><?= $adLang === 'th' ? 'ประวัติการเปลี่ยนแปลง' : 'Activity Log' ?></h3>
        </div>
        <?php
        $actMeta = [
            'created'        => ['icon' => 'fa-plus',        'cls' => 'bg-green-100 text-green-600'],
            'status_change'  => ['icon' => 'fa-flag',        'cls' => 'bg-blue-100 text-blue-600'],
            'payment_update' => ['icon' => 'fa-credit-card', 'cls' => 'bg-emerald-100 text-emerald-600'],
            'item_added'     => ['icon' => 'fa-box',         'cls' => 'bg-brand-100 text-brand-600'],
            'item_removed'   => ['icon' => 'fa-box-open',    'cls' => 'bg-red-100 text-red-600'],
            'price_override' => ['icon' => 'fa-tag',         'cls' => 'bg-amber-100 text-amber-600'],
            'note_added'     => ['icon' => 'fa-note-sticky', 'cls' => 'bg-gray-100 text-gray-600'],
        ];
        ?>
        <ol class="relative border-l border-gray-200 ml-3 space-y-4">
            <?php foreach ($activityLog as $al):
                $am = $actMeta[$al['action']] ?? ['icon' => 'fa-circle', 'cls' => 'bg-gray-100 text-gray-600'];
            ?>
            <li class="ml-5">
                <span class="absolute -left-[11px] flex items-center justify-center w-5 h-5 rounded-full <?= $am['cls'] ?> ring-4 ring-white">
                    <i class="fas <?= $am['icon'] ?> text-[9px]"></i>
                </span>
                <div class="flex flex-wrap items-baseline gap-x-2">
                    <span class="text-sm font-semibold text-gray-800"><?= ucwords(str_replace('_', ' ', $al['action'])) ?></span>
                    <?php if (($al['from_value'] ?? '') !== '' || ($al['to_value'] ?? '') !== ''): ?>
                    <span class="text-xs text-gray-500">
                        <?php if (($al['from_value'] ?? '') !== ''): ?><span class="line-through text-gray-400"><?= htmlspecialchars($al['from_value']) ?></span> <i class="fas fa-arrow-right text-[9px] text-gray-300"></i> <?php endif; ?>
                        <span class="font-medium text-gray-700"><?= htmlspecialchars($al['to_value'] ?? '') ?></span>
                    </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($al['note'])): ?><p class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($al['note']) ?></p><?php endif; ?>
                <p class="text-[11px] text-gray-400 mt-0.5">
                    <i class="fas fa-user-shield mr-0.5"></i> <?= htmlspecialchars($al['admin_name'] ?: ($adLang === 'th' ? 'ระบบ' : 'System')) ?>
                    · <?= date('M j, Y H:i', strtotime($al['created_at'])) ?>
                </p>
            </li>
            <?php endforeach; ?>
        </ol>
    </div>
    <?php endif; ?>

    <?php
    $delConfirm = $adLang === 'th'
        ? 'ลบคำสั่งซื้อนี้ถาวรหรือไม่? ระบบจะคืนสต็อกให้สินค้า (ถ้ายังไม่ได้คืนจากการยกเลิก)'
        : 'Permanently delete this order? Stock will be restored if it was not already returned.';
    ?>
    <div class="mt-5 border border-red-200 bg-red-50/70 rounded-xl p-4">
        <p class="text-xs font-bold text-red-800 mb-1"><i class="fas fa-trash-alt mr-1"></i> <?= $adLang === 'th' ? 'ลบคำสั่งซื้อ' : 'Delete order' ?></p>
        <p class="text-[11px] text-red-700/90 mb-3"><?= $adLang === 'th' ? 'ลบแล้วกู้คืนไม่ได้ — รายการสินค้าจะถูกลบตาม' : 'Cannot be undone. Order line items are removed with the order.' ?></p>
        <form method="POST" class="inline order-delete-form">
            <?php csrf_field(); ?>
            <input type="hidden" name="delete_order" value="1">
            <input type="hidden" name="order_id" value="<?= (int) $viewOrder['id'] ?>">
            <input type="hidden" name="redirect_status" value="<?= htmlspecialchars($statusFilter) ?>">
            <input type="hidden" name="redirect_branch" value="<?= htmlspecialchars($branchFilter) ?>">
            <input type="hidden" name="redirect_channel" value="<?= htmlspecialchars($channelFilter) ?>">
            <input type="hidden" name="redirect_q" value="<?= htmlspecialchars($searchQuery) ?>">
            <button type="button" class="order-delete-open bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-xs font-bold transition shadow-sm"
                data-delete-msg="<?= htmlspecialchars($delConfirm, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fas fa-trash-alt mr-1"></i> <?= $adLang === 'th' ? 'ลบคำสั่งซื้อนี้' : 'Delete this order' ?>
            </button>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Orders List -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
    <div class="flex flex-wrap items-center gap-2">
        <a href="orders.php<?= $branchFilter !== '' ? '?branch=' . urlencode($branchFilter) : '' ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= !$statusFilter ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
            <i class="fas fa-list mr-1"></i> All (<?= $totalOrders ?>)
        </a>
        <?php
        $statusIcons = ['pending'=>'fa-hourglass-half text-yellow-500','confirmed'=>'fa-check text-blue-500','processing'=>'fa-spinner text-indigo-500','shipped'=>'fa-truck text-purple-500','delivered'=>'fa-check-double text-green-500','cancelled'=>'fa-times text-red-500'];
        foreach ($statusIcons as $s => $icon):
            $stQs = array_filter(['status' => $s, 'branch' => $branchFilter !== '' ? $branchFilter : null, 'channel' => $channelFilter !== '' ? $channelFilter : null, 'q' => $searchQuery !== '' ? $searchQuery : null]);
        ?>
        <a href="?<?= http_build_query($stQs) ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $statusFilter === $s ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
            <i class="fas <?= explode(' ',$icon)[0] ?> mr-1"></i> <?= ucfirst($s) ?> (<?= $statusCounts[$s] ?? 0 ?>)
        </a>
        <?php endforeach; ?>
        <?php
        $intlQs = array_filter(['intl' => '1', 'status' => 'pending', 'branch' => $branchFilter !== '' ? $branchFilter : null, 'channel' => $channelFilter !== '' ? $channelFilter : null, 'q' => $searchQuery !== '' ? $searchQuery : null]);
        ?>
        <a href="?<?= http_build_query($intlQs) ?>" class="px-3 py-1.5 rounded-xl text-xs font-bold transition <?= $intlFilter && $statusFilter === 'pending' ? 'bg-amber-600 text-white shadow' : 'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100' ?>">
            <i class="fas fa-globe-americas mr-1"></i> Intl pending (<?= $intlPendingCount ?>)
        </a>
    </div>
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <?php if ($statusFilter): ?><input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>"><?php endif; ?>
        <select name="branch" onchange="this.form.submit()" class="border border-gray-200 rounded-xl px-3 py-2 text-xs font-medium bg-white focus:border-brand-600">
            <option value="">All branches</option>
            <option value="main" <?= $branchFilter === 'main' ? 'selected' : '' ?>>Main site</option>
            <option value="ptn" <?= $branchFilter === 'ptn' ? 'selected' : '' ?>>PTN (Pratunam)</option>
        </select>
        <?php if ($hasManualCols): ?>
        <select name="channel" onchange="this.form.submit()" class="border border-gray-200 rounded-xl px-3 py-2 text-xs font-medium bg-white focus:border-brand-600">
            <option value="">All channels</option>
            <?php foreach ($channelMeta as $ck => $cm): ?>
            <option value="<?= $ck ?>" <?= $channelFilter === $ck ? 'selected' : '' ?>><?= $cm['label'] ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <div class="relative">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search order / customer..."
            class="border border-gray-200 rounded-xl pl-9 pr-4 py-2 text-sm w-52 focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <a href="order-new.php" class="inline-flex items-center gap-1.5 bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-xl text-xs font-bold transition shadow">
            <i class="fas fa-plus"></i> <?= $adLang === 'th' ? 'สร้าง Order' : 'New Order' ?>
        </a>
    </form>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500"><i class="fas fa-hashtag mr-1"></i> Order</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden sm:table-cell"><i class="fas fa-code-branch mr-1"></i> Branch</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell"><i class="fas fa-satellite-dish mr-1"></i> Source</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-user mr-1"></i> Customer</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500"><i class="fas fa-coins mr-1"></i> Total</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500"><i class="fas fa-flag mr-1"></i> Status</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-credit-card mr-1"></i> Payment</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell"><i class="fas fa-clock mr-1"></i> Date</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($orders)): ?>
                <tr><td colspan="9" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-inbox text-4xl mb-3 block text-gray-300"></i>No orders found</td></tr>
                <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <tr class="hover:bg-gray-50/50 transition">
                    <td class="px-4 py-3">
                        <div class="font-semibold text-gray-800"><?= htmlspecialchars($order['order_number']) ?></div>
                        <?php if ($order['is_wholesale']): ?><span class="text-[10px] text-purple-600 font-medium"><i class="fas fa-boxes-stacked"></i> Wholesale</span><?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell">
                        <?php $br = $order['branch_code'] ?? 'main'; ?>
                        <?php if ($br === 'ptn'): ?>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-purple-100 text-purple-800">PTN</span>
                        <?php else: ?>
                        <span class="text-[10px] text-gray-400"><?= htmlspecialchars($br) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <?php
                        $ch = $order['source_channel'] ?? 'online';
                        $cm = $channelMeta[$ch] ?? $channelMeta['other'];
                        ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold <?= $cm['cls'] ?>">
                            <i class="<?= $cm['icon'] ?>"></i> <?= $cm['label'] ?>
                        </span>
                        <?php if (!empty($order['is_manual'])): ?><span class="ml-1 text-[9px] text-gray-400" title="Manual order"><i class="fas fa-pen"></i></span><?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <div class="text-gray-700 font-medium"><?= htmlspecialchars($order['customer_name']) ?></div>
                        <div class="text-[11px] text-gray-400 flex items-center gap-1 flex-wrap">
                            <span><i class="fas fa-globe mr-1"></i><?= htmlspecialchars($order['shipping_country']) ?></span>
                            <?php if (order_is_international_order($order)): ?>
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">INTL</span>
                            <?php elseif (order_get_delivery_type($order) === 'hotel'): ?>
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-blue-100 text-blue-800">HOTEL</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-right font-bold text-brand-700">฿<?= number_format($order['total']) ?></td>
                    <td class="px-4 py-3 text-center">
                        <?php
                        $sc2 = ['pending'=>'bg-yellow-100 text-yellow-700','confirmed'=>'bg-blue-100 text-blue-700','processing'=>'bg-indigo-100 text-indigo-700','shipped'=>'bg-purple-100 text-purple-700','delivered'=>'bg-green-100 text-green-700','cancelled'=>'bg-red-100 text-red-700'];
                        ?>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold <?= $sc2[$order['status']] ?? '' ?>">
                            <i class="fas <?= $si[$order['status']] ?? '' ?> text-[9px]"></i> <?= ucfirst($order['status']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center hidden md:table-cell">
                        <?php
                        $pc = ['pending'=>'text-yellow-600','paid'=>'text-green-600','failed'=>'text-red-600','refunded'=>'text-gray-500'];
                        $pi = ['pending'=>'fa-clock','paid'=>'fa-check-circle','failed'=>'fa-times-circle','refunded'=>'fa-undo'];
                        ?>
                        <span class="text-xs font-bold <?= $pc[$order['payment_status']] ?? '' ?>">
                            <i class="fas <?= $pi[$order['payment_status']] ?? '' ?> mr-0.5"></i> <?= ucfirst($order['payment_status']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-400 hidden lg:table-cell"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="?<?= http_build_query(array_filter(['view' => (int) $order['id'], 'status' => $statusFilter ?: null, 'branch' => $branchFilter !== '' ? $branchFilter : null, 'channel' => $channelFilter !== '' ? $channelFilter : null, 'q' => $searchQuery !== '' ? $searchQuery : null])) ?>" class="inline-block bg-brand-50 hover:bg-brand-100 text-brand-700 px-3 py-1.5 rounded-lg text-xs font-bold transition">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                        <a href="order-new.php?edit=<?= (int) $order['id'] ?>" class="inline-block ml-1 bg-amber-50 hover:bg-amber-100 text-amber-700 px-2.5 py-1.5 rounded-lg text-xs font-bold transition border border-amber-100" title="<?= $adLang === 'th' ? 'แก้ไขคำสั่งซื้อ' : 'Edit order' ?>">
                            <i class="fas fa-pen-to-square"></i>
                        </a>
                        <?php
                        $delRowMsg = $adLang === 'th'
                            ? 'ลบคำสั่งซื้อ ' . $order['order_number'] . ' ถาวรหรือไม่? ระบบจะคืนสต็อก (ถ้ามี)'
                            : 'Delete order ' . $order['order_number'] . '? Stock will be restored if applicable.';
                        ?>
                        <form method="POST" class="inline-block ml-1 order-delete-form">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="delete_order" value="1">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="redirect_status" value="<?= htmlspecialchars($statusFilter) ?>">
                            <input type="hidden" name="redirect_branch" value="<?= htmlspecialchars($branchFilter) ?>">
                            <input type="hidden" name="redirect_channel" value="<?= htmlspecialchars($channelFilter) ?>">
                            <input type="hidden" name="redirect_q" value="<?= htmlspecialchars($searchQuery) ?>">
                            <button type="button" class="order-delete-open bg-red-50 hover:bg-red-100 text-red-700 px-2.5 py-1.5 rounded-lg text-xs font-bold transition border border-red-100"
                                title="<?= $adLang === 'th' ? 'ลบคำสั่งซื้อ' : 'Delete order' ?>"
                                data-delete-msg="<?= htmlspecialchars($delRowMsg, ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    const TXT = {
        title: <?= json_encode($adLang === 'th' ? 'ยืนยันการลบคำสั่งซื้อ' : 'Confirm delete order', JSON_UNESCAPED_UNICODE) ?>,
        confirm: <?= json_encode($adLang === 'th' ? 'ลบ' : 'Delete', JSON_UNESCAPED_UNICODE) ?>,
        cancel: <?= json_encode($adLang === 'th' ? 'ยกเลิก' : 'Cancel', JSON_UNESCAPED_UNICODE) ?>
    };
    document.querySelectorAll('.order-delete-open').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('form');
            const msg = btn.getAttribute('data-delete-msg') || '';
            if (!form) return;
            if (window.swalConfirm) {
                swalConfirm({ title: TXT.title, text: msg, confirmText: TXT.confirm, cancelText: TXT.cancel, icon: 'warning' })
                    .then(function (ok) { if (ok) form.submit(); });
            } else if (confirm(msg)) {
                form.submit();
            }
        });
    });
    document.querySelectorAll('.copy-contact').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.getAttribute('data-copy') || '';
            if (!text) return;
            navigator.clipboard.writeText(text).then(function () {
                if (window.swalToast) swalToast('Copied', 'success');
                else if (typeof showToast === 'function') showToast('Copied', 'success');
            });
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

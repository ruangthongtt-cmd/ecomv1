<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$pageTitle = 'Payment Status';
$orderNumber = trim((string) ($_GET['order'] ?? ''));
$transactionId = (int) ($_GET['transaction'] ?? 0);
$order = $orderNumber !== '' ? getOrderByNumber($orderNumber) : null;
$tx = $transactionId > 0 ? get_payment_transaction_by_id($transactionId) : null;
if (!$tx && $order) {
    $tx = get_payment_transaction_by_order((int) $order['id']);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
        <div class="w-20 h-20 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-5">
            <i class="fas fa-hourglass-half text-4xl text-amber-500"></i>
        </div>
        <h1 class="font-heading font-bold text-2xl text-gray-800 mb-2">Payment Pending</h1>
        <p class="text-gray-500 text-sm mb-6">Payment gateway foundation is ready. Live payment confirmation will be enabled after bank API credentials and signature verification are implemented.</p>

        <?php if ($order): ?>
        <div class="bg-gray-50 rounded-xl p-4 mb-5 text-left text-sm text-gray-600 space-y-1">
            <p><strong><?= e(t('order_number')) ?>:</strong> <?= e($order['order_number']) ?></p>
            <p><strong>Amount:</strong> ฿<?= number_format((float) $order['total'], 2) ?></p>
            <p><strong>Payment status:</strong> <?= e(ucfirst((string) ($order['payment_status'] ?? 'pending'))) ?></p>
            <?php if ($tx): ?>
            <p><strong>Provider:</strong> <?= e(strtoupper((string) $tx['provider'])) ?></p>
            <p><strong>Transaction:</strong> <?= e((string) ($tx['gateway_reference'] ?? ('#' . $tx['id']))) ?></p>
            <p><strong>Gateway status:</strong> <?= e(ucfirst((string) $tx['status'])) ?></p>
            <?php endif; ?>
        </div>
        <div class="flex flex-wrap justify-center gap-3">
            <a href="<?= baseUrl() ?>/order-confirm.php?order=<?= urlencode($order['order_number']) ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-semibold text-sm transition">
                View Order
            </a>
            <a href="<?= baseUrl() ?>/order-tracking.php?order=<?= urlencode($order['order_number']) ?>" class="border border-brand-600 text-brand-600 hover:bg-brand-50 px-6 py-2.5 rounded-xl font-semibold text-sm transition">
                Track Order
            </a>
        </div>
        <?php else: ?>
        <div class="bg-red-50 border border-red-100 rounded-xl p-4 text-red-600 text-sm">
            Order not found. Please check the order number.
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

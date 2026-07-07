<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('order_tracking');

$order = null;
$orderItems = [];
$paymentTransaction = null;
$orderNumber = trim($_GET['order'] ?? $_POST['order'] ?? '');

if ($orderNumber) {
    $order = getOrderByNumber($orderNumber);
    if ($order) {
        $orderItems = getOrderItems($order['id']);
        $paymentTransaction = get_payment_transaction_by_order((int) $order['id']);
    }
}

require_once __DIR__ . '/includes/header.php';
$steps = ['pending','confirmed','processing','shipped','delivered'];
$stepIcons = ['fa-clock','fa-check-circle','fa-boxes-stacked','fa-truck-fast','fa-house-circle-check'];
$stepLabels = ['pending','confirmed','processing','shipped','delivered'];
?>

<div class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="font-heading font-bold text-2xl text-gray-800 flex items-center gap-2 mb-6">
        <i class="fas fa-truck text-brand-500"></i> <?= t('order_tracking') ?>
    </h1>

    <!-- Search Form -->
    <form method="GET" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-6">
        <label class="block text-sm font-semibold text-gray-600 mb-2"><i class="fas fa-search mr-1"></i> <?= t('order_number') ?></label>
        <div class="flex gap-2">
            <input type="text" name="order" value="<?= e($orderNumber) ?>" required 
                class="flex-1 border border-gray-200 rounded-xl px-4 py-2.5 text-sm" placeholder="e.g. 100B-20260407-XXXXX">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-bold text-sm transition">
                <i class="fas fa-search"></i> Track
            </button>
        </div>
    </form>

    <?php if ($orderNumber && !$order): ?>
    <div class="bg-red-50 border border-red-200 rounded-xl p-6 text-center">
        <i class="fas fa-exclamation-circle text-3xl text-red-300 mb-2"></i>
        <p class="font-semibold text-red-600">Order not found. Please check the order number.</p>
    </div>
    <?php endif; ?>

    <?php if ($order): ?>
    <!-- Order Status Timeline -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <div class="flex items-center justify-between mb-6">
            <h3 class="font-bold text-gray-800">#<?= e($order['order_number']) ?></h3>
            <span class="text-xs text-gray-400"><?= date('M j, Y H:i', strtotime($order['created_at'])) ?></span>
        </div>

        <!-- Timeline -->
        <div class="relative">
            <div class="flex items-center justify-between">
                <?php
                $currentIdx = array_search($order['status'], $steps);
                if ($currentIdx === false) $currentIdx = -1;
                foreach ($steps as $i => $step):
                    $isActive = $i <= $currentIdx;
                    $isCurrent = $i === $currentIdx;
                ?>
                <div class="flex flex-col items-center flex-1 relative z-10">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center <?= $isActive ? 'bg-brand-600 text-white shadow-md' : 'bg-gray-100 text-gray-300' ?> <?= $isCurrent ? 'ring-4 ring-brand-100' : '' ?> transition-all">
                        <i class="fas <?= $stepIcons[$i] ?> text-sm"></i>
                    </div>
                    <span class="text-[10px] md:text-xs mt-2 font-semibold <?= $isActive ? 'text-brand-600' : 'text-gray-300' ?> text-center leading-tight"><?= t($stepLabels[$i]) ?></span>
                </div>
                <?php if ($i < count($steps) - 1): ?>
                <div class="flex-1 h-1 rounded <?= $i < $currentIdx ? 'bg-brand-600' : 'bg-gray-100' ?> -mx-2 mt-[-20px] relative z-0"></div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if (!empty($order['tracking_number'])): ?>
        <div class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-center gap-3">
            <i class="fas fa-barcode text-amber-600 text-xl"></i>
            <div>
                <div class="text-xs font-semibold text-amber-800 uppercase"><?= t('tracking_number') ?></div>
                <div class="font-mono font-bold text-gray-800"><?= e($order['tracking_number']) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Order Details -->
    <div class="grid md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2 text-sm"><i class="fas fa-user text-brand-500"></i> Customer</h4>
            <div class="text-sm text-gray-600 space-y-1">
                <p class="font-medium"><?= e($order['customer_name']) ?></p>
                <p><i class="fas fa-envelope text-gray-300 mr-1"></i> <?= e($order['customer_email']) ?></p>
                <p><i class="fas fa-globe text-gray-300 mr-1"></i> <?= e($order['shipping_country']) ?></p>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2 text-sm"><i class="fas fa-credit-card text-brand-500"></i> Payment</h4>
            <div class="text-sm text-gray-600 space-y-1">
                <p>Method: <span class="font-medium capitalize"><?= e(str_replace('_', ' ', $order['payment_method'] ?? '-')) ?></span></p>
                <p>Status: <span class="font-semibold <?= $order['payment_status'] === 'paid' ? 'text-green-600' : 'text-yellow-600' ?>"><?= ucfirst($order['payment_status']) ?></span></p>
                <?php if ($paymentTransaction): ?>
                <p>Gateway: <span class="font-medium"><?= e(strtoupper((string) $paymentTransaction['provider'])) ?></span></p>
                <p>Gateway status: <span class="font-semibold text-amber-600"><?= e(ucfirst((string) $paymentTransaction['status'])) ?></span></p>
                <p class="text-xs text-gray-400 break-all">Ref: <?= e((string) ($paymentTransaction['gateway_reference'] ?? ('#' . $paymentTransaction['id']))) ?></p>
                <?php endif; ?>
                <p class="font-bold text-brand-600 text-lg">฿<?= number_format($order['total']) ?></p>
            </div>
        </div>
    </div>

    <!-- Items -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2 text-sm"><i class="fas fa-list text-brand-500"></i> Items</h4>
        <?php foreach ($orderItems as $oi): ?>
        <div class="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0 text-sm">
            <div class="flex-1">
                <span class="font-medium"><?= e($oi['product_name']) ?></span>
                <span class="text-gray-400 ml-1">× <?= $oi['quantity'] ?></span>
            </div>
            <span class="font-semibold text-brand-600">฿<?= number_format($oi['subtotal']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

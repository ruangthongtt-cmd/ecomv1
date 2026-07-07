<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('order_confirmed');

$orderNumber = $_GET['order'] ?? '';
$order = $orderNumber ? getOrderByNumber($orderNumber) : null;
$paymentMethod = $order['payment_method'] ?? 'bank_transfer';
$isInternationalOrder = $order ? order_is_international_order($order) : false;
$isHotelOrder = $order && order_get_delivery_type($order) === 'hotel';
$paymentTransaction = $order ? get_payment_transaction_by_order((int) $order['id']) : null;
$bankName = trim(setting('payment_bank_name', ''));
$bankAccount = trim(setting('payment_bank_account', ''));
$bankHolder = trim(setting('payment_bank_holder', ''));
$qrImage = trim(setting('payment_qr_image', ''));
$shopEmail = trim(setting('contact_email', ''));
$shopWhatsApp = trim(setting('contact_whatsapp', ''));
$shopWaHref = storefront_whatsapp_href();

$continueShoppingUrl = baseUrl() . '/products.php';
if ($order && (($order['branch_code'] ?? 'main') === 'ptn')) {
    $continueShoppingUrl = branchPtnStorefrontUrl();
} elseif (isset($_GET['src']) && $_GET['src'] === 'ptn') {
    $continueShoppingUrl = branchPtnStorefrontUrl();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-5">
            <i class="fas fa-check text-4xl text-green-500"></i>
        </div>
        <h1 class="font-heading font-bold text-2xl text-gray-800 mb-2"><?= t('order_confirmed') ?></h1>
        <p class="text-gray-400 text-sm mb-4">Thank you for your order!</p>

        <?php if ($order): ?>
        <div class="bg-gray-50 rounded-xl p-4 inline-block mb-6">
            <div class="text-xs text-gray-400"><?= t('order_number') ?></div>
            <div class="text-xl font-bold text-brand-600"><?= e($order['order_number']) ?></div>
            <div class="text-sm font-bold text-gray-800 mt-1">฿<?= number_format($order['total']) ?></div>
        </div>

        <!-- Payment Instructions -->
        <?php if ($isInternationalOrder): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 mb-6 text-left">
            <h3 class="font-bold text-amber-900 mb-3 flex items-center gap-2"><i class="fas fa-globe-americas"></i> Order received — awaiting confirmation</h3>
            <div class="space-y-3 text-sm text-amber-900">
                <p>Thank you! Your international order has been received. Our team will contact you within <strong>24–48 hours</strong> with:</p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Shipping cost for your destination</li>
                    <li>Payment instructions (international bank transfer, PayPal, etc.)</li>
                    <li>Order confirmation details</li>
                </ul>
                <p class="text-xs text-amber-800">You do not need to pay via Thai PromptPay, QR code, or cash on delivery.</p>
                <?php if ($shopEmail !== '' || $shopWaHref !== ''): ?>
                <div class="pt-2 border-t border-amber-200/80 flex flex-wrap gap-2">
                    <?php if ($shopEmail !== ''): ?>
                    <a href="mailto:<?= e($shopEmail) ?>" class="inline-flex items-center gap-1.5 bg-white border border-amber-200 text-amber-900 px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-amber-100 transition">
                        <i class="fas fa-envelope"></i> Email us
                    </a>
                    <?php endif; ?>
                    <?php if ($shopWaHref !== ''): ?>
                    <a href="<?= e($shopWaHref) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 bg-white border border-amber-200 text-amber-900 px-3 py-1.5 rounded-lg text-xs font-semibold hover:bg-amber-100 transition">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <?php if ($isHotelOrder): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mb-6 text-left">
            <h3 class="font-bold text-blue-900 mb-3 flex items-center gap-2"><i class="fas fa-hotel"></i> Hotel delivery</h3>
            <div class="space-y-2 text-sm text-blue-900">
                <?php if (!empty($order['hotel_name'])): ?>
                <p><strong>Hotel:</strong> <?= e($order['hotel_name']) ?><?php if (!empty($order['hotel_room'])): ?> · Room <?= e($order['hotel_room']) ?><?php endif; ?></p>
                <?php endif; ?>
                <?php if (!empty($order['hotel_check_in'])): ?>
                <p><strong>Check-in:</strong> <?= e(date('j M Y', strtotime((string) $order['hotel_check_in']))) ?></p>
                <?php endif; ?>
                <p>Please complete payment below. We will deliver to your hotel after payment is confirmed.</p>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($paymentMethod === 'payment_gateway'): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 mb-6 text-left">
            <h3 class="font-bold text-amber-800 mb-3 flex items-center gap-2"><i class="fas fa-shield-halved"></i> Payment Gateway</h3>
            <div class="space-y-2 text-sm text-amber-700">
                <p>Your order was created and is waiting for payment gateway confirmation.</p>
                <?php if ($paymentTransaction): ?>
                <p><strong>Provider:</strong> <?= e(strtoupper((string) $paymentTransaction['provider'])) ?></p>
                <p><strong>Reference:</strong> <?= e((string) ($paymentTransaction['gateway_reference'] ?? ('#' . $paymentTransaction['id']))) ?></p>
                <p><strong>Status:</strong> <?= e(ucfirst((string) $paymentTransaction['status'])) ?></p>
                <?php endif; ?>
                <p class="text-xs text-amber-600">Foundation only: live bank API confirmation will be added after official KBank/ttb credentials and signature documentation are available.</p>
            </div>
        </div>
        <?php elseif ($paymentMethod === 'qr_code' || $paymentMethod === 'promptpay'): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mb-6 text-left">
            <h3 class="font-bold text-blue-800 mb-3 flex items-center gap-2"><i class="fas fa-qrcode"></i> <?= t('qr_code') ?></h3>
            <div class="flex flex-col items-center">
                <div class="w-48 h-48 bg-white border-2 border-gray-200 rounded-xl flex items-center justify-center mb-3">
                    <?php if ($qrImage !== ''): ?>
                    <img src="<?= htmlspecialchars(storefront_asset_src($qrImage), ENT_QUOTES, 'UTF-8') ?>" alt="QR Code" class="w-40 h-40 object-contain">
                    <?php else: ?>
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?= urlencode('PromptPay:100BahtShop:' . $order['total']) ?>" alt="QR Code" class="w-40 h-40">
                    <?php endif; ?>
                </div>
                <p class="text-blue-700 text-sm font-medium">Scan to pay ฿<?= number_format($order['total']) ?></p>
                <p class="text-blue-400 text-xs mt-1">PromptPay / Mobile Banking</p>
            </div>
        </div>
        <?php elseif ($paymentMethod === 'bank_transfer'): ?>
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 mb-6 text-left">
            <h3 class="font-bold text-blue-800 mb-3 flex items-center gap-2"><i class="fas fa-university"></i> <?= t('bank_transfer') ?></h3>
            <div class="space-y-2 text-sm text-blue-700">
                <?php if ($bankName !== ''): ?><p><strong>Bank:</strong> <?= e($bankName) ?></p><?php endif; ?>
                <?php if ($bankHolder !== ''): ?><p><strong>Account:</strong> <?= e($bankHolder) ?></p><?php endif; ?>
                <?php if ($bankAccount !== ''): ?><p><strong>Number:</strong> <?= e($bankAccount) ?></p><?php endif; ?>
                <p><strong>Amount:</strong> <span class="text-lg font-bold">฿<?= number_format($order['total']) ?></span></p>
            </div>
        </div>
        <?php elseif ($paymentMethod === 'cod'): ?>
        <div class="bg-green-50 border border-green-200 rounded-xl p-6 mb-6">
            <h3 class="font-bold text-green-800 mb-2 flex items-center gap-2"><i class="fas fa-money-bill-wave"></i> <?= t('cod') ?></h3>
            <p class="text-green-700 text-sm">Please prepare ฿<?= number_format($order['total']) ?> for the delivery driver.</p>
        </div>
        <?php elseif ($paymentMethod === 'credit_card'): ?>
        <div class="bg-purple-50 border border-purple-200 rounded-xl p-6 mb-6">
            <h3 class="font-bold text-purple-800 mb-2 flex items-center gap-2"><i class="fab fa-cc-visa"></i> <?= t('credit_card') ?></h3>
            <p class="text-purple-700 text-sm">Your card has been charged ฿<?= number_format($order['total']) ?> successfully.</p>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <div class="flex flex-wrap justify-center gap-3 mt-4">
            <?php if ($order): ?>
            <a href="<?= baseUrl() ?>/order-tracking.php?order=<?= urlencode($order['order_number']) ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-semibold text-sm transition flex items-center gap-2">
                <i class="fas fa-truck"></i> <?= t('order_tracking') ?>
            </a>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($continueShoppingUrl, ENT_QUOTES, 'UTF-8') ?>" class="border border-brand-600 text-brand-600 hover:bg-brand-50 px-6 py-2.5 rounded-xl font-semibold text-sm transition flex items-center gap-2">
                <i class="fas fa-shopping-bag"></i> <?= t('continue_shopping') ?>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

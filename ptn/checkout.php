<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/lang.php';

$bc = branchCodePtn();
$pageTitle = t('ptn_checkout_page_title');

syncBranchCartWithStock($bc);
$cartItems = getBranchCartItems($bc);
$cartTotals = calculateBranchCartTotals($bc);

if (empty($cartItems)) {
    header('Location: ' . branchPtnStorefrontUrl() . 'cart.php');
    exit;
}

$shipFee = max(0, (float) setting('ptn_shipping_cost', '0'));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $hotel = trim($_POST['hotel_name'] ?? '');
    $room = trim($_POST['room_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $pay = $_POST['payment_method'] ?? 'cod';

    if ($name === '') {
        $errors[] = t('ptn_err_name');
    }
    if ($phone === '') {
        $errors[] = t('ptn_err_phone');
    }
    if ($email === '') {
        $email = 'ptn-guest@example.com';
    }
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = t('ptn_err_session');
    }

    if (empty($errors)) {
        syncBranchCartWithStock($bc);
        $cartItems = getBranchCartItems($bc);
        $cartTotals = calculateBranchCartTotals($bc);
        if (empty($cartItems)) {
            header('Location: ' . branchPtnStorefrontUrl() . 'cart.php');
            exit;
        }

        $hotelPart = $hotel !== '' ? $hotel : '-';
        $address = sprintf(t('ptn_address_prefix'), $hotelPart);
        $lineExtra = trim($hotel . ($room !== '' ? ' ' . sprintf(t('ptn_room_abbr'), $room) : ''));

        $data = [
            'name'             => $name,
            'email'            => $email,
            'phone'            => $phone,
            'address'          => $address,
            'city'             => 'Bangkok',
            'postal'           => '10400',
            'country'          => 'Thailand',
            'shipping_zone_id' => 0,
            'payment_method'   => in_array($pay, ['cod', 'bank_transfer', 'qr_code'], true) ? $pay : 'cod',
            'notes'            => $notes,
            'branch_code'      => $bc,
            'line_notify_extra'=> $lineExtra,
        ];

        $cartTotals['coupon_discount'] = 0;
        $cartTotals['coupon_code'] = null;

        $orderNumber = generateOrderNumber();
        $customerId = isLoggedIn() ? (int) $_SESSION['customer_id'] : null;
        $orderResult = createOrder($orderNumber, $customerId, $data, $cartItems, $cartTotals, $shipFee);

        if (!empty($orderResult['ok'])) {
            clearBranchCart($bc);
            header('Location: ' . baseUrl() . '/order-confirm.php?order=' . urlencode($orderResult['order_number'] ?? '') . '&src=ptn');
            exit;
        }
        $errors = array_merge($errors, $orderResult['errors'] ?? [t('ptn_err_order_failed')]);
    }
}

$ptnHideMainSiteCart = true;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="bg-slate-950 border-b border-white/10 text-white">
    <div class="max-w-lg mx-auto px-4 py-4 flex items-center justify-between gap-2">
        <a href="<?= htmlspecialchars(branchPtnStorefrontUrl() . 'cart.php', ENT_QUOTES, 'UTF-8') ?>" class="text-white/85 hover:text-amber-200 text-sm font-medium shrink-0 min-w-0"><i class="fas fa-arrow-left mr-1"></i> <?= e(t('cart')) ?></a>
        <span class="font-bold text-amber-200/90 tracking-wide text-center flex-1 truncate"><?= e(t('ptn_checkout_nav')) ?></span>
        <div class="flex items-center gap-1 shrink-0">
            <?php foreach (['en', 'th', 'cn'] as $lc): ?>
            <a href="<?= htmlspecialchars(langUrl($lc), ENT_QUOTES, 'UTF-8') ?>"
                class="px-1.5 py-0.5 rounded text-[10px] font-bold <?= ($lang === $lc) ? 'bg-amber-500/20 text-amber-300' : 'text-white/45 hover:text-white/80' ?>"><?= strtoupper($lc) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="max-w-lg mx-auto px-4 py-8 bg-slate-50 min-h-[50vh]">
    <?php if (!empty($errors)): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-3 mb-4 text-sm">
        <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md p-5 mb-4 text-sm">
        <div class="font-bold text-gray-800 mb-2"><?= e(t('ptn_summary_title')) ?></div>
        <div class="flex justify-between py-1"><span class="text-gray-500"><?= e(t('ptn_summary_products')) ?></span><span>฿<?= number_format($cartTotals['total']) ?></span></div>
        <div class="flex justify-between py-1"><span class="text-gray-500"><?= e(t('ptn_summary_shipping')) ?></span><span>฿<?= number_format($shipFee) ?></span></div>
        <div class="flex justify-between pt-2 border-t border-gray-100 font-bold text-lg"><span><?= e(t('ptn_summary_grand')) ?></span><span class="text-brand-600">฿<?= number_format($cartTotals['total'] + $shipFee) ?></span></div>
    </div>

    <form method="POST" class="bg-white rounded-2xl border border-slate-200/80 shadow-md p-6 space-y-4">
        <?php csrf_field(); ?>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><?= e(t('ptn_label_name')) ?> <span class="text-red-500">*</span></label>
            <input type="text" name="name" required class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" value="<?= e($_POST['name'] ?? '') ?>">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><?= e(t('ptn_label_phone')) ?> <span class="text-red-500">*</span></label>
            <input type="text" name="phone" required class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" placeholder="08xxxxxxxx" value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><?= e(t('ptn_label_email')) ?></label>
            <input type="email" name="email" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" placeholder="optional" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><?= e(t('ptn_label_hotel')) ?></label>
            <input type="text" name="hotel_name" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" value="<?= e($_POST['hotel_name'] ?? '') ?>">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><?= e(t('ptn_label_room')) ?></label>
            <input type="text" name="room_number" class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm" value="<?= e($_POST['room_number'] ?? '') ?>">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1"><?= e(t('ptn_label_notes')) ?></label>
            <textarea name="notes" rows="2" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= e($_POST['notes'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-2"><?= e(t('ptn_payment_title')) ?></label>
            <label class="flex items-center gap-2 py-2"><input type="radio" name="payment_method" value="cod" checked> <?= e(t('ptn_payment_cod')) ?></label>
            <label class="flex items-center gap-2 py-2"><input type="radio" name="payment_method" value="bank_transfer" <?= ($_POST['payment_method'] ?? '') === 'bank_transfer' ? 'checked' : '' ?>> <?= e(t('ptn_payment_bank')) ?></label>
        </div>
        <button type="submit" class="w-full bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white py-3.5 rounded-2xl font-bold text-sm shadow-lg"><?= e(t('ptn_confirm_order')) ?></button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

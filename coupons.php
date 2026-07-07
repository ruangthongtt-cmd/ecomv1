<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('coupons_title');

$coupons = getAvailableCoupons();
$cartTotals = calculateCartTotals();
$cartTotal = $cartTotals['total'] ?? 0;
$sessionCoupon = getSessionCoupon();

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 py-6 md:py-8">
    <h1 class="font-heading font-bold text-xl md:text-2xl text-gray-800 flex items-center gap-2 mb-2">
        <i class="fas fa-ticket text-brand-500"></i> <?= t('coupons_title') ?>
    </h1>
    <p class="text-sm text-gray-400 mb-6"><?= t('coupons_subtitle') ?></p>

    <?php if (empty($coupons)): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
        <i class="fas fa-ticket text-5xl text-gray-200 mb-4"></i>
        <p class="text-gray-400 font-medium text-lg"><?= t('no_coupons') ?></p>
    </div>
    <?php else: ?>

    <div id="coupon-toast" class="hidden fixed top-20 right-4 z-50 bg-green-600 text-white px-5 py-3 rounded-xl shadow-xl flex items-center gap-2 text-sm font-semibold animate-bounce">
        <i class="fas fa-check-circle"></i> <span></span>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
        <?php foreach ($coupons as $c):
            $isPercentage = $c['discount_type'] === 'percentage';
            $canUse = $cartTotal >= $c['min_order'];
            $isApplied = $sessionCoupon && $sessionCoupon['coupon']['id'] == $c['id'];
            $remaining = $c['max_uses'] ? ($c['max_uses'] - $c['used_count']) : null;
            $daysLeft = $c['end_date'] ? max(0, (int)((strtotime($c['end_date']) - time()) / 86400)) : null;
        ?>
        <div class="coupon-card relative bg-white rounded-2xl shadow-sm border-2 <?= $isApplied ? 'border-green-400 bg-green-50' : 'border-gray-100 hover:border-brand-300' ?> overflow-hidden transition group" data-code="<?= e($c['code']) ?>">
            <div class="flex">
                <!-- Left: Discount Badge -->
                <div class="w-28 flex-shrink-0 bg-gradient-to-br <?= $isPercentage ? 'from-brand-600 to-brand-800' : 'from-amber-500 to-orange-600' ?> flex flex-col items-center justify-center text-white p-3 relative">
                    <div class="absolute -left-2 top-1/2 -translate-y-1/2 w-4 h-4 bg-white rounded-full"></div>
                    <?php if ($isPercentage): ?>
                        <span class="font-black text-3xl leading-none"><?= intval($c['discount_value']) ?></span>
                        <span class="font-bold text-sm">% OFF</span>
                    <?php else: ?>
                        <span class="font-black text-2xl leading-none">฿<?= number_format($c['discount_value']) ?></span>
                        <span class="font-bold text-xs mt-0.5">OFF</span>
                    <?php endif; ?>
                </div>

                <!-- Right: Details -->
                <div class="flex-1 p-4">
                    <div class="flex items-start justify-between mb-1">
                        <div>
                            <div class="font-mono font-black text-base text-gray-800 tracking-wider"><?= e($c['code']) ?></div>
                            <p class="text-xs text-gray-500 mt-0.5 line-clamp-1"><?= e($c['description']) ?></p>
                        </div>
                        <?php if ($isApplied): ?>
                            <span class="text-xs bg-green-500 text-white px-2 py-0.5 rounded-full font-bold flex items-center gap-1"><i class="fas fa-check"></i> <?= t('applied') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="flex flex-wrap gap-1.5 mt-2 mb-3">
                        <?php if ($c['min_order'] > 0): ?>
                        <span class="text-[10px] bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full font-medium">
                            <i class="fas fa-shopping-cart mr-0.5"></i> <?= t('min_order') ?> ฿<?= number_format($c['min_order']) ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($daysLeft !== null): ?>
                        <span class="text-[10px] <?= $daysLeft <= 7 ? 'bg-red-100 text-red-500' : 'bg-blue-100 text-blue-500' ?> px-2 py-0.5 rounded-full font-medium">
                            <i class="fas fa-clock mr-0.5"></i> <?= $daysLeft > 0 ? $daysLeft . ' ' . t('days_left') : t('last_day') ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($remaining !== null && $remaining <= 50): ?>
                        <span class="text-[10px] bg-orange-100 text-orange-500 px-2 py-0.5 rounded-full font-medium">
                            <i class="fas fa-fire mr-0.5"></i> <?= $remaining ?> <?= t('remaining') ?>
                        </span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center gap-2">
                        <?php if ($isApplied): ?>
                            <button type="button" onclick="removeCouponFromPage('<?= e($c['code']) ?>', this)"
                                class="flex-1 bg-red-50 hover:bg-red-100 text-red-600 py-2 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5">
                                <i class="fas fa-times"></i> <?= t('remove') ?>
                            </button>
                        <?php elseif ($canUse): ?>
                            <button type="button" onclick="collectCoupon('<?= e($c['code']) ?>', this)"
                                class="flex-1 bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5">
                                <i class="fas fa-hand-pointer"></i> <?= t('use_now') ?>
                            </button>
                            <button type="button" onclick="copyCoupon('<?= e($c['code']) ?>')"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-600 py-2 px-3 rounded-lg text-xs font-bold transition flex items-center gap-1">
                                <i class="fas fa-copy"></i>
                            </button>
                        <?php else: ?>
                            <div class="flex-1 text-center">
                                <span class="text-xs text-gray-400"><i class="fas fa-lock mr-1"></i><?= t('min_order') ?> ฿<?= number_format($c['min_order']) ?></span>
                            </div>
                            <button type="button" onclick="copyCoupon('<?= e($c['code']) ?>')"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-600 py-2 px-3 rounded-lg text-xs font-bold transition flex items-center gap-1">
                                <i class="fas fa-copy"></i> <?= t('copy') ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- How to use -->
    <div class="mt-8 bg-amber-50 border border-amber-200 rounded-2xl p-5">
        <h3 class="font-bold text-amber-800 mb-3 flex items-center gap-2"><i class="fas fa-info-circle"></i> <?= t('how_to_use_coupon') ?></h3>
        <ol class="list-decimal list-inside space-y-1.5 text-sm text-amber-700">
            <li><?= t('coupon_step_1') ?></li>
            <li><?= t('coupon_step_2') ?></li>
            <li><?= t('coupon_step_3') ?></li>
        </ol>
    </div>
</div>

<script>
async function collectCoupon(code, btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    try {
        const res = await fetch('<?= baseUrl() ?>/api/coupon.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'apply', code: code})
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            setTimeout(() => location.reload(), 1200);
        } else {
            btn.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
            btn.classList.replace('bg-brand-600', 'bg-red-500');
            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-hand-pointer"></i> <?= t('use_now') ?>';
                btn.classList.replace('bg-red-500', 'bg-brand-600');
                btn.disabled = false;
            }, 2000);
        }
    } catch(e) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-hand-pointer"></i> <?= t('use_now') ?>';
    }
}

async function removeCouponFromPage(code, btn) {
    btn.disabled = true;
    await fetch('<?= baseUrl() ?>/api/coupon.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'remove'})
    });
    showToast('<?= t('coupon_removed') ?>');
    setTimeout(() => location.reload(), 800);
}

function copyCoupon(code) {
    navigator.clipboard.writeText(code).then(() => {
        showToast('<?= t('coupon_copied') ?> ' + code);
    });
}

function showToast(msg) {
    const t = document.getElementById('coupon-toast');
    t.querySelector('span').textContent = msg;
    t.classList.remove('hidden');
    setTimeout(() => t.classList.add('hidden'), 3000);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

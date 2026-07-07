<?php
/**
 * Homepage: Coupons & Promotions horizontal scroll (ticket-style vouchers).
 * Expects $availableCoupons from index.php.
 */
if (empty($availableCoupons)) {
    return;
}
?>
<section class="py-4 md:py-5 bg-white border-b border-gray-100" aria-labelledby="home-coupons-heading">
    <div class="max-w-7xl mx-auto px-3 md:px-4">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center shadow-sm flex-shrink-0">
                    <i class="fas fa-ticket text-gold-400 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <h2 id="home-coupons-heading" class="font-heading font-extrabold text-sm md:text-base text-gray-900 leading-tight"><?= t('coupons_title') ?></h2>
                    <p class="text-[10px] md:text-xs text-gray-400 truncate"><?= t('coupons_subtitle') ?></p>
                </div>
            </div>
            <a href="<?= baseUrl() ?>/coupons.php" class="text-brand-600 text-xs font-semibold flex items-center gap-0.5 flex-shrink-0 hover:underline">
                <?= t('view_all') ?> <i class="fas fa-chevron-right text-[9px]"></i>
            </a>
        </div>

        <div class="flex gap-3 overflow-x-auto pb-1 scrollbar-hide snap-x snap-mandatory -mx-1 px-1" id="coupon-scroll">
            <?php foreach (array_slice($availableCoupons, 0, 6) as $ci => $cp):
                $isPct = $cp['discount_type'] === 'percentage';
                $daysLeft = $cp['end_date'] ? max(0, (int) ((strtotime($cp['end_date']) - time()) / 86400)) : null;
                $isGold = ($ci % 2) === 1;
                $stripClass = $isGold
                    ? 'from-amber-500 to-orange-600'
                    : 'from-brand-600 to-brand-800';
            ?>
            <div class="flex-shrink-0 w-[268px] md:w-72 snap-start">
                <div class="coupon-ticket coupon-ticket--home relative flex overflow-hidden rounded-2xl bg-white shadow-md hover:shadow-lg transition-shadow cursor-pointer active:scale-[0.98]"
                     role="button"
                     tabindex="0"
                     onclick="copyCouponHome(<?= json_encode($cp['code'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, this)"
                     onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();copyCouponHome(<?= json_encode($cp['code'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, this)}">
                    <!-- Discount strip -->
                    <div class="w-[88px] flex-shrink-0 bg-gradient-to-br <?= $stripClass ?> flex flex-col items-center justify-center text-white p-2 relative">
                        <div class="absolute right-0 top-0 bottom-0 w-px border-r border-dashed border-white/30"></div>
                        <?php if ($isPct): ?>
                        <span class="font-manrope font-extrabold text-2xl leading-none"><?= (int) $cp['discount_value'] ?></span>
                        <span class="font-bold text-[10px] tracking-wider mt-0.5">% OFF</span>
                        <?php else: ?>
                        <span class="font-manrope font-extrabold text-lg leading-none">฿<?= number_format((float) $cp['discount_value'], 0) ?></span>
                        <span class="font-bold text-[10px] tracking-wider mt-0.5">OFF</span>
                        <?php endif; ?>
                    </div>

                    <!-- Details -->
                    <div class="flex-1 p-3 flex flex-col justify-between min-w-0 min-h-[96px]">
                        <div>
                            <span class="inline-block font-mono font-bold text-xs text-gray-800 tracking-wider px-2 py-0.5 border border-dashed border-gray-300 rounded-md bg-gray-50 mb-1.5 max-w-full truncate"><?= e($cp['code']) ?></span>
                            <p class="text-[11px] text-gray-500 line-clamp-2 leading-snug"><?= e($cp['description']) ?></p>
                            <div class="flex flex-wrap gap-1 mt-1.5">
                                <?php if ($cp['min_order'] > 0): ?>
                                <span class="text-[9px] bg-gray-100 text-gray-500 px-1.5 py-0.5 rounded-full font-medium"><?= t('min_order') ?> ฿<?= number_format((float) $cp['min_order'], 0) ?></span>
                                <?php endif; ?>
                                <?php if ($daysLeft !== null && $daysLeft <= 30): ?>
                                <span class="text-[9px] <?= $daysLeft <= 7 ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600' ?> px-1.5 py-0.5 rounded-full font-medium">
                                    <i class="fas fa-clock mr-0.5"></i><?= $daysLeft > 0 ? $daysLeft . 'd' : t('last_day') ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="button"
                                class="coupon-ticket__copy w-full mt-2 py-1.5 rounded-full border border-brand-600 text-brand-600 text-[11px] font-bold hover:bg-brand-600 hover:text-white transition-colors pointer-events-none"
                                tabindex="-1">
                            <i class="fas fa-copy mr-1 text-[10px]"></i><?= t('copy') ?>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- View all -->
            <div class="flex-shrink-0 w-[100px] md:w-36 snap-start">
                <a href="<?= baseUrl() ?>/coupons.php"
                   class="h-full min-h-[96px] flex flex-col items-center justify-center bg-gray-50 rounded-2xl border border-gray-200 p-4 hover:bg-red-50 hover:border-brand-200 transition">
                    <div class="w-9 h-9 bg-white rounded-full flex items-center justify-center shadow-sm mb-2 border border-gray-100">
                        <i class="fas fa-arrow-right text-brand-600 text-sm"></i>
                    </div>
                    <span class="text-[11px] font-bold text-gray-700 text-center"><?= t('view_all') ?></span>
                </a>
            </div>
        </div>
    </div>
</section>

<div id="coupon-home-toast" class="hidden fixed top-20 left-1/2 -translate-x-1/2 z-[999] bg-green-600 text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-2 text-sm font-semibold">
    <i class="fas fa-check-circle"></i> <span></span>
</div>

<script>
function copyCouponHome(code, el) {
    const card = el && el.classList && el.classList.contains('coupon-ticket') ? el : (el && el.closest ? el.closest('.coupon-ticket') : null);
    navigator.clipboard.writeText(code).then(function () {
        if (card) {
            card.classList.add('copied');
            setTimeout(function () { card.classList.remove('copied'); }, 2000);
        }
        var t = document.getElementById('coupon-home-toast');
        if (t) {
            t.querySelector('span').textContent = <?= json_encode(t('coupon_copied') . ' ', JSON_UNESCAPED_UNICODE) ?> + code;
            t.classList.remove('hidden');
            setTimeout(function () { t.classList.add('hidden'); }, 2500);
        }
    });
}
</script>

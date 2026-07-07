<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/lang.php';

$bc = branchCodePtn();
$pageTitle = t('ptn_page_title');
$hero = ptnHeroConfig();
if ($hero['title'] === '') {
    $hero['title'] = t('ptn_hero_title_default');
}
if ($hero['subtitle'] === '') {
    $hero['subtitle'] = t('ptn_hero_subtitle_default');
}
if ($hero['badge'] === '') {
    $hero['badge'] = t('ptn_hero_badge_default');
}
$usePtnHeroSlider = !empty($hero['use_slider']) && count($hero['slides']) > 1;
$shipFee = max(0, (float) setting('ptn_shipping_cost', '0'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    if (csrf_verify($_POST['csrf_token'] ?? '')) {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $vid = isset($_POST['variant_id']) ? (int) $_POST['variant_id'] : null;
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        addToBranchCart($bc, $pid, $qty, $vid);
    }
    header('Location: ' . branchPtnStorefrontUrl() . 'cart.php');
    exit;
}

$products = getBranchMenuProducts($bc);
$cartN = (int) getBranchCartCount($bc);
$ptnHideMainSiteCart = true;
$flashCfg = ptn_flash_config();
$flashProductIds = ptn_parse_flash_product_ids((string) setting('ptn_flash_product_ids', ''));
$flashProducts = !empty($flashCfg['enabled']) ? getPtnFlashProducts($flashProductIds) : [];
$flashShowCountdown = !empty($flashCfg['end_ts']) && $flashCfg['end_ts'] !== false;
$ptnCustomHtml = ptn_custom_html_fragment();
$midBannerSlides = ptn_mid_banner_slides();
$usePtnMidBannerSlider = count($midBannerSlides) > 1;
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .ptn-menu-row:last-child { border-bottom: none; }
</style>

<div class="bg-slate-100">
    <!-- Sticky mini bar (white — readable on mobile) -->
    <div class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-md shadow-sm">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
            <a href="<?= htmlspecialchars(baseUrl() . '/', ENT_QUOTES, 'UTF-8') ?>" class="text-slate-600 hover:text-brand-600 text-xs md:text-sm flex items-center gap-2 shrink-0">
                <i class="fas fa-arrow-left"></i><span class="hidden sm:inline"><?= e(t('ptn_back_shop')) ?></span>
            </a>
            <div class="flex items-center gap-2 md:gap-3 min-w-0 flex-1 justify-center">
                <span class="text-[10px] md:text-xs font-bold uppercase tracking-widest text-slate-800 truncate"><?= e(t('ptn_nav_label')) ?></span>
                <div class="flex items-center gap-1 shrink-0" title="<?= e(t('ptn_lang_switch')) ?>">
                    <?php foreach (['en', 'th', 'cn'] as $lc): ?>
                    <a href="<?= htmlspecialchars(langUrl($lc), ENT_QUOTES, 'UTF-8') ?>"
                        class="px-1.5 py-0.5 rounded text-[10px] font-bold <?= ($lang === $lc) ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-500 hover:text-brand-600 hover:bg-slate-100' ?>"><?= strtoupper($lc) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="<?= htmlspecialchars(branchPtnStorefrontUrl() . 'cart.php', ENT_QUOTES, 'UTF-8') ?>"
                class="inline-flex items-center gap-2 rounded-full bg-brand-600 text-white px-4 py-2 text-sm font-extrabold shadow-md hover:bg-brand-700 transition shrink-0">
                <i class="fas fa-shopping-bag"></i>
                <span><?= e(t('cart')) ?></span>
                <span class="inline-flex min-w-[1.25rem] justify-center rounded-full bg-white text-brand-700 text-xs font-bold px-1.5 ring-1 ring-slate-200"><?= $cartN ?></span>
            </a>
        </div>
    </div>

    <!-- Hero: banner image on top, text card below (stacked — not overlay) -->
    <section class="bg-slate-100">
        <div class="relative w-full overflow-hidden bg-slate-200 min-h-[200px] h-[44vw] max-h-[360px] sm:h-56 md:h-72 lg:h-80">
            <?php if ($usePtnHeroSlider): ?>
            <div id="ptn-hero-slider" class="absolute inset-0">
                <div class="relative w-full h-full">
                    <?php foreach ($hero['slides'] as $si => $slideUrl): ?>
                    <div class="ptn-hero-slide absolute inset-0 transition-opacity duration-700 <?= $si === 0 ? 'opacity-100' : 'opacity-0' ?>"
                        style="pointer-events:none">
                        <div class="absolute inset-0 bg-cover bg-center" style="background-image:url('<?= htmlspecialchars($slideUrl, ENT_QUOTES, 'UTF-8') ?>')"></div>
                        <div class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/35 to-transparent pointer-events-none"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-2 z-20">
                    <?php for ($di = 0, $dmax = count($hero['slides']); $di < $dmax; $di++): ?>
                    <button type="button" class="ptn-slider-dot w-8 h-1.5 rounded-full <?= $di === 0 ? 'bg-white/80' : 'bg-white/30' ?> transition shadow-sm" data-ptn-slide="<?= $di ?>" aria-label="Slide <?= $di + 1 ?>"></button>
                    <?php endfor; ?>
                </div>
                <button type="button" id="ptn-slider-prev" class="absolute left-2 md:left-4 top-1/2 -translate-y-1/2 w-9 h-9 bg-black/40 hover:bg-black/60 text-white rounded-full flex items-center justify-center transition z-20 shadow-lg" aria-label="Previous slide"><i class="fas fa-chevron-left text-sm"></i></button>
                <button type="button" id="ptn-slider-next" class="absolute right-2 md:right-4 top-1/2 -translate-y-1/2 w-9 h-9 bg-black/40 hover:bg-black/60 text-white rounded-full flex items-center justify-center transition z-20 shadow-lg" aria-label="Next slide"><i class="fas fa-chevron-right text-sm"></i></button>
            </div>
            <?php elseif (($hero['image_url'] ?? '') !== ''): ?>
            <div class="absolute inset-0 bg-cover bg-center" style="background-image:url('<?= htmlspecialchars($hero['image_url'], ENT_QUOTES, 'UTF-8') ?>')"></div>
            <?php else: ?>
            <div class="absolute inset-0 bg-gradient-to-br from-[#7f1d1d] via-[#450a0a] to-slate-950"></div>
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_80%_60%_at_50%_-20%,rgba(251,191,36,0.28),transparent)]"></div>
            <?php endif; ?>
        </div>

        <div class="max-w-6xl mx-auto px-4 pt-5 pb-10 md:pt-6 md:pb-12">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-lg sm:p-7 md:p-8 text-slate-900">
            <div class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-4 py-1.5 text-xs font-bold text-brand-800 uppercase tracking-wider mb-5">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-600 animate-pulse"></span>
                <?= e($hero['badge']) ?>
            </div>
            <h1 class="font-heading font-extrabold text-slate-900 text-2xl sm:text-3xl md:text-4xl leading-[1.15] tracking-tight max-w-3xl">
                <?= e($hero['title']) ?>
            </h1>
            <p class="mt-4 text-base md:text-lg text-slate-600 max-w-2xl leading-relaxed">
                <?= e($hero['subtitle']) ?>
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="#ptn-products" class="inline-flex items-center gap-2 rounded-2xl bg-brand-600 text-white px-6 py-3.5 text-sm font-bold shadow-lg hover:bg-brand-700 transition">
                    <i class="fas fa-bolt text-amber-200"></i> <?= e(t('ptn_hero_cta_products')) ?>
                </a>
                <a href="<?= htmlspecialchars(branchPtnStorefrontUrl() . 'checkout.php', ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center gap-2 rounded-2xl border-2 border-brand-600 bg-white text-brand-700 px-5 py-3.5 text-sm font-semibold hover:bg-brand-50 transition <?= $cartN < 1 ? 'pointer-events-none opacity-45' : '' ?>">
                    <?= e(t('ptn_hero_cta_checkout')) ?> <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
            <div class="mt-10 grid grid-cols-3 gap-2 sm:gap-3 md:gap-4 max-w-2xl">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 sm:p-4 text-center">
                    <div class="text-brand-600 text-lg mb-1"><i class="fas fa-hotel"></i></div>
                    <div class="text-[10px] sm:text-[11px] md:text-xs font-bold text-slate-800 leading-tight"><?= e(t('ptn_stat_delivery')) ?></div>
                    <div class="text-[9px] sm:text-[10px] text-slate-500 mt-0.5 leading-tight"><?= e(t('ptn_stat_delivery_sub')) ?></div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 sm:p-4 text-center">
                    <div class="text-brand-600 text-lg mb-1"><i class="fas fa-truck-fast"></i></div>
                    <div class="text-[10px] sm:text-[11px] md:text-xs font-bold text-slate-800 leading-tight"><?= e(t('ptn_shipping_label')) ?> <?= $shipFee <= 0 ? e(t('ptn_stat_shipping_free')) : '฿' . number_format($shipFee) ?></div>
                    <div class="text-[9px] sm:text-[10px] text-slate-500 mt-0.5 leading-tight"><?= e(t('ptn_stat_shipping_sub')) ?></div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 sm:p-4 text-center">
                    <div class="text-brand-600 text-lg mb-1"><i class="fas fa-shield-heart"></i></div>
                    <div class="text-[10px] sm:text-[11px] md:text-xs font-bold text-slate-800 leading-tight"><?= e(t('ptn_stat_order')) ?></div>
                    <div class="text-[9px] sm:text-[10px] text-slate-500 mt-0.5 leading-tight"><?= e(t('ptn_stat_order_sub')) ?></div>
                </div>
            </div>
            </div>
        </div>
    </section>

    <?php if ($flashCfg['enabled']):
        $flashTitle = $flashCfg['title'] !== '' ? $flashCfg['title'] : t('ptn_flash_default_title');
        $flashEndIso = $flashShowCountdown ? date('c', (int) $flashCfg['end_ts']) : '';
        ?>
    <section id="ptn-flash-root" class="relative z-0" aria-label="Flash Sale" <?= $flashShowCountdown ? 'data-end="' . htmlspecialchars($flashEndIso, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
        <div class="max-w-6xl mx-auto px-4 py-3 md:py-5">
            <div class="relative rounded-2xl sm:rounded-[1.75rem] overflow-hidden shadow-[0_12px_36px_rgba(220,38,38,0.35)] border border-amber-400/35">
                <!-- Header strip: compact — one row on mobile (bolt | copy | badge) -->
                <div class="relative overflow-hidden px-3 sm:px-6 pt-3 pb-3 sm:pt-4 sm:pb-4">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#b91c1c] via-[#dc2626] to-[#ea580c]"></div>
                    <div class="absolute inset-0 opacity-25 bg-[radial-gradient(ellipse_70%_45%_at_25%_15%,rgba(253,224,71,0.35),transparent),radial-gradient(ellipse_50%_35%_at_85%_70%,rgba(251,191,36,0.2),transparent)]"></div>
                    <div class="absolute top-2 right-[22%] text-amber-200/35 text-sm rotate-12 pointer-events-none hidden sm:block" aria-hidden="true"><i class="fas fa-tag"></i></div>

                    <div class="relative z-10 flex flex-row items-start justify-between gap-2 sm:gap-4">
                        <div class="flex items-start gap-2 sm:gap-3 min-w-0 flex-1">
                            <div class="shrink-0 flex items-center justify-center w-11 h-14 sm:w-12 sm:h-16 rounded-xl bg-gradient-to-b from-yellow-200 via-amber-300 to-amber-600 shadow-[0_4px_0_rgba(180,83,9,0.5),0_4px_12px_rgba(0,0,0,0.3)] border border-amber-200/50" aria-hidden="true">
                                <i class="fas fa-bolt text-amber-950/90 text-2xl sm:text-3xl drop-shadow-sm"></i>
                            </div>
                            <div class="min-w-0 pt-0.5">
                                <p class="font-heading font-black italic tracking-tight leading-none drop-shadow-[0_2px_4px_rgba(0,0,0,0.35)]">
                                    <span class="text-[clamp(1.25rem,5vw,2.25rem)] text-white">FLASH</span><span class="text-[clamp(1.25rem,5vw,2.25rem)] text-[#FDE047] ml-1">SALE</span>
                                </p>
                                <h2 class="font-heading font-bold text-white text-[13px] sm:text-base md:text-lg mt-1.5 leading-snug line-clamp-2"><?= e($flashTitle) ?></h2>
                                <?php if ($flashCfg['subtitle'] !== ''): ?>
                                <p class="text-white/85 text-[11px] sm:text-xs mt-0.5 line-clamp-1"><?= e($flashCfg['subtitle']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="shrink-0 pt-0.5">
                            <div class="relative w-[4.75rem] h-[4.75rem] sm:w-[5.25rem] sm:h-[5.25rem]">
                                <svg class="absolute inset-0 w-full h-full text-[#FFF9E1] drop-shadow-md" viewBox="0 0 100 100" aria-hidden="true">
                                    <circle cx="50" cy="50" r="47" fill="currentColor" stroke="#fff" stroke-width="2"/>
                                    <circle cx="50" cy="50" r="44" fill="none" stroke="rgba(141,48,25,0.1)" stroke-width="1" stroke-dasharray="3 4"/>
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-1">
                                    <span class="text-[7px] sm:text-[8px] font-bold text-[#8D3019] uppercase tracking-wider leading-none"><?= e(t('ptn_flash_badge_upto')) ?></span>
                                    <span class="text-xl sm:text-2xl font-black text-[#8D3019] leading-none my-0.5"><?= e(t('ptn_flash_badge_pct')) ?></span>
                                    <span class="text-[9px] sm:text-[10px] font-black text-[#8D3019] uppercase"><?= e(t('ptn_flash_badge_off')) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($flashShowCountdown): ?>
                <div class="relative bg-[#3d0d0d] border-t border-black/25 px-2 py-2 sm:px-4 sm:py-2.5">
                    <div class="flex items-center justify-center gap-1.5 text-amber-100/95 text-[10px] font-bold uppercase tracking-wider mb-2">
                        <i class="fas fa-clock text-amber-300/90 text-[10px]"></i> <?= e(t('ptn_flash_ends_in')) ?>
                    </div>
                    <div class="flex flex-nowrap items-stretch justify-center gap-1 sm:gap-1.5 max-w-md mx-auto">
                        <div class="flex-1 min-w-0 rounded-md bg-black/50 border border-white/15 px-0.5 py-1.5 sm:py-2 text-center shadow-inner">
                            <div id="ptn-flash-cd-d" class="text-base sm:text-lg font-black text-white tabular-nums leading-none">—</div>
                            <div class="text-[7px] sm:text-[8px] text-amber-200/85 uppercase mt-0.5 font-semibold leading-tight"><?= e(t('ptn_flash_unit_days')) ?></div>
                        </div>
                        <span class="self-center text-white/40 font-bold text-sm pb-4 hidden sm:inline">:</span>
                        <div class="flex-1 min-w-0 rounded-md bg-black/50 border border-white/15 px-0.5 py-1.5 sm:py-2 text-center shadow-inner">
                            <div id="ptn-flash-cd-h" class="text-base sm:text-lg font-black text-white tabular-nums leading-none">—</div>
                            <div class="text-[7px] sm:text-[8px] text-amber-200/85 uppercase mt-0.5 font-semibold leading-tight"><?= e(t('ptn_flash_unit_hrs')) ?></div>
                        </div>
                        <span class="self-center text-white/40 font-bold text-sm pb-4 hidden sm:inline">:</span>
                        <div class="flex-1 min-w-0 rounded-md bg-black/50 border border-white/15 px-0.5 py-1.5 sm:py-2 text-center shadow-inner">
                            <div id="ptn-flash-cd-m" class="text-base sm:text-lg font-black text-white tabular-nums leading-none">—</div>
                            <div class="text-[7px] sm:text-[8px] text-amber-200/85 uppercase mt-0.5 font-semibold leading-tight"><?= e(t('ptn_flash_unit_mins')) ?></div>
                        </div>
                        <span class="self-center text-white/40 font-bold text-sm pb-4 hidden sm:inline">:</span>
                        <div class="flex-1 min-w-0 rounded-md bg-black/50 border border-white/15 px-0.5 py-1.5 sm:py-2 text-center shadow-inner">
                            <div id="ptn-flash-cd-s" class="text-base sm:text-lg font-black text-white tabular-nums leading-none">—</div>
                            <div class="text-[7px] sm:text-[8px] text-amber-200/85 uppercase mt-0.5 font-semibold leading-tight"><?= e(t('ptn_flash_unit_secs')) ?></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="relative bg-gradient-to-b from-red-950/50 to-red-950/80 px-2 sm:px-4 pb-3 pt-2.5 sm:pb-4 sm:pt-3 border-t border-white/5">
                    <?php if (!empty($flashProducts)):
                        $flashSpotTotal = count($flashProducts);
                        ?>
                    <div id="ptn-flash-spotlight" class="relative mx-auto max-w-lg mb-3 sm:mb-4 px-0 sm:px-1" data-flash-total="<?= (int) $flashSpotTotal ?>">
                        <?php if ($flashSpotTotal > 1): ?>
                        <button type="button" id="ptn-flash-prev" class="absolute left-0 top-[38%] sm:top-[40%] -translate-y-1/2 z-30 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-black/50 hover:bg-black/70 text-white shadow-xl flex items-center justify-center -ml-1 border border-white/25 transition" aria-label="Previous">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button type="button" id="ptn-flash-next" class="absolute right-0 top-[38%] sm:top-[40%] -translate-y-1/2 z-30 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-gradient-to-br from-amber-400 to-orange-600 hover:from-amber-300 hover:to-orange-500 text-red-950 shadow-xl flex items-center justify-center -mr-1 border border-amber-200/80 transition font-bold" aria-label="Next">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                        <?php endif; ?>

                        <?php foreach ($flashProducts as $fi => $fp):
                            $pl = ptnProductPriceLines($fp);
                            $unit = (float) $pl['unit'];
                            $unitFmt = number_format($unit, (floor($unit) == $unit) ? 0 : 2);
                            $dq = (int) ($fp['deal_qty'] ?? 0);
                            $dp = isset($fp['deal_price']) ? (float) $fp['deal_price'] : 0.0;
                            $dealPer = ($dq > 0 && $dp > 0) ? ($dp / $dq) : $unit;
                            $showStrike = ($dq > 0 && $dp > 0 && $dealPer < $unit - 0.001);
                            $saleFmt = number_format($showStrike ? $dealPer : $unit, (floor($showStrike ? $dealPer : $unit) == ($showStrike ? $dealPer : $unit)) ? 0 : 2);
                            $wasFmt = $unitFmt;
                            $pctOff = $showStrike ? max(1, min(99, (int) round((1 - $dealPer / max($unit, 0.01)) * 100))) : null;
                            $dgBadge = trim(localized_field(is_array($fp) ? $fp : [], 'badge_text'));
                            $badgeLabel = $dgBadge !== '' ? $dgBadge : ($pctOff !== null ? ('-' . $pctOff . '%') : t('ptn_flash_card_sale'));
                            $img = productImage($fp['image'] ?? '', 720);
                            $slug = trim((string) ($fp['slug'] ?? ''));
                            $detailUrl = baseUrl() . '/product-detail.php?' . ($slug !== '' ? 'slug=' . rawurlencode($slug) : 'id=' . (int) $fp['id']);
                            ?>
                        <div class="ptn-flash-slide <?= $fi > 0 ? 'hidden' : '' ?>" data-slide="<?= (int) $fi ?>">
                            <div class="relative rounded-2xl p-[3px] bg-gradient-to-br from-amber-200 via-amber-400 to-red-600 shadow-[0_0_40px_rgba(251,191,36,0.35),0_12px_40px_rgba(0,0,0,0.35)]">
                                <div class="relative rounded-[13px] bg-white overflow-hidden">
                                    <div class="absolute top-3 left-3 z-20 inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-red-600 to-orange-500 text-white text-[10px] sm:text-xs font-black uppercase tracking-wider px-3 py-1 shadow-lg ring-2 ring-white/90">
                                        <i class="fas fa-bolt text-amber-200"></i> <?= e(t('ptn_flash_spotlight_label')) ?>
                                    </div>
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="block aspect-[5/4] sm:aspect-[16/10] bg-slate-100">
                                        <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover hover:scale-[1.02] transition duration-500">
                                    </a>
                                    <div class="px-4 py-4 sm:px-6 sm:py-5 bg-gradient-to-b from-white to-amber-50/40 border-t border-amber-100/80">
                                        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="font-heading font-bold text-slate-900 text-lg sm:text-xl leading-snug line-clamp-3 hover:text-brand-600"><?= e(localized_field(is_array($fp) ? $fp : [], 'name')) ?></a>
                                        <div class="mt-3 flex flex-wrap items-end gap-3">
                                            <?php if ($showStrike): ?>
                                            <div class="flex items-baseline gap-2 flex-wrap">
                                                <span class="text-3xl sm:text-4xl font-black text-brand-600 tabular-nums leading-none tracking-tight">฿<?= htmlspecialchars($saleFmt, ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="text-base text-slate-400 line-through tabular-nums">฿<?= htmlspecialchars($wasFmt, ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <?php else: ?>
                                            <span class="text-3xl sm:text-4xl font-black text-brand-600 tabular-nums leading-none tracking-tight">฿<?= htmlspecialchars($saleFmt, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <span class="inline-flex rounded-lg bg-amber-400 text-red-950 text-xs font-black px-3 py-1 shadow-sm"><?= e($badgeLabel) ?></span>
                                        </div>
                                        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-brand-600 hover:text-brand-700">
                                            <?= e(t('ptn_flash_view_product')) ?> <i class="fas fa-arrow-right text-xs"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php if ($flashSpotTotal > 1): ?>
                        <div class="flex justify-center gap-2 mt-4" role="tablist" aria-label="Flash products">
                            <?php for ($di = 0; $di < $flashSpotTotal; $di++): ?>
                            <button type="button" class="ptn-flash-dot h-2 rounded-full transition-all duration-300 <?= $di === 0 ? 'w-6 bg-amber-400' : 'w-2 bg-white/35 hover:bg-white/55' ?>" data-go="<?= (int) $di ?>" aria-label="Slide <?= $di + 1 ?>"></button>
                            <?php endfor; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <a href="#ptn-products" class="flex items-center justify-center gap-2 w-full rounded-xl sm:rounded-2xl bg-amber-400 hover:bg-amber-300 text-red-950 font-black text-[11px] sm:text-sm py-2.5 sm:py-3.5 shadow-md border-2 border-amber-200/80 transition uppercase tracking-wide">
                        <?= e(t('ptn_flash_cta')) ?> <i class="fas fa-bolt text-red-800 text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($midBannerSlides)): ?>
    <section class="bg-slate-100 border-y border-slate-200/90 py-3 md:py-4" aria-label="Promo banner">
        <div class="max-w-6xl mx-auto px-4">
            <?php
            // กรอบมีความสูงคงที่ — รูป object-contain แสดงทั้งแบนเนอร์ ไม่ครอป (อาจมีพื้นหลังว่างด้านข้าง/บนล่าง)
            $midBannerFrameClass = 'relative w-full overflow-hidden rounded-xl bg-slate-200/90 shadow-md ring-1 ring-slate-300/60 min-h-[150px] h-[min(58vw,300px)] sm:h-[min(46vw,280px)] md:h-[260px]';
            ?>
            <div class="<?= $midBannerFrameClass ?>">
                <?php if ($usePtnMidBannerSlider): ?>
                <div id="ptn-mid-banner-slider" class="absolute inset-0">
                    <div class="relative w-full h-full">
                        <?php foreach ($midBannerSlides as $si => $midUrl): ?>
                        <div class="ptn-mid-banner-slide absolute inset-0 flex items-center justify-center transition-opacity duration-700 bg-slate-200/90 <?= $si === 0 ? 'opacity-100' : 'opacity-0' ?>" style="pointer-events:none">
                            <img src="<?= htmlspecialchars($midUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" class="block max-h-full max-w-full w-auto h-auto object-contain object-center" loading="<?= $si === 0 ? 'eager' : 'lazy' ?>" decoding="async">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="absolute bottom-2.5 left-1/2 -translate-x-1/2 flex gap-2 z-20">
                        <?php for ($di = 0, $dm = count($midBannerSlides); $di < $dm; $di++): ?>
                        <button type="button" class="ptn-mid-slider-dot w-7 h-1.5 rounded-full <?= $di === 0 ? 'bg-white/85' : 'bg-white/35' ?> shadow-sm" data-mid-slide="<?= $di ?>" aria-label="Banner <?= $di + 1 ?>"></button>
                        <?php endfor; ?>
                    </div>
                    <button type="button" id="ptn-mid-slider-prev" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 bg-black/40 hover:bg-black/60 text-white rounded-full flex items-center justify-center z-20 border border-white/20 transition" aria-label="Previous"><i class="fas fa-chevron-left text-xs"></i></button>
                    <button type="button" id="ptn-mid-slider-next" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 bg-black/40 hover:bg-black/60 text-white rounded-full flex items-center justify-center z-20 border border-white/20 transition" aria-label="Next"><i class="fas fa-chevron-right text-xs"></i></button>
                </div>
                <?php else: ?>
                <div class="absolute inset-0 flex items-center justify-center bg-slate-200/90">
                    <img src="<?= htmlspecialchars($midBannerSlides[0], ENT_QUOTES, 'UTF-8') ?>" alt="" class="block max-h-full max-w-full w-auto h-auto object-contain object-center" loading="eager" decoding="async">
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($ptnCustomHtml !== ''): ?>
    <section class="bg-slate-900 border-b border-white/10 py-8 md:py-10">
        <div class="max-w-6xl mx-auto px-4 ptn-custom-html text-white/95 text-sm leading-relaxed [&_img]:max-w-full [&_img]:h-auto [&_img]:rounded-xl [&_img]:shadow-xl [&_img]:block [&_img]:mx-auto [&_p]:mb-3 [&_a]:text-amber-300 [&_a]:underline [&_a]:font-semibold">
            <?= $ptnCustomHtml ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Product grid -->
    <section id="ptn-products" class="bg-gradient-to-b from-slate-900 to-slate-950 pb-16 pt-2">
        <div class="max-w-6xl mx-auto px-4">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <h2 class="font-heading font-bold text-white text-2xl md:text-3xl flex items-center gap-2">
                        <span class="inline-flex h-8 w-1 rounded-full bg-gradient-to-b from-amber-400 to-brand-600"></span>
                        <?= e(t('ptn_section_title')) ?>
                    </h2>
                    <p class="text-sm text-white/50 mt-1"><?= e(sprintf(t('ptn_section_count'), count($products))) ?></p>
                </div>
            </div>

            <?php if (empty($products)): ?>
            <div class="rounded-3xl border border-dashed border-white/20 bg-white/5 p-12 text-center text-white/70">
                <i class="fas fa-box-open text-4xl text-white/30 mb-4 block"></i>
                <p class="text-sm"><?= e(t('ptn_empty_menu')) ?></p>
            </div>
            <?php else: ?>
            <div class="max-w-2xl mx-auto rounded-2xl border border-slate-200/80 bg-white shadow-sm overflow-hidden divide-y divide-slate-100">
                <?php foreach ($products as $p):
                    $variants = getProductVariants((int) $p['id']);
                    $hasV = count($variants) > 0;
                    $img = productImage($p['image'] ?? '', 400);
                    $slug = trim((string) ($p['slug'] ?? ''));
                    $detailUrl = baseUrl() . '/product-detail.php?' . ($slug !== '' ? 'slug=' . rawurlencode($slug) : 'id=' . (int) $p['id']);
                    $pl = ptnProductPriceLines($p);
                    $unitFmt = number_format($pl['unit'], (floor($pl['unit']) == $pl['unit']) ? 0 : 2);
                    ?>
                <article class="ptn-menu-row flex gap-3 sm:gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition">
                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="shrink-0 w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-slate-100 overflow-hidden border border-slate-100">
                        <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-full h-full object-cover">
                    </a>
                    <div class="flex-1 min-w-0 flex flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="font-bold text-slate-900 text-[15px] sm:text-base leading-snug pr-1 hover:text-brand-600">
                                <?= e(localized_field(is_array($p) ? $p : [], 'name')) ?>
                            </a>
                            <span class="shrink-0 text-lg sm:text-xl font-bold text-brand-600 tabular-nums">฿<?= htmlspecialchars($unitFmt, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="mt-2 space-y-1 text-[12px] sm:text-[13px] leading-snug text-slate-600">
                            <p><span class="text-slate-400"><?= e(t('ptn_price_per_unit')) ?></span> · <span class="text-slate-800 font-medium"><?= e($pl['unit_label']) ?> ฿<?= htmlspecialchars($unitFmt, ENT_QUOTES, 'UTF-8') ?></span></p>
                            <p>
                                <span class="text-slate-400"><?= e(t('ptn_price_promo')) ?></span> ·
                                <?php if ($pl['promo_line'] !== null): ?>
                                <span class="text-amber-700 font-semibold"><?= e($pl['promo_line']) ?></span>
                                <?php else: ?>
                                <span class="text-slate-300">—</span>
                                <?php endif; ?>
                            </p>
                            <p>
                                <span class="text-slate-400"><?= e(t('ptn_price_wholesale_row')) ?></span> ·
                                <?php if ($pl['wholesale_line'] !== null): ?>
                                <span class="text-slate-700"><?= e($pl['wholesale_line']) ?></span>
                                <?php else: ?>
                                <span class="text-slate-300">—</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if ($hasV): ?>
                        <form method="POST" class="mt-3 flex flex-col sm:flex-row gap-2 sm:items-center">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                            <select name="variant_id" class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800">
                                <?php foreach ($variants as $v): if ((int) $v['stock'] < 1) {
                                    continue;
                                } ?>
                                <option value="<?= (int) $v['id'] ?>"><?= e(localized_field(is_array($v) ? $v : [], 'label')) ?> · ฿<?= number_format((float) $p['price'] + (float) $v['price_adjust']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="flex gap-2">
                                <input type="number" name="qty" value="1" min="1" class="w-16 rounded-lg border border-slate-200 px-2 py-2 text-sm text-center">
                                <button type="submit" class="flex-1 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold py-2 px-3 shadow-sm">
                                    <i class="fas fa-cart-plus mr-1"></i> <?= e(t('ptn_add_to_cart')) ?>
                                </button>
                            </div>
                        </form>
                        <?php else: ?>
                        <form method="POST" class="mt-3 flex gap-2 items-center">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                            <input type="number" name="qty" value="1" min="1" max="<?= max(1, (int) $p['stock']) ?>" class="w-16 rounded-lg border border-slate-200 px-2 py-2 text-sm text-center">
                            <button type="submit" class="flex-1 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold py-2 px-3 shadow-sm disabled:opacity-40" <?= (int) $p['stock'] < 1 ? 'disabled' : '' ?>>
                                <?= (int) $p['stock'] < 1 ? e(t('ptn_out_of_stock')) : e(t('ptn_add_to_cart')) ?>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php if (!empty($flashCfg['enabled'])): ?>
<script>
(function () {
    const root = document.getElementById('ptn-flash-root');
    if (!root || !root.dataset.end) return;
    const end = Date.parse(root.dataset.end);
    const dEl = document.getElementById('ptn-flash-cd-d');
    const hEl = document.getElementById('ptn-flash-cd-h');
    const mEl = document.getElementById('ptn-flash-cd-m');
    const sEl = document.getElementById('ptn-flash-cd-s');
    if (!dEl || !hEl || !mEl || !sEl) return;
    function pad(n) { return String(n).padStart(2, '0'); }
    function tick() {
        const ms = end - Date.now();
        if (ms <= 0) {
            dEl.textContent = '0';
            hEl.textContent = pad(0);
            mEl.textContent = pad(0);
            sEl.textContent = pad(0);
            return;
        }
        const t = Math.floor(ms / 1000);
        const days = Math.floor(t / 86400);
        const h = Math.floor((t % 86400) / 3600);
        const m = Math.floor((t % 3600) / 60);
        const s = t % 60;
        dEl.textContent = String(days);
        hEl.textContent = pad(h);
        mEl.textContent = pad(m);
        sEl.textContent = pad(s);
    }
    tick();
    setInterval(tick, 1000);
})();
(function () {
    const root = document.getElementById('ptn-flash-spotlight');
    if (!root) return;
    const slides = root.querySelectorAll('.ptn-flash-slide');
    const dots = root.querySelectorAll('.ptn-flash-dot');
    const prev = document.getElementById('ptn-flash-prev');
    const next = document.getElementById('ptn-flash-next');
    if (slides.length < 2) return;
    let idx = 0;
    function show(i) {
        const n = slides.length;
        idx = ((i % n) + n) % n;
        slides.forEach(function (el, j) { el.classList.toggle('hidden', j !== idx); });
        dots.forEach(function (d, j) {
            var on = j === idx;
            d.classList.toggle('w-6', on);
            d.classList.toggle('bg-amber-400', on);
            d.classList.toggle('w-2', !on);
            d.classList.toggle('bg-white/35', !on);
            d.classList.toggle('hover:bg-white/55', !on);
        });
    }
    if (prev) prev.addEventListener('click', function () { show(idx - 1); });
    if (next) next.addEventListener('click', function () { show(idx + 1); });
    dots.forEach(function (d) {
        d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-go'), 10) || 0); });
    });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

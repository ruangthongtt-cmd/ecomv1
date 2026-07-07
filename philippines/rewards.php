<?php
require_once __DIR__ . '/includes/bootstrap.php';

$activePage        = 'rewards';
$pageTitle         = 'Rewards & Benefits | Philippines Ambassador Program | Thailand 100';
$pageDescription   = 'Discover exclusive rewards for Thailand 100 Baht Shop Philippines Ambassadors — from free gifts to flight vouchers.';
$analyticsPageType = 'campaign_rewards';
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="bg-background text-on-background overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── HERO ─────────────────────────────────────────────── -->
    <section class="bg-primary text-on-primary px-container-margin pt-8 pb-10 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-40 h-40 rounded-full bg-white/5"></div>
        <div class="inline-flex items-center gap-1 gold-shimmer text-on-secondary-fixed text-xs font-bold px-3 py-1 rounded-full mb-4">
            <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1;">card_giftcard</span>
            EXCLUSIVE REWARDS
        </div>
        <h1 class="text-display-lg font-black text-on-primary leading-tight mb-2">
            YOUR<br>REWARDS
        </h1>
        <p class="text-on-primary/80 text-sm max-w-xs">The more you share, the more you earn. Every view brings you closer to incredible prizes.</p>
    </section>

    <!-- ── TIER LEGEND ──────────────────────────────────────── -->
    <section class="px-container-margin -mt-4 mb-section-gap relative z-10">
        <div class="bg-surface rounded-2xl shadow-lg border border-outline-variant p-4">
            <p class="text-xs font-bold text-on-surface-variant tracking-widest mb-3 text-center">AMBASSADOR TIERS</p>
            <div class="flex gap-2">
                <?php
                $tiers = [
                    ['badge' => 'bronze', 'label' => 'Bronze',    'color' => 'bg-[#CD7F32]',    'min' => '0',    'desc' => 'Starter'],
                    ['badge' => 'silver', 'label' => 'Silver',    'color' => 'bg-surface-variant text-on-surface', 'min' => '50K',  'desc' => 'Achiever'],
                    ['badge' => 'gold',   'label' => 'Gold',      'color' => 'gold-shimmer',    'min' => '100K', 'desc' => 'Legend'],
                ];
                foreach ($tiers as $t):
                ?>
                <div class="flex-1 rounded-xl p-3 text-center border border-outline-variant">
                    <div class="w-8 h-8 rounded-full <?= $t['color'] ?> flex items-center justify-center mx-auto mb-2">
                        <span class="material-symbols-outlined text-white text-sm" style="font-variation-settings:'FILL' 1;">workspace_premium</span>
                    </div>
                    <p class="font-bold text-on-surface text-xs"><?= $t['label'] ?></p>
                    <p class="text-on-surface-variant text-[10px]"><?= $t['min'] ?>+ views</p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── REWARDS BY TIER ──────────────────────────────────── -->
    <?php
    $rewardTiers = [
        [
            'name'    => 'Bronze Ambassador',
            'icon'    => 'workspace_premium',
            'color'   => '#CD7F32',
            'bg'      => 'bg-[#fbe9e7]',
            'min'     => '0',
            'rewards' => [
                ['icon' => 'military_tech',  'title' => 'Ambassador Badge',      'desc' => 'Official digital badge for your profile'],
                ['icon' => 'redeem',         'title' => 'Welcome Gift Pack',     'desc' => 'Thailand 100 branded goodies sent to you'],
                ['icon' => 'sell',           'title' => '10% Shop Discount',     'desc' => 'On your next Thailand 100 purchase'],
                ['icon' => 'photo_camera',   'title' => 'Featured in Stories',   'desc' => 'Get featured on our Thailand 100 social media'],
            ],
        ],
        [
            'name'    => 'Silver Ambassador',
            'icon'    => 'workspace_premium',
            'color'   => '#455781',
            'bg'      => 'bg-[#e3f2fd]',
            'min'     => '50K views',
            'rewards' => [
                ['icon' => 'all_inclusive',  'title' => 'All Bronze Rewards',    'desc' => 'Plus everything from Bronze tier'],
                ['icon' => 'hotel',          'title' => 'Hotel Night Voucher',   'desc' => '1 night at a Bangkok partner hotel'],
                ['icon' => 'event',          'title' => 'VIP Event Invite',      'desc' => 'Access to Thailand 100 exclusive events'],
                ['icon' => 'storefront',     'title' => 'Product Seeding',       'desc' => 'Free new products to review monthly'],
            ],
        ],
        [
            'name'    => 'Gold Ambassador',
            'icon'    => 'workspace_premium',
            'color'   => '#705d00',
            'bg'      => 'bg-[#fff9c4]',
            'min'     => '100K+ views',
            'rewards' => [
                ['icon' => 'all_inclusive',  'title' => 'All Silver Rewards',    'desc' => 'Plus everything from Silver tier'],
                ['icon' => 'flight',         'title' => 'Round-Trip Flight',     'desc' => 'Annual Bangkok round-trip flight voucher'],
                ['icon' => 'hotel',          'title' => '3-Night Luxury Stay',   'desc' => '5-star Bangkok hotel accommodation'],
                ['icon' => 'stars',          'title' => 'Hall of Fame Entry',    'desc' => 'Permanent gold verification + HoF listing'],
            ],
        ],
    ];
    foreach ($rewardTiers as $tier):
    ?>
    <section class="px-container-margin mb-6">
        <div class="<?= $tier['bg'] ?> rounded-2xl overflow-hidden border border-outline-variant">
            <div class="flex items-center gap-3 p-4 border-b border-outline-variant">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:<?= $tier['color'] ?>;">
                    <span class="material-symbols-outlined text-white" style="font-variation-settings:'FILL' 1;"><?= $tier['icon'] ?></span>
                </div>
                <div>
                    <p class="font-black text-on-surface text-sm"><?= $tier['name'] ?></p>
                    <p class="text-on-surface-variant text-xs">Requires <?= $tier['min'] ?></p>
                </div>
            </div>
            <div class="p-4 space-y-3">
                <?php foreach ($tier['rewards'] as $r): ?>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-lg bg-white/70 flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-sm" style="color:<?= $tier['color'] ?>; font-variation-settings:'FILL' 1;"><?= $r['icon'] ?></span>
                    </div>
                    <div>
                        <p class="font-bold text-on-surface text-sm"><?= $r['title'] ?></p>
                        <p class="text-on-surface-variant text-xs"><?= $r['desc'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endforeach; ?>

    <!-- ── HOW TO REDEEM ────────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="font-bold text-on-surface text-sm mb-3">How to Redeem</h2>
        <div class="bg-surface-container-low rounded-2xl p-4 space-y-3 border border-outline-variant">
            <?php
            $steps = [
                '01' => 'Achieve your tier by accumulating video views.',
                '02' => 'Wait for Thailand 100 to verify your milestone (weekly review).',
                '03' => 'Receive your reward directly via email / LINE message.',
            ];
            foreach ($steps as $num => $text):
            ?>
            <div class="flex items-start gap-3">
                <span class="gold-shimmer text-on-secondary-fixed text-[10px] font-black w-6 h-6 rounded-full flex items-center justify-center flex-shrink-0"><?= $num ?></span>
                <p class="text-on-surface text-sm"><?= $text ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── CTA ──────────────────────────────────────────────── -->
    <section class="px-container-margin text-center mb-4">
        <a href="apply.php"
           class="inline-flex items-center gap-2 bg-primary text-on-primary font-black px-8 py-3 rounded-full shadow-lg active:scale-95 transition-transform"
           data-track="click_apply_rewards_cta">
            <span class="material-symbols-outlined">add_a_photo</span>
            START EARNING NOW
        </a>
        <p class="text-on-surface-variant text-xs mt-3">Terms & conditions apply. Rewards subject to availability.</p>
    </section>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>

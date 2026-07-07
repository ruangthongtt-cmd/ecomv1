<?php
require_once __DIR__ . '/includes/bootstrap.php';

$activePage        = 'howto';
$pageTitle         = 'How to Play | Philippines Ambassador Program | Thailand 100';
$pageDescription   = 'Learn how to join the ChangSiam 100 Baht Shop Philippines Ambassador Program — apply, create content, climb the leaderboard, and earn rewards.';
$analyticsPageType = 'campaign_howto';
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="bg-background text-on-background overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── HERO ─────────────────────────────────────────────── -->
    <section class="bg-primary text-on-primary px-container-margin pt-8 pb-10 relative overflow-hidden hero-pattern">
        <div class="absolute top-0 right-0 w-40 h-40 rounded-full bg-white/5"></div>
        <a href="index.php" class="inline-flex items-center gap-1 text-on-primary/70 hover:text-on-primary text-sm mb-4 transition-colors relative z-10">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            Back to Home
        </a>
        <div class="inline-flex items-center gap-1 gold-shimmer text-on-secondary-fixed text-xs font-bold px-3 py-1 rounded-full mb-4 relative z-10">
            <span class="material-symbols-outlined text-sm" style="font-variation-settings:'FILL' 1;">help</span>
            GUIDE
        </div>
        <h1 class="text-display-lg font-black text-on-primary leading-tight mb-2 relative z-10">
            HOW TO<br>PLAY
        </h1>
        <p class="text-on-primary/80 text-sm max-w-sm relative z-10">
            Everything you need to join the Philippines Ambassador Program, create content, and earn exclusive rewards.
        </p>
    </section>

    <!-- ── WHAT IS THIS ─────────────────────────────────────── -->
    <section class="px-container-margin -mt-4 mb-section-gap relative z-10">
        <div class="bg-surface rounded-2xl shadow-lg border border-outline-variant p-5">
            <h2 class="font-black text-on-surface text-sm mb-2">What is this program?</h2>
            <p class="text-on-surface-variant text-sm leading-relaxed">
                The <strong class="text-on-surface">ChangSiam 100 Baht Shop Thailand Program</strong> invites Filipino creators to shop at Thailand 100 Baht Shop, film their hauls, and share videos on TikTok or Instagram. Collect views, climb the weekly leaderboard, unlock badges, and earn real rewards — from gift packs to flight vouchers.
            </p>
        </div>
    </section>

    <!-- ── HOW TO JOIN ──────────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="text-headline-sm font-bold text-on-surface mb-4">How to Join</h2>
        <div class="space-y-3">
            <?php
            $joinSteps = [
                ['num' => '1', 'icon' => 'edit_note',     'title' => 'Submit Your Application',  'desc' => 'Go to Apply Now and fill in your TikTok handle, name, city, phone, and email. Tell us why you want to join!'],
                ['num' => '2', 'icon' => 'hourglass_top', 'title' => 'Wait for Review',          'desc' => 'Our team reviews applications within 3–5 business days. You will be notified once your status is updated.'],
                ['num' => '3', 'icon' => 'verified',      'title' => 'Get Approved',             'desc' => 'Once approved, you become an official Ambassador and appear on the leaderboard when your profile is set up.'],
            ];
            foreach ($joinSteps as $s):
            ?>
            <div class="bg-surface-container-low rounded-2xl p-4 flex items-start gap-4 border border-outline-variant ph-card">
                <div class="gold-shimmer w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-on-secondary-fixed text-lg"><?= $s['icon'] ?></span>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-primary mb-0.5">STEP <?= $s['num'] ?></p>
                    <p class="font-bold text-on-surface text-sm mb-1"><?= $s['title'] ?></p>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= $s['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <a href="apply.php" class="mt-4 flex items-center justify-center gap-2 gold-shimmer text-on-secondary-fixed font-black py-3.5 rounded-2xl text-sm active:scale-95 transition-transform shadow-lg"
           data-track="click_apply_howto">
            APPLY NOW ✨
        </a>
    </section>

    <!-- ── HOW TO PLAY ──────────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="text-headline-sm font-bold text-on-surface mb-4">How to Play (After Approval)</h2>
        <div class="space-y-3">
            <?php
            $playSteps = [
                ['num' => '01', 'icon' => 'videocam',         'title' => 'Shoot Your Haul',   'desc' => 'Film yourself shopping at Thailand 100 Baht Shop. Show products, prices, and your genuine experience.'],
                ['num' => '02', 'icon' => 'upload',            'title' => 'Share Your Video',  'desc' => 'Post on TikTok or Instagram with hashtag #Thailand100Haul and tag @Thailand100BahtShop so we can find your content.'],
                ['num' => '03', 'icon' => 'workspace_premium', 'title' => 'Earn Rewards',      'desc' => 'Accumulate video views to climb the ranking, earn Bronze / Silver / Gold badges, and unlock exclusive prizes.'],
            ];
            foreach ($playSteps as $s):
            ?>
            <div class="bg-surface-container-low rounded-2xl p-4 flex items-start gap-4 border border-outline-variant ph-card">
                <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-primary text-lg"><?= $s['icon'] ?></span>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-primary mb-0.5"><?= $s['num'] ?></p>
                    <p class="font-bold text-on-surface text-sm mb-1"><?= $s['title'] ?></p>
                    <p class="text-xs text-on-surface-variant leading-relaxed"><?= $s['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── RANKING & BADGES ─────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="text-headline-sm font-bold text-on-surface mb-4">Ranking &amp; Badges</h2>
        <div class="bg-surface rounded-2xl border border-outline-variant overflow-hidden">
            <div class="p-4 border-b border-outline-variant">
                <p class="text-on-surface-variant text-sm leading-relaxed">
                    The <strong class="text-on-surface">Leaderboard</strong> ranks ambassadors by weekly video views. Top creators appear on the podium. Rankings are updated every week.
                </p>
                <a href="ranking.php" class="inline-block mt-3 text-primary text-xs font-bold" data-track="click_ranking_howto">VIEW LEADERBOARD →</a>
            </div>
            <div class="p-4 space-y-3">
                <p class="text-xs font-bold text-on-surface-variant tracking-widest">AMBASSADOR TIERS</p>
                <?php
                $tiers = [
                    ['label' => 'Bronze', 'min' => '0 views',      'color' => 'bg-[#CD7F32]', 'text' => 'text-white'],
                    ['label' => 'Silver', 'min' => '50,000 views', 'color' => 'bg-surface-variant', 'text' => 'text-on-surface'],
                    ['label' => 'Gold',   'min' => '100,000+ views','color' => 'gold-shimmer', 'text' => 'text-on-secondary-fixed'],
                ];
                foreach ($tiers as $t):
                ?>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full <?= $t['color'] ?> flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined <?= $t['text'] ?> text-sm" style="font-variation-settings:'FILL' 1;">workspace_premium</span>
                    </div>
                    <div>
                        <p class="font-bold text-on-surface text-sm"><?= $t['label'] ?> Ambassador</p>
                        <p class="text-on-surface-variant text-xs"><?= $t['min'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="p-4 bg-surface-container-low border-t border-outline-variant">
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    <strong class="text-on-surface">Hall of Fame</strong> celebrates legendary creators with extraordinary lifetime reach.
                    <a href="hall-of-fame.php" class="text-primary font-bold ml-1">See Hall of Fame →</a>
                </p>
            </div>
        </div>
    </section>

    <!-- ── REWARDS SUMMARY ──────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="text-headline-sm font-bold text-on-surface mb-4">Rewards by Tier</h2>
        <div class="space-y-3">
            <?php
            $rewardSummary = [
                ['tier' => 'Bronze', 'bg' => 'bg-[#fbe9e7]', 'items' => 'Ambassador Badge · Welcome Gift Pack · 10% Shop Discount · Featured in Stories'],
                ['tier' => 'Silver', 'bg' => 'bg-[#e3f2fd]', 'items' => 'All Bronze rewards · Hotel Night Voucher · VIP Event Invite · Monthly Product Seeding'],
                ['tier' => 'Gold',   'bg' => 'bg-[#fff9c4]', 'items' => 'All Silver rewards · Round-Trip Flight · 3-Night Luxury Stay · Hall of Fame Entry'],
            ];
            foreach ($rewardSummary as $r):
            ?>
            <div class="<?= $r['bg'] ?> rounded-2xl p-4 border border-outline-variant">
                <p class="font-black text-on-surface text-sm mb-1"><?= $r['tier'] ?> Ambassador</p>
                <p class="text-on-surface-variant text-xs leading-relaxed"><?= $r['items'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <a href="rewards.php" class="inline-block mt-3 text-primary text-xs font-bold" data-track="click_rewards_howto">SEE FULL REWARDS LIST →</a>
    </section>

    <!-- ── PASSPORT ─────────────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <div class="bg-primary text-on-primary rounded-2xl p-5 relative overflow-hidden">
            <div class="absolute bottom-0 right-0 w-32 h-32 rounded-full bg-white/5"></div>
            <h2 class="font-black text-sm mb-2 relative z-10">🗺️ Ambassador Passport</h2>
            <p class="text-on-primary/80 text-sm leading-relaxed relative z-10">
                Each creator has a digital passport on their profile page. Visit and film content at different Thailand 100 locations — such as Pratunam, Chatuchak, Pattaya, and Chiang Mai — to unlock location stamps and show your Thailand journey.
            </p>
        </div>
    </section>

    <!-- ── HOW TO REDEEM ────────────────────────────────────── -->
    <section class="px-container-margin mb-section-gap">
        <h2 class="font-bold text-on-surface text-sm mb-3">How to Redeem Rewards</h2>
        <div class="bg-surface-container-low rounded-2xl p-4 space-y-3 border border-outline-variant">
            <?php
            $redeem = [
                '01' => 'Reach the required views for your tier.',
                '02' => 'Wait for Thailand 100 to verify your milestone during the weekly review.',
                '03' => 'Receive your reward via email or LINE message.',
            ];
            foreach ($redeem as $num => $text):
            ?>
            <div class="flex items-start gap-3">
                <span class="gold-shimmer text-on-secondary-fixed text-[10px] font-black w-6 h-6 rounded-full flex items-center justify-center flex-shrink-0"><?= $num ?></span>
                <p class="text-on-surface text-sm leading-relaxed"><?= $text ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── CTA ──────────────────────────────────────────────── -->
    <section class="px-container-margin text-center mb-4">
        <p class="text-on-surface-variant text-xs mb-4">Ready to start your ambassador journey?</p>
        <a href="apply.php"
           class="inline-flex items-center gap-2 bg-primary text-on-primary font-black px-8 py-3 rounded-full shadow-lg active:scale-95 transition-transform"
           data-track="click_apply_howto_bottom">
            <span class="material-symbols-outlined">add_a_photo</span>
            APPLY NOW
        </a>
    </section>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>

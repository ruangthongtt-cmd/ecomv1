<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/review_campaign_helpers.php';

$lang = rc_lang();

// ── Resolve campaign & staff from URL ──────────────────────────────────────
$campaignSlug = trim($_GET['c'] ?? '');
$staffCode    = trim($_GET['staff'] ?? '');

$campaign = $campaignSlug !== '' ? rc_get_active_campaign($campaignSlug) : null;

if (!$campaign) {
    // Show a friendly "not found or expired" screen
    $siteName = storefront_display_site_name();
    $logoSrc  = storefront_logo_url();
    require __DIR__ . '/_error.php';
    exit;
}

$campaignId = (int) $campaign['id'];
$staff      = $staffCode !== '' ? rc_get_staff_by_code($campaignId, $staffCode) : null;

// Resolve branches list
$branches = function_exists('getActiveStoreLocations') ? getActiveStoreLocations(null) : [];

// Resolve feedback tags
$feedbackTags = rc_get_feedback_tags($campaignId);

// Localised strings helper
function w(string $key, string $lang): string {
    static $strings = null;
    if ($strings === null) {
        $strings = [
            'title'             => ['en' => 'Leave a Google Review & Get a Free Gift!', 'th' => 'รีวิว Google Map รับของรางวัลฟรี!', 'cn' => '留下评价，免费获得礼品！'],
            'cta_tag'           => ['en' => 'Google Review', 'th' => 'Google Review', 'cn' => 'Google Review'],
            'cta_line1'         => ['en' => 'Review us,', 'th' => 'Review us,', 'cn' => 'Review us,'],
            'cta_line2'         => ['en' => 'Get a FREE gift!', 'th' => 'Get a FREE gift!', 'cn' => 'Get a FREE gift!'],
            'cta_sub'           => ['en' => '2 min · Show code at counter', 'th' => '2 min · Show code at counter', 'cn' => '2 min · Show code at counter'],
            'step_branch'       => ['en' => 'Which branch did you visit today?', 'th' => 'คุณมาที่สาขาไหน?', 'cn' => '您去了哪个门店？'],
            'step_branch_hint'  => ['en' => 'Please select the 100 Baht Shop branch you shopped at. We will show you a ready-to-paste Google review with local keywords.', 'th' => 'เลือกสาขาที่คุณมา — ระบบจะสร้างข้อความรีวิวให้คัดลอกได้ทันที', 'cn' => '请选择您到访的门店'],
            'step_branch_photo' => ['en' => 'Your selected branch', 'th' => 'สาขาที่เลือก', 'cn' => '所选门店'],
            'step_feedback'     => ['en' => 'What did you love most?', 'th' => 'คุณชอบอะไรบ้าง?', 'cn' => '您觉得哪里好？'],
            'step_feedback_hint'=> ['en' => 'Tap one or more — we will craft a natural English review with SEO & location keywords for Google Maps.', 'th' => 'เลือกได้หลายข้อ', 'cn' => '可多选'],
            'step_questions'     => ['en' => 'A few quick questions', 'th' => 'ขอถามสั้นๆ เพิ่มเติม', 'cn' => '几个简单问题'],
            'step_questions_hint'=> ['en' => 'This helps us understand which branches and countries are responding to this campaign.', 'th' => 'ช่วยให้เรารู้ว่าสาขาและลูกค้ากลุ่มไหนตอบรับ campaign นี้', 'cn' => '帮助我们了解活动效果'],
            'step_review_text'  => ['en' => 'Your Google review is ready!', 'th' => 'ข้อความรีวิวพร้อมแล้ว!', 'cn' => '您的评价已准备好！'],
            'step_review_hint'  => ['en' => 'Copy this text, paste it on Google Maps, pick your stars, and post your review.', 'th' => 'คัดลอกแล้วไปวางใน Google Maps', 'cn' => '复制后粘贴到Google地图'],
            'step_go_maps'      => ['en' => 'Paste & Rate on Google Maps', 'th' => 'วาง & ให้ดาวบน Google Maps', 'cn' => '粘贴并在Google地图上评分'],
            'step_claim'        => ['en' => 'Claim your free gift!', 'th' => 'รับของรางวัลฟรีของคุณ!', 'cn' => '领取您的免费礼品！'],
            'next'              => ['en' => 'Next', 'th' => 'ต่อไป', 'cn' => '下一步'],
            'back'              => ['en' => 'Back', 'th' => 'ย้อนกลับ', 'cn' => '返回'],
            'select_branch'     => ['en' => 'Select branch...', 'th' => 'เลือกสาขา...', 'cn' => '选择门店...'],
            'select_least_one'  => ['en' => 'Please select at least one.', 'th' => 'กรุณาเลือกอย่างน้อย 1 ข้อ', 'cn' => '请至少选择一项'],
            'copy_text'         => ['en' => 'Copy review text', 'th' => 'คัดลอกข้อความ', 'cn' => '复制评价文字'],
            'copied'            => ['en' => 'Copied!', 'th' => 'คัดลอกแล้ว!', 'cn' => '已复制！'],
            'open_maps'         => ['en' => 'Open Google Maps Review', 'th' => 'เปิด Google Maps เพื่อรีวิว', 'cn' => '打开Google地图评价'],
            'i_posted'          => ['en' => "I've posted my review!", 'th' => 'โพสต์รีวิวแล้ว!', 'cn' => '我已发布评价！'],
            'rate_experience'   => ['en' => 'Rate your experience', 'th' => 'ให้คะแนนประสบการณ์ของคุณ', 'cn' => '给您的体验评分'],
            'get_code'          => ['en' => 'Get my Claim Code', 'th' => 'รับ Claim Code', 'cn' => '获取领取码'],
            'your_code'         => ['en' => 'Your Claim Code', 'th' => 'Claim Code ของคุณ', 'cn' => '您的领取码'],
            'show_counter'      => ['en' => 'Show this code to staff at the counter to receive your gift.', 'th' => 'แสดงโค้ดนี้ให้พนักงานที่เคาน์เตอร์เพื่อรับของรางวัล', 'cn' => '向柜台工作人员出示此码以领取礼品。'],
            'expires'           => ['en' => 'Valid for', 'th' => 'ใช้ได้ภายใน', 'cn' => '有效期'],
            'hours'             => ['en' => 'hours', 'th' => 'ชั่วโมง', 'cn' => '小时'],
            'paste_hint'        => ['en' => 'Paste the review text into Google Maps, choose your stars, and tap Post.', 'th' => 'วางข้อความในช่องรีวิว Google Maps เลือกดาว แล้วกด โพสต์', 'cn' => '将评价文字粘贴到Google地图，选择星级，然后点击发布。'],
            'return_hint'       => ['en' => "After posting, come back here and tap \"I've posted my review!\"", 'th' => 'หลังโพสต์ กลับมาที่นี่แล้วกด "โพสต์รีวิวแล้ว!"', 'cn' => '发布后，返回此处并点击"我已发布评价！"'],
            'gift_claim_hint'   => ['en' => 'Code valid for {ttl} hours. Show to counter staff.', 'th' => 'โค้ดใช้ได้ {ttl} ชั่วโมง แสดงให้พนักงานเคาน์เตอร์', 'cn' => '代码有效期{ttl}小时，向柜台工作人员出示。'],
            'error_claim'       => ['en' => 'Could not generate code. Please try again.', 'th' => 'ไม่สามารถสร้างโค้ดได้ กรุณาลองใหม่', 'cn' => '无法生成代码，请重试。'],
            'powered_by'        => ['en' => 'Powered by', 'th' => 'บริการโดย', 'cn' => '由...提供服务'],
            'swal_congrats'     => ['en' => 'Congratulations!', 'th' => 'ยินดีด้วย!', 'cn' => '恭喜！'],
            'swal_thanks'       => ['en' => 'Thank you for your Google review!', 'th' => 'ขอบคุณที่รีวิวให้เรา!', 'cn' => '感谢您的评价！'],
            'swal_show_code'    => ['en' => 'Show this code to staff at the counter to claim your free gift.', 'th' => 'แสดงโค้ดนี้ให้พนักงานที่เคาน์เตอร์', 'cn' => '向柜台工作人员出示此码'],
            'swal_got_it'       => ['en' => 'Got it!', 'th' => 'เข้าใจแล้ว!', 'cn' => '知道了！'],
            'swal_oops'         => ['en' => 'Oops…', 'th' => 'อุ๊ปส์…', 'cn' => '哎呀…'],
            'optional_contact'   => ['en' => 'Optional contact', 'th' => 'ข้อมูลติดต่อ (ไม่บังคับ)', 'cn' => '联系方式（选填）'],
            'optional_contact_hint' => ['en' => 'Optional, used only for this campaign or reward follow-up.', 'th' => 'ไม่บังคับ ใช้เฉพาะติดตามกิจกรรมหรือของรางวัลนี้', 'cn' => '选填，仅用于本活动或礼品跟进'],
        ];
    }
    return $strings[$key][$lang] ?? $strings[$key]['en'] ?? $key;
}

$siteName    = storefront_display_site_name();
$logoSrc     = storefront_logo_url();
$redBagSrc   = storefront_asset_src('assets/images/review-red-bag.png');
$campaignName = rc_campaign_name($campaign, 'en') ?: rc_campaign_name($campaign, $lang);
$giftLabel   = rc_gift_label($campaign, 'en') ?: rc_gift_label($campaign, $lang);
$ttlHours    = (int) $campaign['claim_code_ttl_hours'];
$customerQuestionsEnabled = (int)($campaign['customer_questions_enabled'] ?? 1) === 1;
$dataCaptureMode = (string)($campaign['data_capture_mode'] ?? 'both');
$showOptionalContact = in_array($dataCaptureMode, ['optional_contact', 'both'], true);

$defaultBranchId = $staff ? (int)($staff['store_location_id'] ?? 0) : 0;

// Precompute branch image + geo for default selection
$defaultBranchImage = '';
$defaultBranchGeo   = '';
if ($defaultBranchId > 0) {
    foreach ($branches as $b) {
        if ((int) $b['id'] === $defaultBranchId) {
            $img = trim((string) ($b['featured_image'] ?? ''));
            if ($img !== '') {
                $defaultBranchImage = storefront_asset_src($img);
            }
            $defaultBranchGeo = rc_branch_geo_phrase($b, 'en');
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<title><?= e($campaignName) ?> | <?= e($siteName) ?></title>
<meta name="robots" content="noindex">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { theme: { extend: { colors: { brand: { 500:'#ef4444', 600:'#E30613', 700:'#C8102E' } } } } }</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<style>
  body { font-family: system-ui, -apple-system, sans-serif; overflow-x: hidden; }
  .chip-btn { transition: border-color .18s, color .18s; }
  .chip-btn.selected { background: #E30613; color: white; border-color: #E30613; }
  .star-btn { font-size: 2rem; cursor: pointer; color: #d1d5db; transition: color .15s; }
  .star-btn.active { color: #f59e0b; }
  .step { display: none; opacity: 0; }
  .step.active { display: block; opacity: 1; }
  /* Floating bg blobs */
  .bg-blob { position: fixed; border-radius: 50%; filter: blur(60px); pointer-events: none; z-index: 0; opacity: 0.35; }
  .page-wrap { position: relative; z-index: 1; }
  /* SweetAlert cute theme */
  .swal-cute { border-radius: 1.5rem !important; padding: 1.5rem !important; }
  .swal-cute .swal2-title { font-size: 1.5rem !important; color: #111 !important; }
  .claim-code-swal {
    font-family: ui-monospace, monospace;
    font-size: 2.25rem;
    font-weight: 900;
    letter-spacing: 0.25em;
    color: #E30613;
    background: linear-gradient(135deg, #fef2f2, #fff7ed);
    border: 2px dashed #fecaca;
    border-radius: 1rem;
    padding: 1rem 0.5rem;
    margin: 0.5rem 0;
  }
  .swal-gift-icon { font-size: 4rem; line-height: 1; margin-bottom: 0.5rem; }
  /* CTA hook text effects */
  .cta-gradient {
    background: linear-gradient(120deg, #C8102E 0%, #E30613 25%, #f59e0b 50%, #E30613 75%, #C8102E 100%);
    background-size: 220% auto;
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    animation: cta-shimmer 4s linear infinite;
  }
  @keyframes cta-shimmer {
    0% { background-position: 0% center; }
    100% { background-position: 220% center; }
  }
  .cta-tag {
    letter-spacing: 0.22em;
    text-shadow: 0 1px 0 rgba(255,255,255,0.8);
  }
  .cta-sub-pill {
    box-shadow: 0 4px 14px rgba(245, 158, 11, 0.15);
  }
  .hero-red-bag-wrap {
    border-radius: 0.75rem;
    overflow: hidden;
    transform-origin: 50% 0%;
    will-change: transform;
    display: inline-block;
  }
  .hero-red-bag {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .hero-logo-wrap {
    min-height: 7rem;
  }
</style>
</head>
<body class="bg-gradient-to-b from-rose-50 via-white to-amber-50/60 min-h-screen">

<!-- Animated background blobs -->
<div class="bg-blob w-64 h-64 bg-rose-300 top-[-4rem] left-[-5rem]" id="blob1"></div>
<div class="bg-blob w-72 h-72 bg-amber-200 bottom-[10%] right-[-6rem]" id="blob2"></div>
<div class="bg-blob w-48 h-48 bg-sky-200 top-[40%] left-[-3rem]" id="blob3"></div>

<div class="max-w-md mx-auto px-4 pt-8 pb-16 page-wrap">
  <!-- Header -->
  <header class="text-center mb-7" id="page-header">
    <div class="inline-block p-[3px] rounded-full bg-gradient-to-tr from-brand-600 via-amber-400 to-rose-400 shadow-xl mb-3 hero-logo">
      <div class="w-36 h-36 rounded-full bg-white p-2.5">
        <img src="<?= e($logoSrc) ?>" alt="" class="w-full h-full rounded-full object-contain">
      </div>
    </div>
    <div class="hero-title space-y-1 mb-1">
      <p class="text-[11px] font-bold text-gray-400 uppercase cta-tag hero-cta-tag"><?= e(w('cta_tag', $lang)) ?></p>
      <h1 class="text-[1.65rem] sm:text-3xl font-black leading-tight tracking-tight">
        <span class="hero-cta-line1 block text-gray-900"><?= e(w('cta_line1', $lang)) ?></span>
        <span class="inline-flex items-center justify-center gap-3">
          <span class="hero-cta-line2 cta-gradient font-black"><?= e(w('cta_line2', $lang)) ?></span>
          <span class="hero-red-bag-wrap inline-block w-[5.5rem] sm:w-[6rem] shrink-0 pointer-events-none select-none" id="hero-red-bag">
            <img src="<?= e($redBagSrc) ?>" alt="" class="hero-red-bag" width="96" height="96">
          </span>
        </span>
      </h1>
    </div>
    <p class="mt-3 text-xs font-semibold text-amber-900 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 rounded-full px-4 py-2 inline-flex items-center gap-1.5 cta-sub-pill hero-gift">
      <img src="<?= e($redBagSrc) ?>" alt="" class="w-5 h-5 object-contain shrink-0 hero-red-bag-mini" width="20" height="20">
      <span><?= e(w('cta_sub', $lang)) ?></span>
    </p>
  </header>

  <!-- Progress dots -->
  <div id="progress-dots" class="flex justify-center gap-2 mb-7">
    <?php for ($i = 0; $i < ($customerQuestionsEnabled ? 6 : 5); $i++): ?>
    <div class="progress-dot w-2 h-2 rounded-full <?= $i === 0 ? 'bg-brand-600' : 'bg-gray-200' ?> transition-colors"></div>
    <?php endfor; ?>
  </div>

  <!-- ── STEP 1: Select Branch ─────────────────────────────────────────── -->
  <div class="step active" id="step-branch">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 step-card">
      <h2 class="font-bold text-gray-800 text-base mb-2">
        <i class="fas fa-map-marker-alt text-brand-600 mr-2"></i><?= e(w('step_branch', $lang)) ?>
      </h2>
      <p class="text-sm text-gray-500 mb-4 leading-relaxed"><?= e(w('step_branch_hint', $lang)) ?></p>

      <!-- Branch photo preview -->
      <div id="branch-photo-wrap" class="mb-4 <?= $defaultBranchImage ? '' : 'hidden' ?>">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-2"><?= e(w('step_branch_photo', $lang)) ?></p>
        <div class="rounded-xl overflow-hidden border border-gray-100 shadow-sm bg-gray-50">
          <img id="branch-photo" src="<?= e($defaultBranchImage) ?>" alt="" class="w-full h-40 sm:h-48 object-cover">
        </div>
        <p id="branch-geo-label" class="text-xs text-gray-500 mt-2 flex items-center gap-1.5">
          <i class="fas fa-location-dot text-brand-500"></i>
          <span><?= e($defaultBranchGeo) ?></span>
        </p>
      </div>

      <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Branch location</label>
      <select id="branch-select" class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-300">
        <option value=""><?= e(w('select_branch', $lang)) ?></option>
        <?php foreach ($branches as $b):
          $bName = !empty($b['name_en']) ? $b['name_en'] : ($b['name_' . $lang] ?: $b['name_th']);
          $bAddr = !empty($b['address_en']) ? $b['address_en'] : ($b['address_' . $lang] ?? $b['address_th'] ?? '');
          $bGeo  = rc_branch_geo_phrase($b, 'en');
          $bImg  = trim((string) ($b['featured_image'] ?? ''));
          $bImgUrl = $bImg !== '' ? storefront_asset_src($bImg) : '';
          $sel   = ($defaultBranchId > 0 && $b['id'] == $defaultBranchId) ? 'selected' : '';
        ?>
        <option value="<?= (int)$b['id'] ?>"
            data-name="<?= e($bName) ?>"
            data-review-url="<?= e($b['google_review_url'] ?? '') ?>"
            data-lat="<?= e($b['latitude'] ?? 0) ?>"
            data-lng="<?= e($b['longitude'] ?? 0) ?>"
            data-addr="<?= e($bAddr) ?>"
            data-geo="<?= e($bGeo) ?>"
            data-image="<?= e($bImgUrl) ?>"
            <?= $sel ?>><?= e($bName) ?><?= $bGeo ? ' — ' . e($bGeo) : '' ?></option>
        <?php endforeach; ?>
      </select>
      <button onclick="goNext('step-branch', 'step-feedback')" class="btn-next mt-5 w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-red-200">
        <?= e(w('next', $lang)) ?> <i class="fas fa-arrow-right ml-1"></i>
      </button>
    </div>
  </div>

  <!-- ── STEP 2: Feedback Tags ─────────────────────────────────────────── -->
  <div class="step" id="step-feedback">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 step-card">
      <button onclick="goBack('step-feedback', 'step-branch')" class="text-gray-400 hover:text-gray-600 mb-4 flex items-center gap-1.5 text-sm">
        <i class="fas fa-arrow-left"></i> <?= e(w('back', $lang)) ?>
      </button>
      <h2 class="font-bold text-gray-800 text-base mb-2">
        <i class="fas fa-thumbs-up text-amber-500 mr-2"></i><?= e(w('step_feedback', $lang)) ?>
      </h2>
      <p class="text-sm text-gray-500 mb-4 leading-relaxed"><?= e(w('step_feedback_hint', $lang)) ?></p>
      <div class="flex flex-wrap gap-2.5" id="feedback-chips">
        <?php foreach ($feedbackTags as $tag): ?>
        <button type="button"
            class="chip-btn border-2 border-gray-200 text-gray-700 px-4 py-2 rounded-full text-sm font-medium"
            data-tag-key="<?= e($tag['tag_key']) ?>"
            data-label="<?= e($tag['label_en'] ?: $tag['label_' . $lang] ?: $tag['label_en']) ?>"
            data-template="<?= e($tag['template_en'] ?: $tag['template_' . $lang] ?: $tag['template_en']) ?>"
            onclick="toggleChip(this)">
          <?= e($tag['label_en'] ?: $tag['label_' . $lang] ?: $tag['label_en']) ?>
        </button>
        <?php endforeach; ?>
      </div>
      <button onclick="goNext('step-feedback', <?= $customerQuestionsEnabled ? "'step-questions'" : "'step-review'" ?>)" class="btn-next mt-6 w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-red-200">
        <?= e(w('next', $lang)) ?> <i class="fas fa-arrow-right ml-1"></i>
      </button>
    </div>
  </div>

  <?php if ($customerQuestionsEnabled): ?>
  <!-- ── STEP 3: Quick customer questions ───────────────────────────────── -->
  <div class="step" id="step-questions">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 step-card">
      <button onclick="goBack('step-questions', 'step-feedback')" class="text-gray-400 hover:text-gray-600 mb-4 flex items-center gap-1.5 text-sm">
        <i class="fas fa-arrow-left"></i> <?= e(w('back', $lang)) ?>
      </button>
      <h2 class="font-bold text-gray-800 text-base mb-2">
        <i class="fas fa-chart-simple text-sky-500 mr-2"></i><?= e(w('step_questions', $lang)) ?>
      </h2>
      <p class="text-sm text-gray-500 mb-4 leading-relaxed"><?= e(w('step_questions_hint', $lang)) ?></p>

      <div class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Where are you from?</label>
          <select id="customer-country" class="quick-field w-full border border-gray-200 rounded-xl px-4 py-3 text-sm">
            <option value="">Select country...</option>
            <?php foreach (['Philippines','China','Thailand','Europe','Korea','Japan','Indonesia','Malaysia','Taiwan','India','Hong Kong','Spain','Vietnam','USA','Myanmar','Other'] as $country): ?>
            <option value="<?= e($country) ?>"><?= e($country) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">How many times have you visited Thailand?</label>
          <div class="quick-chip-group grid grid-cols-2 gap-2" data-target="thailand_visit_count">
            <?php foreach (['First time','2-3 times','4+ times','I live in Thailand'] as $opt): ?>
            <button type="button" class="chip-btn quick-chip border-2 border-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs font-medium" data-value="<?= e($opt) ?>"><?= e($opt) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">How many times have you visited 100 Baht Shop?</label>
          <div class="quick-chip-group grid grid-cols-3 gap-2" data-target="shop_visit_count">
            <?php foreach (['First time','2-3 times','Regular customer'] as $opt): ?>
            <button type="button" class="chip-btn quick-chip border-2 border-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs font-medium" data-value="<?= e($opt) ?>"><?= e($opt) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">How did you find us?</label>
          <div class="quick-chip-group flex flex-wrap gap-2" data-target="discovery_source">
            <?php foreach (['Walk-in','TikTok','Facebook','Google Maps','Friend','Tour guide','Staff invited me'] as $opt): ?>
            <button type="button" class="chip-btn quick-chip border-2 border-gray-200 text-gray-700 px-3 py-2 rounded-full text-xs font-medium" data-value="<?= e($opt) ?>"><?= e($opt) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Who are you shopping for today?</label>
          <div class="quick-chip-group flex flex-wrap gap-2" data-target="shopping_for">
            <?php foreach (['Myself','Family','Friends','Souvenirs','Resale / Wholesale'] as $opt): ?>
            <button type="button" class="chip-btn quick-chip border-2 border-gray-200 text-gray-700 px-3 py-2 rounded-full text-xs font-medium" data-value="<?= e($opt) ?>"><?= e($opt) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($showOptionalContact): ?>
        <div class="bg-amber-50 border border-amber-100 rounded-xl p-4">
          <h3 class="text-sm font-bold text-gray-800 mb-1"><?= e(w('optional_contact', $lang)) ?></h3>
          <p class="text-xs text-gray-500 mb-3"><?= e(w('optional_contact_hint', $lang)) ?></p>
          <div class="grid gap-2">
            <input id="customer-name" type="text" class="quick-field border border-gray-200 rounded-xl px-3 py-2 text-sm" placeholder="Name (optional)">
            <input id="customer-contact" type="text" class="quick-field border border-gray-200 rounded-xl px-3 py-2 text-sm" placeholder="Phone / LINE / WhatsApp (optional)">
            <input id="customer-email" type="email" class="quick-field border border-gray-200 rounded-xl px-3 py-2 text-sm" placeholder="Email (optional)">
          </div>
        </div>
        <?php endif; ?>
      </div>

      <button onclick="goNext('step-questions', 'step-review')" class="btn-next mt-6 w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-red-200">
        <?= e(w('next', $lang)) ?> <i class="fas fa-arrow-right ml-1"></i>
      </button>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── STEP 4: Review text ───────────────────────────────────────────── -->
  <div class="step" id="step-review">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 step-card">
      <button onclick="goBack('step-review', <?= $customerQuestionsEnabled ? "'step-questions'" : "'step-feedback'" ?>)" class="text-gray-400 hover:text-gray-600 mb-4 flex items-center gap-1.5 text-sm">
        <i class="fas fa-arrow-left"></i> <?= e(w('back', $lang)) ?>
      </button>
      <h2 class="font-bold text-gray-800 text-base mb-2">
        <i class="fas fa-star text-yellow-400 mr-2"></i><?= e(w('step_review_text', $lang)) ?>
      </h2>
      <p class="text-sm text-gray-500 mb-3 leading-relaxed"><?= e(w('step_review_hint', $lang)) ?></p>
      <div id="review-text-loading" class="hidden text-center py-6 text-gray-400 text-sm">
        <i class="fas fa-spinner fa-spin text-brand-600 text-2xl mb-2 block"></i>
        Crafting your review with SEO & location keywords…
      </div>
      <textarea id="review-text-box" rows="6"
        class="w-full border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-700 resize-none focus:outline-none focus:ring-2 focus:ring-brand-300"
        readonly></textarea>
      <button id="copy-btn" onclick="copyReviewText()" class="mt-3 w-full border-2 border-brand-600 text-brand-600 hover:bg-brand-50 font-bold py-3 rounded-2xl text-sm transition active:scale-95">
        <i class="fas fa-copy mr-2"></i><?= e(w('copy_text', $lang)) ?>
      </button>
      <button onclick="goNext('step-review', 'step-maps')" class="mt-3 w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-red-200 active:scale-95">
        <?= e(w('next', $lang)) ?> <i class="fas fa-arrow-right ml-1"></i>
      </button>
    </div>
  </div>

  <!-- ── STEP 4: Open Google Maps ──────────────────────────────────────── -->
  <div class="step" id="step-maps">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 step-card">
      <button onclick="goBack('step-maps', 'step-review')" class="text-gray-400 hover:text-gray-600 mb-4 flex items-center gap-1.5 text-sm">
        <i class="fas fa-arrow-left"></i> <?= e(w('back', $lang)) ?>
      </button>
      <h2 class="font-bold text-gray-800 text-base mb-2">
        <i class="fab fa-google text-blue-500 mr-2"></i><?= e(w('step_go_maps', $lang)) ?>
      </h2>
      <p class="text-sm text-gray-500 mb-4 leading-relaxed"><?= e(w('paste_hint', $lang)) ?></p>
      <a id="open-maps-btn" href="#" target="_blank" rel="noopener noreferrer"
         onclick="trackMapsOpen()"
         class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-2xl text-sm transition shadow-lg shadow-blue-200 active:scale-95 mb-3">
        <i class="fab fa-google mr-2"></i><?= e(w('open_maps', $lang)) ?>
      </a>
      <p class="text-xs text-gray-400 text-center mb-6"><?= e(w('return_hint', $lang)) ?></p>
      <button onclick="goNext('step-maps', 'step-claim')" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-green-200 active:scale-95">
        <i class="fas fa-check mr-2"></i><?= e(w('i_posted', $lang)) ?>
      </button>
    </div>
  </div>

  <!-- ── STEP 5: Claim Gift ────────────────────────────────────────────── -->
  <div class="step" id="step-claim">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 text-center step-card">
      <div id="claim-loading" class="hidden py-8">
        <i class="fas fa-spinner fa-spin text-3xl text-brand-600"></i>
      </div>
    </div>
    <!-- Rating -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mt-4 hidden step-card" id="rating-box">
      <p class="text-sm font-semibold text-gray-700 mb-3 text-center"><?= e(w('rate_experience', $lang)) ?></p>
      <div class="flex justify-center gap-2" id="star-row">
        <?php for ($i = 1; $i <= 5; $i++): ?>
        <button class="star-btn" data-star="<?= $i ?>" onclick="pickStar(<?= $i ?>)">★</button>
        <?php endfor; ?>
      </div>
      <button id="claim-btn" onclick="submitClaim()" class="btn-next mt-5 w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-red-200">
        <i class="fas fa-gift mr-2"></i><?= e(w('get_code', $lang)) ?>
      </button>
    </div>
  </div>

  <footer class="text-center mt-8 text-xs text-gray-400">
    <?= e(w('powered_by', $lang)) ?> <strong><?= e($siteName) ?></strong>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const CAMPAIGN_ID = <?= (int)$campaignId ?>;
const STAFF_CODE  = <?= json_encode($staffCode) ?>;
const CAMPAIGN_SLUG = <?= json_encode($campaignSlug) ?>;
const API_BASE    = <?= json_encode(rtrim(baseUrl(), '/') . '/api/review-campaign') ?>;
const LANG        = <?= json_encode('en') ?>;
const GIFT_LABEL  = <?= json_encode($giftLabel) ?>;
const RED_BAG_SRC = <?= json_encode($redBagSrc) ?>;
const TTL_HOURS   = <?= (int)$ttlHours ?>;
const CUSTOMER_QUESTIONS_ENABLED = <?= $customerQuestionsEnabled ? 'true' : 'false' ?>;
const SHOW_OPTIONAL_CONTACT = <?= $showOptionalContact ? 'true' : 'false' ?>;
const MSG = {
  selectBranch: <?= json_encode('Please select a branch.') ?>,
  selectOne: <?= json_encode(w('select_least_one', $lang)) ?>,
  copied: <?= json_encode(w('copied', $lang)) ?>,
  congrats: <?= json_encode(w('swal_congrats', $lang)) ?>,
  thanks: <?= json_encode(w('swal_thanks', $lang)) ?>,
  showCode: <?= json_encode(w('show_counter', $lang)) ?>,
  gotIt: <?= json_encode('Got it! 🎁') ?>,
  oops: <?= json_encode(w('swal_oops', $lang)) ?>,
  errorClaim: <?= json_encode(w('error_claim', $lang)) ?>,
  expires: <?= json_encode(w('expires', $lang)) ?>,
  hours: <?= json_encode(w('hours', $lang)) ?>,
};

let selectedBranchId = <?= $defaultBranchId ?: 0 ?>;
let selectedBranchName = '';
let selectedBranchReviewUrl = '';
let selectedBranchGeo = <?= json_encode($defaultBranchGeo) ?>;
let selectedTags = [];
let selectedRating = 5;
let sessionToken = null;
let claimGenerated = false;
let stepAnimating = false;
let customerAnswers = {};

// ── Red bag gimmick ───────────────────────────────────────────────────────
function startRedBagIdle() {
  const bag = document.getElementById('hero-red-bag');
  if (!bag) return;
  gsap.to(bag, { y: -6, duration: 2.2, repeat: -1, yoyo: true, ease: 'sine.inOut' });
  gsap.to(bag, { rotation: 12, duration: 2.8, repeat: -1, yoyo: true, ease: 'sine.inOut', transformOrigin: '50% 0%', overwrite: false });
}

function pulseRedBag(extraScale) {
  const bag = document.getElementById('hero-red-bag');
  if (!bag) return;
  gsap.fromTo(bag, { scale: 1 }, {
    scale: extraScale || 1.14,
    rotation: -10,
    duration: 0.28,
    yoyo: true,
    repeat: 1,
    ease: 'back.out(2)',
    transformOrigin: '50% 0%'
  });
}

// ── GSAP: page intro ──────────────────────────────────────────────────────
function playPageIntro() {
  gsap.set('.step:not(.active)', { display: 'none' });
  gsap.set('#step-branch.active', { display: 'block', opacity: 1 });

  const tl = gsap.timeline({
    defaults: { ease: 'power3.out' },
    onComplete: () => {
      gsap.set('#step-branch .step-card', { clearProps: 'opacity,transform' });
      gsap.set('#step-branch .step-card > *', { clearProps: 'opacity,transform,y' });
      gsap.set('.hero-cta-tag, .hero-cta-line1, .hero-cta-line2, .hero-gift', { clearProps: 'opacity,transform,scale,letterSpacing' });
      gsap.to('.hero-cta-line2', { scale: 1.02, duration: 1.4, repeat: -1, yoyo: true, ease: 'sine.inOut', transformOrigin: 'center center' });
      startRedBagIdle();
      initBranchPreview();
    }
  });
  tl.from('.hero-logo', { scale: 0, rotation: -120, duration: 0.7, ease: 'back.out(1.6)' })
    .from('.hero-cta-tag', { y: -12, opacity: 0, letterSpacing: '0.5em', duration: 0.45 }, '-=0.25')
    .from('.hero-cta-line1', { x: -24, opacity: 0, duration: 0.45 }, '-=0.2')
    .from('.hero-cta-line2', { x: 24, opacity: 0, scale: 0.85, duration: 0.55, ease: 'back.out(1.6)' }, '-=0.3')
    .from('#hero-red-bag', { y: -70, opacity: 0, scale: 0.15, rotation: -20, duration: 0.7, ease: 'bounce.out' }, '-=0.4')
    .from('.hero-gift', { y: 14, opacity: 0, scale: 0.92, duration: 0.4, ease: 'back.out(1.4)' }, '-=0.45')
    .from('.progress-dot', { scale: 0, stagger: 0.07, duration: 0.35, ease: 'back.out(2)' }, '-=0.15')
    .from('#step-branch .step-card', { y: 36, opacity: 0, duration: 0.55 }, '-=0.15')
    // Only slide children in — avoid opacity on parent + children (causes invisible button/photo)
    .from('#step-branch .step-card > *', { y: 14, duration: 0.35, stagger: 0.06 }, '-=0.35');

  // Floating blobs
  gsap.to('#blob1', { x: 30, y: 20, duration: 8, repeat: -1, yoyo: true, ease: 'sine.inOut' });
  gsap.to('#blob2', { x: -25, y: -30, duration: 10, repeat: -1, yoyo: true, ease: 'sine.inOut' });
  gsap.to('#blob3', { x: 20, y: -15, duration: 7, repeat: -1, yoyo: true, ease: 'sine.inOut' });
}

// ── GSAP: step content stagger ────────────────────────────────────────────
function animateStepContent(stepEl) {
  if (!stepEl) return;
  const cards = stepEl.querySelectorAll('.step-card');
  gsap.fromTo(cards, { y: 20, opacity: 0 }, {
    y: 0, opacity: 1, duration: 0.4, stagger: 0.1, ease: 'power2.out',
    onComplete: () => gsap.set(cards, { clearProps: 'opacity,transform' })
  });
  const chips = stepEl.querySelectorAll('.chip-btn');
  if (chips.length) {
    gsap.fromTo(chips, { scale: 0.8, opacity: 0 }, {
      scale: 1, opacity: 1, duration: 0.3, stagger: 0.05, ease: 'back.out(1.5)', delay: 0.15,
      onComplete: () => gsap.set(chips, { clearProps: 'opacity,transform' })
    });
  }
}

// ── Session ───────────────────────────────────────────────────────────────
function getCookie(name) {
  const v = document.cookie.split(';').map(s => s.trim());
  for (const s of v) {
    if (s.startsWith(name + '=')) return s.slice(name.length + 1);
  }
  return null;
}

async function initSession() {
  sessionToken = getCookie('rc_session');
  const body = { action: 'scan', campaign_id: CAMPAIGN_ID, staff_code: STAFF_CODE, lang: LANG };
  try {
    const r = await fetch(API_BASE + '/session.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body), credentials: 'same-origin' });
    const d = await r.json();
    if (d.session_token) sessionToken = d.session_token;
  } catch(e) {}
}
initSession();

// ── Branch preview with GSAP ──────────────────────────────────────────────
function initBranchPreview() {
  const sel = document.getElementById('branch-select');
  if (!sel) return;
  if (sel.value) updateBranchPreview(sel.options[sel.selectedIndex], false);
}

function updateBranchPreview(opt, animate = true) {
  const wrap = document.getElementById('branch-photo-wrap');
  const img  = document.getElementById('branch-photo');
  const geoEl = document.getElementById('branch-geo-label');
  if (!opt || !opt.value) {
    gsap.killTweensOf(wrap);
    gsap.to(wrap, { opacity: 0, height: 0, duration: animate ? 0.25 : 0, onComplete: () => wrap.classList.add('hidden') });
    selectedBranchGeo = '';
    return;
  }
  selectedBranchId = parseInt(opt.value, 10) || 0;
  selectedBranchName = opt.dataset.name || '';
  selectedBranchReviewUrl = opt.dataset.reviewUrl || buildFallbackUrl(opt);
  selectedBranchGeo = opt.dataset.geo || '';
  const imageUrl = opt.dataset.image || '';

  gsap.killTweensOf(wrap);
  gsap.killTweensOf(img);
  wrap.classList.remove('hidden');
  gsap.set(wrap, { clearProps: 'height' });
  if (imageUrl) {
    img.src = imageUrl;
    img.alt = selectedBranchName;
    img.classList.remove('hidden');
    gsap.set(img, { clearProps: 'opacity,transform,scale' });
    if (animate) {
      gsap.fromTo(img, { scale: 1.08 }, { scale: 1, duration: 0.5, ease: 'power2.out' });
    }
  } else {
    img.removeAttribute('src');
    img.classList.add('hidden');
  }
  if (geoEl) geoEl.querySelector('span').textContent = selectedBranchGeo || selectedBranchName;
  if (animate) {
    gsap.fromTo(wrap, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.4, ease: 'power2.out' });
  } else {
    gsap.set(wrap, { opacity: 1, y: 0, clearProps: 'transform' });
  }
}

(function() {
  const sel = document.getElementById('branch-select');
  sel.addEventListener('change', () => updateBranchPreview(sel.options[sel.selectedIndex]));
})();

function buildFallbackUrl(opt) {
  const lat = parseFloat(opt.dataset.lat || 0);
  const lng = parseFloat(opt.dataset.lng || 0);
  if (lat && lng) return 'https://www.google.com/maps/search/?api=1&query=' + lat + ',' + lng;
  const addr = opt.dataset.addr || '';
  if (addr) return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(addr);
  return 'https://www.google.com/maps/';
}

// ── Progress dots (GSAP) ─────────────────────────────────────────────────
const stepOrder = CUSTOMER_QUESTIONS_ENABLED
  ? ['step-branch','step-feedback','step-questions','step-review','step-maps','step-claim']
  : ['step-branch','step-feedback','step-review','step-maps','step-claim'];
function updateDots(currentId) {
  const idx = stepOrder.indexOf(currentId);
  document.querySelectorAll('.progress-dot').forEach((d, i) => {
    const active = i <= idx;
    d.classList.toggle('bg-brand-600', active);
    d.classList.toggle('bg-gray-200', !active);
    if (i === idx) {
      gsap.fromTo(d, { scale: 1 }, { scale: 1.5, duration: 0.2, yoyo: true, repeat: 1, ease: 'power2.out' });
    }
  });
}

function showStep(id, direction = 'forward') {
  if (stepAnimating) return Promise.resolve();
  const current = document.querySelector('.step.active');
  const next = document.getElementById(id);
  if (!next || current === next) return Promise.resolve();

  stepAnimating = true;
  const xOut = direction === 'forward' ? -40 : 40;
  const xIn  = direction === 'forward' ? 40 : -40;

  return new Promise(resolve => {
    const finish = () => {
      next.classList.add('active');
      gsap.set(next, { display: 'block', opacity: 0, x: xIn });
      gsap.to(next, {
        opacity: 1, x: 0, duration: 0.38, ease: 'power2.out',
        onComplete: () => {
          animateStepContent(next);
          updateDots(id);
          window.scrollTo({ top: 0, behavior: 'smooth' });
          stepAnimating = false;
          resolve();
        }
      });
    };

    if (current) {
      gsap.to(current, {
        opacity: 0, x: xOut, duration: 0.28, ease: 'power2.in',
        onComplete: () => {
          current.classList.remove('active');
          gsap.set(current, { display: 'none', clearProps: 'opacity,x' });
          finish();
        }
      });
    } else {
      finish();
    }
  });
}

async function goNext(fromId, toId) {
  if (fromId === 'step-branch') {
    if (!selectedBranchId) {
      gsap.fromTo('#branch-select', { x: 0 }, { x: [-8, 8, -4, 4, 0], duration: 0.4 });
      Swal.fire({ icon: 'info', title: MSG.selectBranch, toast: true, position: 'top', timer: 2000, showConfirmButton: false });
      return;
    }
    trackStep('branch_selected', { branch_id: selectedBranchId });
    updateMapsLink();
  }
  if (fromId === 'step-feedback') {
    if (selectedTags.length === 0) {
      gsap.fromTo('#feedback-chips', { x: 0 }, { x: [-6, 6, -3, 3, 0], duration: 0.35 });
      Swal.fire({ icon: 'info', title: MSG.selectOne, toast: true, position: 'top', timer: 2000, showConfirmButton: false });
      return;
    }
    if (CUSTOMER_QUESTIONS_ENABLED) {
      trackStep('feedback_selected', { tags: selectedTags.map(t => t.key) });
      await showStep(toId, 'forward');
      return;
    }
    await showStep('step-review', 'forward');
    const ok = await buildReviewText();
    if (!ok) { await showStep('step-feedback', 'back'); return; }
    trackStep('feedback_selected', { tags: selectedTags.map(t => t.key) });
    return;
  }
  if (fromId === 'step-questions') {
    customerAnswers = collectCustomerAnswers();
    await saveCustomerAnswers(customerAnswers);
    await showStep('step-review', 'forward');
    const ok = await buildReviewText();
    if (!ok) { await showStep('step-questions', 'back'); return; }
    return;
  }
  if (fromId === 'step-review') trackStep('text_copied', {});
  if (fromId === 'step-maps') {
    trackStep('posted_confirmed', {});
    await showStep(toId, 'forward');
    pulseRedBag(1.18);
    showClaimRating();
    return;
  }
  await showStep(toId, 'forward');
}

function goBack(fromId, toId) { showStep(toId, 'back'); }

// Button press micro-interaction
document.querySelectorAll('.btn-next').forEach(btn => {
  btn.addEventListener('click', () => {
    gsap.fromTo(btn, { scale: 1 }, { scale: 0.96, duration: 0.08, yoyo: true, repeat: 1 });
  });
});

// ── Chips ─────────────────────────────────────────────────────────────────
function toggleChip(btn) {
  btn.classList.toggle('selected');
  const key = btn.dataset.tagKey;
  if (btn.classList.contains('selected')) {
    selectedTags.push({ key, label: btn.dataset.label, template: btn.dataset.template });
    gsap.fromTo(btn, { scale: 1 }, { scale: 1.08, duration: 0.12, yoyo: true, repeat: 1, ease: 'power2.out' });
  } else {
    selectedTags = selectedTags.filter(t => t.key !== key);
  }
}

// ── Quick customer questions ──────────────────────────────────────────────
document.querySelectorAll('.quick-chip-group').forEach(group => {
  group.addEventListener('click', (event) => {
    const btn = event.target.closest('.quick-chip');
    if (!btn) return;
    group.querySelectorAll('.quick-chip').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    gsap.fromTo(btn, { scale: 1 }, { scale: 1.06, duration: 0.12, yoyo: true, repeat: 1, ease: 'power2.out' });
  });
});

function selectedQuickValue(target) {
  const btn = document.querySelector(`.quick-chip-group[data-target="${target}"] .quick-chip.selected`);
  return btn ? btn.dataset.value : '';
}

function countryCodeFromName(country) {
  const map = {
    Philippines: 'PH', China: 'CN', Thailand: 'TH', Europe: 'EU', Korea: 'KR',
    Japan: 'JP', Indonesia: 'ID', Malaysia: 'MY', Taiwan: 'TW', India: 'IN',
    'Hong Kong': 'HK', Spain: 'ES', Vietnam: 'VN', USA: 'US', Myanmar: 'MM', Other: ''
  };
  return map[country] || '';
}

function collectCustomerAnswers() {
  const country = document.getElementById('customer-country')?.value || '';
  return {
    customer_country: country,
    customer_country_code: countryCodeFromName(country),
    thailand_visit_count: selectedQuickValue('thailand_visit_count'),
    shop_visit_count: selectedQuickValue('shop_visit_count'),
    shopping_for: selectedQuickValue('shopping_for'),
    discovery_source: selectedQuickValue('discovery_source'),
    customer_name: SHOW_OPTIONAL_CONTACT ? (document.getElementById('customer-name')?.value || '').trim() : '',
    customer_contact: SHOW_OPTIONAL_CONTACT ? (document.getElementById('customer-contact')?.value || '').trim() : '',
    customer_email: SHOW_OPTIONAL_CONTACT ? (document.getElementById('customer-email')?.value || '').trim() : '',
  };
}

async function saveCustomerAnswers(answers) {
  try {
    await fetch(API_BASE + '/session.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(Object.assign({ action: 'customer_answers', campaign_id: CAMPAIGN_ID, lang: LANG, staff_code: STAFF_CODE }, answers)),
      credentials: 'same-origin'
    });
  } catch(e) {}
}

// ── Review text ───────────────────────────────────────────────────────────
async function buildReviewText() {
  const ta = document.getElementById('review-text-box');
  const loading = document.getElementById('review-text-loading');
  if (selectedTags.length === 0) return false;

  ta.classList.add('hidden');
  loading.classList.remove('hidden');
  gsap.fromTo(loading, { opacity: 0, y: 10 }, { opacity: 1, y: 0, duration: 0.3 });
  ta.value = '';

  try {
    const r = await fetch(API_BASE + '/generate-text.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ campaign_id: CAMPAIGN_ID, branch_id: selectedBranchId, staff_code: STAFF_CODE, tag_keys: selectedTags.map(t => t.key), lang: 'en', customer_answers: customerAnswers }),
      credentials: 'same-origin'
    });
    const d = await r.json();
    loading.classList.add('hidden');
    ta.classList.remove('hidden');
    if (d.ok && d.text) {
      ta.value = d.text;
      gsap.fromTo(ta, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.45 });
      return true;
    }
    ta.value = 'Could not generate review text. Please go back and try again.';
    return false;
  } catch (e) {
    loading.classList.add('hidden');
    ta.classList.remove('hidden');
    ta.value = 'Network error. Please check your connection and try again.';
    return false;
  }
}

function copyReviewText() {
  const ta = document.getElementById('review-text-box');
  navigator.clipboard.writeText(ta.value).then(() => {
    const btn = document.getElementById('copy-btn');
    btn.innerHTML = '<i class="fas fa-check mr-2"></i>' + MSG.copied;
    btn.classList.add('bg-green-50', 'border-green-500', 'text-green-700');
    gsap.fromTo(btn, { scale: 1 }, { scale: 1.04, duration: 0.15, yoyo: true, repeat: 1 });
    Swal.fire({ icon: 'success', title: MSG.copied, toast: true, position: 'top', timer: 1500, showConfirmButton: false });
    trackStep('text_copied', { text: ta.value });
    setTimeout(() => {
      btn.innerHTML = '<i class="fas fa-copy mr-2"></i>Copy review text';
      btn.classList.remove('bg-green-50', 'border-green-500', 'text-green-700');
    }, 2500);
  }).catch(() => { ta.select(); document.execCommand('copy'); });
}

function updateMapsLink() {
  document.getElementById('open-maps-btn').href = selectedBranchReviewUrl || 'https://www.google.com/maps/';
}
function trackMapsOpen() { trackStep('maps_opened', { branch_id: selectedBranchId }); }

// ── Claim + SweetAlert ────────────────────────────────────────────────────
function showClaimRating() {
  const box = document.getElementById('rating-box');
  box.classList.remove('hidden');
  gsap.fromTo(box, { opacity: 0, y: 24, scale: 0.96 }, { opacity: 1, y: 0, scale: 1, duration: 0.5, ease: 'back.out(1.4)' });
  gsap.fromTo('.star-btn', { scale: 0, rotation: -30 }, { scale: 1, rotation: 0, stagger: 0.06, duration: 0.35, ease: 'back.out(2)', delay: 0.2 });
  document.querySelectorAll('.star-btn').forEach((b, i) => b.classList.toggle('active', i < selectedRating));
}

function pickStar(n) {
  selectedRating = n;
  document.querySelectorAll('.star-btn').forEach((b, i) => {
    b.classList.toggle('active', i < n);
    if (i < n) gsap.fromTo(b, { scale: 1 }, { scale: 1.3, duration: 0.12, yoyo: true, repeat: 1 });
  });
}

function showClaimSuccessPopup(code) {
  Swal.fire({
    customClass: { popup: 'swal-cute', confirmButton: 'rounded-xl px-6 py-2.5 font-bold' },
    html: `
      <div class="swal-gift-icon"><img src="${RED_BAG_SRC}" alt="" class="w-24 h-auto mx-auto drop-shadow-lg"></div>
      <p class="text-gray-600 text-sm mb-1">${MSG.thanks}</p>
      <p class="text-lg font-extrabold text-gray-900 mb-3">${MSG.congrats}</p>
      <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Your Claim Code</p>
      <div class="claim-code-swal" id="swal-claim-code">${code}</div>
      <p class="text-sm text-gray-600 mt-3 leading-relaxed">${MSG.showCode}</p>
      ${GIFT_LABEL ? `<p class="text-xs text-amber-600 mt-2"><i class="fas fa-gift mr-1"></i>${GIFT_LABEL}</p>` : ''}
      <p class="text-xs text-gray-400 mt-2"><i class="fas fa-clock mr-1"></i>${MSG.expires} ${TTL_HOURS} ${MSG.hours}</p>
    `,
    showConfirmButton: true,
    confirmButtonText: MSG.gotIt,
    confirmButtonColor: '#E30613',
    allowOutsideClick: false,
    backdrop: 'rgba(255,182,193,0.25)',
    didOpen: () => {
      const popup = Swal.getPopup();
      gsap.fromTo(popup, { scale: 0.7, opacity: 0, y: 30 }, { scale: 1, opacity: 1, y: 0, duration: 0.55, ease: 'back.out(1.6)' });
      gsap.fromTo('.swal-gift-icon img', { y: -30, opacity: 0, scale: 0.5, rotation: -12 }, { y: 0, opacity: 1, scale: 1, rotation: 0, duration: 0.65, ease: 'bounce.out' });
      gsap.fromTo('#swal-claim-code', { scale: 0.5, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.5, delay: 0.25, ease: 'elastic.out(1, 0.6)' });
      pulseRedBag(1.1);
      // Confetti-like emojis
      for (let i = 0; i < 12; i++) {
        const el = document.createElement('span');
        el.textContent = ['🎉','⭐','🎊','✨','🌟'][i % 5];
        el.style.cssText = 'position:fixed;pointer-events:none;font-size:1.2rem;z-index:99999;left:50%;top:40%;';
        document.body.appendChild(el);
        gsap.to(el, {
          x: (Math.random() - 0.5) * 280,
          y: (Math.random() - 0.5) * 280 - 80,
          opacity: 0,
          rotation: Math.random() * 360,
          duration: 1.2 + Math.random() * 0.5,
          ease: 'power2.out',
          onComplete: () => el.remove()
        });
      }
    }
  });
}

async function submitClaim() {
  if (claimGenerated) return;
  claimGenerated = true;

  Swal.fire({
    title: 'Creating your code…',
    allowOutsideClick: false,
    didOpen: () => Swal.showLoading(),
    customClass: { popup: 'swal-cute' }
  });

  const review_text = document.getElementById('review-text-box').value;
  try {
    const r = await fetch(API_BASE + '/claim.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ campaign_id: CAMPAIGN_ID, lang: LANG, rating: selectedRating, review_text, branch_id: selectedBranchId, tags: selectedTags.map(t => t.key), customer_answers: customerAnswers }),
      credentials: 'same-origin'
    });
    const d = await r.json();
    Swal.close();
    if (d.ok && d.code) {
      showClaimSuccessPopup(d.code);
    } else {
      claimGenerated = false;
      Swal.fire({ icon: 'error', title: MSG.oops, text: MSG.errorClaim, confirmButtonColor: '#E30613', customClass: { popup: 'swal-cute' } });
    }
  } catch(e) {
    Swal.close();
    claimGenerated = false;
    Swal.fire({ icon: 'error', title: MSG.oops, text: MSG.errorClaim, confirmButtonColor: '#E30613', customClass: { popup: 'swal-cute' } });
  }
}

async function trackStep(action, extra) {
  const body = Object.assign({ action, campaign_id: CAMPAIGN_ID, lang: LANG, staff_code: STAFF_CODE }, extra);
  try {
    await fetch(API_BASE + '/session.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body), credentials: 'same-origin' });
  } catch(e) {}
}

// Boot
document.addEventListener('DOMContentLoaded', () => {
  playPageIntro();
  updateDots('step-branch');
});
</script>
</body>
</html>

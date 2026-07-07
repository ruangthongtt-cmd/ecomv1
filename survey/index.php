<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/survey_helpers.php';

$campaignSlug = trim($_GET['c'] ?? '');
$staffCode = trim($_GET['staff'] ?? '');
$campaign = $campaignSlug !== '' ? sv_get_active_campaign($campaignSlug) : null;

if (!$campaign) {
    $siteName = storefront_display_site_name();
    $logoSrc = storefront_logo_url();
    require __DIR__ . '/_error.php';
    exit;
}

$campaignId = (int)$campaign['id'];
$questions = sv_get_questions($campaignId);
$sections = sv_questions_by_section($questions);
$siteName = storefront_display_site_name();
$logoSrc = storefront_logo_url();
$redBagSrc = storefront_asset_src('assets/images/review-red-bag.png');
$campaignName = sv_campaign_name($campaign, 'en');
$rewardLabel = sv_reward_label($campaign, 'en') ?: 'Complete the survey and claim your reward at the counter';

$jsSections = [];
foreach ($sections as $section) {
    $qs = [];
    foreach ($section['questions'] as $q) {
        $options = [];
        if (!empty($q['options_json'])) {
            $decoded = json_decode((string)$q['options_json'], true);
            $options = is_array($decoded) ? $decoded : [];
        }
        $qs[] = [
            'id' => (int)$q['id'],
            'number' => (int)$q['question_number'],
            'text' => (string)$q['question_text_en'],
            'type' => (string)$q['question_type'],
            'options' => $options,
            'has_followup' => (int)$q['has_followup'] === 1,
            'followup_text' => (string)($q['followup_question_en'] ?? ''),
            'required' => (int)($q['is_required'] ?? 1) === 1,
        ];
    }
    $jsSections[] = [
        'number' => (int)$section['number'],
        'title' => (string)$section['title'],
        'questions' => $qs,
    ];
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
  .bg-blob { position: fixed; border-radius: 999px; filter: blur(60px); pointer-events: none; z-index: 0; opacity: .35; }
  .page-wrap { position: relative; z-index: 1; }
  .chip-btn { transition: transform .16s, border-color .16s, color .16s, background .16s; }
  .chip-btn.selected { background: #E30613; border-color: #E30613; color: #fff; }
  .survey-step { display: none; opacity: 0; }
  .survey-step.active { display: block; opacity: 1; }
  .hero-gradient {
    background: linear-gradient(120deg, #C8102E, #E30613, #f59e0b, #E30613);
    background-size: 220% auto;
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    animation: shimmer 4s linear infinite;
  }
  @keyframes shimmer { to { background-position: 220% center; } }
  .swal-cute { border-radius: 1.5rem !important; padding: 1.5rem !important; }
  .reward-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    letter-spacing: .22em;
    background: linear-gradient(135deg, #fff7ed, #fef2f2);
    border: 2px dashed #fecaca;
    border-radius: 1rem;
    color: #E30613;
    font-size: 2rem;
    font-weight: 900;
    padding: .85rem .5rem;
  }
</style>
</head>
<body class="bg-gradient-to-b from-rose-50 via-white to-amber-50/70 min-h-screen">
<div class="bg-blob w-64 h-64 bg-rose-300 top-[-5rem] left-[-5rem]" id="blob1"></div>
<div class="bg-blob w-72 h-72 bg-amber-200 bottom-[5%] right-[-6rem]" id="blob2"></div>

<div class="max-w-md mx-auto px-4 pt-7 pb-16 page-wrap">
  <header class="text-center mb-6" id="survey-header">
    <div class="inline-block p-[3px] rounded-full bg-gradient-to-tr from-brand-600 via-amber-400 to-rose-400 shadow-xl mb-3 hero-logo">
      <div class="w-28 h-28 rounded-full bg-white p-2">
        <img src="<?= e($logoSrc) ?>" alt="" class="w-full h-full rounded-full object-contain">
      </div>
    </div>
    <p class="hero-kicker text-[11px] font-bold text-gray-400 uppercase tracking-[0.24em]">Customer Experience</p>
    <h1 class="hero-title text-3xl font-black leading-tight mt-1">
      Help us create<br><span class="hero-gradient">a better shopping experience</span>
    </h1>
    <p class="hero-reward mt-3 text-xs font-semibold text-amber-900 bg-amber-50 border border-amber-200 rounded-full px-4 py-2 inline-flex items-center gap-1.5">
      <img src="<?= e($redBagSrc) ?>" alt="" class="w-5 h-5 object-cover rounded-sm">
      <span><?= e($rewardLabel) ?></span>
    </p>
  </header>

  <div class="mb-5">
    <div class="flex justify-between text-xs text-gray-400 mb-2">
      <span id="progress-label">Section 1 of <?= count($sections) ?></span>
      <span id="progress-percent">0%</span>
    </div>
    <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
      <div id="progress-bar" class="h-full bg-brand-600 rounded-full transition-all" style="width:0%"></div>
    </div>
  </div>

  <main id="survey-steps">
    <?php foreach ($jsSections as $i => $section): ?>
    <section class="survey-step <?= $i === 0 ? 'active' : '' ?>" data-section-index="<?= $i ?>">
      <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 step-card">
        <div class="flex items-start gap-3 mb-4">
          <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center font-black"><?= (int)$section['number'] ?></div>
          <div>
            <p class="text-xs text-gray-400 font-bold uppercase tracking-wide">Section <?= (int)$section['number'] ?></p>
            <h2 class="font-extrabold text-gray-900"><?= e($section['title']) ?></h2>
          </div>
        </div>

        <div class="space-y-5">
        <?php foreach ($section['questions'] as $q): ?>
          <div class="question-block" data-question-id="<?= (int)$q['id'] ?>" data-question-type="<?= e($q['type']) ?>" data-required="<?= $q['required'] ? '1' : '0' ?>">
            <p class="font-bold text-gray-800 text-sm mb-2">
              <span class="text-brand-600 mr-1">Q<?= (int)$q['number'] ?>.</span><?= e($q['text']) ?>
            </p>
            <?php if ($q['type'] === 'text'): ?>
              <textarea class="answer-text w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-300" rows="4" placeholder="Type your idea here..."></textarea>
            <?php else: ?>
              <div class="flex flex-wrap gap-2">
                <?php foreach ($q['options'] as $opt): ?>
                <button type="button" class="chip-btn border-2 border-gray-200 rounded-full px-3 py-2 text-xs font-semibold text-gray-700" data-value="<?= e($opt) ?>"><?= e($opt) ?></button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <?php if ($q['has_followup']): ?>
              <textarea class="followup-text hidden mt-3 w-full border border-amber-200 bg-amber-50/60 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-amber-300" rows="3" placeholder="<?= e($q['followup_text']) ?>"></textarea>
            <?php endif; ?>
            <p class="question-error hidden text-xs text-brand-600 mt-2">Please answer this question.</p>
          </div>
        <?php endforeach; ?>
        </div>

        <div class="flex gap-3 pt-6">
          <?php if ($i > 0): ?>
          <button type="button" class="back-btn flex-1 border border-gray-200 text-gray-500 rounded-2xl py-3 text-sm font-bold">
            <i class="fas fa-arrow-left mr-1"></i> Back
          </button>
          <?php endif; ?>
          <button type="button" class="next-btn flex-[2] bg-brand-600 text-white rounded-2xl py-3 text-sm font-bold shadow-lg shadow-red-200">
            <?= $i === count($jsSections) - 1 ? 'Submit Survey' : 'Next' ?> <i class="fas fa-arrow-right ml-1"></i>
          </button>
        </div>
      </div>
    </section>
    <?php endforeach; ?>
  </main>

  <footer class="text-center mt-8 text-xs text-gray-400">
    Powered by <strong><?= e($siteName) ?></strong>
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const CAMPAIGN_ID = <?= (int)$campaignId ?>;
const STAFF_CODE = <?= json_encode($staffCode) ?>;
const API_BASE = <?= json_encode(rtrim(baseUrl(), '/') . '/api/survey') ?>;
const SECTIONS_TOTAL = <?= count($sections) ?>;
const REWARD_LABEL = <?= json_encode($rewardLabel) ?>;
const RED_BAG_SRC = <?= json_encode($redBagSrc) ?>;
let currentIndex = 0;
let stepAnimating = false;

function getCookie(name) {
  return document.cookie.split(';').map(s => s.trim()).find(s => s.startsWith(name + '='))?.slice(name.length + 1) || '';
}

async function initSession() {
  try {
    await fetch(API_BASE + '/session.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ action: 'start', campaign_id: CAMPAIGN_ID, staff_code: STAFF_CODE, current_section: 1 }),
      credentials: 'same-origin'
    });
  } catch(e) {}
}

function updateProgress() {
  const pct = Math.round(((currentIndex + 1) / SECTIONS_TOTAL) * 100);
  document.getElementById('progress-label').textContent = `Section ${currentIndex + 1} of ${SECTIONS_TOTAL}`;
  document.getElementById('progress-percent').textContent = pct + '%';
  document.getElementById('progress-bar').style.width = pct + '%';
}

function answerForBlock(block) {
  const type = block.dataset.questionType;
  if (type === 'text') {
    return (block.querySelector('.answer-text')?.value || '').trim();
  }
  const selected = [...block.querySelectorAll('.chip-btn.selected')].map(btn => btn.dataset.value);
  return type === 'multi' ? selected : (selected[0] || '');
}

function validateSection(sectionEl) {
  let ok = true;
  sectionEl.querySelectorAll('.question-block').forEach(block => {
    const required = block.dataset.required === '1';
    const value = answerForBlock(block);
    const hasValue = Array.isArray(value) ? value.length > 0 : value !== '';
    const error = block.querySelector('.question-error');
    if (required && !hasValue) {
      ok = false;
      error?.classList.remove('hidden');
      gsap.fromTo(block, { x: 0 }, { x: [-6, 6, -3, 3, 0], duration: .35 });
    } else {
      error?.classList.add('hidden');
    }
  });
  if (!ok) {
    Swal.fire({ icon: 'info', title: 'Please answer all questions in this section.', toast: true, position: 'top', timer: 2200, showConfirmButton: false });
  }
  return ok;
}

function collectSectionAnswers(sectionEl) {
  return [...sectionEl.querySelectorAll('.question-block')].map(block => ({
    question_id: parseInt(block.dataset.questionId, 10),
    value: answerForBlock(block),
    followup: (block.querySelector('.followup-text')?.value || '').trim()
  }));
}

async function saveSection(sectionEl) {
  const sectionNumber = currentIndex + 1;
  const answers = collectSectionAnswers(sectionEl);
  const res = await fetch(API_BASE + '/session.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'save_answers', campaign_id: CAMPAIGN_ID, staff_code: STAFF_CODE, current_section: sectionNumber, answers }),
    credentials: 'same-origin'
  });
  const data = await res.json();
  if (!data.ok) throw new Error(data.error || 'save_failed');
}

function showStep(index, direction = 'forward') {
  if (stepAnimating || index < 0 || index >= SECTIONS_TOTAL || index === currentIndex) return Promise.resolve();
  const steps = [...document.querySelectorAll('.survey-step')];
  const current = steps[currentIndex];
  const next = steps[index];
  const xOut = direction === 'forward' ? -40 : 40;
  const xIn = direction === 'forward' ? 40 : -40;
  stepAnimating = true;
  return new Promise(resolve => {
    gsap.to(current, {
      opacity: 0, x: xOut, duration: .25, ease: 'power2.in',
      onComplete: () => {
        current.classList.remove('active');
        gsap.set(current, { display: 'none', clearProps: 'opacity,x' });
        currentIndex = index;
        next.classList.add('active');
        gsap.set(next, { display: 'block', opacity: 0, x: xIn });
        gsap.to(next, {
          opacity: 1, x: 0, duration: .35, ease: 'power2.out',
          onComplete: () => {
            gsap.set(next, { clearProps: 'opacity,x' });
            updateProgress();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            stepAnimating = false;
            resolve();
          }
        });
      }
    });
  });
}

async function submitSurvey(sectionEl) {
  await saveSection(sectionEl);
  Swal.fire({ title: 'Creating your reward...', allowOutsideClick: false, didOpen: () => Swal.showLoading(), customClass: { popup: 'swal-cute' } });
  const res = await fetch(API_BASE + '/submit.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ campaign_id: CAMPAIGN_ID, staff_code: STAFF_CODE }),
    credentials: 'same-origin'
  });
  const data = await res.json();
  Swal.close();
  if (!data.ok) throw new Error(data.error || 'submit_failed');

  const codeHtml = data.code ? `<p class="text-xs text-gray-400 uppercase tracking-wider mb-1">Your Reward Code</p><div class="reward-code" id="reward-code">${data.code}</div>` : '';
  Swal.fire({
    customClass: { popup: 'swal-cute', confirmButton: 'rounded-xl px-6 py-2.5 font-bold' },
    html: `
      <img src="${RED_BAG_SRC}" alt="" class="w-24 h-24 object-cover rounded-2xl mx-auto mb-3" id="reward-bag">
      <p class="text-lg font-black text-gray-900 mb-1">Thank you!</p>
      <p class="text-sm text-gray-500 mb-3">Your ideas will help us create a better shopping experience for every traveler.</p>
      ${codeHtml}
      <p class="text-sm text-gray-600 mt-3">${REWARD_LABEL}</p>
    `,
    confirmButtonText: 'Done',
    confirmButtonColor: '#E30613',
    allowOutsideClick: false,
    didOpen: () => {
      gsap.fromTo('#reward-bag', { y: -28, scale: .65, opacity: 0 }, { y: 0, scale: 1, opacity: 1, duration: .6, ease: 'bounce.out' });
      if (data.code) gsap.fromTo('#reward-code', { scale: .75, opacity: 0 }, { scale: 1, opacity: 1, duration: .45, delay: .2, ease: 'back.out(1.8)' });
    }
  });
}

document.querySelectorAll('.chip-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const block = btn.closest('.question-block');
    const type = block.dataset.questionType;
    if (type === 'single') {
      block.querySelectorAll('.chip-btn').forEach(b => b.classList.remove('selected'));
    }
    btn.classList.toggle('selected');
    const followup = block.querySelector('.followup-text');
    if (followup) followup.classList.toggle('hidden', !block.querySelector('.chip-btn.selected'));
    gsap.fromTo(btn, { scale: 1 }, { scale: 1.06, duration: .12, repeat: 1, yoyo: true });
  });
});

document.querySelectorAll('.next-btn').forEach(btn => {
  btn.addEventListener('click', async () => {
    const section = document.querySelector('.survey-step.active');
    if (!section || !validateSection(section)) return;
    btn.disabled = true;
    try {
      if (currentIndex === SECTIONS_TOTAL - 1) {
        await submitSurvey(section);
      } else {
        await saveSection(section);
        await showStep(currentIndex + 1, 'forward');
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Could not save your answers', text: 'Please try again.', confirmButtonColor: '#E30613' });
    } finally {
      btn.disabled = false;
    }
  });
});

document.querySelectorAll('.back-btn').forEach(btn => {
  btn.addEventListener('click', () => showStep(currentIndex - 1, 'back'));
});

document.addEventListener('DOMContentLoaded', () => {
  initSession();
  updateProgress();
  gsap.from('.hero-logo', { scale: 0, rotation: -100, duration: .65, ease: 'back.out(1.6)' });
  gsap.from('.hero-kicker, .hero-title, .hero-reward', { y: 18, opacity: 0, stagger: .12, duration: .45, ease: 'power2.out', delay: .15 });
  gsap.from('.step-card', { y: 24, opacity: 0, duration: .45, ease: 'power2.out', delay: .35 });
  gsap.to('#blob1', { x: 30, y: 20, duration: 8, repeat: -1, yoyo: true, ease: 'sine.inOut' });
  gsap.to('#blob2', { x: -28, y: -20, duration: 9, repeat: -1, yoyo: true, ease: 'sine.inOut' });
});
</script>
</body>
</html>

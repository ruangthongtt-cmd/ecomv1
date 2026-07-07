<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$pageTitle = 'E-Brochure';
$pageDescription = 'Mobile e-brochure for 100 Baht Shop Thailand.';
$pages = resolveBrochureViewerPages();

if (empty($pages)) {
    header('Location: ' . baseUrl() . '/');
    exit;
}

$pageCount = count($pages);
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($pageTitle) ?> | 100 Baht Shop Thailand</title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta property="og:title" content="100 Baht Shop Thailand E-Brochure">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:type" content="website">
    <link rel="stylesheet" href="<?= baseUrl() ?>/assets/css/tailwind.css?v=2">
    <link rel="stylesheet" href="<?= baseUrl() ?>/assets/css/custom.css?v=5">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@700;800&family=Be+Vietnam+Pro:wght@400;500;700&family=Kanit:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="brochure-page-body font-body bg-gray-950 text-white min-h-screen overflow-hidden">
    <main class="brochure-shell fixed inset-0 bg-gray-950">
        <div class="brochure-shell-bg absolute inset-0 bg-[radial-gradient(circle_at_top,rgba(227,6,19,0.35),transparent_34%),linear-gradient(180deg,#111827_0%,#030712_100%)]"></div>

        <header class="brochure-header pointer-events-none absolute top-0 left-0 right-0 z-30 px-3 pt-[max(0.5rem,env(safe-area-inset-top))]">
            <a href="<?= baseUrl() ?>/" class="pointer-events-auto absolute left-3 top-[max(0.5rem,env(safe-area-inset-top))] inline-flex h-9 w-9 items-center justify-center rounded-full bg-black/28 text-white shadow-md backdrop-blur-sm hover:bg-black/45" aria-label="Back to home">
                <i class="fas fa-chevron-left text-sm"></i>
            </a>
            <div class="mx-auto w-fit rounded-full bg-black/18 px-3 py-1 text-center leading-tight text-white/80 backdrop-blur-sm">
                <p class="font-heading text-[9px] font-bold uppercase tracking-[0.18em] text-gold-400"><?= e(t('brochure_cta_title')) ?></p>
                <p class="text-[9px] text-white/65">
                    <span id="brochure-current">1</span>
                    <span id="brochure-counter-sep"> / </span>
                    <span id="brochure-total"><?= $pageCount ?></span>
                </p>
            </div>
            <button type="button" id="brochure-share" class="pointer-events-auto absolute right-3 top-[max(0.5rem,env(safe-area-inset-top))] inline-flex h-9 w-9 items-center justify-center rounded-full bg-black/28 text-white shadow-md backdrop-blur-sm hover:bg-black/45" aria-label="Share brochure">
                <i class="fas fa-share-nodes text-sm"></i>
            </button>
        </header>

        <!-- Mobile: single-page flip viewer -->
        <section class="brochure-mobile-view relative z-10 flex h-full items-center justify-center p-0">
            <div class="brochure-book relative w-full">
                <div class="brochure-page-shadow"></div>
                <div id="brochure-stage-mobile" class="brochure-stage brochure-stage-mobile relative overflow-hidden rounded-[1.85rem] border border-white/10 bg-white shadow-2xl">
                    <?php foreach ($pages as $i => $page): ?>
                    <article class="brochure-image-page <?= $i === 0 ? 'is-active' : '' ?>" data-page="<?= $i ?>">
                        <img src="<?= e(storefront_asset_src($page['src'])) ?>"
                             alt="<?= e($page['alt']) ?>"
                             class="h-full w-full object-cover"
                             <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                    </article>
                    <?php endforeach; ?>
                    <div id="brochure-turner-mobile" class="brochure-turner" aria-hidden="true"></div>
                </div>
            </div>
        </section>

        <!-- Desktop: scroll all pages -->
        <section class="brochure-desktop-view relative z-10">
            <div class="brochure-scroll-stack">
                <?php foreach ($pages as $i => $page): ?>
                <figure class="brochure-scroll-page" id="brochure-page-<?= $i + 1 ?>" data-page="<?= $i ?>">
                    <img src="<?= e(storefront_asset_src($page['src'])) ?>"
                         alt="<?= e($page['alt']) ?>"
                         class="brochure-scroll-page__img"
                         <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                </figure>
                <?php endforeach; ?>
            </div>
        </section>

        <footer class="brochure-mobile-footer absolute bottom-0 left-0 right-0 z-30 px-4 pb-[max(0.9rem,env(safe-area-inset-bottom))]">
            <div class="mx-auto flex max-w-md items-center justify-between gap-3">
                <button type="button" id="brochure-prev" class="inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/10 bg-white/10 text-white backdrop-blur disabled:opacity-35" aria-label="Previous page">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div id="brochure-dots-mobile" class="brochure-dots flex flex-1 items-center justify-center gap-1.5">
                    <?php foreach ($pages as $i => $_): ?>
                    <button type="button" class="brochure-dot h-1.5 rounded-full bg-white/30 transition-all <?= $i === 0 ? 'w-8 bg-gold-400' : 'w-2' ?>" data-page="<?= $i ?>" aria-label="Go to page <?= $i + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="brochure-next" class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-gold-400 text-brand-900 shadow-lg disabled:opacity-35" aria-label="Next page">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </footer>
    </main>

    <script>
    (function () {
        var FLIP_MS = 620;
        var homeUrl = <?= json_encode(baseUrl() . '/', JSON_UNESCAPED_SLASHES) ?>;
        var pageCount = <?= (int) $pageCount ?>;

        var mqDesktop = window.matchMedia('(min-width: 768px)');
        var pages = Array.prototype.slice.call(document.querySelectorAll('.brochure-image-page'));
        var dots = Array.prototype.slice.call(document.querySelectorAll('.brochure-dot'));
        var scrollPages = Array.prototype.slice.call(document.querySelectorAll('.brochure-scroll-page'));

        var currentEl = document.getElementById('brochure-current');
        var totalEl = document.getElementById('brochure-total');
        var sepEl = document.getElementById('brochure-counter-sep');
        var prev = document.getElementById('brochure-prev');
        var next = document.getElementById('brochure-next');
        var share = document.getElementById('brochure-share');
        var turnerMobile = document.getElementById('brochure-turner-mobile');

        var pageIndex = 0;
        var locked = false;

        var startX = 0;
        var startY = 0;
        var deltaX = 0;

        function isDesktop() {
            return mqDesktop.matches;
        }

        function syncDotStyles(activeIndex) {
            dots.forEach(function (dot, i) {
                dot.classList.toggle('w-8', i === activeIndex);
                dot.classList.toggle('w-2', i !== activeIndex);
                dot.classList.toggle('bg-gold-400', i === activeIndex);
                dot.classList.toggle('bg-white/30', i !== activeIndex);
            });
        }

        function syncControls() {
            if (isDesktop()) {
                if (totalEl) totalEl.textContent = String(pageCount);
            } else {
                if (currentEl) currentEl.textContent = String(pageIndex + 1);
                if (totalEl) totalEl.textContent = String(pageCount);
                if (sepEl) sepEl.textContent = ' / ';
                if (prev) prev.disabled = pageIndex === 0;
                if (next) next.disabled = pageIndex >= pages.length - 1;
                syncDotStyles(pageIndex);
            }
        }

        function runFlip(outEl, inEl, direction) {
            outEl.classList.add('flip-out-' + direction);
            inEl.classList.add('is-active', 'flip-in-' + direction);
            if (turnerMobile) {
                turnerMobile.classList.remove('turn-next', 'turn-prev');
                void turnerMobile.offsetWidth;
                turnerMobile.classList.add(direction === 'next' ? 'turn-next' : 'turn-prev');
            }
        }

        function cleanupFlip(outEl, inEl) {
            outEl.classList.remove('is-active', 'flip-out-next', 'flip-out-prev');
            inEl.classList.remove('flip-in-next', 'flip-in-prev');
        }

        function goToPage(target) {
            if (locked || isDesktop()) return;
            target = Math.max(0, Math.min(pages.length - 1, target));
            if (target === pageIndex) {
                syncControls();
                return;
            }

            var direction = target > pageIndex ? 'next' : 'prev';
            var outEl = pages[pageIndex];
            var inEl = pages[target];

            locked = true;
            runFlip(outEl, inEl, direction);
            pageIndex = target;
            syncControls();

            setTimeout(function () {
                cleanupFlip(outEl, inEl);
                locked = false;
            }, FLIP_MS);
        }

        function navigate(delta) {
            if (!isDesktop()) {
                goToPage(pageIndex + delta);
            }
        }

        if (prev) prev.addEventListener('click', function () { navigate(-1); });
        if (next) next.addEventListener('click', function () { navigate(1); });

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                if (!isDesktop()) {
                    goToPage(parseInt(dot.dataset.page, 10) || 0);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') window.location.href = homeUrl;
            if (isDesktop()) return;
            if (event.key === 'ArrowLeft') navigate(-1);
            if (event.key === 'ArrowRight') navigate(1);
        });

        document.addEventListener('touchstart', function (event) {
            if (isDesktop()) return;
            startX = event.touches[0].clientX;
            startY = event.touches[0].clientY;
            deltaX = 0;
        }, { passive: true });

        document.addEventListener('touchmove', function (event) {
            if (isDesktop()) return;
            var dx = event.touches[0].clientX - startX;
            var dy = event.touches[0].clientY - startY;
            if (Math.abs(dx) > Math.abs(dy)) deltaX = dx;
        }, { passive: true });

        document.addEventListener('touchend', function () {
            if (isDesktop()) return;
            if (deltaX < -54) navigate(1);
            else if (deltaX > 54) navigate(-1);
            deltaX = 0;
        }, { passive: true });

        if (share) {
            share.addEventListener('click', function () {
                var url = window.location.href;
                if (navigator.share) {
                    navigator.share({ title: document.title, url: url }).catch(function () {});
                    return;
                }
                if (navigator.clipboard) navigator.clipboard.writeText(url);
            });
        }

        mqDesktop.addEventListener('change', syncControls);
        syncControls();
    })();
    </script>
</body>
</html>

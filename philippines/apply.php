<?php
require_once __DIR__ . '/includes/bootstrap.php';

$activePage        = 'home';
$showFab           = false; // hide FAB on the apply page itself
$pageTitle         = 'Apply Now | Philippines Ambassador Program | Thailand 100';
$pageDescription   = 'Apply to become a Thailand 100 Baht Shop Philippines Ambassador. Fill out the form and start your journey today!';
$analyticsPageType = 'campaign_apply';
?>
<!DOCTYPE html>
<html lang="en">
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="bg-background text-on-background overflow-x-hidden" style="font-family:'Be Vietnam Pro',sans-serif;">
<?php require __DIR__ . '/includes/header.php'; ?>

<main class="pb-24">

    <!-- ── HERO ─────────────────────────────────────────────── -->
    <section class="bg-primary text-on-primary px-container-margin pt-8 pb-12 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-40 h-40 rounded-full bg-white/5"></div>
        <a href="index.php" class="inline-flex items-center gap-1 text-on-primary/70 hover:text-on-primary text-sm mb-4 transition-colors">
            <span class="material-symbols-outlined text-sm">arrow_back</span>
            Back to Home
        </a>
        <div class="inline-flex items-center gap-1 gold-shimmer text-on-secondary-fixed text-xs font-bold px-3 py-1 rounded-full mb-3">
            <span class="material-symbols-outlined text-sm">add_a_photo</span>
            JOIN THE PROGRAM
        </div>
        <h1 class="text-display-lg font-black text-on-primary leading-tight mb-2">APPLY<br>NOW</h1>
        <p class="text-on-primary/80 text-sm max-w-xs">Join 157+ creators already earning rewards by sharing their Thailand 100 experience.</p>
    </section>

    <!-- ── FORM CARD ─────────────────────────────────────────── -->
    <section class="px-container-margin -mt-4 relative z-10 mb-section-gap">
        <!-- success state (hidden by default) -->
        <div id="apply-success" class="hidden bg-surface rounded-3xl shadow-xl border border-outline-variant p-8 text-center">
            <div class="gold-shimmer w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                <span class="material-symbols-outlined text-on-secondary-fixed text-3xl" style="font-variation-settings:'FILL' 1;">check_circle</span>
            </div>
            <h2 class="text-headline-md font-black text-on-surface mb-2">Application Submitted! 🎉</h2>
            <p class="text-on-surface-variant text-sm mb-6">
                Thank you for applying! Our team will review your application within 3-5 business days and reach out via email.
            </p>
            <div class="space-y-3">
                <a href="ranking.php" class="block bg-primary text-on-primary font-bold py-3 rounded-2xl text-sm active:scale-95 transition-transform">
                    VIEW RANKINGS
                </a>
                <a href="rewards.php" class="block border border-primary text-primary font-bold py-3 rounded-2xl text-sm active:scale-95 transition-transform">
                    EXPLORE REWARDS
                </a>
            </div>
        </div>

        <!-- form -->
        <div id="apply-form-wrap" class="bg-surface rounded-3xl shadow-xl border border-outline-variant p-5">
            <h2 class="font-black text-on-surface text-lg mb-1">Ambassador Application</h2>
            <p class="text-on-surface-variant text-xs mb-5">
                New here? Read the <a href="how-to-play.php" class="text-primary font-bold underline">How to Play guide</a> first.
            </p>

            <form id="apply-form" class="space-y-4" novalidate>
                <!-- TikTok Handle -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">TikTok / Social Handle <span class="text-primary">*</span></label>
                    <div class="flex items-center border border-outline-variant rounded-xl overflow-hidden focus-within:border-primary transition-colors">
                        <span class="px-3 py-3 text-on-surface-variant text-sm border-r border-outline-variant bg-surface-container-low">@</span>
                        <input type="text" name="handle" required placeholder="yourusername"
                               class="flex-1 px-3 py-3 text-sm bg-surface outline-none placeholder:text-on-surface-variant/50">
                    </div>
                </div>

                <!-- Full Name -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">Full Name <span class="text-primary">*</span></label>
                    <input type="text" name="name" required placeholder="Maria Santos"
                           class="w-full border border-outline-variant rounded-xl px-3 py-3 text-sm outline-none focus:border-primary transition-colors placeholder:text-on-surface-variant/50">
                </div>

                <!-- City -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">City in Philippines <span class="text-primary">*</span></label>
                    <select name="city" required
                            class="w-full border border-outline-variant rounded-xl px-3 py-3 text-sm outline-none focus:border-primary transition-colors bg-surface">
                        <option value="" disabled selected>Select your city</option>
                        <?php
                        $cities = ['Manila', 'Cebu', 'Davao', 'Iloilo', 'Baguio', 'Pampanga', 'Laguna', 'Tagaytay', 'Quezon City', 'Makati', 'Pasig', 'Taguig', 'Other'];
                        foreach ($cities as $city): ?>
                        <option value="<?= ph_e($city) ?>"><?= ph_e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Phone -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">Phone Number <span class="text-primary">*</span></label>
                    <div class="flex items-center border border-outline-variant rounded-xl overflow-hidden focus-within:border-primary transition-colors">
                        <span class="px-3 py-3 text-on-surface-variant text-sm border-r border-outline-variant bg-surface-container-low">🇵🇭 +63</span>
                        <input type="tel" name="phone" required placeholder="9XX XXX XXXX"
                               class="flex-1 px-3 py-3 text-sm bg-surface outline-none placeholder:text-on-surface-variant/50">
                    </div>
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">Email Address <span class="text-primary">*</span></label>
                    <input type="email" name="email" required placeholder="you@email.com"
                           class="w-full border border-outline-variant rounded-xl px-3 py-3 text-sm outline-none focus:border-primary transition-colors placeholder:text-on-surface-variant/50">
                </div>

                <!-- How did you hear -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">How did you hear about us?</label>
                    <select name="source"
                            class="w-full border border-outline-variant rounded-xl px-3 py-3 text-sm outline-none focus:border-primary transition-colors bg-surface">
                        <option value="" disabled selected>Select an option</option>
                        <?php
                        $sources = ['TikTok', 'Instagram', 'Facebook', 'A Friend', 'Thailand 100 Shop', 'Other'];
                        foreach ($sources as $s): ?>
                        <option value="<?= ph_e($s) ?>"><?= ph_e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Message -->
                <div>
                    <label class="block text-xs font-bold text-on-surface mb-1">Why do you want to join? <span class="text-on-surface-variant font-normal">(optional)</span></label>
                    <textarea name="message" rows="3" placeholder="Tell us your story..."
                              class="w-full border border-outline-variant rounded-xl px-3 py-3 text-sm outline-none focus:border-primary transition-colors resize-none placeholder:text-on-surface-variant/50"></textarea>
                </div>

                <!-- Terms -->
                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" name="agree" required
                           class="mt-0.5 rounded border-outline-variant accent-primary w-4 h-4 flex-shrink-0">
                    <span class="text-xs text-on-surface-variant">
                        I agree to the <a href="#" class="text-primary underline">terms & conditions</a> and understand that this is a Phase 1 preview — applications will be reviewed once the program officially launches.
                    </span>
                </label>

                <!-- validation message -->
                <div id="form-error" class="hidden bg-error-container text-on-error-container rounded-xl px-3 py-2 text-xs font-bold"></div>

                <!-- submit -->
                <button type="submit"
                        class="w-full gold-shimmer text-on-secondary-fixed font-black py-4 rounded-2xl text-sm active:scale-95 transition-transform shadow-lg"
                        data-track="click_apply_submit">
                    SUBMIT APPLICATION ✨
                </button>
            </form>
        </div>
    </section>

    <!-- ── TRUST SIGNALS ────────────────────────────────────── -->
    <section class="px-container-margin mb-4">
        <div class="grid grid-cols-3 gap-3 text-center">
            <?php
            $trust = [
                ['icon' => 'verified',    'text' => '157+ Active Creators'],
                ['icon' => 'speed',       'text' => '3-5 Day Review'],
                ['icon' => 'lock',        'text' => 'Info kept private'],
            ];
            foreach ($trust as $t):
            ?>
            <div class="bg-surface-container-low rounded-xl p-3 border border-outline-variant">
                <span class="material-symbols-outlined text-primary text-lg mb-1 block" style="font-variation-settings:'FILL' 1;"><?= $t['icon'] ?></span>
                <p class="text-on-surface-variant text-[10px] font-bold leading-tight"><?= $t['text'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<?php require __DIR__ . '/includes/footer-nav.php'; ?>

<script>
(function () {
    const form    = document.getElementById('apply-form');
    const wrap    = document.getElementById('apply-form-wrap');
    const success = document.getElementById('apply-success');
    const errBox  = document.getElementById('form-error');

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        errBox.classList.add('hidden');

        // basic validation
        const handle = form.handle.value.trim();
        const name   = form.name.value.trim();
        const city   = form.city.value;
        const phone  = form.phone.value.trim();
        const email  = form.email.value.trim();
        const agree  = form.agree.checked;

        if (!handle) { showErr('Please enter your TikTok handle.'); return; }
        if (!name)   { showErr('Please enter your full name.'); return; }
        if (!city)   { showErr('Please select your city.'); return; }
        if (!phone)  { showErr('Please enter your phone number.'); return; }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showErr('Please enter a valid email address.'); return; }
        if (!agree)  { showErr('Please accept the terms & conditions.'); return; }

        // simulate submission (Phase 1 — no backend)
        const btn = form.querySelector('button[type=submit]');
        btn.textContent = 'Submitting…';
        btn.disabled = true;

        const fd = new FormData(form);
        fetch('../api/philippines/apply.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                btn.textContent = 'SUBMIT APPLICATION ✨';
                if (data.ok) {
                    wrap.classList.add('hidden');
                    success.classList.remove('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    showErr(data.message || 'Something went wrong. Please try again.');
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.textContent = 'SUBMIT APPLICATION ✨';
                showErr('Network error. Please check your connection and try again.');
            });
    });

    function showErr(msg) {
        errBox.textContent = '⚠️ ' + msg;
        errBox.classList.remove('hidden');
        errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
})();
</script>

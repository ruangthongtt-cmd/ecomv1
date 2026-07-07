<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('wholesale');
$tiers = getWholesaleTiers();

$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? '')) {
    $stmt = $pdo->prepare("INSERT INTO wholesale_inquiries (company_name, contact_name, email, phone, country, product_interests, estimated_quantity, message) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$_POST['company'] ?? '', $_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['phone'] ?? '', $_POST['country'] ?? '', $_POST['interest'] ?? '', $_POST['quantity'] ?? '0', $_POST['message'] ?? '']);
    $success = true;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="bg-gradient-to-r from-brand-700 to-brand-600 py-12 text-white text-center">
    <div class="max-w-4xl mx-auto px-4">
        <div class="inline-flex items-center gap-2 bg-white/10 px-4 py-1.5 rounded-full text-sm font-semibold mb-4"><i class="fas fa-boxes-stacked"></i> <?= t('wholesale') ?></div>
        <h1 class="font-heading font-black text-3xl md:text-4xl mb-2"><?= t('wholesale') ?> — <?= t('save') ?> up to 40%</h1>
        <p class="text-white/70 text-sm md:text-base">Bulk ordering with competitive pricing. Ship domestically or internationally.</p>
    </div>
</section>

<div class="max-w-6xl mx-auto px-4 py-8">
    <!-- Tiers -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-10">
        <?php foreach ($tiers as $i => $tier): 
            $colors = ['bg-blue-50 border-blue-200 text-blue-700','bg-green-50 border-green-200 text-green-700','bg-purple-50 border-purple-200 text-purple-700','bg-brand-50 border-brand-200 text-brand-700'];
        ?>
        <div class="<?= $colors[$i] ?> border rounded-xl p-4 md:p-5 text-center">
            <div class="text-3xl md:text-4xl font-black mb-1"><?= $tier['discount'] ?>%</div>
            <div class="text-xs font-bold mb-2">DISCOUNT</div>
            <div class="text-sm font-semibold"><?= $tier['label'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Benefits -->
    <div class="grid md:grid-cols-3 gap-4 mb-10">
        <div class="bg-white rounded-xl border border-gray-100 p-5 text-center shadow-sm">
            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mx-auto mb-3"><i class="fas fa-globe text-blue-600 text-xl"></i></div>
            <h3 class="font-bold text-gray-800 mb-1"><?= t('worldwide_ship') ?></h3>
            <p class="text-xs text-gray-400">Ship to 200+ countries with competitive rates</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 p-5 text-center shadow-sm">
            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center mx-auto mb-3"><i class="fas fa-handshake text-green-600 text-xl"></i></div>
            <h3 class="font-bold text-gray-800 mb-1">Dedicated Support</h3>
            <p class="text-xs text-gray-400">Personal account manager for wholesale clients</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 p-5 text-center shadow-sm">
            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center mx-auto mb-3"><i class="fas fa-tags text-purple-600 text-xl"></i></div>
            <h3 class="font-bold text-gray-800 mb-1">Custom Branding</h3>
            <p class="text-xs text-gray-400">Private label and custom packaging available</p>
        </div>
    </div>

    <!-- Inquiry Form -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8 max-w-2xl mx-auto">
        <h2 class="font-heading font-bold text-xl text-gray-800 text-center mb-6 flex items-center justify-center gap-2"><i class="fas fa-paper-plane text-brand-500"></i> Wholesale Inquiry</h2>

        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 text-center mb-4">
            <i class="fas fa-check-circle text-2xl text-green-500 mb-2"></i>
            <p class="font-semibold">Thank you! We'll contact you within 24 hours.</p>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <?php csrf_field(); ?>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Company Name</label>
                    <input type="text" name="company" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Contact Name *</label>
                    <input type="text" name="name" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('email') ?> *</label>
                    <input type="email" name="email" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('phone') ?></label>
                    <input type="tel" name="phone" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('country') ?> *</label>
                    <input type="text" name="country" required class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Est. Quantity</label>
                    <select name="quantity" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        <option value="50">50-99 pcs</option>
                        <option value="100">100-499 pcs</option>
                        <option value="500">500-999 pcs</option>
                        <option value="1000">1,000+ pcs</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Product Interest</label>
                <input type="text" name="interest" placeholder="e.g. Snacks, Beauty, Household..." class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Message</label>
                <textarea name="message" rows="3" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100"></textarea>
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-3 rounded-xl font-bold transition shadow-md flex items-center justify-center gap-2">
                <i class="fas fa-paper-plane"></i> Submit Inquiry
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

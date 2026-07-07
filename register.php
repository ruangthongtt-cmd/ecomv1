<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

customers_ensure_contact_columns();
$redirectPath = auth_safe_redirect_path($_GET['redirect'] ?? 'account.php');

if (isLoggedIn()) {
    redirect(auth_redirect_url($redirectPath));
}

$errors = [];
$contactOptions = order_preferred_contact_options();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'phone' => trim($_POST['phone'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'preferred_contact' => order_normalize_preferred_contact($_POST['preferred_contact'] ?? 'email'),
    ];
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($data['first_name'])) $errors[] = t('first_name') . ' is required';
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = t('email') . ' is invalid';
    if (empty($data['phone'])) $errors[] = t('phone') . ' is required';
    if (strlen($data['password']) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($data['password'] !== $confirm) $errors[] = 'Passwords do not match';

    if (empty($errors)) {
        $result = registerCustomer($data);
        if ($result['success']) {
            loginCustomer($data['email'], $data['password']);
            $_SESSION['flash'] = 'Welcome! Your account has been created.';
            redirect(auth_redirect_url($redirectPath));
        } else {
            $errors[] = $result['error'];
        }
    }
}

$pageTitle = t('register');
require_once __DIR__ . '/includes/header.php';
?>

<div class="min-h-[70vh] flex items-center justify-center py-10 px-4 bg-gray-50">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-brand-600 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-lg">
                <i class="fas fa-user-plus text-2xl text-white"></i>
            </div>
            <h1 class="font-heading font-bold text-2xl text-gray-800"><?= t('create_account') ?></h1>
            <p class="text-gray-400 text-sm mt-1">Join 100 Baht Shop for exclusive deals</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-50 border border-red-200 text-red-600 rounded-xl p-3 mb-4 text-sm">
            <?php foreach ($errors as $err): ?><div class="flex items-center gap-2"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
            <?php csrf_field(); ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('first_name') ?></label>
                    <input type="text" name="first_name" required value="<?= e($_POST['first_name'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('last_name') ?></label>
                    <input type="text" name="last_name" value="<?= e($_POST['last_name'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('email') ?></label>
                <div class="relative">
                    <i class="fas fa-envelope absolute left-3 top-3 text-gray-300"></i>
                    <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('phone') ?> *</label>
                <div class="relative">
                    <i class="fas fa-phone absolute left-3 top-3 text-gray-300"></i>
                    <input type="tel" name="phone" required value="<?= e($_POST['phone'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">Preferred contact</label>
                <?php $prefContact = order_normalize_preferred_contact($_POST['preferred_contact'] ?? 'email'); ?>
                <select name="preferred_contact" class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                    <?php foreach ($contactOptions as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $prefContact === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('country') ?></label>
                <input type="text" name="country" value="<?= e($_POST['country'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100" placeholder="Thailand">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('password') ?></label>
                <div class="relative">
                    <i class="fas fa-lock absolute left-3 top-3 text-gray-300"></i>
                    <input type="password" name="password" required minlength="6"
                        class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('confirm_password') ?></label>
                <div class="relative">
                    <i class="fas fa-lock absolute left-3 top-3 text-gray-300"></i>
                    <input type="password" name="confirm_password" required
                        class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-3 rounded-xl font-bold transition shadow-md flex items-center justify-center gap-2">
                <i class="fas fa-user-plus"></i> <?= t('create_account') ?>
            </button>
        </form>

        <p class="text-center text-sm text-gray-400 mt-4">
            <?= t('already_have_account') ?> <a href="<?= baseUrl() ?>/login.php<?= $redirectPath !== 'account.php' ? '?redirect=' . urlencode($redirectPath) : '' ?>" class="text-brand-600 font-semibold hover:underline"><?= t('login') ?></a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

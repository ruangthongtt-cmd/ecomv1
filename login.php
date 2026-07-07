<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$redirectPath = auth_safe_redirect_path($_GET['redirect'] ?? 'account.php');

if (isLoggedIn()) {
    redirect(auth_redirect_url($redirectPath));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Please refresh and try again.';
    } else {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (loginCustomer($email, $password)) {
        $_SESSION['flash'] = t('welcome_back') . ', ' . $_SESSION['customer_name'] . '!';
        redirect(auth_redirect_url($redirectPath));
    } else {
        $error = 'Invalid email or password';
    }
    }
}

$pageTitle = t('login');
require_once __DIR__ . '/includes/header.php';
?>

<div class="min-h-[70vh] flex items-center justify-center py-10 px-4 bg-gray-50">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-brand-600 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-lg">
                <i class="fas fa-sign-in-alt text-2xl text-white"></i>
            </div>
            <h1 class="font-heading font-bold text-2xl text-gray-800"><?= t('welcome_back') ?></h1>
            <p class="text-gray-400 text-sm mt-1">Sign in to your 100 Baht Shop account</p>
        </div>

        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-600 rounded-xl p-3 mb-4 text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
            <?php csrf_field(); ?>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('email') ?></label>
                <div class="relative">
                    <i class="fas fa-envelope absolute left-3 top-3 text-gray-300"></i>
                    <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" autofocus
                        class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100" placeholder="you@email.com">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('password') ?></label>
                <div class="relative">
                    <i class="fas fa-lock absolute left-3 top-3 text-gray-300"></i>
                    <input type="password" name="password" required
                        class="w-full border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100">
                </div>
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-3 rounded-xl font-bold transition shadow-md flex items-center justify-center gap-2">
                <i class="fas fa-sign-in-alt"></i> <?= t('login') ?>
            </button>
        </form>

        <p class="text-center text-sm text-gray-400 mt-4">
            <?= t('no_account') ?> <a href="<?= baseUrl() ?>/register.php<?= $redirectPath !== 'account.php' ? '?redirect=' . urlencode($redirectPath) : '' ?>" class="text-brand-600 font-semibold hover:underline"><?= t('register') ?></a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

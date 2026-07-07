<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Please refresh and try again.';
    } else {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid username or password';
    }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php $favHref = storefront_favicon_url(); ?>
    <?php if ($favHref): ?>
    <link rel="icon" href="<?= htmlspecialchars($favHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <title>Admin Login | 100 Baht Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php $loginFontHref = admin_ui_font_stylesheet_url(); ?>
    <?php if ($loginFontHref): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($loginFontHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <style>
        html { font-size: <?= admin_ui_font_size_px() ?>px !important; }
        body { font-family: <?= admin_ui_font_family_css() ?>; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-red-800 via-red-700 to-red-900 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <img src="<?= htmlspecialchars(storefront_logo_url()) ?>" alt="Logo" class="h-20 w-auto mx-auto mb-4 drop-shadow-lg">
            <h1 class="text-white text-2xl font-bold">Admin Panel</h1>
            <p class="text-red-200 text-sm mt-1">100 Baht Shop Thailand</p>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 rounded-lg p-3 mb-4 text-sm flex items-center gap-2">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <?php csrf_field(); ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-user mr-1 text-red-500"></i> Username</label>
                    <input type="text" name="username" required autofocus
                        class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-100"
                        placeholder="Enter username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-lock mr-1 text-red-500"></i> Password</label>
                    <input type="password" name="password" required
                        class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-100"
                        placeholder="Enter password">
                </div>
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white py-3 rounded-lg font-semibold transition shadow-md flex items-center justify-center gap-2">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="mt-4 p-3 bg-gray-50 rounded-lg text-xs text-gray-400 text-center">
                <i class="fas fa-info-circle mr-1"></i> Default: admin / password
            </div>
        </div>
    </div>
</body>
</html>

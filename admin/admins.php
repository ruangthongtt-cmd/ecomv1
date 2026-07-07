<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('admin_users');
require_once __DIR__ . '/includes/header.php';

if ($adminRole !== 'admin') {
    echo '<div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-6 text-center"><i class="fas fa-lock text-3xl mb-2 block"></i>' . ($adLang === 'th' ? 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้' : 'You do not have permission to access this page.') . '</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = $adLang === 'th' ? 'การตรวจสอบความปลอดภัยล้มเหลว' : 'Security check failed.';
    } else {
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'save') {
        $name     = trim($_POST['name']);
        $username = trim($_POST['username']);
        $email    = trim($_POST['email']);
        $role     = $_POST['role'];
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $password = trim($_POST['password']);
        $id       = intval($_POST['admin_id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE admin_users SET name=?, username=?, email=?, role=?, is_active=? WHERE id=?");
            $stmt->execute([$name, $username, $email, $role, $isActive, $id]);
            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE admin_users SET password=? WHERE id=?")->execute([$hash, $id]);
            }
            $message = $adLang === 'th' ? 'อัปเดตผู้ดูแลแล้ว!' : 'Admin updated!';
        } else {
            if (!$password) { $message = 'Password is required.'; } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admin_users (name, username, email, role, password, is_active) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$name, $username, $email, $role, $hash, $isActive]);
                $message = $adLang === 'th' ? 'สร้างผู้ดูแลแล้ว!' : 'Admin created!';
            }
        }
    }
    if ($postAction === 'toggle') {
        $id = intval($_POST['admin_id']);
        if ($id !== $_SESSION['admin_id']) {
            $pdo->prepare("UPDATE admin_users SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
            $message = $adLang === 'th' ? 'เปลี่ยนสถานะแล้ว' : 'Status toggled.';
        }
    }
    }
}

$admins = $pdo->query("SELECT * FROM admin_users ORDER BY id")->fetchAll();
$editAdmin = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $editAdmin = $stmt->fetch();
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <span class="text-sm text-gray-500"><i class="fas fa-user-shield mr-1"></i> <?= count($admins) ?> <?= $adLang === 'th' ? 'ผู้ดูแล' : 'admins' ?></span>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> <?= $adLang === 'th' ? 'เพิ่มผู้ดูแล' : 'Add Admin' ?>
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200"><tr>
            <th class="text-left px-4 py-3 font-medium text-gray-500"><?= $adLang === 'th' ? 'ผู้ดูแล' : 'Admin' ?></th>
            <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Username</th>
            <th class="text-center px-4 py-3 font-medium text-gray-500"><?= $adLang === 'th' ? 'บทบาท' : 'Role' ?></th>
            <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><?= $adLang === 'th' ? 'เข้าสู่ระบบล่าสุด' : 'Last Login' ?></th>
            <th class="text-center px-4 py-3 font-medium text-gray-500"><?= $adLang === 'th' ? 'สถานะ' : 'Status' ?></th>
            <th class="text-right px-4 py-3 font-medium text-gray-500"><?= $adLang === 'th' ? 'จัดการ' : 'Actions' ?></th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
        <?php foreach ($admins as $a): ?>
            <tr class="hover:bg-gray-50 <?= !$a['is_active'] ? 'opacity-50' : '' ?>">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center text-white text-xs font-bold shadow
                            <?= $a['role'] === 'admin' ? 'bg-brand-600' : ($a['role'] === 'manager' ? 'bg-blue-600' : 'bg-gray-500') ?>">
                            <?= strtoupper(substr($a['name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="font-semibold text-gray-800"><?= htmlspecialchars($a['name']) ?></div>
                            <div class="text-[10px] text-gray-400"><?= htmlspecialchars($a['email'] ?: '-') ?></div>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 text-gray-500 font-mono text-xs hidden md:table-cell"><?= htmlspecialchars($a['username']) ?></td>
                <td class="px-4 py-3 text-center">
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-bold <?= $a['role'] === 'admin' ? 'bg-red-100 text-red-700' : ($a['role'] === 'manager' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700') ?>">
                        <?= ucfirst($a['role']) ?>
                    </span>
                </td>
                <td class="px-4 py-3 text-xs text-gray-400 hidden md:table-cell"><?= $a['last_login'] ? date('M j, Y H:i', strtotime($a['last_login'])) : '-' ?></td>
                <td class="px-4 py-3 text-center"><span class="inline-block w-2.5 h-2.5 rounded-full <?= $a['is_active'] ? 'bg-green-500' : 'bg-gray-300' ?>"></span></td>
                <td class="px-4 py-3 text-right">
                    <div class="flex items-center justify-end gap-0.5">
                        <a href="?edit=<?= $a['id'] ?>" class="p-2 text-gray-400 hover:text-blue-600 transition"><i class="fas fa-pen-to-square"></i></a>
                        <?php if ($a['id'] !== $_SESSION['admin_id']): ?>
                        <form method="POST" class="inline"><?php csrf_field(); ?><input type="hidden" name="form_action" value="toggle"><input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
                            <button type="submit" class="p-2 transition <?= $a['is_active'] ? 'text-green-500' : 'text-gray-400' ?>"><i class="fas fa-toggle-<?= $a['is_active'] ? 'on' : 'off' ?>"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php else: ?>
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="admins.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editAdmin ? ($adLang === 'th' ? 'แก้ไขผู้ดูแล' : 'Edit Admin') : ($adLang === 'th' ? 'เพิ่มผู้ดูแลใหม่' : 'Add New Admin') ?></h2>
    </div>

    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($editAdmin): ?><input type="hidden" name="admin_id" value="<?= $editAdmin['id'] ?>"><?php endif; ?>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-user text-brand-600 mr-1"></i> <?= $adLang === 'th' ? 'ชื่อ' : 'Full Name' ?></label>
                <input type="text" name="name" required value="<?= htmlspecialchars($editAdmin['name'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-at text-blue-500 mr-1"></i> Username</label>
                <input type="text" name="username" required value="<?= htmlspecialchars($editAdmin['username'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-envelope text-gray-400 mr-1"></i> Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($editAdmin['email'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-shield-halved text-purple-500 mr-1"></i> <?= $adLang === 'th' ? 'บทบาท' : 'Role' ?></label>
                <select name="role" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                    <option value="staff" <?= ($editAdmin['role'] ?? '') === 'staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="manager" <?= ($editAdmin['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
                    <option value="admin" <?= ($editAdmin['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-lock text-orange-500 mr-1"></i> <?= $adLang === 'th' ? 'รหัสผ่าน' : 'Password' ?> <?= $editAdmin ? ($adLang === 'th' ? '(ว่างไว้ = ไม่เปลี่ยน)' : '(leave empty to keep current)') : '' ?></label>
                <input type="password" name="password" <?= $editAdmin ? '' : 'required' ?>
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= ($editAdmin['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
            <span><i class="fas fa-eye text-green-500 mr-1"></i> <?= at('active') ?></span>
        </label>
        <div class="flex items-center gap-3 pt-4 border-t">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= $editAdmin ? at('update') : at('create') ?>
            </button>
            <a href="admins.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm"><?= at('cancel') ?></a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

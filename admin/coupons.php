<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('coupons');
require_once __DIR__ . '/includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = $adLang === 'th' ? 'การตรวจสอบความปลอดภัยล้มเหลว' : 'Security check failed.';
    } else {
    $postAction = $_POST['form_action'] ?? '';
    if ($postAction === 'save') {
        $data = [
            'code'          => strtoupper(trim($_POST['code'])),
            'description'   => trim($_POST['description']),
            'discount_type' => $_POST['discount_type'],
            'discount_value'=> floatval($_POST['discount_value']),
            'min_order'     => floatval($_POST['min_order']) ?: 0,
            'max_uses'      => intval($_POST['max_uses']) ?: null,
            'start_date'    => $_POST['start_date'] ?: null,
            'end_date'      => $_POST['end_date'] ?: null,
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        ];
        $id = intval($_POST['coupon_id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE coupons SET code=?, description=?, discount_type=?, discount_value=?, min_order=?, max_uses=?, start_date=?, end_date=?, is_active=? WHERE id=?");
            $stmt->execute([...array_values($data), $id]);
            $message = $adLang === 'th' ? 'อัปเดตคูปองแล้ว!' : 'Coupon updated!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO coupons (code, description, discount_type, discount_value, min_order, max_uses, start_date, end_date, is_active) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute(array_values($data));
            $message = $adLang === 'th' ? 'สร้างคูปองแล้ว!' : 'Coupon created!';
        }
    }
    if ($postAction === 'delete') {
        $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([intval($_POST['coupon_id'])]);
        $message = $adLang === 'th' ? 'ลบคูปองแล้ว' : 'Coupon deleted.';
    }
    if ($postAction === 'toggle') {
        $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([intval($_POST['coupon_id'])]);
        $message = $adLang === 'th' ? 'เปลี่ยนสถานะแล้ว' : 'Status toggled.';
    }
    }
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
$editCoupon = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $editCoupon = $stmt->fetch();
}
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_GET['edit']) ? 'edit' : 'list');
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Coupon List -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <span class="text-sm text-gray-500"><i class="fas fa-ticket mr-1"></i> <?= count($coupons) ?> <?= $adLang === 'th' ? 'คูปอง' : 'coupons' ?></span>
    <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
        <i class="fas fa-plus"></i> <?= $adLang === 'th' ? 'เพิ่มคูปอง' : 'Add Coupon' ?>
    </a>
</div>

<?php if (empty($coupons)): ?>
<div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
    <i class="fas fa-ticket text-4xl text-gray-300 mb-3 block"></i>
    <p class="text-gray-400 mb-3"><?= $adLang === 'th' ? 'ยังไม่มีคูปอง' : 'No coupons yet' ?></p>
    <a href="?action=add" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-plus mr-1"></i><?= $adLang === 'th' ? 'สร้างคูปองแรก' : 'Create First Coupon' ?></a>
</div>
<?php else: ?>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    <?php foreach ($coupons as $c):
        $isExpired = $c['end_date'] && strtotime($c['end_date']) < time();
        $isMaxed   = $c['max_uses'] && $c['used_count'] >= $c['max_uses'];
    ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden <?= (!$c['is_active'] || $isExpired || $isMaxed) ? 'opacity-60' : '' ?>">
        <div class="bg-gradient-to-r from-brand-600 to-brand-700 p-4 text-white relative">
            <div class="absolute top-2 right-2 flex gap-1">
                <?php if (!$c['is_active']): ?><span class="bg-gray-500 text-white text-[9px] px-1.5 py-0.5 rounded-full font-bold"><?= at('inactive') ?></span><?php endif; ?>
                <?php if ($isExpired): ?><span class="bg-black/30 text-white text-[9px] px-1.5 py-0.5 rounded-full font-bold"><?= $adLang === 'th' ? 'หมดอายุ' : 'Expired' ?></span><?php endif; ?>
            </div>
            <div class="text-[10px] text-white/60 font-medium mb-1"><?= $adLang === 'th' ? 'รหัสคูปอง' : 'COUPON CODE' ?></div>
            <div class="text-xl font-black tracking-wider border-2 border-dashed border-white/30 rounded-lg px-3 py-1.5 inline-block"><?= htmlspecialchars($c['code']) ?></div>
            <div class="mt-2 text-2xl font-black">
                <?php if ($c['discount_type'] === 'percentage'): ?>
                    <?= number_format($c['discount_value']) ?>% OFF
                <?php else: ?>
                    ฿<?= number_format($c['discount_value']) ?> OFF
                <?php endif; ?>
            </div>
        </div>
        <div class="p-4 space-y-2">
            <?php if ($c['description']): ?><p class="text-xs text-gray-500"><?= htmlspecialchars($c['description']) ?></p><?php endif; ?>
            <div class="grid grid-cols-2 gap-2 text-[11px] text-gray-500">
                <div><i class="fas fa-shopping-cart mr-1 text-gray-400"></i><?= $adLang === 'th' ? 'ขั้นต่ำ' : 'Min' ?>: ฿<?= number_format($c['min_order']) ?></div>
                <div><i class="fas fa-users mr-1 text-gray-400"></i><?= $adLang === 'th' ? 'ใช้แล้ว' : 'Used' ?>: <?= $c['used_count'] ?>/<?= $c['max_uses'] ?: '∞' ?></div>
                <?php if ($c['start_date']): ?><div><i class="fas fa-calendar-plus mr-1 text-gray-400"></i><?= $c['start_date'] ?></div><?php endif; ?>
                <?php if ($c['end_date']): ?><div><i class="fas fa-calendar-minus mr-1 text-gray-400"></i><?= $c['end_date'] ?></div><?php endif; ?>
            </div>
            <div class="flex items-center justify-end gap-1 pt-2 border-t border-gray-100">
                <form method="POST" class="inline"><?php csrf_field(); ?><input type="hidden" name="form_action" value="toggle"><input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                    <button type="submit" class="p-2 transition <?= $c['is_active'] ? 'text-green-500' : 'text-gray-400' ?>" title="Toggle"><i class="fas fa-toggle-<?= $c['is_active'] ? 'on' : 'off' ?>"></i></button>
                </form>
                <a href="?edit=<?= $c['id'] ?>" class="p-2 text-gray-400 hover:text-blue-600 transition"><i class="fas fa-pen-to-square"></i></a>
                <form method="POST" class="inline" onsubmit="return confirmDelete()"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                    <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition"><i class="fas fa-trash-alt"></i></button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php else: ?>
<!-- Add/Edit Form -->
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="coupons.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editCoupon ? ($adLang === 'th' ? 'แก้ไขคูปอง' : 'Edit Coupon') : ($adLang === 'th' ? 'สร้างคูปองใหม่' : 'Create New Coupon') ?></h2>
    </div>

    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($editCoupon): ?><input type="hidden" name="coupon_id" value="<?= $editCoupon['id'] ?>"><?php endif; ?>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-ticket text-brand-600 mr-1"></i> <?= $adLang === 'th' ? 'รหัสคูปอง' : 'Coupon Code' ?></label>
                <input type="text" name="code" required value="<?= htmlspecialchars($editCoupon['code'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm uppercase font-bold tracking-wider focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="e.g. SAVE20">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-percent text-green-500 mr-1"></i> <?= $adLang === 'th' ? 'ประเภทส่วนลด' : 'Discount Type' ?></label>
                <select name="discount_type" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white focus:border-brand-600">
                    <option value="percentage" <?= ($editCoupon['discount_type'] ?? '') === 'percentage' ? 'selected' : '' ?>><?= $adLang === 'th' ? 'เปอร์เซ็นต์ (%)' : 'Percentage (%)' ?></option>
                    <option value="fixed" <?= ($editCoupon['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>><?= $adLang === 'th' ? 'จำนวนเงิน (฿)' : 'Fixed Amount (฿)' ?></option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-coins text-yellow-500 mr-1"></i> <?= $adLang === 'th' ? 'มูลค่าส่วนลด' : 'Discount Value' ?></label>
                <input type="number" name="discount_value" step="0.01" required value="<?= $editCoupon['discount_value'] ?? '' ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-shopping-cart text-blue-500 mr-1"></i> <?= $adLang === 'th' ? 'ยอดสั่งซื้อขั้นต่ำ (฿)' : 'Min Order (฿)' ?></label>
                <input type="number" name="min_order" step="0.01" value="<?= $editCoupon['min_order'] ?? 0 ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-hashtag text-purple-500 mr-1"></i> <?= $adLang === 'th' ? 'จำนวนครั้งที่ใช้ได้' : 'Max Uses' ?></label>
                <input type="number" name="max_uses" value="<?= $editCoupon['max_uses'] ?? '' ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600" placeholder="<?= $adLang === 'th' ? 'ว่างไว้ = ไม่จำกัด' : 'Leave empty = unlimited' ?>">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-calendar-plus text-green-500 mr-1"></i> <?= $adLang === 'th' ? 'วันเริ่มต้น' : 'Start Date' ?></label>
                <input type="date" name="start_date" value="<?= $editCoupon['start_date'] ?? '' ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-calendar-minus text-red-500 mr-1"></i> <?= $adLang === 'th' ? 'วันหมดอายุ' : 'End Date' ?></label>
                <input type="date" name="end_date" value="<?= $editCoupon['end_date'] ?? '' ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-align-left text-gray-400 mr-1"></i> <?= $adLang === 'th' ? 'คำอธิบาย' : 'Description' ?></label>
            <input type="text" name="description" value="<?= htmlspecialchars($editCoupon['description'] ?? '') ?>"
                class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
        </div>
        <label class="flex items-center gap-2 text-sm cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= ($editCoupon['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
            <span><i class="fas fa-eye text-green-500 mr-1"></i> <?= at('active') ?></span>
        </label>
        <div class="flex items-center gap-3 pt-4 border-t">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= $editCoupon ? at('update') : at('create') ?>
            </button>
            <a href="coupons.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm"><?= at('cancel') ?></a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

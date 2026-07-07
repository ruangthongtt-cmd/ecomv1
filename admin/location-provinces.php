<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = at('location_provinces');
require_once __DIR__ . '/includes/header.php';

$message = '';
$msgType = 'success';
$tableOk = store_location_provinces_table_exists();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableOk) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
        $msgType = 'error';
    } else {
        $postAction = $_POST['form_action'] ?? '';

        if ($postAction === 'delete') {
            $id = (int) ($_POST['province_id'] ?? 0);
            if ($id > 0) {
                $st = $pdo->prepare('SELECT slug FROM store_location_provinces WHERE id = ?');
                $st->execute([$id]);
                $slug = trim((string) ($st->fetchColumn() ?: ''));
                if ($slug === 'other') {
                    $message = at('location_province_reserved');
                    $msgType = 'error';
                } elseif ($slug !== '') {
                    if (store_locations_table_exists()) {
                        $pdo->prepare('UPDATE store_locations SET province_key = ?, updated_at = NOW() WHERE province_key = ?')->execute(['other', $slug]);
                    }
                    $pdo->prepare('DELETE FROM store_location_provinces WHERE id = ?')->execute([$id]);
                    $message = at('location_province_deleted');
                }
            }
        } elseif ($postAction === 'toggle_active') {
            $id = (int) ($_POST['province_id'] ?? 0);
            if ($id > 0) {
                $st = $pdo->prepare('SELECT slug FROM store_location_provinces WHERE id = ?');
                $st->execute([$id]);
                if (trim((string) ($st->fetchColumn() ?: '')) === 'other') {
                    $message = at('location_province_other_always_on');
                    $msgType = 'error';
                } else {
                    $pdo->exec('UPDATE store_location_provinces SET is_active = 1 - is_active, updated_at = NOW() WHERE id = ' . (int) $id);
                    $message = at('location_province_status_ok');
                }
            }
        } elseif ($postAction === 'save') {
            $id = (int) ($_POST['province_id'] ?? 0);
            $slugIn = trim($_POST['slug'] ?? '');
            $nameEn = trim($_POST['name_en'] ?? '');
            $nameTh = trim($_POST['name_th'] ?? '');
            $nameCn = trim($_POST['name_cn'] ?? '');
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $isActive = !empty($_POST['is_active']) ? 1 : 0;

            $oldSlug = '';
            if ($id > 0) {
                $st = $pdo->prepare('SELECT slug FROM store_location_provinces WHERE id = ?');
                $st->execute([$id]);
                $oldSlug = trim((string) ($st->fetchColumn() ?: ''));
            }

            if ($oldSlug === 'other') {
                $slug = 'other';
            } else {
                $slug = $slugIn !== '' ? admin_store_location_province_unique_slug($slugIn, $id > 0 ? $id : null) : admin_store_location_province_unique_slug($nameEn !== '' ? $nameEn : 'area', $id > 0 ? $id : null);
            }

            if ($oldSlug === 'other' && !$isActive) {
                $isActive = 1;
            }

            if ($id > 0) {
                if ($oldSlug !== '' && $oldSlug !== 'other' && $slug !== $oldSlug && store_locations_table_exists()) {
                    $pdo->prepare('UPDATE store_locations SET province_key = ?, updated_at = NOW() WHERE province_key = ?')->execute([$slug, $oldSlug]);
                }
                $pdo->prepare('UPDATE store_location_provinces SET slug=?, name_en=?, name_th=?, name_cn=?, sort_order=?, is_active=?, updated_at=NOW() WHERE id=?')
                    ->execute([$slug, $nameEn, $nameTh, $nameCn, $sortOrder, $isActive, $id]);
                $message = at('location_province_updated');
            } else {
                $pdo->prepare('INSERT INTO store_location_provinces (slug, name_en, name_th, name_cn, sort_order, is_active) VALUES (?,?,?,?,?,?)')
                    ->execute([$slug, $nameEn, $nameTh, $nameCn, $sortOrder, $isActive]);
                $message = at('location_province_created');
            }
        }
    }
}

$rows = [];
if ($tableOk) {
    $rows = $pdo->query('SELECT * FROM store_location_provinces ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
}

$editRow = null;
if ($tableOk && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM store_location_provinces WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editRow = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
$isAdd = isset($_GET['action']) && $_GET['action'] === 'add';
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($message, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>, <?= $msgType === 'error' ? "'error'" : "'success'" ?>));</script>
<?php endif; ?>

<?php if (!$tableOk): ?>
<div class="max-w-3xl bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-6 text-sm">
    <p class="font-bold mb-2">Table <code class="bg-amber-100 px-1 rounded">store_location_provinces</code> not found</p>
    <p>Run <code class="bg-amber-100 px-1 rounded">database_store_location_provinces.sql</code> in phpMyAdmin, then refresh.</p>
</div>
<?php require_once __DIR__ . '/includes/footer.php';
exit;
endif; ?>

<?php if ($editRow || $isAdd): ?>
<div class="max-w-2xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="location-provinces.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $editRow ? at('location_province_edit') : at('location_province_add') ?></h2>
    </div>

    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($editRow): ?><input type="hidden" name="province_id" value="<?= (int) $editRow['id'] ?>"><?php endif; ?>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><?= at('location_province_slug') ?></label>
            <input type="text" name="slug" value="<?= htmlspecialchars($editRow['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono"
                <?= ($editRow && ($editRow['slug'] ?? '') === 'other') ? 'readonly' : '' ?>
                placeholder="e.g. udon_thani" required>
            <p class="text-xs text-gray-400 mt-1"><?= at('location_province_slug_hint') ?></p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name (EN)</label>
                <input type="text" name="name_en" value="<?= htmlspecialchars($editRow['name_en'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name (TH)</label>
                <input type="text" name="name_th" value="<?= htmlspecialchars($editRow['name_th'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name (CN)</label>
                <input type="text" name="name_cn" value="<?= htmlspecialchars($editRow['name_cn'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex flex-wrap gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><?= at('sort_order') ?></label>
                <input type="number" name="sort_order" value="<?= (int) ($editRow['sort_order'] ?? 0) ?>" class="w-32 border border-gray-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <?php if ($editRow && ($editRow['slug'] ?? '') === 'other'): ?>
            <input type="hidden" name="is_active" value="1">
            <p class="text-sm text-gray-600 mt-6"><?= at('active') ?>: <strong>on</strong> (<?= at('location_province_other_note') ?>)</p>
            <?php else: ?>
            <label class="inline-flex items-center gap-2 mt-7 text-sm">
                <input type="checkbox" name="is_active" value="1" <?= (($editRow['is_active'] ?? 1) == 1) ? 'checked' : '' ?>>
                <?= at('active') ?>
            </label>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                <i class="fas fa-save"></i> <?= at('save') ?>
            </button>
            <a href="location-provinces.php" class="px-6 py-2.5 rounded-xl border border-gray-200 text-sm text-gray-600 hover:bg-gray-50"><?= at('cancel') ?></a>
        </div>
    </form>
</div>

<?php else: ?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h2 class="font-bold text-gray-800 text-lg"><?= at('location_provinces') ?></h2>
        <p class="text-sm text-gray-500 mt-1"><?= at('location_provinces_blurb') ?></p>
    </div>
    <a href="location-provinces.php?action=add" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-xl text-sm font-medium shadow">
        <i class="fas fa-plus"></i> <?= at('add') ?>
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold"><?= at('sort_order') ?></th>
                    <th class="px-4 py-3 font-semibold">Slug</th>
                    <th class="px-4 py-3 font-semibold">EN / TH</th>
                    <th class="px-4 py-3 font-semibold"><?= at('active') ?></th>
                    <th class="px-4 py-3 font-semibold text-right"><?= at('edit') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?>
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">—</td></tr>
                <?php else: ?>
                <?php foreach ($rows as $r): ?>
                <tr class="hover:bg-gray-50/80">
                    <td class="px-4 py-3"><?= (int) $r['sort_order'] ?></td>
                    <td class="px-4 py-3 font-mono text-xs"><?= htmlspecialchars($r['slug']) ?></td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800"><?= htmlspecialchars($r['name_en']) ?></div>
                        <div class="text-xs text-gray-500"><?= htmlspecialchars($r['name_th']) ?></div>
                    </td>
                    <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full <?= !empty($r['is_active']) ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' ?>"><?= !empty($r['is_active']) ? 'on' : 'off' ?></span></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="location-provinces.php?edit=<?= (int) $r['id'] ?>" class="text-brand-600 hover:underline mr-2"><?= at('edit') ?></a>
                        <?php if (($r['slug'] ?? '') !== 'other'): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Toggle?');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="toggle_active">
                            <input type="hidden" name="province_id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="text-amber-600 hover:underline mr-2 text-xs">Toggle</button>
                        </form>
                        <form method="POST" class="inline" onsubmit="return confirmDelete('<?= at('location_province_delete_confirm') ?>');">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="province_id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="text-red-500 hover:underline text-xs"><?= at('delete') ?></button>
                        </form>
                        <?php else: ?>
                        <span class="text-xs text-gray-400">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

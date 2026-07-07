<?php
/**
 * admin/erp-category-map.php — Match ERP cat_id/subcat_id to local categories.
 *
 * The sync writes any unmapped ERP category it encounters into erp_category_map
 * with local_category_id = NULL. This page lists them and lets the admin pick the
 * matching local category. Mapped products will land in the correct category on
 * the next sync (existing rows keep their current category until you reassign).
 */

$pageTitle = 'ERP Category Mapping';
require_once __DIR__ . '/includes/header.php';

$flash = '';
$flashType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $flash = 'Security check failed. Please refresh and try again.';
        $flashType = 'error';
    } else {
        $mappings = $_POST['mapping'] ?? [];
        $stmt = $pdo->prepare('UPDATE erp_category_map SET local_category_id = ? WHERE id = ?');
        $count = 0;
        foreach ($mappings as $id => $localId) {
            $id = (int) $id;
            $localId = (int) $localId;
            if ($id <= 0) continue;
            $stmt->execute([$localId > 0 ? $localId : null, $id]);
            $count++;
        }
        $flash = $count . ' mapping(s) saved.';
    }
}

$categories = $pdo->query('SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
$rows = $pdo->query('
    SELECT m.*, c.name AS local_name
      FROM erp_category_map m
      LEFT JOIN categories c ON c.id = m.local_category_id
     ORDER BY (m.local_category_id IS NULL) DESC, m.erp_cat_id, m.erp_subcat_id
')->fetchAll();

$unmapped = 0;
foreach ($rows as $r) {
    if (empty($r['local_category_id'])) $unmapped++;
}
?>

<?php if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($flash) ?>, <?= json_encode($flashType) ?>));</script>
<?php endif; ?>

<div class="max-w-5xl mx-auto space-y-4">
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm p-5">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-white" style="background:#059669"><i class="fas fa-link"></i></div>
            <div class="flex-1">
                <h2 class="font-bold text-gray-800">ERP ↔ Web category mapping</h2>
                <p class="text-xs text-gray-500 mt-0.5">When the sync sees a new ERP category, it shows up here. Pick the matching storefront category so the next sync stops using the fallback bucket.</p>
                <div class="text-xs mt-2">
                    <span class="px-2 py-0.5 rounded-full font-bold text-[10px] uppercase <?= $unmapped > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' ?>">
                        <?= $unmapped > 0 ? $unmapped . ' unmapped' : 'all mapped' ?>
                    </span>
                    <a href="erp-status.php" class="ml-3 text-cyan-700 hover:underline"><i class="fas fa-arrow-left mr-1"></i> Back to ERP Sync</a>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <?php csrf_field(); ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-2 text-left">ERP cat / subcat</th>
                        <th class="px-4 py-2 text-left">ERP label</th>
                        <th class="px-4 py-2 text-left">Map to local category</th>
                        <th class="px-4 py-2 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($rows)): ?>
                    <tr><td colspan="4" class="px-4 py-10 text-center text-gray-400">No ERP categories seen yet. Run a sync first.</td></tr>
                    <?php else: foreach ($rows as $r): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono text-xs text-gray-600">
                            <?= (int) $r['erp_cat_id'] ?> / <?= (int) $r['erp_subcat_id'] ?>
                        </td>
                        <td class="px-4 py-2 text-gray-700"><?= htmlspecialchars((string) ($r['erp_label'] ?? '')) ?></td>
                        <td class="px-4 py-2">
                            <select name="mapping[<?= (int) $r['id'] ?>]" class="w-full max-w-xs border border-gray-200 rounded-lg px-3 py-1.5 text-sm">
                                <option value="0">— fallback / unmapped —</option>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($r['local_category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="px-4 py-2">
                            <?php if (!empty($r['local_category_id'])): ?>
                            <span class="text-xs text-emerald-700 font-semibold"><i class="fas fa-check-circle mr-1"></i> Mapped to <?= htmlspecialchars((string) ($r['local_name'] ?? '?')) ?></span>
                            <?php else: ?>
                            <span class="text-xs text-amber-700 font-semibold"><i class="fas fa-exclamation-circle mr-1"></i> Using fallback</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (!empty($rows)): ?>
        <div class="px-5 py-3 border-t border-gray-100 bg-gray-50 text-right">
            <button type="submit" class="px-5 py-2.5 rounded-lg text-white text-sm font-bold shadow" style="background:#059669">
                <i class="fas fa-save mr-1"></i> Save mappings
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

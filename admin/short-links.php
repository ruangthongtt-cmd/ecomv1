<?php
$pageTitle = 'Short Links';
require_once __DIR__ . '/includes/header.php';

$th = $adLang === 'th';
$message = '';
$msgType = 'success';

short_links_ensure_tables();

if (!short_links_table_exists()) {
    ?>
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-6 max-w-2xl">
        <h2 class="font-bold text-amber-900 mb-2"><i class="fas fa-database mr-2"></i><?= $th ? 'ต้องรัน SQL ก่อน' : 'Database migration required' ?></h2>
        <p class="text-sm text-amber-800 mb-3"><?= $th ? 'รันไฟล์' : 'Run' ?> <code class="bg-white px-1 rounded">database_short_links.sql</code> <?= $th ? 'ใน phpMyAdmin หรือ MySQL ก่อนใช้งาน' : 'in phpMyAdmin or MySQL first.' ?></p>
        <pre class="text-xs bg-white border border-amber-100 rounded-lg p-3 overflow-x-auto">mysql -u root bahtshop_ecom &lt; database_short_links.sql</pre>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

function admin_short_link_clean_utm(?string $value): ?string {
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9_.~-]+/', '-', $value) ?: '';

    return substr(trim($value, '-'), 0, 80) ?: null;
}

function admin_short_link_datetime(?string $value): ?string {
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return null;
    }

    return date('Y-m-d H:i:s', $ts);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = $th ? 'การตรวจสอบความปลอดภัยล้มเหลว' : 'Security check failed.';
        $msgType = 'error';
    } else {
        $action = (string) ($_POST['form_action'] ?? '');
        $id = (int) ($_POST['link_id'] ?? 0);

        if ($action === 'save') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $destination = trim((string) ($_POST['destination_url'] ?? ''));
            $slugInput = trim((string) ($_POST['slug'] ?? ''));
            $slug = $slugInput !== '' ? short_link_normalize_slug($slugInput) : short_link_make_unique_slug($title ?: $destination, $id);

            if ($title === '') {
                $message = $th ? 'กรุณาใส่ชื่อแคมเปญ' : 'Please enter a campaign title.';
                $msgType = 'error';
            } elseif (!short_link_is_safe_destination($destination)) {
                $message = $th ? 'Destination URL ไม่ถูกต้องหรือไม่อยู่ในโดเมนที่อนุญาต' : 'Destination URL is invalid or not in an allowed host.';
                $msgType = 'error';
            } elseif ($slug === '' || !short_link_slug_available($slug, $id)) {
                $message = $th ? 'Slug นี้ใช้ไม่ได้หรือซ้ำแล้ว' : 'This slug is invalid or already used.';
                $msgType = 'error';
            } else {
                $data = [
                    'slug' => $slug,
                    'title' => $title,
                    'destination_url' => $destination,
                    'utm_source' => admin_short_link_clean_utm($_POST['utm_source'] ?? ''),
                    'utm_medium' => admin_short_link_clean_utm($_POST['utm_medium'] ?? ''),
                    'utm_campaign' => admin_short_link_clean_utm($_POST['utm_campaign'] ?? ''),
                    'utm_content' => admin_short_link_clean_utm($_POST['utm_content'] ?? ''),
                    'utm_term' => admin_short_link_clean_utm($_POST['utm_term'] ?? ''),
                    'notes' => trim((string) ($_POST['notes'] ?? '')) ?: null,
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                    'expires_at' => admin_short_link_datetime($_POST['expires_at'] ?? ''),
                ];

                if ($id > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE short_links
                         SET slug=?, title=?, destination_url=?, utm_source=?, utm_medium=?, utm_campaign=?,
                             utm_content=?, utm_term=?, notes=?, is_active=?, expires_at=?
                         WHERE id=?'
                    );
                    $stmt->execute([...array_values($data), $id]);
                    $message = $th ? 'อัปเดต Short Link แล้ว' : 'Short link updated.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO short_links
                            (slug, title, destination_url, utm_source, utm_medium, utm_campaign, utm_content,
                             utm_term, notes, is_active, expires_at, created_by)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
                    );
                    $stmt->execute([...array_values($data), (int) ($_SESSION['admin_id'] ?? 0)]);
                    $message = $th ? 'สร้าง Short Link แล้ว' : 'Short link created.';
                }
            }
        }

        if ($action === 'toggle') {
            $pdo->prepare('UPDATE short_links SET is_active = NOT is_active WHERE id = ?')->execute([$id]);
            $message = $th ? 'เปลี่ยนสถานะแล้ว' : 'Status toggled.';
        }

        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM short_links WHERE id = ?')->execute([$id]);
            $message = $th ? 'ลบ Short Link แล้ว' : 'Short link deleted.';
        }
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM short_links WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

$action = isset($_GET['action']) ? (string) $_GET['action'] : ($edit ? 'edit' : 'list');
$range = $_GET['range'] ?? '30d';
$days = match ($range) {
    'today' => 0,
    '7d' => 6,
    '90d' => 89,
    default => 29,
};
$from = date('Y-m-d 00:00:00', strtotime('-' . $days . ' days'));
$links = $pdo->query(
    "SELECT l.*,
            COUNT(c.id) AS clicks,
            COUNT(DISTINCT c.visitor_id) AS visitors,
            MAX(c.created_at) AS last_click
     FROM short_links l
     LEFT JOIN short_link_clicks c ON c.short_link_id = l.id AND c.created_at >= " . $pdo->quote($from) . "
     GROUP BY l.id
     ORDER BY l.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

$selected = null;
if (isset($_GET['report'])) {
    foreach ($links as $row) {
        if ((int) $row['id'] === (int) $_GET['report']) {
            $selected = $row;
            break;
        }
    }
}
if ($selected === null && !empty($links)) {
    $selected = $links[0];
}

$deviceRows = $refRows = [];
if ($selected && short_link_clicks_table_exists()) {
    $st = $pdo->prepare(
        "SELECT COALESCE(device, 'unknown') AS label, COUNT(*) AS total
         FROM short_link_clicks
         WHERE short_link_id = ? AND created_at >= ?
         GROUP BY label ORDER BY total DESC"
    );
    $st->execute([(int) $selected['id'], $from]);
    $deviceRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $st = $pdo->prepare(
        "SELECT
            CASE
                WHEN referrer IS NULL OR referrer = '' THEN 'direct'
                ELSE SUBSTRING_INDEX(REPLACE(REPLACE(referrer, 'https://', ''), 'http://', ''), '/', 1)
            END AS label,
            COUNT(*) AS total
         FROM short_link_clicks
         WHERE short_link_id = ? AND created_at >= ?
         GROUP BY label ORDER BY total DESC LIMIT 8"
    );
    $st->execute([(int) $selected['id'], $from]);
    $refRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>', '<?= $msgType ?>'));</script>
<?php endif; ?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div>
        <h2 class="font-bold text-gray-800 text-lg"><i class="fas fa-link text-brand-600 mr-1"></i> Short Links + UTM</h2>
        <p class="text-xs text-gray-400"><?= $th ? 'สร้างลิงก์สั้น, UTM และ QR พร้อมวัดผลในระบบเดียว' : 'Create short links, UTM tags and QR codes in one place.' ?></p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="?range=today" class="px-3 py-2 rounded-lg text-xs font-bold <?= $range === 'today' ? 'bg-gray-800 text-white' : 'bg-white border text-gray-600' ?>">Today</a>
        <a href="?range=7d" class="px-3 py-2 rounded-lg text-xs font-bold <?= $range === '7d' ? 'bg-gray-800 text-white' : 'bg-white border text-gray-600' ?>">7d</a>
        <a href="?range=30d" class="px-3 py-2 rounded-lg text-xs font-bold <?= !in_array($range, ['today','7d','90d'], true) ? 'bg-gray-800 text-white' : 'bg-white border text-gray-600' ?>">30d</a>
        <a href="?range=90d" class="px-3 py-2 rounded-lg text-xs font-bold <?= $range === '90d' ? 'bg-gray-800 text-white' : 'bg-white border text-gray-600' ?>">90d</a>
        <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-xl text-sm font-medium shadow"><i class="fas fa-plus mr-1"></i><?= $th ? 'สร้างลิงก์' : 'Create Link' ?></a>
    </div>
</div>

<?php if ($action === 'add' || $action === 'edit'): ?>
<?php $row = $edit ?: ['is_active' => 1, 'destination_url' => '/', 'utm_medium' => 'qr']; ?>
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="short-links.php" class="text-gray-400 hover:text-brand-600"><i class="fas fa-arrow-left"></i></a>
        <h3 class="font-bold text-gray-800"><?= $edit ? ($th ? 'แก้ไข Short Link' : 'Edit Short Link') : ($th ? 'สร้าง Short Link' : 'Create Short Link') ?></h3>
    </div>
    <form method="POST" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5" id="shortLinkForm">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save">
        <?php if ($edit): ?><input type="hidden" name="link_id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Campaign Title</label>
                <input name="title" required value="<?= e($row['title'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600" placeholder="June Brochure QR">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
                <div class="flex rounded-lg border border-gray-200 overflow-hidden">
                    <span class="bg-gray-50 px-3 py-2.5 text-xs text-gray-500 whitespace-nowrap"><?= e(rtrim(baseUrl(), '/')) ?>/s/</span>
                    <input name="slug" value="<?= e($row['slug'] ?? '') ?>" class="flex-1 px-3 py-2.5 text-sm outline-none" placeholder="auto if empty">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Destination URL</label>
            <input name="destination_url" required value="<?= e($row['destination_url'] ?? '/') ?>" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600" placeholder="/brochure.php or https://100bahtshopthailand.com/products.php">
            <p class="text-[11px] text-gray-400 mt-1"><?= $th ? 'รองรับ URL ในเว็บนี้ หรือ host ที่เพิ่มใน setting short_links_allowed_hosts' : 'Allows same-site paths/URLs, plus hosts in short_links_allowed_hosts setting.' ?></p>
        </div>

        <div class="grid sm:grid-cols-5 gap-3">
            <?php foreach (['source' => 'facebook', 'medium' => 'qr', 'campaign' => 'june_brochure', 'content' => 'poster_a', 'term' => ''] as $key => $placeholder): ?>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1">utm_<?= $key ?></label>
                <input name="utm_<?= $key ?>" value="<?= e($row['utm_' . $key] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" placeholder="<?= e($placeholder) ?>">
            </div>
            <?php endforeach; ?>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Expires At</label>
                <input type="datetime-local" name="expires_at" value="<?= !empty($row['expires_at']) ? e(date('Y-m-d\TH:i', strtotime($row['expires_at']))) : '' ?>" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <input name="notes" value="<?= e($row['notes'] ?? '') ?>" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm" placeholder="Where this QR/link will be used">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" <?= (int) ($row['is_active'] ?? 1) === 1 ? 'checked' : '' ?> class="rounded text-brand-600">
            <span>Active</span>
        </label>

        <div class="flex items-center gap-3 pt-4 border-t">
            <button class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl text-sm font-bold shadow"><i class="fas fa-save mr-1"></i><?= $edit ? 'Update' : 'Create' ?></button>
            <a href="short-links.php" class="text-gray-500 text-sm px-4 py-2.5">Cancel</a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="grid xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2 space-y-4">
        <?php if (empty($links)): ?>
        <div class="bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <i class="fas fa-link text-4xl text-gray-300 mb-3 block"></i>
            <p class="text-gray-400 mb-3"><?= $th ? 'ยังไม่มี Short Link' : 'No short links yet.' ?></p>
            <a href="?action=add" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-plus mr-1"></i>Create first link</a>
        </div>
        <?php endif; ?>

        <?php foreach ($links as $link):
            $shortUrl = short_link_absolute_url($link['slug']);
            $finalUrl = short_link_destination_with_utm($link);
            $expired = !empty($link['expires_at']) && strtotime($link['expires_at']) < time();
        ?>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 <?= ((int) $link['is_active'] !== 1 || $expired) ? 'opacity-60' : '' ?>">
            <div class="flex flex-col lg:flex-row lg:items-start gap-4">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <h3 class="font-black text-gray-800 truncate"><?= e($link['title']) ?></h3>
                        <?php if ((int) $link['is_active'] !== 1): ?><span class="text-[10px] bg-gray-200 text-gray-600 rounded-full px-2 py-0.5 font-bold">Inactive</span><?php endif; ?>
                        <?php if ($expired): ?><span class="text-[10px] bg-rose-100 text-rose-700 rounded-full px-2 py-0.5 font-bold">Expired</span><?php endif; ?>
                    </div>
                    <div class="font-mono text-sm text-brand-700 break-all"><?= e($shortUrl) ?></div>
                    <div class="text-[11px] text-gray-400 break-all mt-1"><?= e($finalUrl) ?></div>
                    <?php if (!empty($link['notes'])): ?><div class="text-xs text-gray-500 mt-2"><?= e($link['notes']) ?></div><?php endif; ?>
                    <div class="grid grid-cols-3 max-w-sm gap-2 mt-3 text-center">
                        <div class="rounded-lg bg-gray-50 p-2"><div class="text-lg font-black text-gray-800"><?= number_format((int) $link['clicks']) ?></div><div class="text-[10px] text-gray-400">Clicks</div></div>
                        <div class="rounded-lg bg-gray-50 p-2"><div class="text-lg font-black text-gray-800"><?= number_format((int) $link['visitors']) ?></div><div class="text-[10px] text-gray-400">Visitors</div></div>
                        <div class="rounded-lg bg-gray-50 p-2"><div class="text-xs font-bold text-gray-700 truncate"><?= $link['last_click'] ? e(date('M j H:i', strtotime($link['last_click']))) : '-' ?></div><div class="text-[10px] text-gray-400">Last click</div></div>
                    </div>
                </div>
                <div class="flex lg:flex-col gap-2">
                    <button type="button" data-copy="<?= e($shortUrl) ?>" class="copy-link px-3 py-2 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200"><i class="fas fa-copy mr-1"></i>Copy</button>
                    <a href="?report=<?= (int) $link['id'] ?>&range=<?= e($range) ?>" class="px-3 py-2 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold hover:bg-indigo-100"><i class="fas fa-chart-simple mr-1"></i>Report</a>
                    <a href="?edit=<?= (int) $link['id'] ?>" class="px-3 py-2 rounded-lg bg-blue-50 text-blue-700 text-xs font-bold hover:bg-blue-100"><i class="fas fa-pen mr-1"></i>Edit</a>
                    <form method="POST"><?php csrf_field(); ?><input type="hidden" name="form_action" value="toggle"><input type="hidden" name="link_id" value="<?= (int) $link['id'] ?>"><button class="w-full px-3 py-2 rounded-lg bg-amber-50 text-amber-700 text-xs font-bold hover:bg-amber-100"><i class="fas fa-toggle-on mr-1"></i>Toggle</button></form>
                    <form method="POST" onsubmit="return confirmDelete('Delete this short link?')"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="link_id" value="<?= (int) $link['id'] ?>"><button class="w-full px-3 py-2 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100"><i class="fas fa-trash mr-1"></i>Delete</button></form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <aside class="space-y-4">
        <?php if ($selected):
            $shortUrl = short_link_absolute_url($selected['slug']);
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=720x720&margin=18&data=' . rawurlencode($shortUrl);
            $deviceMax = max(array_map(static fn ($r) => (int) $r['total'], $deviceRows ?: [['total' => 1]]));
            $refMax = max(array_map(static fn ($r) => (int) $r['total'], $refRows ?: [['total' => 1]]));
        ?>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-1">QR Code</h3>
            <p class="text-xs text-gray-400 mb-3"><?= e($selected['title']) ?></p>
            <img src="<?= e($qrUrl) ?>" alt="QR code for <?= e($selected['title']) ?>" class="w-full rounded-xl border border-gray-100 bg-white p-2">
            <div class="grid grid-cols-2 gap-2 mt-3">
                <a href="<?= e($qrUrl) ?>" download="qr-<?= e($selected['slug']) ?>.png" class="text-center rounded-lg bg-brand-600 text-white px-3 py-2 text-xs font-bold"><i class="fas fa-download mr-1"></i>Download</a>
                <a href="<?= e($shortUrl) ?>" target="_blank" rel="noopener" class="text-center rounded-lg bg-gray-100 text-gray-700 px-3 py-2 text-xs font-bold"><i class="fas fa-arrow-up-right-from-square mr-1"></i>Open</a>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3">Device Split</h3>
            <?php if (!$deviceRows): ?><p class="text-xs text-gray-400">No clicks yet.</p><?php endif; ?>
            <div class="space-y-2">
                <?php foreach ($deviceRows as $r): ?>
                <div class="text-xs">
                    <div class="flex justify-between mb-1"><span class="font-semibold text-gray-600"><?= e($r['label']) ?></span><span class="text-gray-400"><?= number_format((int) $r['total']) ?></span></div>
                    <div class="h-2 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-brand-600" style="width: <?= round((int) $r['total'] / $deviceMax * 100) ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3">Referrers</h3>
            <?php if (!$refRows): ?><p class="text-xs text-gray-400">No clicks yet.</p><?php endif; ?>
            <div class="space-y-2">
                <?php foreach ($refRows as $r): ?>
                <div class="text-xs">
                    <div class="flex justify-between mb-1"><span class="font-semibold text-gray-600 truncate"><?= e($r['label']) ?></span><span class="text-gray-400"><?= number_format((int) $r['total']) ?></span></div>
                    <div class="h-2 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-indigo-500" style="width: <?= round((int) $r['total'] / $refMax * 100) ?>%"></div></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </aside>
</div>

<script>
document.querySelectorAll('.copy-link').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var text = btn.getAttribute('data-copy') || '';
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function () { showToast('Copied short URL'); });
        } else {
            window.prompt('Copy short URL', text);
        }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

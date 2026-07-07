<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
require_once __DIR__ . '/../includes/philippines_helpers.php';

$pageTitle = 'Philippines Ambassador — Campaign Settings';
require_once __DIR__ . '/includes/header.php';

if (!ph_tables_exist()) {
    echo '<div class="p-6 bg-amber-50 border border-amber-300 rounded-xl text-amber-800 m-6">
        <i class="fas fa-triangle-exclamation mr-2"></i>
        Tables not found. Please run <code class="bg-amber-100 px-1 rounded">database_philippines_campaign.sql</code> first.
    </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$msg = '';
$msgOk = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $msg = 'Security check failed.'; $msgOk = false;
    } else {
        $act = $_POST['action'] ?? '';

        if ($act === 'save_campaign') {
            $pdo->prepare(
                "UPDATE philippines_campaigns
                    SET is_active = ?, starts_at = ?, ends_at = ?,
                        stat_creators = ?, stat_videos = ?, stat_views = ?, stat_likes = ?
                  WHERE id = ?"
            )->execute([
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['starts_at'] ?: null,
                $_POST['ends_at']   ?: null,
                trim($_POST['stat_creators'] ?? ''),
                trim($_POST['stat_videos']   ?? ''),
                trim($_POST['stat_views']    ?? ''),
                trim($_POST['stat_likes']    ?? ''),
                (int) $_POST['campaign_id'],
            ]);
            $msg = 'Campaign settings saved.';
        }

        if ($act === 'add_location') {
            $locName = trim($_POST['loc_name'] ?? '');
            if ($locName !== '') {
                try {
                    $maxSort = (int) $pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM philippines_passport_locations")->fetchColumn();
                    $pdo->prepare("INSERT IGNORE INTO philippines_passport_locations (name, sort_order) VALUES (?, ?)")
                        ->execute([$locName, $maxSort + 1]);
                    $msg = "Location \"$locName\" added.";
                } catch (PDOException $e) {
                    $msg = 'Could not add location.'; $msgOk = false;
                }
            }
        }

        if ($act === 'delete_location') {
            $pdo->prepare("DELETE FROM philippines_passport_locations WHERE id = ?")->execute([(int)$_POST['loc_id']]);
            $msg = 'Location deleted.';
        }

        if ($act === 'reorder_locations') {
            $order = $_POST['loc_order'] ?? [];
            $stmt = $pdo->prepare("UPDATE philippines_passport_locations SET sort_order = ? WHERE id = ?");
            foreach ($order as $i => $lid) {
                $stmt->execute([$i + 1, (int) $lid]);
            }
            header('Content-Type: application/json');
            echo json_encode(['ok' => true]);
            exit;
        }
    }
}

$campaign  = $pdo->query("SELECT * FROM philippines_campaigns ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$locations = $pdo->query("SELECT * FROM philippines_passport_locations ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if ($msg): ?>
<script>document.addEventListener('DOMContentLoaded', () => swalToast(<?= json_encode($msg) ?>, '<?= $msgOk ? 'success' : 'error' ?>'));</script>
<?php endif; ?>

<div class="p-6 max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Philippines Ambassador Program</h1>
            <p class="text-gray-500 text-sm mt-0.5">Campaign Settings &amp; Passport Locations</p>
        </div>
        <a href="<?= baseUrl() ?>/philippines/" target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition">
            <i class="fas fa-external-link-alt"></i> Preview Campaign
        </a>
    </div>

    <?php if (!$campaign): ?>
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-amber-800 text-sm">
        No campaign record found. Run <code>database_philippines_campaign.sql</code> to seed the default record.
    </div>
    <?php else: ?>

    <!-- Campaign Settings -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-2">
            <i class="fas fa-flag text-brand-600"></i>
            <h2 class="font-bold text-gray-700">Campaign Settings</h2>
        </div>
        <form method="POST" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_campaign">
            <input type="hidden" name="campaign_id" value="<?= (int) $campaign['id'] ?>">

            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" class="w-5 h-5 accent-brand-600 rounded"
                       <?= $campaign['is_active'] ? 'checked' : '' ?>>
                <div>
                    <p class="font-semibold text-gray-800">Campaign Active</p>
                    <p class="text-xs text-gray-500">Uncheck to hide the campaign pages from public access</p>
                </div>
            </label>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="datetime-local" name="starts_at" value="<?= $campaign['starts_at'] ? date('Y-m-d\TH:i', strtotime($campaign['starts_at'])) : '' ?>"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="datetime-local" name="ends_at" value="<?= $campaign['ends_at'] ? date('Y-m-d\TH:i', strtotime($campaign['ends_at'])) : '' ?>"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-500 outline-none">
                </div>
            </div>

            <!-- Community Stats -->
            <div>
                <p class="text-sm font-semibold text-gray-700 mb-3">Community Stats (shown on Landing page)</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <?php
                    $statFields = [
                        ['key' => 'stat_creators', 'label' => 'Creators',    'icon' => 'fa-users',     'placeholder' => '157'],
                        ['key' => 'stat_videos',   'label' => 'Videos',      'icon' => 'fa-film',      'placeholder' => '1,294'],
                        ['key' => 'stat_views',    'label' => 'Total Views',  'icon' => 'fa-eye',       'placeholder' => '12.8M'],
                        ['key' => 'stat_likes',    'label' => 'Likes',       'icon' => 'fa-heart',     'placeholder' => '1.4M'],
                    ];
                    foreach ($statFields as $sf):
                    ?>
                    <div>
                        <label class="flex items-center gap-1 text-xs font-medium text-gray-600 mb-1">
                            <i class="fas <?= $sf['icon'] ?> text-brand-400"></i> <?= $sf['label'] ?>
                        </label>
                        <input type="text" name="<?= $sf['key'] ?>" value="<?= e($campaign[$sf['key']]) ?>"
                               placeholder="<?= $sf['placeholder'] ?>"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-500 outline-none">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-sm font-semibold transition">
                    <i class="fas fa-save mr-1"></i> Save Settings
                </button>
            </div>
        </form>
    </div>

    <!-- Quick links -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php
        $quickLinks = [
            ['href' => 'philippines-applications.php', 'icon' => 'fa-paper-plane', 'color' => 'text-blue-500',  'label' => 'Applications',     'desc' => 'View & approve applicants'],
            ['href' => 'philippines-creators.php',     'icon' => 'fa-users',       'color' => 'text-green-500', 'label' => 'Creators & Ranking','desc' => 'Manage creators, stats & HoF'],
            ['href' => baseUrl() . '/philippines/',    'icon' => 'fa-globe',       'color' => 'text-purple-500','label' => 'Live Campaign',     'desc' => 'Open front-end in new tab', 'external' => true],
        ];
        foreach ($quickLinks as $ql):
        ?>
        <a href="<?= $ql['href'] ?>" <?= !empty($ql['external']) ? 'target="_blank" rel="noopener"' : '' ?>
           class="flex items-center gap-3 bg-white rounded-xl border border-gray-200 p-4 hover:shadow-sm transition">
            <div class="w-10 h-10 rounded-xl bg-gray-50 flex items-center justify-center flex-shrink-0">
                <i class="fas <?= $ql['icon'] ?> <?= $ql['color'] ?> text-lg"></i>
            </div>
            <div>
                <p class="font-semibold text-gray-800 text-sm"><?= $ql['label'] ?></p>
                <p class="text-xs text-gray-500"><?= $ql['desc'] ?></p>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>

    <!-- Passport Locations -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-2">
            <i class="fas fa-map-marker-alt text-brand-600"></i>
            <h2 class="font-bold text-gray-700">Ambassador Passport Locations</h2>
            <span class="ml-auto text-xs text-gray-400">Drag to reorder</span>
        </div>
        <div class="p-6">
            <!-- Add location -->
            <form method="POST" class="flex gap-2 mb-5">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_location">
                <input type="text" name="loc_name" placeholder="New location name…" required
                       class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-500 outline-none">
                <button type="submit" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-sm font-semibold transition">
                    <i class="fas fa-plus"></i> Add
                </button>
            </form>

            <!-- Sortable list -->
            <ul id="loc-sortable" class="space-y-2">
                <?php foreach ($locations as $loc): ?>
                <li class="flex items-center gap-3 bg-gray-50 border border-gray-200 rounded-lg px-4 py-2.5 cursor-grab" data-id="<?= (int) $loc['id'] ?>">
                    <i class="fas fa-grip-vertical text-gray-300"></i>
                    <span class="text-sm font-medium text-gray-700 flex-1"><?= e($loc['name']) ?></span>
                    <form method="POST" onsubmit="return confirm('Delete \'<?= addslashes($loc['name']) ?>\' location?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_location">
                        <input type="hidden" name="loc_id" value="<?= (int) $loc['id'] ?>">
                        <button type="submit" class="text-red-400 hover:text-red-600 transition text-sm" title="Delete">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </form>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
const el = document.getElementById('loc-sortable');
if (el) {
    Sortable.create(el, {
        animation: 150,
        handle: '.fa-grip-vertical',
        onEnd: function () {
            const order = [...el.querySelectorAll('li')].map(li => li.dataset.id);
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    csrf_token: <?= json_encode(csrf_token()) ?>,
                    action: 'reorder_locations',
                    'loc_order[]': order  // will be overridden below
                })
            });
            // Send as proper array
            const fd = new FormData();
            fd.append('csrf_token', <?= json_encode(csrf_token()) ?>);
            fd.append('action', 'reorder_locations');
            order.forEach(id => fd.append('loc_order[]', id));
            fetch('', { method: 'POST', body: fd });
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

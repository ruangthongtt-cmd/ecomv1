<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
require_once __DIR__ . '/../includes/philippines_helpers.php';

$pageTitle = 'Philippines — Creators & Ranking';
require_once __DIR__ . '/includes/header.php';

if (!ph_tables_exist()) {
    echo '<div class="p-6 bg-amber-50 border border-amber-300 rounded-xl text-amber-800 m-6">
        Tables not found. Run <code>database_philippines_campaign.sql</code> first.
    </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$msg = ''; $msgOk = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $msg = 'Security check failed.'; $msgOk = false;
    } else {
        $act = $_POST['action'] ?? '';

        if ($act === 'save') {
            $id = (int) ($_POST['creator_id'] ?? 0);
            $data = [
                'handle'      => ltrim(trim($_POST['handle'] ?? ''), '@'),
                'name'        => trim($_POST['name'] ?? ''),
                'city'        => trim($_POST['city'] ?? ''),
                'avatar'      => trim($_POST['avatar'] ?? '') ?: null,
                'bio'         => trim($_POST['bio'] ?? '') ?: null,
                'rank'        => max(1, (int) ($_POST['rank'] ?? 99)),
                'badge'       => in_array($_POST['badge'] ?? '', ['','bronze','silver','gold'], true) ? $_POST['badge'] : '',
                'views'       => max(0, (int) ($_POST['views']       ?? 0)),
                'likes'       => max(0, (int) ($_POST['likes']       ?? 0)),
                'shares'      => max(0, (int) ($_POST['shares']      ?? 0)),
                'video_count' => max(0, (int) ($_POST['video_count'] ?? 0)),
                'total_views' => max(0, (int) ($_POST['total_views'] ?? 0)),
                'total_likes' => max(0, (int) ($_POST['total_likes'] ?? 0)),
                'hof_views'   => max(0, (int) ($_POST['hof_views']   ?? 0)),
                'followers'   => max(0, (int) ($_POST['followers']   ?? 0)),
                'is_hof'      => isset($_POST['is_hof']) ? 1 : 0,
                'is_active'   => isset($_POST['is_active']) ? 1 : 0,
            ];

            if ($data['handle'] === '' || $data['name'] === '') {
                $msg = 'Handle and name are required.'; $msgOk = false;
            } else {
                $cId = ph_save_creator($data, $id);

                // Videos
                $titles   = $_POST['vid_title']   ?? [];
                $thumbs   = $_POST['vid_thumb']   ?? [];
                $tiktoks  = $_POST['vid_tiktok']  ?? [];
                $vviews   = $_POST['vid_views']   ?? [];
                $featuredFlags = $_POST['vid_featured_flag'] ?? [];
                $videos   = [];
                foreach ($titles as $i => $t) {
                    if (trim($t) === '') continue;
                    $videos[] = [
                        'title'      => trim($t),
                        'thumb_url'  => trim($thumbs[$i] ?? ''),
                        'tiktok_url' => trim($tiktoks[$i] ?? ''),
                        'views'      => (int) ($vviews[$i] ?? 0),
                        'is_featured'=> !empty($featuredFlags[$i]),
                    ];
                }
                ph_save_videos($cId, $videos);

                // Passport stamps
                ph_save_passport_stamps($cId, $_POST['passport'] ?? []);

                $msg = $id > 0 ? 'Creator updated.' : 'Creator added.';
            }
        }

        if ($act === 'delete') {
            $pdo->prepare("DELETE FROM philippines_creators WHERE id = ?")->execute([(int)$_POST['creator_id']]);
            $msg = 'Creator deleted.';
        }

        if ($act === 'toggle_active') {
            $pdo->prepare("UPDATE philippines_creators SET is_active = NOT is_active WHERE id = ?")->execute([(int)$_POST['creator_id']]);
            $msg = 'Status updated.';
        }

        if ($act === 'auto_sort') {
            ph_reorder_ranks();
            $msg = 'Rankings re-sorted by views.';
        }

        // JSON reorder handler
        if ($act === 'reorder') {
            $order = $_POST['order'] ?? [];
            $stmt = $pdo->prepare("UPDATE philippines_creators SET rank = ? WHERE id = ?");
            foreach ($order as $rank => $cid) {
                $stmt->execute([$rank + 1, (int) $cid]);
            }
            header('Content-Type: application/json');
            echo json_encode(['ok' => true]);
            exit;
        }
    }
}

// View mode: list or edit
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
$editVideos = [];
$editStamps = [];
if ($editId > 0) {
    $editRow = $pdo->prepare("SELECT * FROM philippines_creators WHERE id = ?")->execute([$editId]) ? null : null;
    $editRow = $pdo->prepare("SELECT * FROM philippines_creators WHERE id = ?")->execute([$editId]) ?: null;
    $stmt = $pdo->prepare("SELECT * FROM philippines_creators WHERE id = ?");
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($editRow) {
        $vStmt = $pdo->prepare("SELECT * FROM philippines_videos WHERE creator_id = ? ORDER BY sort_order, id");
        $vStmt->execute([$editId]);
        $editVideos = $vStmt->fetchAll(PDO::FETCH_ASSOC);

        $sStmt = $pdo->prepare(
            "SELECT pl.name FROM philippines_passport_stamps ps
               JOIN philippines_passport_locations pl ON pl.id = ps.location_id
              WHERE ps.creator_id = ?"
        );
        $sStmt->execute([$editId]);
        $editStamps = array_column($sStmt->fetchAll(PDO::FETCH_ASSOC), 'name');
    }
}

$creators = $pdo->query(
    "SELECT * FROM philippines_creators ORDER BY rank ASC, id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$passportLocations = $pdo->query(
    "SELECT * FROM philippines_passport_locations ORDER BY sort_order, id"
)->fetchAll(PDO::FETCH_ASSOC);

$badges = ['' => 'None', 'bronze' => 'Bronze', 'silver' => 'Silver', 'gold' => 'Gold'];
$inputCls = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-500 outline-none';
?>

<?php if ($msg): ?>
<script>document.addEventListener('DOMContentLoaded', () => swalToast(<?= json_encode($msg) ?>, '<?= $msgOk ? 'success' : 'error' ?>'));</script>
<?php endif; ?>

<div class="p-6 max-w-7xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Philippines — Creators & Ranking</h1>
            <p class="text-gray-500 text-sm mt-0.5"><?= count($creators) ?> creators · Drag rows to reorder · Edit stats manually</p>
        </div>
        <div class="flex gap-2">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="auto_sort">
                <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-medium transition">
                    <i class="fas fa-sort-amount-down mr-1"></i> Auto-sort by Views
                </button>
            </form>
            <a href="?edit=0" class="px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-sm font-semibold transition">
                <i class="fas fa-plus mr-1"></i> Add Creator
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

        <!-- Creator list -->
        <div class="lg:col-span-3">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b text-xs text-gray-500 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left w-6"></th>
                                <th class="px-4 py-3 text-left">Creator</th>
                                <th class="px-4 py-3 text-left">Views</th>
                                <th class="px-4 py-3 text-left">Badge</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="creator-list" class="divide-y divide-gray-100">
                            <?php foreach ($creators as $c):
                                $badgeCls = match($c['badge']) {
                                    'gold'   => 'bg-amber-100 text-amber-700',
                                    'silver' => 'bg-gray-100 text-gray-600',
                                    'bronze' => 'bg-orange-100 text-orange-700',
                                    default  => 'bg-gray-50 text-gray-400',
                                };
                            ?>
                            <tr class="hover:bg-gray-50 <?= $editId === (int)$c['id'] ? 'bg-brand-50' : '' ?>" data-id="<?= (int)$c['id'] ?>">
                                <td class="px-3 py-3 text-gray-300 cursor-grab" title="Drag to reorder">
                                    <i class="fas fa-grip-vertical"></i>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-6 h-6 rounded-full bg-gray-100 flex items-center justify-center text-xs font-black text-gray-400"><?= (int)$c['rank'] ?></span>
                                        <?php if ($c['avatar']): ?>
                                        <img src="<?= e($c['avatar']) ?>" alt="" class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                        <?php endif; ?>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-800 truncate"><?= e($c['name']) ?></p>
                                            <p class="text-xs text-gray-400">@<?= e($c['handle']) ?> · <?= e($c['city']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-gray-600"><?= number_format($c['views']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="<?= $badgeCls ?> px-2 py-0.5 rounded-full text-xs font-bold capitalize"><?= $c['badge'] ?: 'none' ?></span>
                                    <?php if ($c['is_hof']): ?><span class="ml-1 text-amber-500 text-xs" title="Hall of Fame">👑</span><?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="toggle_active">
                                        <input type="hidden" name="creator_id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="<?= $c['is_active'] ? 'text-green-600' : 'text-gray-400' ?> hover:opacity-70 text-xs font-semibold transition" title="Toggle active">
                                            <?= $c['is_active'] ? 'Active' : 'Hidden' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="?edit=<?= (int)$c['id'] ?>" class="px-3 py-1 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded text-xs font-semibold transition">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <form method="POST" onsubmit="return swalConfirm({title:'Delete Creator?',text:'<?= addslashes($c['name']) ?> will be permanently removed.',icon:'warning'}).then(ok=>{if(!ok)event.preventDefault();})">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="creator_id" value="<?= (int)$c['id'] ?>">
                                            <button type="submit" class="px-2 py-1 bg-red-50 hover:bg-red-100 text-red-500 rounded text-xs transition">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Edit/Add form -->
        <div class="lg:col-span-2">
            <?php if (isset($_GET['edit'])): ?>
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 sticky top-4">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h2 class="font-bold text-gray-700"><?= $editId > 0 ? 'Edit Creator' : 'Add New Creator' ?></h2>
                </div>
                <form method="POST" class="p-5 space-y-4 max-h-[80vh] overflow-y-auto">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="creator_id" value="<?= $editId ?>">

                    <!-- Basic info -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">TikTok Handle *</label>
                            <div class="flex items-center border border-gray-200 rounded-lg overflow-hidden focus-within:border-brand-500">
                                <span class="px-2 py-2 text-gray-400 text-sm bg-gray-50 border-r border-gray-200">@</span>
                                <input type="text" name="handle" required value="<?= e($editRow['handle'] ?? '') ?>"
                                       class="flex-1 px-2 py-2 text-sm outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">City</label>
                            <input type="text" name="city" value="<?= e($editRow['city'] ?? '') ?>" class="<?= $inputCls ?>">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Full Name *</label>
                        <input type="text" name="name" required value="<?= e($editRow['name'] ?? '') ?>" class="<?= $inputCls ?>">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Avatar URL</label>
                        <input type="url" name="avatar" value="<?= e($editRow['avatar'] ?? '') ?>" class="<?= $inputCls ?>" placeholder="https://...">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Bio</label>
                        <textarea name="bio" rows="2" class="<?= $inputCls ?> resize-none"><?= e($editRow['bio'] ?? '') ?></textarea>
                    </div>

                    <!-- Rank & Badge -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Rank</label>
                            <input type="number" name="rank" min="1" value="<?= (int)($editRow['rank'] ?? 99) ?>" class="<?= $inputCls ?>">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Badge</label>
                            <select name="badge" class="<?= $inputCls ?>">
                                <?php foreach ($badges as $bv => $bl): ?>
                                <option value="<?= $bv ?>" <?= ($editRow['badge'] ?? '') === $bv ? 'selected' : '' ?>><?= $bl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-2">Weekly Stats</p>
                        <div class="grid grid-cols-3 gap-2">
                            <?php foreach ([['views','Views'],['likes','Likes'],['shares','Shares']] as [$k,$l]): ?>
                            <div>
                                <label class="block text-[10px] text-gray-500 mb-0.5"><?= $l ?></label>
                                <input type="number" name="<?= $k ?>" min="0" value="<?= (int)($editRow[$k] ?? 0) ?>"
                                       class="w-full border border-gray-200 rounded px-2 py-1.5 text-xs outline-none focus:border-brand-400">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-2">All-Time Stats</p>
                        <div class="grid grid-cols-2 gap-2">
                            <?php foreach ([['video_count','Videos'],['total_views','Total Views'],['total_likes','Total Likes'],['followers','Followers']] as [$k,$l]): ?>
                            <div>
                                <label class="block text-[10px] text-gray-500 mb-0.5"><?= $l ?></label>
                                <input type="number" name="<?= $k ?>" min="0" value="<?= (int)($editRow[$k] ?? 0) ?>"
                                       class="w-full border border-gray-200 rounded px-2 py-1.5 text-xs outline-none focus:border-brand-400">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Hall of Fame -->
                    <div class="border border-amber-200 bg-amber-50 rounded-xl p-3 space-y-2">
                        <p class="text-xs font-semibold text-amber-700">Hall of Fame</p>
                        <div>
                            <label class="block text-[10px] text-gray-600 mb-0.5">Lifetime Views (HoF)</label>
                            <input type="number" name="hof_views" min="0" value="<?= (int)($editRow['hof_views'] ?? 0) ?>"
                                   class="w-full border border-amber-200 rounded px-2 py-1.5 text-xs outline-none focus:border-amber-400">
                        </div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_hof" value="1" <?= !empty($editRow['is_hof']) ? 'checked' : '' ?>
                                   class="w-4 h-4 accent-amber-500 rounded">
                            <span class="text-xs font-medium text-gray-700">Include in Hall of Fame</span>
                        </label>
                    </div>

                    <!-- Passport stamps -->
                    <?php if (!empty($passportLocations)): ?>
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-2">Passport Stamps (unlocked locations)</p>
                        <div class="grid grid-cols-2 gap-1.5">
                            <?php foreach ($passportLocations as $loc): ?>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="passport[]" value="<?= e($loc['name']) ?>"
                                       <?= in_array($loc['name'], $editStamps) ? 'checked' : '' ?>
                                       class="w-3.5 h-3.5 accent-brand-600 rounded">
                                <span class="text-xs text-gray-700"><?= e($loc['name']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Videos -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-xs font-semibold text-gray-600">Videos</p>
                            <button type="button" onclick="addVideoRow()" class="text-xs text-brand-600 hover:underline">+ Add Video</button>
                        </div>
                        <div id="video-rows" class="space-y-2">
                            <?php foreach ($editVideos as $v): ?>
                            <div class="video-row border border-gray-100 rounded-lg p-2 space-y-1 bg-gray-50">
                                <input type="text" name="vid_title[]" value="<?= e($v['title']) ?>" placeholder="Video title"
                                       class="w-full border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
                                <input type="url" name="vid_tiktok[]" value="<?= e($v['tiktok_url'] ?? '') ?>" placeholder="TikTok video URL (https://tiktok.com/@user/video/...)"
                                       class="w-full border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
                                <input type="url" name="vid_thumb[]" value="<?= e($v['thumb_url'] ?? '') ?>" placeholder="Thumbnail URL (auto from TikTok if empty)"
                                       class="w-full border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
                                <div class="flex gap-1 items-center">
                                    <input type="number" name="vid_views[]" value="<?= (int)$v['views'] ?>" placeholder="Views" min="0"
                                           class="flex-1 border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
                                    <label class="flex items-center gap-1 text-[10px] text-gray-600 whitespace-nowrap px-1" title="Show on campaign homepage">
                                        <input type="hidden" name="vid_featured_flag[]" value="<?= !empty($v['is_featured']) ? '1' : '0' ?>">
                                        <input type="checkbox" value="1"
                                               <?= !empty($v['is_featured']) ? 'checked' : '' ?>
                                               onchange="this.previousElementSibling.value=this.checked?'1':'0'"
                                               class="rounded border-gray-300">
                                        Home
                                    </label>
                                    <button type="button" onclick="this.closest('.video-row').remove()" class="text-red-400 hover:text-red-600 text-xs px-2">✕</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Active toggle -->
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" <?= ($editRow['is_active'] ?? 1) ? 'checked' : '' ?>
                               class="w-4 h-4 accent-brand-600 rounded">
                        <span class="text-sm font-medium text-gray-700">Visible on website</span>
                    </label>

                    <div class="flex gap-2 pt-2">
                        <a href="philippines-creators.php" class="flex-1 text-center py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:bg-gray-50 transition">Cancel</a>
                        <button type="submit" class="flex-1 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-sm font-semibold transition">
                            <i class="fas fa-save mr-1"></i> Save
                        </button>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <div class="bg-gray-50 border-2 border-dashed border-gray-200 rounded-2xl p-8 text-center text-gray-400">
                <i class="fas fa-user-edit text-3xl mb-3"></i>
                <p class="font-medium text-sm">Select a creator to edit<br>or click + Add Creator</p>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
// Drag-to-reorder ranking
const listEl = document.getElementById('creator-list');
if (listEl) {
    Sortable.create(listEl, {
        animation: 150,
        handle: '.fa-grip-vertical',
        onEnd: function () {
            const order = [...listEl.querySelectorAll('tr')].map(tr => tr.dataset.id);
            const fd = new FormData();
            fd.append('csrf_token', <?= json_encode(csrf_token()) ?>);
            fd.append('action', 'reorder');
            order.forEach(id => fd.append('order[]', id));
            fetch('', { method: 'POST', body: fd });
        }
    });
}

function addVideoRow() {
    const container = document.getElementById('video-rows');
    const div = document.createElement('div');
    div.className = 'video-row border border-gray-100 rounded-lg p-2 space-y-1 bg-gray-50';
    div.innerHTML = `
        <input type="text" name="vid_title[]" placeholder="Video title" class="w-full border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
        <input type="url" name="vid_tiktok[]" placeholder="TikTok video URL" class="w-full border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
        <input type="url" name="vid_thumb[]" placeholder="Thumbnail URL (optional)" class="w-full border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
        <div class="flex gap-1 items-center">
            <input type="number" name="vid_views[]" placeholder="Views" min="0" class="flex-1 border border-gray-200 rounded px-2 py-1 text-xs outline-none focus:border-brand-400">
            <label class="flex items-center gap-1 text-[10px] text-gray-600 whitespace-nowrap px-1" title="Show on campaign homepage">
                <input type="hidden" name="vid_featured_flag[]" value="0">
                <input type="checkbox" value="1" onchange="this.previousElementSibling.value=this.checked?'1':'0'" class="rounded border-gray-300"> Home
            </label>
            <button type="button" onclick="this.closest('.video-row').remove()" class="text-red-400 hover:text-red-600 text-xs px-2">✕</button>
        </div>`;
    container.appendChild(div);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

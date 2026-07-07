<?php
/**
 * Counter staff claim verification.
 * Staff types the 6-char Claim Code → see customer details → mark gift as given.
 * Accessible by all admin roles (staff can verify at counter).
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';
$pageTitle = $adLang === 'th' ? 'ตรวจสอบ Claim Code' : 'Verify Claim Code';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/review_campaign_helpers.php';

$message = '';
$msgOk   = true;
$verified = null;

if (!review_sessions_table_exists()) {
    echo '<div class="bg-amber-50 border border-amber-300 rounded-xl p-6 text-amber-800">Tables not found. Run <code>database_review_campaign.sql</code> first.</div>';
    require_once __DIR__ . '/includes/footer.php'; exit;
}

// Handle claim verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed.'; $msgOk = false;
    } else {
        $act = $_POST['form_action'] ?? '';

        if ($act === 'verify_claim') {
            $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', $_POST['claim_code'] ?? ''));
            if (strlen($code) < 4) {
                $message = 'Invalid code format.'; $msgOk = false;
            } else {
                $sess = rc_get_session_by_claim_code($code);
                if (!$sess) {
                    $message = $adLang === 'th' ? 'ไม่พบ Claim Code นี้' : 'Claim Code not found.'; $msgOk = false;
                } elseif ($sess['claim_status'] === 'verified') {
                    $message = $adLang === 'th' ? 'โค้ดนี้ถูกใช้ไปแล้ว' : 'This code has already been verified.'; $msgOk = false;
                    $verified = $sess;
                } elseif ($sess['claim_status'] === 'expired') {
                    $message = $adLang === 'th' ? 'โค้ดหมดอายุแล้ว' : 'This code has expired.'; $msgOk = false;
                } else {
                    // Check TTL
                    $campaign = rc_get_campaign_by_id((int)$sess['campaign_id']);
                    $ttl = (int)($campaign['claim_code_ttl_hours'] ?? 24);
                    $generatedAt = strtotime($sess['claim_generated_at'] ?? $sess['created_at']);
                    if (time() - $generatedAt > $ttl * 3600) {
                        $pdo->prepare("UPDATE review_campaign_sessions SET claim_status='expired' WHERE id=?")
                            ->execute([$sess['id']]);
                        $message = $adLang === 'th' ? 'โค้ดหมดอายุแล้ว' : 'Code has expired.'; $msgOk = false;
                    } else {
                        $verified = $sess;
                        $message = '';
                    }
                }
            }
        }

        if ($act === 'confirm_gift') {
            $sessionId = (int)($_POST['session_id'] ?? 0);
            if ($sessionId > 0) {
                $pdo->prepare("UPDATE review_campaign_sessions SET claim_status='verified', gift_claimed_at=NOW() WHERE id=? AND claim_status='pending'")
                    ->execute([$sessionId]);
                $message = $adLang === 'th' ? 'มอบของรางวัลแล้ว! บันทึกสำเร็จ' : 'Gift given! Recorded successfully.';
                $msgOk   = true;
                $verified = null; // Reset so form shows again
            }
        }
    }
}

// Reload verified session if session_id provided (after search)
$searchCode = strtoupper(preg_replace('/[^A-Z0-9]/', '', $_GET['code'] ?? ''));
if ($searchCode && !$verified) {
    $verified = rc_get_session_by_claim_code($searchCode);
}

// Fetch recent verifications for context
$recentVerified = $pdo->query(
    "SELECT s.*, sl.name_en AS branch_name, st.name AS staff_name, c.name_en AS campaign_name
       FROM review_campaign_sessions s
       LEFT JOIN store_locations sl ON sl.id = s.store_location_id
       LEFT JOIN review_campaign_staff st ON st.id = s.staff_id
       LEFT JOIN review_campaigns c ON c.id = s.campaign_id
      WHERE s.claim_status = 'verified'
      ORDER BY s.gift_claimed_at DESC LIMIT 20"
)->fetchAll();
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>', <?= $msgOk ? 'true' : 'false' ?>));</script>
<?php endif; ?>

<div class="grid lg:grid-cols-2 gap-6">
    <!-- Claim code input -->
    <div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-5">
            <h2 class="font-bold text-gray-800 text-base mb-4">
                <i class="fas fa-ticket-alt text-brand-600 mr-2"></i>
                <?= $adLang === 'th' ? 'ตรวจสอบ Claim Code' : 'Verify Claim Code' ?>
            </h2>
            <form method="post" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="verify_claim">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <?= $adLang === 'th' ? 'กรอก Claim Code (6 ตัวอักษร)' : 'Enter Claim Code (6 characters)' ?>
                    </label>
                    <input type="text" name="claim_code"
                        class="w-full border-2 border-gray-200 focus:border-brand-400 rounded-xl px-4 py-3 text-2xl font-mono font-black tracking-[0.3em] text-center uppercase placeholder-gray-300 focus:outline-none"
                        placeholder="XXXXXX" maxlength="8" autocomplete="off"
                        value="<?= e($searchCode) ?>"
                        oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')">
                </div>
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-xl text-sm transition shadow-md shadow-red-200 active:scale-95">
                    <i class="fas fa-search mr-2"></i><?= $adLang === 'th' ? 'ค้นหา / ตรวจสอบ' : 'Search / Verify' ?>
                </button>
            </form>
        </div>

        <!-- Verified session info -->
        <?php if ($verified): ?>
        <?php
        $statusColor = match($verified['claim_status']) {
            'verified' => 'bg-green-50 border-green-300 text-green-800',
            'expired'  => 'bg-gray-50 border-gray-300 text-gray-500',
            default    => 'bg-amber-50 border-amber-300 text-amber-800',
        };
        $campaign = rc_get_campaign_by_id((int)$verified['campaign_id']);
        ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <div class="text-center mb-5">
                <div class="font-mono text-4xl font-black tracking-[0.3em] text-brand-600 bg-brand-50 border-2 border-brand-200 rounded-2xl py-5 px-6 mb-3">
                    <?= e($verified['claim_code']) ?>
                </div>
                <span class="inline-block text-xs font-bold px-3 py-1 rounded-full border <?= $statusColor ?>">
                    <?= strtoupper($verified['claim_status']) ?>
                </span>
            </div>

            <table class="w-full text-sm text-gray-600 mb-5">
                <tr><td class="py-1 text-gray-400 pr-3">Campaign</td><td class="font-medium"><?= e($campaign ? ($campaign['name_en'] ?: $campaign['name_th']) : '—') ?></td></tr>
                <tr><td class="py-1 text-gray-400">Rating</td>
                    <td class="font-medium"><?= $verified['self_reported_rating'] ? str_repeat('★', (int)$verified['self_reported_rating']) . str_repeat('☆', 5 - (int)$verified['self_reported_rating']) : '—' ?></td></tr>
                <tr><td class="py-1 text-gray-400">Branch</td>
                    <td class="font-medium"><?php
                    if ($verified['store_location_id']) {
                        $bl = $pdo->prepare("SELECT name_en, name_th FROM store_locations WHERE id=?");
                        $bl->execute([$verified['store_location_id']]);
                        $br = $bl->fetch();
                        echo e($br ? ($br['name_en'] ?: $br['name_th']) : '—');
                    } else echo '—';
                    ?></td></tr>
                <tr><td class="py-1 text-gray-400">Staff</td>
                    <td class="font-medium"><?php
                    if ($verified['staff_id']) {
                        $sl = $pdo->prepare("SELECT name FROM review_campaign_staff WHERE id=?");
                        $sl->execute([$verified['staff_id']]);
                        echo e($sl->fetchColumn() ?: '—');
                    } else echo '—';
                    ?></td></tr>
                <tr><td class="py-1 text-gray-400">Language</td><td class="font-medium"><?= e(strtoupper($verified['client_lang'] ?? '—')) ?></td></tr>
                <tr><td class="py-1 text-gray-400">Generated</td><td class="font-medium"><?= $verified['claim_generated_at'] ? date('d/m/Y H:i', strtotime($verified['claim_generated_at'])) : '—' ?></td></tr>
                <?php if ($verified['claim_status'] === 'verified'): ?>
                <tr><td class="py-1 text-gray-400">Gift given</td><td class="font-bold text-green-600"><?= $verified['gift_claimed_at'] ? date('d/m/Y H:i', strtotime($verified['gift_claimed_at'])) : '—' ?></td></tr>
                <?php endif; ?>
            </table>

            <?php if ($verified['claim_status'] === 'pending'): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="form_action" value="confirm_gift">
                <input type="hidden" name="session_id" value="<?= (int)$verified['id'] ?>">
                <button type="submit"
                    onclick="return confirm('<?= $adLang === 'th' ? 'ยืนยันมอบของรางวัลให้ลูกค้าแล้ว?' : 'Confirm gift has been given to customer?' ?>')"
                    class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-4 rounded-xl text-sm transition shadow-md shadow-green-200 active:scale-95 text-base">
                    <i class="fas fa-check-circle mr-2"></i><?= $adLang === 'th' ? 'มอบของรางวัลแล้ว ✓' : 'Gift Given — Confirm ✓' ?>
                </button>
            </form>
            <?php elseif ($verified['claim_status'] === 'verified'): ?>
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
                <i class="fas fa-check-circle text-green-500 text-2xl mb-2 block"></i>
                <p class="text-green-800 font-semibold text-sm"><?= $adLang === 'th' ? 'มอบของรางวัลไปแล้ว' : 'Gift already given' ?></p>
            </div>
            <?php else: ?>
            <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 text-center text-gray-500 text-sm">
                <?= $adLang === 'th' ? 'โค้ดนี้ไม่สามารถใช้งานได้แล้ว' : 'This code is no longer valid.' ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recent verifications -->
    <div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-700 text-sm mb-4"><i class="fas fa-history text-gray-400 mr-2"></i><?= $adLang === 'th' ? 'ยืนยันล่าสุด' : 'Recent Verifications' ?></h3>
            <?php if (empty($recentVerified)): ?>
            <p class="text-xs text-gray-400 text-center py-8"><?= $adLang === 'th' ? 'ยังไม่มีการยืนยัน' : 'No verifications yet' ?></p>
            <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($recentVerified as $r): ?>
                <div class="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0">
                    <div class="w-8 h-8 rounded-full bg-green-50 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-gift text-green-500 text-xs"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="font-mono text-sm font-bold text-gray-700"><?= e($r['claim_code']) ?></div>
                        <div class="text-xs text-gray-400">
                            <?= e($r['branch_name'] ?? '—') ?> · <?= e($r['staff_name'] ?? '—') ?>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-gray-500"><?= $r['gift_claimed_at'] ? date('d/m H:i', strtotime($r['gift_claimed_at'])) : '—' ?></div>
                        <?php if ($r['self_reported_rating']): ?>
                        <div class="text-xs text-yellow-500"><?= str_repeat('★', (int)$r['self_reported_rating']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

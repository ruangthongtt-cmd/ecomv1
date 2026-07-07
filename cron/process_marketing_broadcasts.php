<?php
/**
 * cron/process_marketing_broadcasts.php
 *
 * Picks up queued broadcasts (status = 'queued' and scheduled_at <= NOW())
 * and ships them out batch-by-batch. Designed to be safe to run every
 * 5 minutes — uses a row-lock so two cron passes don't double-send.
 *
 *   *\/5 * * * * php /path/to/cron/process_marketing_broadcasts.php
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/notify.php';

if (PHP_SAPI === 'cli') {
    set_time_limit(0);
}

if ((string) setting('marketing_broadcasts_enabled', '1') !== '1') {
    fwrite(STDOUT, "[broadcasts] disabled via settings.\n");
    exit(0);
}

$batchSize = max(5, (int) setting('marketing_broadcasts_batch_size', '40'));
$throttleMs = max(0, (int) setting('marketing_broadcasts_throttle_ms', '500'));

// Pick all broadcasts that are ready.
$queue = $pdo->query("SELECT * FROM marketing_broadcasts
    WHERE status = 'queued' AND (scheduled_at IS NULL OR scheduled_at <= NOW())
    ORDER BY scheduled_at ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

if (!$queue) {
    fwrite(STDOUT, "[broadcasts] nothing to send at " . date('c') . "\n");
    exit(0);
}

foreach ($queue as $b) {
    $id = (int) $b['id'];
    // Acquire ownership.
    $ownStmt = $pdo->prepare("UPDATE marketing_broadcasts SET status='running', started_at = COALESCE(started_at, NOW()) WHERE id = ? AND status = 'queued'");
    $ownStmt->execute([$id]);
    if ($ownStmt->rowCount() === 0) continue;

    fwrite(STDOUT, "[broadcasts] processing #$id · {$b['name']} · channel={$b['channel']}\n");
    process_broadcast($pdo, $b, $batchSize, $throttleMs);
}

fwrite(STDOUT, "[broadcasts] done at " . date('c') . "\n");
exit(0);


function process_broadcast(PDO $pdo, array $b, int $batchSize, int $throttleMs): void
{
    $id = (int) $b['id'];
    $channel = (string) $b['channel'];
    $message = (string) $b['message_text'];
    $subject = trim((string) ($b['subject'] ?? '')) ?: 'Update from 100 Baht Shop';

    // For LINE OA broadcast there's exactly one recipient row (the broadcast token).
    $stmt = $pdo->prepare("SELECT * FROM marketing_broadcast_log WHERE broadcast_id = ? AND status = 'pending' ORDER BY id ASC LIMIT ?");
    $sent = 0; $failed = 0;

    do {
        $stmt->bindValue(1, $id, PDO::PARAM_INT);
        $stmt->bindValue(2, $batchSize, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) break;

        foreach ($rows as $row) {
            $logId = (int) $row['id'];
            $addr = trim((string) $row['recipient_address']);
            $label = trim((string) $row['recipient_label']);
            $personalized = personalize($message, ['name' => $label]);

            $res = ['success' => false, 'message' => 'no transport'];
            try {
                if ($channel === 'line_oa_broadcast') {
                    $res = sendLineMessage($personalized);
                } elseif ($channel === 'line') {
                    $res = sendLineMessage($personalized, null, $addr);
                } elseif ($channel === 'telegram') {
                    $res = sendTelegramMessage($personalized, null, $addr);
                } elseif ($channel === 'email') {
                    $bodyHtml = nl2br(htmlspecialchars($personalized));
                    $res = sendEmailNotify($subject, $bodyHtml, $addr);
                }
            } catch (Throwable $e) {
                $res = ['success' => false, 'message' => $e->getMessage()];
            }

            if (!empty($res['success'])) {
                $pdo->prepare("UPDATE marketing_broadcast_log SET status='sent', sent_at=NOW(), error_message=NULL WHERE id=?")->execute([$logId]);
                $sent++;
            } else {
                $pdo->prepare("UPDATE marketing_broadcast_log SET status='failed', error_message=? WHERE id=?")->execute([substr((string) ($res['message'] ?? 'unknown'), 0, 500), $logId]);
                $failed++;
            }
            if ($throttleMs > 0) usleep($throttleMs * 1000);
        }

        // Bump live counters after each batch.
        $pdo->prepare("UPDATE marketing_broadcasts SET recipients_sent = (SELECT COUNT(*) FROM marketing_broadcast_log WHERE broadcast_id=? AND status='sent'),
                                                       recipients_failed = (SELECT COUNT(*) FROM marketing_broadcast_log WHERE broadcast_id=? AND status='failed')
                       WHERE id=?")
            ->execute([$id, $id, $id]);
    } while (count($rows) === $batchSize);

    $remainStmt = $pdo->prepare("SELECT COUNT(*) FROM marketing_broadcast_log WHERE broadcast_id=? AND status='pending'");
    $remainStmt->execute([$id]);
    $remainCount = (int) $remainStmt->fetchColumn();
    $finalStatus = $remainCount > 0 ? 'queued' : 'sent';
    $pdo->prepare("UPDATE marketing_broadcasts SET status=?, finished_at=NOW() WHERE id=?")
        ->execute([$finalStatus, $id]);

    fwrite(STDOUT, "[broadcasts] #$id done · sent=$sent failed=$failed remaining=$remainCount status=$finalStatus\n");
}

function personalize(string $tpl, array $vars): string
{
    $out = $tpl;
    foreach ($vars as $k => $v) {
        $out = str_replace('{{' . $k . '}}', (string) $v, $out);
    }
    return $out;
}

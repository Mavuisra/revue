<?php
/**
 * Traitement de la file email_queue (campagnes > 10 destinataires, etc.)
 * Appelé depuis l'admin (ajax process_queue) ou cron/send_queue.php.
 * Utilise le même Mailer que les tests (EmailNotifications / App\Mailer).
 */
$__queueProcessorRoot = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
if (is_file($__queueProcessorRoot . '/vendor/autoload.php')) {
    require_once $__queueProcessorRoot . '/vendor/autoload.php';
}

define('QUEUE_BATCH_SIZE', 10);
define('QUEUE_SLEEP_BETWEEN_BATCHES', 2);
define('QUEUE_MAX_ATTEMPTS', 10);
define('QUEUE_MAX_EXECUTION_TIME', 280);
define('QUEUE_LOG_FILE', __DIR__ . '/../logs/email_queue.log');
define('QUEUE_DELAY_BETWEEN_EMAILS_US', 250000);

function processEmailQueue()
{
    $baseDir = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
    $dbPath = $baseDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
    if (!file_exists($dbPath)) {
        $dbPath = __DIR__ . '/../config/database.php';
    }

    require_once $dbPath;

    global $pdo;
    if (!isset($pdo)) {
        throw new \Exception('Connexion PDO non disponible');
    }

    $queueLog = static function (string $msg): void {
        $dir = dirname(QUEUE_LOG_FILE);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $line = date('Y-m-d H:i:s') . " - $msg\n";
        file_put_contents(QUEUE_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
        if (php_sapi_name() === 'cli') {
            echo $line;
        }
    };

    require_once $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'email_notifications.php';
    $notifications = EmailNotifications::getInstance();

    $startTime = time();
    $queueLog('=== Démarrage traitement file email (Mailer unifié) ===');

    $isTransientQueueError = static function (string $err): bool {
        $e = mb_strtolower($err, 'UTF-8');
        $patterns = [
            'timeout',
            'timed out',
            'could not connect',
            'connection refused',
            'temporar',
            'try again later',
            'too many',
            'rate limit',
            'throttle',
            '421',
            '450',
            '451',
            '452',
            '4.2.1',
            '4.3.2',
            '4.7.0',
        ];
        foreach ($patterns as $p) {
            if (strpos($e, $p) !== false) {
                return true;
            }
        }
        return false;
    };

    try {
        $processed = 0;
        $sent = 0;
        $failed = 0;
        $iteration = 0;
        $defaultMaxAttempts = QUEUE_MAX_ATTEMPTS;

        $countStmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending' AND attempts < COALESCE(max_attempts, {$defaultMaxAttempts})");
        $totalPending = (int) $countStmt->fetchColumn();
        $queueLog("Total emails en attente: {$totalPending}");

        $hasMoreEmails = ($totalPending > 0);
        $hasTimeLeft = true;

        do {
            $iteration++;
            if ((time() - $startTime) > QUEUE_MAX_EXECUTION_TIME) {
                $queueLog("Timeout approchant, arrêt propre après {$iteration} itération(s).");
                break;
            }

            $remainingStmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending' AND attempts < COALESCE(max_attempts, {$defaultMaxAttempts})");
            $remaining = (int) $remainingStmt->fetchColumn();
            $queueLog("Itération #{$iteration}: {$remaining} email(s) restant(s)");

            try {
                $stmt = $pdo->prepare("
                    SELECT id, recipient_email, recipient_name, subject, body, attempts, max_attempts
                    FROM email_queue
                    WHERE status = 'pending'
                      AND attempts < COALESCE(max_attempts, {$defaultMaxAttempts})
                    ORDER BY created_at ASC
                    LIMIT :limit
                    FOR UPDATE SKIP LOCKED
                ");
            } catch (\Exception $e) {
                $stmt = $pdo->prepare("
                    SELECT id, recipient_email, recipient_name, subject, body, attempts, max_attempts
                    FROM email_queue
                    WHERE status = 'pending'
                      AND attempts < COALESCE(max_attempts, {$defaultMaxAttempts})
                    ORDER BY created_at ASC
                    LIMIT :limit
                ");
            }
            $stmt->bindValue(':limit', QUEUE_BATCH_SIZE, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                $queueLog("Aucun email en attente après itération #{$iteration}.");
                break;
            }

            $queueLog('Traitement de ' . count($rows) . ' email(s) dans cette itération.');

            $stopDueToTransientError = false;
            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $attempts = (int) $row['attempts'];
                $maxAttempts = (int) ($row['max_attempts'] ?? QUEUE_MAX_ATTEMPTS);

                try {
                    $recipientName = trim((string) ($row['recipient_name'] ?? ''));
                    $ok = $notifications->sendAutoReply(
                        $row['recipient_email'],
                        $row['subject'],
                        $row['body'],
                        [],
                        $recipientName
                    );

                    if ($ok) {
                        $pdo->prepare('UPDATE email_queue SET status = \'sent\', sent_at = NOW(), last_error = NULL WHERE id = ?')
                            ->execute([$id]);
                        $sent++;
                        usleep(QUEUE_DELAY_BETWEEN_EMAILS_US);
                    } else {
                        $err = 'Échec envoi (détails dans logs/newsletter_debug.log ou error_log PHP)';
                        if ($isTransientQueueError($err)) {
                            $pdo->prepare('UPDATE email_queue SET last_error = ? WHERE id = ?')->execute([$err, $id]);
                            $queueLog("Erreur temporaire (heuristique), pause: {$err}");
                            $stopDueToTransientError = true;
                            break;
                        }
                        $pdo->prepare('UPDATE email_queue SET attempts = attempts + 1, last_error = ? WHERE id = ?')
                            ->execute([$err, $id]);
                        if ($attempts + 1 >= $maxAttempts) {
                            $pdo->prepare("UPDATE email_queue SET status = 'failed' WHERE id = ?")->execute([$id]);
                        }
                        $failed++;
                        $queueLog("Échec #{$id}: {$row['recipient_email']} - {$err}");
                    }
                } catch (\Throwable $e) {
                    $err = $e->getMessage();
                    if ($isTransientQueueError($err)) {
                        $pdo->prepare('UPDATE email_queue SET last_error = ? WHERE id = ?')->execute([$err, $id]);
                        $queueLog("Exception temporaire, pause du lot: {$err}");
                        $stopDueToTransientError = true;
                        break;
                    }
                    $pdo->prepare('UPDATE email_queue SET attempts = attempts + 1, last_error = ? WHERE id = ?')
                        ->execute([$err, $id]);
                    if ($attempts + 1 >= $maxAttempts) {
                        $pdo->prepare("UPDATE email_queue SET status = 'failed' WHERE id = ?")->execute([$id]);
                    }
                    $failed++;
                    $queueLog("Exception #{$id}: {$row['recipient_email']} - {$err}");
                }

                $processed++;
            }

            if ($stopDueToTransientError) {
                $queueLog('Traitement interrompu (erreur considérée comme temporaire). Les emails restants restent en attente.');
                break;
            }

            $remainingAfterBatch = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending' AND attempts < COALESCE(max_attempts, {$defaultMaxAttempts})")->fetchColumn();
            $queueLog("Après traitement: {$remainingAfterBatch} email(s) encore en attente");

            $hasMoreEmails = ((int) $remainingAfterBatch > 0);
            $hasTimeLeft = ((time() - $startTime) < QUEUE_MAX_EXECUTION_TIME - 5);

            if ($hasMoreEmails && $hasTimeLeft) {
                sleep(QUEUE_SLEEP_BETWEEN_BATCHES);
            }
        } while ($hasMoreEmails && $hasTimeLeft);

        $finalPending = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending' AND attempts < COALESCE(max_attempts, {$defaultMaxAttempts})")->fetchColumn();
        $queueLog("Traitement terminé. Emails encore en attente: {$finalPending}");
        $queueLog("=== Fin : {$sent} envoyés, {$failed} échecs, {$processed} traités, {$finalPending} encore en attente ===");

        return [
            'sent' => $sent,
            'failed' => $failed,
            'processed' => $processed,
            'pending' => (int) $finalPending,
            'total_pending_before' => $totalPending,
        ];
    } catch (Throwable $e) {
        $queueLog('ERREUR CRITIQUE: ' . $e->getMessage());
        $queueLog($e->getTraceAsString());
        throw $e;
    }
}

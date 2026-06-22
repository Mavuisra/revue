<?php
// Script de traitement des emails en arrière-plan - à exécuter via cron
// Même chaîne d'envoi que le test newsletter (EmailNotifications::sendAutoReply).
$root = dirname(__DIR__);
if (is_file($root . '/vendor/autoload.php')) {
    require_once $root . '/vendor/autoload.php';
}
require_once $root . '/config/database.php';
require_once $root . '/includes/email_notifications.php';

$notifications = EmailNotifications::getInstance();

// Traiter les emails en attente
$stmt = $pdo->prepare("
    SELECT id, type, recipient_email, recipient_name, subject, body
    FROM email_queue
    WHERE status = \"pending\"
    AND attempts < 3
    ORDER BY created_at ASC
    LIMIT 10
");

$stmt->execute();
$pending_emails = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($pending_emails as $email) {
    try {
        // Marquer comme en cours de traitement
        $pdo->prepare("UPDATE email_queue SET attempts = attempts + 1 WHERE id = ?")->execute([$email["id"]]);

        $recipientName = isset($email["recipient_name"]) ? trim((string) $email["recipient_name"]) : "";
        $ok = $notifications->sendAutoReply(
            $email["recipient_email"],
            $email["subject"],
            $email["body"],
            [],
            $recipientName
        );

        if ($ok) {
            $pdo->prepare("UPDATE email_queue SET status = \"sent\", sent_at = NOW(), last_error = NULL WHERE id = ?")->execute([$email["id"]]);
            echo "Email envoyé : " . $email["recipient_email"] . "\n";
        } else {
            $err = "sendAutoReply a retourné false (voir logs PHP / newsletter_debug.log)";
            $pdo->prepare("UPDATE email_queue SET status = \"failed\", last_error = ? WHERE id = ?")->execute([$err, $email["id"]]);
            echo "Échec envoi : " . $email["recipient_email"] . "\n";
        }
    } catch (Exception $e) {
        $pdo->prepare("UPDATE email_queue SET status = \"failed\" WHERE id = ?")->execute([$email["id"]]);
        echo "Erreur : " . $e->getMessage() . "\n";
    }
}

echo "Traitement terminé : " . date("Y-m-d H:i:s") . "\n";
?>
<?php
/**
 * Script de traitement asynchrone de la queue d'emails newsletter
 * À exécuter en arrière-plan pour envoyer les emails par batch
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/email_notifications.php';
require_once __DIR__ . '/../includes/newsletter_email_helpers.php';

// Vérifier l'accès (peut être appelé depuis curl sans session)
$campaignId = isset($_GET['campaign_id']) ? intval($_GET['campaign_id']) : 0;

if ($campaignId <= 0) {
    http_response_code(400);
    echo "Campaign ID required";
    exit;
}

// Ignorer la limite de temps d'exécution pour les scripts longs
set_time_limit(0);
ignore_user_abort(true);

try {
    // Récupérer la campagne
    $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$campaign) {
        echo "Campaign not found";
        exit;
    }
    
    // Récupérer les emails en attente avec les noms d'utilisateurs (par batch de 50)
    $batchSize = 50;
    $stmt = $pdo->prepare("
        SELECT nq.id, nq.user_id, nq.user_email, u.username, u.full_name, u.name, u.email AS user_account_email
        FROM newsletter_queue nq
        LEFT JOIN users u ON nq.user_id = u.id
        WHERE nq.campaign_id = ? AND nq.status = 'pending' AND nq.attempts < 3
        ORDER BY nq.id ASC
        LIMIT ?
    ");
    $stmt->execute([$campaignId, $batchSize]);
    $pendingEmails = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($pendingEmails)) {
        // Plus d'emails en attente, marquer la campagne comme envoyée
        $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sent', sent_date = NOW() WHERE id = ?")->execute([$campaignId]);
        echo "All emails sent. Campaign completed.";
        exit;
    }
    
    $notifications = EmailNotifications::getInstance();
    $sentCount = 0;
    $failedCount = 0;
    
    foreach ($pendingEmails as $email) {
        try {
            // Marquer comme en cours de traitement
            $pdo->prepare("UPDATE newsletter_queue SET attempts = attempts + 1 WHERE id = ?")->execute([$email['id']]);
            
            // Personnaliser le contenu avec le nom de l'utilisateur
            $userName = newsletterRecipientDisplayName([
                'full_name' => $email['full_name'] ?? '',
                'name' => $email['name'] ?? '',
                'username' => $email['username'] ?? '',
                'email' => $email['user_account_email'] ?? $email['user_email'] ?? '',
            ]);
            $personalizedContent = personalizeEmailContent($campaign['content'], $userName);
            
            // Préparer le contenu de l'email avec le template
            ob_start();
            $title = $campaign['title'];
            $content = $personalizedContent;
            include __DIR__ . '/../templates/emails/newsletter_template.php';
            $email_content = ob_get_clean();
            
            // Envoyer l'email
            if ($notifications->sendAutoReply($email['user_email'], $campaign['title'], $email_content, [], $userName)) {
                $pdo->prepare("UPDATE newsletter_queue SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$email['id']]);
                $sentCount++;
            } else {
                $pdo->prepare("UPDATE newsletter_queue SET status = 'failed' WHERE id = ?")->execute([$email['id']]);
                $failedCount++;
            }
            
            // Petite pause pour éviter la surcharge du serveur
            usleep(100000); // 0.1 seconde
            
        } catch (Exception $e) {
            error_log("Error sending email to {$email['user_email']}: " . $e->getMessage());
            $pdo->prepare("UPDATE newsletter_queue SET status = 'failed' WHERE id = ?")->execute([$email['id']]);
            $failedCount++;
        }
    }
    
    echo "Batch processed: {$sentCount} sent, {$failedCount} failed. Remaining emails will be processed in next batch.";
    
    // Si il reste des emails, relancer le traitement après un court délai
    $remainingStmt = $pdo->prepare("SELECT COUNT(*) FROM newsletter_queue WHERE campaign_id = ? AND status = 'pending'");
    $remainingStmt->execute([$campaignId]);
    $remaining = $remainingStmt->fetchColumn();
    
    if ($remaining > 0) {
        // Relancer le traitement en arrière-plan après 2 secondes
        $baseUrl = newsletter_public_base_url();
        $processUrl = $baseUrl . '/admin/process_newsletter_queue.php?campaign_id=' . $campaignId;
        
        // Utiliser curl pour relancer de manière non bloquante
        $ch = curl_init($processUrl);
        curl_setopt($ch, CURLOPT_TIMEOUT, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
        curl_exec($ch);
        curl_close($ch);
    }
    
} catch (Exception $e) {
    error_log("Error in process_newsletter_queue.php: " . $e->getMessage());
    echo "Error: " . $e->getMessage();
}



<?php
/**
 * Script cron pour traiter les achats abandonnés
 * À exécuter toutes les heures
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/AbandonedPurchaseMailer.php';
require_once __DIR__ . '/../src/PurchaseTracker.php';

use App\AbandonedPurchaseMailer;
use App\PurchaseTracker;

// Logging
$logFile = __DIR__ . '/../logs/abandoned_purchase_cron.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    echo $logMessage;
}

logMessage("=== DÉBUT DU TRAITEMENT DES ACHATS ABANDONNÉS ===");

try {
    $mailer = new AbandonedPurchaseMailer($pdo);
    $tracker = new PurchaseTracker($pdo);
    
    $emailsSent = 0;
    $emailsFailed = 0;
    
    // 1. Traitement des rappels immédiats (2h après)
    logMessage("Recherche des achats pour rappel immédiat...");
    $immediatePurchases = $tracker->getAbandonedPurchasesForImmediateReminder();
    logMessage("Trouvé " . count($immediatePurchases) . " achats pour rappel immédiat");
    
    foreach ($immediatePurchases as $purchase) {
        try {
            $result = $mailer->sendImmediateReminder($purchase['id']);
            
            if ($result) {
                $emailsSent++;
                logMessage("✅ E-mail immédiat envoyé avec succès à: " . $purchase['user_email']);
            } else {
                $emailsFailed++;
                logMessage("❌ Échec envoi email immédiat pour: " . $purchase['user_email'] . " (Achat ID: " . $purchase['id'] . ")");
            }
            
            // Pause entre les envois pour éviter la surcharge
            sleep(2);
            
        } catch (Exception $e) {
            $emailsFailed++;
            logMessage("❌ Erreur lors de l'envoi de l'email immédiat: " . $e->getMessage());
        }
    }
    
    // 2. Traitement des rappels de suivi (3 jours après)
    logMessage("Recherche des achats pour rappel de suivi...");
    $followUpPurchases = $tracker->getAbandonedPurchasesForFollowUpReminder();
    logMessage("Trouvé " . count($followUpPurchases) . " achats pour rappel de suivi");
    
    foreach ($followUpPurchases as $purchase) {
        try {
            $result = $mailer->sendFollowUpReminder($purchase['id']);
            
            if ($result) {
                $emailsSent++;
                logMessage("✅ E-mail de suivi envoyé avec succès à: " . $purchase['user_email']);
            } else {
                $emailsFailed++;
                logMessage("❌ Échec envoi email de suivi pour: " . $purchase['user_email'] . " (Achat ID: " . $purchase['id'] . ")");
            }
            
            // Pause entre les envois
            sleep(2);
            
        } catch (Exception $e) {
            $emailsFailed++;
            logMessage("❌ Erreur lors de l'envoi de l'email de suivi: " . $e->getMessage());
        }
    }
    
    // 3. Marquage des achats expirés
    logMessage("Marquage des achats expirés...");
    $expiredCount = $tracker->markExpiredPurchases();
    logMessage("Marqué $expiredCount achats comme expirés");
    
    // 4. Statistiques
    $stats = $tracker->getStatistics();
    
    logMessage("=== STATISTIQUES DE CETTE EXÉCUTION ===");
    logMessage("E-mails immédiats envoyés: " . count($immediatePurchases));
    logMessage("E-mails de suivi envoyés: " . count($followUpPurchases));
    logMessage("Total d'e-mails envoyés: $emailsSent");
    logMessage("E-mails échoués: $emailsFailed");
    logMessage("Achats expirés: $expiredCount");
    logMessage("Achats actifs restants: " . $stats['active_purchases']);
    logMessage("E-mails envoyés aujourd'hui: " . $stats['emails_sent_today']);
    
    logMessage("=== FIN DU TRAITEMENT ===");
    
} catch (Exception $e) {
    logMessage("❌ ERREUR GÉNÉRALE: " . $e->getMessage());
    exit(1);
}
?>














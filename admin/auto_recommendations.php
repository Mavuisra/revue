<?php
/**
 * Système automatique d'envoi des recommandations d'articles
 * Peut être appelé via cron job ou directement depuis l'application
 */

// Configuration
require_once '../config/database.php';
require_once '../src/Mailer.php';

class AutoRecommendations
{
    private $pdo;
    private $mailer;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->mailer = new \App\Mailer();
    }

    /**
     * Vérifie si c'est le moment d'envoyer les recommandations
     * (tous les lundis entre 9h et 10h)
     */
    public function shouldSendRecommendations()
    {
        $currentDay = date('N'); // 1 = Lundi, 7 = Dimanche
        $currentHour = date('G'); // Heure 0-23

        // Envoyer tous les lundis entre 9h et 10h
        return ($currentDay == 1 && $currentHour >= 9 && $currentHour < 10);
    }

    /**
     * Vérifie si les recommandations ont déjà été envoyées cette semaine
     */
    public function wasSentThisWeek()
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) FROM article_recommendations
                WHERE email_sent_at >= DATE_SUB(CURRENT_DATE(), INTERVAL WEEKDAY(CURRENT_DATE()) DAY)
                AND YEARWEEK(email_sent_at, 1) = YEARWEEK(CURRENT_DATE(), 1)
            ");
            $stmt->execute();
            return $stmt->fetchColumn() > 0;
        } catch (Exception $e) {
            error_log("Erreur vérification recommandations hebdomadaires: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Point d'entrée principal pour l'exécution automatique
     */
    public function run()
    {
        echo "[" . date('Y-m-d H:i:s') . "] Démarrage du système automatique de recommandations\n";

        // Vérifier si c'est le bon moment
        if (!$this->shouldSendRecommendations()) {
            echo "❌ Pas le bon moment pour envoyer les recommandations (uniquement le lundi 9h-10h)\n";
            return false;
        }

        // Vérifier si déjà envoyé cette semaine
        if ($this->wasSentThisWeek()) {
            echo "⚠️ Les recommandations ont déjà été envoyées cette semaine\n";
            return false;
        }

        echo "✅ Conditions remplies, lancement de la campagne...\n";

        // Importer et exécuter le système de recommandations
        require_once '../cron/send_article_recommendations.php';

        try {
            $recommender = new ArticleRecommender($this->pdo);
            $result = $recommender->runRecommendationCampaign();

            if ($result) {
                echo "✅ Campagne automatique terminée avec succès\n";
                $this->logSuccess();
                return true;
            } else {
                echo "❌ Échec de la campagne automatique\n";
                $this->logError("Échec de l'exécution");
                return false;
            }
        } catch (Exception $e) {
            echo "❌ Erreur lors de la campagne automatique: " . $e->getMessage() . "\n";
            $this->logError($e->getMessage());
            return false;
        }
    }

    /**
     * Log une exécution réussie
     */
    private function logSuccess()
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO system_logs (event_type, message, created_at)
                VALUES ('auto_recommendations', 'Campagne de recommandations envoyée automatiquement', NOW())
            ");
            $stmt->execute();
        } catch (Exception $e) {
            // Ignore les erreurs de logging
        }
    }

    /**
     * Log une erreur
     */
    private function logError($message)
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO system_logs (event_type, message, severity, created_at)
                VALUES ('auto_recommendations', ?, 'error', NOW())
            ");
            $stmt->execute([$message]);
        } catch (Exception $e) {
            // Ignore les erreurs de logging
        }

        // Log aussi dans error_log
        error_log("Auto-recommendations error: " . $message);
    }

    /**
     * Force l'exécution (pour les tests ou exécution manuelle)
     */
    public function forceRun()
    {
        echo "[" . date('Y-m-d H:i:s') . "] Exécution forcée du système de recommandations\n";

        require_once '../cron/send_article_recommendations.php';

        try {
            $recommender = new ArticleRecommender($this->pdo);
            $result = $recommender->runRecommendationCampaign();

            if ($result) {
                echo "✅ Exécution forcée terminée avec succès\n";
                return true;
            } else {
                echo "❌ Échec de l'exécution forcée\n";
                return false;
            }
        } catch (Exception $e) {
            echo "❌ Erreur lors de l'exécution forcée: " . $e->getMessage() . "\n";
            return false;
        }
    }
}

// Fonction pour vérifier/créer la table system_logs
function ensureSystemLogsTable($pdo)
{
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'system_logs'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec("
                CREATE TABLE system_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    event_type VARCHAR(50) NOT NULL,
                    message TEXT,
                    severity ENUM('info', 'warning', 'error') DEFAULT 'info',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_event_type (event_type),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            echo "Table system_logs créée\n";
        }
    } catch (Exception $e) {
        // Ignore les erreurs de création de table
    }
}

// Point d'entrée du script
try {
    ensureSystemLogsTable($pdo);

    $autoRec = new AutoRecommendations($pdo);

    // Vérifier les arguments de ligne de commande
    $force = isset($argv[1]) && $argv[1] === '--force';

    if ($force) {
        // Exécution forcée (pour tests)
        $autoRec->forceRun();
    } else {
        // Exécution automatique normale
        $autoRec->run();
    }

} catch (Exception $e) {
    echo "Erreur générale: " . $e->getMessage() . "\n";
    exit(1);
}
?>

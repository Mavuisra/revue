<?php
/**
 * Script pour déclencher manuellement l'envoi des recommandations
 * Accessible depuis l'interface admin
 */

// Vérifier l'accès admin
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Empêcher les timeouts longs
set_time_limit(300); // 5 minutes maximum

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'trigger_auto':
        // Déclencher le système automatique
        try {
            require_once 'auto_recommendations.php';

            $autoRec = new AutoRecommendations($pdo);
            $result = $autoRec->forceRun();

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Système automatique de recommandations exécuté avec succès'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Échec de l\'exécution du système automatique'
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage()
            ]);
        }
        break;

    case 'trigger_manual':
        // Déclencher manuellement la campagne
        try {
            require_once '../cron/send_article_recommendations.php';

            $recommender = new ArticleRecommender($pdo);
            $result = $recommender->runRecommendationCampaign();

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Campagne manuelle de recommandations exécutée avec succès'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Échec de la campagne manuelle'
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage()
            ]);
        }
        break;

    case 'reset_weekly_flag':
        // Réinitialiser le drapeau hebdomadaire (pour tests)
        try {
            $tempFile = sys_get_temp_dir() . '/congoafrique_auto_recommendations_' . date('Y_W');
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Drapeau hebdomadaire réinitialisé'
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la réinitialisation'
            ]);
        }
        break;

    default:
        echo json_encode([
            'success' => false,
            'message' => 'Action non reconnue'
        ]);
}

exit();
?>

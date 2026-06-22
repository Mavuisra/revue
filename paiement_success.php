<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure les fichiers nécessaires
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'includes/env.php';
require_once 'config/config.php';
require_once 'includes/functions.php';

// Récupérer les paramètres de l'URL
$orderNumber = $_GET['orderNumber'] ?? null;
$reference = $_GET['reference'] ?? null;

if ($orderNumber && $reference) {
    try {
        // Mettre à jour le statut du paiement dans la base de données
        $stmt = $pdo->prepare("
            UPDATE article_purchases 
            SET status = 'completed', 
                updated_at = NOW() 
            WHERE order_number = ? AND reference = ? AND status = 'pending'
        ");
        $stmt->execute([$orderNumber, $reference]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['success_message'] = "Votre paiement a été effectué avec succès. Vous pouvez maintenant accéder à l'article.";
        } else {
            $_SESSION['warning_message'] = "Le paiement a été effectué mais nous n'avons pas pu mettre à jour son statut. Veuillez contacter le support.";
        }
    } catch (Exception $e) {
        error_log("Erreur lors de la mise à jour du statut de paiement: " . $e->getMessage());
        $_SESSION['error_message'] = "Une erreur est survenue lors de la validation de votre paiement. Veuillez contacter le support.";
    }
} else {
    $_SESSION['error_message'] = "Paramètres de paiement manquants.";
}

// Rediriger vers la page de l'article
if (isset($_SESSION['last_article_id'])) {
    header('Location: /article/' . $_SESSION['last_article_id']);
} else {
    header('Location: /accueil');
}
exit(); 
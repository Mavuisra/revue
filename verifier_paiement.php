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
require_once 'pages/article.php'; // Inclure le fichier contenant la classe ArticlePaymentSystem

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Vous devez être connecté pour vérifier le statut de votre paiement.";
    header('Location: /membre/connexion');
    exit();
}

// Récupérer le numéro de commande
$orderNumber = isset($_GET['orderNumber']) ? $_GET['orderNumber'] : null;

if (!$orderNumber) {
    $_SESSION['error_message'] = "Numéro de commande manquant.";
    header('Location: /accueil');
    exit();
}

try {
    // Récupérer les informations de la commande
    $stmt = $pdo->prepare("
        SELECT * FROM article_purchases 
        WHERE order_number = ? AND user_id = ?
    ");
    $stmt->execute([$orderNumber, $_SESSION['user_id']]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
        $_SESSION['error_message'] = "Commande non trouvée.";
        header('Location: /accueil');
        exit();
    }

    // Initialiser le système de paiement
    $paymentSystem = new ArticlePaymentSystem($pdo, $purchase['article_id'], $_SESSION['user_id']);

    // Vérifier le statut de la transaction
    $result = $paymentSystem->checkTransactionStatus($orderNumber);

    // Vérifier le code de réponse
    if ($result['code'] === '0') {
        // Vérifier le statut de la transaction
        if ($result['status'] === '0') {
            // Transaction réussie
            $_SESSION['success_message'] = "Votre paiement a été confirmé. Vous pouvez maintenant accéder à l'article.";
            header('Location: /article/' . $purchase['article_id']);
            exit();
        } else {
            // Transaction échouée
            $_SESSION['error_message'] = "Le paiement n'a pas abouti. Veuillez réessayer.";
            header('Location: /article/' . $purchase['article_id']);
            exit();
        }
    } else {
        // Erreur de la requête
        $_SESSION['error_message'] = "Erreur lors de la vérification du paiement. Veuillez réessayer.";
        header('Location: /article/' . $purchase['article_id']);
        exit();
    }

} catch (Exception $e) {
    error_log("Erreur dans verifier_paiement.php : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors de la vérification du paiement.";
    header('Location: /accueil');
    exit();
}
?> 
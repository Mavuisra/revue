<?php
// Démarrer la session
session_start();

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/env.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit;
}

// Vérifier les paramètres requis
if (!isset($_GET['orderNumber']) || !isset($_GET['status'])) {
    header('Location: /pages/error.php?message=Paramètres manquants');
    exit;
}

try {
    // Récupérer le paiement
    $stmt = $pdo->prepare("
        SELECT * FROM article_purchases 
        WHERE order_number = ? AND user_id = ?
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute([$_GET['orderNumber'], $_SESSION['user_id']]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
        header('Location: /pages/error.php?message=Paiement non trouvé');
        exit;
    }

    // Rediriger en fonction du statut
    if ($_GET['status'] === 'success') {
        // Vérifier si le paiement est déjà confirmé
        if ($purchase['status'] === 'completed') {
            header('Location: /pages/article.php?id=' . $purchase['article_id']);
            exit;
        }

        // Si le paiement n'est pas encore confirmé, rediriger vers la page d'attente
        header('Location: /pages/article.php?id=' . $purchase['article_id'] . '&pending=1');
        exit;
    } else {
        // En cas d'échec, rediriger vers la page d'erreur
        header('Location: /pages/error.php?message=Le paiement a échoué');
        exit;
    }

} catch (Exception $e) {
    error_log("Erreur retour paiement: " . $e->getMessage());
    header('Location: /pages/error.php?message=Une erreur est survenue');
    exit;
} 
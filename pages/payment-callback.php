<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../includes/env.php';
require_once '../config/config.php';
require_once '../includes/functions.php';
require_once '../src/Services/FlexPayService.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Récupérer les paramètres de retour de FlexPay
$reference = $_GET['reference'] ?? '';
$status = $_GET['status'] ?? '';
$orderNumber = $_GET['orderNumber'] ?? '';

if (empty($reference) || empty($status) || empty($orderNumber)) {
    $_SESSION['error_message'] = "Paramètres de paiement invalides";
    header('Location: /accueil');
    exit();
}

try {
    // Mettre à jour le statut de la transaction
    $stmt = $pdo->prepare("
        UPDATE article_purchases 
        SET status = ?, 
            updated_at = NOW()
        WHERE order_number = ? AND reference = ?
    ");
    $stmt->execute([$status, $orderNumber, $reference]);

    // Récupérer l'ID de l'article associé à cette transaction
    $stmt = $pdo->prepare("
        SELECT article_id 
        FROM article_purchases 
        WHERE order_number = ? AND reference = ?
    ");
    $stmt->execute([$orderNumber, $reference]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($status === 'completed') {
        $_SESSION['success_message'] = "Paiement effectué avec succès ! Vous pouvez maintenant télécharger l'article.";
        header('Location: /article/' . $purchase['article_id']);
    } else {
        $_SESSION['error_message'] = "Le paiement n'a pas été effectué. Veuillez réessayer.";
        header('Location: /article/' . $purchase['article_id']);
    }
    exit();

} catch (Exception $e) {
    error_log("Erreur lors du traitement du callback FlexPay: " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors du traitement de votre paiement.";
    header('Location: /accueil');
    exit();
} 
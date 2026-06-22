<?php
// Démarrer la session
session_start();

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Vous devez être connecté pour effectuer un paiement";
    header('Location: /membre/connexion');
    exit();
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/services/FlexPayService.php';

// Vérifier si l'ID de l'article est fourni
if (!isset($_POST['article_id']) || !is_numeric($_POST['article_id'])) {
    $_SESSION['error_message'] = "ID d'article invalide";
    header('Location: /');
    exit();
}

// Récupérer les données du formulaire
$article_id = (int)$_POST['article_id'];
$phone = isset($_POST['telephone']) ? trim($_POST['telephone']) : '';
$amount = 1.5; // Montant fixe pour les articles

// Vérifier si le numéro de téléphone est fourni
if (empty($phone)) {
    // Récupérer le numéro de téléphone de l'utilisateur depuis la base de données
    $stmt = $pdo->prepare("SELECT phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user || empty($user['phone'])) {
        $_SESSION['error_message'] = "Un numéro de téléphone est requis pour le paiement. Veuillez mettre à jour votre profil.";
        header('Location: /membre/profil');
        exit();
    }
    
    $phone = $user['phone'];
}

// Générer une référence unique
$reference = 'CONGOAFRIQUE-' . $article_id . '-' . time();

try {
    // Vérifier si l'utilisateur a déjà payé pour cet article
    $stmt = $pdo->prepare("SELECT * FROM article_purchases WHERE user_id = ? AND article_id = ? AND status = 'completed'");
    $stmt->execute([$_SESSION['user_id'], $article_id]);
    $existingPurchase = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingPurchase) {
        $_SESSION['success_message'] = "Vous avez déjà acheté cet article";
        header('Location: /article/' . $article_id);
        exit();
    }
    
    // Vérifier s'il y a un paiement en cours
    $stmt = $pdo->prepare("SELECT * FROM article_purchases WHERE user_id = ? AND article_id = ? AND status = 'pending' AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt->execute([$_SESSION['user_id'], $article_id]);
    $pendingPurchase = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($pendingPurchase) {
        $_SESSION['warning_message'] = "Vous avez déjà un paiement en cours pour cet article";
        header('Location: /article/' . $article_id);
        exit();
    }
    
    // Initialiser le service FlexPay
    $flexPay = new App\Services\FlexPayService();
    
    // Créer le paiement
    $result = $flexPay->createPayment($amount, $phone, "Achat de l'article " . $article_id);
    
    if ($result['success']) {
        // Enregistrer le paiement dans la base de données
        $stmt = $pdo->prepare("
            INSERT INTO article_purchases (
                user_id, 
                article_id, 
                order_number, 
                reference,
                amount, 
                currency,
                status, 
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $stmt->execute([
            $_SESSION['user_id'],
            $article_id,
            $result['orderNumber'],
            $result['reference'],
            $amount,
            'USD'
        ]);
        
        // Stocker les informations en session
        $_SESSION['payment_article_id'] = $article_id;
        $_SESSION['payment_order_number'] = $result['orderNumber'];
        
        // Rediriger vers l'URL de paiement
        header('Location: ' . $result['payment_url']);
        exit();
    } else {
        $_SESSION['error_message'] = $result['message'] ?? "Une erreur est survenue lors de l'initiation du paiement";
        header('Location: /article/' . $article_id);
        exit();
    }
} catch (Exception $e) {
    error_log("Erreur initiation paiement: " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur technique est survenue. Veuillez réessayer plus tard.";
    header('Location: /article/' . $article_id);
    exit();
} 
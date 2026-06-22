<?php
// Démarrer la session
session_start();

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/env.php';

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée');
}

// Récupérer les données du callback
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    exit('Données invalides');
}

// Vérifier les données requises
if (!isset($data['orderNumber']) || !isset($data['status'])) {
    http_response_code(400);
    exit('Données manquantes');
}

try {
    // Récupérer le paiement en attente
    $stmt = $pdo->prepare("
        SELECT * FROM article_purchases 
        WHERE order_number = ? AND status = 'pending'
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute([$data['orderNumber']]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
        http_response_code(404);
        exit('Paiement non trouvé');
    }

    // Mettre à jour le statut du paiement
    $status = $data['status'] === 'success' ? 'completed' : 'failed';
    
    $stmt = $pdo->prepare("
        UPDATE article_purchases 
        SET status = ?, 
            updated_at = NOW(),
            payment_response = ?
        WHERE order_number = ?
    ");
    
    $stmt->execute([
        $status,
        json_encode($data),
        $data['orderNumber']
    ]);

    // Si le paiement est réussi, envoyer un email de confirmation
    if ($status === 'completed') {
        // Récupérer les informations de l'utilisateur
        $stmt = $pdo->prepare("SELECT email, username FROM users WHERE id = ?");
        $stmt->execute([$purchase['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Envoyer l'email de confirmation de paiement
            require_once __DIR__ . '/../../src/Mailer.php';
            $mailer = new \App\Mailer();

            $templateData = [
                'username' => $user['username'],
                'amount' => $purchase['amount'] ?? '2.00',
                'description' => 'Accès à l\'article scientifique - Congo-Afrique',
                'reference' => $purchase['order_number'] ?? '',
                'downloadUrl' => 'https://congoafrique.cd/membre/my_purchases.php',
                'dashboardUrl' => 'https://congoafrique.cd/membre/tableau-de-bord'
            ];

            $mailer->sendEmail(
                $user['email'],
                'Confirmation de paiement - Article Congo-Afrique',
                'payment_success_notification',
                $templateData,
                $user['username']
            );
        }
    }

    // Répondre à FlexPay
    http_response_code(200);
    echo json_encode(['status' => 'ok']);

} catch (Exception $e) {
    error_log("Erreur callback paiement: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors du traitement du callback']);
} 
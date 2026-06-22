<?php
/**
 * API pour vérifier le statut d'un paiement FlexPay
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Non autorisé'
    ]);
    exit;
}

// Récupérer les données
$input = json_decode(file_get_contents('php://input'), true);
$orderNumber = $input['order_number'] ?? null;
$articleId = $input['article_id'] ?? null;

if (empty($orderNumber) || empty($articleId)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Paramètres manquants'
    ]);
    exit;
}

try {
    // Vérifier que le paiement appartient à l'utilisateur
    $stmt = $pdo->prepare("
        SELECT id, status, user_id, article_id 
        FROM article_purchases 
        WHERE order_number = ? AND user_id = ? AND article_id = ?
    ");
    $stmt->execute([$orderNumber, $_SESSION['user_id'], $articleId]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$purchase) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Transaction non trouvée'
        ]);
        exit;
    }
    
    // Si déjà complété, retourner directement
    if ($purchase['status'] === 'completed') {
        echo json_encode([
            'success' => true,
            'status' => 'completed',
            'message' => 'Paiement confirmé'
        ]);
        exit;
    }
    
    // Vérifier auprès de FlexPay
    require_once __DIR__ . '/../includes/env.php';
    $token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');
    
    if (empty($token)) {
        throw new Exception('Token FlexPay manquant');
    }
    
    $url = 'https://backend.flexpay.cd/api/rest/v1/check/' . urlencode($orderNumber);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: " . $token,
            "Content-Type: application/json"
        ],
        CURLOPT_TIMEOUT => 10
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        echo json_encode([
            'success' => false,
            'status' => 'pending',
            'message' => 'Impossible de vérifier le statut'
        ]);
        exit;
    }
    
    $result = json_decode($response, true);
    
    if ($result && $result['code'] === '0' && isset($result['transaction'])) {
        $transaction = $result['transaction'];
        $flexpayStatus = $transaction['status'] ?? null;
        
        // Si le paiement est réussi (status = '0')
        if ($flexpayStatus === '0' || $flexpayStatus === 0) {
            // Mettre à jour dans la base de données
            $amountFromFlexPay = $transaction['amountMerchant'] ?? $transaction['amount'] ?? $transaction['amountCustomer'] ?? null;
            
            $updateStmt = $pdo->prepare("
                UPDATE article_purchases 
                SET status = 'completed',
                    amount = COALESCE(?, amount),
                    flexpay_response = ?,
                    updated_at = NOW()
                WHERE order_number = ? AND status = 'pending'
            ");
            $updateStmt->execute([
                $amountFromFlexPay,
                $response,
                $orderNumber
            ]);
            
            echo json_encode([
                'success' => true,
                'status' => 'completed',
                'message' => 'Paiement confirmé'
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'status' => 'pending',
                'message' => 'Paiement en attente'
            ]);
        }
    } else {
        echo json_encode([
            'success' => true,
            'status' => 'pending',
            'message' => 'Paiement en attente'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Erreur vérification statut paiement: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la vérification'
    ]);
}







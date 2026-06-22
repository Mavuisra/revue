<?php
/**
 * API de paiement FlexPay - VERSION SÉCURISÉE
 * Version: 2.0
 * Date: 2025-01-18
 * 
 * SÉCURITÉ:
 * - Protection CSRF
 * - Rate limiting
 * - Validation de l'origine
 * - Authentification requise
 * - Validation des données
 * - Logging détaillé
 */

// Démarrer la session
session_start();

// Inclure les fichiers de sécurité
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config/security_config.php';
require_once __DIR__ . '/../includes/security_helpers.php';

// Définir les headers de sécurité
setSecurityHeaders();

// ============================================================================
// 1. VÉRIFICATION DE L'AUTHENTIFICATION
// ============================================================================

if (!isset($_SESSION['user_id'])) {
    securityLog('payment_unauthorized', [], 'WARNING');
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé. Veuillez vous connecter.']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// ============================================================================
// 2. VÉRIFICATION DE LA MÉTHODE HTTP
// ============================================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    securityLog('payment_invalid_method', [
        'method' => $_SERVER['REQUEST_METHOD']
    ], 'WARNING');
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit();
}

// ============================================================================
// 3. VALIDATION DE L'ORIGINE
// ============================================================================

if (!validateOrigin(ALLOWED_ORIGINS)) {
    securityLog('payment_invalid_origin', [
        'origin' => $_SERVER['HTTP_ORIGIN'] ?? 'none',
        'user_id' => $user_id
    ], 'WARNING');
    http_response_code(403);
    echo json_encode(['error' => 'Origine non autorisée']);
    exit();
}

// ============================================================================
// 4. RÉCUPÉRATION ET VALIDATION DES DONNÉES
// ============================================================================

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || json_last_error() !== JSON_ERROR_NONE) {
    securityLog('payment_invalid_json', [
        'error' => json_last_error_msg(),
        'user_id' => $user_id
    ], 'WARNING');
    http_response_code(400);
    echo json_encode(['error' => 'Données JSON invalides']);
    exit();
}

// ============================================================================
// 5. PROTECTION CSRF
// ============================================================================

$csrfToken = $data['csrf_token'] ?? '';

if (empty($csrfToken) || !verifyCSRFToken($csrfToken)) {
    securityLog('payment_csrf_failed', [
        'user_id' => $user_id,
        'has_token' => !empty($csrfToken)
    ], 'CRITICAL');
    http_response_code(403);
    echo json_encode(['error' => 'Token de sécurité invalide. Veuillez rafraîchir la page.']);
    exit();
}

// ============================================================================
// 6. VALIDATION DE L'ARTICLE ID
// ============================================================================

if (!isset($data['article_id']) || !is_numeric($data['article_id'])) {
    securityLog('payment_invalid_article', [
        'article_id' => $data['article_id'] ?? 'missing',
        'user_id' => $user_id
    ], 'WARNING');
    http_response_code(400);
    echo json_encode(['error' => 'ID d\'article invalide']);
    exit();
}

$article_id = (int)$data['article_id'];

// ============================================================================
// 7. RATE LIMITING
// ============================================================================

$rateLimit = checkPaymentRateLimit($pdo, $user_id, MAX_PAYMENT_ATTEMPTS, PAYMENT_RATE_LIMIT_WINDOW);

if (!$rateLimit['allowed']) {
    $resetTime = date('H:i', $rateLimit['reset_time'] ?? time());
    
    securityLog('payment_rate_limit_exceeded', [
        'user_id' => $user_id,
        'attempts' => $rateLimit['current_count'],
        'reset_time' => $resetTime
    ], 'WARNING');
    
    http_response_code(429);
    echo json_encode([
        'error' => 'Trop de tentatives de paiement. Veuillez réessayer après ' . $resetTime,
        'retry_after' => $rateLimit['reset_time'] ?? time() + 3600
    ]);
    exit();
}

// Log du nombre de tentatives restantes
securityLog('payment_rate_limit_check', [
    'user_id' => $user_id,
    'remaining' => $rateLimit['remaining']
], 'DEBUG');

// ============================================================================
// 8. CLASSE DE PAIEMENT FLEXPAY
// ============================================================================

class FlexPayAPI {
    private $merchantId;
    private $token;
    private $baseUrl = 'https://backend.flexpay.cd/api/rest/v1/paymentService';
    private $amount = 2.0; // Montant fixe pour les articles (défini aussi dans config)

    public function __construct() {
        $this->merchantId = $_ENV['FLEXPAY_MERCHANT_ID'] ?? getenv('FLEXPAY_MERCHANT_ID');
        $this->token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');
        
        // Utiliser le montant de la configuration si disponible
        if (defined('ARTICLE_PRICE')) {
            $this->amount = ARTICLE_PRICE;
        }

        if (empty($this->merchantId) || empty($this->token)) {
            throw new Exception("Configuration FlexPay manquante");
        }
    }

    public function createPayment($article_id, $user_id) {
        try {
            global $pdo;
            
            // Récupérer le numéro de téléphone de l'utilisateur
            $stmt = $pdo->prepare("SELECT phone FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || empty($user['phone'])) {
                securityLog('payment_no_phone', [
                    'user_id' => $user_id,
                    'article_id' => $article_id
                ], 'WARNING');
                
                return [
                    'success' => false,
                    'error' => "Votre numéro de téléphone est nécessaire pour le paiement. Veuillez compléter votre profil."
                ];
            }
            
            // Vérifier si l'utilisateur a déjà acheté cet article
            $stmt = $pdo->prepare("
                SELECT id FROM article_purchases 
                WHERE user_id = ? AND article_id = ? AND status = 'completed'
            ");
            $stmt->execute([$user_id, $article_id]);
            
            if ($stmt->fetch()) {
                securityLog('payment_already_purchased', [
                    'user_id' => $user_id,
                    'article_id' => $article_id
                ], 'INFO');
                
                return [
                    'success' => false,
                    'error' => "Vous avez déjà acheté cet article."
                ];
            }
            
            // Vérifier s'il y a un paiement en cours (< 1h)
            $stmt = $pdo->prepare("
                SELECT id FROM article_purchases 
                WHERE user_id = ? AND article_id = ? AND status = 'pending'
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->execute([$user_id, $article_id]);
            
            if ($stmt->fetch()) {
                securityLog('payment_already_pending', [
                    'user_id' => $user_id,
                    'article_id' => $article_id
                ], 'INFO');
                
                return [
                    'success' => false,
                    'error' => "Un paiement est déjà en cours pour cet article."
                ];
            }
            
            // Générer un numéro de commande unique
            $orderNumber = 'CA' . str_pad($article_id, 4, '0', STR_PAD_LEFT) . time() . rand(100, 999);
            
            // Préparation des données pour FlexPay
            $paymentData = [
                'merchant' => $this->merchantId,
                'amount' => $this->amount,
                'currency' => 'USD',
                'phone' => $user['phone'],
                'orderNumber' => $orderNumber,
                'description' => "Achat article scientifique #" . $article_id,
                'callbackUrl' => 'https://' . $_SERVER['HTTP_HOST'] . '/callback.php',
                'returnUrl' => 'https://' . $_SERVER['HTTP_HOST'] . '/payment/retour.php?orderNumber=' . $orderNumber
            ];
            
            securityLog('payment_flexpay_request', [
                'user_id' => $user_id,
                'article_id' => $article_id,
                'orderNumber' => $orderNumber,
                'amount' => $this->amount
            ], 'INFO');

            // Appel à l'API FlexPay
            $ch = curl_init($this->baseUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: ' . $this->token,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                securityLog('payment_curl_error', [
                    'error' => $curlError,
                    'orderNumber' => $orderNumber
                ], 'CRITICAL');
                throw new Exception("Erreur de connexion: " . $curlError);
            }

            if ($httpCode !== 200) {
                securityLog('payment_http_error', [
                    'http_code' => $httpCode,
                    'response' => substr($response, 0, 500),
                    'orderNumber' => $orderNumber
                ], 'CRITICAL');
                throw new Exception("Erreur HTTP: " . $httpCode);
            }

            $result = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                securityLog('payment_json_error', [
                    'error' => json_last_error_msg(),
                    'orderNumber' => $orderNumber
                ], 'CRITICAL');
                throw new Exception("Erreur de réponse FlexPay");
            }

            if (!isset($result['code']) || $result['code'] !== '1') {
                securityLog('payment_flexpay_error', [
                    'code' => $result['code'] ?? 'none',
                    'message' => $result['message'] ?? 'unknown',
                    'orderNumber' => $orderNumber
                ], 'WARNING');
                throw new Exception("Erreur FlexPay: " . ($result['message'] ?? 'Erreur inconnue'));
            }

            // Enregistrer le paiement en attente dans la base de données
            $stmt = $pdo->prepare("
                INSERT INTO article_purchases (
                    user_id, 
                    article_id, 
                    order_number, 
                    amount, 
                    currency,
                    status, 
                    created_at
                ) VALUES (?, ?, ?, ?, 'USD', 'pending', NOW())
            ");
            
            $stmt->execute([
                $user_id,
                $article_id,
                $orderNumber,
                $this->amount
            ]);

            securityLog('payment_created', [
                'user_id' => $user_id,
                'article_id' => $article_id,
                'orderNumber' => $orderNumber,
                'amount' => $this->amount
            ], 'INFO');

            return [
                'success' => true,
                'payment_url' => $result['payment_url'],
                'order_number' => $orderNumber
            ];

        } catch (Exception $e) {
            securityLog('payment_exception', [
                'message' => $e->getMessage(),
                'user_id' => $user_id,
                'article_id' => $article_id
            ], 'CRITICAL');
            
            return [
                'success' => false,
                'error' => SECURITY_SHOW_ERRORS ? $e->getMessage() : 'Une erreur est survenue'
            ];
        }
    }
}

// ============================================================================
// 9. TRAITEMENT DU PAIEMENT
// ============================================================================

try {
    // Initialiser l'API FlexPay
    $flexpay = new FlexPayAPI();
    
    // Créer le paiement
    $result = $flexpay->createPayment($article_id, $user_id);
    
    if ($result['success']) {
        // Enregistrer l'ID de l'article et le numéro de commande dans la session
        $_SESSION['payment_article_id'] = $article_id;
        $_SESSION['payment_order_number'] = $result['order_number'];
        
        // Retourner la réponse
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'payment_url' => $result['payment_url'],
            'order_number' => $result['order_number']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $result['error']
        ]);
    }
    
} catch (Exception $e) {
    securityLog('payment_fatal_error', [
        'message' => $e->getMessage(),
        'user_id' => $user_id,
        'article_id' => $article_id
    ], 'CRITICAL');
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => SECURITY_SHOW_ERRORS ? $e->getMessage() : 'Une erreur est survenue lors du traitement du paiement'
    ]);
}

<?php
/**
 * Fonctions de sécurité avancées pour le système de paiement
 * Version: 1.0
 * Date: 2025-01-18
 * 
 * Ce fichier contient toutes les fonctions de sécurité pour protéger
 * le système de paiement contre les attaques courantes
 */

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * ============================================================================
 * 1. PROTECTION CSRF (Cross-Site Request Forgery)
 * ============================================================================
 */

/**
 * Génère un token CSRF unique pour le formulaire
 * @return string Le token CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie la validité d'un token CSRF
 * @param string $token Le token à vérifier
 * @return bool True si valide, False sinon
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Génère le champ input HTML pour le token CSRF
 * @return string Le code HTML du champ
 */
function getCSRFField() {
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * ============================================================================
 * 2. AUTHENTIFICATION CALLBACK FLEXPAY
 * ============================================================================
 */

/**
 * Vérifie si le callback vient vraiment de FlexPay
 * Méthode 1: Vérification de signature HMAC
 * 
 * @param array $data Les données du callback
 * @param string $signature La signature reçue
 * @return bool True si signature valide
 */
function verifyFlexPaySignature($data, $signature) {
    $token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');
    
    if (empty($token) || empty($signature)) {
        return false;
    }
    
    // Créer la signature attendue
    $payload = json_encode($data, JSON_UNESCAPED_SLASHES);
    $expectedSignature = hash_hmac('sha256', $payload, $token);
    
    // Comparaison sécurisée pour éviter les timing attacks
    return hash_equals($expectedSignature, $signature);
}

/**
 * Vérifie si l'IP provient de FlexPay
 * Méthode 2: Whitelist IP (backup si pas de signature)
 * 
 * @return bool True si IP autorisée
 */
function verifyFlexPayIP() {
    // IPs autorisées de FlexPay (à mettre à jour selon la documentation FlexPay)
    $allowedIPs = [
        '197.148.21.0/24',  // Réseau FlexPay (exemple)
        '41.243.0.0/16',    // Réseau Congo (exemple)
        '127.0.0.1',        // Localhost pour tests
        '::1'               // Localhost IPv6 pour tests
    ];
    
    $clientIP = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // Si en mode développement, autoriser localhost
    if (in_array($clientIP, ['127.0.0.1', '::1', 'localhost'])) {
        return true;
    }
    
    // Vérifier si l'IP est dans les plages autorisées
    foreach ($allowedIPs as $allowedIP) {
        if (ipInRange($clientIP, $allowedIP)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Vérifie si une IP est dans une plage CIDR
 * @param string $ip L'IP à vérifier
 * @param string $range La plage CIDR
 * @return bool
 */
function ipInRange($ip, $range) {
    if (strpos($range, '/') === false) {
        // IP exacte
        return $ip === $range;
    }
    
    list($subnet, $bits) = explode('/', $range);
    $ip = ip2long($ip);
    $subnet = ip2long($subnet);
    $mask = -1 << (32 - $bits);
    $subnet &= $mask;
    return ($ip & $mask) == $subnet;
}

/**
 * ============================================================================
 * 3. RATE LIMITING
 * ============================================================================
 */

/**
 * Vérifie si l'utilisateur a dépassé la limite de tentatives de paiement
 * @param PDO $pdo Connexion à la base de données
 * @param int $user_id ID de l'utilisateur
 * @param int $maxAttempts Nombre max de tentatives (défaut: 5)
 * @param int $timeWindow Fenêtre de temps en secondes (défaut: 3600 = 1h)
 * @return array ['allowed' => bool, 'remaining' => int, 'reset_time' => timestamp]
 */
function checkPaymentRateLimit($pdo, $user_id, $maxAttempts = 5, $timeWindow = 3600) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count, MIN(created_at) as first_attempt
            FROM article_purchases 
            WHERE user_id = ? 
            AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([$user_id, $timeWindow]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $count = (int)$result['count'];
        $allowed = $count < $maxAttempts;
        $remaining = max(0, $maxAttempts - $count);
        
        // Calculer le temps avant reset
        $resetTime = null;
        if (!$allowed && $result['first_attempt']) {
            $resetTime = strtotime($result['first_attempt']) + $timeWindow;
        }
        
        return [
            'allowed' => $allowed,
            'remaining' => $remaining,
            'reset_time' => $resetTime,
            'current_count' => $count
        ];
        
    } catch (Exception $e) {
        error_log("Erreur rate limiting: " . $e->getMessage());
        // En cas d'erreur, autoriser pour ne pas bloquer le système
        return ['allowed' => true, 'remaining' => $maxAttempts];
    }
}

/**
 * ============================================================================
 * 4. VALIDATION DES MONTANTS
 * ============================================================================
 */

/**
 * Vérifie que le montant d'un paiement correspond au prix attendu
 * @param float $receivedAmount Montant reçu
 * @param float $expectedAmount Montant attendu
 * @param float $tolerance Tolérance (défaut: 0.01)
 * @return bool True si montant valide
 */
function validatePaymentAmount($receivedAmount, $expectedAmount, $tolerance = 0.01) {
    $diff = abs($receivedAmount - $expectedAmount);
    return $diff <= $tolerance;
}

/**
 * ============================================================================
 * 5. LOGGING DE SÉCURITÉ
 * ============================================================================
 */

/**
 * Enregistre un événement de sécurité dans les logs
 * @param string $event Type d'événement
 * @param array $data Données associées
 * @param string $level Niveau (INFO, WARNING, CRITICAL)
 */
function securityLog($event, $data = [], $level = 'INFO') {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'level' => $level,
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'user_id' => $_SESSION['user_id'] ?? 'guest',
        'data' => $data
    ];
    
    $logMessage = "[SECURITY-{$level}] " . json_encode($logEntry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    error_log($logMessage);
    
    // Optionnel: Enregistrer dans un fichier dédié
    $logFile = __DIR__ . '/../logs/security.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents($logFile, $logMessage . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/**
 * ============================================================================
 * 6. VALIDATION DE L'ORIGINE
 * ============================================================================
 */

/**
 * Vérifie que la requête provient du bon domaine
 * @param array $allowedOrigins Liste des origines autorisées
 * @return bool True si origine valide
 */
function validateOrigin($allowedOrigins = null) {
    if ($allowedOrigins === null) {
        $allowedOrigins = [
            'https://congoafrique.cd',
            'http://localhost',
            'http://127.0.0.1'
        ];
    }
    
    $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    
    if (empty($origin)) {
        // Pas d'origine (requête directe ou Postman)
        // En production, vous pouvez vouloir bloquer ceci
        return true; // Pour l'instant, on autorise
    }
    
    // Extraire le domaine de l'origine
    $parsedOrigin = parse_url($origin);
    $originDomain = ($parsedOrigin['scheme'] ?? 'http') . '://' . ($parsedOrigin['host'] ?? '');
    
    return in_array($originDomain, $allowedOrigins);
}

/**
 * ============================================================================
 * 7. TRANSACTION SQL SÉCURISÉE
 * ============================================================================
 */

/**
 * Exécute une mise à jour de paiement avec transaction et lock
 * @param PDO $pdo Connexion DB
 * @param string $orderNumber Numéro de commande
 * @param callable $callback Fonction à exécuter dans la transaction
 * @return mixed Résultat du callback
 * @throws Exception Si transaction échoue
 */
function executePaymentTransaction($pdo, $orderNumber, callable $callback) {
    $pdo->beginTransaction();
    
    try {
        // Lock la ligne pour éviter les race conditions
        $stmt = $pdo->prepare("
            SELECT * FROM article_purchases 
            WHERE order_number = ? 
            FOR UPDATE
        ");
        $stmt->execute([$orderNumber]);
        $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$purchase) {
            throw new Exception("Commande non trouvée: " . $orderNumber);
        }
        
        // Exécuter le callback avec les données verrouillées
        $result = $callback($purchase, $pdo);
        
        // Commit si tout est OK
        $pdo->commit();
        
        return $result;
        
    } catch (Exception $e) {
        // Rollback en cas d'erreur
        $pdo->rollBack();
        error_log("Transaction échouée pour {$orderNumber}: " . $e->getMessage());
        throw $e;
    }
}

/**
 * ============================================================================
 * 8. VÉRIFICATION DE DUPLICATION DE PAIEMENT
 * ============================================================================
 */

/**
 * Vérifie si un paiement n'a pas déjà été traité (idempotence)
 * @param PDO $pdo Connexion DB
 * @param string $orderNumber Numéro de commande
 * @return bool True si déjà traité
 */
function isPaymentAlreadyProcessed($pdo, $orderNumber) {
    try {
        $stmt = $pdo->prepare("
            SELECT status FROM article_purchases 
            WHERE order_number = ? 
            AND status IN ('completed', 'failed')
        ");
        $stmt->execute([$orderNumber]);
        
        return $stmt->rowCount() > 0;
        
    } catch (Exception $e) {
        error_log("Erreur vérification duplication: " . $e->getMessage());
        return false;
    }
}

/**
 * ============================================================================
 * 9. SANITIZATION DES DONNÉES
 * ============================================================================
 */

/**
 * Nettoie et valide les données d'entrée
 * @param mixed $data Données à nettoyer
 * @param string $type Type de validation (string, int, float, email, etc.)
 * @return mixed Données nettoyées
 */
function sanitizeInput($data, $type = 'string') {
    if (is_array($data)) {
        return array_map(function($item) use ($type) {
            return sanitizeInput($item, $type);
        }, $data);
    }
    
    switch ($type) {
        case 'int':
            return filter_var($data, FILTER_VALIDATE_INT);
            
        case 'float':
            return filter_var($data, FILTER_VALIDATE_FLOAT);
            
        case 'email':
            return filter_var($data, FILTER_VALIDATE_EMAIL);
            
        case 'url':
            return filter_var($data, FILTER_VALIDATE_URL);
            
        case 'string':
        default:
            $data = trim($data);
            $data = stripslashes($data);
            $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
            return $data;
    }
}

/**
 * ============================================================================
 * 10. HEADERS DE SÉCURITÉ
 * ============================================================================
 */

/**
 * Définit les headers de sécurité pour les réponses JSON
 */
function setSecurityHeaders() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Pour les APIs
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
}

/**
 * ============================================================================
 * FIN DU FICHIER
 * ============================================================================
 */









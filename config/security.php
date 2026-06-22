<?php
// Configuration de la sécurité
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LENGTH', 32);
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_COST', 12);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT_MINUTES', 15);
define('SESSION_LIFETIME', 3600); // 1 heure
define('REMEMBER_ME_LIFETIME', 2592000); // 30 jours

// Configuration des en-têtes de sécurité
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\' https://cdn.jsdelivr.net; style-src \'self\' \'unsafe-inline\' https://cdn.jsdelivr.net; img-src \'self\' data: https:; font-src \'self\' https://cdn.jsdelivr.net;');

// Fonction pour générer un token CSRF
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

// Fonction pour vérifier un token CSRF
function verifyCSRFToken($token) {
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || $token !== $_SESSION[CSRF_TOKEN_NAME]) {
        return false;
    }
    return true;
}

// Fonction pour nettoyer les entrées utilisateur
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Fonction pour valider une URL
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// Fonction pour vérifier la force d'un mot de passe
function checkPasswordStrength($password) {
    $strength = 0;
    if (strlen($password) >= 8) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^A-Za-z0-9]/', $password)) $strength++;
    return $strength;
}

// Fonction pour hasher un mot de passe
function hashPassword($password) {
    return password_hash($password, PASSWORD_HASH_ALGO, ['cost' => PASSWORD_HASH_COST]);
}

// Fonction pour vérifier un mot de passe
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Fonction pour générer un mot de passe aléatoire
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

// Fonction pour vérifier les tentatives de connexion
function checkLoginAttempts($email) {
    global $pdo;
    
    // Supprimer les tentatives expirées
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $stmt->execute([LOGIN_TIMEOUT_MINUTES]);
    
    // Vérifier le nombre de tentatives récentes
    $stmt = $pdo->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE email = ?");
    $stmt->execute([$email]);
    $result = $stmt->fetch();
    
    return $result['attempts'] < MAX_LOGIN_ATTEMPTS;
}

// Fonction pour enregistrer une tentative de connexion
function logLoginAttempt($email, $success = false) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO login_attempts (email, success, attempt_time) VALUES (?, ?, NOW())");
    $stmt->execute([$email, $success]);
}

// Fonction pour vérifier si une requête est AJAX
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Fonction pour vérifier si une requête est sécurisée
function isSecureRequest() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
           $_SERVER['SERVER_PORT'] == 443;
}

// Fonction pour obtenir l'adresse IP du client
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Fonction pour vérifier si un fichier est une image
function isImage($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    return in_array($file['type'], $allowedTypes);
}

// Fonction pour vérifier si un fichier est autorisé
function isAllowedFile($file) {
    $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    return in_array($file['type'], $allowedTypes) && $file['size'] <= MAX_FILE_SIZE;
}

// Fonction pour générer un nom de fichier sécurisé
function generateSecureFilename($originalName) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    return bin2hex(random_bytes(16)) . '.' . $extension;
}

// Fonction pour vérifier si un utilisateur est bloqué
function isUserBlocked($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT blocked_until FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    
    if ($result && $result['blocked_until']) {
        return strtotime($result['blocked_until']) > time();
    }
    
    return false;
}

// Fonction pour bloquer un utilisateur
function blockUser($userId, $duration = 24) {
    global $pdo;
    
    $blockedUntil = date('Y-m-d H:i:s', strtotime("+$duration hours"));
    $stmt = $pdo->prepare("UPDATE users SET blocked_until = ? WHERE id = ?");
    return $stmt->execute([$blockedUntil, $userId]);
}

// Fonction pour débloquer un utilisateur
function unblockUser($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE users SET blocked_until = NULL WHERE id = ?");
    return $stmt->execute([$userId]);
} 
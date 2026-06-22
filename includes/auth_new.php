<?php
// Configuration de la session avant de la démarrer
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    session_start();
}

// Configuration des constantes si elles ne sont pas déjà définies
if (!defined('MAX_LOGIN_ATTEMPTS')) {
    define('MAX_LOGIN_ATTEMPTS', 5);
}
if (!defined('LOGIN_TIMEOUT')) {
    define('LOGIN_TIMEOUT', 900); // 15 minutes en secondes
}

// Vérifier si la fonction generateToken existe déjà
if (!function_exists('generateToken')) {
    require_once BASE_PATH . '/config/database.php';
}

// Fonction pour valider le mot de passe
function validatePassword($password) {
    // Au moins 8 caractères, une majuscule, une minuscule, un chiffre
    return strlen($password) >= 8 
        && preg_match('/[A-Z]/', $password) 
        && preg_match('/[a-z]/', $password) 
        && preg_match('/[0-9]/', $password);
}

// Fonction pour vérifier les tentatives de connexion
function checkLoginAttempts($email) {
    if (!isset($_SESSION['login_attempts'][$email])) {
        $_SESSION['login_attempts'][$email] = [
            'count' => 0,
            'last_attempt' => time()
        ];
        return true;
    }

    $attempts = &$_SESSION['login_attempts'][$email];
    
    // Réinitialiser si le timeout est dépassé
    if (time() - $attempts['last_attempt'] > LOGIN_TIMEOUT) {
        $attempts['count'] = 0;
        $attempts['last_attempt'] = time();
        return true;
    }

    // Vérifier le nombre de tentatives
    if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
        return false;
    }

    return true;
}

// Fonction pour enregistrer une tentative de connexion
function recordLoginAttempt($email, $success) {
    if (!isset($_SESSION['login_attempts'][$email])) {
        $_SESSION['login_attempts'][$email] = [
            'count' => 0,
            'last_attempt' => time()
        ];
    }

    if (!$success) {
        $_SESSION['login_attempts'][$email]['count']++;
        $_SESSION['login_attempts'][$email]['last_attempt'] = time();
    } else {
        unset($_SESSION['login_attempts'][$email]);
    }
}

// Fonction pour la connexion
function login($email, $password) {
    global $pdo;
    
    // Vérifier les tentatives de connexion
    if (!checkLoginAttempts($email)) {
        return [
            'success' => false,
            'message' => 'Trop de tentatives de connexion. Veuillez réessayer plus tard.'
        ];
    }
    
    // Récupérer l'utilisateur
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        recordLoginAttempt($email, false);
        return [
            'success' => false,
            'message' => 'Email ou mot de passe incorrect.'
        ];
    }
    
    // Vérifier le mot de passe
    if (!password_verify($password, $user['password'])) {
        recordLoginAttempt($email, false);
        return [
            'success' => false,
            'message' => 'Email ou mot de passe incorrect.'
        ];
    }
    
    // Mettre à jour la dernière connexion
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Enregistrer la tentative réussie
    recordLoginAttempt($email, true);
    
    // Créer la session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['username'];
    
    return [
        'success' => true,
        'message' => 'Connexion réussie.',
        'redirect' => 'dashboard.php'
    ];
}

// Fonction pour l'inscription
function register($username, $email, $password) {
    global $pdo;
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        return [
            'success' => false,
            'message' => 'Cet email est déjà utilisé.'
        ];
    }
    
    // Vérifier la force du mot de passe
    if (!validatePassword($password)) {
        return [
            'success' => false,
            'message' => 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.'
        ];
    }
    
    // Hasher le mot de passe
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insérer l'utilisateur avec le statut actif directement
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, status) VALUES (?, ?, ?, 'active')");
    $stmt->execute([$username, $email, $hashedPassword]);
    
    return [
        'success' => true,
        'message' => 'Inscription réussie. Vous pouvez maintenant vous connecter.',
        'redirect' => 'login.php'
    ];
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fonction pour vérifier si l'utilisateur est administrateur
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Fonction pour rediriger avec un message
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}

// Fonction pour vérifier les permissions
function checkPermission($requiredRole) {
    if (!isLoggedIn()) {
        redirectWithMessage('login.php', 'Veuillez vous connecter pour accéder à cette page.', 'warning');
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user['role'] !== $requiredRole) {
        redirectWithMessage('dashboard.php', 'Vous n\'avez pas les permissions nécessaires.', 'danger');
    }
}

// Fonction pour déconnecter l'utilisateur
function logout() {
    session_unset();
    session_destroy();
    redirectWithMessage('login.php', 'Vous avez été déconnecté avec succès.', 'success');
} 
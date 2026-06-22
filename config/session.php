<?php
// Configuration de la session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
ini_set('session.cookie_lifetime', SESSION_LIFETIME);

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fonction pour régénérer l'ID de session
function regenerateSessionId() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

// Fonction pour vérifier si la session est expirée
function isSessionExpired() {
    if (!isset($_SESSION['last_activity'])) {
        return true;
    }
    
    $inactive = SESSION_LIFETIME;
    $session_life = time() - $_SESSION['last_activity'];
    
    return $session_life > $inactive;
}

// Fonction pour mettre à jour le timestamp de dernière activité
function updateLastActivity() {
    $_SESSION['last_activity'] = time();
}

// Fonction pour nettoyer la session
function cleanSession() {
    session_unset();
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fonction pour vérifier si l'utilisateur est connecté et rediriger si nécessaire
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . LOGIN_URL);
        exit();
    }
}

// Fonction pour vérifier les permissions de l'utilisateur
function checkPermissions($requiredPermissions) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (!isset($_SESSION['user_permissions'])) {
        return false;
    }
    
    foreach ($requiredPermissions as $permission) {
        if (!in_array($permission, $_SESSION['user_permissions'])) {
            return false;
        }
    }
    
    return true;
}

// Fonction pour stocker les permissions de l'utilisateur en session
function storeUserPermissions($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT p.permission_name 
        FROM user_permissions up 
        JOIN permissions p ON up.permission_id = p.id 
        WHERE up.user_id = ?
    ");
    
    $stmt->execute([$userId]);
    $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $_SESSION['user_permissions'] = $permissions;
}

// Fonction pour vérifier si l'utilisateur a une permission spécifique
function hasPermission($permission) {
    return isset($_SESSION['user_permissions']) && in_array($permission, $_SESSION['user_permissions']);
}

// Fonction pour stocker les informations de l'utilisateur en session
function storeUserSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    
    storeUserPermissions($user['id']);
}

// Fonction pour vérifier si l'utilisateur a le rôle requis
function hasRole($requiredRole) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $requiredRole;
}

// Fonction pour vérifier si l'utilisateur a l'un des rôles requis
function hasAnyRole($requiredRoles) {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $requiredRoles);
}

// Fonction pour vérifier si l'utilisateur a tous les rôles requis
function hasAllRoles($requiredRoles) {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    foreach ($requiredRoles as $role) {
        if ($_SESSION['role'] !== $role) {
            return false;
        }
    }
    
    return true;
}

// Fonction pour stocker un message flash
function setFlashMessage($message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Fonction pour récupérer et supprimer un message flash
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

// Fonction pour vérifier si un message flash existe
function hasFlashMessage() {
    return isset($_SESSION['flash_message']);
}

// Fonction pour stocker l'URL de redirection après la connexion
function setRedirectAfterLogin($url) {
    $_SESSION['redirect_after_login'] = $url;
}

// Fonction pour récupérer et supprimer l'URL de redirection après la connexion
function getRedirectAfterLogin() {
    if (isset($_SESSION['redirect_after_login'])) {
        $url = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
        return $url;
    }
    return DASHBOARD_URL;
} 
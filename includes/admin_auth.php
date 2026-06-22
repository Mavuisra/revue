<?php
// Fichier d'authentification pour les administrateurs
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';  // Inclure auth.php qui contient déjà loginAdmin

/**
 * Vérifie si un administrateur est connecté
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin']) && !empty($_SESSION['admin']['id']);
}

/**
 * Déconnecte un administrateur
 */
function logoutAdmin() {
    if (isset($_SESSION['admin'])) {
        unset($_SESSION['admin']);
    }
    session_destroy();
}

/**
 * Vérifie le niveau d'accès d'un administrateur
 * @param int $requiredLevel Niveau d'accès requis
 * @return bool
 */
function checkAdminAccess($requiredLevel = 1) {
    if (!isAdminLoggedIn()) {
        return false;
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT access_level FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin']['id']]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $admin && $admin['access_level'] >= $requiredLevel;
    } catch (PDOException $e) {
        error_log("Erreur de vérification d'accès admin : " . $e->getMessage());
        return false;
    }
}

/**
 * Redirige avec un message
 * @param string $url URL de redirection
 * @param string $message Message à afficher
 * @param string $type Type de message (success, danger, warning, info)
 */
function redirectAdminWithMessage($url, $message, $type = 'success') {
    $_SESSION['admin_message'] = [
        'text' => $message,
        'type' => $type
    ];
    
    header("Location: $url");
    exit();
} 
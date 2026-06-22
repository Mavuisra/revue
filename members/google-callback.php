<?php
define('BASE_PATH', dirname(dirname(__FILE__)));

require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/google_oauth_helpers.php';
require_once BASE_PATH . '/admin/includes/google_auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['error'])) {
    $oauthError = $_GET['error_description'] ?? $_GET['error'];
    $_SESSION['error'] = 'Authentification Google annulée ou refusée : ' . $oauthError;
    header('Location: /membre/connexion');
    exit();
}

if (!isset($_GET['code'])) {
    $_SESSION['error'] = 'Erreur d\'authentification Google : code d\'autorisation manquant.';
    header('Location: /membre/connexion');
    exit();
}

if (!google_oauth_validate_state($_GET['state'] ?? '')) {
    $_SESSION['error'] = 'Erreur de sécurité OAuth. Veuillez réessayer la connexion Google.';
    header('Location: /membre/connexion');
    exit();
}

$googleAuth = new GoogleAuth($pdo);
$result = $googleAuth->handleCallback($_GET['code']);

if ($result['success']) {
    if (!empty($result['new_user'])) {
        $_SESSION['success'] = 'Bienvenue ! Votre compte a été créé avec succès.';
    } else {
        $_SESSION['success'] = 'Connexion réussie !';
    }
    header('Location: /membre/tableau-de-bord');
    exit();
}

$_SESSION['error'] = 'Erreur lors de l\'authentification Google : ' . ($result['error'] ?? 'erreur inconnue');
header('Location: /membre/connexion');
exit();

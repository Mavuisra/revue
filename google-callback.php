<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';
require_once '../includes/google_auth.php';

// Démarrer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si le code d'autorisation est présent
if (isset($_GET['code'])) {
    // Instancier la classe GoogleAuth
    $googleAuth = new GoogleAuth($pdo);
    
    // Traiter le callback
    $result = $googleAuth->handleCallback($_GET['code']);
    
    if ($result['success']) {
        // Rediriger vers le tableau de bord avec un message approprié
        if ($result['new_user']) {
            $_SESSION['success'] = "Bienvenue ! Votre compte a été créé avec succès.";
        } else {
            $_SESSION['success'] = "Connexion réussie !";
        }
        header("Location: /membre/tableau-de-bord");
        exit();
    } else {
        // En cas d'erreur, rediriger vers la page de connexion avec un message d'erreur
        $_SESSION['error'] = "Erreur lors de l'authentification Google : " . $result['error'];
        header("Location: /membre/connexion");
        exit();
    }
} else {
    // Si pas de code, rediriger vers la page de connexion
    $_SESSION['error'] = "Erreur d'authentification Google : code d'autorisation manquant";
    header("Location: /membre/connexion");
    exit();
}
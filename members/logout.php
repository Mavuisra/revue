<?php
session_start();
require_once '../config/database.php';

// Supprimer le token de connexion automatique s'il existe
if (isset($_COOKIE['remember_token'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE token = ?");
        $stmt->execute([$_COOKIE['remember_token']]);
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
    } catch (PDOException $e) {
        // Log l'erreur mais continue la déconnexion
    }
}

// Détruire la session
session_destroy();

// Rediriger vers la page d'accueil avec URL propre
header('Location: ../accueil');
exit; 
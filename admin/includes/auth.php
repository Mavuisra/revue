<?php
/**
 * Fonctions d'authentification pour l'administration
 */

/**
 * Vérifier si l'utilisateur est un administrateur connecté
 */
function isAdmin() {
    return isset($_SESSION['admin']) && !empty($_SESSION['admin']['id']);
}

/**
 * Vérifier si l'utilisateur est connecté (admin ou utilisateur normal)
 */
function isLoggedIn() {
    return isset($_SESSION['admin']) || isset($_SESSION['user']);
}

/**
 * Rediriger vers la page de connexion si pas connecté
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /admin/connexion');
        exit();
    }
}

/**
 * Rediriger vers la page de connexion admin si pas admin
 */
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /admin/connexion');
        exit();
    }
}
?>

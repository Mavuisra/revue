<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    http_response_code(403);
    exit('Accès non autorisé');
}

// Vérifier si une requête de recherche est fournie
if (!isset($_GET['q'])) {
    http_response_code(400);
    exit('Requête de recherche manquante');
}

$search = trim($_GET['q']);

try {
    // Rechercher tous les utilisateurs dont le nom d'utilisateur contient la chaîne de recherche
    $stmt = $pdo->prepare("
        SELECT id, username, role
        FROM users 
        WHERE username LIKE ? AND id != ?
        ORDER BY username
        LIMIT 10
    ");
    $stmt->execute(['%' . $search . '%', $_SESSION['user_id']]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les résultats en JSON
    header('Content-Type: application/json');
    echo json_encode($users);
} catch (PDOException $e) {
    error_log("Erreur lors de la recherche des utilisateurs : " . $e->getMessage());
    http_response_code(500);
    exit('Erreur lors de la recherche des utilisateurs');
} 
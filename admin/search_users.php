<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdminLoggedIn()) {
    http_response_code(403);
    exit('Accès non autorisé');
}

// Vérifier si une requête de recherche est fournie
if (!isset($_GET['q'])) {
    http_response_code(400);
    exit('Requête de recherche manquante');
}

$search = trim($_GET['q']);

if (strlen($search) < 1) {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit();
}

try {
    // Exclure l'utilisateur courant seulement s'il est défini
    $currentUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $searchPattern = '%' . $search . '%';
    $searchStartPattern = $search . '%';

    // Détecter les colonnes disponibles pour éviter les erreurs SQL en production
    $hasName = false;
    $hasFullName = false;
    try {
        $colStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'name'");
        $hasName = $colStmt && $colStmt->rowCount() > 0;
        $colStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'full_name'");
        $hasFullName = $colStmt && $colStmt->rowCount() > 0;
    } catch (Throwable $e) {
        // En cas de problème de détection, on continue avec username/email uniquement
        $hasName = false;
        $hasFullName = false;
    }

    $whereParts = ["username LIKE ?", "email LIKE ?"];
    $orderParts = ["WHEN username LIKE ? THEN 1", "WHEN email LIKE ? THEN 2"];
    $params = [$searchPattern, $searchPattern];
    $orderParams = [$searchStartPattern, $searchStartPattern];

    $displayNameExpr = "username";
    if ($hasName && $hasFullName) {
        $displayNameExpr = "COALESCE(NULLIF(name, ''), NULLIF(full_name, ''), username)";
        $whereParts[] = "name LIKE ?";
        $whereParts[] = "full_name LIKE ?";
        $orderParts[] = "WHEN name LIKE ? THEN 3";
        $orderParts[] = "WHEN full_name LIKE ? THEN 4";
        $params[] = $searchPattern;
        $params[] = $searchPattern;
        $orderParams[] = $searchStartPattern;
        $orderParams[] = $searchStartPattern;
    } elseif ($hasName) {
        $displayNameExpr = "COALESCE(NULLIF(name, ''), username)";
        $whereParts[] = "name LIKE ?";
        $orderParts[] = "WHEN name LIKE ? THEN 3";
        $params[] = $searchPattern;
        $orderParams[] = $searchStartPattern;
    } elseif ($hasFullName) {
        $displayNameExpr = "COALESCE(NULLIF(full_name, ''), username)";
        $whereParts[] = "full_name LIKE ?";
        $orderParts[] = "WHEN full_name LIKE ? THEN 3";
        $params[] = $searchPattern;
        $orderParams[] = $searchStartPattern;
    }

    // Rechercher les utilisateurs par nom d'utilisateur, nom complet ou email
    $stmt = $pdo->prepare("
        SELECT 
            id, 
            username, 
            email,
            {$displayNameExpr} AS display_name
        FROM users 
        WHERE 
            (" . implode(' OR ', $whereParts) . ")
            AND (? = 0 OR id != ?)
        ORDER BY
            CASE
                " . implode("\n                ", $orderParts) . "
                ELSE 5
            END,
            username ASC
        LIMIT 15
    ");
    $stmt->execute(array_merge(
        $params,
        [$currentUserId, $currentUserId],
        $orderParams
    ));
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les résultats en JSON
    header('Content-Type: application/json');
    echo json_encode($users);
} catch (PDOException $e) {
    error_log("Erreur lors de la recherche des utilisateurs : " . $e->getMessage());
    http_response_code(500);
    exit('Erreur lors de la recherche des utilisateurs');
} 
<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Non autorisé']));
}

try {
    // Récupérer les utilisateurs en ligne (actifs dans les 5 dernières minutes)
    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.profile_image 
        FROM users u 
        INNER JOIN online_users ou ON u.id = ou.user_id 
        WHERE ou.last_activity >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        AND u.id != :current_user_id
        ORDER BY ou.last_activity DESC
    ");
    
    $stmt->execute(['current_user_id' => $_SESSION['user_id']]);
    $onlineUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($onlineUsers);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la récupération des utilisateurs en ligne']);
} 
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Non autorisé']);
    exit();
}

// Vérifier si le nom de l'auteur est fourni
if (!isset($_GET['name']) || empty($_GET['name'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Nom d\'auteur non fourni']);
    exit();
}

$author_name = trim($_GET['name']);

// Rechercher l'auteur dans la base de données avec toutes ses informations
try {
    $stmt = $pdo->prepare("SELECT 
                            author_photo, 
                            institution, 
                            main_institution,
                            department, 
                            institution_city, 
                            institution_country,
                            email
                          FROM article_submissions 
                          WHERE author_name LIKE ? AND author_name != '' 
                          ORDER BY submitted_at DESC LIMIT 1");
    $stmt->execute(["%" . $author_name . "%"]); // Utiliser LIKE pour une recherche plus souple
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Préparer la réponse
    $response = [
        'found' => false,
        'photo_url' => null,
        'institution' => null,
        'main_institution' => null,
        'department' => null,
        'institution_city' => null,
        'institution_country' => null,
        'email' => null
    ];
    
    if ($result) {
        $response['found'] = true;
        
        if (!empty($result['author_photo'])) {
            $response['photo_url'] = $result['author_photo'];
        }
        
        if (!empty($result['institution'])) {
            $response['institution'] = $result['institution'];
        }
        
        if (!empty($result['main_institution'])) {
            $response['main_institution'] = $result['main_institution'];
        }
        
        if (!empty($result['department'])) {
            $response['department'] = $result['department'];
        }
        
        if (!empty($result['institution_city'])) {
            $response['institution_city'] = $result['institution_city'];
        }
        
        if (!empty($result['institution_country'])) {
            $response['institution_country'] = $result['institution_country'];
        }
        
        if (!empty($result['email'])) {
            $response['email'] = $result['email'];
        }
    }
    
    // Renvoyer la réponse JSON
    header('Content-Type: application/json');
    echo json_encode($response);
    
} catch (PDOException $e) {
    error_log("Erreur lors de la recherche d'auteur: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Erreur de recherche', 'details' => $e->getMessage()]);
} 
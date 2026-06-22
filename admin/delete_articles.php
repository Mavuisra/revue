<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    $_SESSION['error_message'] = "Accès non autorisé.";
    header('Location: /admin/connexion');
    exit();
}

// Définir le chemin de base
define('BASE_PATH', dirname(dirname(__FILE__)));

// Vérifier si l'ID de l'article est fourni
if (!isset($_POST['article_id'])) {
    $_SESSION['error_message'] = "ID de l'article non fourni.";
    header('Location: /admin/articles');
    exit();
}

$article_id = (int)$_POST['article_id'];

try {
    // Récupérer les informations de l'article avant la suppression
    $stmt = $pdo->prepare("SELECT file_path, author_photo, article_image FROM article_submissions WHERE id = ?");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        throw new Exception("Article non trouvé.");
    }
    
    // Supprimer l'article de la base de données
    $stmt = $pdo->prepare("DELETE FROM article_submissions WHERE id = ?");
    $stmt->execute([$article_id]);
    
    // Supprimer les fichiers physiques
    $files_to_delete = [
        $article['file_path'],
        $article['author_photo'],
        $article['article_image']
    ];
    
    foreach ($files_to_delete as $file) {
        if ($file) {
            // Vérifier dans les deux dossiers possibles
            $possible_paths = [
                BASE_PATH . '/members/uploads/' . $file,
                BASE_PATH . '/uploads/' . $file
            ];
            
            foreach ($possible_paths as $full_path) {
                if (file_exists($full_path)) {
                    unlink($full_path);
                    break; // Sortir de la boucle une fois le fichier supprimé
                }
            }
        }
    }
    
    $_SESSION['success_message'] = "L'article a été supprimé avec succès.";
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Erreur lors de la suppression de l'article : " . $e->getMessage();
    error_log("Erreur de suppression : " . $e->getMessage());
}

// Redirection vers la page de gestion des articles
header('Location: /admin/articles');
exit(); 
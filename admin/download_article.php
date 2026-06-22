<?php
// Configuration et inclusions
define('BASE_PATH', dirname(dirname(__FILE__)));

session_start();
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/functions.php';

// Vérifier si l'utilisateur est admin
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Récupérer l'ID de l'article
$article_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($article_id === 0) {
    $_SESSION['error_message'] = "ID d'article invalide.";
    header('Location: /admin/articles');
    exit();
}

try {
    // Récupérer les informations de l'article
    $stmt = $pdo->prepare("SELECT file_path FROM article_submissions WHERE id = ?");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article || empty($article['file_path'])) {
        $_SESSION['error_message'] = "Article non trouvé ou fichier manquant.";
        header('Location: /admin/articles');
        exit();
    }

    // Chemin direct vers le fichier
    $file_path = BASE_PATH . '/uploads/articles/' . $article['file_path'];

    // Si le fichier n'existe pas dans le dossier principal, vérifier dans pdfs
    if (!file_exists($file_path)) {
        $file_path = BASE_PATH . '/uploads/articles/pdfs/' . basename($article['file_path']);
    }

    // Vérifier si le fichier existe
    if (!file_exists($file_path)) {
        $_SESSION['error_message'] = "Le fichier n'est pas disponible.";
        header('Location: /admin/articles');
        exit();
    }

    // Déterminer le type MIME
    $extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
    $mime_type = 'application/octet-stream';
    
    switch ($extension) {
        case 'doc':
            $mime_type = 'application/msword';
            break;
        case 'docx':
            $mime_type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            break;
        case 'pdf':
            $mime_type = 'application/pdf';
            break;
        case 'txt':
            $mime_type = 'text/plain';
            break;
    }

    // Envoyer le fichier
    header('Content-Type: ' . $mime_type);
    header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
    header('Content-Length: ' . filesize($file_path));
    readfile($file_path);
    exit();

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Une erreur est survenue lors du téléchargement.";
    header('Location: /admin/articles');
    exit();
} 
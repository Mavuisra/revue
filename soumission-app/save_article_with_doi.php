<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

try {
    // Vérifier si c'est une requête POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    // Vérifier l'action
    if ($_POST['action'] !== 'save_article') {
        throw new Exception('Action non reconnue');
    }

    // Récupérer les données du formulaire
    $doi = trim($_POST['doi'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $abstract = trim($_POST['abstract'] ?? '');

    // Validation des données obligatoires
    if (empty($doi) || empty($title) || empty($author)) {
        throw new Exception('DOI, titre et auteur sont obligatoires');
    }

    // Vérifier si un fichier PDF a été uploadé
    if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Aucun fichier PDF valide reçu');
    }

    $pdfFile = $_FILES['pdf'];
    
    // Validation du type MIME
    $allowedTypes = ['application/pdf'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $pdfFile['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Seuls les fichiers PDF sont acceptés');
    }

    // Validation de la taille (50MB max)
    $maxFileSize = 50 * 1024 * 1024;
    if ($pdfFile['size'] > $maxFileSize) {
        throw new Exception('Le fichier PDF est trop volumineux (max 50MB)');
    }

    // Générer un nom de fichier unique
    $filename = 'article_' . uniqid() . '.pdf';
    $uploadDir = __DIR__ . '/../uploads/articles/pdfs/';
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $filePath = $uploadDir . $filename;
    $relativePath = '/uploads/articles/pdfs/' . $filename;

    // Déplacer le fichier PDF
    if (!move_uploaded_file($pdfFile['tmp_name'], $filePath)) {
        throw new Exception('Erreur lors du téléchargement du fichier PDF');
    }

    // Générer un ID unique pour l'article
    $articleId = time() . rand(100, 999);

    // Préparer les données pour l'insertion
    $articleData = [
        'id' => $articleId,
        'title' => $title,
        'author_name' => $author,
        'abstract' => $abstract,
        'doi' => $doi,
        'file_path' => $relativePath,
        'status' => 'published',
        'submitted_at' => date('Y-m-d H:i:s'),
        'user_id' => 1 // ID utilisateur par défaut
    ];

    // Insertion dans la base de données
    $sql = "INSERT INTO article_submissions (
        id, title, author_name, abstract, doi, file_path, 
        status, submitted_at, user_id
    ) VALUES (
        :id, :title, :author_name, :abstract, :doi, :file_path,
        :status, :submitted_at, :user_id
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($articleData);

    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Article sauvegardé avec succès',
        'article_id' => $articleId,
        'doi' => $doi,
        'file_path' => $relativePath
    ]);

} catch (Exception $e) {
    // Réponse d'erreur
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?> 
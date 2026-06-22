<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/links.php';

try {
    // Vérifier si c'est une requête POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    // Vérifier l'action
    if ($_POST['action'] !== 'save_article_advanced') {
        throw new Exception('Action non reconnue');
    }

    // Récupérer les données du formulaire
    $doi = trim($_POST['doi'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $abstract = trim($_POST['abstract'] ?? '');
    $articleUrl = trim($_POST['url'] ?? '');

    // Validation des données obligatoires
    if (empty($doi) || empty($title) || empty($author)) {
        throw new Exception('DOI, titre et auteur sont obligatoires');
    }

    // Validation du format DOI
    if (!preg_match('/^10\.\d+\//', $doi)) {
        throw new Exception('Format DOI invalide. Le DOI doit commencer par "10."');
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

    // Générer un ID unique pour l'article
    $articleId = time() . rand(100, 999);

    // Générer un nom de fichier sécurisé
    $safeTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $title);
    $safeTitle = substr($safeTitle, 0, 50); // Limiter la longueur
    $filename = 'article_' . $articleId . '_' . $safeTitle . '_avec_DOI.pdf';
    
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

    // Générer l'URL de l'article avec getArticleUrl() corrigée
    if (empty($articleUrl)) {
        $articleUrl = getArticleUrl($articleId);
    }
    
    // Vérifier qu'il n'y a pas de duplication d'URL
    if (strpos($articleUrl, 'https://congoafrique.cd/https://') !== false) {
        // Corriger la duplication si elle existe encore
        $articleUrl = str_replace('https://congoafrique.cd/https://congoafrique.cd/', 'https://congoafrique.cd/', $articleUrl);
    }

    // Préparer les données pour l'insertion
    $articleData = [
        'id' => $articleId,
        'title' => $title,
        'author_name' => $author,
        'abstract' => $abstract,
        'doi' => $doi,
        'file_path' => $relativePath,
        'article_url' => $articleUrl,
        'status' => 'published_with_doi',
        'submitted_at' => date('Y-m-d H:i:s'),
        'publication_date' => date('Y-m-d'),
        'user_id' => 1, // ID utilisateur par défaut
        'crossref_submitted' => 0,
        'crossref_url' => 'https://doi.org/' . $doi,
        'modification_method' => 'pdf_lib_direct',
        'has_doi_embedded' => 1
    ];

    // Insertion dans la base de données
    $sql = "INSERT INTO article_submissions (
        id, title, author_name, abstract, doi, file_path, 
        status, submitted_at, user_id, publication_date,
        crossref_submitted, article_url, crossref_url
    ) VALUES (
        :id, :title, :author_name, :abstract, :doi, :file_path,
        :status, :submitted_at, :user_id, :publication_date,
        :crossref_submitted, :article_url, :crossref_url
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'id' => $articleData['id'],
        'title' => $articleData['title'],
        'author_name' => $articleData['author_name'],
        'abstract' => $articleData['abstract'],
        'doi' => $articleData['doi'],
        'file_path' => $articleData['file_path'],
        'status' => $articleData['status'],
        'submitted_at' => $articleData['submitted_at'],
        'user_id' => $articleData['user_id'],
        'publication_date' => $articleData['publication_date'],
        'crossref_submitted' => $articleData['crossref_submitted'],
        'article_url' => $articleData['article_url'],
        'crossref_url' => $articleData['crossref_url']
    ]);

    // Créer un fichier de métadonnées pour traçabilité
    $metadataFile = $uploadDir . 'article_' . $articleId . '_metadata.json';
    $metadata = [
        'article_id' => $articleId,
        'doi' => $doi,
        'title' => $title,
        'author' => $author,
        'abstract' => $abstract,
        'article_url' => $articleUrl,
        'crossref_url' => 'https://doi.org/' . $doi,
        'file_original_name' => $pdfFile['name'],
        'file_saved_name' => $filename,
        'file_size_bytes' => $pdfFile['size'],
        'file_size_kb' => round($pdfFile['size'] / 1024, 2),
        'upload_date' => date('Y-m-d H:i:s'),
        'modification_method' => 'PDFDOIAdderAdvanced_v2.0',
        'doi_embedded' => true,
        'url_validation' => [
            'original_url' => $_POST['url'] ?? '',
            'generated_url' => $articleUrl,
            'has_duplication' => strpos($articleUrl, 'https://congoafrique.cd/https://') !== false
        ]
    ];

    file_put_contents($metadataFile, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    // Log de l'opération
    error_log("Article sauvegardé avec DOI : ID=$articleId, DOI=$doi, URL=$articleUrl, Fichier=$filename");

    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Article avec PDF modifié sauvegardé avec succès',
        'article_id' => $articleId,
        'doi' => $doi,
        'article_url' => $articleUrl,
        'crossref_url' => 'https://doi.org/' . $doi,
        'file_path' => $relativePath,
        'file_name' => $filename,
        'file_size_kb' => round($pdfFile['size'] / 1024, 2),
        'metadata_file' => 'article_' . $articleId . '_metadata.json',
        'url_validation' => [
            'is_valid' => strpos($articleUrl, 'https://congoafrique.cd/https://') === false,
            'final_url' => $articleUrl
        ]
    ]);

} catch (Exception $e) {
    // Log de l'erreur
    error_log("Erreur sauvegarde article avancé : " . $e->getMessage());
    
    // Réponse d'erreur
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug_info' => [
            'post_data' => $_POST,
            'file_info' => $_FILES['pdf'] ?? null
        ]
    ]);
}
?> 
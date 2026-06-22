<?php
require_once __DIR__ . '/../config/database.php';

// Vérifier si un fichier a été uploadé
if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Aucun fichier n\'a été uploadé']);
    exit;
}

$file = $_FILES['file'];
$allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
$max_size = 5 * 1024 * 1024; // 5MB

// Vérifier le type de fichier
if (!in_array($file['type'], $allowed_types)) {
    http_response_code(400);
    echo json_encode(['error' => 'Type de fichier non autorisé']);
    exit;
}

// Vérifier la taille du fichier
if ($file['size'] > $max_size) {
    http_response_code(400);
    echo json_encode(['error' => 'Le fichier est trop volumineux (max 5MB)']);
    exit;
}

// Créer le dossier d'upload s'il n'existe pas
$upload_dir = __DIR__ . '/../uploads/blog/content/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Générer un nom de fichier unique
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid() . '.' . $extension;
$upload_path = $upload_dir . $filename;

// Déplacer le fichier
if (move_uploaded_file($file['tmp_name'], $upload_path)) {
    // Retourner l'URL relative de l'image
    $image_url = 'uploads/blog/content/' . $filename;
    echo json_encode(['location' => $image_url]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de l\'upload du fichier']);
} 
<?php
// Configuration des uploads
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp'
]);

// Création du dossier d'uploads s'il n'existe pas
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

// Fonction pour vérifier si un fichier est valide
function validateFile($file) {
    $errors = [];
    
    // Vérifier la taille
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = "Le fichier est trop volumineux. Taille maximum : " . formatFileSize(MAX_FILE_SIZE);
    }
    
    // Vérifier le type
    if (!in_array($file['type'], ALLOWED_FILE_TYPES)) {
        $errors[] = "Type de fichier non autorisé.";
    }
    
    // Vérifier les erreurs d'upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
                $errors[] = "Le fichier dépasse la taille autorisée par PHP.";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = "Le fichier dépasse la taille autorisée par le formulaire.";
                break;
            case UPLOAD_ERR_PARTIAL:
                $errors[] = "Le fichier n'a été que partiellement uploadé.";
                break;
            case UPLOAD_ERR_NO_FILE:
                $errors[] = "Aucun fichier n'a été uploadé.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $errors[] = "Le dossier temporaire est manquant.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $errors[] = "Échec de l'écriture du fichier sur le disque.";
                break;
            case UPLOAD_ERR_EXTENSION:
                $errors[] = "Une extension PHP a arrêté l'upload du fichier.";
                break;
            default:
                $errors[] = "Une erreur inconnue est survenue lors de l'upload.";
        }
    }
    
    return $errors;
}

// Fonction pour générer un nom de fichier unique
function generateUniqueFilename($originalName) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    
    // Vérifier si le fichier existe déjà
    while (file_exists(UPLOAD_PATH . '/' . $filename)) {
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    }
    
    return $filename;
}

// Fonction pour uploader un fichier
function uploadFile($file, $subfolder = '') {
    $errors = validateFile($file);
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'errors' => $errors
        ];
    }
    
    $filename = generateUniqueFilename($file['name']);
    $uploadPath = UPLOAD_PATH;
    
    if (!empty($subfolder)) {
        $uploadPath .= '/' . $subfolder;
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
    }
    
    $filepath = $uploadPath . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'url' => str_replace(BASE_PATH, BASE_URL, $filepath)
        ];
    }
    
    return [
        'success' => false,
        'errors' => ["Une erreur est survenue lors de l'upload du fichier."]
    ];
}

// Fonction pour supprimer un fichier
function deleteFile($filename, $subfolder = '') {
    $filepath = UPLOAD_PATH;
    if (!empty($subfolder)) {
        $filepath .= '/' . $subfolder;
    }
    $filepath .= '/' . $filename;
    
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    
    return false;
}

// Fonction pour redimensionner une image
function resizeImage($source, $destination, $width, $height) {
    list($origWidth, $origHeight) = getimagesize($source);
    $ratio = $origWidth / $origHeight;
    
    if ($width / $height > $ratio) {
        $width = $height * $ratio;
    } else {
        $height = $width / $ratio;
    }
    
    $image = imagecreatetruecolor($width, $height);
    $sourceImage = imagecreatefromstring(file_get_contents($source));
    
    imagecopyresampled($image, $sourceImage, 0, 0, 0, 0, $width, $height, $origWidth, $origHeight);
    
    imagejpeg($image, $destination, 90);
    imagedestroy($image);
    imagedestroy($sourceImage);
}

// Fonction pour obtenir les informations d'un fichier
function getFileInfo($filename, $subfolder = '') {
    $filepath = UPLOAD_PATH;
    if (!empty($subfolder)) {
        $filepath .= '/' . $subfolder;
    }
    $filepath .= '/' . $filename;
    
    if (file_exists($filepath)) {
        return [
            'name' => $filename,
            'size' => filesize($filepath),
            'type' => mime_content_type($filepath),
            'modified' => filemtime($filepath),
            'url' => str_replace(BASE_PATH, BASE_URL, $filepath)
        ];
    }
    
    return null;
}

// Fonction pour lister les fichiers d'un dossier
function listFiles($subfolder = '') {
    $path = UPLOAD_PATH;
    if (!empty($subfolder)) {
        $path .= '/' . $subfolder;
    }
    
    if (!file_exists($path)) {
        return [];
    }
    
    $files = [];
    $items = scandir($path);
    
    foreach ($items as $item) {
        if ($item !== '.' && $item !== '..') {
            $filepath = $path . '/' . $item;
            if (is_file($filepath)) {
                $files[] = getFileInfo($item, $subfolder);
            }
        }
    }
    
    return $files;
}

// Fonction pour nettoyer les fichiers temporaires
function cleanTempFiles($maxAge = 24) {
    $tempPath = UPLOAD_PATH . '/temp';
    if (!file_exists($tempPath)) {
        return;
    }
    
    $files = glob($tempPath . '/*');
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file)) {
            if ($now - filemtime($file) >= 60 * 60 * $maxAge) {
                unlink($file);
            }
        }
    }
} 
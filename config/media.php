<?php
// Configuration des médias
define('MEDIA_PATH', BASE_PATH . '/uploads/media');
define('MEDIA_URL', SITE_URL . '/uploads/media');
define('MAX_MEDIA_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_MEDIA_TYPES', [
    'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    'video' => ['video/mp4', 'video/webm', 'video/ogg'],
    'audio' => ['audio/mpeg', 'audio/ogg', 'audio/wav'],
    'document' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
]);

// Créer le dossier des médias s'il n'existe pas
if (!file_exists(MEDIA_PATH)) {
    mkdir(MEDIA_PATH, 0755, true);
}

// Fonction pour valider un fichier média
function validateMedia($file) {
    $errors = [];
    
    // Vérifier la taille
    if ($file['size'] > MAX_MEDIA_SIZE) {
        $errors[] = "Le fichier est trop volumineux. Taille maximum : " . (MAX_MEDIA_SIZE / 1024 / 1024) . "MB";
    }
    
    // Vérifier le type MIME
    $mimeType = mime_content_type($file['tmp_name']);
    $allowedTypes = array_merge(...array_values(ALLOWED_MEDIA_TYPES));
    
    if (!in_array($mimeType, $allowedTypes)) {
        $errors[] = "Type de fichier non autorisé";
    }
    
    // Vérifier les erreurs d'upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Erreur lors de l'upload du fichier";
    }
    
    return $errors;
}

// Fonction pour générer un nom de fichier unique
function generateMediaFilename($originalName, $type) {
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    
    // Créer un sous-dossier par type de média
    $subfolder = MEDIA_PATH . '/' . $type;
    if (!file_exists($subfolder)) {
        mkdir($subfolder, 0755, true);
    }
    
    return $subfolder . '/' . $filename;
}

// Fonction pour uploader un fichier média
function uploadMedia($file, $type = 'image') {
    $errors = validateMedia($file);
    
    if (!empty($errors)) {
        return [
            'success' => false,
            'errors' => $errors
        ];
    }
    
    $filename = generateMediaFilename($file['name'], $type);
    
    if (move_uploaded_file($file['tmp_name'], $filename)) {
        return [
            'success' => true,
            'filename' => basename($filename),
            'path' => $filename,
            'url' => MEDIA_URL . '/' . $type . '/' . basename($filename)
        ];
    }
    
    return [
        'success' => false,
        'errors' => ['Erreur lors du déplacement du fichier']
    ];
}

// Fonction pour redimensionner une image
function resizeImage($source, $destination, $width, $height) {
    list($originalWidth, $originalHeight) = getimagesize($source);
    
    // Calculer les nouvelles dimensions en conservant le ratio
    $ratio = $originalWidth / $originalHeight;
    if ($width / $height > $ratio) {
        $width = $height * $ratio;
    } else {
        $height = $width / $ratio;
    }
    
    // Créer la nouvelle image
    $newImage = imagecreatetruecolor($width, $height);
    
    // Préserver la transparence pour PNG
    if (mime_content_type($source) === 'image/png') {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $width, $height, $transparent);
    }
    
    // Charger l'image source
    switch (mime_content_type($source)) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $sourceImage = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $sourceImage = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    // Redimensionner
    imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);
    
    // Sauvegarder
    switch (mime_content_type($source)) {
        case 'image/jpeg':
            imagejpeg($newImage, $destination, 90);
            break;
        case 'image/png':
            imagepng($newImage, $destination, 9);
            break;
        case 'image/gif':
            imagegif($newImage, $destination);
            break;
        case 'image/webp':
            imagewebp($newImage, $destination, 90);
            break;
    }
    
    // Libérer la mémoire
    imagedestroy($newImage);
    imagedestroy($sourceImage);
    
    return true;
}

// Fonction pour générer des vignettes
function generateThumbnail($source, $destination, $size = 150) {
    return resizeImage($source, $destination, $size, $size);
}

// Fonction pour obtenir les informations d'un fichier média
function getMediaInfo($filename, $type = 'image') {
    $path = MEDIA_PATH . '/' . $type . '/' . $filename;
    
    if (!file_exists($path)) {
        return false;
    }
    
    return [
        'name' => $filename,
        'path' => $path,
        'url' => MEDIA_URL . '/' . $type . '/' . $filename,
        'size' => filesize($path),
        'type' => mime_content_type($path),
        'dimensions' => getimagesize($path),
        'modified' => filemtime($path)
    ];
}

// Fonction pour lister les fichiers média
function listMedia($type = 'image', $limit = 20, $offset = 0) {
    $path = MEDIA_PATH . '/' . $type;
    
    if (!file_exists($path)) {
        return [];
    }
    
    $files = array_slice(scandir($path), 2);
    $media = [];
    
    foreach ($files as $file) {
        if (in_array(mime_content_type($path . '/' . $file), ALLOWED_MEDIA_TYPES[$type])) {
            $media[] = getMediaInfo($file, $type);
        }
    }
    
    return array_slice($media, $offset, $limit);
}

// Fonction pour supprimer un fichier média
function deleteMedia($filename, $type = 'image') {
    $path = MEDIA_PATH . '/' . $type . '/' . $filename;
    
    if (file_exists($path)) {
        return unlink($path);
    }
    
    return false;
}

// Fonction pour nettoyer les fichiers média non utilisés
function cleanUnusedMedia() {
    global $pdo;
    
    // Récupérer tous les fichiers média
    $mediaFiles = [];
    foreach (ALLOWED_MEDIA_TYPES as $type => $mimes) {
        $path = MEDIA_PATH . '/' . $type;
        if (file_exists($path)) {
            $files = scandir($path);
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    $mediaFiles[] = $file;
                }
            }
        }
    }
    
    // Récupérer les fichiers référencés dans la base de données
    $stmt = $pdo->prepare("SELECT media_filename FROM media");
    $stmt->execute();
    $referencedFiles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Supprimer les fichiers non référencés
    foreach ($mediaFiles as $file) {
        if (!in_array($file, $referencedFiles)) {
            foreach (ALLOWED_MEDIA_TYPES as $type => $mimes) {
                deleteMedia($file, $type);
            }
        }
    }
}

// Fonction pour obtenir les statistiques des médias
function getMediaStats() {
    $stats = [
        'total' => 0,
        'by_type' => [],
        'total_size' => 0
    ];
    
    foreach (ALLOWED_MEDIA_TYPES as $type => $mimes) {
        $path = MEDIA_PATH . '/' . $type;
        if (file_exists($path)) {
            $files = scandir($path);
            $count = 0;
            $size = 0;
            
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    $count++;
                    $size += filesize($path . '/' . $file);
                }
            }
            
            $stats['by_type'][$type] = [
                'count' => $count,
                'size' => $size
            ];
            
            $stats['total'] += $count;
            $stats['total_size'] += $size;
        }
    }
    
    return $stats;
} 
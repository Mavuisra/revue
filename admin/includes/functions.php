<?php
// Vérifier si la fonction existe déjà avant d'inclure le fichier principal
if (!function_exists('generateSocialLink')) {
    require_once __DIR__ . '/../../includes/functions.php';
}

/**
 * Fonction pour nettoyer un nom de fichier
 * @param string $filename Nom de fichier à nettoyer
 * @return string Nom de fichier nettoyé
 */
function cleanFilename($filename) {
    // Remplacer les caractères spéciaux par des tirets
    $filename = preg_replace('/[^a-zA-Z0-9\-\_\.]/', '-', $filename);
    // Supprimer les tirets multiples
    $filename = preg_replace('/-+/', '-', $filename);
    // Supprimer les tirets au début et à la fin
    $filename = trim($filename, '-');
    return $filename;
}

/**
 * Fonction pour générer un nom de fichier unique
 * @param string $original_name Nom de fichier original
 * @param string $extension Extension du fichier
 * @return string Nom de fichier unique
 */
function generateUniqueFilename($original_name, $extension) {
    $timestamp = time();
    $random = substr(md5(uniqid(rand(), true)), 0, 8);
    $clean_name = cleanFilename(pathinfo($original_name, PATHINFO_FILENAME));
    return $clean_name . '-' . $timestamp . '-' . $random . '.' . $extension;
}

/**
 * Fonction pour valider une image
 * @param array $file Fichier uploadé
 * @param int $max_size Taille maximale en octets
 * @return array|bool Tableau d'erreurs ou true si valide
 */
function validateImage($file, $max_size) {
    $errors = [];
    
    // Vérifier si le fichier a été uploadé
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Erreur lors de l'upload du fichier";
        return $errors;
    }
    
    // Vérifier la taille
    if ($file['size'] > $max_size) {
        $errors[] = "Le fichier est trop volumineux. Taille maximale : " . formatFileSize($max_size);
    }
    
    // Vérifier le type MIME
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        $errors[] = "Type de fichier non autorisé. Types acceptés : JPEG, PNG, GIF";
    }
    
    return empty($errors) ? true : $errors;
}

/**
 * Fonction pour supprimer un fichier et son répertoire parent s'il est vide
 * @param string $file_path Chemin du fichier
 * @return bool True si succès, false sinon
 */
function deleteFileAndEmptyDir($file_path) {
    if (file_exists($file_path)) {
        if (unlink($file_path)) {
            $dir = dirname($file_path);
            if (is_dir($dir) && count(scandir($dir)) <= 2) { // . et ..
                return rmdir($dir);
            }
            return true;
        }
    }
    return false;
}
?> 
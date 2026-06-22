<?php
/**
 * Fonctions d'interface utilisateur
 */

// Vérifier si functions.php n'est pas déjà inclus
if (!function_exists('generateSlug')) {
    require_once __DIR__ . '/functions.php';
}

/**
 * Génère une URL canonique pour un article
 * @param string $journal_prefix Le préfixe DOI de la revue
 * @param int $year L'année de publication
 * @param int $article_id L'ID de l'article
 * @return string L'URL canonique
 */
function generateCanonicalUrl($journal_prefix, $year, $article_id) {
    return "https://congo-afrique.com/article/{$year}/{$article_id}";
}

/**
 * Formate une date en format français
 * @param string $date La date à formater
 * @return string La date formatée
 */


/**
 * Formate le nom d'une institution
 * @param string $main_institution L'institution principale
 * @param string $department Le département
 * @param string $city La ville
 * @param string $country Le pays
 * @return string L'affiliation formatée
 */
function formatInstitution($main_institution, $department = '', $city = '', $country = '') {
    $parts = array_filter([$main_institution, $department, $city, $country]);
    return implode(', ', $parts);
}

/**
 * Génère un DOI pour un article
 * @param string $journal_prefix Le préfixe DOI de la revue
 * @param int $year L'année de publication
 * @param int $article_id L'ID de l'article
 * @return string Le DOI
 */
function generateDOI($journal_prefix, $year, $article_id) {
    return "10.{$journal_prefix}/congo-afrique.{$year}.{$article_id}";
}

/**
 * Nettoie une chaîne de caractères pour l'affichage HTML
 * @param string $string La chaîne à nettoyer
 * @return string La chaîne nettoyée
 */
function cleanOutput($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Vérifie si un fichier est une image
 * @param string $filename Le nom du fichier
 * @return bool True si c'est une image
 */
if (!function_exists('isImage')) {
function isImage($filename) {
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, $allowed_types);
    }
}

/**
 * Vérifie si un fichier est un PDF
 * @param string $filename Le nom du fichier
 * @return bool True si c'est un PDF
 */
function isPDF($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'pdf';
}

/**
 * Formate la taille d'un fichier
 * @param int $bytes La taille en bytes
 * @return string La taille formatée
 */
if (!function_exists('formatFileSize')) {
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $units[$pow];
    }
} 
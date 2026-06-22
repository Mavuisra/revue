<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vos fonctions utilitaires ici
function generateSocialLink($social) {
    if (isset($social['url']) && isset($social['icon']) && isset($social['title'])) {
        return sprintf(
            '<a href="%s" class="social-link" target="_blank" title="%s">
                <i class="bi %s"></i>
            </a>',
            $social['url'],
            $social['title'],
            $social['icon']
        );
    }
    return '';
}

// Fonction pour nettoyer les entrées utilisateur
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Fonction pour valider une URL
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// Fonction pour générer un slug URL-friendly
function generateSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[éèêë]/u', 'e', $string);
    $string = preg_replace('/[àâä]/u', 'a', $string);
    $string = preg_replace('/[îï]/u', 'i', $string);
    $string = preg_replace('/[ôö]/u', 'o', $string);
    $string = preg_replace('/[ûüù]/u', 'u', $string);
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

/**
 * Formate une date en français (mois et année)
 * @param string $date La date à formater
 * @return string La date formatée
 */
function formatDate($date) {
    $timestamp = strtotime($date);
    return strftime('%B %Y', $timestamp);
}

// Fonction pour vérifier si un fichier est une image (vérifier si pas déjà déclarée)
if (!function_exists('isImage')) {
function isImage($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    return in_array($file['type'], $allowedTypes);
    }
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

// Fonction pour générer un mot de passe aléatoire
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

// Fonction pour vérifier la force d'un mot de passe
function checkPasswordStrength($password) {
    $strength = 0;
    if (strlen($password) >= 8) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^A-Za-z0-9]/', $password)) $strength++;
    return $strength;
}

// Fonction pour générer un token CSRF
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Fonction pour vérifier un token CSRF
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

// Fonction pour logger les actions
function logAction($userId, $action, $details = '') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
    return $stmt->execute([$userId, $action, $details]);
}

// Fonction pour obtenir l'adresse IP du client
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Fonction pour vérifier si une requête est AJAX
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Fonction pour rediriger avec un message flash
function redirectWithFlash($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}

// Fonction pour afficher un message flash
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message']['message'];
        $type = $_SESSION['flash_message']['type'];
        unset($_SESSION['flash_message']);
        
        return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                    {$message}
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                </div>";
    }
    return '';
}

// Fonction pour vérifier si un utilisateur a les permissions nécessaires
function hasPermission($requiredPermission) {
    if (!isset($_SESSION['user_permissions'])) {
        return false;
    }
    return in_array($requiredPermission, $_SESSION['user_permissions']);
}

/**
 * Formate la taille d'un fichier en unités lisibles (B, KB, MB, GB)
 * @param int $bytes Taille en octets
 * @return string Taille formatée
 */
if (!function_exists('formatFileSize')) {
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
        }
    }
}

// Fonction pour vérifier si une requête est en AJAX
function is_ajax_request() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Fonction pour rediriger avec un message flash
function redirect_with_message($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}

// Fonction pour afficher un message flash
function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message']['message'];
        $type = $_SESSION['flash_message']['type'];
        unset($_SESSION['flash_message']);
        return "<div class='alert alert-{$type}'>{$message}</div>";
    }
    return '';
}

// Fonction pour vérifier si un fichier est une image (alternative snake_case)
if (!function_exists('is_image')) {
function is_image($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    return in_array($file['type'], $allowed_types);
    }
}

// Fonction pour vérifier la taille d'un fichier
function check_file_size($file, $max_size = 5242880) { // 5MB par défaut
    return $file['size'] <= $max_size;
}

// Fonction pour générer un nom de fichier unique
function generate_unique_filename($original_name) {
    $extension = pathinfo($original_name, PATHINFO_EXTENSION);
    return uniqid() . '_' . time() . '.' . $extension;
}

// Fonction pour télécharger un fichier
function upload_file($file, $destination) {
    if (!is_uploaded_file($file['tmp_name'])) {
        return false;
    }

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return false;
    }

    return true;
}

// Fonction pour supprimer un fichier
function delete_file($file_path) {
    if (file_exists($file_path)) {
        return unlink($file_path);
    }
    return false;
}

// Fonction pour obtenir l'URL de l'image de profil
function get_profile_image_url($user_id, $profile_image = null) {
    if ($profile_image && file_exists(UPLOAD_DIR . $profile_image)) {
        return SITE_URL . '/uploads/' . $profile_image;
    }
    return SITE_URL . '/assets/images/default-profile.png';
}

// Fonction pour obtenir le nom complet de l'utilisateur
function get_user_full_name($user) {
    if (!empty($user['full_name'])) {
        return $user['full_name'];
    }
    return $user['username'];
}

// Fonction pour vérifier si un utilisateur est administrateur
function is_admin($user) {
    return isset($user['role']) && $user['role'] === 'admin';
}

// Fonction pour vérifier si un utilisateur est modérateur
function is_moderator($user) {
    return isset($user['role']) && ($user['role'] === 'admin' || $user['role'] === 'moderator');
}

// Fonction pour obtenir le nombre d'articles d'un utilisateur
function get_user_article_count($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

// Fonction pour obtenir le nombre de commentaires d'un utilisateur
function get_user_comment_count($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

// Fonction pour obtenir les articles récents d'un utilisateur
function get_user_recent_articles($pdo, $user_id, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT * FROM articles 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

// Fonction pour obtenir les commentaires récents d'un utilisateur
function get_user_recent_comments($pdo, $user_id, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT c.*, a.title as article_title 
        FROM comments c 
        JOIN articles a ON c.article_id = a.id 
        WHERE c.user_id = ? 
        ORDER BY c.created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

// Fonction pour vérifier si un utilisateur a déjà commenté un article
function has_user_commented($pdo, $user_id, $article_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM comments 
        WHERE user_id = ? AND article_id = ?
    ");
    $stmt->execute([$user_id, $article_id]);
    return $stmt->fetchColumn() > 0;
}

// Fonction pour obtenir le nombre de vues d'un article
function get_article_views($pdo, $article_id) {
    $stmt = $pdo->prepare("SELECT views FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    return $stmt->fetchColumn();
}

// Fonction pour incrémenter le nombre de vues d'un article
function increment_article_views($pdo, $article_id) {
    $stmt = $pdo->prepare("
        UPDATE articles 
        SET views = views + 1 
        WHERE id = ?
    ");
    return $stmt->execute([$article_id]);
}

// Fonction pour vérifier si un article est en favori
function is_article_favorite($pdo, $user_id, $article_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM favorites 
        WHERE user_id = ? AND article_id = ?
    ");
    $stmt->execute([$user_id, $article_id]);
    return $stmt->fetchColumn() > 0;
}

// Fonction pour ajouter/retirer un article des favoris
function toggle_favorite($pdo, $user_id, $article_id) {
    if (is_article_favorite($pdo, $user_id, $article_id)) {
        $stmt = $pdo->prepare("
            DELETE FROM favorites 
            WHERE user_id = ? AND article_id = ?
        ");
        return $stmt->execute([$user_id, $article_id]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO favorites (user_id, article_id) 
            VALUES (?, ?)
        ");
        return $stmt->execute([$user_id, $article_id]);
    }
}

// Fonction pour obtenir le nombre de favoris d'un article
function get_article_favorites_count($pdo, $article_id) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM favorites 
        WHERE article_id = ?
    ");
    $stmt->execute([$article_id]);
    return $stmt->fetchColumn();
}

// Fonction pour obtenir les articles favoris d'un utilisateur
function get_user_favorites($pdo, $user_id, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT a.* 
        FROM articles a 
        JOIN favorites f ON a.id = f.article_id 
        WHERE f.user_id = ? 
        ORDER BY f.created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Vérifie la validité d'un cookie d'authentification
 * @param string $cookie Le cookie à vérifier
 * @return bool True si le cookie est valide, false sinon
 */
function verify_auth_cookie($cookie) {
    if (empty($cookie)) {
        return false;
    }
    
    // Décoder le cookie
    $cookie_data = json_decode(base64_decode($cookie), true);
    
    if (!$cookie_data || !isset($cookie_data['user_id']) || !isset($cookie_data['expires']) || !isset($cookie_data['token'])) {
        return false;
    }
    
    // Vérifier l'expiration
    if (time() > $cookie_data['expires']) {
        return false;
    }
    
    // Vérifier le token (à adapter selon votre système d'authentification)
    global $pdo;
    $stmt = $pdo->prepare("SELECT auth_token FROM users WHERE id = ?");
    $stmt->execute([$cookie_data['user_id']]);
    $user_token = $stmt->fetchColumn();
    
    return hash_equals($user_token, $cookie_data['token']);
}

/**
 * Génère des mots-clés SEO basés sur la page actuelle
 * @param string $page Le nom de la page actuelle
 * @param string $title Le titre de la page
 * @return string Les mots-clés formatés
 */
function generate_meta_keywords($page, $title = '') {
    $base_keywords = [
        'Congo-Afrique',
        'revue',
        'culture',
        'foi',
        'société',
        'RDC',
        'Afrique',
        'actualité',
        'analyse',
        'recherche'
    ];
    
    // Ajouter des mots-clés spécifiques selon la page
    $page_keywords = [];
    switch ($page) {
        case 'index':
            $page_keywords = ['accueil', 'actualités', 'dernières publications'];
            break;
        case 'articles':
            $page_keywords = ['articles', 'publications', 'recherche'];
            break;
        case 'about':
            $page_keywords = ['à propos', 'histoire', 'mission', 'équipe'];
            break;
        // Ajouter d'autres cas selon vos pages
    }
    
    // Extraire des mots-clés du titre
    $title_keywords = [];
    if (!empty($title)) {
        $title_words = explode(' ', $title);
        $title_keywords = array_filter($title_words, function($word) {
            return strlen($word) > 3;
        });
    }
    
    // Combiner tous les mots-clés
    $keywords = array_merge($base_keywords, $page_keywords, $title_keywords);
    
    // Supprimer les doublons et limiter à 15 mots-clés
    $keywords = array_unique($keywords);
    $keywords = array_slice($keywords, 0, 15);
    
    return implode(', ', $keywords);
}

/**
 * Génère une URL canonique basée sur l'URL actuelle et les règles de réécriture
 * Cette version améliorée prend en compte les règles du .htaccess pour les URLs propres
 * @return string URL canonique complète
 */
function generate_canonical_url() {
    // Obtenir le protocole
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
    
    // Obtenir le nom d'hôte
    $host = $_SERVER['HTTP_HOST'];
    
    // Obtenir le chemin de l'URL actuelle
    $path = $_SERVER['REQUEST_URI'];
    
    // Nettoyer les paramètres de requête s'ils existent
    $path = strtok($path, '?');
    
    // Supprimer l'extension .php si présente à la fin du chemin
    $path = preg_replace('/\.php$/', '', $path);
    
    // S'assurer que le chemin a un slash au début
    if (substr($path, 0, 1) !== '/') {
        $path = '/' . $path;
    }
    
    // Supprimer les slashes consécutifs
    $path = preg_replace('#/{2,}#', '/', $path);
    
    // Supprimer le slash final si présent (sauf pour la page d'accueil)
    if ($path !== '/' && substr($path, -1) === '/') {
        $path = rtrim($path, '/');
    }
    
    // Construire l'URL canonique complète
    return $protocol . '://' . $host . $path;
}

/**
 * Nettoie et affiche un résumé en HTML de manière sécurisée
 * Permet certaines balises HTML de base tout en supprimant les balises vides et indésirables
 * @param string $abstract Le résumé à nettoyer
 * @param int $maxLength Longueur maximale (0 = pas de limite)
 * @param bool $stripTags Si true, supprime toutes les balises HTML
 * @return string Le résumé nettoyé
 */
function displayAbstract($abstract, $maxLength = 0, $stripTags = false) {
    if (empty($abstract)) {
        return '';
    }
    
    // Si on veut supprimer toutes les balises (pour les aperçus courts)
    if ($stripTags) {
        $text = strip_tags($abstract);
        return $maxLength > 0 ? substr($text, 0, $maxLength) . '...' : $text;
    }
    
    // Nettoyer le HTML généré par Quill.js
    $cleaned = $abstract;
    
    // Supprimer les balises <p> vides ou qui ne contiennent que des espaces
    $cleaned = preg_replace('/<p[^>]*>\s*<\/p>/i', '', $cleaned);
    $cleaned = preg_replace('/<p[^>]*>&nbsp;<\/p>/i', '', $cleaned);
    
    // Supprimer les balises <br> multiples consécutives
    $cleaned = preg_replace('/(<br\s*\/?>){3,}/i', '<br><br>', $cleaned);
    
    // Nettoyer les espaces en début et fin
    $cleaned = trim($cleaned);
    
    // Si le contenu commence et se termine par des balises <p>, les supprimer pour éviter la duplication
    if (preg_match('/^<p[^>]*>(.*)<\/p>$/s', $cleaned, $matches)) {
        $cleaned = trim($matches[1]);
    }
    
    // Liste des balises autorisées pour les résumés scientifiques
    $allowedTags = '<p><br><strong><b><em><i><u><sup><sub><ol><ul><li>';
    $cleaned = strip_tags($cleaned, $allowedTags);
    
    // Tronquer si nécessaire (en tenant compte des balises HTML)
    if ($maxLength > 0) {
        $textOnly = strip_tags($cleaned);
        if (strlen($textOnly) > $maxLength) {
            // Tronquer le texte sans balises puis essayer de conserver la structure HTML
            $truncated = substr($textOnly, 0, $maxLength);
            $lastSpace = strrpos($truncated, ' ');
            if ($lastSpace !== false) {
                $truncated = substr($truncated, 0, $lastSpace);
            }
            return $truncated . '...';
        }
    }
    
    return $cleaned;
}

/**
 * Prépare un résumé pour l'affichage dans les meta tags (sans HTML)
 * @param string $abstract Le résumé à nettoyer
 * @param int $maxLength Longueur maximale
 * @return string Le résumé nettoyé pour les meta tags
 */
function prepareAbstractForMeta($abstract, $maxLength = 160) {
    $text = strip_tags($abstract);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);
    
    if (strlen($text) > $maxLength) {
        $text = substr($text, 0, $maxLength);
        $lastSpace = strrpos($text, ' ');
        if ($lastSpace !== false) {
            $text = substr($text, 0, $lastSpace);
        }
        $text .= '...';
    }
    
    return $text;
}

// Autres fonctions nécessaires
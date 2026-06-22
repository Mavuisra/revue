<?php
// Éviter les doubles inclusions
if (defined('CONFIG_LOADED')) {
    return;
}
define('CONFIG_LOADED', true);

// Charger les variables d'environnement depuis .env
$env_file = dirname(__DIR__) . '/.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue; // Ignorer les commentaires
        if (strpos($line, '=') === false) continue; // Ignorer les lignes sans égal
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        // Supprimer les guillemets si présents
        if (preg_match('/^"(.+)"$/', $value, $matches)) {
            $value = $matches[1];
        } elseif (preg_match("/^'(.+)'$/", $value, $matches)) {
            $value = $matches[1];
        }
        
        // Certains hebergements desactivent putenv() (disable_functions).
        // On degrade proprement sans casser l'application.
        if (function_exists('putenv')) {
            putenv("$name=$value");
        }
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

// Définir BASE_PATH en premier
if (!defined('BASE_PATH')) define('BASE_PATH', __DIR__);

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'congo_afrique');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration du site
if (!defined('SITE_URL')) {
    define('SITE_URL', 'https://congoafrique.cd');
}
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', BASE_PATH . '/uploads/');
}
if (!defined('ARTICLES_DIR')) {
    define('ARTICLES_DIR', UPLOAD_DIR . 'articles/');
}

// Configuration des emails
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'votre-email@gmail.com');
define('SMTP_PASS', 'votre-mot-de-passe');
define('SMTP_FROM', 'votre-email@gmail.com');
define('SMTP_FROM_NAME', 'Congo-Afrique');

// Configuration des fichiers
if (!defined('MAX_FILE_SIZE')) {
    define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
}
if (!defined('ALLOWED_EXTENSIONS')) {
    define('ALLOWED_EXTENSIONS', [
        'documents' => ['doc', 'docx', 'pdf'],
        'images' => ['jpg', 'jpeg', 'png', 'gif']
    ]);
}

// Configuration des sessions
if (!defined('SESSION_LIFETIME')) {
    define('SESSION_LIFETIME', 3600); // 1 heure
}
if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', 'congo_afrique_session');
}

// Configuration des messages d'erreur
if (!defined('ERROR_MESSAGES')) {
    define('ERROR_MESSAGES', [
        'file_too_large' => 'Le fichier est trop volumineux. Taille maximum : 10MB',
        'file_type_not_allowed' => 'Type de fichier non autorisé',
        'upload_failed' => 'Échec du téléchargement du fichier',
        'invalid_input' => 'Données invalides',
        'database_error' => 'Erreur de base de données',
        'unauthorized' => 'Accès non autorisé',
        'payment_failed' => 'Le paiement a échoué',
        'subscription_expired' => 'Votre abonnement a expiré'
    ]);
}

// Configuration des messages de succès
if (!defined('SUCCESS_MESSAGES')) {
    define('SUCCESS_MESSAGES', [
        'file_uploaded' => 'Fichier téléchargé avec succès',
        'article_submitted' => 'Article soumis avec succès',
        'article_published' => 'Article publié avec succès',
        'article_deleted' => 'Article supprimé avec succès',
        'profile_updated' => 'Profil mis à jour avec succès',
        'payment_success' => 'Paiement effectué avec succès',
        'subscription_active' => 'Abonnement activé avec succès'
    ]);
}

// Configuration des prix (en USD)
if (!defined('SUBSCRIPTION_PRICES')) {
    define('SUBSCRIPTION_PRICES', [
        'monthly' => 10,
        'quarterly' => 25,
        'yearly' => 90
    ]);
}

// Configuration des limites
if (!defined('LIMITS')) {
    define('LIMITS', [
        'max_login_attempts' => isset($_ENV['MAX_LOGIN_ATTEMPTS']) ? intval($_ENV['MAX_LOGIN_ATTEMPTS']) : (getenv('MAX_LOGIN_ATTEMPTS') ? intval(getenv('MAX_LOGIN_ATTEMPTS')) : 5),
        'session_lifetime' => isset($_ENV['SESSION_LIFETIME']) ? intval($_ENV['SESSION_LIFETIME']) : (getenv('SESSION_LIFETIME') ? intval(getenv('SESSION_LIFETIME')) : 120),
        'password_timeout' => isset($_ENV['PASSWORD_TIMEOUT']) ? intval($_ENV['PASSWORD_TIMEOUT']) : (getenv('PASSWORD_TIMEOUT') ? intval(getenv('PASSWORD_TIMEOUT')) : 60),
        'max_file_uploads' => 5,
        'max_articles_per_issue' => 20,
        'max_abstract_length' => 500,
        'max_keywords' => 5,
        'comments_per_page' => 20,
        'max_comment_length' => 1000
    ]);
}

// Configuration du cache
if (!defined('CACHE_CONFIG')) {
    define('CACHE_CONFIG', [
        'enabled' => true,
        'duration' => 3600,
        'path' => BASE_PATH . '/cache'
    ]);
}

// Configuration de FlexPay
// S'assurer que la fonction get_env est disponible
if (!function_exists('get_env')) {
    require_once __DIR__ . '/../includes/env.php';
}

if (!defined('FLEXPAY_API_URL')) {
    define('FLEXPAY_API_URL', 'https://backend.flexpay.cd/api/rest/v1/paymentService');
}
if (!defined('FLEXPAY_CHECK_URL')) {
    define('FLEXPAY_CHECK_URL', 'https://backend.flexpay.cd/api/rest/v1/check');
}
if (!defined('FLEXPAY_TOKEN')) {
    define('FLEXPAY_TOKEN', get_env('FLEXPAY_TOKEN') ?: 'VOTRE_TOKEN_FLEXPAY');
}
if (!defined('FLEXPAY_MERCHANT_ID')) {
    define('FLEXPAY_MERCHANT_ID', get_env('FLEXPAY_MERCHANT_ID') ?: 'VOTRE_MERCHANT_ID');
} 
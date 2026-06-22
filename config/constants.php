<?php
// Configuration du site
define('SITE_NAME', 'Congo-Afrique');
define('SITE_DESCRIPTION', 'Economie - Politique - Vie sociale - Culture');
define('SITE_URL', 'https://congoafrique.cd');

// Configuration des emails
define('ADMIN_EMAIL', 'contact@congoafrique.cd');
define('CONTACT_EMAIL', 'contact@congoafrique.cd');

// Configuration des chemins
define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT']);
define('UPLOADS_DIR', ROOT_PATH . '/uploads');
define('ASSETS_DIR', ROOT_PATH . '/assets');
define('BASE_URL', SITE_URL);


// Configuration de la pagination
define('ITEMS_PER_PAGE', 12);
define('MAX_PAGINATION_LINKS', 5);

// Configuration des sessions
define('SESSION_NAME', 'congo_afrique_session');
define('SESSION_LIFETIME', 7200); // 2 heures
define('COOKIE_LIFETIME', 86400); // 24 heures

// Configuration de la sécurité
if (!defined('MAX_LOGIN_ATTEMPTS')) {
    define('MAX_LOGIN_ATTEMPTS', 5);
}
if (!defined('LOGIN_TIMEOUT')) {
    define('LOGIN_TIMEOUT', 900); // 15 minutes
}
if (!defined('PASSWORD_MIN_LENGTH')) {
    define('PASSWORD_MIN_LENGTH', 8);
}
if (!defined('TOKEN_EXPIRY')) {
    define('TOKEN_EXPIRY', 3600); // 1 heure
}


// Configuration du cache
define('CACHE_ENABLED', true);
define('CACHE_DURATION', 3600); // 1 heure

// Configuration des messages d'erreur
define('ERROR_DB_CONNECTION', 'Erreur de connexion à la base de données');
define('ERROR_404', 'Page non trouvée');
define('ERROR_403', 'Accès interdit');
define('ERROR_500', 'Erreur serveur interne');

// Configuration des statuts d'articles
define('STATUS_DRAFT', 'draft');
define('STATUS_PENDING', 'pending');
define('STATUS_PUBLISHED', 'published');
define('STATUS_ARCHIVED', 'archived'); 

if (!defined('BASE_PATH')) define('BASE_PATH', __DIR__); 
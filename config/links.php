<?php
// Éviter les doubles inclusions
if (defined('LINKS_LOADED')) {
    return;
}
define('LINKS_LOADED', true);

// Supprimer la déclaration de generateSocialLink() de ce fichier
// et s'assurer que functions.php est inclus si nécessaire
$config_dir = dirname(__FILE__);
$root_dir = dirname($config_dir);
$functions_path = $root_dir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'functions.php';
$constants_path = $config_dir . DIRECTORY_SEPARATOR . 'constants.php';

if (file_exists($functions_path)) {
    require_once $functions_path;
}
if (file_exists($constants_path)) {
    require_once $constants_path;
}

// Définition des chemins de base
if (!defined('BASE_URL')) define('BASE_URL', 'https://congoafrique.cd');

// URLs des pages principales avec URLs propres
if (!defined('HOME_URL')) define('HOME_URL', BASE_URL);
if (!defined('LOGIN_URL')) define('LOGIN_URL', BASE_URL . '/membre/connexion');
if (!defined('REGISTER_URL')) define('REGISTER_URL', BASE_URL . '/membre/inscription');
if (!defined('DASHBOARD_URL')) define('DASHBOARD_URL', BASE_URL . '/membre/tableau-de-bord');
if (!defined('PROFILE_URL')) define('PROFILE_URL', BASE_URL . '/membre/profil');

// URLs de l'administration
if (!defined('ADMIN_CROSSREF_SUBMIT_URL')) define('ADMIN_CROSSREF_SUBMIT_URL', BASE_URL . '/admin/soumettre-crossref');
if (!defined('ADMIN_CROSSREF_MONITOR_URL')) define('ADMIN_CROSSREF_MONITOR_URL', BASE_URL . '/admin/surveillance-crossref');
if (!defined('ADMIN_CROSSREF_SETUP_URL')) define('ADMIN_CROSSREF_SETUP_URL', BASE_URL . '/admin/configurer-crossref');
if (!defined('ADMIN_UPDATE_DATES_URL')) define('ADMIN_UPDATE_DATES_URL', BASE_URL . '/admin/mise-a-jour-dates');

// URLs des ressources
if (!defined('ASSETS_URL')) define('ASSETS_URL', BASE_URL . '/assets');
if (!defined('UPLOADS_URL')) define('UPLOADS_URL', BASE_URL . '/uploads');

// Configuration des emails
if (!defined('SITE_EMAIL')) define('SITE_EMAIL', 'contact@congoafrique.cd');
if (!defined('NOREPLY_EMAIL')) define('NOREPLY_EMAIL', 'noreply@congoafrique.cd');

// Configuration du site
if (!defined('SITE_NAME')) define('SITE_NAME', 'Revue Scientifique Congo-Afrique');
if (!defined('SITE_DESCRIPTION')) define('SITE_DESCRIPTION', 'Congo-Afrique : Economie - Politique - Vie Sociale - Culture');
if (!defined('SITE_KEYWORDS')) define('SITE_KEYWORDS', 'revue scientifique, recherche, afrique, publications');
if (!defined('SITE_LEGAL')) define('SITE_LEGAL', 'Dépôt Légal n° UT 3.02301-57012');
if (!defined('SITE_ISSN')) define('SITE_ISSN', 'ISSN 1819-1010');

if (!defined('DOI_PREFIX')) define('DOI_PREFIX', '10.64065');
if (!defined('DOI_RESOLVER_URL')) define('DOI_RESOLVER_URL', 'https://doi.org/');
if (!defined('CROSSREF_URL')) define('CROSSREF_URL', 'https://www.crossref.org/');
if (!defined('DOI_DISPLAY_FORMAT')) define('DOI_DISPLAY_FORMAT', '{prefix}/congo-afrique.{year}.{id}');
// Configuration des médias sociaux
if (!defined('FACEBOOK_URL')) define('FACEBOOK_URL', 'https://web.facebook.com/profile.php?id=61568312073793');
if (!defined('TWITTER_URL')) define('TWITTER_URL', 'https://x.com/cepas_');
if (!defined('LINKEDIN_URL')) define('LINKEDIN_URL', 'https://www.linkedin.com/company/cepasrdc/');
if (!defined('INSTAGRAM_URL')) define('INSTAGRAM_URL', 'https://www.instagram.com/cepas_rdc/');
if (!defined('YOUTUBE_URL')) define('YOUTUBE_URL', 'https://www.youtube.com/@cepas_rdc');

// Configuration des limites
if (!defined('MAX_LOGIN_ATTEMPTS')) define('MAX_LOGIN_ATTEMPTS', 5);
if (!defined('LOGIN_TIMEOUT_MINUTES')) define('LOGIN_TIMEOUT_MINUTES', 15);
if (!defined('PASSWORD_MIN_LENGTH')) define('PASSWORD_MIN_LENGTH', 8);
if (!defined('MAX_FILE_SIZE')) define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
if (!defined('ALLOWED_FILE_TYPES')) define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx']);

// Configuration des sessions
if (!defined('SESSION_LIFETIME')) define('SESSION_LIFETIME', 3600); // 1 heure
if (!defined('REMEMBER_ME_LIFETIME')) define('REMEMBER_ME_LIFETIME', 2592000); // 30 jours

// Messages d'erreur personnalisés
if (!defined('ERROR_MESSAGES')) define('ERROR_MESSAGES', [
    'invalid_email' => 'L\'adresse email n\'est pas valide.',
    'password_mismatch' => 'Les mots de passe ne correspondent pas.',
    'password_weak' => 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.',
    'email_exists' => 'Cette adresse email est déjà utilisée.',
    'login_failed' => 'Email ou mot de passe incorrect.',
    'account_locked' => 'Votre compte a été temporairement verrouillé. Veuillez réessayer plus tard.',
    'invalid_token' => 'Le lien de réinitialisation est invalide ou a expiré.',
    'file_too_large' => 'Le fichier est trop volumineux. Taille maximum : 5MB.',
    'invalid_file_type' => 'Type de fichier non autorisé.',
    'upload_failed' => 'Une erreur est survenue lors du téléchargement du fichier.'
]);

// Messages de succès
if (!defined('SUCCESS_MESSAGES')) define('SUCCESS_MESSAGES', [
    'registration' => 'Votre compte a été créé avec succès. Veuillez vérifier votre email pour le confirmer.',
    'login' => 'Connexion réussie.',
    'logout' => 'Vous avez été déconnecté avec succès.',
    'password_reset' => 'Votre mot de passe a été réinitialisé avec succès.',
    'profile_update' => 'Votre profil a été mis à jour avec succès.',
    'file_upload' => 'Le fichier a été téléchargé avec succès.'
]);

// Fonction pour gérer les chemins relatifs
if (!function_exists('getBasePath')) {
function getBasePath($current_path) {
    // Convertir les backslashes en forward slashes pour la cohérence
    $current_path = str_replace('\\', '/', $current_path);
    
    // Compter le nombre de dossiers dans le chemin
    $parts = explode('/', $current_path);
    $depth = count($parts) - 1; // -1 car le dernier élément est le nom du fichier
    
    // Retourner le bon nombre de '../'
    return str_repeat('../', $depth);
    }
}

/**
 * Génère un lien URL propre en accord avec les règles de réécriture du .htaccess
 * @param array|string $link Structure du lien ou chaîne URL
 * @param string $base_path Chemin de base relatif (généré automatiquement si vide)
 * @return string URL propre formatée
 */
if (!function_exists('generateLink')) {
function generateLink($link, $base_path = '') {
    // Si c'est une chaîne simple, la retourner avec le chemin de base
    if (is_string($link)) {
        // Vérifier si c'est une URL absolue
        if (filter_var($link, FILTER_VALIDATE_URL) || strpos($link, 'http') === 0) {
            return $link;
        }
        
        // Supprimer l'extension .php si présente
        $link = preg_replace('/\.php$/', '', $link);
        
        // Ajouter le slashes avant si nécessaire
        if (substr($link, 0, 1) !== '/' && !empty($link)) {
            $link = '/' . $link;
        }
        
        return $base_path . $link;
    }
    
    // Si c'est un tableau, extraire l'URL
    if (is_array($link) && isset($link['url'])) {
        $url = $link['url'];
        
        // Vérifier si c'est une URL absolue
        if (filter_var($url, FILTER_VALIDATE_URL) || strpos($url, 'http') === 0) {
            return $url;
        }
        
        // Supprimer l'extension .php si présente
        $url = preg_replace('/\.php$/', '', $url);
        
        // Ajouter le slashes avant si nécessaire
        if (substr($url, 0, 1) !== '/' && !empty($url)) {
            $url = '/' . $url;
        }
        
        return $base_path . $url;
    }
    
    // Fallback au cas où
    return '#';
    }
}

/**
 * Génère une URL complète et propre pour le site
 * @param string $path Chemin relatif sans extension .php
 * @param array $params Paramètres d'URL optionnels
 * @return string URL complète
 */
if (!function_exists('getFullUrl')) {
function getFullUrl($path, $params = []) {
    // Supprimer l'extension .php si présente
    $path = preg_replace('/\.php$/', '', $path);
    
    // Ajouter le slash au début si nécessaire
    if (!empty($path) && substr($path, 0, 1) !== '/') {
        $path = '/' . $path;
    }
    
    // Construire l'URL de base
    $url = BASE_URL . $path;
    
    // Ajouter les paramètres si nécessaire
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    
    return $url;
    }
}

/**
 * Génère l'URL d'un article selon le format défini dans le .htaccess
 * @param int $id ID de l'article
 * @param string $slug Slug de l'article
 * @return string URL de l'article
 */
if (!function_exists('getArticleUrl')) {
function getArticleUrl($id, $slug = '') {
    if (empty($slug)) {
        return getFullUrl('/article/' . $id);
    }
    return getFullUrl('/article/' . $id . '/' . $slug);
    }
}

/**
 * Génère l'URL d'une catégorie selon le format défini dans le .htaccess
 * @param string $slug Slug de la catégorie
 * @return string URL de la catégorie
 */
if (!function_exists('getCategoryUrl')) {
function getCategoryUrl($slug) {
    return getFullUrl('/categorie/' . $slug);
    }
}

/**
 * Génère l'URL d'un auteur selon le format défini dans le .htaccess
 * @param string $slug Slug de l'auteur
 * @return string URL de l'auteur
 */
if (!function_exists('getAuthorUrl')) {
function getAuthorUrl($slug) {
    return getFullUrl('/auteur/' . $slug);
    }
}

/**
 * Génère l'URL d'un numéro de revue selon le format défini dans le .htaccess
 * @param int $id ID du numéro
 * @param string $slug Slug du numéro
 * @return string URL du numéro
 */
if (!function_exists('getIssueUrl')) {
function getIssueUrl($id, $slug = '') {
    if (empty($slug)) {
        return getFullUrl('/numero/' . $id);
    }
    return getFullUrl('/numero/' . $id . '/' . $slug);
    }
}

/**
 * Génère l'URL d'un événement selon le format défini dans le .htaccess
 * @param int $id ID de l'événement
 * @param string $slug Slug de l'événement
 * @return string URL de l'événement
 */
if (!function_exists('getEventUrl')) {
function getEventUrl($id, $slug = '') {
    if (empty($slug)) {
        return getFullUrl('/evenement/' . $id);
    }
    return getFullUrl('/evenement/' . $id . '/' . $slug);
    }
}

if (!function_exists('getFilePath')) {
function getFilePath($file_path, $current_path) {
    $base_path = getBasePath($current_path);
    return $base_path . $file_path;
    }
}

// Configuration des liens du site avec les URLs propres
$site_links = [
    // Menu principal
    'menu' => [
        [
            'url' => '/',
            'title' => 'Accueil',
            'icon' => 'bi-house-door-fill'
        ],
        [
            'url' => '/archives',
            'title' => 'Archives',
            'icon' => 'bi-journal-text'
        ],
        [
            'url' => '/a-propos',
            'title' => 'À propos',
            'icon' => 'bi-info-circle-fill'
        ],
        [
            'url' => '/soumettre-article',
            'title' => 'Soumettre',
            'icon' => 'bi-file-earmark-text-fill'
        ],
        [
            'url' => '/contact',
            'title' => 'Contact',
            'icon' => 'bi-envelope-fill'
        ]
    ],

    // Liens principaux
    'home' => [
        'url' => '/',
        'title' => 'Accueil',
        'icon' => 'bi-house-door-fill'
    ],
    'archives' => [
        'url' => '/archives',
        'title' => 'Archives',
        'icon' => 'bi-journal-text'
    ],
    'about' => [
        'url' => '/a-propos',
        'title' => 'À propos',
        'icon' => 'bi-info-circle-fill'
    ],
    'submit' => [
        'url' => '/soumettre-article',
        'title' => 'Soumettre',
        'icon' => 'bi-file-earmark-text-fill'
    ],
    'contact' => [
        'url' => '/contact',
        'title' => 'Contact',
        'icon' => 'bi-envelope-fill',
        'address' => 'Avenue de la Révolution, Kinshasa, RDC',
        'email' => 'contact@revuescientifique.com',
        'phone' => '+243 81 234 5678'
    ],

    // Liens membres
    'member' => [
        'dashboard' => [
            'url' => '/membre/tableau-de-bord',
            'title' => 'Tableau de bord',
            'icon' => 'bi-speedometer2'
        ],
        'messages' => [
            'url' => '/membre/messages',
            'title' => 'Messages',
            'icon' => 'bi-envelope'
        ],
        'my_articles' => [
            'url' => '/membre/mes-articles',
            'title' => 'Mes articles scientifiques',
            'icon' => 'bi-journal-text'
        ],
        'profile' => [
            'url' => '/membre/profil',
            'title' => 'Mon profil',
            'icon' => 'bi-person'
        ],
        'logout' => [
            'url' => '/membre/deconnexion',
            'title' => 'Se déconnecter',
            'icon' => 'bi-box-arrow-right'
        ]
    ],

    // Liens authentification
    'auth' => [
        'login' => [
            'url' => '/membre/connexion',
            'title' => 'Connexion',
            'icon' => 'bi-box-arrow-in-right'
        ],
        'register' => [
            'url' => '/membre/inscription',
            'title' => 'Inscription',
            'icon' => 'bi-person-plus-fill'
        ],
        'forgot_password' => [
            'url' => '/membre/mot-de-passe-oublie',
            'title' => 'Mot de passe oublié',
            'icon' => 'bi-key-fill'
        ],
        'reset_password' => [
            'url' => '/membre/reinitialiser-mot-de-passe',
            'title' => 'Réinitialiser le mot de passe',
            'icon' => 'bi-key-fill'
        ],
        'confirm_email' => [
            'url' => '/membre/confirmation',
            'title' => 'Confirmer l\'email',
            'icon' => 'bi-envelope-check'
        ],
        'resend_confirmation' => [
            'url' => '/membre/renvoyer-confirmation',
            'title' => 'Renvoyer la confirmation',
            'icon' => 'bi-envelope-arrow-up'
        ]
    ],

    // Liens utilitaires
    'utils' => [
        'search' => [
            'url' => '/recherche',
            'title' => 'Rechercher',
            'icon' => 'bi-search'
        ],
        'newsletter' => [
            'url' => '/newsletter',
            'title' => 'Newsletter',
            'icon' => 'bi-envelope-paper-fill'
        ],
        'subscription' => [
            'url' => '/membre/abonnement',
            'title' => 'Abonnement',
            'icon' => 'bi-cart-fill'
        ]
    ],

    // Liens légaux
    'legal' => [
        'privacy' => [
            'url' => '/politique-confidentialite',
            'title' => 'Politique de confidentialité'
        ],
        'terms' => [
            'url' => '/cgu',
            'title' => 'CGU'
        ],
        'legal_notice' => [
            'url' => '/mentions-legales',
            'title' => 'Mentions légales'
        ],
        'faq' => [
            'url' => '/faq',
            'title' => 'FAQ'
        ]
    ],

    // Liens sociaux
    'social' => [
        [
            'url' => FACEBOOK_URL,
            'title' => 'Facebook',
            'icon' => 'bi-facebook'
        ],
        [
            'url' => TWITTER_URL,
            'title' => 'Twitter / X',
            'icon' => 'bi-twitter-x'
        ],
        [
            'url' => LINKEDIN_URL,
            'title' => 'LinkedIn',
            'icon' => 'bi-linkedin'
        ],
        [
            'url' => INSTAGRAM_URL,
            'title' => 'Instagram',
            'icon' => 'bi-instagram'
        ],
        [
            'url' => YOUTUBE_URL,
            'title' => 'YouTube',
            'icon' => 'bi-youtube'
        ]
    ],
    
    // Liens administration
    'admin' => [
        'dashboard' => [
            'url' => '/admin/tableau-de-bord',
            'title' => 'Tableau de bord',
            'icon' => 'bi-speedometer2'
        ],
        'articles' => [
            'url' => '/admin/articles',
            'title' => 'Gérer les articles',
            'icon' => 'bi-file-text'
        ],
        'users' => [
            'url' => '/admin/utilisateurs',
            'title' => 'Gérer les utilisateurs',
            'icon' => 'bi-people'
        ],
        'settings' => [
            'url' => '/admin/parametres',
            'title' => 'Paramètres',
            'icon' => 'bi-gear'
        ]
    ],
    
    // Informations de contact (pour compatibilité avec le code existant)
    'contact_info' => [
        'address' => '9, Avenue Père Boka (Rond Point Place de l\'Indépendance), Kinshasa – Gombe',
        'email' => 'contact@congoafrique.cd',
        'phone' => [
            'secretariat' => '+243 (0) 82.289.39.92',
            'marketing' => '+243 (0) 82.291.56.88'
        ]
    ]
]; 
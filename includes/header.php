<?php
// Inclure d'abord functions.php
require_once __DIR__ . '/../includes/functions.php';
// Puis inclure links.php
require_once __DIR__ . '/../config/links.php';

// Vérification de sécurité : s'assurer que toutes les clés nécessaires existent
if (!isset($site_links['admin'])) {
    $site_links['admin'] = [];
}

// Déterminer si nous sommes sur la page d'accueil
$is_home = basename($_SERVER['PHP_SELF']) === 'index.php';
$base_path = isset($GLOBALS['base_path']) ? $GLOBALS['base_path'] : ($is_home ? '' : '../');

// Déterminer quelle page est active
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$page_name = pathinfo($current_page, PATHINFO_FILENAME);

// Vérification de la langue
$user_language = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : 'fr';
$default_lang = 'fr';
$current_lang = isset($_COOKIE['lang']) ? $_COOKIE['lang'] : $user_language;

// Générer une description dynamique pour le SEO basée sur la page actuelle
$meta_description = "Revue Congo-Afrique, la référence en matière d'économie, politique, vie sociale et culture en RDC et en Afrique";
if (isset($pageTitle)) {
    $meta_description = $pageTitle . " - " . $meta_description;
}

// Définir l'image par défaut pour le partage social
$og_image = $base_path . "assets/images/congo-afrique-social.jpg";

// Personnaliser la description et l'image selon la page
switch ($page_name) {
    case 'index':
        $meta_description = "Revue Congo-Afrique - La référence en matière d'économie, politique, vie sociale et culture en RDC et en Afrique. Découvrez nos dernières publications scientifiques.";
        $og_image = $base_path . "assets/images/home-social.jpg";
        break;
    case 'articles':
        $meta_description = "Découvrez nos articles scientifiques sur l'économie, la politique et la société en RDC et en Afrique. Publications de qualité par des experts.";
        $og_image = $base_path . "assets/images/articles-social.jpg";
        break;
    case 'about':
    case 'a-propos':
        $meta_description = "Découvrez l'histoire et la mission de Congo-Afrique, la revue scientifique de référence en RDC et en Afrique depuis 1960.";
        $og_image = $base_path . "assets/images/about-social.jpg";
        break;
    // Ajouter d'autres cas selon vos pages
}

// Permettre une surcharge explicite depuis les pages
if (isset($custom_meta_description) && is_string($custom_meta_description) && trim($custom_meta_description) !== '') {
    $meta_description = trim($custom_meta_description);
}
if (isset($custom_og_image) && is_string($custom_og_image) && trim($custom_og_image) !== '') {
    $og_image = trim($custom_og_image);
}

// Vérification de l'état de connexion avec gestion du cache
$user_logged_in = false;
$user_name = '';
$user_role = '';

if (isset($_SESSION['user_id'])) {
    $user_logged_in = true;
    $user_name = $_SESSION['user_name'] ?? '';
    $user_role = $_SESSION['user_role'] ?? '';
} elseif (isset($_COOKIE['user_logged_in'])) {
    // Vérification sécurisée du cookie
    if (verify_auth_cookie($_COOKIE['user_logged_in'])) {
        $user_logged_in = true;
        $user_name = $_COOKIE['user_name'] ?? '';
        $user_role = $_COOKIE['user_role'] ?? '';
    }
}

// Génération des métadonnées dynamiques
$meta_keywords = generate_meta_keywords($current_page, $pageTitle ?? '');
$canonical_url = generate_canonical_url();

// OpenGraph fonctionne mieux avec une URL absolue pour l'image
$site_origin = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'congoafrique.cd');
if (!preg_match('#^https?://#i', $og_image)) {
    $og_image = rtrim($site_origin, '/') . '/' . ltrim($og_image, './');
}

// Détection des capacités du navigateur
$httpAccept = $_SERVER['HTTP_ACCEPT'] ?? '';
$httpUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$supports_webp = strpos($httpAccept, 'image/webp') !== false;
$supports_avif = strpos($httpAccept, 'image/avif') !== false;
$is_mobile = preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i', $httpUserAgent);
$is_tablet = preg_match('/tablet|ipad/i', $httpUserAgent);

// Détection de la connexion
$connection_type = 'unknown';
if (isset($_SERVER['HTTP_SAVE_DATA'])) {
    $connection_type = 'data-saver';
} elseif (isset($_SERVER['HTTP_DEVICE_MEMORY'])) {
    $connection_type = 'low-memory';
}

// Génération des classes CSS conditionnelles
$body_classes = [
    'js-enabled',
    $is_mobile ? 'is-mobile' : 'is-desktop',
    $is_tablet ? 'is-tablet' : '',
    'connection-' . $connection_type,
    $supports_webp ? 'supports-webp' : 'no-webp',
    $supports_avif ? 'supports-avif' : 'no-avif'
];

// Optimisation des ressources selon le type d'appareil
$resource_strategy = $is_mobile ? 'mobile' : 'desktop';

if (!defined('BASE_URL')) define('BASE_URL', '/congoafrique/');
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($meta_keywords); ?>">
    <meta name="theme-color" content="#009d3d">
    <meta name="google-site-verification" content="C30QZ-FMbBWfzRq3i5oGmycg1IvL9BNW1b5T7-xw8S4" />
    <link rel="canonical" href="<?php echo $canonical_url; ?>">
    
    <!-- Préférences mode sombre/clair avec détection améliorée -->
    <script>
    (function() {
        document.documentElement.classList.remove('no-js');
        document.documentElement.classList.add('js');
        
        // Détection améliorée du mode sombre
        const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
        const savedTheme = localStorage.getItem('theme');
        const systemTheme = darkModeQuery.matches ? 'dark' : 'light';
        
        // Appliquer le thème en tenant compte des préférences système
        const theme = savedTheme || systemTheme;
        document.documentElement.setAttribute('data-theme', theme);
        
        // Écouter les changements de préférence système
        darkModeQuery.addEventListener('change', (e) => {
            if (!localStorage.getItem('theme')) {
                document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light');
            }
        });
    })();
    </script>
    
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>Congo-Afrique</title>
    
    <!-- Favicon et icônes d'application avec versions multiples -->
    <link rel="icon" type="image/png" href="<?php echo $base_path; ?>assets/images/favicon.png">
    <link rel="icon" type="image/svg+xml" href="<?php echo $base_path; ?>assets/images/favicon.svg">
    <link rel="apple-touch-icon" href="<?php echo $base_path; ?>assets/images/apple-touch-icon.png">
    <link rel="manifest" href="<?php echo $base_path; ?>manifest.json">
    
    <!-- Préchargement optimisé des ressources critiques -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="preload" href="<?php echo $base_path; ?>assets/fonts/MainFont.woff2" as="font" type="font/woff2" crossorigin>
    
    <!-- Meta tags pour les réseaux sociaux avec images dynamiques -->
    <meta property="og:title" content="<?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>Congo-Afrique">
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <meta property="og:image" content="<?php echo $og_image; ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo $canonical_url; ?>">
    <meta property="og:locale" content="<?php echo $current_lang; ?>">
    <meta property="og:site_name" content="Congo-Afrique">
    
    <!-- Token FlexPay -->
    <!-- Suppression de la balise méta qui expose le token FlexPay -->
    
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo isset($pageTitle) ? $pageTitle . ' | ' : ''; ?>Congo-Afrique">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($meta_description); ?>">
    <meta name="twitter:image" content="<?php echo $og_image; ?>">
    <meta name="twitter:site" content="@congoafrique">
    
    <!-- Balises d'indexation académique -->
    <?php if (isset($scholarMetaTags)): ?>
    <?php echo $scholarMetaTags; ?>
    <?php endif; ?>
    
    <!-- Chargement optimisé des CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- CSS avec chargement conditionnel -->
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/header.css" media="all">
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/custom-bootstrap.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/main.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/style.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/print.css" media="print">
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/loader.css">
    
    <!-- Détection de connexion hors ligne améliorée -->
    <script>
    (function() {
        const updateOnlineStatus = () => {
            // Vérifier que document.body existe avant d'accéder à classList
            if (!document.body) {
                return;
            }
            
            const isOnline = navigator.onLine;
            document.body.classList.toggle('offline-mode', !isOnline);
            
            if (!isOnline) {
                const offlineToast = document.getElementById('offline-toast') || createOfflineToast();
                if (offlineToast) {
                    offlineToast.classList.add('show');
                    setTimeout(() => {
                        if (offlineToast) {
                            offlineToast.classList.remove('show');
                        }
                    }, 3000);
                }
            }
        };
        
        const createOfflineToast = () => {
            if (!document.body) {
                return null;
            }
            
            const toast = document.createElement('div');
            toast.id = 'offline-toast';
            toast.className = 'ca-toast';
            toast.innerHTML = '<i class="bi bi-wifi-off"></i> Mode hors connexion activé';
            document.body.appendChild(toast);
            return toast;
        };
        
        // Attendre que le DOM soit chargé avant d'exécuter
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                window.addEventListener('online', updateOnlineStatus);
                window.addEventListener('offline', updateOnlineStatus);
                updateOnlineStatus();
            });
        } else {
            window.addEventListener('online', updateOnlineStatus);
            window.addEventListener('offline', updateOnlineStatus);
            updateOnlineStatus();
        }
    })();
    </script>
    
    <!-- Préchargement intelligent des ressources -->
    <?php 
    // Vérifier si les fichiers de polices existent avant de les preload
    $mainFontExists = file_exists(__DIR__ . '/../assets/fonts/MainFont.woff2');
    $headingFontExists = file_exists(__DIR__ . '/../assets/fonts/HeadingFont.woff2');
    ?>
    <?php if ($resource_strategy === 'mobile'): ?>
    <!-- Preload logo seulement si utilisé immédiatement -->
    <?php if (isset($_GET['mobile']) || (isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/Mobile|Android|iPhone/i', $_SERVER['HTTP_USER_AGENT']))): ?>
    <link rel="preload" href="<?php echo $base_path; ?>assets/images/logo-mobile.webp" as="image" type="image/webp">
    <?php endif; ?>
    <?php if ($mainFontExists): ?>
    <link rel="preload" href="<?php echo $base_path; ?>assets/fonts/MainFont.woff2" as="font" type="font/woff2" crossorigin>
    <?php endif; ?>
    <?php else: ?>
    <!-- Preload logo seulement si utilisé immédiatement -->
    <link rel="preload" href="<?php echo $base_path; ?>assets/images/logo.webp" as="image" type="image/webp" fetchpriority="high">
    <?php if ($mainFontExists): ?>
    <link rel="preload" href="<?php echo $base_path; ?>assets/fonts/MainFont.woff2" as="font" type="font/woff2" crossorigin>
    <?php endif; ?>
    <?php if ($headingFontExists): ?>
    <link rel="preload" href="<?php echo $base_path; ?>assets/fonts/HeadingFont.woff2" as="font" type="font/woff2" crossorigin>
    <?php endif; ?>
    <?php endif; ?>
    
    <!-- Chargement conditionnel des polices -->
    <script>
    (function() {
        // Détection des polices système
        const systemFonts = [
            '-apple-system',
            'BlinkMacSystemFont',
            'Segoe UI',
            'Roboto',
            'Oxygen',
            'Ubuntu',
            'Cantarell',
            'Open Sans',
            'Helvetica Neue',
            'sans-serif'
        ];
        
        // Vérification si les polices personnalisées sont nécessaires
        const customFonts = [
            {name: 'MainFont', path: '<?php echo $base_path; ?>assets/fonts/MainFont.woff2'},
            {name: 'HeadingFont', path: '<?php echo $base_path; ?>assets/fonts/HeadingFont.woff2'}
        ];
        
        // Chargement intelligent des polices
        customFonts.forEach(font => {
            const fontFace = new FontFace(font.name, `url('${font.path}') format('woff2')`);
            fontFace.load().then(loadedFont => {
                document.fonts.add(loadedFont);
                document.documentElement.classList.add(`font-${font.name.toLowerCase()}-loaded`);
            }).catch(error => {
                console.warn(`Font ${font.name} failed to load:`, error);
                document.documentElement.classList.add(`font-${font.name.toLowerCase()}-failed`);
            });
        });
    })();
    </script>
    
    <!-- Optimisation des images -->
    <script>
    (function() {
        // Détection du format d'image optimal
        const supportsWebP = document.documentElement.classList.contains('supports-webp');
        const supportsAvif = document.documentElement.classList.contains('supports-avif');
        
        // Fonction pour optimiser les images
        function optimizeImages() {
            document.querySelectorAll('img[data-src]').forEach(img => {
                const src = img.getAttribute('data-src');
                if (supportsAvif) {
                    img.src = src.replace(/\.(jpg|png)$/, '.avif');
                } else if (supportsWebP) {
                    img.src = src.replace(/\.(jpg|png)$/, '.webp');
                } else {
                    img.src = src;
                }
            });
        }
        
        // Observer pour le chargement différé des images
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.hasAttribute('data-src')) {
                        const src = img.getAttribute('data-src');
                        if (supportsAvif) {
                            img.src = src.replace(/\.(jpg|png)$/, '.avif');
                        } else if (supportsWebP) {
                            img.src = src.replace(/\.(jpg|png)$/, '.webp');
                        } else {
                            img.src = src;
                        }
                        img.onload = () => {
                            img.removeAttribute('data-src');
                            img.classList.add('loaded');
                        };
                        observer.unobserve(img);
                    }
                }
            });
        }, {
            rootMargin: '50px 0px',
            threshold: 0.1
        });
        
        // Initialisation au chargement de la page
        window.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        });
    })();
    </script>
    
    <!-- Tracker de performance -->
    <script>
    // Vérifier si le tracker de performance est déjà chargé
    window.CA_PERFORMANCE_TRACKING = window.CA_PERFORMANCE_TRACKING || {
        enabled: true,
        scriptLoaded: false
    };
    
    // Ne charger le script que si le suivi est activé et non déjà chargé
    if (window.CA_PERFORMANCE_TRACKING.enabled && !window.CA_PERFORMANCE_TRACKING.scriptLoaded) {
        window.CA_PERFORMANCE_TRACKING.scriptLoaded = true;
        
        // Créer l'élément script et le charger
        const script = document.createElement('script');
        script.src = '<?php echo $base_path; ?>js/performance-tracker.js';
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);
    }
    </script>
    
    <!-- Styles conditionnels -->
    <style>
    /* Styles de base */
    :root {
        --font-main: <?php echo $is_mobile ? 'system-ui' : 'MainFont, system-ui'; ?>;
        --font-heading: <?php echo $is_mobile ? 'system-ui' : 'HeadingFont, system-ui'; ?>;
    }
    
    /* Styles pour le dropdown du profil */
    .profile-img-container {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    
    .ca-profile-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        padding-bottom: 20px;
    }
    
    .profile-dropdown-indicator {
        position: absolute;
        bottom: 0;
        font-size: 14px;
        color: #ffffff;
        background-color: var(--primary-color, #009d3d);
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.3s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        z-index: 2;
    }
    
    .ca-profile-btn:hover .profile-dropdown-indicator {
        transform: translateY(3px);
        background-color: var(--primary-dark, #008033);
    }
    
    /* Animation de rebond pour attirer l'attention */
    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(3px); }
    }
    
    .profile-dropdown-indicator {
        animation: bounce 2s ease infinite;
    }
    
    .ca-profile-btn:hover .profile-dropdown-indicator {
        animation: none;
        transform: translateY(3px);
    }
    
    /* Assurer que le dropdown est toujours accessible */
    .ca-profile-dropdown {
        position: relative;
    }
    
    .ca-profile-btn:focus + .ca-dropdown-menu,
    .ca-dropdown-menu:hover {
        display: block;
    }
    
    .ca-dropdown-header {
        padding-bottom: 16px;
        margin-bottom: 16px;
        border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    }
    
    .ca-profile-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .ca-user-name {
        font-weight: 600;
        color: var(--text-color, #333);
    }
    
    .ca-account-label {
        font-size: 0.875rem;
        color: var(--text-muted, #666);
    }
    
    .ca-dropdown-content {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    
    .ca-dropdown-content a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        color: var(--text-color, #333);
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .ca-dropdown-content a:hover {
        background: rgba(0, 0, 0, 0.05);
    }
    
    .ca-dropdown-content a i {
        font-size: 1.25rem;
        color: var(--primary-color, #009d3d);
    }
    
    .ca-dropdown-footer {
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid rgba(0, 0, 0, 0.1);
    }
    
    .ca-theme-toggle {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 12px;
        background: transparent;
        border: none;
        border-radius: 8px;
        color: var(--text-color, #333);
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .ca-theme-toggle:hover {
        background: rgba(0, 0, 0, 0.05);
    }
    
    .ca-theme-toggle i {
        font-size: 1.25rem;
        color: var(--primary-color, #009d3d);
    }
    
    /* Optimisations pour les appareils mobiles */
    @media (max-width: 768px) {
        .is-mobile .ca-navbar-menu {
            display: none;
        }
        .is-mobile .ca-menu-toggle {
            display: block;
        }
    }
    
    /* Optimisations pour les connexions lentes */
    .connection-data-saver img {
        content-visibility: auto;
    }
    
    /* Optimisations pour les appareils à faible mémoire */
    .connection-low-memory {
        --animation-duration: 0s;
    }

    /* Styles pour le mode sombre du dropdown */
    [data-theme="dark"] .ca-dropdown-menu {
        background: var(--bg-dark, #1a1a1a);
        border-color: rgba(255, 255, 255, 0.1);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }

    [data-theme="dark"] .ca-dropdown-header {
        border-bottom-color: rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .ca-user-name {
        color: var(--text-light, #ffffff);
    }

    [data-theme="dark"] .ca-account-label {
        color: var(--text-muted-light, #a0a0a0);
    }

    [data-theme="dark"] .ca-dropdown-content a {
        color: var(--text-light, #ffffff);
    }

    [data-theme="dark"] .ca-dropdown-content a:hover {
        background: rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .ca-dropdown-footer {
        border-top-color: rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .ca-theme-toggle {
        color: var(--text-light, #ffffff);
    }

    [data-theme="dark"] .ca-theme-toggle:hover {
        background: rgba(255, 255, 255, 0.1);
    }

    /* Ajustement des icônes en mode sombre */
    [data-theme="dark"] .ca-dropdown-content a i,
    [data-theme="dark"] .ca-theme-toggle i {
        color: var(--primary-light, #00c853);
    }
    </style>
</head>
<body<?php 
    echo ' class="' . implode(' ', array_filter($body_classes)) . '"';
    echo ' data-page="' . htmlspecialchars($page_name) . '"';
    echo ' data-lang="' . htmlspecialchars($current_lang) . '"';
    echo ' data-device="' . ($is_mobile ? 'mobile' : ($is_tablet ? 'tablet' : 'desktop')) . '"';
    echo ' data-connection="' . $connection_type . '"';
    
    if ($user_logged_in) {
        echo ' data-user-logged-in="true"';
        echo ' data-user-role="' . htmlspecialchars($user_role) . '"';
        
        if ($user_name) {
            echo ' data-user-name="' . htmlspecialchars($user_name) . '"';
        }
    }
?>>
    <!-- Indicateur de progression de défilement -->
    <div class="ca-progress-bar" aria-hidden="true"></div>
    
    <!-- NOUVEAU HEADER CONGO-AFRIQUE -->
    <div class="ca-header-wrapper" role="banner">
        <!-- Barre supérieure -->
        <div class="ca-topbar">
            <div class="container">
                <div class="ca-topbar-content">
                    <div class="ca-topbar-news" role="status" aria-live="polite">
                        <i class="bi bi-megaphone" aria-hidden="true"></i> 
                        <span class="ticker-text">Revue Congo-Afrique : Indexé dans DOAJ, Google Scholar, ResearchGate, Academia.edu</span>
                    </div>
                    <div class="ca-topbar-contact">
                        <div class="ca-social-icons" aria-label="Réseaux sociaux">
                            <?php foreach ($site_links['social'] as $social): ?>
                                <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" rel="noopener" 
                                   title="<?php echo htmlspecialchars($social['title']); ?>"
                                   aria-label="<?php echo htmlspecialchars($social['title']); ?>">
                                    <i class="bi <?php echo htmlspecialchars($social['icon']); ?>" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="ca-contact-info">
                            <?php 
                            $contact_email = 'contact@congoafrique.cd';
                            $contact_phone = '+243 82 289 39 92';
                            
                            // Utiliser les valeurs du tableau $site_links si elles existent
                            if (isset($site_links) && isset($site_links['contact_info'])) {
                                if (isset($site_links['contact_info']['email'])) {
                                    $contact_email = $site_links['contact_info']['email'];
                                }
                                if (isset($site_links['contact_info']['phone']) && isset($site_links['contact_info']['phone']['secretariat'])) {
                                    $contact_phone = $site_links['contact_info']['phone']['secretariat'];
                                }
                            }
                            ?>
                            <a href="mailto:<?php echo htmlspecialchars($contact_email); ?>" aria-label="Envoyer un email">
                                <i class="bi bi-envelope" aria-hidden="true"></i> <span class="contact-text"><?php echo htmlspecialchars($contact_email); ?></span>
                            </a>
                            <a href="tel:<?php echo htmlspecialchars(str_replace(' ', '', $contact_phone)); ?>" aria-label="Appeler le secrétariat">
                                <i class="bi bi-phone" aria-hidden="true"></i> <span class="contact-text"><?php echo htmlspecialchars($contact_phone); ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation principale -->
        <div class="ca-navbar">
            <div class="container">
                <div class="ca-navbar-content">
                    <div class="ca-logo">
                        <a href="<?php echo $base_path; ?>" aria-label="Accueil Congo-Afrique">
                            <img src="<?php echo $base_path; ?>assets/images/Logo-officiel-blanc.png" alt="Logo Congo-Afrique" width="150" height="50">
                        </a>
                    </div>
                    
                    <button class="ca-menu-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="ca-navbar-menu">
                        <i class="bi bi-list" aria-hidden="true"></i>
                        <span class="visually-hidden">Menu</span>
                    </button>
                    
                    <div class="ca-navbar-menu" id="ca-navbar-menu">
                        <nav aria-label="Navigation principale">
                            <ul class="ca-nav-links">
                                <?php foreach ($site_links['menu'] as $menu_item): ?>
                                    <?php $active = ($current_page == str_replace(['pages/', '.php'], '', $menu_item['url'])) ? 'active' : ''; ?>
                                    <li class="ca-nav-item <?php echo $active; ?>">
                                        <a href="<?php echo generateLink($menu_item, BASE_URL); ?>" 
                                           title="<?php echo htmlspecialchars($menu_item['title']); ?>"
                                           <?php echo $active ? 'aria-current="page"' : ''; ?>
                                           data-navtip="<?php echo htmlspecialchars($menu_item['title']); ?>">
                                            <i class="bi <?php echo htmlspecialchars($menu_item['icon']); ?>" aria-hidden="true"></i>
                                            <span><?php echo htmlspecialchars($menu_item['title']); ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                            </ul>
                        </nav>
                        
                        <div class="ca-navbar-tools">
                            <div class="ca-search" style="position: relative;">
                                <form action="<?php echo generateLink($site_links['utils']['search'], BASE_URL); ?>" method="GET" role="search">
                                    <label for="search-input" class="visually-hidden">Rechercher</label>
                                    <input type="search" name="q" id="search-input" placeholder="Rechercher..." aria-label="Rechercher" autocomplete="off">
                                    <button type="submit" aria-label="Lancer la recherche">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <span class="visually-hidden">Rechercher</span>
                                    </button>
                                    <!-- Dropdown d'autocomplétion -->
                                    <div id="header-autocomplete-dropdown" class="autocomplete-dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #dee2e6; border-top: none; border-radius: 0 0 0.375rem 0.375rem; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); z-index: 1000; max-height: 400px; overflow-y: auto; margin-top: -1px;"></div>
                                </form>
                            </div>
                            
                            <div class="ca-actions" role="navigation" aria-label="Actions utilisateur">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <!-- Utilisateur connecté -->
                                    <a href="<?php echo generateLink('/membre/abonnement', BASE_URL); ?>" class="ca-btn ca-btn-primary" title="Abonnement" aria-label="Gérer mon abonnement">
                                        <i class="bi bi-cart-fill" aria-hidden="true"></i>
                                        <span class="btn-tooltip">Abonnement</span>
                                    </a>
                                    <a href="<?php echo generateLink($site_links['utils']['newsletter'], BASE_URL); ?>" class="ca-btn ca-btn-outline" 
                                       title="<?php echo $site_links['utils']['newsletter']['title']; ?>"
                                       aria-label="<?php echo $site_links['utils']['newsletter']['title']; ?>">
                                        <i class="bi <?php echo $site_links['utils']['newsletter']['icon']; ?>" aria-hidden="true"></i>
                                        <span class="btn-tooltip"><?php echo $site_links['utils']['newsletter']['title']; ?></span>
                                    </a>
                                    
                                    <div class="ca-profile-dropdown">
                                        <button class="ca-profile-btn" aria-expanded="false" aria-label="Menu utilisateur" aria-haspopup="menu">
                                            <?php 
                                            $profile_image = '';
                                            if (isset($_SESSION['user_id'])) {
                                                // Récupérer l'image depuis la base de données
                                                require_once __DIR__ . '/../config/database.php';
                                                
                                                // Vérifier que $pdo est défini
                                                if (isset($pdo)) {
                                                    try {
                                                        $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
                                                        $stmt->execute([$_SESSION['user_id']]);
                                                        $user_profile = $stmt->fetch(PDO::FETCH_ASSOC);
                                                        
                                                        if ($user_profile && !empty($user_profile['profile_image'])) {
                                                            $profile_path = __DIR__ . '/../uploads/profiles/' . $user_profile['profile_image'];
                                                            if (file_exists($profile_path)) {
                                                                $profile_image = BASE_URL . 'uploads/profiles/' . $user_profile['profile_image'];
                                                            }
                                                        }
                                                    } catch(Exception $e) {
                                                        error_log("Erreur lors de la récupération de l'image de profil : " . $e->getMessage());
                                                    }
                                                }
                                            }
                                            $username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 
                                                (isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Utilisateur');
                                            if (!empty($profile_image)): ?>
                                                <div class="profile-img-container">
                                                    <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="Photo de profil de <?php echo $username; ?>" width="40" height="40">
                                                </div>
                                                <i class="bi bi-chevron-down profile-dropdown-indicator"></i>
                                            <?php else: ?>
                                                <div class="profile-img-container">
                                                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                                                </div>
                                                <i class="bi bi-chevron-down profile-dropdown-indicator"></i>
                                            <?php endif; ?>
                                            <span class="btn-tooltip">Mon profil</span>
                                        </button>
                                        <div class="ca-dropdown-menu" role="menu">
                                            <div class="ca-dropdown-header">
                                                <div class="ca-profile-info">
                                                    <?php if (!empty($profile_image)): ?>
                                                        <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="Photo de profil" width="40" height="40">
                                                    <?php else: ?>
                                                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="ca-user-name"><?php echo $username; ?></div>
                                                        <div class="ca-account-label">Mon compte</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="ca-dropdown-content">
                                                <?php foreach ($site_links['member'] as $member_link): ?>
                                                    <a href="<?php 
                                                        echo (substr($member_link['url'], 0, 1) === '/') 
                                                            ? htmlspecialchars($member_link['url']) 
                                                            : BASE_URL . htmlspecialchars($member_link['url']); 
                                                    ?>" role="menuitem">
                                                        <i class="bi <?php echo $member_link['icon']; ?>" aria-hidden="true"></i>
                                                        <span><?php echo $member_link['title']; ?></span>
                                                    </a>
                                                <?php endforeach; ?>
                                                <!-- Lien direct vers Mes achats -->
                                                <a href="/membre/mes-achats" role="menuitem">
                                                    <i class="bi bi-cart-check" aria-hidden="true"></i>
                                                    <span>Mes achats</span>
                                                </a>
                                                <?php if (isset($user_role) && ($user_role === 'admin' || $user_role === 'administrator')): ?>
                                                    <?php if (isset($site_links['admin']) && is_array($site_links['admin'])): ?>
                                                        <div class="ca-dropdown-divider" style="border-top: 1px solid rgba(0,0,0,0.1); margin: 8px 0;"></div>
                                                        <?php foreach ($site_links['admin'] as $admin_link): ?>
                                                            <a href="<?php 
                                                                echo (substr($admin_link['url'], 0, 1) === '/') 
                                                                    ? htmlspecialchars($admin_link['url']) 
                                                                    : BASE_URL . htmlspecialchars($admin_link['url']); 
                                                            ?>" role="menuitem" style="color: #d32f2f;">
                                                                <i class="bi <?php echo $admin_link['icon']; ?>" aria-hidden="true"></i>
                                                                <span><?php echo $admin_link['title']; ?></span>
                                                            </a>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ca-dropdown-footer">
                                                <button id="theme-toggle" class="ca-theme-toggle" aria-label="Changer de thème">
                                                    <i class="bi bi-sun-fill" aria-hidden="true" id="theme-icon-light"></i>
                                                    <i class="bi bi-moon-fill" aria-hidden="true" id="theme-icon-dark"></i>
                                                    <span>Changer de thème</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- Utilisateur non connecté -->
                                    <a href="<?php echo generateLink('/membre/abonnement', BASE_URL); ?>" class="ca-btn ca-btn-primary" title="Abonnement" aria-label="S'abonner">
                                        <i class="bi bi-cart-fill" aria-hidden="true"></i>
                                        <span class="btn-tooltip">Abonnement</span>
                                    </a>
                                    <a href="<?php echo generateLink($site_links['utils']['newsletter'], BASE_URL); ?>" class="ca-btn ca-btn-outline" 
                                       title="<?php echo $site_links['utils']['newsletter']['title']; ?>"
                                       aria-label="<?php echo $site_links['utils']['newsletter']['title']; ?>">
                                        <i class="bi <?php echo $site_links['utils']['newsletter']['icon']; ?>" aria-hidden="true"></i>
                                        <span class="btn-tooltip"><?php echo $site_links['utils']['newsletter']['title']; ?></span>
                                    </a>
                                    <a href="<?php echo generateLink('/membre/connexion', BASE_URL); ?>" class="ca-btn ca-btn-success" 
                                       title="<?php echo $site_links['auth']['login']['title']; ?>"
                                       aria-label="<?php echo $site_links['auth']['login']['title']; ?>">
                                        <i class="bi <?php echo $site_links['auth']['login']['icon']; ?>" aria-hidden="true"></i>
                                        <span class="btn-tooltip"><?php echo $site_links['auth']['login']['title']; ?></span>
                                    </a>
                                    <a href="<?php echo generateLink('/membre/inscription', BASE_URL); ?>" class="ca-btn ca-btn-info" 
                                       title="<?php echo $site_links['auth']['register']['title']; ?>"
                                       aria-label="<?php echo $site_links['auth']['register']['title']; ?>">
                                        <i class="bi <?php echo $site_links['auth']['register']['icon']; ?>" aria-hidden="true"></i>
                                        <span class="btn-tooltip"><?php echo $site_links['auth']['register']['title']; ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Conteneur pour les annonces dynamiques du site -->
    <div class="ca-announcements" id="site-announcements" aria-live="polite" aria-atomic="true"></div>
    
    <!-- Le reste du contenu sera ici -->

    <!-- Scripts en bas de page avec attributs defer/async pour optimiser le chargement -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous" defer></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
    <script src="<?php echo $base_path; ?>js/header.js" defer></script>
    <script src="<?php echo $base_path; ?>assets/js/main.js" defer></script>
    
    <!-- Script pour les fonctionnalités avancées -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialisation de la barre de progression
        const progressBar = document.querySelector('.ca-progress-bar');
        if (progressBar) {
            window.addEventListener('scroll', function() {
                const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
                const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
                const scrolled = (winScroll / height) * 100;
                progressBar.style.width = scrolled + '%';
            });
        }
        
        // Changement de thème
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', function() {
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                
                document.documentElement.setAttribute('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                
                // Animation de transition
                document.documentElement.classList.add('theme-transition');
                setTimeout(() => {
                    document.documentElement.classList.remove('theme-transition');
                }, 500);
            });
        }
        
        // Préchargement des pages au survol
        const links = document.querySelectorAll('a[href^="' + window.location.origin + '"], a[href^="/"], a[href^="./"], a[href^="../"]');
        
        links.forEach(link => {
            let timer;
            const preloadDelay = 100; // ms
            
            link.addEventListener('mouseenter', () => {
                timer = setTimeout(() => {
                    const href = link.href;
                    
                    // Vérifier si le lien est valide et n'est pas déjà préchargé
                    if (href && !link.dataset.preloaded && !href.includes('#') && href !== window.location.href) {
                        const preloadLink = document.createElement('link');
                        preloadLink.rel = 'preload';
                        preloadLink.href = href;
                        preloadLink.as = 'document';
                        document.head.appendChild(preloadLink);
                        
                        link.dataset.preloaded = 'true';
                    }
                }, preloadDelay);
            });
            
            link.addEventListener('mouseleave', () => {
                clearTimeout(timer);
            });
        });
    });
    </script>
    
    <!-- Script de performance -->
    <script>
    (function() {
        // Ne pas exécuter si le script principal de performance est déjà chargé
        if (window.CA_PERFORMANCE_TRACKING && window.CA_PERFORMANCE_TRACKING.scriptLoaded) {
            return;
        }
        
        // Indiquer que nous utilisons la version intégrée
        window.CA_PERFORMANCE_TRACKING = window.CA_PERFORMANCE_TRACKING || {
            enabled: true,
            scriptLoaded: true,
            isInline: true
        };
        
        // Mesure des performances
        const perfData = {
            navigationStart: performance.timing.navigationStart,
            loadEventEnd: performance.timing.loadEventEnd,
            firstPaint: performance.getEntriesByName('first-paint')[0]?.startTime,
            firstContentfulPaint: performance.getEntriesByName('first-contentful-paint')[0]?.startTime
        };
        
        // Envoi des données de performance
        if (navigator.sendBeacon) {
            const data = new FormData();
            data.append('perf_data', JSON.stringify(perfData));
            navigator.sendBeacon('/api/performance.php', data);
        }
        
        // Optimisation du scroll
        let lastScrollTop = 0;
        let ticking = false;
        
        window.addEventListener('scroll', function() {
            lastScrollTop = window.pageYOffset;
            
            if (!ticking) {
                window.requestAnimationFrame(function() {
                    // Mettre à jour la barre de progression
                    const progressBar = document.querySelector('.ca-progress-bar');
                    if (progressBar) {
                        const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
                        const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
                        const scrolled = (winScroll / height) * 100;
                        progressBar.style.width = scrolled + '%';
                    }
                    
                    ticking = false;
                });
                
                ticking = true;
            }
        });
        
        // Préchargement intelligent des pages
        const preloadLinks = new Set();
        
        document.addEventListener('mouseover', function(e) {
            const link = e.target.closest('a');
            if (link && link.href && !preloadLinks.has(link.href)) {
                const preloadLink = document.createElement('link');
                preloadLink.rel = 'prefetch';
                preloadLink.href = link.href;
                document.head.appendChild(preloadLink);
                preloadLinks.add(link.href);
            }
        });
    })();
    
    // Autocomplétion Google-like pour la barre de recherche du header
    (function() {
        const searchInput = document.getElementById('search-input');
        const autocompleteDropdown = document.getElementById('header-autocomplete-dropdown');
        
        if (!searchInput || !autocompleteDropdown) return;
        
        let autocompleteTimeout;
        let selectedIndex = -1;
        
        function loadSuggestions(query) {
            if (query.length < 2) {
                autocompleteDropdown.style.display = 'none';
                return;
            }
            
            fetch(`/api/search_autocomplete.php?q=${encodeURIComponent(query)}&limit=8`)
                .then(response => response.json())
                .then(data => {
                    if (data.suggestions && data.suggestions.length > 0) {
                        displaySuggestions(data.suggestions);
                    } else {
                        autocompleteDropdown.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Erreur autocomplétion:', error);
                    autocompleteDropdown.style.display = 'none';
                });
        }
        
        function displaySuggestions(suggestions) {
            autocompleteDropdown.innerHTML = '';
            selectedIndex = -1;
            
            suggestions.forEach((suggestion, index) => {
                const item = document.createElement('div');
                item.className = 'autocomplete-item';
                item.style.cssText = 'padding: 12px 16px; cursor: pointer; border-bottom: 1px solid #f0f0f0; display: flex; align-items: center; gap: 12px; transition: background-color 0.2s;';
                
                let html = `<i class="bi ${suggestion.icon}" style="font-size: 1.2rem; color: #6c757d; width: 24px; text-align: center;"></i>`;
                html += '<div style="flex: 1;">';
                html += `<strong style="color: #212529;">${escapeHtml(suggestion.text)}</strong>`;
                html += `<div style="font-size: 0.85rem; color: #6c757d;">${getTypeLabel(suggestion.type)}</div>`;
                html += '</div>';
                
                if (suggestion.count) {
                    html += `<span style="font-size: 0.85rem; color: #009d3d; font-weight: 600;">${suggestion.count} article${suggestion.count > 1 ? 's' : ''}</span>`;
                }
                
                item.innerHTML = html;
                
                item.addEventListener('click', function() {
                    if (suggestion.url) {
                        window.location.href = suggestion.url;
                    }
                });
                
                item.addEventListener('mouseenter', function() {
                    document.querySelectorAll('#header-autocomplete-dropdown .autocomplete-item').forEach(el => {
                        el.style.backgroundColor = '';
                    });
                    this.style.backgroundColor = '#f8f9fa';
                    selectedIndex = index;
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                });
                
                autocompleteDropdown.appendChild(item);
            });
            
            autocompleteDropdown.style.display = 'block';
        }
        
        function getTypeLabel(type) {
            const labels = {
                'article': 'Article',
                'author': 'Auteur',
                'category': 'Catégorie',
                'keyword': 'Mot-clé'
            };
            return labels[type] || type;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        searchInput.addEventListener('input', function() {
            clearTimeout(autocompleteTimeout);
            const query = this.value.trim();
            
            autocompleteTimeout = setTimeout(() => {
                loadSuggestions(query);
            }, 300);
        });
        
        searchInput.addEventListener('keydown', function(e) {
            const items = autocompleteDropdown.querySelectorAll('.autocomplete-item');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = Math.min(selectedIndex + 1, items.length - 1);
                items.forEach((item, index) => {
                    item.style.backgroundColor = index === selectedIndex ? '#f8f9fa' : '';
                });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = Math.max(selectedIndex - 1, -1);
                items.forEach((item, index) => {
                    item.style.backgroundColor = index === selectedIndex ? '#f8f9fa' : '';
                });
            } else if (e.key === 'Enter' && selectedIndex >= 0 && items[selectedIndex]) {
                e.preventDefault();
                items[selectedIndex].click();
            } else if (e.key === 'Escape') {
                autocompleteDropdown.style.display = 'none';
                selectedIndex = -1;
            }
        });
        
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !autocompleteDropdown.contains(e.target)) {
                autocompleteDropdown.style.display = 'none';
            }
        });
    })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="<?php echo $base_path; ?>assets/js/flexpay.js" defer></script>
</body>
</html>

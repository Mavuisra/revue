<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Définir le chemin de base s'il n'est pas déjà défini
if (!defined('BASE_PATH')) {
    // Utiliser __FILE__ pour obtenir le chemin absolu du fichier actuel
    $current_file = __FILE__;
    // admin/includes/header.php -> admin/includes -> admin -> racine
    $base_path = dirname(dirname(dirname($current_file)));
    define('BASE_PATH', $base_path);
}

// Inclure les fichiers de configuration
// Utiliser des chemins absolus pour éviter les problèmes d'inclusion
// Utiliser __FILE__ pour garantir un chemin absolu correct
$current_file = __FILE__;
$root_path = dirname(dirname(dirname($current_file)));

// Normaliser le chemin (supprimer les / et \ doubles)
$root_path = realpath($root_path) ?: $root_path;

require_once $root_path . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'constants.php';
require_once $root_path . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

// Inclure config.php seulement s'il n'a pas déjà été inclus
if (!defined('DB_HOST')) {
    require_once $root_path . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
}

// Inclure links.php seulement s'il n'a pas déjà été inclus
if (!function_exists('getBasePath')) {
    require_once $root_path . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'links.php';
}

// Définition de secours pour les constantes manquantes
$baseUrl = defined('BASE_URL') ? BASE_URL : 'https://congoafrique.cd';
if (!defined('ADMIN_CROSSREF_SUBMIT_URL')) {
    define('ADMIN_CROSSREF_SUBMIT_URL', $baseUrl . '/admin/submit_existing_articles_to_crossref.php');
}
if (!defined('ADMIN_CROSSREF_MONITOR_URL')) {
    define('ADMIN_CROSSREF_MONITOR_URL', $baseUrl . '/admin/monitor_crossref_status.php');
}
if (!defined('ADMIN_UPDATE_DATES_URL')) {
    define('ADMIN_UPDATE_DATES_URL', $baseUrl . '/admin/update_dates_dashboard.php');
}

require_once $root_path . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . '/functions.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <style>
        .admin-navbar {
            background: linear-gradient(135deg, #1a237e 0%, #283593 100%);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            border-bottom: 3px solid #3f51b5;
            padding: 0.5rem 0;
        }
        
        .admin-navbar .navbar-brand {
            font-weight: 800;
            font-size: 1.6rem;
            color: #fff !important;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
            letter-spacing: 0.5px;
        }
        
        .admin-navbar .navbar-brand:hover {
            transform: translateY(-1px);
            transition: transform 0.3s ease;
        }
        
        .admin-navbar .navbar-nav {
            gap: 0.25rem;
            align-items: center;
        }
        
        .admin-navbar .nav-link span {
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        /* Espacement entre les sections */
        .admin-navbar .nav-item:not(:last-child) {
            margin-right: 0.25rem;
        }
        
        .admin-navbar .nav-item {
            position: relative;
        }
        
        .admin-navbar .nav-link {
            font-weight: 600;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: rgba(255,255,255,0.9) !important;
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
            margin: 0 0.25rem;
        }
        
        .admin-navbar .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .admin-navbar .nav-link:hover::before {
            left: 100%;
        }
        
        .admin-navbar .nav-link:hover {
            background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.05) 100%);
            border-color: rgba(255,255,255,0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            color: #fff !important;
        }
        
        .admin-navbar .nav-link.active {
            background: linear-gradient(135deg, #3f51b5 0%, #5c6bc0 100%);
            border-color: #7986cb;
            box-shadow: 0 4px 15px rgba(63,81,181,0.4);
            color: #fff !important;
            transform: translateY(-1px);
        }
        
        .admin-navbar .nav-link i {
            font-size: 1.1rem;
            margin-right: 0.5rem;
            transition: transform 0.3s ease;
        }
        
        .admin-navbar .nav-link:hover i {
            transform: scale(1.1);
        }
        
        .admin-navbar .user-info {
            background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.05) 100%);
            padding: 0.75rem 1.25rem;
            border-radius: 25px;
            border: 2px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            font-weight: 600;
            color: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .admin-navbar .btn-outline-light {
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 25px;
            padding: 0.5rem 1.25rem;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .admin-navbar .btn-outline-light:hover {
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 100%);
            border-color: rgba(255,255,255,0.5);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .admin-navbar .dropdown-menu {
            background: linear-gradient(135deg, #1a237e 0%, #283593 100%);
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
            padding: 0.5rem 0;
            margin-top: 0.5rem;
        }
        
        .admin-navbar .dropdown-item {
            color: rgba(255,255,255,0.9);
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 0.25rem 0.5rem;
        }
        
        .admin-navbar .dropdown-item:hover {
            background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.05) 100%);
            color: #fff;
            transform: translateX(5px);
        }
        
        .admin-navbar .dropdown-item.active {
            background: linear-gradient(135deg, #3f51b5 0%, #5c6bc0 100%);
            color: #fff;
        }
        
        .admin-navbar .dropdown-divider {
            border-color: rgba(255,255,255,0.2);
            margin: 0.5rem 0;
        }
        
        .admin-navbar .navbar-toggler {
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            padding: 0.5rem;
        }
        
        .admin-navbar .navbar-toggler:focus {
            box-shadow: 0 0 0 0.2rem rgba(255,255,255,0.25);
        }
        
        /* Animation pour l'ouverture du menu mobile */
        @media (max-width: 991.98px) {
            .admin-navbar .navbar-collapse {
                background: linear-gradient(135deg, rgba(26,35,126,0.95) 0%, rgba(40,53,147,0.95) 100%);
                border-radius: 12px;
                margin-top: 1rem;
                padding: 1rem;
                backdrop-filter: blur(10px);
                border: 2px solid rgba(255,255,255,0.2);
            }
        }
        
        /* Effet de particules subtil */
        .admin-navbar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.05)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.03)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.04)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark admin-navbar">
        <div class="container">
            <a class="navbar-brand" href="/admin/tableau-de-bord">
                <i class="bi bi-shield-lock me-2"></i>
                Administration
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <!-- Section Principale -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>" href="/admin/tableau-de-bord">
                            <i class="bi bi-speedometer2"></i>
                            <span>Tableau de bord</span>
                        </a>
                    </li>
                    
                    <!-- Section Articles -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'manage_articles.php' ? 'active' : ''; ?>" href="/admin/articles">
                            <i class="bi bi-file-text"></i>
                            <span>Articles</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'publish_articles.php' ? 'active' : ''; ?>" href="/admin/publier-article">
                            <i class="bi bi-globe"></i>
                            <span>Publication</span>
                        </a>
                    </li>
                    
                    <!-- Section Analytics -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'purchase_analytics.php' ? 'active' : ''; ?>" href="/admin/purchase_analytics.php">
                            <i class="bi bi-graph-up-arrow"></i>
                            <span>Analytiques</span>
                        </a>
                    </li>
                    
                    <!-- Section Gestion -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo in_array(basename($_SERVER['PHP_SELF']), ['manage_users.php', 'author_detail.php'], true) ? 'active' : ''; ?>" href="/admin/utilisateurs">
                            <i class="bi bi-people"></i>
                            <span>Utilisateurs</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'manage_comments.php' ? 'active' : ''; ?>" href="/admin/commentaires">
                            <i class="bi bi-chat-dots"></i>
                            <span>Commentaires</span>
                        </a>
                    </li>
                    
                    <!-- Section Crossref -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo in_array(basename($_SERVER['PHP_SELF']), ['submit_existing_articles_to_crossref.php', 'monitor_crossref_status.php']) ? 'active' : ''; ?>" href="#" id="crossrefDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-cloud-upload"></i>
                            <span>Crossref</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="crossrefDropdown">
                            <li>
                                <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) === 'submit_existing_articles_to_crossref.php' ? 'active' : ''; ?>" href="<?php echo ADMIN_CROSSREF_SUBMIT_URL; ?>">
                                    <i class="bi bi-upload me-2"></i>
                                    Soumettre articles
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?php echo basename($_SERVER['PHP_SELF']) === 'monitor_crossref_status.php' ? 'active' : ''; ?>" href="<?php echo ADMIN_CROSSREF_MONITOR_URL; ?>">
                                    <i class="bi bi-graph-up me-2"></i>
                                    Surveillance
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="README_Crossref.md" target="_blank">
                                    <i class="bi bi-book me-2"></i>
                                    Documentation
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <!-- Section Outils -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'update_dates_dashboard.php' ? 'active' : ''; ?>" href="<?php echo ADMIN_UPDATE_DATES_URL; ?>">
                            <i class="bi bi-calendar-check"></i>
                            <span>Dates</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>" href="/admin/parametres">
                            <i class="bi bi-gear"></i>
                            <span>Paramètres</span>
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center">
                    <div class="user-info me-3">
                        <i class="bi bi-person-circle me-2"></i>
                        <?php echo htmlspecialchars($_SESSION['admin']['name'] ?? $_SESSION['admin']['username'] ?? 'Administrateur'); ?>
                    </div>
                    <a href="/admin/deconnexion" class="btn btn-outline-light">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </nav>
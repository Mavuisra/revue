<?php
// Inclure les fichiers nécessaires
require_once '../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Récupérer le code d'erreur
$error_code = isset($_GET['code']) ? intval($_GET['code']) : 404;

// Définir les titres et messages selon le code d'erreur
$error_titles = [
    400 => 'Mauvaise requête',
    401 => 'Non autorisé',
    403 => 'Accès interdit',
    404 => 'Page non trouvée',
    500 => 'Erreur serveur'
];

$error_messages = [
    400 => 'La syntaxe de la requête est incorrecte.',
    401 => 'Vous devez vous authentifier pour accéder à cette ressource.',
    403 => 'Vous n\'avez pas l\'autorisation d\'accéder à cette ressource.',
    404 => 'La page que vous recherchez n\'existe pas ou a été déplacée.',
    500 => 'Le serveur a rencontré une erreur interne. Veuillez réessayer plus tard.'
];

// Définir les titres et descriptions par défaut en cas de code inconnu
$error_title = isset($error_titles[$error_code]) ? $error_titles[$error_code] : 'Erreur';
$error_message = isset($error_messages[$error_code]) ? $error_messages[$error_code] : 'Une erreur inattendue s\'est produite.';

// Définir l'en-tête HTTP approprié
http_response_code($error_code);

// Définir la couleur principale et l'icône en fonction du code d'erreur
$error_colors = [
    400 => '#f39c12', // Orange pour les erreurs de requête
    401 => '#3498db', // Bleu pour les erreurs d'authentification
    403 => '#e74c3c', // Rouge pour les erreurs d'autorisation
    404 => '#009d3d', // Vert (couleur principale du site) pour les pages non trouvées
    500 => '#9b59b6'  // Violet pour les erreurs serveur
];

$error_icons = [
    400 => 'bi-exclamation-triangle',
    401 => 'bi-shield-lock',
    403 => 'bi-x-octagon',
    404 => 'bi-map',
    500 => 'bi-gear-wide-connected'
];

$error_color = isset($error_colors[$error_code]) ? $error_colors[$error_code] : '#009d3d';
$error_icon = isset($error_icons[$error_code]) ? $error_icons[$error_code] : 'bi-exclamation-circle';

// Inclure l'en-tête
$pageTitle = "Erreur $error_code - $error_title";
include '../includes/header.php';
?>

<!-- Styles spécifiques à la page d'erreur -->
<style>
    /* Conteneur principal centré */
    .error-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 80vh;
        padding: 3rem 1rem;
    }
    
    .error-page {
        position: relative;
        min-height: 60vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 3rem 2rem;
        overflow: hidden;
        background-color: #f9f9f9;
        border-radius: 1rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        width: 100%;
        max-width: 800px;
    }
    
    .error-bg {
        position: absolute;
        top: 0;
        right: 0;
        width: 40%;
        height: 100%;
        background-image: url('../assets/images/pattern.svg');
        background-repeat: no-repeat;
        background-position: center right;
        background-size: contain;
        opacity: 0.05;
        z-index: 1;
    }
    
    .error-code {
        font-size: 8rem;
        font-weight: 900;
        background: linear-gradient(135deg, <?php echo $error_color; ?>, <?php echo $error_color; ?>80);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1;
        margin-bottom: 1rem;
        position: relative;
        z-index: 2;
    }
    
    .error-divider {
        width: 80px;
        height: 5px;
        background: linear-gradient(to right, <?php echo $error_color; ?>, <?php echo $error_color; ?>40);
        margin: 1.5rem auto;
        border-radius: 10px;
    }
    
    .error-icon {
        font-size: 3.5rem;
        color: <?php echo $error_color; ?>;
        margin-bottom: 1rem;
        opacity: 0.9;
    }
    
    .error-title {
        font-size: 2.2rem;
        font-weight: 700;
        color: #333;
        margin-bottom: 1rem;
    }
    
    .error-message {
        font-size: 1.2rem;
        color: #666;
        max-width: 600px;
        margin: 0 auto 2rem;
        line-height: 1.6;
    }
    
    .update-notice {
        background-color: rgba(253, 253, 253, 0.95);
        border-left: 4px solid <?php echo $error_color; ?>;
        padding: 1.5rem;
        margin: 2rem auto;
        border-radius: 0.5rem;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        max-width: 650px;
        position: relative;
        z-index: 2;
    }
    
    .update-notice-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #333;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .btn-ca-primary, 
    .btn-ca-secondary {
        padding: 0.8rem 1.8rem;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    }
    
    .btn-ca-primary {
        background-color: <?php echo $error_color; ?>;
        color: white;
        border: none;
    }
    
    .btn-ca-primary:hover {
        background-color: <?php echo $error_color; ?>dd;
        transform: translateY(-3px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        color: white;
    }
    
    .btn-ca-secondary {
        background-color: #ffffff;
        color: <?php echo $error_color; ?>;
        border: 2px solid <?php echo $error_color; ?>;
    }
    
    .btn-ca-secondary:hover {
        background-color: <?php echo $error_color; ?>10;
        transform: translateY(-3px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.05);
        color: <?php echo $error_color; ?>;
    }
    
    .contact-link {
        color: <?php echo $error_color; ?>;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
    }
    
    .contact-link:hover {
        color: <?php echo $error_color; ?>aa;
        text-decoration: underline;
    }
    
    @media (max-width: 768px) {
        .error-code {
            font-size: 5rem;
        }
        
        .error-title {
            font-size: 1.8rem;
        }
        
        .error-icon {
            font-size: 2.5rem;
        }
        
        .error-bg {
            width: 100%;
            opacity: 0.03;
        }
    }
    
    /* Animation subtile */
    @keyframes float {
        0% {
            transform: translateY(0px);
        }
        50% {
            transform: translateY(-10px);
        }
        100% {
            transform: translateY(0px);
        }
    }
    
    .floating {
        animation: float 4s ease-in-out infinite;
    }
</style>

<div class="error-container">
    <div class="error-page">
        <div class="error-bg"></div>
        
        <div class="text-center" style="position: relative; z-index: 2;">
            <div class="floating">
                <i class="bi <?php echo $error_icon; ?> error-icon"></i>
                <h1 class="error-code"><?php echo $error_code; ?></h1>
            </div>
            
            <div class="error-divider"></div>
            
            <h2 class="error-title"><?php echo $error_title; ?></h2>
            <p class="error-message"><?php echo $error_message; ?></p>
            
            <div class="update-notice">
                <div class="update-notice-title">
                    <i class="bi bi-info-circle-fill" style="color: <?php echo $error_color; ?>;"></i>
                    <span>Mise à jour en cours</span>
                </div>
                <p>Notre site est actuellement en cours d'amélioration pour vous offrir une meilleure expérience. 
                Certaines fonctionnalités peuvent être temporairement indisponibles. 
                Nous vous remercions de votre compréhension et de votre patience.</p>
            </div>
            
            <div class="d-flex flex-column flex-md-row justify-content-center gap-3 mt-4">
                <a href="/" class="btn btn-ca-primary">
                    <i class="bi bi-house-door"></i>
                    Retour à l'accueil
                </a>
                
                <?php if ($error_code == 404): ?>
                <a href="/archives" class="btn btn-ca-secondary">
                    <i class="bi bi-journal-text"></i>
                    Parcourir les archives
                </a>
                <?php endif; ?>
                
                <?php if ($error_code == 401 || $error_code == 403): ?>
                <a href="/membre/connexion" class="btn btn-ca-secondary">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Se connecter
                </a>
                <?php endif; ?>
            </div>
            
            <div class="mt-5">
                <p>Si vous pensez qu'il s'agit d'une erreur, veuillez <a href="/contact" class="contact-link">nous contacter</a>.</p>
            </div>
        </div>
    </div>
</div>

<?php
// Inclure le pied de page
include '../includes/footer.php';
?> 
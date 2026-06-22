<?php
// Définir le chemin de base en premier (si pas déjà défini)
if (!defined('BASE_PATH')) define('BASE_PATH', __DIR__);
if (!defined('INCLUDES_PATH')) define('INCLUDES_PATH', BASE_PATH . '/includes');
if (!defined('LOG_PATH')) define('LOG_PATH', BASE_PATH . '/logs');
if (!defined('UPLOADS_PATH')) define('UPLOADS_PATH', BASE_PATH . '/uploads');

// Détection de l'environnement local
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']);

if (!$isLocal) {
    // Charger les variables d'environnement en production
    require_once __DIR__ . '/../vendor/autoload.php';
    try {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
        $dotenv->load();
    } catch (\Dotenv\Exception\InvalidPathException $e) {
        error_log("Erreur Dotenv: Impossible de trouver le fichier .env ou le dossier parent. " . $e->getMessage());
        die("Erreur critique de configuration. Vérifiez les logs du serveur.");
    } catch (\Dotenv\Exception\InvalidFileException $e) {
        error_log("Erreur Dotenv: Erreur de syntaxe dans le fichier .env. " . $e->getMessage());
        die("Erreur critique de configuration: Fichier .env invalide. Vérifiez les logs du serveur.");
    } catch (Exception $e) {
        error_log("Erreur Dotenv Inconnue: " . $e->getMessage());
        die("Erreur critique de configuration Dotenv. Vérifiez les logs du serveur.");
    }
}

// Configuration de la base de données
if ($isLocal) {
    // Paramètres codés en dur pour le local
    $_ENV['DB_HOST'] = 'localhost';
    $_ENV['DB_DATABASE'] = 'congo2568371';
    $_ENV['DB_USERNAME'] = 'root';
    $_ENV['DB_PASSWORD'] = '';
}

// Vérifier si les variables d'environnement nécessaires sont définies
$requiredEnvVars = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
$missingVars = [];
foreach ($requiredEnvVars as $var) {
    if (!isset($_ENV[$var]) || $_ENV[$var] === '') {
        $missingVars[] = $var;
    }
}

$pdo = null;
try {
    $dsn = "mysql:host=" . $_ENV['DB_HOST'] . ";dbname=" . $_ENV['DB_DATABASE'] . ";charset=utf8mb4";
    $username = $_ENV['DB_USERNAME'];
    $password = $_ENV['DB_PASSWORD'];
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    error_log("Erreur de connexion PDO: " . $e->getMessage() . " (Code: " . $e->getCode() . ")");
    die("Impossible d'établir la connexion avec la base de données. Le service est momentanément indisponible.");
} catch (Exception $e) {
    error_log("Erreur inattendue lors de la configuration de la connexion BDD: " . $e->getMessage());
    die("Une erreur de configuration interne est survenue.");
}

// Configuration de sécurité
if (!defined('HASH_COST')) define('HASH_COST', 12);
if (!defined('TOKEN_LENGTH')) define('TOKEN_LENGTH', 32);

// Autoloader simple pour les classes
spl_autoload_register(function ($class) {
    $file = INCLUDES_PATH . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Initialisation de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'name' => getenv('SITE_NAME') ? strtolower(str_replace(' ', '_', getenv('SITE_NAME'))) . '_session' : 'congo_afrique_session',
        'cookie_lifetime' => getenv('SESSION_LIFETIME') ? intval(getenv('SESSION_LIFETIME')) * 60 : 7200,
        'cookie_path' => '/',
        'cookie_domain' => '',
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true
    ]);
}

// Configuration du fuseau horaire
date_default_timezone_set('Africa/Kinshasa');

// Configuration des erreurs
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') === 'true' ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', LOG_PATH . '/error.log');

// Création des dossiers nécessaires s'ils n'existent pas
$directories = [UPLOADS_PATH, LOG_PATH];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Inclusion des autres fichiers de configuration
require_once BASE_PATH . '/config/constants.php';

// Inclure config.php seulement s'il n'a pas déjà été inclus
if (!defined('CONFIG_LOADED')) {
require_once BASE_PATH . '/config/config.php';
}

// Fonctions utilitaires
require_once INCLUDES_PATH . '/functions.php';
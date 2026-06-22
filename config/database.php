<?php

// Détection de l'environnement local
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']) || php_sapi_name() === 'cli';

if (!$isLocal) {
    // Charger les variables d'environnement en production
    try {
        require_once __DIR__ . '/../vendor/autoload.php';
        $envFile = realpath(__DIR__ . '/../.env');
        if ($envFile && file_exists($envFile)) {
            $dotenv = Dotenv\Dotenv::createImmutable(dirname($envFile));
            $dotenv->load();
        }
    } catch (Exception $e) {
        // Gestion des erreurs .env (optionnel)
    }
}

// Configuration de la base de données
if ($isLocal || !isset($_ENV['DB_HOST'])) {
    // Paramètres codés en dur pour le local
    $_ENV['DB_HOST'] = 'localhost';
    $_ENV['DB_DATABASE'] = 'congo2568371';
    $_ENV['DB_USERNAME'] = 'root';
    $_ENV['DB_PASSWORD'] = '';
} elseif (!isset($_ENV['DB_HOST']) || $_ENV['DB_HOST'] === '') {
    // Production : valeurs uniquement via .env (ne pas coder les identifiants ici)
    $_ENV['DB_HOST'] = getenv('DB_HOST') ?: '127.0.0.1';
    $_ENV['DB_DATABASE'] = getenv('DB_DATABASE') ?: '';
    $_ENV['DB_USERNAME'] = getenv('DB_USERNAME') ?: '';
    $_ENV['DB_PASSWORD'] = getenv('DB_PASSWORD') ?: '';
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

// --- Fonctions Utilitaires ---
// Note: Il serait préférable de déplacer ces fonctions dans un fichier dédié aux helpers/utilitaires
// pour une meilleure organisation du code, plutôt que de les laisser dans database.php.

/**
 * Nettoie une chaîne de caractères pour prévenir les injections XSS basiques.
 * À utiliser principalement pour l'affichage sécurisé des données provenant de la BDD ou de l'utilisateur.
 * NE PAS utiliser comme seule protection avant l'insertion en BDD; utilisez TOUJOURS les requêtes préparées.
 *
 * @param mixed $data La donnée à nettoyer. Peut être une chaîne, un tableau, ou autre.
 * @return mixed La donnée nettoyée (chaîne ou tableau nettoyé). Les autres types sont retournés tels quels.
 */
function cleanInput($data) {
    if (is_array($data)) {
        // Si c'est un tableau, nettoyer chaque élément récursivement
        return array_map('cleanInput', $data);
    } elseif (is_string($data)) {
        // 1. Supprimer les espaces superflus au début et à la fin
        $data = trim($data);
        // 2. Convertir les caractères spéciaux en entités HTML
        //    ENT_QUOTES: Convertit les guillemets simples et doubles.
        //    'UTF-8': Spécifie l'encodage.
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    // Retourne les autres types de données (int, float, bool, null) sans modification
    return $data;
}

/**
 * Génère un token cryptographiquement sécurisé.
 * Utilise random_bytes pour une meilleure sécurité.
 *
 * @param int $length Longueur en octets du token à générer (résultera en un token hexadécimal 2 fois plus long).
 * @return string Le token généré en hexadécimal.
 * @throws Exception Si la source d'entropie sécurisée n'est pas disponible.
 * @throws InvalidArgumentException Si la longueur demandée n'est pas un entier positif.
 */
function generateToken(int $length = 32): string {
    if ($length <= 0) {
        throw new InvalidArgumentException("La longueur du token doit être un entier positif.");
    }
    try {
        // Génère des octets aléatoires cryptographiquement sécurisés
        $randomBytes = random_bytes($length);
        // Convertit les octets en une chaîne hexadécimale
        return bin2hex($randomBytes);
    } catch (Exception $e) {
        // Gérer l'erreur si random_bytes échoue (très rare sur les systèmes modernes)
        error_log("Erreur critique lors de la génération du token sécurisé: " . $e->getMessage());
        // Il n'y a pas de bonne solution de repli ici sans compromettre la sécurité.
        // Il est préférable de laisser l'exception remonter pour arrêter l'opération.
        throw $e;
    }
}

// Laisser la balise PHP ouverte si c'est la fin du fichier
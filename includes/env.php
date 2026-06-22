<?php
/**
 * Fonction pour récupérer les variables d'environnement
 * 
 * @param string $key La clé de la variable d'environnement
 * @param mixed $default Valeur par défaut si la variable n'est pas définie
 * @return mixed La valeur de la variable d'environnement ou la valeur par défaut
 */
function get_env($key, $default = null) {
    // Vérifier si la constante est déjà définie
    if (defined($key)) {
        return constant($key);
    }
    
    // Vérifier dans les variables d'environnement
    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }
    
    // Vérifier dans le fichier .env
    $envFile = __DIR__ . '/../.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($envKey, $envValue) = explode('=', $line, 2);
                $envKey = trim($envKey);
                $envValue = trim($envValue);
                
                // Supprimer les guillemets si présents
                if (preg_match('/^(["\'])(.*)\1$/', $envValue, $matches)) {
                    $envValue = $matches[2];
                }
                
                if ($envKey === $key) {
                    return $envValue;
                }
            }
        }
    }
    
    return $default;
}

// Définir les constantes uniquement si elles n'existent pas déjà
if (!defined('FLEXPAY_MERCHANT_ID')) {
    $merchantId = get_env('FLEXPAY_MERCHANT_ID');
    if ($merchantId !== null) {
        define('FLEXPAY_MERCHANT_ID', trim($merchantId));
    }
}

if (!defined('FLEXPAY_TOKEN')) {
    $token = get_env('FLEXPAY_TOKEN');
    if ($token !== null) {
        define('FLEXPAY_TOKEN', $token);
    }
}

// Utiliser SITE_URL de config.php
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/../config/config.php';
} 
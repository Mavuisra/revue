<?php
// Configuration Google OAuth (secrets dans google_config.local.php ou variables d'environnement)

$googleLocalFile = __DIR__ . '/google_config.local.php';
if (is_file($googleLocalFile)) {
    require_once $googleLocalFile;
}

defined('GOOGLE_CLIENT_ID') or define(
    'GOOGLE_CLIENT_ID',
    $_ENV['GOOGLE_CLIENT_ID'] ?? getenv('GOOGLE_CLIENT_ID') ?: ''
);

defined('GOOGLE_CLIENT_SECRET') or define(
    'GOOGLE_CLIENT_SECRET',
    $_ENV['GOOGLE_CLIENT_SECRET'] ?? getenv('GOOGLE_CLIENT_SECRET') ?: ''
);

if (!defined('GOOGLE_REDIRECT_URI')) {
    $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

    if ($isLocal) {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        define('GOOGLE_REDIRECT_URI', 'http://' . $host . '/congoafrique/membre/google-callback');
    } else {
        define('GOOGLE_REDIRECT_URI', 'https://congoafrique.cd/membre/google-callback');
    }
}

defined('GOOGLE_SCOPES') or define('GOOGLE_SCOPES', ['email', 'profile']);

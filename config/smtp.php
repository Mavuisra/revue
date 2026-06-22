<?php
/**
 * Configuration SMTP — valeurs par défaut (LWS).
 * Mot de passe : config/smtp.local.php (non versionné) ou variables SMTP_* dans .env
 */

$config = [
    'smtp_host' => 'mail68.lwspanel.com',
    'smtp_port' => 465,
    'smtp_encryption' => 'ssl', // ssl=465 | tls=587
    'smtp_username' => 'contact@congoafrique.cd',
    'smtp_password' => '',
    'from_email' => 'contact@congoafrique.cd',
    'from_name' => 'Congo-Afrique',
    'reply_to' => 'contact@congoafrique.cd',
    'mail_transport' => 'smtp',
    'resend_api_key' => '',
];

$localFile = __DIR__ . '/smtp.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

$envMap = [
    'SMTP_HOST' => 'smtp_host',
    'SMTP_PORT' => 'smtp_port',
    'SMTP_ENCRYPTION' => 'smtp_encryption',
    'SMTP_USERNAME' => 'smtp_username',
    'SMTP_PASSWORD' => 'smtp_password',
    'SMTP_FROM_EMAIL' => 'from_email',
    'SMTP_FROM_NAME' => 'from_name',
    'SMTP_REPLY_TO' => 'reply_to',
    'MAIL_TRANSPORT' => 'mail_transport',
    'RESEND_API_KEY' => 'resend_api_key',
];

foreach ($envMap as $envKey => $configKey) {
    $val = $_ENV[$envKey] ?? getenv($envKey);
    if ($val !== false && $val !== null && (string) $val !== '') {
        if ($configKey === 'smtp_port') {
            $config[$configKey] = (int) $val;
        } else {
            $config[$configKey] = trim((string) $val);
        }
    }
}

return $config;

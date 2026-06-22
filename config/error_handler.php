<?php
// Configuration du rapport d'erreurs
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', BASE_PATH . '/logs/error.log');

// Configuration des logs personnalisés
define('LOG_PATH', BASE_PATH . '/logs');
define('ACCESS_LOG', LOG_PATH . '/access.log');
define('ERROR_LOG', LOG_PATH . '/error.log');
define('SECURITY_LOG', LOG_PATH . '/security.log');

// Création du dossier de logs s'il n'existe pas
if (!file_exists(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

// Fonction pour logger les erreurs
function logError($message, $severity = 'ERROR') {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$severity] $message" . PHP_EOL;
    error_log($logMessage, 3, ERROR_LOG);
}

// Fonction pour logger les accès
function logAccess($message) {
    $timestamp = date('Y-m-d H:i:s');
    $ip = getClientIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $logMessage = "[$timestamp] [$ip] [$userAgent] $message" . PHP_EOL;
    error_log($logMessage, 3, ACCESS_LOG);
}

// Fonction pour logger les événements de sécurité
function logSecurity($message) {
    $timestamp = date('Y-m-d H:i:s');
    $ip = getClientIP();
    $logMessage = "[$timestamp] [$ip] $message" . PHP_EOL;
    error_log($logMessage, 3, SECURITY_LOG);
}

// Gestionnaire d'erreurs personnalisé
function customErrorHandler($errno, $errstr, $errfile, $errline) {
    $severity = 'ERROR';
    switch ($errno) {
        case E_ERROR:
            $severity = 'ERROR';
            break;
        case E_WARNING:
            $severity = 'WARNING';
            break;
        case E_PARSE:
            $severity = 'PARSE ERROR';
            break;
        case E_NOTICE:
            $severity = 'NOTICE';
            break;
        case E_CORE_ERROR:
            $severity = 'CORE ERROR';
            break;
        case E_CORE_WARNING:
            $severity = 'CORE WARNING';
            break;
        case E_COMPILE_ERROR:
            $severity = 'COMPILE ERROR';
            break;
        case E_COMPILE_WARNING:
            $severity = 'COMPILE WARNING';
            break;
        case E_USER_ERROR:
            $severity = 'USER ERROR';
            break;
        case E_USER_WARNING:
            $severity = 'USER WARNING';
            break;
        case E_USER_NOTICE:
            $severity = 'USER NOTICE';
            break;
        case E_STRICT:
            $severity = 'STRICT';
            break;
        case E_RECOVERABLE_ERROR:
            $severity = 'RECOVERABLE ERROR';
            break;
        case E_DEPRECATED:
            $severity = 'DEPRECATED';
            break;
        case E_USER_DEPRECATED:
            $severity = 'USER DEPRECATED';
            break;
    }
    
    $message = "Error [$errno] $errstr in $errfile on line $errline";
    logError($message, $severity);
    
    if (ini_get('display_errors')) {
        echo "<div style='color:red;'>";
        echo "<strong>Error:</strong> $errstr<br>";
        echo "<strong>File:</strong> $errfile<br>";
        echo "<strong>Line:</strong> $errline<br>";
        echo "</div>";
    }
    
    return true;
}

// Gestionnaire d'exceptions personnalisé
function customExceptionHandler($exception) {
    $message = "Uncaught Exception: " . $exception->getMessage() . 
               " in " . $exception->getFile() . 
               " on line " . $exception->getLine();
    
    logError($message, 'EXCEPTION');
    
    if (ini_get('display_errors')) {
        echo "<div style='color:red;'>";
        echo "<strong>Exception:</strong> " . $exception->getMessage() . "<br>";
        echo "<strong>File:</strong> " . $exception->getFile() . "<br>";
        echo "<strong>Line:</strong> " . $exception->getLine() . "<br>";
        echo "<strong>Trace:</strong><pre>" . $exception->getTraceAsString() . "</pre>";
        echo "</div>";
    }
}

// Gestionnaire d'erreurs fatales
function fatalErrorHandler() {
    $error = error_get_last();
    if ($error !== null && $error['type'] === E_ERROR) {
        $message = "Fatal Error: " . $error['message'] . 
                  " in " . $error['file'] . 
                  " on line " . $error['line'];
        
        logError($message, 'FATAL ERROR');
        
        if (ini_get('display_errors')) {
            echo "<div style='color:red;'>";
            echo "<strong>Fatal Error:</strong> " . $error['message'] . "<br>";
            echo "<strong>File:</strong> " . $error['file'] . "<br>";
            echo "<strong>Line:</strong> " . $error['line'] . "<br>";
            echo "</div>";
        }
    }
}

// Enregistrement des gestionnaires d'erreurs
set_error_handler('customErrorHandler');
set_exception_handler('customExceptionHandler');
register_shutdown_function('fatalErrorHandler');

// Fonction pour nettoyer les anciens logs
function cleanOldLogs($days = 30) {
    $files = glob(LOG_PATH . '/*.log');
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file)) {
            if ($now - filemtime($file) >= 60 * 60 * 24 * $days) {
                unlink($file);
            }
        }
    }
}

// Fonction pour obtenir la taille des logs
function getLogSize($logFile) {
    if (file_exists($logFile)) {
        return formatFileSize(filesize($logFile));
    }
    return '0 B';
}

// Fonction pour obtenir les dernières lignes d'un fichier de log
function getLastLogLines($logFile, $lines = 10) {
    if (!file_exists($logFile)) {
        return [];
    }
    
    $file = new SplFileObject($logFile, 'r');
    $file->seek(PHP_INT_MAX);
    $totalLines = $file->key();
    
    $start = max(0, $totalLines - $lines);
    $file->seek($start);
    
    $result = [];
    while (!$file->eof()) {
        $result[] = $file->fgets();
    }
    
    return $result;
} 
<?php
/**
 * Script CRON - Traitement de la file d'attente des emails
 * Exécution : * * * * * php /chemin/congoafrique/cron/send_queue.php
 * Ou toutes les 5 min : 0,5,10,15,20,25,30,35,40,45,50,55 * * * * php ...
 */
declare(strict_types=1);

// CLI uniquement
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Accès refusé');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/queue_processor.php';

try {
    processEmailQueue();
} catch (Throwable $e) {
    error_log("Erreur traitement file email: " . $e->getMessage());
    exit(1);
}

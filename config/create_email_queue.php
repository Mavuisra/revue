<?php
/**
 * Migration : Création/mise à jour de la table email_queue
 * Exécuter une fois : php config/create_email_queue.php
 */
require_once __DIR__ . '/database.php';

$isCli = (php_sapi_name() === 'cli');
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS email_queue (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            campaign_id INT UNSIGNED NULL DEFAULT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'newsletter',
            recipient_email VARCHAR(255) NOT NULL,
            recipient_name VARCHAR(255) NULL DEFAULT NULL,
            subject VARCHAR(500) NOT NULL,
            body LONGTEXT NOT NULL,
            status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
            last_error TEXT NULL DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL DEFAULT NULL,
            INDEX idx_status_attempts (status, attempts),
            INDEX idx_campaign (campaign_id),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    if ($isCli) echo "Table email_queue créée ou déjà existante.\n";
    
    // Ajouter les colonnes manquantes si la table existait
    $columns = $pdo->query("SHOW COLUMNS FROM email_queue")->fetchAll(PDO::FETCH_COLUMN);
    $toAdd = [
        'campaign_id' => "ALTER TABLE email_queue ADD COLUMN campaign_id INT UNSIGNED NULL DEFAULT NULL AFTER id",
        'recipient_name' => "ALTER TABLE email_queue ADD COLUMN recipient_name VARCHAR(255) NULL DEFAULT NULL AFTER recipient_email",
        'last_error' => "ALTER TABLE email_queue ADD COLUMN last_error TEXT NULL DEFAULT NULL AFTER attempts",
        'max_attempts' => "ALTER TABLE email_queue ADD COLUMN max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER attempts"
    ];
    foreach ($toAdd as $col => $sql) {
        if (!in_array($col, $columns)) {
            $pdo->exec($sql);
            if ($isCli) echo "Colonne {$col} ajoutée.\n";
        }
    }
    if ($isCli) echo "Migration terminée.\n";
} catch (PDOException $e) {
    error_log("Erreur migration email_queue: " . $e->getMessage());
    die("Erreur: " . $e->getMessage() . "\n");
}

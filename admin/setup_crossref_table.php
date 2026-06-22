<?php
/**
 * Script pour créer la table crossref_deposits si elle n'existe pas
 */

// Démarrer la session
session_start();

// Vérifier l'authentification admin
if (!isset($_SESSION['admin']) || !$_SESSION['admin']) {
    header('Location: /admin/connexion');
    exit();
}

// Définir le chemin de base s'il n'est pas déjà défini
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/database.php';

try {
    // Vérifier si la table existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'crossref_deposits'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        // Créer la table
        $sql = "
        CREATE TABLE IF NOT EXISTS crossref_deposits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            doi VARCHAR(255) NOT NULL,
            status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
            http_code INT DEFAULT 0,
            response TEXT,
            error TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_article_id (article_id),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at),
            FOREIGN KEY (article_id) REFERENCES article_submissions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $pdo->exec($sql);
        
        $_SESSION['success_message'] = "Table crossref_deposits créée avec succès !";
    } else {
        $_SESSION['info_message'] = "La table crossref_deposits existe déjà.";
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Erreur lors de la création de la table : " . $e->getMessage();
    error_log("Erreur création table crossref_deposits : " . $e->getMessage());
}

// Rediriger vers le tableau de bord
header('Location: dashboard.php');
exit();
?> 
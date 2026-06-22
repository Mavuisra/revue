<?php
require_once 'database.php';

try {
    // Vérifier si la table password_resets existe
    $result = $pdo->query("SHOW TABLES LIKE 'password_resets'");
    if ($result->rowCount() == 0) {
        // Créer la table password_resets
        $pdo->exec("CREATE TABLE password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            token VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_token (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        error_log("Table password_resets créée avec succès");
    } else {
        error_log("Table password_resets existe déjà");
    }

    // Vérifier si la colonne 'views' existe
    $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'views'");
    $views_exists = $stmt->rowCount() > 0;
    
    if (!$views_exists) {
        echo "Ajout de la colonne 'views' à la table article_submissions...<br>";
        $pdo->exec("ALTER TABLE article_submissions ADD COLUMN views INT DEFAULT 0");
        echo "✅ Colonne 'views' ajoutée avec succès.<br>";
    }
    
    // Vérifier si la colonne 'downloads' existe
    $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'downloads'");
    $downloads_exists = $stmt->rowCount() > 0;
    
    if (!$downloads_exists) {
        echo "Ajout de la colonne 'downloads' à la table article_submissions...<br>";
        $pdo->exec("ALTER TABLE article_submissions ADD COLUMN downloads INT DEFAULT 0");
        echo "✅ Colonne 'downloads' ajoutée avec succès.<br>";
    }
    
} catch(PDOException $e) {
    error_log("Erreur lors de la vérification/création de la table password_resets : " . $e->getMessage());
} 
<?php
// Script simple pour créer la table crossref_deposits
require_once 'config/database.php';

try {
    echo "Création de la table crossref_deposits...\n";
    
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
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✅ Table crossref_deposits créée avec succès !\n";
    
    // Vérifier que la table existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'crossref_deposits'");
    $exists = $stmt->rowCount() > 0;
    
    if ($exists) {
        echo "✅ Vérification : La table existe bien.\n";
        
        // Afficher la structure
        $stmt = $pdo->query("DESCRIBE crossref_deposits");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "\n📋 Structure de la table :\n";
        foreach ($columns as $column) {
            echo "- {$column['Field']} ({$column['Type']})\n";
        }
    } else {
        echo "❌ Erreur : La table n'a pas été créée.\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
}
?> 
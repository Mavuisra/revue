<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Supprimer la table si elle existe déjà
    $pdo->exec("DROP TABLE IF EXISTS blog_posts");
    
    // Créer la table avec toutes les colonnes nécessaires
    $pdo->exec("CREATE TABLE blog_posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL UNIQUE,
        content TEXT NOT NULL,
        excerpt TEXT,
        featured_image VARCHAR(255),
        category VARCHAR(100),
        tags VARCHAR(255),
        author_id INT NOT NULL,
        status ENUM('draft', 'published') DEFAULT 'draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (author_id) REFERENCES admins(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    echo "Table blog_posts créée avec succès !";
} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
} 
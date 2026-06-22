<?php
// setup_database.php - Script pour créer les tables manquantes

require_once 'includes/db.php';

echo "<h1>🔧 Configuration de la base de données</h1>";

try {
    // 1. Créer la table users si elle n'existe pas
    echo "<h2>1. Vérification de la table users</h2>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin', 'editor') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    echo "✅ Table 'users' créée ou déjà existante<br>";
    
    // 2. Créer la table article_submissions si elle n'existe pas
    echo "<h2>2. Vérification de la table article_submissions</h2>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS article_submissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(500) NOT NULL,
        author_name VARCHAR(255) NOT NULL,
        institution VARCHAR(500),
        category VARCHAR(100),
        abstract TEXT,
        citation_title VARCHAR(500),
        citation_authors TEXT,
        citation_journal_title VARCHAR(255),
        citation_volume VARCHAR(50),
        citation_issue VARCHAR(50),
        citation_firstpage VARCHAR(20),
        citation_lastpage VARCHAR(20),
        citation_publication_date DATE,
        citation_issn VARCHAR(20),
        citation_language VARCHAR(10) DEFAULT 'fr',
        citation_keywords TEXT,
        file_path VARCHAR(500),
        author_photo VARCHAR(500),
        article_image VARCHAR(500),
        status ENUM('pending', 'published', 'rejected') DEFAULT 'pending',
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        user_id INT,
        doi VARCHAR(255),
        license VARCHAR(255),
        article_type VARCHAR(100),
        xml_filename VARCHAR(255),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    echo "✅ Table 'article_submissions' créée ou déjà existante<br>";
    
    // 3. Créer la table crossref_deposits si elle n'existe pas
    echo "<h2>3. Vérification de la table crossref_deposits</h2>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS crossref_deposits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        http_code INT,
        success BOOLEAN DEFAULT FALSE,
        error_message TEXT,
        response TEXT,
        duration INT,
        deposit_url VARCHAR(255),
        xml_file VARCHAR(255),
        login_format VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES article_submissions(id) ON DELETE CASCADE
    )");
    
    echo "✅ Table 'crossref_deposits' créée ou déjà existante<br>";
    
    // 4. Créer l'utilisateur système s'il n'existe pas
    echo "<h2>4. Création de l'utilisateur système</h2>";
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'system_admin'");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            'system_admin',
            'admin@congo-afrique.cd',
            password_hash('system_admin_' . time(), PASSWORD_DEFAULT),
            'admin'
        ]);
        echo "✅ Utilisateur système créé<br>";
    } else {
        echo "✅ Utilisateur système déjà existant<br>";
    }
    
    // 5. Vérifier les colonnes Crossref dans article_submissions
    echo "<h2>5. Vérification des colonnes Crossref</h2>";
    
    $columns_to_add = [
        'doi' => 'VARCHAR(255) NULL',
        'license' => 'VARCHAR(255) NULL', 
        'article_type' => 'VARCHAR(100) NULL',
        'xml_filename' => 'VARCHAR(255) NULL'
    ];
    
    $stmt = $pdo->query("DESCRIBE article_submissions");
    $existing_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($columns_to_add as $column => $definition) {
        if (!in_array($column, $existing_columns)) {
            $pdo->exec("ALTER TABLE article_submissions ADD COLUMN $column $definition");
            echo "✅ Colonne '$column' ajoutée<br>";
        } else {
            echo "✅ Colonne '$column' déjà existante<br>";
        }
    }
    
    echo "<h2>🎉 Configuration terminée avec succès !</h2>";
    echo "<p>Votre base de données est maintenant prête pour l'utilisation avec Crossref.</p>";
    echo "<p><a href='/soumission-app/admin/publier_article.php' class='btn btn-primary'>Tester le formulaire de publication</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Erreur lors de la configuration</h2>";
    echo "<p>Erreur : " . $e->getMessage() . "</p>";
}
?> 
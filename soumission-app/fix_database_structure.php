<?php
// fix_database_structure.php - Diagnostic et réparation de la structure DB
require 'includes/db.php';

echo "<h2>🔧 Diagnostic et réparation de la base de données</h2>";

try {
    // 1. Vérifier l'existence de la table articles
    echo "<h3>1️⃣ Vérification de la table articles</h3>";
    
    $stmt = $db->query("SHOW TABLES LIKE 'articles'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        echo "<p style='color: red;'>❌ Table 'articles' introuvable !</p>";
        echo "<p>Création de la table...</p>";
        
        $createTable = "CREATE TABLE articles (
            id INT PRIMARY KEY,
            titre TEXT NOT NULL,
            auteur VARCHAR(200) NOT NULL,
            doi VARCHAR(100) UNIQUE NOT NULL,
            url VARCHAR(255),
            volume INT NOT NULL,
            numero INT NOT NULL,
            annee INT NOT NULL,
            mois INT NOT NULL,
            jour INT NOT NULL,
            page_debut INT NOT NULL,
            page_fin INT NOT NULL,
            pdf_filename VARCHAR(255),
            xml_filename VARCHAR(255),
            date_soumission TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $db->exec($createTable);
        echo "<p style='color: green;'>✅ Table 'articles' créée avec succès</p>";
    } else {
        echo "<p style='color: green;'>✅ Table 'articles' trouvée</p>";
    }
    
    // 2. Analyser la structure actuelle
    echo "<h3>2️⃣ Structure actuelle de la table articles</h3>";
    $stmt = $db->query("DESCRIBE articles");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th></tr>";
    
    $existingColumns = [];
    foreach ($columns as $column) {
        $existingColumns[] = $column['Field'];
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 3. Vérifier la table crossref_deposits
    echo "<h3>3️⃣ Vérification de la table crossref_deposits</h3>";
    
    $stmt = $db->query("SHOW TABLES LIKE 'crossref_deposits'");
    $depositsTableExists = $stmt->rowCount() > 0;
    
    if (!$depositsTableExists) {
        echo "<p style='color: orange;'>⚠️ Table 'crossref_deposits' introuvable. Création...</p>";
        
        $createLogTable = "CREATE TABLE IF NOT EXISTS crossref_deposits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            http_code INT,
            success BOOLEAN DEFAULT FALSE,
            error_message TEXT,
            response TEXT,
            duration INT,
            deposit_url VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_article_id (article_id),
            INDEX idx_success (success),
            INDEX idx_created_at (created_at)
        )";
        $db->exec($createLogTable);
        echo "<p style='color: green;'>✅ Table 'crossref_deposits' créée</p>";
    } else {
        echo "<p style='color: green;'>✅ Table 'crossref_deposits' existe</p>";
        
        // Afficher sa structure
        $stmt = $db->query("DESCRIBE crossref_deposits");
        $logColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background: #f8f9fa;'><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
        foreach ($logColumns as $column) {
            echo "<tr>";
            echo "<td>" . $column['Field'] . "</td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Null'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 4. Compter les données existantes
    echo "<h3>4️⃣ Données existantes</h3>";
    
    $articleCount = $db->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    echo "<p>📄 <strong>Articles :</strong> $articleCount</p>";
    
    if ($depositsTableExists) {
        $depositsCount = $db->query("SELECT COUNT(*) FROM crossref_deposits")->fetchColumn();
        echo "<p>📊 <strong>Logs Crossref :</strong> $depositsCount</p>";
    }
    
    // 5. Suggestions de colonnes manquantes communes
    echo "<h3>5️⃣ Vérification des colonnes essentielles</h3>";
    
    $requiredColumns = [
        'pdf_filename' => 'VARCHAR(255)',
        'xml_filename' => 'VARCHAR(255)', 
        'date_soumission' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
    ];
    
    $missingColumns = [];
    foreach ($requiredColumns as $colName => $colType) {
        if (!in_array($colName, $existingColumns)) {
            $missingColumns[] = $colName;
        }
    }
    
    if (!empty($missingColumns)) {
        echo "<p style='color: orange;'>⚠️ Colonnes manquantes détectées : " . implode(', ', $missingColumns) . "</p>";
        echo "<p>Ajout des colonnes manquantes...</p>";
        
        foreach ($missingColumns as $colName) {
            try {
                $alterQuery = "ALTER TABLE articles ADD COLUMN $colName " . $requiredColumns[$colName];
                $db->exec($alterQuery);
                echo "<p style='color: green;'>✅ Colonne '$colName' ajoutée</p>";
            } catch (PDOException $e) {
                echo "<p style='color: red;'>❌ Erreur ajout '$colName': " . $e->getMessage() . "</p>";
            }
        }
    } else {
        echo "<p style='color: green;'>✅ Toutes les colonnes essentielles sont présentes</p>";
    }
    
    // 6. Test de la requête crossref_logs
    echo "<h3>6️⃣ Test de la requête des logs Crossref</h3>";
    
    try {
        $testQuery = "SELECT 
            cd.id,
            cd.article_id,
            cd.success,
            cd.http_code,
            cd.created_at,
            a.titre as article_title,
            a.auteur as article_author,
            a.doi as article_doi
        FROM crossref_deposits cd
        LEFT JOIN articles a ON cd.article_id = a.id 
        LIMIT 1";
        
        $testResult = $db->query($testQuery);
        echo "<p style='color: green;'>✅ Requête de logs fonctionnelle</p>";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Erreur dans la requête de logs : " . $e->getMessage() . "</p>";
        
        // Suggérer une solution
        echo "<p><strong>💡 Solution suggérée :</strong></p>";
        echo "<p>Il semble que vos colonnes utilisent des noms différents. Voici les noms possibles :</p>";
        echo "<ul>";
        echo "<li><code>title</code> au lieu de <code>titre</code></li>";
        echo "<li><code>author</code> au lieu de <code>auteur</code></li>";
        echo "<li><code>pdf_file</code> au lieu de <code>pdf_filename</code></li>";
        echo "</ul>";
    }
    
    echo "<h3>✅ Diagnostic terminé</h3>";
    echo "<p>Vous pouvez maintenant tester la page des logs Crossref.</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur générale : " . $e->getMessage() . "</p>";
}

echo "<div style='margin: 30px 0; text-align: center;'>";
echo "<a href='crossref_logs.php' style='padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>📊 Tester les logs</a>";
echo "<a href='liste_articles.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>📚 Liste articles</a>";
echo "<a href='index.php' style='padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>🏠 Accueil</a>";
echo "</div>";
?> 
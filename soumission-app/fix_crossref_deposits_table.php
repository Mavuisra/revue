<?php
// fix_crossref_deposits_table.php - Correction de la table crossref_deposits
require 'includes/db.php';

echo "<h2>🔧 Correction de la table crossref_deposits</h2>";

try {
    // 1. Vérifier la structure actuelle
    echo "<h3>1️⃣ Structure actuelle</h3>";
    $stmt = $db->query("DESCRIBE crossref_deposits");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f8f9fa;'><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th></tr>";
    
    $hasCreatedAt = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'created_at') {
            $hasCreatedAt = true;
        }
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 2. Ajouter created_at si manquant
    if (!$hasCreatedAt) {
        echo "<h3>2️⃣ Ajout de la colonne created_at</h3>";
        echo "<p style='color: orange;'>⚠️ Colonne 'created_at' manquante. Ajout en cours...</p>";
        
        $alterQuery = "ALTER TABLE crossref_deposits ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
        $db->exec($alterQuery);
        
        echo "<p style='color: green;'>✅ Colonne 'created_at' ajoutée avec succès</p>";
        
        // Mettre à jour les enregistrements existants
        $updateQuery = "UPDATE crossref_deposits SET created_at = NOW() WHERE created_at IS NULL";
        $updated = $db->exec($updateQuery);
        echo "<p style='color: green;'>✅ $updated enregistrements mis à jour</p>";
        
    } else {
        echo "<p style='color: green;'>✅ Colonne 'created_at' déjà présente</p>";
    }
    
    // 3. Vérifier les index
    echo "<h3>3️⃣ Vérification des index</h3>";
    
    $indexQueries = [
        "CREATE INDEX IF NOT EXISTS idx_article_id ON crossref_deposits(article_id)",
        "CREATE INDEX IF NOT EXISTS idx_success ON crossref_deposits(success)",
        "CREATE INDEX IF NOT EXISTS idx_created_at ON crossref_deposits(created_at)"
    ];
    
    foreach ($indexQueries as $indexQuery) {
        try {
            $db->exec($indexQuery);
            echo "<p style='color: green;'>✅ Index créé/vérifié</p>";
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>⚠️ Index déjà existant ou erreur mineure</p>";
        }
    }
    
    // 4. Test de la requête corrigée
    echo "<h3>4️⃣ Test de la requête corrigée</h3>";
    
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
        ORDER BY cd.id DESC 
        LIMIT 3";
        
        $result = $db->query($testQuery);
        $rows = $result->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p style='color: green;'>✅ Requête fonctionnelle ! " . count($rows) . " résultats trouvés</p>";
        
        if (!empty($rows)) {
            echo "<h4>📋 Aperçu des derniers logs :</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f8f9fa;'><th>ID</th><th>Article</th><th>Statut</th><th>Code</th><th>Date</th></tr>";
            
            foreach ($rows as $row) {
                $status = $row['success'] ? '✅ Succès' : '❌ Échec';
                $statusColor = $row['success'] ? 'green' : 'red';
                
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars(substr($row['article_title'] ?? 'N/A', 0, 30)) . "...</td>";
                echo "<td style='color: $statusColor;'>$status</td>";
                echo "<td>" . $row['http_code'] . "</td>";
                echo "<td>" . ($row['created_at'] ?? 'N/A') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Erreur de test : " . $e->getMessage() . "</p>";
    }
    
    // 5. Statistiques mises à jour
    echo "<h3>5️⃣ Statistiques</h3>";
    
    $totalDeposits = $db->query("SELECT COUNT(*) FROM crossref_deposits")->fetchColumn();
    $successfulDeposits = $db->query("SELECT COUNT(*) FROM crossref_deposits WHERE success = 1")->fetchColumn();
    $failedDeposits = $totalDeposits - $successfulDeposits;
    
    echo "<div style='display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin: 20px 0;'>";
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; text-align: center;'>";
    echo "<h4>📊 Total</h4><h2>$totalDeposits</h2></div>";
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; text-align: center;'>";
    echo "<h4>✅ Succès</h4><h2>$successfulDeposits</h2></div>";
    echo "<div style='background: #ffebee; padding: 15px; border-radius: 8px; text-align: center;'>";
    echo "<h4>❌ Échecs</h4><h2>$failedDeposits</h2></div>";
    echo "</div>";
    
    echo "<h3>🎉 Correction terminée !</h3>";
    echo "<p style='color: green;'>La table crossref_deposits est maintenant correctement configurée.</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<div style='margin: 30px 0; text-align: center;'>";
echo "<a href='crossref_logs.php' style='padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>📊 Tester les logs</a>";
echo "<a href='test_crossref_formats.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>🔐 Test identifiants</a>";
echo "<a href='index.php' style='padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>🏠 Accueil</a>";
echo "</div>";
?> 
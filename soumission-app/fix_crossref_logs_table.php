<?php
/**
 * CORRECTION DE LA TABLE CROSSREF_DEPOSITS
 * Ajouter les colonnes manquantes pour les logs enrichis
 */

require 'includes/db.php';

echo "<h1>🔧 CORRECTION DE LA TABLE CROSSREF_DEPOSITS</h1>";

try {
    // Vérifier la structure actuelle
    echo "<h2>📋 Structure actuelle de la table</h2>";
    $stmt = $db->query("DESCRIBE crossref_deposits");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr style='background: #f8f9fa;'><th>Colonne</th><th>Type</th><th>Null</th><th>Défaut</th></tr>";
    
    $existingColumns = [];
    foreach ($columns as $column) {
        $existingColumns[] = $column['Field'];
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Colonnes requises
    $requiredColumns = [
        'xml_file' => 'VARCHAR(255)',
        'login_format' => 'VARCHAR(100)'
    ];
    
    $columnsToAdd = [];
    foreach ($requiredColumns as $columnName => $columnType) {
        if (!in_array($columnName, $existingColumns)) {
            $columnsToAdd[$columnName] = $columnType;
        }
    }
    
    if (!empty($columnsToAdd)) {
        echo "<h2>➕ Ajout des colonnes manquantes</h2>";
        
        foreach ($columnsToAdd as $columnName => $columnType) {
            $sql = "ALTER TABLE crossref_deposits ADD COLUMN $columnName $columnType";
            echo "<p><strong>Exécution :</strong> <code>$sql</code></p>";
            
            try {
                $db->exec($sql);
                echo "<div style='background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
                echo "✅ Colonne '$columnName' ajoutée avec succès";
                echo "</div>";
            } catch (Exception $e) {
                echo "<div style='background: #f8d7da; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
                echo "❌ Erreur lors de l'ajout de '$columnName' : " . $e->getMessage();
                echo "</div>";
            }
        }
    } else {
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
        echo "✅ Toutes les colonnes requises sont déjà présentes";
        echo "</div>";
    }
    
    // Vérifier la structure finale
    echo "<h2>📋 Structure finale de la table</h2>";
    $stmt = $db->query("DESCRIBE crossref_deposits");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr style='background: #f8f9fa;'><th>Colonne</th><th>Type</th><th>Null</th><th>Défaut</th></tr>";
    
    $nouveauxChamps = ['xml_file', 'login_format'];
    
    foreach ($columns as $column) {
        $isNew = in_array($column['Field'], $nouveauxChamps);
        $style = $isNew ? "background: #fff3cd;" : "";
        
        echo "<tr style='$style'>";
        echo "<td>" . $column['Field'] . ($isNew ? " 🆕" : "") . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>✅ CORRECTION TERMINÉE</h3>";
    echo "<p>La table crossref_deposits a été mise à jour avec succès. Les prochains dépôts Crossref pourront être loggés correctement.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>❌ ERREUR</h3>";
    echo "<p>Impossible de corriger la table : " . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<div style='text-align: center; margin: 30px 0;'>";
echo "<a href='soumettre.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px;'>🧪 Tester à nouveau</a>";
echo "<a href='crossref_logs.php' style='background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px;'>📊 Voir les logs</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px;'>🏠 Retour à l'accueil</a>";
echo "</div>";
?> 
<?php
require 'includes/db.php';

echo "<h2>Vérification de la structure de la base de données</h2>";

// Vérifier si la table articles existe
try {
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Tables existantes :</h3>";
    foreach ($tables as $table) {
        echo "- " . $table . "<br>";
    }
    
    // Si la table articles existe, montrer sa structure
    if (in_array('articles', $tables)) {
        echo "<h3>Structure de la table 'articles' :</h3>";
        $stmt = $db->query("DESCRIBE articles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th><th>Extra</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . $column['Field'] . "</td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Null'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "<td>" . $column['Default'] . "</td>";
            echo "<td>" . $column['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Montrer quelques données si elles existent
        $stmt = $db->query("SELECT COUNT(*) as count FROM articles");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Nombre d'enregistrements : " . $count['count'] . "</p>";
        
        if ($count['count'] > 0) {
            echo "<h3>Aperçu des données :</h3>";
            $stmt = $db->query("SELECT * FROM articles LIMIT 3");
            $sample_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($sample_data)) {
                echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
                // En-têtes
                echo "<tr>";
                foreach (array_keys($sample_data[0]) as $header) {
                    echo "<th>" . $header . "</th>";
                }
                echo "</tr>";
                
                // Données
                foreach ($sample_data as $row) {
                    echo "<tr>";
                    foreach ($row as $value) {
                        echo "<td>" . htmlspecialchars(substr($value, 0, 50)) . (strlen($value) > 50 ? '...' : '') . "</td>";
                    }
                    echo "</tr>";
                }
                echo "</table>";
            }
        }
    } else {
        echo "<p style='color: red;'>La table 'articles' n'existe pas encore.</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Erreur : " . $e->getMessage() . "</p>";
}
?>

<p><a href="index.php">← Retour à l'accueil</a></p> 
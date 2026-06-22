<?php
/**
 * Script pour ajouter les colonnes avancées à la table visitor_sessions
 */

require_once __DIR__ . '/../config/database.php';

echo "<h1>🔧 Mise à jour avancée de la table visitor_sessions</h1>";
echo "<p>Ajout des colonnes pour les informations détaillées du User-Agent</p>";
echo "<hr>";

try {
    // Ajouter les nouvelles colonnes avancées
    $alterQueries = [
        "ALTER TABLE visitor_sessions ADD COLUMN device_model VARCHAR(100) DEFAULT NULL AFTER device_brand",
        "ALTER TABLE visitor_sessions ADD COLUMN browser_version VARCHAR(50) DEFAULT NULL AFTER browser",
        "ALTER TABLE visitor_sessions ADD COLUMN os_version VARCHAR(50) DEFAULT NULL AFTER os",
        "ALTER TABLE visitor_sessions ADD COLUMN architecture VARCHAR(20) DEFAULT NULL AFTER os_version",
        "ALTER TABLE visitor_sessions ADD COLUMN engine VARCHAR(50) DEFAULT NULL AFTER architecture",
        "ALTER TABLE visitor_sessions ADD COLUMN is_mobile TINYINT(1) DEFAULT 0 AFTER engine"
    ];

    foreach ($alterQueries as $query) {
        try {
            $pdo->exec($query);
            echo "<p style='color: green;'>✅ Colonne ajoutée : " . substr($query, 25, 20) . "...</p>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "<p style='color: blue;'>ℹ️ Colonne déjà existante : " . substr($query, 25, 20) . "...</p>";
            } else {
                echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
            }
        }
    }

    // Vérifier la structure de la table
    echo "<h2>📊 Structure de la table visitor_sessions</h2>";
    $stmt = $pdo->query("DESCRIBE visitor_sessions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>✅ Mise à jour terminée</h3>";
    echo "<p>La table visitor_sessions a été mise à jour avec les colonnes avancées :</p>";
    echo "<ul>";
    echo "<li><strong>device_model</strong> - Modèle spécifique du dispositif (iPhone 13, Galaxy S21, etc.)</li>";
    echo "<li><strong>browser_version</strong> - Version du navigateur (91.0.4472.124, etc.)</li>";
    echo "<li><strong>os_version</strong> - Version de l'OS (Windows 10, macOS 12, etc.)</li>";
    echo "<li><strong>architecture</strong> - Architecture (x64, x86, ARM)</li>";
    echo "<li><strong>engine</strong> - Moteur de rendu (Blink, Gecko, WebKit)</li>";
    echo "<li><strong>is_mobile</strong> - Indicateur mobile (0/1)</li>";
    echo "</ul>";
    echo "</div>";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur générale : " . $e->getMessage() . "</p>";
}

echo "<p><a href='dashboard.php' class='btn btn-primary'>📊 Voir le tableau de bord</a></p>";
?>

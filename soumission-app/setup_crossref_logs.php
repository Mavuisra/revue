<?php
// setup_crossref_logs.php - Créer la table pour les logs de dépôt Crossref
require 'includes/db.php';

echo "<h2>🔧 Configuration de la table des logs Crossref</h2>";

try {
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
    echo "<p>✅ Table 'crossref_deposits' créée avec succès</p>";
    
    // Vérifier la structure
    $stmt = $db->query("DESCRIBE crossref_deposits");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>📋 Structure de la table :</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<p><a href='index.php'>🏠 Retour à l'accueil</a></p>";
?> 
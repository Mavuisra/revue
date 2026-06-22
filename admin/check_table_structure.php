<?php
/**
 * Vérifier la structure des tables
 */

require_once __DIR__ . '/../config/database.php';

echo "<h1>🔍 Vérification de la structure des tables</h1>";
echo "<hr>";

try {
    // Vérifier la table email_campaigns
    echo "<h2>📧 Structure de la table email_campaigns</h2>";
    
    $stmt = $pdo->query("DESCRIBE email_campaigns");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($columns) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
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
    } else {
        echo "<p>❌ Table email_campaigns non trouvée</p>";
    }
    
    // Vérifier la table abandoned_purchases
    echo "<h2>🛒 Structure de la table abandoned_purchases</h2>";
    
    $stmt = $pdo->query("DESCRIBE abandoned_purchases");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($columns) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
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
    } else {
        echo "<p>❌ Table abandoned_purchases non trouvée</p>";
    }
    
    // Vérifier les données existantes
    echo "<h2>📊 Données existantes</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM abandoned_purchases");
    $abandonedCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p><strong>Achats abandonnés :</strong> $abandonedCount</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM email_campaigns");
    $campaignCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p><strong>Campagnes e-mail :</strong> $campaignCount</p>";
    
    if ($abandonedCount > 0) {
        echo "<h3>Détails des achats abandonnés :</h3>";
        $stmt = $pdo->query("SELECT id, user_id, article_id, article_title, status, purchase_started_at FROM abandoned_purchases ORDER BY id DESC LIMIT 5");
        $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>User ID</th><th>Article ID</th><th>Titre</th><th>Statut</th><th>Début</th></tr>";
        
        foreach ($purchases as $purchase) {
            echo "<tr>";
            echo "<td>" . $purchase['id'] . "</td>";
            echo "<td>" . $purchase['user_id'] . "</td>";
            echo "<td>" . $purchase['article_id'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($purchase['article_title'], 0, 30)) . "...</td>";
            echo "<td>" . $purchase['status'] . "</td>";
            echo "<td>" . $purchase['purchase_started_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>❌ Erreur</h4>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>














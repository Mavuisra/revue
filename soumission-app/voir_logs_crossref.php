<?php
// voir_logs_crossref.php - Visualisation des logs Crossref

require_once 'config/database.php';

echo "<h1>📊 Logs de dépôt Crossref</h1>";

try {
    $stmt = $pdo->query("SELECT * FROM crossref_deposits ORDER BY created_at DESC LIMIT 10");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($logs)) {
        echo "<p>Aucun log de dépôt trouvé.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Article ID</th><th>Succès</th><th>Code HTTP</th><th>Durée (ms)</th><th>Date</th><th>Actions</th>";
        echo "</tr>";
        
        foreach ($logs as $log) {
            $status_color = $log['success'] ? '#d4edda' : '#f8d7da';
            echo "<tr style='background: $status_color;'>";
            echo "<td>{$log['id']}</td>";
            echo "<td>{$log['article_id']}</td>";
            echo "<td>" . ($log['success'] ? '✅' : '❌') . "</td>";
            echo "<td>{$log['http_code']}</td>";
            echo "<td>{$log['duration']}</td>";
            echo "<td>{$log['created_at']}</td>";
            echo "<td>";
            echo "<details><summary>Détails</summary>";
            echo "<strong>Erreur:</strong> " . htmlspecialchars($log['error_message']) . "<br>";
            echo "<strong>Réponse:</strong> " . htmlspecialchars(substr($log['response'], 0, 200)) . "...<br>";
            echo "<strong>URL:</strong> " . htmlspecialchars($log['deposit_url']) . "<br>";
            echo "<strong>Fichier XML:</strong> " . htmlspecialchars($log['xml_file']) . "<br>";
            echo "</details>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p>Erreur: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='/soumission-app/test_publier_article.php'>← Retour au test</a></p>";
?> 
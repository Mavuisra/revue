<?php
require 'includes/db.php';

echo "<h2>📋 Liste des IDs d'articles disponibles</h2>";

try {
    $stmt = $db->query("SELECT id, titre, xml_filename FROM articles ORDER BY id DESC");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($articles)) {
        echo "<p>❌ Aucun article trouvé. <a href='soumettre.php'>Soumettez d'abord un article</a></p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f8f9fa;'>";
        echo "<th style='padding: 10px;'>ID</th>";
        echo "<th style='padding: 10px;'>Titre</th>";
        echo "<th style='padding: 10px;'>Fichier XML</th>";
        echo "<th style='padding: 10px;'>Actions</th>";
        echo "</tr>";
        
        foreach ($articles as $article) {
            echo "<tr>";
            echo "<td style='padding: 10px; font-weight: bold; color: #007bff;'>" . $article['id'] . "</td>";
            echo "<td style='padding: 10px;'>" . htmlspecialchars(substr($article['titre'], 0, 50)) . (strlen($article['titre']) > 50 ? '...' : '') . "</td>";
            echo "<td style='padding: 10px;'>" . ($article['xml_filename'] ?: 'Non généré') . "</td>";
            echo "<td style='padding: 10px;'>";
            echo "<a href='test_crossref_deposit.php?id=" . $article['id'] . "' style='background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; margin: 2px;'>🧪 Tester Crossref</a> ";
            echo "<a href='preview.php?id=" . $article['id'] . "' style='background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; margin: 2px;'>👁️ Voir</a>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>💡 Instructions :</h3>";
        echo "<ol>";
        echo "<li><strong>Choisissez un article</strong> dans la liste ci-dessus</li>";
        echo "<li><strong>Cliquez sur '🧪 Tester Crossref'</strong> pour tester le dépôt</li>";
        echo "<li><strong>Ou copiez l'ID</strong> et utilisez l'URL :</li>";
        echo "</ol>";
        echo "<p><code>http://localhost/soumission-app/test_crossref_deposit.php?id=VOTRE_ID</code></p>";
        
        echo "<h3>🔄 Exemple avec le premier article :</h3>";
        if (!empty($articles)) {
            $firstId = $articles[0]['id'];
            echo "<p><a href='test_crossref_deposit.php?id=$firstId' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>🧪 TESTER AVEC L'ID : $firstId</a></p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}

echo "<p><a href='index.php'>🏠 Retour à l'accueil</a></p>";
?> 
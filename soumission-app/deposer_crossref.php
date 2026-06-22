<?php
require 'includes/db.php';
require 'includes/crossref_config.php';

echo "<h1>🚀 Dépôt Crossref Manuel</h1>";

$id = $_GET['id'] ?? null;
if (!$id) {
    die("<div style='color: red; padding: 15px; border-radius: 5px;'>❌ ID manquant.</div>");
}

// 1. Récupérer l'article
try {
    $stmt = $db->prepare("SELECT * FROM articles WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        die("<div style='color: red; padding: 15px; border-radius: 5px;'>❌ Article introuvable.</div>");
    }
} catch (Exception $e) {
    die("<div style='color: red; padding: 15px; border-radius: 5px;'>❌ Erreur base de données : " . $e->getMessage() . "</div>");
}

// Afficher les informations de l'article
echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📄 Article à déposer :</h3>";
echo "<p><strong>Titre :</strong> " . htmlspecialchars($article['titre']) . "</p>";
echo "<p><strong>Auteur :</strong> " . htmlspecialchars($article['auteur']) . "</p>";
echo "<p><strong>DOI :</strong> <code>" . htmlspecialchars($article['doi']) . "</code></p>";
echo "<p><strong>Volume/Numéro :</strong> " . $article['volume'] . "/" . $article['numero'] . "</p>";
echo "</div>";

// Vérifier le fichier XML
$xmlFile = __DIR__ . '/crossref_exports/' . $article['xml_filename'];
if (!file_exists($xmlFile)) {
    die("<div style='color: red; padding: 15px; border-radius: 5px;'>❌ Fichier XML introuvable : " . htmlspecialchars($article['xml_filename']) . "</div>");
}

echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
echo "✅ Fichier XML trouvé : " . htmlspecialchars($article['xml_filename']) . " (" . number_format(filesize($xmlFile)) . " octets)";
echo "</div>";

// 2. Déterminer l'URL selon le mode
$url = CROSSREF_TEST_MODE
    ? 'https://test.crossref.org/servlet/deposit'
    : 'https://doi.crossref.org/servlet/deposit';

echo "<div style='background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
echo "<strong>🌐 URL :</strong> " . htmlspecialchars($url) . "<br>";
echo "<strong>🔐 Login :</strong> " . htmlspecialchars(CROSSREF_LOGIN) . "<br>";
echo "<strong>📊 Mode :</strong> " . (CROSSREF_TEST_MODE ? 'TEST' : 'PRODUCTION');
echo "</div>";

// 3. Préparer l'envoi
echo "<h3>📤 Envoi en cours...</h3>";

$startTime = microtime(true);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_USERPWD, CROSSREF_LOGIN . ':' . CROSSREF_PASSWORD);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'operation' => 'doMDUpload',
    'login_id' => CROSSREF_LOGIN,
    'login_passwd' => CROSSREF_PASSWORD,
    'fname' => new CURLFile($xmlFile)
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

$duration = round((microtime(true) - $startTime) * 1000);

// 4. Analyse de la réponse
echo "<div style='background: " . ($httpCode === 200 ? '#d4edda' : '#f8d7da') . "; padding: 15px; border-radius: 5px; margin: 15px 0;'>";

if ($error) {
    echo "<h3>❌ Erreur cURL</h3>";
    echo "<p><strong>Erreur :</strong> " . htmlspecialchars($error) . "</p>";
} elseif ($httpCode === 200 && stripos($response, 'success') !== false) {
    echo "<h3>🎉 Dépôt Crossref réussi !</h3>";
    echo "<p><strong>Code HTTP :</strong> $httpCode</p>";
    echo "<p><strong>Durée :</strong> {$duration}ms</p>";
    echo "<p><strong>Réponse :</strong></p>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto;'>" . htmlspecialchars($response) . "</pre>";

    // Enregistrer le succès en base
    try {
        $db->prepare("UPDATE articles SET statut_doi = 'déposé' WHERE id = :id")->execute(['id' => $id]);
        echo "<p>✅ Statut mis à jour en base de données</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ Erreur mise à jour statut : " . $e->getMessage() . "</p>";
    }
} else {
    echo "<h3>❌ Échec du dépôt</h3>";
    echo "<p><strong>Code HTTP :</strong> $httpCode</p>";
    echo "<p><strong>Durée :</strong> {$duration}ms</p>";
    
    if ($httpCode === 401) {
        echo "<p style='color: #856404; background: #fff3cd; padding: 10px; border-radius: 4px;'>";
        echo "🔐 <strong>Authentification échouée :</strong> Evans doit activer l'environnement TEST pour votre compte.";
        echo "</p>";
    }
    
    echo "<p><strong>Réponse :</strong></p>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto;'>" . htmlspecialchars($response) . "</pre>";
}

echo "</div>";

// 5. Enregistrer le log
try {
    // Vérifier si la table des logs existe
    $stmt = $db->query("SHOW TABLES LIKE 'crossref_deposits'");
    if ($stmt->rowCount() > 0) {
        $logStmt = $db->prepare("INSERT INTO crossref_deposits 
            (article_id, http_code, success, error_message, response, duration, deposit_url, login_format) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $logStmt->execute([
            $id,
            $httpCode,
            ($httpCode === 200 && stripos($response, 'success') !== false) ? 1 : 0,
            $error ?: ($httpCode === 401 ? 'Authentification requise' : 'Échec du dépôt'),
            substr($response, 0, 5000),
            $duration,
            $url,
            CROSSREF_LOGIN
        ]);
        
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ Log enregistré dans crossref_deposits";
        echo "</div>";
    }
} catch (Exception $e) {
    echo "<div style='color: orange; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "⚠️ Erreur log : " . $e->getMessage();
    echo "</div>";
}

// 6. Liens de navigation
echo "<div style='text-align: center; margin: 30px 0;'>";
echo "<a href='liste_articles.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin: 5px;'>📋 Retour à la liste</a>";
echo "<a href='crossref_logs.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin: 5px;'>📊 Voir les logs</a>";
echo "<a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin: 5px;'>🏠 Accueil</a>";
echo "</div>";
?>

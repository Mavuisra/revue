<?php
/**
 * Diagnostic complet du dépôt Crossref en production
 * Teste différentes URLs et méthodes pour identifier la bonne configuration
 */

require_once 'includes/crossref_config.php';
require_once 'includes/crossref_deposit.php';
require_once 'CrossrefXMLGenerator.php';

echo "<h1>🔍 Diagnostic complet du dépôt Crossref</h1>";
echo "<p><strong>Objectif :</strong> Identifier la bonne URL et méthode pour le dépôt en production</p>";
echo "<hr>";

// Configuration
echo "<h2>⚙️ Configuration actuelle</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
echo "<p><strong>Login :</strong> luyeyejosue@gmail.com</p>";
echo "<p><strong>Mode :</strong> PRODUCTION</p>";
echo "<p><strong>URL actuelle :</strong> doi.crossref.org/servlet/deposit</p>";
echo "</div>";

// Créer un XML de test simple
$testData = [
    'id' => 'diagnostic_' . time(),
    'title' => 'Test Diagnostic - Congo-Afrique',
    'author_firstname' => 'Test',
    'author_lastname' => 'User',
    'author_email' => 'test@example.com',
    'author_affiliation' => 'Test Affiliation',
    'author_orcid' => '',
    'abstract' => 'Test de diagnostic pour identifier la bonne configuration de dépôt.',
    'keywords' => 'test, diagnostic',
    'language' => 'fr',
    'article_type' => 'research-article',
    'license' => '',
    'doi' => '10.64065/congoafrique.2025.diag' . rand(100, 999),
    'url' => 'https://congoafrique.cd/test',
    'volume' => 64,
    'issue' => 592,
    'date_pub' => '2025-06-16',
    'first_page' => 119,
    'last_page' => 138,
    'pdf_file' => 'test_article.pdf'
];

// Générer le XML
$generator = new CrossrefXMLGenerator($testData);
$xmlFile = $generator->generate();

echo "<h2>📄 XML de test généré</h2>";
echo "<p style='color: green;'>✅ XML généré : " . basename($xmlFile) . "</p>";

// URLs à tester
$urls_to_test = [
    'https://doi.crossref.org/servlet/deposit' => 'URL actuelle (ne fonctionne pas)',
    'https://doi.crossref.org/deposit' => 'URL simplifiée',
    'https://doi.crossref.org/servlet/submission' => 'URL submission',
    'https://doi.crossref.org/servlet/query' => 'URL query (pour test)',
    'https://doi.crossref.org/servlet/useragent' => 'URL useragent (pour test)',
    'https://test.crossref.org/servlet/deposit' => 'URL test (pour comparaison)',
    'https://test.crossref.org/deposit' => 'URL test simplifiée'
];

// Méthodes à tester
$methods_to_test = [
    'POST' => 'Méthode POST standard',
    'PUT' => 'Méthode PUT alternative'
];

echo "<h2>🧪 Tests des URLs et méthodes</h2>";

$results = [];

foreach ($urls_to_test as $url => $description) {
    echo "<h3>🔗 Test de : $description</h3>";
    echo "<p><strong>URL :</strong> $url</p>";
    
    foreach ($methods_to_test as $method => $method_desc) {
        echo "<h4>📤 Méthode : $method_desc</h4>";
        
        try {
            $crossrefDeposit = new CrossrefDeposit('luyeyejosue@gmail.com', CROSSREF_PASSWORD, false);
            
            // Modifier temporairement l'URL pour le test
            $original_url = $crossrefDeposit->getDepositUrl();
            $crossrefDeposit->setDepositUrl($url);
            
            $result = $crossrefDeposit->deposit($xmlFile, $method);
            
            $status_color = $result['success'] ? '#d4edda' : '#f8d7da';
            $status_icon = $result['success'] ? '✅' : '❌';
            
            echo "<div style='background: $status_color; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "<p><strong>$status_icon Résultat :</strong> " . ($result['success'] ? 'Succès' : 'Échec') . "</p>";
            echo "<p><strong>Code HTTP :</strong> " . $result['http_code'] . "</p>";
            echo "<p><strong>Durée :</strong> " . $result['duration'] . "ms</p>";
            
            if ($result['error']) {
                echo "<p><strong>Erreur :</strong> " . $result['error'] . "</p>";
            }
            
            // Analyser la réponse
            $response = $result['response'];
            $is_html = stripos($response, '<html') !== false || stripos($response, '<!DOCTYPE') !== false;
            $is_xml = stripos($response, '<?xml') !== false;
            $has_success = stripos($response, 'SUCCESS') !== false;
            $has_batch_id = stripos($response, 'batch_id') !== false;
            $has_welcome = stripos($response, 'Welcome to Crossref') !== false;
            
            echo "<p><strong>Type de réponse :</strong> ";
            if ($is_html) echo "HTML (page web)";
            elseif ($is_xml) echo "XML (réponse API)";
            else echo "Texte brut";
            echo "</p>";
            
            if ($has_success) echo "<p style='color: green;'>✅ Contient 'SUCCESS'</p>";
            if ($has_batch_id) echo "<p style='color: green;'>✅ Contient 'batch_id'</p>";
            if ($has_welcome) echo "<p style='color: red;'>❌ Page d'accueil Crossref</p>";
            
            echo "</div>";
            
            // Stocker le résultat
            $results[] = [
                'url' => $url,
                'method' => $method,
                'description' => $description,
                'success' => $result['success'],
                'http_code' => $result['http_code'],
                'is_xml' => $is_xml,
                'has_success' => $has_success,
                'has_batch_id' => $has_batch_id
            ];
            
        } catch (Exception $e) {
            echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
            echo "<p><strong>❌ Exception :</strong> " . $e->getMessage() . "</p>";
            echo "</div>";
        }
    }
}

// Nettoyer le fichier temporaire
unlink($xmlFile);

// Résumé des résultats
echo "<h2>📊 Résumé des tests</h2>";

$working_configs = array_filter($results, function($r) {
    return $r['success'] && $r['is_xml'] && $r['has_success'];
});

if (!empty($working_configs)) {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🎉 Configurations fonctionnelles trouvées :</h3>";
    foreach ($working_configs as $config) {
        echo "<p><strong>✅ {$config['description']}</strong></p>";
        echo "<p>URL: {$config['url']} | Méthode: {$config['method']}</p>";
    }
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>⚠️ Aucune configuration fonctionnelle trouvée</h3>";
    echo "<p>Cela peut indiquer :</p>";
    echo "<ul>";
    echo "<li>Problème avec les identifiants de connexion</li>";
    echo "<li>Permissions insuffisantes sur le compte</li>";
    echo "<li>URL de dépôt incorrecte</li>";
    echo "<li>Problème avec le format XML</li>";
    echo "</ul>";
    echo "</div>";
}

echo "<h3>🔍 Recommandations :</h3>";
echo "<ol>";
echo "<li><strong>Vérifier les identifiants :</strong> Contacter Crossref pour confirmer les permissions</li>";
echo "<li><strong>Documentation Crossref :</strong> Consulter la documentation officielle pour l'URL correcte</li>";
echo "<li><strong>Mode test :</strong> Tester d'abord en mode test pour valider le format</li>";
echo "<li><strong>Support Crossref :</strong> Contacter le support technique de Crossref</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='index.php'>🏠 Retour à l'accueil</a></p>";
?> 
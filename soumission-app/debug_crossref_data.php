<?php
require_once 'CrossrefXMLGenerator.php';
require_once 'includes/crossref_config.php';
require_once 'includes/crossref_deposit.php';

echo "🔍 DEBUG COMPLET : DONNÉES ENVOYÉES CHEZ CROSSREF\n";
echo "================================================\n\n";

// 1. DONNÉES D'ENTRÉE (ce que vous fournissez)
echo "📥 DONNÉES D'ENTRÉE (ce que vous fournissez) :\n";
echo "-----------------------------------------------\n";

$testArticle = [
    'id' => 'TEST_' . time(),
    'title' => 'Transformation économique en Afrique centrale: étude de cas du Congo',
    'author_firstname' => 'Israël',
    'author_lastname' => 'Mavu',
    'author_affiliation' => 'Congo-Afrique, Centre d\'Études Sociales et Politiques',
    'doi' => '10.64065/congo-afrique.2025.60.550.' . rand(100, 999),
    'url' => 'https://congoafrique.cd/article/' . rand(100, 999),
    'volume' => '60',
    'issue' => '550',
    'date_pub' => '2025-08-18',
    'first_page' => '101',
    'last_page' => '120'
];

foreach ($testArticle as $key => $value) {
    echo "- {$key}: {$value}\n";
}

echo "\n";

// 2. GÉNÉRATION DU XML
echo "📋 GÉNÉRATION DU XML CROSSREF :\n";
echo "--------------------------------\n";

$generator = new CrossrefXMLGenerator($testArticle, 'crossref_exports/');
$xmlFile = $generator->generate();

echo "✅ Fichier XML généré : " . basename($xmlFile) . "\n";
echo "📁 Chemin complet : " . realpath($xmlFile) . "\n";
echo "📏 Taille : " . number_format(filesize($xmlFile)) . " octets\n\n";

// 3. CONTENU COMPLET DU XML
echo "📄 CONTENU COMPLET DU XML ENVOYÉ CHEZ CROSSREF :\n";
echo "================================================\n";

$xmlContent = file_get_contents($xmlFile);
echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #dee2e6; max-height: 600px; overflow-y: auto; font-family: monospace; font-size: 12px;'>";
echo htmlspecialchars($xmlContent);
echo "</pre>\n\n";

// 4. ANALYSE DES ÉLÉMENTS CLÉS
echo "🔑 ANALYSE DES ÉLÉMENTS CLÉS :\n";
echo "------------------------------\n";

// Batch ID
preg_match('/<doi_batch_id>(.*?)<\/doi_batch_id>/i', $xmlContent, $batchMatches);
$batchId = $batchMatches[1] ?? 'Non trouvé';
echo "🎯 Batch ID: {$batchId}\n";

// Timestamp
preg_match('/<timestamp>(.*?)<\/timestamp>/i', $xmlContent, $timestampMatches);
$timestamp = $timestampMatches[1] ?? 'Non trouvé';
echo "⏰ Timestamp: {$timestamp}\n";

// DOI
preg_match('/<doi>(.*?)<\/doi>/i', $xmlContent, $doiMatches);
$doi = $doiMatches[1] ?? 'Non trouvé';
echo "🔗 DOI: {$doi}\n";

// Titre
preg_match('/<title>(.*?)<\/title>/i', $xmlContent, $titleMatches);
$title = $titleMatches[1] ?? 'Non trouvé';
echo "📝 Titre: {$title}\n";

// Auteur
preg_match('/<given_name>(.*?)<\/given_name>/i', $xmlContent, $firstNameMatches);
preg_match('/<surname>(.*?)<\/surname>/i', $xmlContent, $lastNameMatches);
$firstName = $firstNameMatches[1] ?? 'Non trouvé';
$lastName = $lastNameMatches[1] ?? 'Non trouvé';
echo "👤 Auteur: {$firstName} {$lastName}\n";

// Volume/Numéro
preg_match('/<volume>(.*?)<\/volume>/i', $xmlContent, $volumeMatches);
preg_match('/<issue>(.*?)<\/issue>/i', $xmlContent, $issueMatches);
$volume = $volumeMatches[1] ?? 'Non trouvé';
$issue = $issueMatches[1] ?? 'Non trouvé';
echo "📚 Volume/Numéro: {$volume}/{$issue}\n";

// Pages
preg_match('/<first_page>(.*?)<\/first_page>/i', $xmlContent, $firstPageMatches);
preg_match('/<last_page>(.*?)<\/last_page>/i', $xmlContent, $lastPageMatches);
$firstPage = $firstPageMatches[1] ?? 'Non trouvé';
$lastPage = $lastPageMatches[1] ?? 'Non trouvé';
echo "📄 Pages: {$firstPage}-{$lastPage}\n";

echo "\n";

// 5. CONFIGURATION CROSSREF
echo "⚙️ CONFIGURATION CROSSREF :\n";
echo "---------------------------\n";
echo "🔐 Login: " . CROSSREF_LOGIN . "\n";
echo "🌐 Mode: " . (CROSSREF_TEST_MODE ? 'TEST' : 'PRODUCTION') . "\n";
echo "📤 URL: " . (CROSSREF_TEST_MODE ? 'https://test.crossref.org' : 'https://doi.crossref.org') . "\n\n";

// 6. TEST DE SOUMISSION (optionnel)
echo "🚀 TEST DE SOUMISSION CHEZ CROSSREF :\n";
echo "-------------------------------------\n";

echo "Voulez-vous tester la soumission ? (y/n): ";
$handle = fopen("php://stdin", "r");
$input = trim(fgets($handle));
fclose($handle);

if (strtolower($input) === 'y') {
    echo "📤 Envoi en cours...\n";
    
    $deposit = new CrossrefDeposit(CROSSREF_LOGIN, CROSSREF_PASSWORD, CROSSREF_TEST_MODE);
    $result = $deposit->deposit($xmlFile);
    
    echo "\n📊 RÉSULTAT DE LA SOUMISSION :\n";
    echo "-------------------------------\n";
    echo ($result['success'] ? "🎉 SUCCÈS\n" : "❌ ÉCHEC\n");
    echo "HTTP: {$result['http_code']} | Durée: {$result['duration']}ms\n";
    echo "URL: {$result['url']}\n";
    
    if (!empty($result['error'])) {
        echo "Erreur: {$result['error']}\n";
    }
    
    echo "\n🖨️ Réponse Crossref:\n";
    echo substr($result['response'], 0, 1000) . "\n";
} else {
    echo "⏭️ Test de soumission ignoré\n";
}

echo "\n🧹 NETTOYAGE :\n";
echo "---------------\n";
echo "Le fichier XML reste disponible pour inspection :\n";
echo "📁 " . realpath($xmlFile) . "\n";
echo "Vous pouvez l'ouvrir dans un éditeur de texte pour voir le contenu exact.\n";

echo "\n🎯 RÉSUMÉ :\n";
echo "-----------\n";
echo "✅ Toutes les données sont affichées ci-dessus\n";
echo "✅ Le XML complet est visible\n";
echo "✅ Les éléments clés sont analysés\n";
echo "✅ Vous savez exactement ce qui va chez Crossref !\n";
?>


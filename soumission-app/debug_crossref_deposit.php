<?php
// debug_crossref_deposit.php - Diagnostic détaillé du dépôt Crossref
require_once 'includes/crossref_config.php';

echo "<h1>🔬 Diagnostic Dépôt Crossref</h1>";
echo "<p><strong>Analyse détaillée du problème de dépôt</strong></p>";

echo "<h2>📋 Configuration Actuelle</h2>";
echo "<ul>";
echo "<li><strong>Login ID:</strong> " . CROSSREF_LOGIN . "</li>";
echo "<li><strong>Mot de passe:</strong> " . str_repeat('*', strlen(CROSSREF_PASSWORD)) . " (" . strlen(CROSSREF_PASSWORD) . " caractères)</li>";
echo "<li><strong>Mode test:</strong> " . (CROSSREF_TEST_MODE ? 'OUI (Sandbox)' : 'NON (Production)') . "</li>";
echo "</ul>";

// URLs à tester
$testUrl = "https://test.crossref.org/servlet/deposit";
$prodUrl = "https://doi.crossref.org/servlet/deposit";
$targetUrl = CROSSREF_TEST_MODE ? $testUrl : $prodUrl;

echo "<h2>🌐 Test de Connectivité</h2>";
echo "<strong>URL cible:</strong> $targetUrl<br>";

// Test 1: Ping simple
echo "<h3>1️⃣ Test de base (GET)</h3>";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Debug v1.0');
curl_setopt($ch, CURLOPT_HEADER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo "❌ <strong>Erreur cURL:</strong> $curlError<br>";
} else {
    echo "✅ <strong>Connexion réussie</strong><br>";
    echo "📤 <strong>Code HTTP:</strong> $httpCode<br>";
    echo "🔗 <strong>URL effective:</strong> $effectiveUrl<br>";
    
    // Analyser les headers
    $headerEnd = strpos($response, "\r\n\r\n");
    $headers = substr($response, 0, $headerEnd);
    $body = substr($response, $headerEnd + 4);
    
    echo "<h4>📋 Headers de réponse:</h4>";
    echo "<pre style='background:#f5f5f5; padding:10px; max-height:200px; overflow-y:auto;'>";
    echo htmlspecialchars($headers);
    echo "</pre>";
    
    echo "<h4>📄 Début du contenu (200 premiers caractères):</h4>";
    echo "<pre style='background:#f5f5f5; padding:10px;'>";
    echo htmlspecialchars(substr($body, 0, 200)) . "...";
    echo "</pre>";
}

// Test 2: Test POST minimal
echo "<h3>2️⃣ Test POST avec authentification</h3>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'operation' => 'doMDUpload',
    'login_id' => CROSSREF_LOGIN,
    'login_passwd' => CROSSREF_PASSWORD
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Debug v1.0');
curl_setopt($ch, CURLOPT_HEADER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo "❌ <strong>Erreur cURL:</strong> $curlError<br>";
} else {
    echo "✅ <strong>Requête POST envoyée</strong><br>";
    echo "📤 <strong>Code HTTP:</strong> $httpCode<br>";
    echo "🔗 <strong>URL effective:</strong> $effectiveUrl<br>";
    
    // Analyser la réponse
    $headerEnd = strpos($response, "\r\n\r\n");
    $headers = substr($response, 0, $headerEnd);
    $body = substr($response, $headerEnd + 4);
    
    echo "<h4>📋 Headers de réponse:</h4>";
    echo "<pre style='background:#f5f5f5; padding:10px; max-height:200px; overflow-y:auto;'>";
    echo htmlspecialchars($headers);
    echo "</pre>";
    
    // Analyser le type de réponse
    if (stripos($body, '<!DOCTYPE html>') !== false || stripos($body, '<html') !== false) {
        echo "⚠️ <strong>Réponse HTML détectée</strong> - Crossref redirige vers l'interface web<br>";
        
        if (stripos($body, 'login') !== false) {
            echo "🔐 <strong>Page de connexion détectée</strong> - Problème d'authentification<br>";
        }
        
        echo "<h4>📄 Contenu HTML (500 premiers caractères):</h4>";
        echo "<pre style='background:#fff3cd; padding:10px; max-height:300px; overflow-y:auto;'>";
        echo htmlspecialchars(substr($body, 0, 500)) . "...";
        echo "</pre>";
        
    } elseif (stripos($body, 'SUCCESS') !== false) {
        echo "✅ <strong>Réponse de succès détectée</strong><br>";
        echo "<pre style='background:#d4edda; padding:10px;'>";
        echo htmlspecialchars($body);
        echo "</pre>";
        
    } elseif (stripos($body, 'ERROR') !== false || stripos($body, 'FAILURE') !== false) {
        echo "❌ <strong>Erreur Crossref détectée</strong><br>";
        echo "<pre style='background:#f8d7da; padding:10px;'>";
        echo htmlspecialchars($body);
        echo "</pre>";
        
    } else {
        echo "❓ <strong>Réponse inconnue</strong><br>";
        echo "<pre style='background:#f5f5f5; padding:10px; max-height:300px; overflow-y:auto;'>";
        echo htmlspecialchars(substr($body, 0, 1000));
        echo "</pre>";
    }
}

// Test 3: Créer un XML minimal pour test
echo "<h3>3️⃣ Test avec XML minimal</h3>";

$testXml = '<?xml version="1.0" encoding="UTF-8"?>
<doi_batch version="4.4.2" xmlns="http://www.crossref.org/schema/4.4.2" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.crossref.org/schema/4.4.2 http://www.crossref.org/schema/deposit/crossref4.4.2.xsd">
  <head>
    <doi_batch_id>debug_test_' . time() . '</doi_batch_id>
    <timestamp>' . date("YmdHis") . '000</timestamp>
    <depositor>
      <depositor_name>' . CROSSREF_LOGIN . ':cspe</depositor_name>
      <email_address>' . CROSSREF_LOGIN . '</email_address>
    </depositor>
    <registrant>WEB-FORM</registrant>
  </head>
  <body>
    <journal>
      <journal_metadata>
        <full_title>Congo-Afrique</full_title>
        <abbrev_title>CA</abbrev_title>
      </journal_metadata>
      <journal_issue>
        <publication_date media_type="online">
          <month>06</month>
          <day>18</day>
          <year>2025</year>
        </publication_date>
        <journal_volume>
          <volume>64</volume>
        </journal_volume>
        <issue>999</issue>
      </journal_issue>
    </journal>
  </body>
</doi_batch>';

$tempFile = tempnam(sys_get_temp_dir(), 'crossref_debug_');
file_put_contents($tempFile, $testXml);

echo "📄 <strong>XML de test créé:</strong> " . basename($tempFile) . "<br>";
echo "📏 <strong>Taille:</strong> " . filesize($tempFile) . " octets<br>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, [
    'operation' => 'doMDUpload',
    'login_id' => CROSSREF_LOGIN,
    'login_passwd' => CROSSREF_PASSWORD,
    'fname' => new CURLFile($tempFile, 'application/xml', 'test.xml')
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 60);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Debug v1.0');

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
$curlError = curl_error($ch);
curl_close($ch);

unlink($tempFile);

if ($curlError) {
    echo "❌ <strong>Erreur cURL:</strong> $curlError<br>";
} else {
    echo "📤 <strong>Code HTTP:</strong> $httpCode<br>";
    echo "🔗 <strong>URL effective:</strong> $effectiveUrl<br>";
    
    if (stripos($response, '<!DOCTYPE html>') !== false) {
        echo "⚠️ <strong>Réponse HTML reçue</strong> - Problème d'authentification ou de configuration<br>";
        
        // Extraire le titre de la page si possible
        if (preg_match('/<title>(.*?)<\/title>/i', $response, $matches)) {
            echo "📑 <strong>Titre de la page:</strong> " . htmlspecialchars($matches[1]) . "<br>";
        }
        
    } elseif (stripos($response, 'SUCCESS') !== false) {
        echo "✅ <strong>SUCCÈS!</strong> Dépôt accepté par Crossref<br>";
        echo "<pre style='background:#d4edda; padding:10px;'>";
        echo htmlspecialchars($response);
        echo "</pre>";
        
    } else {
        echo "📄 <strong>Réponse Crossref:</strong><br>";
        echo "<pre style='background:#f5f5f5; padding:10px; max-height:400px; overflow-y:auto;'>";
        echo htmlspecialchars($response);
        echo "</pre>";
    }
}

echo "<h2>💡 Diagnostic</h2>";

if (stripos($response ?? '', '<!DOCTYPE html>') !== false) {
    echo "<div style='background:#fff3cd; padding:15px; border:1px solid #ffeaa7; border-radius:5px;'>";
    echo "<h3>🔍 Problème identifié : Interface Web au lieu d'API</h3>";
    echo "<p><strong>Cause:</strong> Crossref redirige vers l'interface web au lieu de traiter la requête API.</p>";
    echo "<h4>Solutions:</h4>";
    echo "<ul>";
    echo "<li>🔑 Vos identifiants fonctionnent pour l'interface web mais pas pour l'API automatique</li>";
    echo "<li>📧 <strong>Contactez Crossref</strong> pour activer l'accès API de dépôt automatique</li>";
    echo "<li>🌐 En attendant, utilisez le dépôt manuel via leur interface web</li>";
    echo "</ul>";
    echo "</div>";
} elseif (isset($httpCode) && $httpCode == 401) {
    echo "<div style='background:#f8d7da; padding:15px; border:1px solid #f5c6cb; border-radius:5px;'>";
    echo "<h3>🔐 Problème d'authentification</h3>";
    echo "<p>Vos identifiants sont rejetés par Crossref.</p>";
    echo "</div>";
} elseif (isset($httpCode) && $httpCode == 200 && stripos($response ?? '', 'SUCCESS') !== false) {
    echo "<div style='background:#d4edda; padding:15px; border:1px solid #c3e6cb; border-radius:5px;'>";
    echo "<h3>✅ Connexion fonctionnelle!</h3>";
    echo "<p>Votre configuration Crossref fonctionne correctement.</p>";
    echo "</div>";
} else {
    echo "<div style='background:#d1ecf1; padding:15px; border:1px solid #bee5eb; border-radius:5px;'>";
    echo "<h3>❓ Résultat incertain</h3>";
    echo "<p>Le test n'a pas donné de résultat concluant. Consultez les détails ci-dessus.</p>";
    echo "</div>";
}

echo "<h3>📞 Support</h3>";
echo "<p>Si le problème persiste, contactez le support Crossref avec ces informations:</p>";
echo "<ul>";
echo "<li><strong>Compte:</strong> " . CROSSREF_LOGIN . "</li>";
echo "<li><strong>Type de requête:</strong> API Deposit (doMDUpload)</li>";
echo "<li><strong>URL utilisée:</strong> $targetUrl</li>";
echo "<li><strong>User-Agent:</strong> Congo-Afrique Debug v1.0</li>";
echo "</ul>";
?> 
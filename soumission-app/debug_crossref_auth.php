<?php
// debug_crossref_auth.php - Diagnostic d'authentification Crossref
require_once 'includes/crossref_config.php';

echo "<h1>🔍 Diagnostic Authentification Crossref</h1>";

// Test 1: Vérification des constantes
echo "<h2>1️⃣ Vérification Configuration</h2>";
echo "<ul>";
echo "<li><strong>CROSSREF_LOGIN défini:</strong> " . (defined('CROSSREF_LOGIN') ? '✅ OUI' : '❌ NON') . "</li>";
echo "<li><strong>CROSSREF_PASSWORD défini:</strong> " . (defined('CROSSREF_PASSWORD') ? '✅ OUI' : '❌ NON') . "</li>";
echo "<li><strong>Login ID:</strong> " . CROSSREF_LOGIN . "</li>";
echo "<li><strong>Mot de passe:</strong> " . str_repeat('*', strlen(CROSSREF_PASSWORD)) . " (" . strlen(CROSSREF_PASSWORD) . " caractères)</li>";
echo "<li><strong>Mode test:</strong> " . (CROSSREF_TEST_MODE ? '🧪 TEST (sandbox)' : '🚀 PRODUCTION') . "</li>";
echo "</ul>";

// Test 2: Format du login_id selon la documentation
echo "<h2>2️⃣ Formats de Login Possibles</h2>";
echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>Selon la documentation Crossref, le login_id peut être :</strong></p>";
echo "<ul>";
echo "<li><strong>Identifiants partagés :</strong> juste le nom d'utilisateur</li>";
echo "<li><strong>Identifiants personnels :</strong> email@address.com/role</li>";
echo "</ul>";
echo "<p><strong>Votre format actuel :</strong> " . CROSSREF_LOGIN . "</p>";
echo "</div>";

// Test 3: Tests d'authentification multiples
echo "<h2>3️⃣ Tests d'Authentification</h2>";

$testConfigs = [
    [
        'name' => 'Configuration actuelle',
        'login' => CROSSREF_LOGIN,
        'password' => CROSSREF_PASSWORD
    ],
    [
        'name' => 'Sans domaine email (si applicable)',
        'login' => strpos(CROSSREF_LOGIN, '@') ? explode('@', CROSSREF_LOGIN)[0] : CROSSREF_LOGIN,
        'password' => CROSSREF_PASSWORD
    ]
];

foreach ($testConfigs as $index => $config) {
    echo "<h3>Test " . ($index + 1) . ": " . $config['name'] . "</h3>";
    echo "<p><strong>Login testé:</strong> " . $config['login'] . "</p>";
    
    // Test de connexion basique
    $testUrl = CROSSREF_TEST_MODE ? "https://test.crossref.org/servlet/deposit" : "https://doi.crossref.org/servlet/deposit";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $testUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, [
        'operation' => 'doMDUpload',
        'login_id' => $config['login'],
        'login_passwd' => $config['password'],
        'fname' => new CURLFile(__FILE__) // Fichier bidon pour test
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Debug v1.0');
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        echo "<div style='background: #f8d7da; padding: 10px; border-radius: 5px;'>";
        echo "❌ <strong>Erreur CURL:</strong> " . $curlError;
        echo "</div>";
    } else {
        $statusColor = $httpCode == 200 ? '#d4edda' : '#f8d7da';
        $statusIcon = $httpCode == 200 ? '✅' : '❌';
        
        echo "<div style='background: $statusColor; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "$statusIcon <strong>Code HTTP:</strong> $httpCode<br>";
        
        if ($httpCode == 401) {
            echo "<strong>Diagnostic:</strong> Identifiants refusés par Crossref<br>";
        } elseif ($httpCode == 200) {
            echo "<strong>Diagnostic:</strong> Authentification réussie !<br>";
        } elseif ($httpCode == 400) {
            echo "<strong>Diagnostic:</strong> Authentification OK, mais fichier invalide (normal pour ce test)<br>";
        }
        
        // Afficher extrait de la réponse
        if (!empty($response)) {
            echo "<strong>Réponse (extrait):</strong><br>";
            echo "<pre style='background: white; padding: 5px; max-height: 100px; overflow-y: auto;'>";
            echo htmlspecialchars(substr($response, 0, 300));
            echo "</pre>";
        }
        echo "</div>";
    }
}

// Test 4: Vérification de l'environnement
echo "<h2>4️⃣ Environnement Technique</h2>";
echo "<ul>";
echo "<li><strong>PHP cURL:</strong> " . (extension_loaded('curl') ? '✅ Activé' : '❌ Désactivé') . "</li>";
echo "<li><strong>PHP OpenSSL:</strong> " . (extension_loaded('openssl') ? '✅ Activé' : '❌ Désactivé') . "</li>";
echo "<li><strong>Version PHP:</strong> " . PHP_VERSION . "</li>";
echo "</ul>";

// Test 5: Instructions de résolution
echo "<h2>5️⃣ Instructions de Résolution</h2>";
echo "<div style='background: #e2f3ff; border: 1px solid #b8daff; padding: 15px; border-radius: 5px;'>";
echo "<h4>🔧 Actions à effectuer :</h4>";
echo "<ol>";
echo "<li><strong>Vérifiez vos identifiants</strong> sur le portail Crossref membre</li>";
echo "<li><strong>Testez d'abord en mode TEST</strong> (CROSSREF_TEST_MODE = true)</li>";
echo "<li><strong>Contactez Crossref</strong> pour confirmer l'activation de votre compte</li>";
echo "<li><strong>Vérifiez le format de votre login_id</strong> selon votre type de compte</li>";
echo "</ol>";

echo "<h4>📞 Contact Crossref :</h4>";
echo "<ul>";
echo "<li><strong>Email support :</strong> support@crossref.org</li>";
echo "<li><strong>Documentation :</strong> <a href='https://www.crossref.org/documentation/member-setup/account-credentials/'>Account Credentials</a></li>";
echo "</ul>";
echo "</div>";

echo "<p style='margin-top: 30px;'><a href='index.php'>🏠 Retour à l'accueil</a></p>";
?> 
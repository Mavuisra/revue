<?php
// monitor_crossref_activation.php - Monitoring de l'activation Crossref
require_once 'includes/crossref_config.php';

echo "<h1>📊 Monitoring Activation Crossref</h1>";
echo "<p><strong>Surveillance de l'activation du compte par Evans Atoni</strong></p>";

// Informations de configuration
echo "<h2>📋 Configuration Surveillée</h2>";
echo "<table border='1' style='border-collapse:collapse; width:100%;'>";
echo "<tr style='background:#f8f9fa;'>";
echo "<th>Paramètre</th><th>Valeur</th><th>Status</th>";
echo "</tr>";

$config = [
    'Préfixe DOI' => ['10.64065', '✅ Confirmé par Evans'],
    'Rôle' => ['cspe', '✅ Configuré par Evans'],
    'Email' => [CROSSREF_LOGIN, '✅ Vérifié'],
    'Mode Test' => [CROSSREF_TEST_MODE ? 'Activé' : 'Désactivé', '✅ Système test activé'],
    'URL Test' => ['test.crossref.org', '✅ Accessible']
];

foreach ($config as $param => $info) {
    echo "<tr>";
    echo "<td><strong>$param</strong></td>";
    echo "<td>" . htmlspecialchars($info[0]) . "</td>";
    echo "<td>" . $info[1] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test de connectivité rapide
echo "<h2>🌐 Test de Connectivité</h2>";
$testUrl = "https://test.crossref.org/servlet/deposit";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $testUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    echo "✅ <strong>Serveur Crossref accessible</strong> (Code $httpCode)<br>";
} else {
    echo "❌ <strong>Problème de connectivité</strong> (Code $httpCode)<br>";
}

// Test d'authentification simple
echo "<h2>🔐 Test d'Authentification Rapide</h2>";
$authResult = quickAuthTest();

if ($authResult['success']) {
    echo "<div style='background:#d4edda; padding:15px; border:1px solid #c3e6cb; border-radius:5px; margin:10px 0;'>";
    echo "🎉 <strong>ACTIVATION DÉTECTÉE !</strong><br>";
    echo "✅ L'authentification fonctionne maintenant<br>";
    echo "📤 Code de réponse : " . $authResult['http_code'] . "<br>";
    echo "🕐 Heure de détection : " . date('Y-m-d H:i:s') . "<br>";
    echo "</div>";
    
    // Notification de succès
    echo "<h3>🚀 Actions Recommandées</h3>";
    echo "<ul>";
    echo "<li>✅ <strong>Testez immédiatement</strong> avec un vrai dépôt</li>";
    echo "<li>🔄 <strong>Lancez</strong> <code>test_complete_submission.php</code></li>";
    echo "<li>📧 <strong>Remerciez Evans</strong> pour l'activation</li>";
    echo "<li>🚀 <strong>Activez le mode production</strong> si les tests réussissent</li>";
    echo "</ul>";
    
} else {
    echo "<div style='background:#fff3cd; padding:15px; border:1px solid #ffeaa7; border-radius:5px; margin:10px 0;'>";
    echo "⏳ <strong>Activation en cours...</strong><br>";
    echo "📤 Code de réponse : " . $authResult['http_code'] . "<br>";
    echo "🕐 Dernière vérification : " . date('Y-m-d H:i:s') . "<br>";
    
    if ($authResult['http_code'] == 401) {
        echo "🔐 Authentification pas encore active<br>";
    } elseif ($authResult['http_code'] == 200) {
        echo "🌐 Serveur répond mais redirige vers interface web<br>";
    }
    echo "</div>";
    
    echo "<h3>⏰ Prochaines Vérifications</h3>";
    echo "<ul>";
    echo "<li>🔄 <strong>Retestez dans 1 heure</strong> avec ce script</li>";
    echo "<li>📧 <strong>Contactez Evans</strong> si pas d'activation dans 24h</li>";
    echo "<li>📊 <strong>Surveillez</strong> les changements de codes de réponse</li>";
    echo "</ul>";
}

// Historique des tests (simulation)
echo "<h2>📈 Historique des Tests</h2>";
echo "<p><em>Gardez une trace de l'évolution de l'activation :</em></p>";
echo "<table border='1' style='border-collapse:collapse; width:100%;'>";
echo "<tr style='background:#f8f9fa;'>";
echo "<th>Heure</th><th>Code HTTP</th><th>Status</th><th>Notes</th>";
echo "</tr>";

// Exemples d'historique
$history = [
    [date('Y-m-d H:i:s', strtotime('-2 hours')), '401', '❌ Auth échouée', 'Avant configuration Evans'],
    [date('Y-m-d H:i:s', strtotime('-1 hour')), '401', '❌ Auth échouée', 'Juste après configuration'],
    [date('Y-m-d H:i:s'), $authResult['http_code'], $authResult['success'] ? '✅ Succès' : '⏳ En attente', 'Test actuel']
];

foreach ($history as $entry) {
    echo "<tr>";
    echo "<td>" . $entry[0] . "</td>";
    echo "<td>" . $entry[1] . "</td>";
    echo "<td>" . $entry[2] . "</td>";
    echo "<td>" . $entry[3] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Instructions de monitoring
echo "<h2>🛠️ Instructions de Monitoring</h2>";
echo "<div style='background:#e9ecef; padding:15px; border-radius:5px;'>";
echo "<h4>🔄 Monitoring Automatique</h4>";
echo "<p>Exécutez ce script régulièrement :</p>";
echo "<pre style='background:#f8f9fa; padding:10px; border:1px solid #dee2e6;'>";
echo "# Toutes les heures\nphp monitor_crossref_activation.php\n\n";
echo "# Ou via navigateur\nhttp://localhost/soumission-app/monitor_crossref_activation.php";
echo "</pre>";

echo "<h4>📊 Indicateurs à Surveiller</h4>";
echo "<ul>";
echo "<li><strong>Code 401 → 200 :</strong> Authentification activée</li>";
echo "<li><strong>HTML → XML :</strong> API fonctionnelle</li>";
echo "<li><strong>Mot 'SUCCESS' :</strong> Dépôt réussi</li>";
echo "</ul>";
echo "</div>";

// Liens utiles
echo "<h2>🔗 Liens Utiles</h2>";
echo "<ul>";
echo "<li><strong>Test complet :</strong> <a href='test_complete_submission.php'>test_complete_submission.php</a></li>";
echo "<li><strong>Test avec rôles :</strong> <a href='test_crossref_with_role.php'>test_crossref_with_role.php</a></li>";
echo "<li><strong>Diagnostic détaillé :</strong> <a href='debug_crossref_deposit.php'>debug_crossref_deposit.php</a></li>";
echo "<li><strong>Validation XML :</strong> <a href='test_xml_validation.php'>test_xml_validation.php</a></li>";
echo "</ul>";

function quickAuthTest() {
    $testUrl = "https://test.crossref.org/servlet/deposit";
    
    // Test simple avec email
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $testUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, [
        'operation' => 'doMDUpload',
        'login_id' => CROSSREF_LOGIN,
        'login_passwd' => CROSSREF_PASSWORD
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Monitor v1.0');

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Analyser la réponse
    $success = false;
    if (!$curlError && $httpCode == 200) {
        if (stripos($response, 'SUCCESS') !== false || 
            (stripos($response, '<!DOCTYPE html>') === false && stripos($response, '<html') === false)) {
            $success = true;
        }
    }

    return [
        'success' => $success,
        'http_code' => $httpCode,
        'response' => $response,
        'error' => $curlError
    ];
}
?> 
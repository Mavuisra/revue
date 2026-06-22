<?php
/**
 * Script pour corriger et mettre à jour le système de tracking des visiteurs
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/visit_tracker.php';
require_once __DIR__ . '/includes/geo_device_detector.php';

echo "🔧 Correction du système de tracking des visiteurs...\n\n";

try {
    // 1. Mettre à jour la structure de la base de données
    echo "1️⃣ Mise à jour de la structure de la base de données...\n";
    $updateScript = __DIR__ . '/update_visitor_sessions_table.php';
    if (file_exists($updateScript)) {
        require_once $updateScript;
    } else {
        echo "❌ Script de mise à jour non trouvé\n";
        exit(1);
    }

    echo "\n2️⃣ Nettoyage des données existantes avec des valeurs par défaut...\n";

    // Mettre à jour les enregistrements existants qui ont des valeurs nulles ou "Unknown"
    $stmt = $pdo->prepare("
        UPDATE visitor_sessions
        SET city = 'Inconnue',
            country = 'Inconnu',
            country_code = 'XX',
            device_type = 'desktop',
            device_brand = 'Unknown',
            device_model = 'Unknown',
            browser = 'Unknown',
            browser_version = 'Unknown',
            os = 'Unknown',
            os_version = 'Unknown',
            architecture = 'Unknown',
            engine = 'Unknown',
            is_mobile = FALSE
        WHERE city IS NULL OR city = '' OR city = 'Unknown' OR city = 'null'
           OR country IS NULL OR country = '' OR country = 'Unknown' OR country = 'null'
    ");
    $stmt->execute();
    echo "✅ Données nettoyées\n";

    echo "\n3️⃣ Test du système de détection...\n";

    // Tester avec quelques IPs connues
    $testIPs = [
        '8.8.8.8',      // Google DNS (États-Unis)
        '1.1.1.1',      // Cloudflare (États-Unis)
        '41.190.1.1',   // Exemple Afrique
        '127.0.0.1'     // Localhost
    ];

    $testUserAgents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.1 Safari/605.1.15',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 14_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/14.1.1 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Linux; Android 11; SM-G998B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.120 Mobile Safari/537.36'
    ];

    foreach ($testIPs as $index => $ip) {
        $ua = $testUserAgents[$index % count($testUserAgents)] ?? $testUserAgents[0];
        $info = GeoDeviceDetector::getAllInfo($ip, $ua);

        echo "Test IP: $ip\n";
        echo "  Pays: {$info['country']} ({$info['country_code']})\n";
        echo "  Ville: {$info['city']}\n";
        echo "  Navigateur: {$info['browser']} {$info['browser_version']}\n";
        echo "  OS: {$info['os']} {$info['os_version']}\n";
        echo "  Type: {$info['device_type']}\n";
        echo "---\n";
    }

    echo "\n4️⃣ Création d'un script de mise à jour automatique des données existantes...\n";

    // Créer un script pour mettre à jour les données existantes
    $updateScript = "
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/geo_device_detector.php';

echo \"Mise à jour des données existantes...\\n\";

try {
    // Récupérer tous les enregistrements avec des valeurs par défaut
    \$stmt = \$pdo->prepare(\"
        SELECT id, ip_address, user_agent
        FROM visitor_sessions
        WHERE (city = 'Inconnue' OR country = 'Inconnu' OR browser = 'Unknown')
        AND ip_address NOT LIKE '127.%' AND ip_address NOT LIKE '192.168.%'
        LIMIT 100
    \");
    \$stmt->execute();
    \$records = \$stmt->fetchAll(PDO::FETCH_ASSOC);

    \$updated = 0;
    foreach (\$records as \$record) {
        \$geoInfo = GeoDeviceDetector::getAllInfo(\$record['ip_address'], \$record['user_agent']);

        \$updateStmt = \$pdo->prepare(\"
            UPDATE visitor_sessions
            SET city = ?, country = ?, country_code = ?,
                device_type = ?, device_brand = ?, device_model = ?,
                browser = ?, browser_version = ?, os = ?, os_version = ?,
                architecture = ?, engine = ?, is_mobile = ?
            WHERE id = ?
        \");
        \$updateStmt->execute([
            \$geoInfo['city'], \$geoInfo['country'], \$geoInfo['country_code'],
            \$geoInfo['device_type'], \$geoInfo['device_brand'], \$geoInfo['device_model'],
            \$geoInfo['browser'], \$geoInfo['browser_version'],
            \$geoInfo['os'], \$geoInfo['os_version'],
            \$geoInfo['architecture'], \$geoInfo['engine'], \$geoInfo['is_mobile'],
            \$record['id']
        ]);

        \$updated++;
        if (\$updated % 10 == 0) {
            echo \"Mise à jour de \$updated enregistrements...\\n\";
        }
    }

    echo \"✅ Mise à jour terminée : \$updated enregistrements traités\\n\";

} catch (Exception \$e) {
    echo \"❌ Erreur : \" . \$e->getMessage() . \"\\n\";
}
?>
";

    file_put_contents(__DIR__ . '/update_existing_visitor_data.php', $updateScript);
    echo "✅ Script de mise à jour créé : update_existing_visitor_data.php\n";

    echo "\n🎉 Système de tracking corrigé avec succès !\n";
    echo "📋 Résumé des corrections :\n";
    echo "  - Structure de base de données mise à jour\n";
    echo "  - Données existantes nettoyées\n";
    echo "  - Système de géolocalisation amélioré\n";
    echo "  - Détection des navigateurs et OS améliorée\n";
    echo "  - Script de mise à jour automatique créé\n\n";

    echo "Pour mettre à jour les données existantes, exécutez :\n";
    echo "php admin/update_existing_visitor_data.php\n";

} catch (Exception $e) {
    echo "❌ Erreur lors de la correction : " . $e->getMessage() . "\n";
}






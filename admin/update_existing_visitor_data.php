<?php
/**
 * Script pour mettre à jour les données existantes des visiteurs avec les nouvelles informations
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/geo_device_detector.php';

echo "🔄 Mise à jour des données existantes des visiteurs...\n";

try {
    // Compter le nombre total d'enregistrements à mettre à jour
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM visitor_sessions
        WHERE (city = 'Inconnue' OR country = 'Inconnu' OR browser = 'Unknown' OR browser = 'null')
        AND ip_address NOT LIKE '127.%'
        AND ip_address NOT LIKE '192.168.%'
        AND ip_address NOT LIKE '10.%'
    ");
    $countStmt->execute();
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

    echo "📊 Nombre d'enregistrements à mettre à jour : $totalRecords\n\n";

    if ($totalRecords == 0) {
        echo "✅ Aucune mise à jour nécessaire - toutes les données sont déjà à jour\n";
        exit(0);
    }

    // Récupérer les enregistrements par lots de 50 pour éviter la surcharge mémoire
    $batchSize = 50;
    $updated = 0;
    $errors = 0;

    for ($offset = 0; $offset < $totalRecords; $offset += $batchSize) {
        $stmt = $pdo->prepare("
            SELECT id, ip_address, user_agent
            FROM visitor_sessions
            WHERE (city = 'Inconnue' OR country = 'Inconnu' OR browser = 'Unknown' OR browser = 'null')
            AND ip_address NOT LIKE '127.%'
            AND ip_address NOT LIKE '192.168.%'
            AND ip_address NOT LIKE '10.%'
            ORDER BY last_activity DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$batchSize, $offset]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($records as $record) {
            try {
                // Obtenir les nouvelles informations
                $geoInfo = GeoDeviceDetector::getAllInfo($record['ip_address'], $record['user_agent']);

                // Mettre à jour l'enregistrement
                $updateStmt = $pdo->prepare("
                    UPDATE visitor_sessions
                    SET city = ?,
                        country = ?,
                        country_code = ?,
                        device_type = ?,
                        device_brand = ?,
                        device_model = ?,
                        browser = ?,
                        browser_version = ?,
                        os = ?,
                        os_version = ?,
                        architecture = ?,
                        engine = ?,
                        is_mobile = ?
                    WHERE id = ?
                ");

                $updateStmt->execute([
                    $geoInfo['city'],
                    $geoInfo['country'],
                    $geoInfo['country_code'],
                    $geoInfo['device_type'],
                    $geoInfo['device_brand'],
                    $geoInfo['device_model'],
                    $geoInfo['browser'],
                    $geoInfo['browser_version'],
                    $geoInfo['os'],
                    $geoInfo['os_version'],
                    $geoInfo['architecture'],
                    $geoInfo['engine'],
                    $geoInfo['is_mobile'],
                    $record['id']
                ]);

                $updated++;

                // Afficher la progression tous les 10 enregistrements
                if ($updated % 10 == 0) {
                    $progress = round(($updated / $totalRecords) * 100, 1);
                    echo "📈 Progression : $updated/$totalRecords ($progress%)\n";
                }

            } catch (Exception $e) {
                $errors++;
                error_log("Erreur mise à jour enregistrement ID {$record['id']} : " . $e->getMessage());
            }
        }
    }

    echo "\n✅ Mise à jour terminée !\n";
    echo "📊 Statistiques :\n";
    echo "  - Enregistrements mis à jour : $updated\n";
    echo "  - Erreurs : $errors\n";
    echo "  - Taux de succès : " . round(($updated / ($updated + $errors)) * 100, 1) . "%\n\n";

    // Vérifier quelques exemples après mise à jour
    echo "🔍 Vérification des données mises à jour :\n";
    $checkStmt = $pdo->prepare("
        SELECT country, browser, os, device_type, COUNT(*) as count
        FROM visitor_sessions
        WHERE visit_date = CURDATE()
        GROUP BY country, browser, os, device_type
        ORDER BY count DESC
        LIMIT 5
    ");
    $checkStmt->execute();
    $samples = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($samples as $sample) {
        echo "  - {$sample['country']} : {$sample['browser']} sur {$sample['os']} ({$sample['device_type']}) - {$sample['count']} visites\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur lors de la mise à jour : " . $e->getMessage() . "\n";
    echo "🔍 Détails de l'erreur :\n";
    echo $e->getTraceAsString() . "\n";
}






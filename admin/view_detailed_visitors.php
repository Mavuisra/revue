<?php
/**
 * Script pour visualiser les informations détaillées des visiteurs
 */

require_once __DIR__ . '/../config/database.php';

echo "<h1>🔍 Informations détaillées des visiteurs</h1>";
echo "<p>Visualisation des données capturées à partir du User-Agent</p>";
echo "<hr>";

try {
    // Récupérer les visiteurs récents avec toutes les informations
    $stmt = $pdo->query("
        SELECT 
            session_id, ip_address, city, country, country_code,
            device_type, device_brand, device_model, browser, browser_version,
            os, os_version, architecture, engine, is_mobile, page_count,
            first_visit, last_activity, user_agent
        FROM visitor_sessions 
        ORDER BY last_activity DESC 
        LIMIT 20
    ");
    $visitors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($visitors)) {
        echo "<div class='alert alert-info'>";
        echo "<h4>ℹ️ Aucun visiteur trouvé</h4>";
        echo "<p>Naviguez sur le site pour générer des données de tracking.</p>";
        echo "</div>";
    } else {
        echo "<div class='row'>";
        foreach ($visitors as $visitor) {
            echo "<div class='col-md-6 mb-4'>";
            echo "<div class='card'>";
            echo "<div class='card-header d-flex justify-content-between align-items-center'>";
            echo "<h6 class='mb-0'>";
            
            // Icône du dispositif
            $deviceIcon = getDeviceIcon($visitor['device_type']);
            echo "<i class='bi $deviceIcon me-2'></i>";
            
            // Drapeau du pays
            $flag = getCountryFlag($visitor['country_code']);
            echo "$flag ";
            
            echo $visitor['city'] . ", " . $visitor['country'];
            echo "</h6>";
            echo "<small class='text-muted'>" . getTimeAgo($visitor['last_activity']) . "</small>";
            echo "</div>";
            
            echo "<div class='card-body'>";
            
            // Informations du dispositif
            echo "<div class='row mb-3'>";
            echo "<div class='col-6'>";
            echo "<h6 class='text-primary'>Dispositif</h6>";
            echo "<ul class='list-unstyled small'>";
            echo "<li><strong>Type:</strong> " . ucfirst($visitor['device_type']) . "</li>";
            echo "<li><strong>Marque:</strong> " . $visitor['device_brand'] . "</li>";
            echo "<li><strong>Modèle:</strong> " . $visitor['device_model'] . "</li>";
            echo "<li><strong>Mobile:</strong> " . ($visitor['is_mobile'] ? 'Oui' : 'Non') . "</li>";
            echo "</ul>";
            echo "</div>";
            
            echo "<div class='col-6'>";
            echo "<h6 class='text-success'>Navigateur</h6>";
            echo "<ul class='list-unstyled small'>";
            echo "<li><strong>Navigateur:</strong> " . $visitor['browser'] . "</li>";
            echo "<li><strong>Version:</strong> " . $visitor['browser_version'] . "</li>";
            echo "<li><strong>Moteur:</strong> " . $visitor['engine'] . "</li>";
            echo "<li><strong>Architecture:</strong> " . $visitor['architecture'] . "</li>";
            echo "</ul>";
            echo "</div>";
            echo "</div>";
            
            // Informations du système
            echo "<div class='row mb-3'>";
            echo "<div class='col-12'>";
            echo "<h6 class='text-info'>Système d'exploitation</h6>";
            echo "<p class='mb-1'><strong>OS:</strong> " . $visitor['os'] . " " . $visitor['os_version'] . "</p>";
            echo "</div>";
            echo "</div>";
            
            // Statistiques
            echo "<div class='row'>";
            echo "<div class='col-6'>";
            echo "<span class='badge bg-primary'>" . $visitor['page_count'] . " pages</span>";
            echo "</div>";
            echo "<div class='col-6 text-end'>";
            echo "<small class='text-muted'>IP: " . $visitor['ip_address'] . "</small>";
            echo "</div>";
            echo "</div>";
            
            // User-Agent complet (collapsible)
            echo "<details class='mt-3'>";
            echo "<summary class='btn btn-sm btn-outline-secondary'>Voir User-Agent complet</summary>";
            echo "<div class='mt-2'>";
            echo "<code style='font-size: 0.7em; word-break: break-all;'>";
            echo htmlspecialchars($visitor['user_agent']);
            echo "</code>";
            echo "</div>";
            echo "</details>";
            
            echo "</div>";
            echo "</div>";
            echo "</div>";
        }
        echo "</div>";
    }
    
    // Statistiques globales
    echo "<hr>";
    echo "<h2>📊 Statistiques globales</h2>";
    
    // Top des navigateurs
    $stmt = $pdo->query("
        SELECT browser, browser_version, COUNT(*) as count 
        FROM visitor_sessions 
        GROUP BY browser, browser_version 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $browsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<div class='row'>";
    echo "<div class='col-md-4'>";
    echo "<h5>Top Navigateurs</h5>";
    echo "<ul class='list-group list-group-flush'>";
    foreach ($browsers as $browser) {
        echo "<li class='list-group-item d-flex justify-content-between'>";
        echo "<span>" . $browser['browser'] . " " . $browser['browser_version'] . "</span>";
        echo "<span class='badge bg-primary'>" . $browser['count'] . "</span>";
        echo "</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    // Top des OS
    $stmt = $pdo->query("
        SELECT os, os_version, COUNT(*) as count 
        FROM visitor_sessions 
        GROUP BY os, os_version 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $os = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<div class='col-md-4'>";
    echo "<h5>Top Systèmes</h5>";
    echo "<ul class='list-group list-group-flush'>";
    foreach ($os as $system) {
        echo "<li class='list-group-item d-flex justify-content-between'>";
        echo "<span>" . $system['os'] . " " . $system['os_version'] . "</span>";
        echo "<span class='badge bg-success'>" . $system['count'] . "</span>";
        echo "</li>";
    }
    echo "</ul>";
    echo "</div>";
    
    // Top des dispositifs
    $stmt = $pdo->query("
        SELECT device_type, device_brand, COUNT(*) as count 
        FROM visitor_sessions 
        GROUP BY device_type, device_brand 
        ORDER BY count DESC 
        LIMIT 5
    ");
    $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<div class='col-md-4'>";
    echo "<h5>Top Dispositifs</h5>";
    echo "<ul class='list-group list-group-flush'>";
    foreach ($devices as $device) {
        echo "<li class='list-group-item d-flex justify-content-between'>";
        echo "<span>" . $device['device_brand'] . " " . ucfirst($device['device_type']) . "</span>";
        echo "<span class='badge bg-info'>" . $device['count'] . "</span>";
        echo "</li>";
    }
    echo "</ul>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Erreur</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

// Fonctions utilitaires
function getDeviceIcon($deviceType) {
    switch($deviceType) {
        case 'mobile': return 'bi-phone';
        case 'tablet': return 'bi-tablet';
        case 'desktop': return 'bi-laptop';
        default: return 'bi-device-hdd';
    }
}

function getCountryFlag($countryCode) {
    $flags = [
        'FR' => '🇫🇷', 'US' => '🇺🇸', 'GB' => '🇬🇧', 'DE' => '🇩🇪', 'ES' => '🇪🇸',
        'IT' => '🇮🇹', 'CA' => '🇨🇦', 'AU' => '🇦🇺', 'JP' => '🇯🇵', 'CN' => '🇨🇳',
        'BR' => '🇧🇷', 'IN' => '🇮🇳', 'RU' => '🇷🇺', 'KR' => '🇰🇷', 'MX' => '🇲🇽',
        'LOC' => '🏠'
    ];
    return $flags[$countryCode] ?? '🌍';
}

function getTimeAgo($dateString) {
    $now = new DateTime();
    $date = new DateTime($dateString);
    $diff = $now->diff($date);
    
    if ($diff->days > 0) return $diff->days . 'j';
    if ($diff->h > 0) return $diff->h . 'h';
    if ($diff->i > 0) return $diff->i . 'min';
    return 'À l\'instant';
}

echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".card { border: 1px solid #ddd; border-radius: 8px; }";
echo ".card-header { background: #f8f9fa; padding: 15px; border-bottom: 1px solid #ddd; }";
echo ".card-body { padding: 15px; }";
echo ".alert { padding: 15px; margin: 15px 0; border-radius: 5px; }";
echo ".alert-info { background: #d1ecf1; border: 1px solid #bee5eb; }";
echo ".alert-danger { background: #f8d7da; border: 1px solid #f5c6cb; }";
echo "code { background: #f1f1f1; padding: 2px 4px; border-radius: 3px; }";
echo "</style>";

echo "<p><a href='dashboard.php' class='btn btn-primary'>📊 Retour au tableau de bord</a></p>";
?>

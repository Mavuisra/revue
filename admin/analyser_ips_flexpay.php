<?php
/**
 * Script d'analyse automatique des IPs FlexPay
 * 
 * Ce script analyse les logs pour identifier automatiquement
 * les IPs utilisées par FlexPay pour les callbacks
 */

require_once __DIR__ . '/../config/database.php';

$logFile = __DIR__ . '/../logs/flexpay_ips.log';
$securityLogFile = __DIR__ . '/../logs/security.log';

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse IPs FlexPay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .ip-item { padding: 10px; margin: 5px 0; border-left: 4px solid #007bff; background: #f8f9fa; }
        .ip-frequent { border-left-color: #28a745; background: #d4edda; }
        .ip-rare { border-left-color: #ffc107; background: #fff3cd; }
        .stats-box { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4">🔍 Analyse des IPs FlexPay</h1>
    <p class="lead">Identification automatique des IPs utilisées par FlexPay</p>
    
    <?php
    
    $ips = [];
    $totalCallbacks = 0;
    
    // Analyser le fichier flexpay_ips.log
    if (file_exists($logFile)) {
        $lines = file($logFile);
        $totalCallbacks = count($lines);
        
        foreach ($lines as $line) {
            // Extraire l'IP principale
            if (preg_match('/IP: (\d+\.\d+\.\d+\.\d+)/', $line, $matches)) {
                $ip = $matches[1];
                if (!isset($ips[$ip])) {
                    $ips[$ip] = [
                        'count' => 0,
                        'first_seen' => null,
                        'last_seen' => null,
                        'orders' => []
                    ];
                }
                $ips[$ip]['count']++;
                
                // Extraire la date
                if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})/', $line, $dateMatch)) {
                    $date = $dateMatch[1];
                    if (!$ips[$ip]['first_seen']) {
                        $ips[$ip]['first_seen'] = $date;
                    }
                    $ips[$ip]['last_seen'] = $date;
                }
                
                // Extraire le numéro de commande
                if (preg_match('/Order: ([A-Z0-9]+)/', $line, $orderMatch)) {
                    $ips[$ip]['orders'][] = $orderMatch[1];
                }
            }
        }
    } else {
        echo '<div class="alert alert-warning">';
        echo '<h4>⚠️ Aucun log trouvé</h4>';
        echo '<p>Le fichier <code>logs/flexpay_ips.log</code> n\'existe pas encore.</p>';
        echo '<p>Effectuez quelques paiements réels pour générer des logs.</p>';
        echo '</div>';
    }
    
    // Analyser aussi les logs de sécurité
    if (file_exists($securityLogFile)) {
        $securityLines = file($securityLogFile);
        foreach ($securityLines as $line) {
            if (strpos($line, 'callback_ip_logged') !== false) {
                $jsonData = json_decode($line, true);
                if ($jsonData && isset($jsonData['ip'])) {
                    $ip = $jsonData['ip'];
                    if (!isset($ips[$ip])) {
                        $ips[$ip] = [
                            'count' => 0,
                            'first_seen' => null,
                            'last_seen' => null,
                            'orders' => []
                        ];
                    }
                    $ips[$ip]['count']++;
                    
                    if (isset($jsonData['timestamp'])) {
                        if (!$ips[$ip]['first_seen']) {
                            $ips[$ip]['first_seen'] = $jsonData['timestamp'];
                        }
                        $ips[$ip]['last_seen'] = $jsonData['timestamp'];
                    }
                    
                    if (isset($jsonData['orderNumber'])) {
                        $ips[$ip]['orders'][] = $jsonData['orderNumber'];
                    }
                }
            }
        }
    }
    
    // Trier par fréquence
    uasort($ips, function($a, $b) {
        return $b['count'] - $a['count'];
    });
    
    // Afficher les statistiques
    if ($totalCallbacks > 0 || count($ips) > 0) {
        echo '<div class="stats-box">';
        echo '<h3>📊 Statistiques</h3>';
        echo '<div class="row">';
        echo '<div class="col-md-4"><strong>Total callbacks:</strong> ' . max($totalCallbacks, array_sum(array_column($ips, 'count'))) . '</div>';
        echo '<div class="col-md-4"><strong>IPs uniques:</strong> ' . count($ips) . '</div>';
        echo '<div class="col-md-4"><strong>Dernière analyse:</strong> ' . date('Y-m-d H:i:s') . '</div>';
        echo '</div>';
        echo '</div>';
        
        // Afficher les IPs
        echo '<h3 class="mt-4">🌐 IPs Identifiées</h3>';
        echo '<p class="text-muted">Les IPs les plus fréquentes sont probablement celles de FlexPay</p>';
        
        if (count($ips) > 0) {
            echo '<div class="table-responsive mt-3">';
            echo '<table class="table table-striped">';
            echo '<thead><tr>';
            echo '<th>IP</th>';
            echo '<th>Occurrences</th>';
            echo '<th>Première vue</th>';
            echo '<th>Dernière vue</th>';
            echo '<th>Plage suggérée</th>';
            echo '</tr></thead>';
            echo '<tbody>';
            
            foreach ($ips as $ip => $data) {
                $frequency = $data['count'];
                $rowClass = '';
                
                if ($frequency >= 5) {
                    $rowClass = 'ip-frequent';
                    $badge = '<span class="badge bg-success">Fréquent</span>';
                } elseif ($frequency >= 2) {
                    $rowClass = 'ip-rare';
                    $badge = '<span class="badge bg-warning">Occasionnel</span>';
                } else {
                    $badge = '<span class="badge bg-secondary">Rare</span>';
                }
                
                // Calculer la plage suggérée
                $parts = explode('.', $ip);
                $range = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
                
                echo '<tr class="' . $rowClass . '">';
                echo '<td><strong>' . htmlspecialchars($ip) . '</strong> ' . $badge . '</td>';
                echo '<td>' . $frequency . '</td>';
                echo '<td>' . ($data['first_seen'] ?? 'N/A') . '</td>';
                echo '<td>' . ($data['last_seen'] ?? 'N/A') . '</td>';
                echo '<td><code>' . $range . '</code></td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
            echo '</div>';
            
            // Recommandations
            echo '<div class="alert alert-info mt-4">';
            echo '<h4>💡 Recommandations</h4>';
            
            $recommendedIPs = [];
            foreach ($ips as $ip => $data) {
                if ($data['count'] >= 2) { // IPs avec au moins 2 occurrences
                    $parts = explode('.', $ip);
                    $range = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
                    if (!in_array($range, $recommendedIPs)) {
                        $recommendedIPs[] = $range;
                    }
                }
            }
            
            if (count($recommendedIPs) > 0) {
                echo '<p><strong>Ajoutez ces IPs dans <code>config/security_config.php</code>:</strong></p>';
                echo '<pre style="background: #f8f9fa; padding: 15px; border-radius: 5px;">';
                echo "define('FLEXPAY_ALLOWED_IPS', [\n";
                foreach ($recommendedIPs as $range) {
                    echo "    '{$range}',  // IPs FlexPay identifiées\n";
                }
                echo "    '127.0.0.1',        // Localhost\n";
                echo "    '::1'                // Localhost IPv6\n";
                echo "]);\n\n";
                echo "// Passez en mode 'both' pour double sécurité\n";
                echo "define('FLEXPAY_VERIFICATION_MODE', 'both');";
                echo '</pre>';
            } else {
                echo '<p>Pas encore assez de données. Effectuez quelques paiements supplémentaires.</p>';
            }
            
            echo '</div>';
            
        } else {
            echo '<div class="alert alert-warning">';
            echo '<p>Aucune IP trouvée dans les logs.</p>';
            echo '</div>';
        }
        
    } else {
        echo '<div class="alert alert-info">';
        echo '<h4>ℹ️ Comment utiliser ce script</h4>';
        echo '<ol>';
        echo '<li>Laissez le système fonctionner normalement</li>';
        echo '<li>Effectuez quelques paiements réels (5-10)</li>';
        echo '<li>Revenez sur cette page pour voir les IPs identifiées</li>';
        echo '<li>Ajoutez les IPs fréquentes dans la configuration</li>';
        echo '</ol>';
        echo '</div>';
    }
    
    ?>
    
    <div class="mt-4">
        <a href="?refresh=1" class="btn btn-primary">🔄 Actualiser</a>
        <a href="verifier_securite.php" class="btn btn-secondary">🔒 Vérification Sécurité</a>
        <a href="../IDENTIFIER_IPS_FLEXPAY.md" class="btn btn-info" download>📖 Guide Complet</a>
    </div>
    
    <div class="alert alert-success mt-4">
        <h5>✅ Mode Temporaire Actif</h5>
        <p>Le système fonctionne actuellement avec la vérification par <strong>signature uniquement</strong>.</p>
        <p>Les IPs sont collectées automatiquement. Une fois identifiées, vous pourrez passer en mode <strong>signature + IP</strong> pour une sécurité renforcée.</p>
    </div>
</div>
</body>
</html>








<?php
/**
 * Script de test pour vérifier les endpoints FlexPay disponibles
 * Permet de tester si FlexPay a ajouté un endpoint pour lister toutes les transactions
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    die('Accès refusé');
}

// Récupérer les identifiants FlexPay
$merchantId = $_ENV['FLEXPAY_MERCHANT_ID'] ?? getenv('FLEXPAY_MERCHANT_ID');
$token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');

if (empty($merchantId) || empty($token)) {
    die('Configuration FlexPay manquante');
}

// Endpoints possibles à tester
$endpointsToTest = [
    [
        'name' => 'Liste des transactions (sans paramètres)',
        'url' => 'https://backend.flexpay.cd/api/rest/v1/transactions',
        'method' => 'GET',
        'params' => null
    ],
    [
        'name' => 'Liste des transactions avec merchant',
        'url' => 'https://backend.flexpay.cd/api/rest/v1/transactions',
        'method' => 'GET',
        'params' => ['merchant' => $merchantId]
    ],
    [
        'name' => 'Liste des transactions (endpoint alternatif)',
        'url' => 'https://backend.flexpay.cd/api/rest/v1/transactions/list',
        'method' => 'GET',
        'params' => null
    ],
    [
        'name' => 'Liste des transactions avec filtres',
        'url' => 'https://backend.flexpay.cd/api/rest/v1/transactions',
        'method' => 'GET',
        'params' => [
            'merchant' => $merchantId,
            'startDate' => date('Y-m-d', strtotime('-30 days')),
            'endDate' => date('Y-m-d')
        ]
    ],
    [
        'name' => 'Historique des transactions',
        'url' => 'https://backend.flexpay.cd/api/rest/v1/transactions/history',
        'method' => 'GET',
        'params' => ['merchant' => $merchantId]
    ],
    [
        'name' => 'Transactions du marchand',
        'url' => 'https://backend.flexpay.cd/api/rest/v1/merchant/' . $merchantId . '/transactions',
        'method' => 'GET',
        'params' => null
    ]
];

function testEndpoint($endpoint, $token) {
    $url = $endpoint['url'];
    
    // Ajouter les paramètres à l'URL si méthode GET
    if ($endpoint['method'] === 'GET' && !empty($endpoint['params'])) {
        $url .= '?' . http_build_query($endpoint['params']);
    }
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => ($endpoint['method'] === 'GET'),
        CURLOPT_POST => ($endpoint['method'] === 'POST'),
        CURLOPT_HTTPHEADER => [
            "Authorization: " . $token,
            "Content-Type: application/json"
        ],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5
    ]);
    
    // Si POST avec params
    if ($endpoint['method'] === 'POST' && !empty($endpoint['params'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($endpoint['params']));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    return [
        'http_code' => $httpCode,
        'response' => $response,
        'error' => $curlError,
        'url_tested' => $url
    ];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test des Endpoints FlexPay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .endpoint-result {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        .success {
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        .warning {
            background-color: #fff3cd;
            border-color: #ffeaa7;
        }
        pre {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">Test des Endpoints FlexPay</h1>
        <p class="text-muted">Ce script teste différents endpoints possibles pour récupérer toutes les transactions.</p>
        
        <div class="alert alert-info">
            <strong>Note :</strong> Ces endpoints ne sont pas documentés officiellement. 
            Si aucun ne fonctionne, contactez FlexPay pour demander un endpoint de liste.
        </div>
        
        <?php
        foreach ($endpointsToTest as $endpoint) {
            echo '<div class="endpoint-result">';
            echo '<h5>' . htmlspecialchars($endpoint['name']) . '</h5>';
            echo '<p><strong>URL :</strong> <code>' . htmlspecialchars($endpoint['url']) . '</code></p>';
            echo '<p><strong>Méthode :</strong> ' . $endpoint['method'] . '</p>';
            
            $result = testEndpoint($endpoint, $token);
            
            $class = 'warning';
            if ($result['http_code'] == 200) {
                $class = 'success';
            } elseif ($result['http_code'] >= 400) {
                $class = 'error';
            }
            
            echo '<div class="' . $class . '">';
            echo '<p><strong>Code HTTP :</strong> ' . $result['http_code'] . '</p>';
            
            if (!empty($result['error'])) {
                echo '<p><strong>Erreur cURL :</strong> ' . htmlspecialchars($result['error']) . '</p>';
            }
            
            if (!empty($result['response'])) {
                $decoded = json_decode($result['response'], true);
                if ($decoded) {
                    echo '<p><strong>Réponse JSON :</strong></p>';
                    echo '<pre>' . htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . '</pre>';
                } else {
                    echo '<p><strong>Réponse brute :</strong></p>';
                    echo '<pre>' . htmlspecialchars(substr($result['response'], 0, 1000)) . '</pre>';
                }
            }
            
            echo '</div>';
            echo '</div>';
        }
        ?>
        
        <div class="mt-4">
            <h3>Résultat</h3>
            <p>Si aucun endpoint ne retourne un code 200 avec une liste de transactions, 
            cela signifie que FlexPay ne fournit pas encore cette fonctionnalité via API.</p>
            <p><strong>Recommandation :</strong> Contactez le support FlexPay pour demander l'ajout d'un endpoint 
            permettant de récupérer toutes les transactions d'un marchand.</p>
        </div>
        
        <div class="mt-4">
            <a href="manage_users.php" class="btn btn-secondary">Retour</a>
        </div>
    </div>
</body>
</html>







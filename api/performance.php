<?php
/**
 * API de performance pour Congo-Afrique
 * Permet de collecter et de traiter les données de performance du site
 */

// Définir les headers pour les requêtes CORS
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Max-Age: 86400'); // Cache preflight pour 24h

// Si la requête est une requête OPTIONS (pre-flight), terminer ici
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Initialiser la réponse
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    // Vérifier la méthode de la requête
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Récupérer les données envoyées (support à la fois JSON et FormData)
        $performance_data = null;
        $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($content_type, 'application/json') !== false || strpos($content_type, 'text/plain') !== false) {
            // Cas 1: Données JSON (de performance-tracker.js ou main.js)
            $input_data = file_get_contents('php://input');
            $performance_data = json_decode($input_data, true);
            
            // Vérifier si les données sont valides
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Si ce n'est pas du JSON valide, essayer de parser comme texte brut
                $performance_data = null;
            }
            
            // Si les données sont valides, normaliser le format
            if ($performance_data) {
                // Normaliser les champs pour compatibilité avec différents formats
                if (isset($performance_data['url']) && !isset($performance_data['pageUrl'])) {
                    $performance_data['pageUrl'] = $performance_data['url'];
                }
                if (isset($performance_data['loadTime']) && $performance_data['loadTime'] > 1000) {
                    // Convertir de millisecondes en secondes si nécessaire
                    $performance_data['loadTime'] = $performance_data['loadTime'] / 1000;
                }
                if (!isset($performance_data['userAgent']) && isset($performance_data['userAgent'])) {
                    $performance_data['userAgent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                }
                
                // Utiliser des valeurs par défaut si manquantes
                if (!isset($performance_data['pageUrl'])) {
                    $performance_data['pageUrl'] = $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? 'unknown';
                }
                if (!isset($performance_data['loadTime'])) {
                    $performance_data['loadTime'] = 0;
                }
                if (!isset($performance_data['userAgent'])) {
                    $performance_data['userAgent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                }
            } else {
                throw new Exception('Format JSON invalide');
            }
        } elseif (isset($_POST['perf_data'])) {
            // Cas 2: Données FormData (du script dans header.php avec sendBeacon)
            $performance_data = json_decode($_POST['perf_data'], true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Format JSON invalide dans FormData');
            }
            
            // Construire un format compatible
            $performance_data = [
                'pageUrl' => $_SERVER['HTTP_REFERER'] ?? 'unknown',
                'loadTime' => ($performance_data['loadEventEnd'] - $performance_data['navigationStart']) / 1000,
                'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                'firstPaint' => $performance_data['firstPaint'] ?? null,
                'firstContentfulPaint' => $performance_data['firstContentfulPaint'] ?? null,
                'screenSize' => $_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? 'unknown'
            ];
    } else {
        // Si aucune donnée JSON valide, essayer de récupérer depuis le body brut
        $input_data = file_get_contents('php://input');
        if (!empty($input_data)) {
            $performance_data = json_decode($input_data, true);
            if ($performance_data && json_last_error() === JSON_ERROR_NONE) {
                // Normaliser comme ci-dessus
                if (isset($performance_data['url']) && !isset($performance_data['pageUrl'])) {
                    $performance_data['pageUrl'] = $performance_data['url'];
                }
                if (isset($performance_data['loadTime']) && $performance_data['loadTime'] > 1000) {
                    $performance_data['loadTime'] = $performance_data['loadTime'] / 1000;
                }
                if (!isset($performance_data['userAgent'])) {
                    $performance_data['userAgent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                }
                if (!isset($performance_data['pageUrl'])) {
                    $performance_data['pageUrl'] = $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? 'unknown';
                }
                if (!isset($performance_data['loadTime'])) {
                    $performance_data['loadTime'] = 0;
                }
            } else {
                // Si toujours pas valide, utiliser des valeurs par défaut minimales
                $performance_data = [
                    'pageUrl' => $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? 'unknown',
                    'loadTime' => 0,
                    'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
                ];
            }
        } else {
            throw new Exception('Aucune donnée de performance valide reçue');
        }
    }
        
        // Chemin du fichier de log
        $log_dir = __DIR__ . '/../logs/performance';
        if (!file_exists($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        // Nom du fichier basé sur la date
        $log_file = $log_dir . '/perf_' . date('Y-m-d') . '.log';
        
        // Préparer les données à enregistrer
        $log_data = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'pageUrl' => $performance_data['pageUrl'],
            'loadTime' => $performance_data['loadTime'],
            'userAgent' => $performance_data['userAgent'],
            'resources' => isset($performance_data['resources']) ? count($performance_data['resources']) : 0,
            'screenSize' => $performance_data['screenSize'] ?? 'unknown',
            'referrer' => $performance_data['referrer'] ?? '',
            'firstPaint' => $performance_data['firstPaint'] ?? null,
            'firstContentfulPaint' => $performance_data['firstContentfulPaint'] ?? null
        ];
        
        // Enregistrer dans le fichier de log
        file_put_contents(
            $log_file, 
            json_encode($log_data) . "\n", 
            FILE_APPEND
        );
        
        // Réponse réussie
        $response['success'] = true;
        $response['message'] = 'Données de performance enregistrées avec succès';
        
    } else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Vérifier si l'utilisateur est authentifié comme administrateur
        session_start();
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
            throw new Exception('Accès non autorisé. Authentification administrateur requise.');
        }
        
        // Chemin du répertoire de logs
        $log_dir = __DIR__ . '/../logs/performance';
        if (!file_exists($log_dir)) {
            throw new Exception('Aucune donnée de performance disponible');
        }
        
        // Récupérer la liste des fichiers de logs
        $log_files = glob($log_dir . '/perf_*.log');
        
        if (empty($log_files)) {
            throw new Exception('Aucune donnée de performance disponible');
        }
        
        // Récupérer le nombre de jours (par défaut: 7 derniers jours)
        $days = isset($_GET['days']) ? intval($_GET['days']) : 7;
        $days = max(1, min($days, 30)); // Limiter entre 1 et 30 jours
        
        // Calculer la date limite
        $limit_date = date('Y-m-d', strtotime("-$days days"));
        
        // Filtrer les fichiers par date
        $filtered_files = array_filter($log_files, function($file) use ($limit_date) {
            $file_date = preg_replace('/^.*perf_(\d{4}-\d{2}-\d{2})\.log$/', '$1', $file);
            return $file_date >= $limit_date;
        });
        
        // Préparer les données de performance
        $performance_stats = [];
        $total_records = 0;
        
        foreach ($filtered_files as $file) {
            $file_content = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $file_date = preg_replace('/^.*perf_(\d{4}-\d{2}-\d{2})\.log$/', '$1', $file);
            
            $day_stats = [
                'date' => $file_date,
                'count' => count($file_content),
                'avg_load_time' => 0,
                'max_load_time' => 0,
                'min_load_time' => PHP_INT_MAX,
            ];
            
            $total_load_time = 0;
            
            foreach ($file_content as $line) {
                $entry = json_decode($line, true);
                if (isset($entry['loadTime'])) {
                    $load_time = floatval($entry['loadTime']);
                    $total_load_time += $load_time;
                    $day_stats['max_load_time'] = max($day_stats['max_load_time'], $load_time);
                    $day_stats['min_load_time'] = min($day_stats['min_load_time'], $load_time);
                }
            }
            
            if ($day_stats['count'] > 0) {
                $day_stats['avg_load_time'] = round($total_load_time / $day_stats['count'], 2);
            }
            
            // Si aucune entrée n'a de temps de chargement, corriger la valeur min
            if ($day_stats['min_load_time'] === PHP_INT_MAX) {
                $day_stats['min_load_time'] = 0;
            }
            
            $performance_stats[] = $day_stats;
            $total_records += $day_stats['count'];
        }
        
        // Trier par date
        usort($performance_stats, function($a, $b) {
            return strcmp($a['date'], $b['date']);
        });
        
        // Réponse réussie
        $response['success'] = true;
        $response['message'] = "Statistiques de performance pour les $days derniers jours";
        $response['data'] = [
            'total_records' => $total_records,
            'days' => $days,
            'stats' => $performance_stats
        ];
    } else {
        throw new Exception('Méthode non autorisée');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    // Ne pas retourner 400 pour les erreurs de performance tracking (ne pas bloquer l'utilisateur)
    // Utiliser 200 avec success=false pour que le client ne considère pas ça comme une erreur critique
    http_response_code(200);
    $response['success'] = false;
}

// Renvoyer la réponse
echo json_encode($response); 
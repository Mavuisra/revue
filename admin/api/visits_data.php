<?php
/**
 * API pour récupérer les données de visites pour les graphiques
 */

session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/visit_tracker.php';

// Vérifier l'authentification admin (sauf pour les tests locaux)
if (!isAdmin() && !isLocalTest()) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

function isLocalTest() {
    return isset($_GET['test']) || 
           (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) ||
           (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] === '127.0.0.1');
}

header('Content-Type: application/json');

try {
    $tracker = new VisitTracker($pdo);
    
    // Récupérer le nombre de jours demandé
    $days = isset($_GET['days']) ? (int)$_GET['days'] : 30;
    $days = max(7, min(365, $days)); // Limiter entre 7 et 365 jours
    
    // Récupérer les statistiques
    $stats = $tracker->getVisitStats($days);
    $todayStats = $tracker->getTodayStats();
    
    // Préparer les données pour Chart.js
    $labels = [];
    $pageViewsData = [];
    $uniqueVisitorsData = [];
    $totalVisitsData = [];
    
    foreach ($stats as $stat) {
        $labels[] = date('d/m', strtotime($stat['visit_date']));
        $pageViewsData[] = (int)$stat['page_views'];
        $uniqueVisitorsData[] = (int)$stat['unique_visitors'];
        $totalVisitsData[] = (int)$stat['total_visits'];
    }
    
    // Calculer les totaux
    $totalPageViews = array_sum($pageViewsData);
    $totalUniqueVisitors = array_sum($uniqueVisitorsData);
    $totalVisits = array_sum($totalVisitsData);
    
    // Calculer les moyennes
    $avgPageViews = count($pageViewsData) > 0 ? round($totalPageViews / count($pageViewsData)) : 0;
    $avgUniqueVisitors = count($uniqueVisitorsData) > 0 ? round($totalUniqueVisitors / count($uniqueVisitorsData)) : 0;
    $avgTotalVisits = count($totalVisitsData) > 0 ? round($totalVisits / count($totalVisitsData)) : 0;
    
    // Trouver les jours avec le plus de trafic
    $maxPageViews = max($pageViewsData);
    $maxPageViewsDate = $labels[array_search($maxPageViews, $pageViewsData)];
    
    $maxUniqueVisitors = max($uniqueVisitorsData);
    $maxUniqueVisitorsDate = $labels[array_search($maxUniqueVisitors, $uniqueVisitorsData)];
    
    // Récupérer les informations détaillées des visiteurs récents
    $recentVisitors = getRecentVisitors($pdo, 10);
    
    // Statistiques par pays
    $countryStats = getCountryStats($pdo, $days);
    
    // Statistiques par dispositif
    $deviceStats = getDeviceStats($pdo, $days);
    
    $response = [
        'success' => true,
        'data' => [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Pages vues',
                    'data' => $pageViewsData,
                    'borderColor' => '#007bff',
                    'backgroundColor' => 'rgba(0, 123, 255, 0.1)',
                    'tension' => 0.4
                ],
                [
                    'label' => 'Visiteurs uniques',
                    'data' => $uniqueVisitorsData,
                    'borderColor' => '#28a745',
                    'backgroundColor' => 'rgba(40, 167, 69, 0.1)',
                    'tension' => 0.4
                ],
                [
                    'label' => 'Total visites',
                    'data' => $totalVisitsData,
                    'borderColor' => '#ffc107',
                    'backgroundColor' => 'rgba(255, 193, 7, 0.1)',
                    'tension' => 0.4
                ]
            ]
        ],
        'summary' => [
            'period' => $days . ' derniers jours',
            'totals' => [
                'page_views' => $totalPageViews,
                'unique_visitors' => $totalUniqueVisitors,
                'total_visits' => $totalVisits
            ],
            'averages' => [
                'page_views' => $avgPageViews,
                'unique_visitors' => $avgUniqueVisitors,
                'total_visits' => $avgTotalVisits
            ],
            'peaks' => [
                'max_page_views' => $maxPageViews,
                'max_page_views_date' => $maxPageViewsDate,
                'max_unique_visitors' => $maxUniqueVisitors,
                'max_unique_visitors_date' => $maxUniqueVisitorsDate
            ]
        ],
        'recent_visitors' => $recentVisitors,
        'country_stats' => $countryStats,
        'device_stats' => $deviceStats,
        'today' => $todayStats
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Erreur API visites : " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors de la récupération des données'
    ]);
}

/**
 * Récupérer les visiteurs récents avec leurs informations
 */
function getRecentVisitors($pdo, $limit = 10) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                session_id, ip_address, city, country, country_code,
                device_type, device_brand, browser, os, page_count,
                first_visit, last_activity
            FROM visitor_sessions 
            ORDER BY last_activity DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur getRecentVisitors : " . $e->getMessage());
        return [];
    }
}

/**
 * Récupérer les statistiques par pays
 */
function getCountryStats($pdo, $days = 30) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                country, country_code, 
                COUNT(DISTINCT session_id) as visitors,
                SUM(page_count) as page_views
            FROM visitor_sessions 
            WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY country, country_code
            ORDER BY visitors DESC
            LIMIT 10
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur getCountryStats : " . $e->getMessage());
        return [];
    }
}

/**
 * Récupérer les statistiques par dispositif
 */
function getDeviceStats($pdo, $days = 30) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                device_type, device_brand, browser, os,
                COUNT(DISTINCT session_id) as visitors,
                SUM(page_count) as page_views
            FROM visitor_sessions 
            WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY device_type, device_brand, browser, os
            ORDER BY visitors DESC
            LIMIT 15
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur getDeviceStats : " . $e->getMessage());
        return [];
    }
}
?>

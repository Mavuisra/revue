<?php
/**
 * Système de tracking des visites quotidiennes
 */

if (file_exists(__DIR__ . '/geo_device_detector.php')) {
    require_once __DIR__ . '/geo_device_detector.php';
}

class VisitTracker {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Enregistrer une visite
     */
    public function trackVisit() {
        try {
            $sessionId = $this->getSessionId();
            $ipAddress = $this->getClientIP();
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $visitDate = date('Y-m-d');
            
            // Obtenir les informations de géolocalisation et de dispositif
            if (class_exists('GeoDeviceDetector')) {
                $geoDeviceInfo = GeoDeviceDetector::getAllInfo($ipAddress, $userAgent);
            } else {
                // Valeurs par défaut si la classe n'est pas disponible
                $geoDeviceInfo = [
                    'city' => 'Inconnue',
                    'country' => 'Inconnu',
                    'country_code' => 'XX',
                    'device_type' => 'desktop',
                    'device_brand' => 'Unknown',
                    'device_model' => 'Unknown',
                    'browser' => 'Unknown',
                    'browser_version' => 'Unknown',
                    'os' => 'Unknown',
                    'os_version' => 'Unknown',
                    'architecture' => 'Unknown',
                    'engine' => 'Unknown',
                    'is_mobile' => false
                ];
            }
            
            // Utiliser INSERT ... ON DUPLICATE KEY UPDATE pour éviter les erreurs de contrainte
            $stmt = $this->pdo->prepare("
                INSERT INTO visitor_sessions (
                    session_id, ip_address, user_agent, visit_date, page_count,
                    city, country, country_code, device_type, device_brand, device_model,
                    browser, browser_version, os, os_version, architecture, engine, is_mobile
                ) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    page_count = page_count + 1,
                    last_activity = NOW(),
                    user_agent = VALUES(user_agent),
                    city = VALUES(city),
                    country = VALUES(country),
                    country_code = VALUES(country_code),
                    device_type = VALUES(device_type),
                    device_brand = VALUES(device_brand),
                    device_model = VALUES(device_model),
                    browser = VALUES(browser),
                    browser_version = VALUES(browser_version),
                    os = VALUES(os),
                    os_version = VALUES(os_version),
                    architecture = VALUES(architecture),
                    engine = VALUES(engine),
                    is_mobile = VALUES(is_mobile)
            ");
            $stmt->execute([
                $sessionId, $ipAddress, $userAgent, $visitDate,
                $geoDeviceInfo['city'], $geoDeviceInfo['country'], $geoDeviceInfo['country_code'],
                $geoDeviceInfo['device_type'], $geoDeviceInfo['device_brand'], $geoDeviceInfo['device_model'],
                $geoDeviceInfo['browser'], $geoDeviceInfo['browser_version'], 
                $geoDeviceInfo['os'], $geoDeviceInfo['os_version'],
                $geoDeviceInfo['architecture'], $geoDeviceInfo['engine'], $geoDeviceInfo['is_mobile']
            ]);
            
            // Mettre à jour les statistiques quotidiennes
            $this->updateDailyStats($visitDate);
            
        } catch (Exception $e) {
            error_log("Erreur tracking visite : " . $e->getMessage());
        }
    }
    
    /**
     * Mettre à jour les statistiques quotidiennes
     */
    private function updateDailyStats($visitDate) {
        try {
            // Calculer les statistiques pour la date
            $stmt = $this->pdo->prepare("
                SELECT 
                    COUNT(*) as total_visits,
                    COUNT(DISTINCT session_id) as unique_visitors,
                    SUM(page_count) as page_views
                FROM visitor_sessions 
                WHERE visit_date = ?
            ");
            $stmt->execute([$visitDate]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Insérer ou mettre à jour les statistiques quotidiennes
            $stmt = $this->pdo->prepare("
                INSERT INTO daily_visits (visit_date, page_views, unique_visitors, total_visits)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    page_views = VALUES(page_views),
                    unique_visitors = VALUES(unique_visitors),
                    total_visits = VALUES(total_visits),
                    updated_at = NOW()
            ");
            $stmt->execute([
                $visitDate,
                $stats['page_views'],
                $stats['unique_visitors'],
                $stats['total_visits']
            ]);
            
        } catch (Exception $e) {
            error_log("Erreur mise à jour stats quotidiennes : " . $e->getMessage());
        }
    }
    
    /**
     * Obtenir les statistiques des visites
     */
    public function getVisitStats($days = 30) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    visit_date,
                    page_views,
                    unique_visitors,
                    total_visits
                FROM daily_visits 
                WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
                ORDER BY visit_date ASC
            ");
            $stmt->execute([$days]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("Erreur récupération stats : " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtenir les statistiques du jour
     */
    public function getTodayStats() {
        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    page_views,
                    unique_visitors,
                    total_visits
                FROM daily_visits 
                WHERE visit_date = CURDATE()
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result ?: [
                'page_views' => 0,
                'unique_visitors' => 0,
                'total_visits' => 0
            ];
            
        } catch (Exception $e) {
            error_log("Erreur récupération stats du jour : " . $e->getMessage());
            return [
                'page_views' => 0,
                'unique_visitors' => 0,
                'total_visits' => 0
            ];
        }
    }
    
    /**
     * Obtenir l'ID de session
     */
    private function getSessionId() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return session_id() ?: uniqid('session_', true);
    }
    
    /**
     * Obtenir l'adresse IP du client
     */
    private function getClientIP() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
?>

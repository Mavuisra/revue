<?php
/**
 * Script pour créer la table de suivi des visites quotidiennes
 */

require_once __DIR__ . '/../config/database.php';

try {
    // Créer la table des visites
    $sql = "
    CREATE TABLE IF NOT EXISTS daily_visits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        visit_date DATE NOT NULL,
        page_views INT DEFAULT 0,
        unique_visitors INT DEFAULT 0,
        total_visits INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_date (visit_date),
        INDEX idx_visit_date (visit_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✅ Table daily_visits créée avec succès\n";
    
    // Créer la table des sessions pour les visiteurs uniques
    $sql2 = "
    CREATE TABLE IF NOT EXISTS visitor_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        session_id VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        visit_date DATE NOT NULL,
        first_visit TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        page_count INT DEFAULT 1,
        UNIQUE KEY unique_session_date (session_id, visit_date),
        INDEX idx_visit_date (visit_date),
        INDEX idx_ip_date (ip_address, visit_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql2);
    echo "✅ Table visitor_sessions créée avec succès\n";
    
    // Insérer des données de test pour les 30 derniers jours
    $testData = [];
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $pageViews = rand(50, 200);
        $uniqueVisitors = rand(20, 80);
        $totalVisits = $pageViews + rand(10, 50);
        
        $testData[] = "('$date', $pageViews, $uniqueVisitors, $totalVisits)";
    }
    
    $insertSql = "
    INSERT IGNORE INTO daily_visits (visit_date, page_views, unique_visitors, total_visits) 
    VALUES " . implode(', ', $testData);
    
    $pdo->exec($insertSql);
    echo "✅ Données de test insérées pour les 30 derniers jours\n";
    
    echo "\n🎉 Installation terminée avec succès !\n";
    echo "Vous pouvez maintenant utiliser le système de tracking des visites.\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur lors de la création des tables : " . $e->getMessage() . "\n";
}
?>

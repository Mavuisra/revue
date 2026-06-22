<?php
/**
 * Script pour ajouter les statistiques d'achat au dashboard
 */

require_once __DIR__ . '/../config/database.php';

echo "<h1>💰 Ajout des statistiques d'achat au dashboard</h1>";
echo "<hr>";

try {
    // Vérifier si la table article_purchases existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'article_purchases'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        echo "<div class='alert alert-warning'>";
        echo "<h4>⚠️ Table article_purchases non trouvée</h4>";
        echo "<p>La table des achats n'existe pas encore. Créons-la d'abord.</p>";
        echo "</div>";
        
        // Créer la table article_purchases
        $createTableSQL = "
        CREATE TABLE IF NOT EXISTS article_purchases (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            article_id INT NOT NULL,
            order_number VARCHAR(100) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
            payment_response TEXT,
            flexpay_response TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_article_id (article_id),
            INDEX idx_order_number (order_number),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($createTableSQL);
        echo "<p style='color: green;'>✅ Table article_purchases créée</p>";
    }
    
    // Tester les requêtes de statistiques
    echo "<h2>📊 Test des statistiques d'achat</h2>";
    
    // Statistiques générales
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM article_purchases WHERE status = 'completed'");
    $totalPurchases = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Achats terminés :</strong> $totalPurchases</p>";
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as unique_buyers FROM article_purchases WHERE status = 'completed'");
    $uniqueBuyers = $stmt->fetch(PDO::FETCH_ASSOC)['unique_buyers'];
    echo "<p><strong>Acheteurs uniques :</strong> $uniqueBuyers</p>";
    
    $stmt = $pdo->query("SELECT SUM(amount) as total_revenue FROM article_purchases WHERE status = 'completed'");
    $totalRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;
    echo "<p><strong>Revenus totaux :</strong> " . number_format($totalRevenue, 0, ',', ' ') . " CDF</p>";
    
    // Statistiques d'aujourd'hui
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as today_purchases,
            COUNT(DISTINCT user_id) as today_buyers,
            SUM(amount) as today_revenue
        FROM article_purchases 
        WHERE status = 'completed' 
        AND DATE(created_at) = CURDATE()
    ");
    $todayStats = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Achats aujourd'hui :</strong> " . $todayStats['today_purchases'] . "</p>";
    echo "<p><strong>Acheteurs aujourd'hui :</strong> " . $todayStats['today_buyers'] . "</p>";
    echo "<p><strong>Revenus aujourd'hui :</strong> " . number_format($todayStats['today_revenue'], 0, ',', ' ') . " CDF</p>";
    
    // Taux de conversion
    $stmt = $pdo->query("SELECT COUNT(DISTINCT session_id) as unique_visitors FROM visitor_sessions WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $visitors = $stmt->fetch(PDO::FETCH_ASSOC)['unique_visitors'];
    
    $conversionRate = $visitors > 0 ? ($uniqueBuyers / $visitors) * 100 : 0;
    echo "<p><strong>Visiteurs uniques (30j) :</strong> $visitors</p>";
    echo "<p><strong>Taux de conversion :</strong> " . round($conversionRate, 2) . "%</p>";
    
    echo "<div class='alert alert-success'>";
    echo "<h4>✅ Statistiques d'achat fonctionnelles</h4>";
    echo "<p>Les requêtes de statistiques d'achat fonctionnent correctement !</p>";
    echo "<p>Vous pouvez maintenant les intégrer dans le dashboard.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Erreur</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".alert { padding: 15px; margin: 15px 0; border-radius: 5px; }";
echo ".alert-success { background: #d4edda; border: 1px solid #c3e6cb; }";
echo ".alert-warning { background: #fff3cd; border: 1px solid #ffeaa7; }";
echo ".alert-danger { background: #f8d7da; border: 1px solid #f5c6cb; }";
echo "</style>";

echo "<p><a href='dashboard.php' class='btn btn-primary'>📊 Voir le dashboard</a></p>";
?>

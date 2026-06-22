<?php
/**
 * Script pour créer le système d'achats abandonnés
 */

require_once __DIR__ . '/../config/database.php';

echo "<h1>🛒 Création du système d'achats abandonnés</h1>";
echo "<hr>";

try {
    // 1. Créer la table abandoned_purchases
    echo "<h2>1. 📊 Création de la table abandoned_purchases</h2>";
    
    $sql = "
    CREATE TABLE IF NOT EXISTS abandoned_purchases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        article_id INT NOT NULL,
        article_title VARCHAR(500) NOT NULL,
        article_price DECIMAL(10,2) NOT NULL DEFAULT 2.00,
        user_email VARCHAR(255) NOT NULL,
        user_name VARCHAR(255) NOT NULL,
        purchase_started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_activity_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        expired_at TIMESTAMP NULL,
        status ENUM('active', 'completed', 'expired') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_article (user_id, article_id),
        INDEX idx_status (status),
        INDEX idx_purchase_started (purchase_started_at),
        INDEX idx_last_activity (last_activity_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql);
    echo "<p>✅ Table abandoned_purchases créée avec succès</p>";
    
    // 2. Créer la table email_campaigns (si elle n'existe pas)
    echo "<h2>2. 📧 Création de la table email_campaigns</h2>";
    
    $sql = "
    CREATE TABLE IF NOT EXISTS email_campaigns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        abandoned_purchase_id INT NOT NULL,
        campaign_type ENUM('abandoned_purchase_1', 'abandoned_purchase_3') NOT NULL,
        email_subject VARCHAR(255) NOT NULL,
        recipient_email VARCHAR(255) NOT NULL,
        status ENUM('sent', 'failed') DEFAULT 'sent',
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        error_message TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_abandoned_purchase (abandoned_purchase_id),
        INDEX idx_campaign_type (campaign_type),
        INDEX idx_sent_at (sent_at),
        FOREIGN KEY (abandoned_purchase_id) REFERENCES abandoned_purchases(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql);
    echo "<p>✅ Table email_campaigns créée avec succès</p>";
    
    // 3. Créer des données de test
    echo "<h2>3. 🧪 Création de données de test</h2>";
    
    // Vérifier s'il y a des articles publiés
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'published'");
    $articleCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($articleCount > 0) {
        // Récupérer quelques articles et utilisateurs pour les tests
        $stmt = $pdo->query("
            SELECT a.id, a.title 
            FROM article_submissions a 
            WHERE a.status = 'published' 
            ORDER BY a.id DESC 
            LIMIT 3
        ");
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->query("
            SELECT id, name, email 
            FROM admins 
            ORDER BY id 
            LIMIT 3
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($articles && $users) {
            $stmt = $pdo->prepare("
                INSERT INTO abandoned_purchases (
                    user_id, article_id, article_title, article_price,
                    user_email, user_name, purchase_started_at, 
                    last_activity_at, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            
            $testData = [
                [
                    'user_id' => $users[0]['id'],
                    'article_id' => $articles[0]['id'],
                    'article_title' => $articles[0]['title'],
                    'article_price' => 2.00,
                    'user_email' => $users[0]['email'],
                    'user_name' => $users[0]['name'],
                    'purchase_started_at' => date('Y-m-d H:i:s', strtotime('-3 hours')), // 3h ago
                    'last_activity_at' => date('Y-m-d H:i:s', strtotime('-3 hours'))
                ],
                [
                    'user_id' => $users[1]['id'] ?? $users[0]['id'],
                    'article_id' => $articles[1]['id'] ?? $articles[0]['id'],
                    'article_title' => $articles[1]['title'] ?? $articles[0]['title'],
                    'article_price' => 2.00,
                    'user_email' => $users[1]['email'] ?? $users[0]['email'],
                    'user_name' => $users[1]['name'] ?? $users[0]['name'],
                    'purchase_started_at' => date('Y-m-d H:i:s', strtotime('-4 days')), // 4 days ago
                    'last_activity_at' => date('Y-m-d H:i:s', strtotime('-4 days'))
                ]
            ];
            
            foreach ($testData as $data) {
                $stmt->execute([
                    $data['user_id'],
                    $data['article_id'],
                    $data['article_title'],
                    $data['article_price'],
                    $data['user_email'],
                    $data['user_name'],
                    $data['purchase_started_at'],
                    $data['last_activity_at']
                ]);
            }
            
            echo "<p>✅ Données de test créées avec succès</p>";
        } else {
            echo "<p>⚠️ Pas assez de données pour créer des tests</p>";
        }
    } else {
        echo "<p>⚠️ Aucun article publié trouvé</p>";
    }
    
    // 4. Vérification des tables créées
    echo "<h2>4. ✅ Vérification des tables</h2>";
    
    $tables = ['abandoned_purchases', 'email_campaigns'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->fetch()) {
            echo "<p>✅ Table '$table' : Existe</p>";
        } else {
            echo "<p>❌ Table '$table' : Manquante</p>";
        }
    }
    
    // 5. Statistiques
    echo "<h2>5. 📊 Statistiques</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM abandoned_purchases");
    $abandonedCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p><strong>Achats abandonnés :</strong> $abandonedCount</p>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM email_campaigns");
    $campaignCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p><strong>Campagnes e-mail :</strong> $campaignCount</p>";
    
    echo "<hr>";
    echo "<h2>🎉 Système d'achats abandonnés créé avec succès !</h2>";
    echo "<p>Le système est maintenant prêt à être utilisé.</p>";
    echo "<p><strong>Prochaines étapes :</strong></p>";
    echo "<ul>";
    echo "<li>Intégrer le tracking dans les pages d'articles</li>";
    echo "<li>Configurer le cron job pour l'envoi automatique</li>";
    echo "<li>Tester le système avec <a href='test_abandoned_purchase_system.php'>test_abandoned_purchase_system.php</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>❌ Erreur</h4>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>














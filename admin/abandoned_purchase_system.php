<?php
/**
 * Système d'e-mails pour achats abandonnés - Adapté à l'architecture Congo-Afrique
 * 
 * Ce système track les utilisateurs qui :
 * 1. Consultent un article (view)
 * 2. Commencent le processus d'achat mais ne le finalisent pas
 * 3. Reçoivent des e-mails de rappel personnalisés
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/CartTracker.php';
require_once __DIR__ . '/../src/AbandonedCartMailer.php';

use App\CartTracker;
use App\AbandonedCartMailer;

echo "<h1>🛒 Système d'achats abandonnés - Congo-Afrique</h1>";
echo "<hr>";

try {
    // 1. Créer les tables nécessaires
    echo "<h2>📋 Création des tables</h2>";
    
    // Table pour tracker les interactions d'achat
    $createAbandonedCartsTable = "
    CREATE TABLE IF NOT EXISTS abandoned_carts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        article_id INT NOT NULL,
        article_title VARCHAR(500) NOT NULL,
        article_price DECIMAL(10,2) NOT NULL DEFAULT 2.00,
        cart_created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_activity_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        email_sent_1 BOOLEAN DEFAULT FALSE,
        email_sent_1_at TIMESTAMP NULL,
        email_sent_3 BOOLEAN DEFAULT FALSE,
        email_sent_3_at TIMESTAMP NULL,
        status ENUM('active', 'completed', 'expired') DEFAULT 'active',
        user_email VARCHAR(255) NOT NULL,
        user_name VARCHAR(255) NOT NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_article_id (article_id),
        INDEX idx_status (status),
        INDEX idx_cart_created_at (cart_created_at),
        INDEX idx_last_activity_at (last_activity_at),
        INDEX idx_email_sent_1 (email_sent_1),
        INDEX idx_email_sent_3 (email_sent_3)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createAbandonedCartsTable);
    echo "<p style='color: green;'>✅ Table abandoned_carts créée</p>";
    
    // Table pour les campagnes d'e-mails
    $createEmailCampaignsTable = "
    CREATE TABLE IF NOT EXISTS email_campaigns (
        id INT AUTO_INCREMENT PRIMARY KEY,
        campaign_type ENUM('abandoned_cart_1', 'abandoned_cart_3') NOT NULL,
        abandoned_cart_id INT NOT NULL,
        user_id INT NOT NULL,
        user_email VARCHAR(255) NOT NULL,
        user_name VARCHAR(255) NOT NULL,
        article_id INT NOT NULL,
        article_title VARCHAR(500) NOT NULL,
        article_price DECIMAL(10,2) NOT NULL,
        email_subject VARCHAR(255) NOT NULL,
        email_content TEXT NOT NULL,
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('sent', 'failed', 'bounced') DEFAULT 'sent',
        error_message TEXT NULL,
        opened_at TIMESTAMP NULL,
        clicked_at TIMESTAMP NULL,
        converted_at TIMESTAMP NULL,
        FOREIGN KEY (abandoned_cart_id) REFERENCES abandoned_carts(id) ON DELETE CASCADE,
        INDEX idx_campaign_type (campaign_type),
        INDEX idx_user_id (user_id),
        INDEX idx_sent_at (sent_at),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createEmailCampaignsTable);
    echo "<p style='color: green;'>✅ Table email_campaigns créée</p>";
    
    // Table pour le tracking des interactions
    $createCartTrackingTable = "
    CREATE TABLE IF NOT EXISTS cart_tracking (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        article_id INT NOT NULL,
        action ENUM('view', 'add_to_cart', 'remove_from_cart', 'checkout_start', 'checkout_complete', 'abandon') NOT NULL,
        session_id VARCHAR(255) NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_article_id (article_id),
        INDEX idx_action (action),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createCartTrackingTable);
    echo "<p style='color: green;'>✅ Table cart_tracking créée</p>";
    
    // 2. Vérifier les données existantes
    echo "<h2>📊 Vérification des données</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'");
    $userCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'published'");
    $articleCount = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_purchases WHERE status = 'completed'");
    $purchaseCount = $stmt->fetch()['count'];
    
    echo "<p>✅ Utilisateurs actifs: $userCount</p>";
    echo "<p>✅ Articles publiés: $articleCount</p>";
    echo "<p>✅ Achats complétés: $purchaseCount</p>";
    
    // 3. Créer des données de test si nécessaire
    if ($userCount > 0 && $articleCount > 0) {
        echo "<h2>🧪 Création de données de test</h2>";
        
        // Récupérer quelques utilisateurs et articles pour les tests
        $stmt = $pdo->query("
            SELECT u.id as user_id, u.name, u.email, a.id as article_id, a.title
            FROM users u
            CROSS JOIN article_submissions a
            WHERE u.status = 'active' AND a.status = 'published'
            LIMIT 3
        ");
        $testData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($testData as $data) {
            // Vérifier si ce panier abandonné existe déjà
            $stmt = $pdo->prepare("SELECT id FROM abandoned_carts WHERE user_id = ? AND article_id = ?");
            $stmt->execute([$data['user_id'], $data['article_id']]);
            
            if ($stmt->rowCount() == 0) {
                // Vérifier que l'utilisateur n'a pas déjà acheté cet article
                $stmt = $pdo->prepare("SELECT id FROM article_purchases WHERE user_id = ? AND article_id = ? AND status = 'completed'");
                $stmt->execute([$data['user_id'], $data['article_id']]);
                
                if ($stmt->rowCount() == 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO abandoned_carts (user_id, article_id, article_title, article_price, user_email, user_name, cart_created_at, last_activity_at)
                        VALUES (?, ?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR))
                    ");
                    $stmt->execute([
                        $data['user_id'],
                        $data['article_id'],
                        $data['title'],
                        2.00, // Prix fixe de votre système
                        $data['email'],
                        $data['name']
                    ]);
                    echo "<p>✅ Panier abandonné de test créé pour: " . $data['name'] . " - " . $data['title'] . "</p>";
                }
            }
        }
    }
    
    // 4. Configuration du système
    echo "<h2>⚙️ Configuration du système</h2>";
    echo "<div class='row'>";
    echo "<div class='col-md-6'>";
    echo "<h4>📧 Paramètres d'e-mails</h4>";
    echo "<ul>";
    echo "<li><strong>E-mail immédiat :</strong> 2 heures après l'abandon</li>";
    echo "<li><strong>E-mail de suivi :</strong> 3 jours après le premier</li>";
    echo "<li><strong>Prix des articles :</strong> 2.00 USD (fixe)</li>";
    echo "<li><strong>Réduction offerte :</strong> 15% dans l'e-mail de suivi</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div class='col-md-6'>";
    echo "<h4>🔧 Intégration</h4>";
    echo "<p>Pour intégrer le tracking dans vos pages d'articles :</p>";
    echo "<pre class='bg-light p-3 rounded'><code>// Dans pages/article.php
require_once 'includes/cart_tracking_integration.php';

// Après la ligne de vérification d'achat
if (!$purchase) {
    trackArticleView(\$_SESSION['user_id'], \$article_id);
}</code></pre>";
    echo "</div>";
    echo "</div>";
    
    // 5. Instructions d'utilisation
    echo "<h2>📚 Instructions d'utilisation</h2>";
    echo "<div class='alert alert-info'>";
    echo "<h4>🎯 Comment ça fonctionne</h4>";
    echo "<ol>";
    echo "<li><strong>Consultation :</strong> L'utilisateur consulte un article</li>";
    echo "<li><strong>Tracking :</strong> Le système enregistre l'interaction</li>";
    echo "<li><strong>Abandon :</strong> Si l'utilisateur ne finalise pas l'achat</li>";
    echo "<li><strong>E-mail immédiat :</strong> Rappel envoyé après 2h</li>";
    echo "<li><strong>E-mail de suivi :</strong> Offre spéciale après 3 jours</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<hr>";
    echo "<h2>✅ Système créé avec succès !</h2>";
    echo "<p>Le système d'achats abandonnés est maintenant adapté à votre architecture.</p>";
    echo "<div class='row'>";
    echo "<div class='col-md-4'>";
    echo "<a href='test_abandoned_cart_system.php' class='btn btn-primary btn-lg w-100'>";
    echo "<i class='bi bi-play-circle me-2'></i>Tester le système";
    echo "</a>";
    echo "</div>";
    echo "<div class='col-md-4'>";
    echo "<a href='abandoned_cart_dashboard.php' class='btn btn-success btn-lg w-100'>";
    echo "<i class='bi bi-speedometer2 me-2'></i>Tableau de bord";
    echo "</a>";
    echo "</div>";
    echo "<div class='col-md-4'>";
    echo "<a href='demo_abandoned_cart_emails.php' class='btn btn-info btn-lg w-100'>";
    echo "<i class='bi bi-envelope me-2'></i>Voir les e-mails";
    echo "</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Erreur</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

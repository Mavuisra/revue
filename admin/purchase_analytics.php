<?php
/**
 * Page d'analytiques des achats détaillées
 */

session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

// Vérifier l'authentification admin
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

require_once 'includes/header.php';

echo "<div class='container-fluid'>";
echo "<div class='row'>";
echo "<div class='col-12'>";

echo "<div class='d-flex justify-content-between align-items-center mb-4'>";
echo "<h1 class='h3 mb-0'>💰 Analytiques des achats</h1>";
echo "<a href='dashboard.php' class='btn btn-outline-primary'>📊 Retour au dashboard</a>";
echo "</div>";

try {
    // Statistiques générales
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_purchases,
            COUNT(DISTINCT user_id) as unique_buyers,
            SUM(amount) as total_revenue,
            AVG(amount) as average_purchase_value,
            MIN(amount) as min_purchase,
            MAX(amount) as max_purchase
        FROM article_purchases 
        WHERE status = 'completed'
    ");
    $generalStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Achats par mois (12 derniers mois)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as purchases,
            COUNT(DISTINCT user_id) as buyers,
            SUM(amount) as revenue
        FROM article_purchases 
        WHERE status = 'completed' 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ");
    $monthlyStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Top articles achetés
    $stmt = $pdo->query("
        SELECT 
            a.id, a.title, a.author_name, a.citation_journal_title,
            COUNT(ap.id) as purchase_count,
            SUM(ap.amount) as total_revenue,
            AVG(ap.amount) as avg_price
        FROM article_purchases ap
        JOIN article_submissions a ON ap.article_id = a.id
        WHERE ap.status = 'completed'
        GROUP BY a.id, a.title, a.author_name, a.citation_journal_title
        ORDER BY purchase_count DESC
        LIMIT 20
    ");
    $topArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Achats par statut
    $stmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count,
            SUM(amount) as total_amount,
            AVG(amount) as avg_amount
        FROM article_purchases 
        GROUP BY status
        ORDER BY count DESC
    ");
    $statusStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Achats récents avec plus de détails
    $stmt = $pdo->query("
        SELECT 
            ap.*, a.title as article_title, a.author_name as article_author,
            a.citation_journal_title, a.doi
        FROM article_purchases ap
        JOIN article_submissions a ON ap.article_id = a.id
        ORDER BY ap.created_at DESC
        LIMIT 50
    ");
    $recentPurchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des tentatives de paiement
    $stmt = $pdo->query("
        SELECT 
            status,
            COUNT(*) as count,
            AVG(attempts) as avg_attempts,
            MAX(attempts) as max_attempts,
            SUM(amount) as total_amount
        FROM article_purchases 
        GROUP BY status
        ORDER BY count DESC
    ");
    $attemptStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Achats par canal de paiement
    $stmt = $pdo->query("
        SELECT 
            COALESCE(channel, 'Non spécifié') as channel,
            COUNT(*) as count,
            SUM(amount) as total_amount,
            AVG(amount) as avg_amount
        FROM article_purchases 
        WHERE status = 'completed'
        GROUP BY channel
        ORDER BY count DESC
    ");
    $channelStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Affichage des statistiques générales
    echo "<div class='row mb-4'>";
    echo "<div class='col-md-2'>";
    echo "<div class='card text-center'>";
    echo "<div class='card-body'>";
    echo "<h3 class='text-primary'>" . $generalStats['total_purchases'] . "</h3>";
    echo "<p class='text-muted'>Achats totaux</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div class='col-md-2'>";
    echo "<div class='card text-center'>";
    echo "<div class='card-body'>";
    echo "<h3 class='text-success'>" . $generalStats['unique_buyers'] . "</h3>";
    echo "<p class='text-muted'>Acheteurs uniques</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div class='col-md-2'>";
    echo "<div class='card text-center'>";
    echo "<div class='card-body'>";
    echo "<h3 class='text-warning'>$" . number_format($generalStats['total_revenue'], 2, '.', ',') . "</h3>";
    echo "<p class='text-muted'>Revenus totaux (USD)</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div class='col-md-2'>";
    echo "<div class='card text-center'>";
    echo "<div class='card-body'>";
    echo "<h3 class='text-info'>$" . number_format($generalStats['average_purchase_value'], 2, '.', ',') . "</h3>";
    echo "<p class='text-muted'>Prix moyen (USD)</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div class='col-md-2'>";
    echo "<div class='card text-center'>";
    echo "<div class='card-body'>";
    echo "<h3 class='text-danger'>$" . number_format($generalStats['min_purchase'], 2, '.', ',') . "</h3>";
    echo "<p class='text-muted'>Prix min (USD)</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div class='col-md-2'>";
    echo "<div class='card text-center'>";
    echo "<div class='card-body'>";
    echo "<h3 class='text-dark'>$" . number_format($generalStats['max_purchase'], 2, '.', ',') . "</h3>";
    echo "<p class='text-muted'>Prix max (USD)</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Graphique des achats par mois
    echo "<div class='row mb-4'>";
    echo "<div class='col-12'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "<h5 class='mb-0'>📈 Évolution des achats par mois</h5>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<div class='table-responsive'>";
    echo "<table class='table table-striped'>";
    echo "<thead>";
    echo "<tr><th>Mois</th><th>Achats</th><th>Acheteurs</th><th>Revenus (USD)</th><th>Détails</th></tr>";
    echo "</thead>";
    echo "<tbody>";
    foreach ($monthlyStats as $month) {
        echo "<tr>";
        echo "<td>" . date('M Y', strtotime($month['month'] . '-01')) . "</td>";
        echo "<td>" . $month['purchases'] . "</td>";
        echo "<td>" . $month['buyers'] . "</td>";
        echo "<td>$" . number_format($month['revenue'], 2, '.', ',') . "</td>";
        echo "<td><small class='text-muted'>" . $month['purchases'] . " transactions</small></td>";
        echo "</tr>";
    }
    echo "</tbody>";
    echo "</table>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Top articles et achats récents
    echo "<div class='row mb-4'>";
    
    // Top articles
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "<h5 class='mb-0'>🏆 Top articles achetés</h5>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<div class='list-group list-group-flush'>";
    foreach ($topArticles as $article) {
        echo "<div class='list-group-item d-flex justify-content-between align-items-start'>";
        echo "<div class='ms-2 me-auto'>";
        echo "<h6 class='mb-1'>" . htmlspecialchars($article['title']) . "</h6>";
        echo "<p class='mb-1 text-muted'>Par " . htmlspecialchars($article['author_name']) . "</p>";
        echo "<small class='text-muted'>" . htmlspecialchars($article['citation_journal_title']) . "</small>";
        echo "</div>";
        echo "<div class='text-end'>";
        echo "<span class='badge bg-primary me-1'>" . $article['purchase_count'] . " achats</span>";
        echo "<br><small class='text-muted'>$" . number_format($article['total_revenue'], 2, '.', ',') . " USD</small>";
        echo "<br><small class='text-muted'>Prix moyen: $" . number_format($article['avg_price'], 2, '.', ',') . "</small>";
        echo "</div>";
        echo "</div>";
    }
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Achats récents
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "<h5 class='mb-0'>🕒 Achats récents</h5>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<div class='list-group list-group-flush'>";
    foreach (array_slice($recentPurchases, 0, 10) as $purchase) {
        $buyerName = "Utilisateur #" . $purchase['user_id'];
        $statusColor = $purchase['status'] === 'completed' ? 'success' : ($purchase['status'] === 'pending' ? 'warning' : 'danger');
        $statusText = $purchase['status'] === 'completed' ? '✅ Terminé' : ($purchase['status'] === 'pending' ? '⏳ En attente' : '❌ Échoué');
            
        echo "<div class='list-group-item'>";
        echo "<div class='d-flex justify-content-between align-items-start'>";
        echo "<div class='ms-2 me-auto'>";
        echo "<h6 class='mb-1'>" . htmlspecialchars($purchase['article_title']) . "</h6>";
        echo "<p class='mb-1 text-muted'>Par " . htmlspecialchars($purchase['article_author']) . "</p>";
        if ($purchase['citation_journal_title']) {
            echo "<small class='text-muted'>Journal: " . htmlspecialchars($purchase['citation_journal_title']) . "</small><br>";
        }
        if ($purchase['doi']) {
            echo "<small class='text-muted'>DOI: " . htmlspecialchars($purchase['doi']) . "</small><br>";
        }
        echo "<small class='text-muted'>Acheteur: " . htmlspecialchars($buyerName) . "</small>";
        echo "</div>";
        echo "<div class='text-end'>";
        echo "<span class='badge bg-$statusColor'>$statusText</span>";
        echo "<br><strong>$" . number_format($purchase['amount'], 2, '.', ',') . " USD</strong>";
        echo "<br><small class='text-muted'>" . date('d/m/Y H:i', strtotime($purchase['created_at'])) . "</small>";
        echo "<br><small class='text-muted'>Commande: " . $purchase['order_number'] . "</small>";
        if ($purchase['reference']) {
            echo "<br><small class='text-muted'>Référence: " . $purchase['reference'] . "</small>";
        }
        echo "</div>";
        echo "</div>";
        
        // Détails des tentatives
        echo "<div class='mt-2'>";
        echo "<small class='text-muted'>";
        echo "Tentatives: " . $purchase['attempts'];
        if ($purchase['last_attempt']) {
            echo " | Dernière tentative: " . date('d/m/Y H:i', strtotime($purchase['last_attempt']));
        }
        if ($purchase['payment_method']) {
            echo " | Méthode: " . ucfirst($purchase['payment_method']);
        }
        if ($purchase['channel']) {
            echo " | Canal: " . strtoupper($purchase['channel']);
        }
        if ($purchase['ip_address']) {
            echo " | IP: " . $purchase['ip_address'];
        }
        echo "</small>";
        echo "</div>";
        echo "</div>";
    }
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Répartition par statut
    echo "<div class='row mb-4'>";
    echo "<div class='col-12'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "<h5 class='mb-0'>📊 Répartition par statut</h5>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<div class='row'>";
    foreach ($statusStats as $status) {
        $statusColor = $status['status'] === 'completed' ? 'success' : 
                      ($status['status'] === 'pending' ? 'warning' : 'danger');
        echo "<div class='col-md-3'>";
        echo "<div class='card text-center'>";
        echo "<div class='card-body'>";
        echo "<h4 class='text-$statusColor'>" . $status['count'] . "</h4>";
        echo "<p class='text-muted'>" . ucfirst($status['status']) . "</p>";
        echo "<small class='text-muted'>$" . number_format($status['total_amount'], 2, '.', ',') . " USD</small>";
        echo "<br><small class='text-muted'>Moy: $" . number_format($status['avg_amount'], 2, '.', ',') . " USD</small>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
    }
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Statistiques des tentatives de paiement
    echo "<div class='row mb-4'>";
    echo "<div class='col-12'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "<h5 class='mb-0'>🔄 Statistiques des tentatives de paiement</h5>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<div class='table-responsive'>";
    echo "<table class='table table-striped'>";
    echo "<thead>";
    echo "<tr><th>Statut</th><th>Nombre</th><th>Tentatives moyennes</th><th>Tentatives max</th><th>Montant total (USD)</th></tr>";
    echo "</thead>";
    echo "<tbody>";
    foreach ($attemptStats as $attempt) {
        $statusColor = $attempt['status'] === 'completed' ? 'success' : ($attempt['status'] === 'pending' ? 'warning' : 'danger');
        echo "<tr>";
        echo "<td><span class='badge bg-$statusColor'>" . ucfirst($attempt['status']) . "</span></td>";
        echo "<td>" . $attempt['count'] . "</td>";
        echo "<td>" . number_format($attempt['avg_attempts'], 1) . "</td>";
        echo "<td>" . $attempt['max_attempts'] . "</td>";
        echo "<td>$" . number_format($attempt['total_amount'], 2, '.', ',') . "</td>";
        echo "</tr>";
    }
    echo "</tbody>";
    echo "</table>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Statistiques par canal de paiement
    echo "<div class='row mb-4'>";
    echo "<div class='col-12'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>";
    echo "<h5 class='mb-0'>💳 Répartition par canal de paiement</h5>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<div class='row'>";
    foreach ($channelStats as $channel) {
        echo "<div class='col-md-3'>";
        echo "<div class='card text-center'>";
        echo "<div class='card-body'>";
        echo "<h4 class='text-primary'>" . $channel['count'] . "</h4>";
        echo "<p class='text-muted'>" . ucfirst($channel['channel']) . "</p>";
        echo "<small class='text-muted'>$" . number_format($channel['total_amount'], 2, '.', ',') . " USD</small>";
        echo "<br><small class='text-muted'>Moy: $" . number_format($channel['avg_amount'], 2, '.', ',') . "</small>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
    }
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Erreur</h4>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "</div>";
echo "</div>";
echo "</div>";

require_once 'includes/footer.php';
?>

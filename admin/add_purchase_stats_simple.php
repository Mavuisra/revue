<?php
/**
 * Script simple pour ajouter les statistiques d'achat au dashboard
 */

echo "<h1>💰 Ajout des statistiques d'achat au dashboard</h1>";
echo "<hr>";

// Lire le fichier dashboard
$dashboardFile = 'admin/dashboard.php';
$content = file_get_contents($dashboardFile);

// Code PHP à ajouter après les statistiques de la newsletter
$phpCode = '
// Récupérer les statistiques d\'achat
try {
    // Statistiques générales d\'achat
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM article_purchases WHERE status = \'completed\'");
    $total_purchases = $stmt->fetch(PDO::FETCH_ASSOC)[\'total\'];
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as unique_buyers FROM article_purchases WHERE status = \'completed\'");
    $unique_buyers = $stmt->fetch(PDO::FETCH_ASSOC)[\'unique_buyers\'];
    
    $stmt = $pdo->query("SELECT SUM(amount) as total_revenue FROM article_purchases WHERE status = \'completed\'");
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)[\'total_revenue\'] ?? 0;
    
    // Statistiques d\'aujourd\'hui
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as today_purchases,
            COUNT(DISTINCT user_id) as today_buyers,
            SUM(amount) as today_revenue
        FROM article_purchases 
        WHERE status = \'completed\' 
        AND DATE(created_at) = CURDATE()
    ");
    $today_purchase_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Taux de conversion
    $stmt = $pdo->query("SELECT COUNT(DISTINCT session_id) as unique_visitors FROM visitor_sessions WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $unique_visitors = $stmt->fetch(PDO::FETCH_ASSOC)[\'unique_visitors\'];
    $conversion_rate = $unique_visitors > 0 ? round(($unique_buyers / $unique_visitors) * 100, 1) : 0;
    
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques d\'achat : " . $e->getMessage());
    $total_purchases = 0;
    $unique_buyers = 0;
    $total_revenue = 0;
    $today_purchase_stats = [\'today_purchases\' => 0, \'today_buyers\' => 0, \'today_revenue\' => 0];
    $conversion_rate = 0;
}
';

// Trouver la position pour insérer le code PHP
$insertPosition = strpos($content, '// Traitement de la modification d\'un article');
if ($insertPosition !== false) {
    $newContent = substr_replace($content, $phpCode . "\n\n", $insertPosition, 0);
    file_put_contents($dashboardFile, $newContent);
    echo "✅ Code PHP des statistiques d'achat ajouté\n";
} else {
    echo "❌ Position d'insertion PHP non trouvée\n";
}

// Maintenant ajoutons les cartes HTML
$htmlCode = '
            <!-- Statistiques d\'achat -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="100">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-cart-check text-primary fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-primary mb-0"><?php echo $total_purchases; ?></h3>
                                    <p class="text-muted mb-0">Achats totaux</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="200">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-success bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-people text-success fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-success mb-0"><?php echo $unique_buyers; ?></h3>
                                    <p class="text-muted mb-0">Acheteurs uniques</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="300">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-warning bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-currency-dollar text-warning fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-warning mb-0"><?php echo number_format($total_revenue, 0, \',\', \' \'); ?></h3>
                                    <p class="text-muted mb-0">Revenus (CDF)</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="400">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-info bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-graph-up-arrow text-info fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-info mb-0"><?php echo $conversion_rate; ?>%</h3>
                                    <p class="text-muted mb-0">Taux de conversion</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistiques d\'aujourd\'hui -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="500">
                        <div class="card-header bg-white py-3 border-0">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="bi bi-calendar-day text-primary me-2"></i>
                                Aujourd\'hui
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <h4 class="text-primary"><?php echo $today_purchase_stats[\'today_purchases\']; ?></h4>
                                    <p class="text-muted">Achats</p>
                                </div>
                                <div class="col-md-4">
                                    <h4 class="text-success"><?php echo $today_purchase_stats[\'today_buyers\']; ?></h4>
                                    <p class="text-muted">Acheteurs</p>
                                </div>
                                <div class="col-md-4">
                                    <h4 class="text-warning"><?php echo number_format($today_purchase_stats[\'today_revenue\'], 0, \',\', \' \'); ?> CDF</h4>
                                    <p class="text-muted">Revenus</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
';

// Trouver la position pour insérer le HTML (avant le graphique des visites)
$htmlPosition = strpos($content, '<!-- Graphique des visites -->');
if ($htmlPosition !== false) {
    $newContent = substr_replace($content, $htmlCode . "\n\n            ", $htmlPosition, 0);
    file_put_contents($dashboardFile, $newContent);
    echo "✅ Cartes HTML des statistiques d'achat ajoutées\n";
} else {
    echo "❌ Position d'insertion HTML non trouvée\n";
}

echo "✅ Intégration des statistiques d'achat terminée !\n";
echo "📊 Vérifiez le dashboard : admin/dashboard.php\n";
?>

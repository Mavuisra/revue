<?php
/**
 * Script de surveillance des soumissions Crossref
 * Affiche les statistiques et l'état des soumissions
 */

// Démarrer la session
session_start();

// Vérifier l'authentification admin
if (!isset($_SESSION['admin']) || !$_SESSION['admin']) {
    header('Location: /admin/connexion');
    exit();
}

// Définir le chemin de base s'il n'est pas déjà défini
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/constants.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';

// Vérifier et créer la table crossref_deposits si elle n'existe pas
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'crossref_deposits'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        $sql = "
        CREATE TABLE IF NOT EXISTS crossref_deposits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            doi VARCHAR(255) NOT NULL,
            status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
            http_code INT DEFAULT 0,
            response TEXT,
            error TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_article_id (article_id),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $pdo->exec($sql);
    }
} catch (Exception $e) {
    error_log("Erreur lors de la création de la table crossref_deposits : " . $e->getMessage());
}

// Traitement des actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'retry_failed':
                // Réessayer les soumissions échouées
                try {
                    $stmt = $pdo->prepare("
                        SELECT a.* 
                        FROM article_submissions a
                        JOIN crossref_deposits c ON a.id = c.article_id 
                        WHERE c.status = 'failed'
                        AND c.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
                        ORDER BY c.created_at DESC
                    ");
                    $stmt->execute();
                    $failed_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($failed_articles)) {
                        $message = "Aucune soumission échouée récente à réessayer.";
                    } else {
                        $retry_count = 0;
                        foreach ($failed_articles as $article) {
                            // Marquer pour nouvelle tentative
                            $stmt = $pdo->prepare("
                                UPDATE crossref_deposits 
                                SET status = 'pending', updated_at = NOW() 
                                WHERE article_id = ? AND status = 'failed'
                            ");
                            $stmt->execute([$article['id']]);
                            $retry_count++;
                        }
                        $message = "{$retry_count} articles marqués pour nouvelle tentative.";
                    }
                } catch (Exception $e) {
                    $error = "Erreur lors de la préparation des nouvelles tentatives: " . $e->getMessage();
                }
                break;
                
            case 'clean_old_failures':
                // Nettoyer les anciens échecs
                try {
                    $stmt = $pdo->prepare("
                        DELETE FROM crossref_deposits 
                        WHERE status = 'failed' 
                        AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
                    ");
                    $stmt->execute();
                    $deleted_count = $stmt->rowCount();
                    $message = "{$deleted_count} anciens échecs supprimés.";
                } catch (Exception $e) {
                    $error = "Erreur lors du nettoyage: " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupérer les statistiques détaillées
$stats = [];

// Statistiques générales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_articles,
        SUM(CASE WHEN doi IS NOT NULL AND doi != '' THEN 1 ELSE 0 END) as with_doi,
        SUM(CASE WHEN doi IS NULL OR doi = '' THEN 1 ELSE 0 END) as without_doi
    FROM article_submissions 
    WHERE status = 'published'
");
$stmt->execute();
$general_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Statistiques Crossref
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_submissions,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count
    FROM crossref_deposits
");
$stmt->execute();
$crossref_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Articles en attente de soumission
$stmt = $pdo->prepare("
    SELECT COUNT(*) as pending_submission
    FROM article_submissions a
    LEFT JOIN crossref_deposits c ON a.id = c.article_id AND c.status = 'success'
    WHERE a.status = 'published' 
    AND (a.doi IS NOT NULL AND a.doi != '')
    AND c.article_id IS NULL
");
$stmt->execute();
$pending_submission = $stmt->fetch(PDO::FETCH_ASSOC)['pending_submission'];

// Échecs récents (7 derniers jours)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as recent_failures
    FROM crossref_deposits 
    WHERE status = 'failed' 
    AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$recent_failures = $stmt->fetch(PDO::FETCH_ASSOC)['recent_failures'];

// Dernières soumissions
$stmt = $pdo->prepare("
    SELECT c.*, a.title, a.doi as article_doi
    FROM crossref_deposits c
    JOIN article_submissions a ON c.article_id = a.id
    ORDER BY c.created_at DESC
    LIMIT 20
");
$stmt->execute();
$recent_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Échecs récents avec détails
$stmt = $pdo->prepare("
    SELECT c.*, a.title, a.doi as article_doi
    FROM crossref_deposits c
    JOIN article_submissions a ON c.article_id = a.id
    WHERE c.status = 'failed'
    ORDER BY c.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_failures_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques par mois
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM crossref_deposits
    WHERE created_at > DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
");
$stmt->execute();
$monthly_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surveillance Crossref | Admin Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .success-card {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        .warning-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        .info-card {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        .danger-card {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">
                        <i class="bi bi-graph-up me-2"></i>
                        Surveillance Crossref
                    </h1>
                    <div>
                        <a href="submit_existing_articles_to_crossref.php" class="btn btn-primary me-2">
                            <i class="bi bi-cloud-upload me-1"></i>Soumettre Articles
                        </a>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Retour
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistiques générales -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card stats-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-file-text fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $general_stats['total_articles']; ?></h3>
                                <p class="mb-0">Articles publiés</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card info-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-tag fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $general_stats['with_doi']; ?></h3>
                                <p class="mb-0">Avec DOI</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card warning-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-exclamation-triangle fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $general_stats['without_doi']; ?></h3>
                                <p class="mb-0">Sans DOI</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card success-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-check-circle fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $crossref_stats['success_count']; ?></h3>
                                <p class="mb-0">Soumis avec succès</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card danger-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-x-circle fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $crossref_stats['failed_count']; ?></h3>
                                <p class="mb-0">Échecs</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card info-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-clock fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $pending_submission; ?></h3>
                                <p class="mb-0">En attente</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-tools me-2"></i>Actions de maintenance
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="retry_failed">
                                            <button type="submit" class="btn btn-warning w-100 mb-2">
                                                <i class="bi bi-arrow-clockwise me-2"></i>Réessayer les échecs récents
                                            </button>
                                        </form>
                                    </div>
                                    <div class="col-md-6">
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer les anciens échecs ?')">
                                            <input type="hidden" name="action" value="clean_old_failures">
                                            <button type="submit" class="btn btn-danger w-100 mb-2">
                                                <i class="bi bi-trash me-2"></i>Nettoyer les anciens échecs
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Graphique des soumissions par mois -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-bar-chart me-2"></i>Évolution des soumissions (6 derniers mois)
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="monthlyChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dernières soumissions et échecs -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-0 shadow">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-clock-history me-2"></i>Dernières soumissions
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_submissions)): ?>
                                    <p class="text-muted text-center">Aucune soumission récente</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Article</th>
                                                    <th>DOI</th>
                                                    <th>Statut</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach (array_slice($recent_submissions, 0, 10) as $submission): ?>
                                                    <tr>
                                                        <td>
                                                            <small><strong><?php echo htmlspecialchars(substr($submission['title'], 0, 30)) . '...'; ?></strong></small>
                                                        </td>
                                                        <td>
                                                            <code class="small"><?php echo htmlspecialchars($submission['doi']); ?></code>
                                                        </td>
                                                        <td>
                                                            <?php if ($submission['status'] === 'success'): ?>
                                                                <span class="badge bg-success">✓</span>
                                                            <?php elseif ($submission['status'] === 'failed'): ?>
                                                                <span class="badge bg-danger">✗</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning">⏳</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted">
                                                                <?php echo date('d/m H:i', strtotime($submission['created_at'])); ?>
                                                            </small>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 shadow">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-exclamation-triangle me-2"></i>Échecs récents
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_failures_details)): ?>
                                    <p class="text-muted text-center">Aucun échec récent</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Article</th>
                                                    <th>DOI</th>
                                                    <th>Code HTTP</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_failures_details as $failure): ?>
                                                    <tr>
                                                        <td>
                                                            <small><strong><?php echo htmlspecialchars(substr($failure['title'], 0, 30)) . '...'; ?></strong></small>
                                                        </td>
                                                        <td>
                                                            <code class="small"><?php echo htmlspecialchars($failure['doi']); ?></code>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-secondary"><?php echo $failure['http_code']; ?></span>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted">
                                                                <?php echo date('d/m H:i', strtotime($failure['created_at'])); ?>
                                                            </small>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Graphique des soumissions par mois
        const ctx = document.getElementById('monthlyChart').getContext('2d');
        const monthlyData = <?php echo json_encode($monthly_stats); ?>;
        
        const labels = monthlyData.map(item => {
            const [year, month] = item.month.split('-');
            const monthNames = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
            return monthNames[parseInt(month) - 1] + ' ' + year;
        }).reverse();
        
        const successData = monthlyData.map(item => parseInt(item.success)).reverse();
        const failedData = monthlyData.map(item => parseInt(item.failed)).reverse();
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Succès',
                    data: successData,
                    backgroundColor: 'rgba(40, 167, 69, 0.8)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1
                }, {
                    label: 'Échecs',
                    data: failedData,
                    backgroundColor: 'rgba(220, 53, 69, 0.8)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    </script>
</body>
</html> 
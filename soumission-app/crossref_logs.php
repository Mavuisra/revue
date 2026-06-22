<?php
// crossref_logs.php - Historique des dépôts Crossref
require 'includes/db.php';
require_once 'includes/crossref_config.php';

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filter = $_GET['filter'] ?? 'all';
$whereClause = '';
if ($filter === 'success') {
    $whereClause = 'WHERE cd.success = 1';
} elseif ($filter === 'errors') {
    $whereClause = 'WHERE cd.success = 0';
}

try {
    // Compter le total
    $countQuery = "SELECT COUNT(*) FROM crossref_deposits cd $whereClause";
    $total = $db->query($countQuery)->fetchColumn();
    $totalPages = ceil($total / $limit);
    
    // Récupérer les logs avec informations d'articles
    // Adapter selon la structure de votre table (noms français)
    $query = "SELECT 
        cd.*,
        a.titre as article_title,
        a.auteur as article_author,
        a.doi as article_doi
    FROM crossref_deposits cd
    LEFT JOIN articles a ON cd.article_id = a.id 
    $whereClause
    ORDER BY cd.id DESC 
    LIMIT $limit OFFSET $offset";
    
    $logs = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques
    $statsQuery = "SELECT 
        COUNT(*) as total,
        SUM(success) as successes,
        COUNT(*) - SUM(success) as errors,
        AVG(duration) as avg_duration
    FROM crossref_deposits";
    $stats = $db->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Erreur base de données : " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logs Crossref - Congo-Afrique</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            color: #343a40;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card.success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        .stat-card.error {
            background: linear-gradient(135deg, #fc466b 0%, #3f5efb 100%);
        }
        .stat-card.duration {
            background: linear-gradient(135deg, #fdbb2d 0%, #22c1c3 100%);
        }
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .filters {
            margin: 20px 0;
            text-align: center;
        }
        .filter-btn {
            display: inline-block;
            padding: 8px 16px;
            margin: 0 5px;
            text-decoration: none;
            border-radius: 20px;
            border: 2px solid #007bff;
            color: #007bff;
            transition: all 0.3s;
        }
        .filter-btn.active,
        .filter-btn:hover {
            background: #007bff;
            color: white;
        }
        .logs-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .logs-table th,
        .logs-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        .logs-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #495057;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: bold;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .badge-error {
            background: #f8d7da;
            color: #721c24;
        }
        .badge-test {
            background: #d1ecf1;
            color: #0c5460;
        }
        .badge-prod {
            background: #e2e3f0;
            color: #383d41;
        }
        .pagination {
            text-align: center;
            margin: 30px 0;
        }
        .pagination a {
            display: inline-block;
            padding: 8px 12px;
            margin: 0 5px;
            text-decoration: none;
            border: 1px solid #dee2e6;
            color: #007bff;
            border-radius: 4px;
        }
        .pagination a:hover,
        .pagination a.active {
            background: #007bff;
            color: white;
        }
        .back-btn {
            display: inline-block;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .error-message {
            color: white;
            background: #dc3545;
            padding: 15px;
            border-radius: 6px;
            margin: 20px 0;
        }
        .response-preview {
            max-width: 300px;
            max-height: 100px;
            overflow: hidden;
            white-space: pre-wrap;
            font-family: monospace;
            font-size: 0.8em;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="liste_articles.php" class="back-btn">← Retour aux articles</a>
        
        <div class="header">
            <h1>📊 Historique des dépôts Crossref</h1>
            <p>Suivi des envois de métadonnées vers Crossref</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="error-message">
                ❌ <?= htmlspecialchars($error) ?>
            </div>
        <?php else: ?>
            <!-- Statistiques -->
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
                    <div>Total dépôts</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-number"><?= $stats['successes'] ?? 0 ?></div>
                    <div>Succès</div>
                </div>
                <div class="stat-card error">
                    <div class="stat-number"><?= $stats['errors'] ?? 0 ?></div>
                    <div>Échecs</div>
                </div>
                <div class="stat-card duration">
                    <div class="stat-number"><?= round($stats['avg_duration'] ?? 0) ?>ms</div>
                    <div>Temps moyen</div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="filters">
                <a href="?filter=all&page=<?= $page ?>" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">
                    Tous (<?= $stats['total'] ?? 0 ?>)
                </a>
                <a href="?filter=success&page=<?= $page ?>" class="filter-btn <?= $filter === 'success' ? 'active' : '' ?>">
                    Succès (<?= $stats['successes'] ?? 0 ?>)
                </a>
                <a href="?filter=errors&page=<?= $page ?>" class="filter-btn <?= $filter === 'errors' ? 'active' : '' ?>">
                    Échecs (<?= $stats['errors'] ?? 0 ?>)
                </a>
            </div>

            <!-- Table des logs -->
            <table class="logs-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Article</th>
                        <th>Statut</th>
                        <th>Code HTTP</th>
                        <th>Durée</th>
                        <th>Environnement</th>
                        <th>Erreur/Réponse</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px;">
                                📭 Aucun dépôt Crossref trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <?= date('d/m/Y H:i', strtotime($log['created_at'] ?? $log['date_creation'] ?? 'now')) ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($log['article_title'] ?? 'Article #' . $log['article_id']) ?></strong><br>
                                    <small><?= htmlspecialchars($log['article_author'] ?? '') ?></small><br>
                                    <small style="color: #6c757d;"><?= htmlspecialchars($log['article_doi'] ?? '') ?></small>
                                </td>
                                <td>
                                    <span class="status-badge <?= $log['success'] ? 'badge-success' : 'badge-error' ?>">
                                        <?= $log['success'] ? '✅ Succès' : '❌ Échec' ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $log['http_code'] ?? 'N/A' ?>
                                </td>
                                <td>
                                    <?= $log['duration'] ? $log['duration'] . 'ms' : 'N/A' ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= strpos($log['deposit_url'], 'test.crossref') !== false ? 'badge-test' : 'badge-prod' ?>">
                                        <?= strpos($log['deposit_url'], 'test.crossref') !== false ? '🧪 Test' : '🚀 Prod' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($log['error_message']): ?>
                                        <div class="response-preview" title="<?= htmlspecialchars($log['error_message']) ?>">
                                            <?= htmlspecialchars(substr($log['error_message'], 0, 100)) ?>
                                            <?= strlen($log['error_message']) > 100 ? '...' : '' ?>
                                        </div>
                                    <?php elseif ($log['response']): ?>
                                        <div class="response-preview" title="<?= htmlspecialchars($log['response']) ?>">
                                            <?= htmlspecialchars(substr($log['response'], 0, 100)) ?>
                                            <?= strlen($log['response']) > 100 ? '...' : '' ?>
                                        </div>
                                    <?php else: ?>
                                        <em>Aucune réponse</em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?filter=<?= $filter ?>&page=<?= $page - 1 ?>">← Précédent</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <a href="?filter=<?= $filter ?>&page=<?= $i ?>" <?= $i === $page ? 'class="active"' : '' ?>>
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?filter=<?= $filter ?>&page=<?= $page + 1 ?>">Suivant →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html> 
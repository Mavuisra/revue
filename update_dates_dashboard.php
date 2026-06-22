<?php
/**
 * Dashboard de mise à jour des dates de publication
 * Interface moderne et interactive pour gérer les dates de publication des articles
 * 
 * @author Assistant IA
 * @version 1.0
 */

// Configuration de la base de données
require_once 'config/config.php';

// Fonction pour se connecter à la base de données
function connectToDatabase() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch (PDOException $e) {
        return null;
    }
}

// Fonction pour déterminer les jours possibles selon le mois
function getPossibleDays($month, $year) {
    $daysInMonth = [
        1 => 31, 2 => 28, 3 => 31, 4 => 30, 5 => 31, 6 => 30,
        7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31
    ];
    
    if ($month == 2 && date('L', mktime(0, 0, 0, 1, 1, $year))) {
        $daysInMonth[2] = 29;
    }
    
    $maxDays = $daysInMonth[$month];
    $possibleDays = [];
    
    if ($maxDays >= 28) $possibleDays[] = 28;
    if ($maxDays >= 29) $possibleDays[] = 29;
    if ($maxDays >= 30) $possibleDays[] = 30;
    if ($maxDays >= 31) $possibleDays[] = 31;
    
    return $possibleDays;
}

// Fonction pour choisir un jour aléatoire
function getRandomDay($month, $year) {
    $possibleDays = getPossibleDays($month, $year);
    return $possibleDays[array_rand($possibleDays)];
}

// Traitement des actions AJAX
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $pdo = connectToDatabase();
    
    if (!$pdo) {
        echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
        exit;
    }
    
    switch ($_POST['action']) {
        case 'get_articles':
            try {
                $stmt = $pdo->query("SELECT id, titre, annee, mois, jour FROM articles ORDER BY annee DESC, mois DESC, jour DESC");
                $articles = $stmt->fetchAll();
                
                foreach ($articles as &$article) {
                    $possibleDays = getPossibleDays($article['mois'], $article['annee']);
                    $article['possible_days'] = $possibleDays;
                    $article['needs_update'] = !in_array($article['jour'], $possibleDays);
                    $article['new_day'] = getRandomDay($article['mois'], $article['annee']);
                }
                
                echo json_encode(['success' => true, 'articles' => $articles]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
            
        case 'update_articles':
            try {
                $articleIds = $_POST['article_ids'] ?? [];
                $isSimulation = $_POST['simulation'] ?? false;
                
                if (empty($articleIds)) {
                    echo json_encode(['success' => false, 'message' => 'Aucun article sélectionné']);
                    break;
                }
                
                $updatedCount = 0;
                $skippedCount = 0;
                $results = [];
                
                foreach ($articleIds as $articleId) {
                    $stmt = $pdo->prepare("SELECT id, titre, annee, mois, jour FROM articles WHERE id = ?");
                    $stmt->execute([$articleId]);
                    $article = $stmt->fetch();
                    
                    if ($article) {
                        $possibleDays = getPossibleDays($article['mois'], $article['annee']);
                        $newDay = getRandomDay($article['mois'], $article['annee']);
                        
                        if (in_array($article['jour'], $possibleDays)) {
                            $skippedCount++;
                            $results[] = [
                                'id' => $article['id'],
                                'status' => 'skipped',
                                'message' => 'Déjà dans la plage valide'
                            ];
                        } else {
                            if (!$isSimulation) {
                                $updateStmt = $pdo->prepare("UPDATE articles SET jour = ? WHERE id = ?");
                                $updateStmt->execute([$newDay, $article['id']]);
                                $updatedCount++;
                                $results[] = [
                                    'id' => $article['id'],
                                    'status' => 'updated',
                                    'old_day' => $article['jour'],
                                    'new_day' => $newDay
                                ];
                            } else {
                                $updatedCount++;
                                $results[] = [
                                    'id' => $article['id'],
                                    'status' => 'simulated',
                                    'old_day' => $article['jour'],
                                    'new_day' => $newDay
                                ];
                            }
                        }
                    }
                }
                
                echo json_encode([
                    'success' => true,
                    'updated_count' => $updatedCount,
                    'skipped_count' => $skippedCount,
                    'results' => $results,
                    'simulation' => $isSimulation
                ]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
    exit;
}

$pdo = connectToDatabase();
$hasConnection = $pdo !== null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mise à jour des dates de publication</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .dashboard-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin: 20px auto;
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-weight: 300;
            font-size: 2.5rem;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .content {
            padding: 30px;
        }
        
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .stats-card h3 {
            margin: 0 0 15px 0;
            font-size: 1.3rem;
            font-weight: 300;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-item {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .control-panel {
            background: var(--light-bg);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .btn-custom {
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .articles-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .table-header {
            background: var(--primary-color);
            color: white;
            padding: 20px;
        }
        
        .table-container {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .table {
            margin: 0;
        }
        
        .table th {
            background: var(--light-bg);
            border: none;
            padding: 15px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .table td {
            padding: 15px;
            border: none;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-valid {
            background: #d4edda;
            color: #155724;
        }
        
        .status-invalid {
            background: #f8d7da;
            color: #721c24;
        }
        
        .checkbox-custom {
            width: 20px;
            height: 20px;
            accent-color: var(--secondary-color);
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--secondary-color);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .progress-custom {
            height: 10px;
            border-radius: 5px;
            background: #e9ecef;
        }
        
        .progress-bar-custom {
            background: linear-gradient(90deg, var(--success-color), var(--secondary-color));
            border-radius: 5px;
        }
        
        .footer {
            background: var(--dark-bg);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 30px;
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                margin: 10px;
                border-radius: 15px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .content {
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-calendar-alt"></i> Dashboard de mise à jour des dates</h1>
            <p>Gérez les dates de publication de vos articles de manière interactive</p>
        </div>
        
        <!-- Content -->
        <div class="content">
            <?php if (!$hasConnection): ?>
                <div class="alert alert-danger alert-custom">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Erreur de connexion :</strong> Impossible de se connecter à la base de données. Vérifiez la configuration.
                </div>
            <?php else: ?>
                <!-- Stats Cards -->
                <div class="stats-card">
                    <h3><i class="fas fa-chart-bar"></i> Statistiques générales</h3>
                    <div class="stats-grid" id="statsGrid">
                        <div class="stat-item">
                            <div class="stat-number" id="totalArticles">-</div>
                            <div class="stat-label">Total Articles</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number" id="validArticles">-</div>
                            <div class="stat-label">Dates Valides</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number" id="invalidArticles">-</div>
                            <div class="stat-label">À Mettre à Jour</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number" id="updateProgress">0%</div>
                            <div class="stat-label">Progression</div>
                        </div>
                    </div>
                </div>
                
                <!-- Control Panel -->
                <div class="control-panel">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4><i class="fas fa-cogs"></i> Panneau de contrôle</h4>
                            <p class="text-muted mb-0">Sélectionnez les actions à effectuer</p>
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="btn btn-outline-primary btn-custom me-2" onclick="loadArticles()">
                                <i class="fas fa-sync-alt"></i> Actualiser
                            </button>
                            <button class="btn btn-warning btn-custom me-2" onclick="simulateUpdate()">
                                <i class="fas fa-eye"></i> Simulation
                            </button>
                            <button class="btn btn-success btn-custom" onclick="executeUpdate()">
                                <i class="fas fa-play"></i> Exécuter
                            </button>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                <label class="form-check-label" for="selectAll">
                                    <strong>Sélectionner tous les articles</strong>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <span class="badge bg-primary" id="selectedCount">0 sélectionné(s)</span>
                        </div>
                    </div>
                </div>
                
                <!-- Loading -->
                <div class="loading" id="loading">
                    <div class="spinner"></div>
                    <p>Traitement en cours...</p>
                </div>
                
                <!-- Alerts -->
                <div id="alerts"></div>
                
                <!-- Articles Table -->
                <div class="articles-table">
                    <div class="table-header">
                        <h4><i class="fas fa-list"></i> Liste des articles</h4>
                        <p class="mb-0">Sélectionnez les articles à traiter</p>
                    </div>
                    <div class="table-container">
                        <table class="table" id="articlesTable">
                            <thead>
                                <tr>
                                    <th width="50">
                                        <input type="checkbox" class="checkbox-custom" id="headerCheckbox" onchange="toggleSelectAll()">
                                    </th>
                                    <th>ID</th>
                                    <th>Titre</th>
                                    <th>Date actuelle</th>
                                    <th>Jours possibles</th>
                                    <th>Nouvelle date</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody id="articlesTableBody">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="fas fa-spinner fa-spin"></i> Chargement des articles...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> 
                Dashboard de mise à jour des dates de publication - Version 1.0
            </p>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        let articles = [];
        let selectedArticles = new Set();
        
        // Charger les articles au démarrage
        document.addEventListener('DOMContentLoaded', function() {
            loadArticles();
        });
        
        // Charger les articles
        function loadArticles() {
            showLoading(true);
            
            fetch('update_dates_dashboard.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_articles'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    articles = data.articles;
                    renderArticles();
                    updateStats();
                } else {
                    showAlert('danger', 'Erreur lors du chargement des articles : ' + data.message);
                }
            })
            .catch(error => {
                showAlert('danger', 'Erreur de connexion : ' + error.message);
            })
            .finally(() => {
                showLoading(false);
            });
        }
        
        // Afficher les articles
        function renderArticles() {
            const tbody = document.getElementById('articlesTableBody');
            tbody.innerHTML = '';
            
            if (articles.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-inbox"></i> Aucun article trouvé
                        </td>
                    </tr>
                `;
                return;
            }
            
            articles.forEach(article => {
                const row = document.createElement('tr');
                const currentDate = `${article.annee}-${String(article.mois).padStart(2, '0')}-${String(article.jour).padStart(2, '0')}`;
                const newDate = `${article.annee}-${String(article.mois).padStart(2, '0')}-${String(article.new_day).padStart(2, '0')}`;
                const statusClass = article.needs_update ? 'status-invalid' : 'status-valid';
                const statusText = article.needs_update ? 'À mettre à jour' : 'Valide';
                const statusIcon = article.needs_update ? 'fa-exclamation-triangle' : 'fa-check-circle';
                
                row.innerHTML = `
                    <td>
                        <input type="checkbox" class="checkbox-custom article-checkbox" 
                               value="${article.id}" onchange="toggleArticle(${article.id})">
                    </td>
                    <td><strong>#${article.id}</strong></td>
                    <td>${article.titre.length > 50 ? article.titre.substring(0, 50) + '...' : article.titre}</td>
                    <td>${currentDate}</td>
                    <td><span class="badge bg-info">${article.possible_days.join(', ')}</span></td>
                    <td>${newDate}</td>
                    <td><span class="status-badge ${statusClass}">
                        <i class="fas ${statusIcon}"></i> ${statusText}
                    </span></td>
                `;
                
                tbody.appendChild(row);
            });
        }
        
        // Mettre à jour les statistiques
        function updateStats() {
            const total = articles.length;
            const valid = articles.filter(a => !a.needs_update).length;
            const invalid = articles.filter(a => a.needs_update).length;
            const progress = total > 0 ? Math.round((valid / total) * 100) : 0;
            
            document.getElementById('totalArticles').textContent = total;
            document.getElementById('validArticles').textContent = valid;
            document.getElementById('invalidArticles').textContent = invalid;
            document.getElementById('updateProgress').textContent = progress + '%';
        }
        
        // Basculer la sélection de tous les articles
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const headerCheckbox = document.getElementById('headerCheckbox');
            const checkboxes = document.querySelectorAll('.article-checkbox');
            
            const isChecked = selectAll.checked || headerCheckbox.checked;
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
                const articleId = parseInt(checkbox.value);
                
                if (isChecked) {
                    selectedArticles.add(articleId);
                } else {
                    selectedArticles.delete(articleId);
                }
            });
            
            updateSelectedCount();
        }
        
        // Basculer la sélection d'un article
        function toggleArticle(articleId) {
            if (selectedArticles.has(articleId)) {
                selectedArticles.delete(articleId);
            } else {
                selectedArticles.add(articleId);
            }
            
            updateSelectedCount();
            updateSelectAllCheckbox();
        }
        
        // Mettre à jour le compteur de sélection
        function updateSelectedCount() {
            document.getElementById('selectedCount').textContent = `${selectedArticles.size} sélectionné(s)`;
        }
        
        // Mettre à jour la checkbox "Sélectionner tout"
        function updateSelectAllCheckbox() {
            const selectAll = document.getElementById('selectAll');
            const headerCheckbox = document.getElementById('headerCheckbox');
            const checkboxes = document.querySelectorAll('.article-checkbox');
            const checkedCount = document.querySelectorAll('.article-checkbox:checked').length;
            
            const allChecked = checkedCount === checkboxes.length && checkboxes.length > 0;
            const someChecked = checkedCount > 0 && checkedCount < checkboxes.length;
            
            selectAll.checked = allChecked;
            headerCheckbox.checked = allChecked;
            selectAll.indeterminate = someChecked;
            headerCheckbox.indeterminate = someChecked;
        }
        
        // Simulation de mise à jour
        function simulateUpdate() {
            if (selectedArticles.size === 0) {
                showAlert('warning', 'Veuillez sélectionner au moins un article');
                return;
            }
            
            executeUpdateAction(true);
        }
        
        // Exécution de la mise à jour
        function executeUpdate() {
            if (selectedArticles.size === 0) {
                showAlert('warning', 'Veuillez sélectionner au moins un article');
                return;
            }
            
            if (!confirm('Êtes-vous sûr de vouloir mettre à jour les dates de publication ? Cette action ne peut pas être annulée.')) {
                return;
            }
            
            executeUpdateAction(false);
        }
        
        // Exécuter l'action de mise à jour
        function executeUpdateAction(isSimulation) {
            showLoading(true);
            
            const formData = new FormData();
            formData.append('action', 'update_articles');
            formData.append('article_ids', JSON.stringify(Array.from(selectedArticles)));
            formData.append('simulation', isSimulation);
            
            fetch('update_dates_dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const action = isSimulation ? 'simulée' : 'effectuée';
                    showAlert('success', `Mise à jour ${action} avec succès ! ${data.updated_count} articles mis à jour, ${data.skipped_count} ignorés.`);
                    
                    if (!isSimulation) {
                        // Recharger les articles après mise à jour réelle
                        setTimeout(() => {
                            loadArticles();
                            selectedArticles.clear();
                            updateSelectedCount();
                        }, 1000);
                    }
                } else {
                    showAlert('danger', 'Erreur lors de la mise à jour : ' + data.message);
                }
            })
            .catch(error => {
                showAlert('danger', 'Erreur de connexion : ' + error.message);
            })
            .finally(() => {
                showLoading(false);
            });
        }
        
        // Afficher/masquer le loading
        function showLoading(show) {
            document.getElementById('loading').style.display = show ? 'block' : 'none';
        }
        
        // Afficher une alerte
        function showAlert(type, message) {
            const alertsContainer = document.getElementById('alerts');
            const alertId = 'alert-' + Date.now();
            
            const alertHtml = `
                <div class="alert alert-${type} alert-custom alert-dismissible fade show" id="${alertId}">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            alertsContainer.innerHTML = alertHtml + alertsContainer.innerHTML;
            
            // Auto-dismiss après 5 secondes
            setTimeout(() => {
                const alert = document.getElementById(alertId);
                if (alert) {
                    alert.remove();
                }
            }, 5000);
        }
    </script>
</body>
</html> 
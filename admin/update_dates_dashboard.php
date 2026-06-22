<?php
/**
 * Dashboard de mise à jour des dates de publication - Version Simple
 * Interface simple sans AJAX pour gérer les dates de publication des articles
 * 
 * @author Assistant IA
 * @version 2.0 - Simple
 */

// Activer l'affichage des erreurs pour debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'administrateur est connecté
if (!isset($_SESSION['admin'])) {
    header('Location: /admin/connexion');
    exit();
}

// Récupérer les informations de l'administrateur
try {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin']['id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        session_destroy();
        header('Location: /admin/connexion');
        exit();
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des informations administrateur : " . $e->getMessage());
    header('Location: /admin/connexion');
    exit();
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

// Fonction pour choisir un jour fixe (29 ou 30 selon votre demande)
function getRandomDay($month, $year) {
    $possibleDays = getPossibleDays($month, $year);
    // Priorité au jour 29, sinon 30
    if (in_array(29, $possibleDays)) {
        return 29;
    } elseif (in_array(30, $possibleDays)) {
        return 30;
    } else {
        // Fallback sur le premier jour disponible
        return $possibleDays[0];
    }
}

// Traitement des actions POST simples
$message = '';
$messageType = '';

if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'update_articles':
            try {
                $articleIds = $_POST['article_ids'] ?? [];
                $isSimulation = $_POST['simulation'] ?? false;
                
                if (empty($articleIds)) {
                    $message = 'Aucun article sélectionné';
                    $messageType = 'warning';
                } else {
                    $updatedCount = 0;
                    $skippedCount = 0;
                    
                    foreach ($articleIds as $articleId) {
                        $stmt = $pdo->prepare("SELECT id, title, citation_publication_date, submitted_at FROM article_submissions WHERE id = ?");
                        $stmt->execute([$articleId]);
                        $article = $stmt->fetch();
                        
                        if ($article) {
                            // Extraire la date de publication
                            $pubDate = null;
                            if (isset($article['citation_publication_date'])) {
                                $pubDate = new DateTime($article['citation_publication_date']);
                            } elseif (isset($article['submitted_at'])) {
                                $pubDate = new DateTime($article['submitted_at']);
                            }
                            
                            if ($pubDate) {
                                $annee = (int)$pubDate->format('Y');
                                $mois = (int)$pubDate->format('n');
                                $jour = (int)$pubDate->format('j');
                                
                                $possibleDays = getPossibleDays($mois, $annee);
                                $newDay = getRandomDay($mois, $annee);
                                
                                if (!$isSimulation) {
                                    // Créer une nouvelle date avec le jour fixe
                                    $newDate = new DateTime();
                                    $newDate->setDate($annee, $mois, $newDay);
                                    
                                    $updateStmt = $pdo->prepare("UPDATE article_submissions SET citation_publication_date = ?, updated_at = NOW() WHERE id = ?");
                                    $result = $updateStmt->execute([$newDate->format('Y-m-d'), $article['id']]);
                                    
                                    if ($result) {
                                        $updatedCount++;
                                    }
                                } else {
                                    $updatedCount++;
                                }
                            } else {
                                $skippedCount++;
                            }
                        }
                    }
                    
                    $action = $isSimulation ? 'simulée' : 'effectuée';
                    $message = "Mise à jour $action avec succès ! $updatedCount articles mis à jour, $skippedCount ignorés.";
                    $messageType = 'success';
                }
            } catch (Exception $e) {
                $message = 'Erreur lors de la mise à jour : ' . $e->getMessage();
                $messageType = 'danger';
            }
            break;
    }
}

// Récupérer tous les articles publiés
try {
    $stmt = $pdo->query("SELECT id, title, citation_publication_date, submitted_at FROM article_submissions WHERE status = 'published' ORDER BY citation_publication_date DESC");
    $articles = $stmt->fetchAll();
    
    // Traiter chaque article
    foreach ($articles as &$article) {
        // Extraire la date de publication
        $pubDate = null;
        if (isset($article['citation_publication_date'])) {
            $pubDate = new DateTime($article['citation_publication_date']);
        } elseif (isset($article['submitted_at'])) {
            $pubDate = new DateTime($article['submitted_at']);
        }
        
        if ($pubDate) {
            $annee = (int)$pubDate->format('Y');
            $mois = (int)$pubDate->format('n');
            $jour = (int)$pubDate->format('j');
            
            $possibleDays = getPossibleDays($mois, $annee);
            $article['annee'] = $annee;
            $article['mois'] = $mois;
            $article['jour'] = $jour;
            $article['possible_days'] = $possibleDays;
            $article['new_day'] = getRandomDay($mois, $annee);
            $article['titre'] = $article['title'];
        } else {
            $article['possible_days'] = [];
            $article['new_day'] = 29;
            $article['titre'] = $article['title'];
        }
    }
} catch (Exception $e) {
    $message = 'Erreur lors du chargement des articles : ' . $e->getMessage();
    $messageType = 'danger';
    $articles = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mise à jour des dates de publication - Administration</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            background: #f5f5f5;
            font-family: Arial, sans-serif;
        }
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin: 20px auto;
            padding: 20px;
        }
        .header {
            background: #1a237e;
            color: white;
            padding: 20px;
            border-radius: 10px 10px 0 0;
            margin: -20px -20px 20px -20px;
        }
        .table th {
            background: #f8f9fa;
        }
        .btn-primary {
            background: #1a237e;
            border-color: #1a237e;
        }
        .alert {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📅 Mise à jour des dates de publication</h1>
            <p>Interface simple pour mettre à jour les dates des articles publiés</p>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="update_articles">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <h4>Articles publiés (<?php echo count($articles); ?>)</h4>
                </div>
                <div class="col-md-6 text-end">
                    <button type="submit" name="simulation" value="1" class="btn btn-warning">
                        👁️ Simuler
                    </button>
                    <button type="submit" name="simulation" value="0" class="btn btn-primary">
                        ✅ Exécuter
                    </button>
                </div>
            </div>
            
            <?php if (empty($articles)): ?>
                <div class="alert alert-info">
                    ℹ️ Aucun article publié trouvé.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAll" onchange="toggleAll(this)">
                                </th>
                                <th>ID</th>
                                <th>Titre</th>
                                <th>Date actuelle</th>
                                <th>Nouvelle date</th>
                                <th>Jours possibles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $article): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="article_ids[]" value="<?php echo $article['id']; ?>">
                                    </td>
                                    <td><?php echo $article['id']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($article['titre'], 0, 60)) . '...'; ?></td>
                                    <td>
                                        <?php if (isset($article['jour'])): ?>
                                            <?php echo $article['annee']; ?>-<?php echo str_pad($article['mois'], 2, '0', STR_PAD_LEFT); ?>-<?php echo str_pad($article['jour'], 2, '0', STR_PAD_LEFT); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Aucune date</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (isset($article['new_day'])): ?>
                                            <?php echo $article['annee']; ?>-<?php echo str_pad($article['mois'], 2, '0', STR_PAD_LEFT); ?>-<?php echo str_pad($article['new_day'], 2, '0', STR_PAD_LEFT); ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($article['possible_days'])): ?>
                                            <?php echo implode(', ', $article['possible_days']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </form>
        
        <div class="mt-4">
            <h5>📋 Instructions :</h5>
            <ul>
                <li>Sélectionnez les articles à mettre à jour en cochant les cases</li>
                <li>Cliquez sur "Simuler" pour voir ce qui serait fait sans modifier</li>
                <li>Cliquez sur "Exécuter" pour appliquer les changements</li>
                <li>Les dates seront mises à jour avec des jours 29 ou 30 selon le mois</li>
            </ul>
        </div>
    </div>
    
    <script>
        function toggleAll(checkbox) {
            const checkboxes = document.querySelectorAll('input[name="article_ids[]"]');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
        }
    </script>
</body>
</html> 
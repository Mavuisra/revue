<?php
/**
 * Script de nettoyage des résumés d'articles
 * Ce script nettoie les résumés qui contiennent des balises HTML problématiques
 * générées par l'ancien système Quill.js
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/login.php');
    exit();
}

$processed = 0;
$errors = 0;
$results = [];

try {
    // Récupérer tous les articles avec des résumés
    $stmt = $pdo->query("SELECT id, title, abstract FROM article_submissions WHERE abstract IS NOT NULL AND abstract != ''");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($articles as $article) {
        $originalAbstract = $article['abstract'];
        
        // Nettoyer le résumé
        $cleanedAbstract = $originalAbstract;
        
        // Supprimer les balises <p> vides ou qui ne contiennent que des espaces
        $cleanedAbstract = preg_replace('/<p[^>]*>\s*<\/p>/i', '', $cleanedAbstract);
        $cleanedAbstract = preg_replace('/<p[^>]*>&nbsp;<\/p>/i', '', $cleanedAbstract);
        
        // Supprimer les balises <br> multiples consécutives
        $cleanedAbstract = preg_replace('/(<br\s*\/?>){3,}/i', '<br><br>', $cleanedAbstract);
        
        // Nettoyer les espaces en début et fin
        $cleanedAbstract = trim($cleanedAbstract);
        
        // Si le contenu commence et se termine par des balises <p>, les supprimer pour éviter la duplication
        if (preg_match('/^<p[^>]*>(.*)<\/p>$/s', $cleanedAbstract, $matches)) {
            $cleanedAbstract = trim($matches[1]);
        }
        
        // Supprimer les balises HTML dangereuses, garder seulement les balises sécurisées
        $allowedTags = '<strong><b><em><i><u><sup><sub><ol><ul><li><br>';
        $cleanedAbstract = strip_tags($cleanedAbstract, $allowedTags);
        
        // Nettoyer les espaces multiples
        $cleanedAbstract = preg_replace('/\s+/', ' ', $cleanedAbstract);
        $cleanedAbstract = trim($cleanedAbstract);
        
        // Vérifier si le résumé a été modifié
        if ($originalAbstract !== $cleanedAbstract) {
            try {
                // Mettre à jour la base de données
                $updateStmt = $pdo->prepare("UPDATE article_submissions SET abstract = ? WHERE id = ?");
                $updateStmt->execute([$cleanedAbstract, $article['id']]);
                
                $results[] = [
                    'id' => $article['id'],
                    'title' => $article['title'],
                    'status' => 'success',
                    'original' => $originalAbstract,
                    'cleaned' => $cleanedAbstract
                ];
                
                $processed++;
            } catch (PDOException $e) {
                $results[] = [
                    'id' => $article['id'],
                    'title' => $article['title'],
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
                $errors++;
            }
        } else {
            $results[] = [
                'id' => $article['id'],
                'title' => $article['title'],
                'status' => 'no_change'
            ];
        }
    }
    
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nettoyage des Résumés - Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h1 class="h4 mb-0">
                            <i class="bi bi-tools me-2"></i>
                            Nettoyage des Résumés d'Articles
                        </h1>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h5><i class="bi bi-info-circle me-2"></i>Résultats du nettoyage</h5>
                            <p class="mb-0">
                                <strong><?php echo count($articles); ?></strong> articles analysés<br>
                                <strong><?php echo $processed; ?></strong> résumés nettoyés<br>
                                <strong><?php echo $errors; ?></strong> erreurs rencontrées
                            </p>
                        </div>
                        
                        <?php if ($processed > 0): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle me-2"></i>
                                <strong>Succès !</strong> Les résumés ont été nettoyés avec succès.
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($errors > 0): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Attention !</strong> Certains résumés n'ont pas pu être nettoyés.
                            </div>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Titre</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $result): ?>
                                        <tr>
                                            <td><?php echo $result['id']; ?></td>
                                            <td><?php echo htmlspecialchars(substr($result['title'], 0, 50)); ?><?php echo strlen($result['title']) > 50 ? '...' : ''; ?></td>
                                            <td>
                                                <?php if ($result['status'] === 'success'): ?>
                                                    <span class="badge bg-success">Nettoyé</span>
                                                <?php elseif ($result['status'] === 'error'): ?>
                                                    <span class="badge bg-danger">Erreur</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inchangé</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($result['status'] === 'success'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modal-<?php echo $result['id']; ?>">
                                                        Voir les changements
                                                    </button>
                                                <?php elseif ($result['status'] === 'error'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#error-modal-<?php echo $result['id']; ?>">
                                                        Voir l'erreur
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="bi bi-arrow-left me-2"></i>
                                Retour au tableau de bord
                            </a>
                            <a href="manage_articles.php" class="btn btn-outline-primary">
                                <i class="bi bi-file-text me-2"></i>
                                Gérer les articles
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modals pour voir les changements -->
    <?php foreach ($results as $result): ?>
        <?php if ($result['status'] === 'success'): ?>
            <div class="modal fade" id="modal-<?php echo $result['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Changements pour l'article #<?php echo $result['id']; ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <h6>Titre de l'article :</h6>
                            <p class="text-muted"><?php echo htmlspecialchars($result['title']); ?></p>
                            
                            <h6>Résumé original :</h6>
                            <div class="p-3 bg-light border rounded mb-3">
                                <code><?php echo htmlspecialchars($result['original']); ?></code>
                            </div>
                            
                            <h6>Résumé nettoyé :</h6>
                            <div class="p-3 bg-success-subtle border border-success rounded">
                                <code><?php echo htmlspecialchars($result['cleaned']); ?></code>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($result['status'] === 'error'): ?>
            <div class="modal fade" id="error-modal-<?php echo $result['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">Erreur pour l'article #<?php echo $result['id']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <h6>Titre de l'article :</h6>
                            <p class="text-muted"><?php echo htmlspecialchars($result['title']); ?></p>
                            
                            <h6>Erreur rencontrée :</h6>
                            <div class="p-3 bg-danger-subtle border border-danger rounded">
                                <code><?php echo htmlspecialchars($result['error']); ?></code>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
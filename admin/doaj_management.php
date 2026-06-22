<?php
/**
 * Page d'administration pour la gestion des exports DOAJ
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

// Vérifier que l'utilisateur est administrateur
if (!isAdmin()) {
    header('Location: ../index.php');
    exit;
}

// Lister les articles récents pour l'export
$query = "SELECT id, title, author_name, citation_publication_date, status 
         FROM article_submissions 
         WHERE status = 'published' 
         ORDER BY citation_publication_date DESC LIMIT 30";
         
$stmt = $pdo->prepare("SELECT id, title, author_name, citation_publication_date, status 
         FROM article_submissions 
         WHERE status = 'published' 
         ORDER BY citation_publication_date DESC LIMIT 30");

// Récupérer les fichiers d'export existants
$export_files = [];
$export_dir = __DIR__ . '/../exports/generated/';
if (is_dir($export_dir)) {
    $files = scandir($export_dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'xml') {
            $export_files[] = [
                'name' => $file,
                'date' => date('Y-m-d H:i:s', filemtime($export_dir . $file)),
                'size' => filesize($export_dir . $file)
            ];
        }
    }
    // Trier par date (plus récent en premier)
    usort($export_files, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}

// Obtenir l'URL de base pour les requêtes
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$export_url = $base_url . "/exports/doaj_export.php";

// Token pour les requêtes sécurisées
$doaj_token = getenv('DOAJ_EXPORT_TOKEN') ?: '';
?>

<div class="container mt-5">
    <h1>Gestion des Exports DOAJ</h1>
    
    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h2>Export Global</h2>
                </div>
                <div class="card-body">
                    <p>Exporter tous les articles récents pour le DOAJ (derniers 90 jours)</p>
                    <div class="d-flex gap-2">
                        <a href="<?php echo $export_url; ?>?action=generate&token=<?php echo $doaj_token; ?>" class="btn btn-primary">
                            Télécharger XML
                        </a>
                        <a href="<?php echo $export_url; ?>?action=save&save=true&token=<?php echo $doaj_token; ?>" class="btn btn-outline-primary">
                            Sauvegarder XML
                        </a>
                        <a href="<?php echo $export_url; ?>?action=view&token=<?php echo $doaj_token; ?>" class="btn btn-outline-secondary" target="_blank">
                            Visualiser XML
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h2>À propos du DOAJ</h2>
                </div>
                <div class="card-body">
                    <p>Le Directory of Open Access Journals (DOAJ) est un répertoire en ligne qui indexe et fournit un accès aux revues en libre accès de haute qualité à comité de lecture.</p>
                    <a href="https://doaj.org/docs/xml/" target="_blank" class="btn btn-info">
                        Documentation DOAJ XML
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>Export par Article</h2>
                    <input type="text" id="articleSearch" class="form-control w-50" placeholder="Rechercher un article...">
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Date de publication</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                    // S'assurer que $articles est défini
                                    if (!isset($articles) || empty($articles)) {
                                        $articles = [];
                                    }
                                    foreach ($articles as $article): 
                                    ?>
                                    <tr>
                                    <td><?php echo $article['id']; ?></td>
                                    <td><?php echo htmlspecialchars($article['title']); ?></td>
                                    <td><?php echo htmlspecialchars($article['author_name']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($article['citation_publication_date'])); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="<?php echo $export_url; ?>?action=generate&article_id=<?php echo $article['id']; ?>&token=<?php echo $doaj_token; ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <a href="<?php echo $export_url; ?>?action=save&save=true&article_id=<?php echo $article['id']; ?>&token=<?php echo $doaj_token; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-save"></i>
                                            </a>
                                            <a href="<?php echo $export_url; ?>?action=view&article_id=<?php echo $article['id']; ?>&token=<?php echo $doaj_token; ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h2>Exports Sauvegardés</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($export_files)): ?>
                    <p class="text-muted">Aucun fichier d'export sauvegardé</p>
                    <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($export_files as $file): ?>
                        <a href="<?php echo $base_url; ?>/exports/generated/<?php echo $file['name']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" target="_blank">
                            <div>
                                <i class="bi bi-file-earmark-code text-primary me-2"></i>
                                <?php echo htmlspecialchars($file['name']); ?>
                                <small class="d-block text-muted"><?php echo date('d/m/Y H:i', strtotime($file['date'])); ?></small>
                            </div>
                            <span class="badge bg-primary rounded-pill"><?php echo round($file['size'] / 1024, 2); ?> KB</span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fonction de recherche d'articles
    const searchInput = document.getElementById('articleSearch');
    searchInput.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        const tableRows = document.querySelectorAll('tbody tr');
        
        tableRows.forEach(row => {
            const title = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            const author = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
            
            if (title.includes(searchTerm) || author.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
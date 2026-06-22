<?php
ob_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/modals.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Fonction pour générer le PDF
function generateArticlesPDF($articles) {
    // En-tête du PDF
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="liste_articles.txt"');
    
    // En-tête du document
    echo "LISTE DES ARTICLES - REVUE CONGO-AFRIQUE\n";
    echo "========================================\n\n";
    
    // En-tête du tableau
    printf("%-50s %-30s %-40s %-20s %-10s\n", 
        "TITRE", "AUTEUR", "INSTITUTION", "CATÉGORIE", "DATE");
    echo str_repeat("-", 150) . "\n";
    
    // Contenu du tableau
    foreach ($articles as $article) {
        printf("%-50s %-30s %-40s %-20s %-10s\n",
            substr($article['title'], 0, 47) . "...",
            substr($article['author_name'], 0, 27) . "...",
            substr($article['institution'], 0, 37) . "...",
            substr($article['category'], 0, 17) . "...",
            date('d/m/Y', strtotime($article['submitted_at']))
        );
    }
    
    exit();
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'export_pdf') {
        // Récupérer tous les articles
        $stmt = $pdo->query("SELECT * FROM article_submissions ORDER BY submitted_at DESC");
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Générer et télécharger le PDF
        generateArticlesPDF($articles);
    } elseif (isset($_POST['article_id'])) {
        $article_id = $_POST['article_id'];
        $message = trim($_POST['message'] ?? '');
        
        switch ($action) {
            case 'accept':
                try {
                    // Version simplifiée - sans transaction pour éviter les problèmes
                    $stmt = $pdo->prepare("UPDATE article_submissions SET status = 'accepted' WHERE id = ?");
                    $stmt->execute([$article_id]);
                    
                    $_SESSION['success_message'] = "L'article a été accepté avec succès.";
                    
                    // Ne pas essayer d'enregistrer le message pour le moment
                    if (!empty($message)) {
                        error_log("Message d'acceptation pour article #$article_id: $message");
                    }
                } catch (PDOException $e) {
                    $_SESSION['error_message'] = "Erreur lors de l'acceptation de l'article: " . $e->getMessage();
                    error_log("Erreur d'acceptation d'article: " . $e->getMessage() . " - Requête: UPDATE article_submissions SET status = 'accepted' WHERE id = " . $article_id);
                }
                break;
                
            case 'reject':
                try {
                    $pdo->beginTransaction();
                    
                    // Mettre à jour le statut de l'article
                    $stmt = $pdo->prepare("UPDATE article_submissions SET status = 'rejected' WHERE id = ?");
                    $stmt->execute([$article_id]);
                    
                    // Ajouter le message
                    if (!empty($message)) {
                        $stmt = $pdo->prepare("INSERT INTO article_messages (article_id, sender_id, message) VALUES (?, ?, ?)");
                        $stmt->execute([$article_id, $_SESSION['admin']['id'], $message]);
                    }
                    
                    $pdo->commit();
                    $_SESSION['success_message'] = "L'article a été rejeté avec succès.";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $_SESSION['error_message'] = "Erreur lors du rejet de l'article.";
                    error_log($e->getMessage());
                }
                break;
                
            case 'publish':
                try {
                    $pdo->beginTransaction();
                    
                    // Mettre à jour le statut de l'article
                    $stmt = $pdo->prepare("UPDATE article_submissions SET status = 'published' WHERE id = ?");
                    $stmt->execute([$article_id]);
                    
                    // Récupérer les informations de l'article pour la notification
                    $stmt = $pdo->prepare("SELECT * FROM article_submissions WHERE id = ?");
                    $stmt->execute([$article_id]);
                    $article = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Envoyer la notification aux abonnés
                    require_once __DIR__ . '/../includes/email_notifications.php';
                    $emailNotifications = new EmailNotifications();
                    $emailNotifications->notifySubscribersNewArticle($article);
                    
                    $pdo->commit();
                    $_SESSION['success_message'] = "L'article a été publié avec succès.";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $_SESSION['error_message'] = "Erreur lors de la publication de l'article.";
                    error_log($e->getMessage());
                }
                break;
                
            case 'delete':
                try {
                    $pdo->beginTransaction();
                    
                    // Récupérer les informations de l'article avant suppression
                    $stmt = $pdo->prepare("SELECT file_path, author_photo, article_image FROM article_submissions WHERE id = ?");
                    $stmt->execute([$article_id]);
                    $article = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Supprimer l'article
                    $stmt = $pdo->prepare("DELETE FROM article_submissions WHERE id = ?");
                    $stmt->execute([$article_id]);
                    
                    // Supprimer les fichiers associés
                    if ($article) {
                        $files_to_delete = [
                            __DIR__ . '/../' . $article['file_path'],
                            __DIR__ . '/../' . $article['author_photo'],
                            __DIR__ . '/../' . $article['article_image']
                        ];
                        
                        foreach ($files_to_delete as $file) {
                            if (file_exists($file)) {
                                unlink($file);
                            }
                        }
                    }
                    
                    $pdo->commit();
                    $_SESSION['success_message'] = "L'article a été supprimé avec succès.";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $_SESSION['error_message'] = "Erreur lors de la suppression de l'article.";
                    error_log($e->getMessage());
                }
                break;
        }
        
        // Redirection après traitement
        header('Location: /admin/articles');
        exit();
    }
}

// Traitement du téléchargement de fichier
if (isset($_GET['download']) && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT file_path FROM article_submissions WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($article) {
            // Vérifier si le fichier existe dans le dossier members/uploads
            $file_path = __DIR__ . '/../members/uploads/' . $article['file_path'];
            
            // Si le fichier n'existe pas dans members/uploads, vérifier dans uploads
            if (!file_exists($file_path)) {
                $file_path = __DIR__ . '/../uploads/' . $article['file_path'];
            }
            
            if (file_exists($file_path)) {
                // Déterminer le type MIME en fonction de l'extension
                $extension = strtolower(pathinfo($article['file_path'], PATHINFO_EXTENSION));
                $mime_type = 'application/octet-stream';
                switch ($extension) {
                    case 'doc':
                        $mime_type = 'application/msword';
                        break;
                    case 'docx':
                        $mime_type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                        break;
                    case 'pdf':
                        $mime_type = 'application/pdf';
                        break;
                }
                
                header('Content-Type: ' . $mime_type);
                header('Content-Disposition: attachment; filename="' . basename($article['file_path']) . '"');
                header('Content-Length: ' . filesize($file_path));
                header('Cache-Control: no-cache, must-revalidate');
                header('Pragma: no-cache');
                header('Expires: 0');
                
                readfile($file_path);
                exit();
            } else {
                error_log("Fichier non trouvé : " . $file_path);
                $_SESSION['error_message'] = "Le fichier n'existe pas sur le serveur. Chemin : " . $article['file_path'];
            }
        } else {
            $_SESSION['error_message'] = "Article non trouvé.";
        }
    } catch (PDOException $e) {
        error_log("Erreur de téléchargement : " . $e->getMessage());
        $_SESSION['error_message'] = "Erreur lors du téléchargement du fichier.";
    }
    
    header('Location: /admin/articles');
    exit();
}

// Filtre par statut
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Paramètres de recherche
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_field = isset($_GET['field']) ? $_GET['field'] : 'title';

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? max(10, min(100, intval($_GET['limit']))) : 20; // Limite entre 10 et 100, défaut 20
$offset = ($page - 1) * $limit;

// Fonction pour détecter les articles similaires
function findSimilarArticles($pdo, $articleId, $title, $authorId = null) {
    // Exclure l'article lui-même
    $conditions = ["id != ?"];
    $params = [$articleId];
    
    // Condition pour le titre (similaire à 80%)
    $conditions[] = "MATCH(title) AGAINST(? IN NATURAL LANGUAGE MODE)";
    $params[] = $title;
    
    // Condition optionnelle pour l'auteur
    if ($authorId) {
        $conditions[] = "user_id = ?";
        $params[] = $authorId;
    }
    
    // Construire la requête
    $sql = "SELECT id, title, author_name, submitted_at, status 
            FROM article_submissions 
            WHERE " . implode(" AND ", $conditions) . "
            ORDER BY submitted_at DESC 
            LIMIT 5";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Récupérer les articles selon le filtre et la recherche avec pagination
try {
    // Construire la requête de base
    $base_query = "SELECT * FROM article_submissions";
    $count_query = "SELECT COUNT(*) FROM article_submissions";
    $params = [];
    $conditions = [];

    if ($status_filter !== 'all') {
        $conditions[] = "status = :status";
        $params[':status'] = $status_filter;
    }

    if (!empty($search_query)) {
        switch ($search_field) {
            case 'title':
                $conditions[] = "title LIKE :search";
                $params[':search'] = "%$search_query%";
                break;
            case 'author':
                $conditions[] = "author_name LIKE :search";
                $params[':search'] = "%$search_query%";
                break;
            case 'institution':
                $conditions[] = "institution LIKE :search";
                $params[':search'] = "%$search_query%";
                break;
            case 'category':
                $conditions[] = "category LIKE :search";
                $params[':search'] = "%$search_query%";
                break;
        }
    }

    if (!empty($conditions)) {
        $where_clause = " WHERE " . implode(" AND ", $conditions);
        $base_query .= $where_clause;
        $count_query .= $where_clause;
    }

    $base_query .= " ORDER BY submitted_at DESC LIMIT :limit OFFSET :offset";
    
    // Compter le nombre total d'articles
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total_articles = $stmt->fetchColumn();
    
    // Calculer le nombre total de pages
    $total_pages = max(1, (int)ceil($total_articles / $limit));
    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }
    
    // Récupérer les articles avec pagination
    $stmt = $pdo->prepare($base_query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    // LIMIT/OFFSET doivent etre bindes comme entiers pour fiabiliser la pagination
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la récupération des articles.";
    error_log("Erreur de récupération : " . $e->getMessage());
    $articles = [];
    $total_articles = 0;
    $total_pages = 0;
}

// Statistiques
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM article_submissions")->fetchColumn(),
        'pending' => $pdo->query("SELECT COUNT(*) FROM article_submissions WHERE status = 'pending'")->fetchColumn(),
        'accepted' => $pdo->query("SELECT COUNT(*) FROM article_submissions WHERE status = 'accepted'")->fetchColumn(),
        'published' => $pdo->query("SELECT COUNT(*) FROM article_submissions WHERE status = 'published'")->fetchColumn(),
        'rejected' => $pdo->query("SELECT COUNT(*) FROM article_submissions WHERE status = 'rejected'")->fetchColumn()
    ];
} catch (PDOException $e) {
    error_log("Erreur de récupération des statistiques : " . $e->getMessage());
    $stats = [
        'total' => 0,
        'pending' => 0,
        'accepted' => 0,
        'published' => 0,
        'rejected' => 0
    ];
}

// Inclure le header après tout le traitement
require_once 'includes/header.php';
?>

<main>
    <section class="hero py-5 mt-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4">Gestion des Articles</h1>
                    <p class="lead">Gérez tous les articles soumis à la revue</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php 
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php 
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total</h5>
                            <p class="card-text display-6"><?php echo $stats['total']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5 class="card-title">En attente</h5>
                            <p class="card-text display-6"><?php echo $stats['pending']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Validés</h5>
                            <p class="card-text display-6"><?php echo $stats['accepted']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Publiés</h5>
                            <p class="card-text display-6"><?php echo $stats['published']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="card-title mb-0">Filtres</h5>
                        <div class="btn-group">
                            <a href="/admin/exporter-articles" class="btn btn-outline-primary">
                                <i class="bi bi-file-pdf"></i> Exporter en PDF
                            </a>
                            <a href="/admin/articles" class="btn btn-outline-primary <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                                Tous
                            </a>
                            <a href="/admin/articles?status=pending" class="btn btn-outline-warning <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                                En attente
                            </a>
                            <a href="/admin/articles?status=accepted" class="btn btn-outline-success <?php echo $status_filter === 'accepted' ? 'active' : ''; ?>">
                                Validés
                            </a>
                            <a href="/admin/articles?status=published" class="btn btn-outline-info <?php echo $status_filter === 'published' ? 'active' : ''; ?>">
                                Publiés
                            </a>
                            <a href="/admin/articles?status=rejected" class="btn btn-outline-danger <?php echo $status_filter === 'rejected' ? 'active' : ''; ?>">
                                Rejetés
                            </a>
                        </div>
                    </div>

                    <!-- Formulaire de recherche et pagination -->
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                        <div class="col-md-3">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Rechercher...">
                                <select class="form-select" name="field" style="max-width: 150px;">
                                    <option value="title" <?php echo $search_field === 'title' ? 'selected' : ''; ?>>Titre</option>
                                    <option value="author" <?php echo $search_field === 'author' ? 'selected' : ''; ?>>Auteur</option>
                                    <option value="institution" <?php echo $search_field === 'institution' ? 'selected' : ''; ?>>Institution</option>
                                    <option value="category" <?php echo $search_field === 'category' ? 'selected' : ''; ?>>Catégorie</option>
                                </select>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if (!empty($search_query)): ?>
                                    <a href="?status=<?php echo htmlspecialchars($status_filter); ?>" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="input-group">
                                <label class="input-group-text" for="limit">Articles par page:</label>
                                <select class="form-select" name="limit" id="limit" onchange="this.form.submit()">
                                    <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                                    <option value="20" <?php echo $limit == 20 ? 'selected' : ''; ?>>20</option>
                                    <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                                </select>
                            </div>
                        </div>
                    </form>

                    <?php if (empty($articles)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox text-muted display-1"></i>
                            <p class="text-muted mt-3">
                                <?php if (!empty($search_query)): ?>
                                    Aucun article trouvé pour votre recherche "<?php echo htmlspecialchars($search_query); ?>" dans <?php echo htmlspecialchars($search_field); ?>.
                                <?php else: ?>
                                    Aucun article trouvé.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Liste des Articles</h5>
                                    <div class="d-flex gap-2">
                                        <form action="/admin/exporter-articles" method="GET" class="d-flex gap-2">
                                            <select name="month" class="form-select form-select-sm">
                                                <?php
                                                for ($i = 1; $i <= 12; $i++) {
                                                    $selected = ($i == date('m')) ? 'selected' : '';
                                                    echo "<option value='$i' $selected>" . date('F', mktime(0, 0, 0, $i, 1)) . "</option>";
                                                }
                                                ?>
                                            </select>
                                            <select name="year" class="form-select form-select-sm">
                                                <?php
                                                $current_year = date('Y');
                                                for ($i = $current_year; $i >= $current_year - 5; $i--) {
                                                    $selected = ($i == $current_year) ? 'selected' : '';
                                                    echo "<option value='$i' $selected>$i</option>";
                                                }
                                                ?>
                                            </select>
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-file-pdf"></i> Exporter
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Titre</th>
                                                <th>Auteur</th>
                                                <th>Institution</th>
                                                <th>Catégorie</th>
                                                <th>Statut</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($articles as $article): ?>
                                                <tr>
                                                    <td>
                                                        <?php 
                                                        echo htmlspecialchars($article['title']); 
                                                        
                                                        // Vérifier les soumissions multiples du même auteur
                                                        try {
                                                            $duplicate_check = $pdo->prepare("
                                                                SELECT COUNT(*) FROM article_submissions 
                                                                WHERE user_id = ? 
                                                                AND title = ? 
                                                                AND id != ?
                                                            ");
                                                            $duplicate_check->execute([
                                                                $article['user_id'],
                                                                $article['title'],
                                                                $article['id']
                                                            ]);
                                                            
                                                            if ($duplicate_check->fetchColumn() > 0) {
                                                                echo ' <span class="badge bg-danger" title="Article potentiellement dupliqué du même auteur">Doublon</span>';
                                                            }
                                                        } catch (Exception $e) {
                                                            // Ignorer silencieusement l'erreur
                                                        }
                                                        ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($article['author_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($article['institution']); ?></td>
                                                    <td><?php echo htmlspecialchars($article['category']); ?></td>
                                                    <td>
                                                        <?php
                                                        $status_class = [
                                                            'pending' => 'warning',
                                                            'accepted' => 'success',
                                                            'published' => 'info',
                                                            'rejected' => 'danger'
                                                        ][$article['status']] ?? 'secondary';
                                                        ?>
                                                        <span class="badge bg-<?php echo $status_class; ?>">
                                                            <?php
                                                            echo [
                                                                'pending' => 'En attente',
                                                                'accepted' => 'Validé',
                                                                'published' => 'Publié',
                                                                'rejected' => 'Rejeté'
                                                            ][$article['status']] ?? $article['status'];
                                                            ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($article['submitted_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="/admin/telecharger-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-secondary" title="Télécharger">
                                                                <i class="bi bi-download"></i>
                                                            </a>
                                                            <a href="/admin/voir-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-info" title="Lire">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                            <a href="/admin/modifier-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                                                                <i class="bi bi-pencil"></i>
                                                            </a>
                                                            <?php if ($article['status'] === 'pending'): ?>
                                                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#acceptModal<?php echo $article['id']; ?>" title="Accepter">
                                                                    <i class="bi bi-check-circle"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $article['id']; ?>" title="Rejeter">
                                                                    <i class="bi bi-x-circle"></i>
                                                                </button>
                                                            <?php elseif ($article['status'] === 'accepted'): ?>
                                                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#publishModal<?php echo $article['id']; ?>" title="Publier">
                                                                    <i class="bi bi-globe"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $article['id']; ?>" title="Supprimer">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Informations de pagination -->
                        <?php if ($total_articles > 0): ?>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <p class="text-muted">
                                        Affichage de <?php echo min($offset + 1, $total_articles); ?> à <?php echo min($offset + $limit, $total_articles); ?> 
                                        sur <?php echo $total_articles; ?> article(s)
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <nav aria-label="Navigation des pages">
                                        <ul class="pagination justify-content-end">
                                            <!-- Bouton Précédent -->
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                                        <i class="bi bi-chevron-left"></i> Précédent
                                                    </a>
                                                </li>
                                            <?php else: ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">
                                                        <i class="bi bi-chevron-left"></i> Précédent
                                                    </span>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <!-- Numéros de pages -->
                                            <?php
                                            $start_page = max(1, $page - 2);
                                            $end_page = min($total_pages, $page + 2);
                                            
                                            // Afficher la première page si nécessaire
                                            if ($start_page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                                                </li>
                                                <?php if ($start_page > 2): ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">...</span>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            
                                            <!-- Pages autour de la page actuelle -->
                                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <!-- Afficher la dernière page si nécessaire -->
                                            <?php if ($end_page < $total_pages): ?>
                                                <?php if ($end_page < $total_pages - 1): ?>
                                                    <li class="page-item disabled">
                                                        <span class="page-link">...</span>
                                                    </li>
                                                <?php endif; ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>">
                                                        <?php echo $total_pages; ?>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <!-- Bouton Suivant -->
                                            <?php if ($page < $total_pages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                                        Suivant <i class="bi bi-chevron-right"></i>
                                                    </a>
                                                </li>
                                            <?php else: ?>
                                                <li class="page-item disabled">
                                                    <span class="page-link">
                                                        Suivant <i class="bi bi-chevron-right"></i>
                                                    </span>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Modals -->
<?php foreach ($articles as $article): ?>
    <!-- Modal de suppression -->
    <div class="modal fade" id="deleteModal<?php echo $article['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $article['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel<?php echo $article['id']; ?>">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer l'article "<?php echo htmlspecialchars($article['title']); ?>" ? Cette action est irréversible.</p>
                </div>
                <div class="modal-footer">
                    <form method="POST" action="/admin/articles">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Supprimer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal d'acceptation -->
    <div class="modal fade" id="acceptModal<?php echo $article['id']; ?>" tabindex="-1" aria-labelledby="acceptModalLabel<?php echo $article['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="acceptModalLabel<?php echo $article['id']; ?>">Accepter l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="/admin/articles">
                        <input type="hidden" name="action" value="accept">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <div class="mb-3">
                            <label for="message<?php echo $article['id']; ?>" class="form-label">Message (optionnel)</label>
                            <textarea class="form-control" id="message<?php echo $article['id']; ?>" name="message" rows="6">Cher(e) <?php echo htmlspecialchars($article['author_name']); ?>,

Nous avons le plaisir de vous informer que votre article a été validé par notre comité éditorial.

Votre article entre maintenant dans le processus de validation pour publication. Nous apprécions votre contribution qui enrichit notre revue par la qualité de son contenu et la pertinence de votre analyse.

Notre équipe éditoriale vous contactera prochainement pour vous communiquer les prochaines étapes et éventuellement les modifications requises avant la publication.

Cordialement,

L'équipe éditoriale de Congo-Afrique
Centre d'Études pour l'Action Sociale (CEPAS)</textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-success">Accepter</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de rejet -->
    <div class="modal fade" id="rejectModal<?php echo $article['id']; ?>" tabindex="-1" aria-labelledby="rejectModalLabel<?php echo $article['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel<?php echo $article['id']; ?>">Rejeter l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <div class="mb-3">
                            <label for="rejectMessage<?php echo $article['id']; ?>" class="form-label">Message (optionnel)</label>
                            <textarea class="form-control" id="rejectMessage<?php echo $article['id']; ?>" name="message" rows="6">Cher(e) <?php echo htmlspecialchars($article['author_name']); ?>,

Nous vous remercions pour la soumission de votre article à la revue Congo-Afrique.

Après examen attentif par notre comité éditorial, nous regrettons de vous informer que votre article n'a pas été retenu pour publication dans notre revue.

N'hésitez pas à soumettre d'autres travaux à l'avenir.

Cordialement,

L'équipe éditoriale de Congo-Afrique
Centre d'Études pour l'Action Sociale (CEPAS)</textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-danger">Rejeter</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de publication -->
    <div class="modal fade" id="publishModal<?php echo $article['id']; ?>" tabindex="-1" aria-labelledby="publishModalLabel<?php echo $article['id']; ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="publishModalLabel<?php echo $article['id']; ?>">Publier l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="publish">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <p>Êtes-vous sûr de vouloir publier cet article ?</p>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" class="btn btn-primary">Publier</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once 'includes/footer.php'; ?> 
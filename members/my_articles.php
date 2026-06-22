<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /');
    exit();
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Paramètres de filtrage et tri
$status_filter = $_GET['status'] ?? 'all';
$search_query = $_GET['search'] ?? '';
$sort_by = $_GET['sort'] ?? 'submitted_at';
$sort_order = $_GET['order'] ?? 'DESC';

// Construire la requête SQL
$sql = "
    SELECT a.*, 
           CASE 
               WHEN a.status = 'accepted' THEN 'Article accepté'
               WHEN a.status = 'rejected' THEN 'Article rejeté'
               WHEN a.status = 'pending' THEN 'Article en attente'
               ELSE 'Statut inconnu'
           END as status_text,
           CASE 
               WHEN a.status = 'accepted' THEN 'success'
               WHEN a.status = 'rejected' THEN 'danger'
               WHEN a.status = 'pending' THEN 'warning'
               ELSE 'secondary'
           END as status_class,
           (SELECT COUNT(*) FROM article_messages WHERE article_id = a.id AND is_read = FALSE AND sender_id != ?) as unread_messages
    FROM article_submissions a 
    WHERE a.user_id = ?
";

$params = [$_SESSION['user_id'], $_SESSION['user_id']];

// Ajouter les filtres
if ($status_filter !== 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $status_filter;
}

if (!empty($search_query)) {
    $sql .= " AND (a.title LIKE ? OR a.abstract LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Ajouter le tri
$allowed_sort_fields = ['title', 'submitted_at', 'status'];
$sort_by = in_array($sort_by, $allowed_sort_fields) ? $sort_by : 'submitted_at';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';
$sql .= " ORDER BY a.$sort_by $sort_order";

// Récupérer les articles
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des articles : " . $e->getMessage());
    $articles = [];
}

// Récupérer les statistiques
try {
    $stats = [
        'total' => 0,
        'pending' => 0,
        'accepted' => 0,
        'rejected' => 0
    ];
    
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM article_submissions 
        WHERE user_id = ?
        GROUP BY status
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
        $stats[$row['status']] = $row['count'];
        $stats['total'] += $row['count'];
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques : " . $e->getMessage());
}

// Définir le titre de la page
$pageTitle = "Mes Articles";

// Inclure le header
require_once '../includes/header.php';
?>

<main>
    <section class="hero-section py-4 position-relative overflow-hidden">
        <!-- Motif d'arrière-plan -->
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-15"></div>

        <!-- Cercles décoratifs -->
        <div class="position-absolute top-0 start-0 translate-middle-y opacity-25 d-none d-lg-block">
            <div class="rounded-circle bg-primary animate-pulse" style="width: 150px; height: 150px;"></div>
        </div>
        <div class="position-absolute top-100 end-0 translate-middle opacity-15 d-none d-lg-block">
            <div class="rounded-circle bg-success animate-float" style="width: 180px; height: 180px;"></div>
        </div>

        <div class="container py-5">
            <div class="row align-items-center g-5">
                <!-- Contenu textuel -->
                <div class="col-lg-6 order-2 order-lg-1" data-aos="fade-up">
                    <span class="badge bg-success py-2 px-3 rounded-pill mb-3" data-aos="fade-right" data-aos-delay="100">
                        <i class="bi bi-person-workspace me-1"></i> Espace personnel
                    </span>
                    <h1 class="display-5 fw-bold mb-4">
                        <span class="text-dark">Mes</span> <span class="text-success">Articles</span>
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="200">
                        Gérez vos contributions scientifiques, suivez leur processus d'évaluation et communiquez avec nos éditeurs dans un espace dédié.
                    </p>

                    <!-- Séparateur décoratif -->
                    <div class="d-flex align-items-center py-3" data-aos="fade-up" data-aos-delay="300">
                        <div class="border-top flex-grow-1 border-2 border-success"></div>
                        <div class="mx-3">
                            <i class="bi bi-journals text-success fs-4"></i>
                        </div>
                        <div class="border-top flex-grow-1 border-2 border-dark"></div>
                    </div>

                    <!-- Appel à l'action -->
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start mb-4 mb-lg-3" data-aos="fade-up" data-aos-delay="400">
                        <a href="/soumettre-article" class="btn btn-primary btn-lg px-4 me-md-2 fw-medium">
                            <i class="bi bi-plus-circle me-2"></i> Soumettre un nouvel article
                        </a>
                        <a href="/archives" class="btn btn-outline-secondary btn-lg px-4">
                            <i class="bi bi-search me-2"></i> Explorer les archives
                        </a>
                    </div>
                </div>

                <!-- Image -->
                <div class="col-lg-6 order-1 order-lg-2 text-center" data-aos="fade-left">
                    <div class="hero-image-container position-relative d-inline-block">
                        <!-- Flou d'arrière-plan -->
                        <div class="position-absolute top-0 start-0 w-100 h-100 bg-light bg-opacity-60 rounded-4 animate-tilt" 
                            style="filter: blur(40px); transform: scale(0.85) translateY(5%);"></div>
                        
                        <!-- Image -->
                        <img src="../assets/images/my_articles.png" alt="Gestion de mes articles" class="img-fluid hero-image animate-tilt" 
                            style="max-height: 450px; z-index: 1; position: relative;">
                        
                        <!-- Badges flottants -->
                        <div class="position-absolute top-0 start-0 translate-middle-y translate-middle-x badge bg-primary p-3 rounded-pill animate-float shadow-sm" 
                            style="z-index: 2;">
                            <i class="bi bi-file-earmark-text fs-4"></i>
                        </div>
                        
                        <div class="position-absolute bottom-0 end-0 translate-middle badge bg-success p-2 rounded-pill animate-float shadow-sm" 
                            style="z-index: 2; animation-delay: 0.5s">
                            <i class="bi bi-check-circle fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5" id="statistics">
        <div class="container">
            <!-- Statistiques -->
            <div class="row mb-5">
                <div class="col-12 mb-4">
                    <h2 class="h3 fw-bold" data-aos="fade-up">
                        <i class="bi bi-bar-chart-line me-2 text-primary"></i>
                        Statistiques de vos publications
                    </h2>
                    <p class="text-muted" data-aos="fade-up" data-aos-delay="100">
                        Aperçu global de l'état de vos articles scientifiques soumis à Congo-Afrique
                    </p>
                </div>
                
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="150">
                    <div class="stat-card bg-white">
                        <div class="card-body">
                            <div class="stat-icon text-primary">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                            <h5 class="card-title mb-3">Total</h5>
                            <div class="stat-value text-primary counter"><?php echo $stats['total']; ?></div>
                        </div>
                        <div class="card-footer bg-primary text-white py-2 text-center">
                            <small>Articles soumis</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card bg-white">
                        <div class="card-body">
                            <div class="stat-icon text-warning">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                            <h5 class="card-title mb-3">En attente</h5>
                            <div class="stat-value text-warning counter"><?php echo $stats['pending']; ?></div>
                        </div>
                        <div class="card-footer bg-warning text-white py-2 text-center">
                            <small>En cours d'évaluation</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="450">
                    <div class="stat-card bg-white">
                        <div class="card-body">
                            <div class="stat-icon text-success">
                                <i class="bi bi-check-circle"></i>
                            </div>
                            <h5 class="card-title mb-3">Acceptés</h5>
                            <div class="stat-value text-success counter"><?php echo $stats['accepted']; ?></div>
                        </div>
                        <div class="card-footer bg-success text-white py-2 text-center">
                            <small>Prêts à publier</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="stat-card bg-white">
                        <div class="card-body">
                            <div class="stat-icon text-danger">
                                <i class="bi bi-x-circle"></i>
                            </div>
                            <h5 class="card-title mb-3">Rejetés</h5>
                            <div class="stat-value text-danger counter"><?php echo $stats['rejected']; ?></div>
                        </div>
                        <div class="card-footer bg-danger text-white py-2 text-center">
                            <small>À réviser</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres et recherche -->
            <div class="card mb-5" data-aos="fade-up" data-aos-delay="300">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-funnel-fill me-2 text-primary"></i>
                        Filtrer vos articles
                    </h5>
                    
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">Statut</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-list-check text-primary"></i>
                                </span>
                                <select class="form-select" id="status" name="status">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tous</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="accepted" <?php echo $status_filter === 'accepted' ? 'selected' : ''; ?>>Acceptés</option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejetés</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="search" class="form-label">Rechercher</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-search text-primary"></i>
                                </span>
                                <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Titre ou résumé...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="sort" class="form-label">Trier par</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-sort-down text-primary"></i>
                                </span>
                                <select class="form-select" id="sort" name="sort">
                                    <option value="submitted_at" <?php echo $sort_by === 'submitted_at' ? 'selected' : ''; ?>>Date de soumission</option>
                                    <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>>Titre</option>
                                    <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Statut</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-filter-square me-2"></i> Appliquer les filtres
                                </button>
                                <a href="/membre/mes-articles" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle me-2"></i> Réinitialiser
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste des articles -->
            <div class="card" data-aos="fade-up" data-aos-delay="400">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-journals me-2 text-primary"></i>
                        Vos articles soumis
                    </h5>
                    
                    <?php if (!empty($articles)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="rounded-start">Titre</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Date de soumission</th>
                                        <th scope="col">Commentaires</th>
                                        <th scope="col" class="rounded-end text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($articles as $article): ?>
                                        <tr data-aos="fade-up" data-aos-delay="<?php echo 200 + (50 * $loop_count++); ?>">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($article['unread_messages'] > 0): ?>
                                                        <span class="badge bg-danger rounded-pill me-2 animate-pulse-badge"><?php echo $article['unread_messages']; ?></span>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span class="fw-medium"><?php echo htmlspecialchars($article['title']); ?></span>
                                                        <br>
                                                        <small class="text-muted"><?php echo substr(htmlspecialchars($article['abstract']), 0, 60) . '...'; ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $article['status_class']; ?> d-inline-flex align-items-center">
                                                    <i class="bi bi-<?php 
                                                        echo $article['status'] === 'pending' ? 'hourglass-split' : 
                                                            ($article['status'] === 'accepted' ? 'check-circle' : 
                                                            ($article['status'] === 'rejected' ? 'x-circle' : 'question-circle')); 
                                                    ?> me-1"></i>
                                                    <?php echo $article['status_text']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($article['submitted_at'])); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#commentsModal<?php echo $article['id']; ?>">
                                                    <i class="bi bi-chat-dots me-1"></i> 
                                                    Voir les commentaires
                                                    <?php if ($article['unread_messages'] > 0): ?>
                                                        <span class="badge bg-danger ms-2 rounded-pill"><?php echo $article['unread_messages']; ?></span>
                                                    <?php endif; ?>
                                                </button>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group">
                                                    <a href="/visualiser-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-info d-inline-flex align-items-center">
                                                        <i class="bi bi-eye me-1"></i> Voir
                                                    </a>
                                                    <?php if ($article['status'] === 'rejected'): ?>
                                                        <a href="/soumettre-article?edit=<?php echo $article['id']; ?>" class="btn btn-sm btn-warning d-inline-flex align-items-center">
                                                            <i class="bi bi-pencil me-1"></i> Modifier
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Modal des commentaires -->
                                        <div class="modal fade" id="commentsModal<?php echo $article['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-scrollable modal-lg">
                                                <div class="modal-content border-0 rounded-4 shadow">
                                                    <div class="modal-header bg-light border-0">
                                                        <h5 class="modal-title">
                                                            <i class="bi bi-chat-quote me-2 text-primary"></i>
                                                            Commentaires pour "<?php echo htmlspecialchars($article['title']); ?>"
                                                        </h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="mb-4">
                                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                                <h6 class="fw-bold mb-0">
                                                                    <i class="bi bi-info-circle me-2 text-primary"></i>
                                                                    Statut de l'article
                                                                </h6>
                                                                <span class="badge bg-<?php echo $article['status_class']; ?> px-3 py-2">
                                                                    <i class="bi bi-<?php 
                                                                        echo $article['status'] === 'pending' ? 'hourglass-split' : 
                                                                            ($article['status'] === 'accepted' ? 'check-circle' : 
                                                                            ($article['status'] === 'rejected' ? 'x-circle' : 'question-circle')); 
                                                                    ?> me-1"></i>
                                                                    <?php echo $article['status_text']; ?>
                                                                </span>
                                                            </div>
                                                            
                                                            <?php if (!empty($article['admin_comment'])): ?>
                                                                <div class="admin-comment p-3 bg-light rounded-3 mt-3 border-start border-primary border-4">
                                                                    <h6 class="mb-2 text-primary">
                                                                        <i class="bi bi-person-badge me-1"></i>
                                                                        Commentaire de l'éditeur :
                                                                    </h6>
                                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($article['admin_comment'])); ?></p>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="comments-list mb-4">
                                                            <h6 class="fw-bold mb-3">
                                                                <i class="bi bi-chat-left-text me-2 text-primary"></i>
                                                                Historique de conversation
                                                            </h6>
                                                            
                                                            <?php
                                                            try {
                                                                $stmt = $pdo->prepare("
                                                                    SELECT m.*, u.username as sender_name, u.role as sender_role
                                                                    FROM article_messages m 
                                                                    JOIN users u ON m.sender_id = u.id 
                                                                    WHERE m.article_id = ? 
                                                                    ORDER BY m.created_at ASC
                                                                ");
                                                                $stmt->execute([$article['id']]);
                                                                $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                                                if (!empty($messages)): ?>
                                                                    <div class="chat-container">
                                                                        <?php foreach ($messages as $message): 
                                                                            $is_admin = $message['sender_role'] === 'admin';
                                                                            $is_mine = $message['sender_id'] == $_SESSION['user_id'];
                                                                        ?>
                                                                            <div class="chat-message mb-3 <?php echo $is_mine ? 'chat-message-mine' : ''; ?>">
                                                                                <div class="chat-bubble <?php echo $is_admin ? 'chat-bubble-admin' : ($is_mine ? 'chat-bubble-mine' : 'chat-bubble-other'); ?>">
                                                                                    <div class="chat-header d-flex justify-content-between align-items-center mb-2">
                                                                                        <span class="fw-medium">
                                                                                            <?php if ($is_admin): ?>
                                                                                                <i class="bi bi-person-badge-fill me-1"></i>
                                                                                            <?php else: ?>
                                                                                                <i class="bi bi-person-circle me-1"></i>
                                                                                            <?php endif; ?>
                                                                                            <?php echo htmlspecialchars($message['sender_name']); ?>
                                                                                            <?php if ($is_admin): ?>
                                                                                                <span class="badge bg-primary ms-1 small">Éditeur</span>
                                                                                            <?php endif; ?>
                                                                                        </span>
                                                                                        <small class="text-muted">
                                                                                            <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                                                                                        </small>
                                                                                    </div>
                                                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                                                                </div>
                                                                            </div>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <div class="text-center py-4">
                                                                        <i class="bi bi-chat-dots text-muted display-6"></i>
                                                                        <p class="text-muted mt-2">Aucun commentaire pour le moment.</p>
                                                                    </div>
                                                                <?php endif;
                                                            } catch (PDOException $e) {
                                                                error_log("Erreur lors de la récupération des messages : " . $e->getMessage());
                                                            }
                                                            ?>
                                                        </div>

                                                        <!-- Formulaire pour ajouter un commentaire -->
                                                        <form method="POST" action="/membre/tableau-de-bord">
                                                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                                            <div class="form-floating mb-3">
                                                                <textarea class="form-control" id="message<?php echo $article['id']; ?>" name="message" placeholder="Votre commentaire ici" style="height: 120px" required></textarea>
                                                                <label for="message<?php echo $article['id']; ?>">Votre message</label>
                                                            </div>
                                                            <div class="text-end">
                                                                <button type="submit" name="send_message" class="btn btn-primary px-4">
                                                                    <i class="bi bi-send me-2"></i>
                                                                    Envoyer
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5" data-aos="fade-up">
                            <i class="bi bi-file-earmark-text text-primary opacity-25" style="font-size: 5rem;"></i>
                            <h3 class="mt-4">Aucun article soumis</h3>
                            <p class="text-muted mb-4">Vous n'avez pas encore soumis d'articles.</p>
                            <a href="/soumettre-article" class="btn btn-primary btn-lg px-4 py-2">
                                <i class="bi bi-plus-circle me-2"></i> Soumettre un article
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once '../includes/footer.php'; ?>

<style>
    /* Styles pour le Hero */
    .hero-bg-pattern {
        background-size: cover;
        z-index: 0;
    }
    
    /* Animations */
    .animate-pulse {
        animation: pulse 3s infinite ease-in-out;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); opacity: 0.5; }
        50% { transform: scale(1.05); opacity: 0.7; }
        100% { transform: scale(1); opacity: 0.5; }
    }
    
    .animate-float {
        animation: float 6s infinite ease-in-out;
    }
    
    @keyframes float {
        0% { transform: translateY(0); }
        50% { transform: translateY(-20px); }
        100% { transform: translateY(0); }
    }
    
    .animate-tilt {
        transition: transform 0.5s ease-out;
    }
    
    .hero-image-container:hover .animate-tilt {
        transform: perspective(1000px) rotateY(5deg) rotateX(5deg);
    }
    
    /* Style pour les badges animés */
    .animate-pulse-badge {
        animation: pulse-badge 1.5s infinite;
    }
    
    @keyframes pulse-badge {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    
    /* Styles pour les statistiques */
    .stats-card {
        transition: all 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }
    
    .stats-icon-container {
        transition: all 0.3s ease;
    }
    
    .stats-card:hover .stats-icon-container {
        transform: scale(1.1);
    }
    
    /* Styles pour le chat dans les modals */
    .chat-container {
        max-height: 400px;
        overflow-y: auto;
        padding: 1rem;
    }
    
    .chat-message {
        display: flex;
        flex-direction: column;
    }
    
    .chat-message-mine {
        align-items: flex-end;
    }
    
    .chat-bubble {
        max-width: 80%;
        padding: 1rem;
        border-radius: 1rem;
        background-color: #f8f9fa;
        position: relative;
    }
    
    .chat-bubble-admin {
        background-color: #e7f1ff;
        border-left: 4px solid #0d6efd;
    }
    
    .chat-bubble-mine {
        background-color: #e7f9ed;
        border-right: 4px solid #009d3d;
    }
    
    .chat-bubble-other {
        background-color: #f8f9fa;
        border-left: 4px solid #6c757d;
    }
</style>

<script>
    // Ajoute une animation interactive à l'image du hero
    document.addEventListener('DOMContentLoaded', function() {
        const heroImage = document.querySelector('.hero-image');
        const heroContainer = document.querySelector('.hero-image-container');
        
        if (heroImage && heroContainer) {
            heroContainer.addEventListener('mousemove', function(e) {
                const rect = heroContainer.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                
                const deltaX = (x - centerX) / centerX;
                const deltaY = (y - centerY) / centerY;
                
                heroImage.style.transform = `perspective(1000px) rotateY(${deltaX * 5}deg) rotateX(${-deltaY * 5}deg)`;
            });
            
            heroContainer.addEventListener('mouseleave', function() {
                heroImage.style.transform = 'perspective(1000px) rotateY(0) rotateX(0)';
            });
        }

        // Initialisation de AOS pour les animations
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true,
                mirror: false
            });
        }
        
        // Animation des compteurs statistiques
        const statNumbers = document.querySelectorAll('.stats-card .fs-1');
        if (statNumbers.length > 0) {
            statNumbers.forEach(function(statNumber) {
                const finalValue = parseInt(statNumber.textContent);
                let startValue = 0;
                const duration = 1500;
                const startTime = performance.now();
                
                function updateCounter(currentTime) {
                    const elapsedTime = currentTime - startTime;
                    if (elapsedTime < duration) {
                        const progress = elapsedTime / duration;
                        const currentValue = Math.floor(progress * finalValue);
                        statNumber.textContent = currentValue;
                        requestAnimationFrame(updateCounter);
                    } else {
                        statNumber.textContent = finalValue;
                    }
                }
                
                requestAnimationFrame(updateCounter);
            });
        }
    });
</script>
</body>
</html> 
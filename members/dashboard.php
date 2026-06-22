<?php
// Démarrer la session et faire les vérifications au tout début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Initialiser les variables
$user = null;
$notifications = [];
$unread_count = 0;
$error = null;
$recent_messages = [];
$unread_messages_count = 0;

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user) {
        // Récupérer les notifications système
        $stmt = $pdo->prepare("
            SELECT * FROM notifications
            WHERE user_id = ?
            AND is_read = 0
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $system_notifications = $stmt->fetchAll();
        
        // Récupérer les notifications d'articles
        $stmt = $pdo->prepare("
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
                   END as status_class
            FROM article_submissions a
            WHERE a.user_id = ? 
            ORDER BY a.submitted_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $article_notifications = $stmt->fetchAll();
        
        // Fusionner les deux types de notifications
        $notifications = array_merge($system_notifications, $article_notifications);

        // Récupérer le nombre total de notifications non lues
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM article_submissions 
            WHERE user_id = ? AND notification_status = 'unread'
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $unread_count = $stmt->fetchColumn();

        // Récupérer les messages récents
        $stmt = $pdo->prepare("
            SELECT m.*, u.username as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.receiver_id = ?
            ORDER BY m.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $recent_messages = $stmt->fetchAll();

        // Récupérer le nombre de messages non lus
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM messages 
            WHERE receiver_id = ? AND is_read = FALSE
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $unread_messages_count = $stmt->fetchColumn();
    } else {
        // Si l'utilisateur n'existe pas dans la base de données
        session_unset();
        session_destroy();
        header('Location: /membre/connexion');
        exit();
    }
} catch(PDOException $e) {
    error_log("Erreur dashboard : " . $e->getMessage());
    $error = "Une erreur est survenue lors de la récupération des données.";
}

// Récupérer les statistiques des articles soumis
try {
    // Total des articles soumis
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM article_submissions WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $total_articles = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Articles en attente
    $stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM article_submissions WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$_SESSION['user_id']]);
    $pending_articles = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

    // Articles en cours d'évaluation
    $stmt = $pdo->prepare("SELECT COUNT(*) as reviewing FROM article_submissions WHERE user_id = ? AND status = 'reviewing'");
    $stmt->execute([$_SESSION['user_id']]);
    $reviewing_articles = $stmt->fetch(PDO::FETCH_ASSOC)['reviewing'];

    // Articles acceptés
    $stmt = $pdo->prepare("SELECT COUNT(*) as accepted FROM article_submissions WHERE user_id = ? AND status = 'accepted'");
    $stmt->execute([$_SESSION['user_id']]);
    $accepted_articles = $stmt->fetch(PDO::FETCH_ASSOC)['accepted'];

    // Articles prêts à publier
    $stmt = $pdo->prepare("SELECT COUNT(*) as ready FROM article_submissions WHERE user_id = ? AND status = 'ready_for_publication'");
    $stmt->execute([$_SESSION['user_id']]);
    $ready_articles = $stmt->fetch(PDO::FETCH_ASSOC)['ready'];

    // Articles rejetés
    $stmt = $pdo->prepare("SELECT COUNT(*) as rejected FROM article_submissions WHERE user_id = ? AND status = 'rejected'");
    $stmt->execute([$_SESSION['user_id']]);
    $rejected_articles = $stmt->fetch(PDO::FETCH_ASSOC)['rejected'];

    // Articles à réviser
    $stmt = $pdo->prepare("SELECT COUNT(*) as revision FROM article_submissions WHERE user_id = ? AND status = 'revision_needed'");
    $stmt->execute([$_SESSION['user_id']]);
    $revision_articles = $stmt->fetch(PDO::FETCH_ASSOC)['revision'];

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques des articles : " . $e->getMessage());
    $total_articles = 0;
    $pending_articles = 0;
    $reviewing_articles = 0;
    $accepted_articles = 0;
    $ready_articles = 0;
    $rejected_articles = 0;
    $revision_articles = 0;
}

// Récupérer les statistiques du blog et des événements pour le membre
try {
    // Articles du blog de l'utilisateur
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM blog_posts 
        WHERE author_id = ? AND status = 'published'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_blog_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Événements auxquels l'utilisateur est inscrit
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM event_registrations 
        WHERE user_id = ? AND status = 'confirmed'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_events_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Événements à venir auxquels l'utilisateur est inscrit
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM event_registrations er
        JOIN events e ON er.event_id = e.id
        WHERE er.user_id = ? AND er.status = 'confirmed' AND e.date >= CURDATE()
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_upcoming_events_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Articles achetés par l'utilisateur
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM article_purchases 
        WHERE user_id = ? AND payment_status = 'completed'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user_purchases_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Récupérer les 3 derniers achats d'articles
    $stmt = $pdo->prepare("
        SELECT ap.*, a.title as article_title 
        FROM article_purchases ap
        JOIN article_submissions a ON ap.article_id = a.id
        WHERE ap.user_id = ? AND ap.payment_status = 'completed'
        ORDER BY ap.payment_date DESC
        LIMIT 3
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques du membre : " . $e->getMessage());
    $user_blog_count = 0;
    $user_events_count = 0;
    $user_upcoming_events_count = 0;
    $user_purchases_count = 0;
    $recent_purchases = [];
}

// Traitement de l'envoi d'un message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $article_id = $_POST['article_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO article_messages (article_id, sender_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$article_id, $_SESSION['user_id'], $message]);
            
            // Marquer tous les messages précédents comme lus
            $stmt = $pdo->prepare("UPDATE article_messages SET is_read = TRUE WHERE article_id = ? AND sender_id != ?");
            $stmt->execute([$article_id, $_SESSION['user_id']]);
            
            $_SESSION['success_message'] = "Votre message a été envoyé avec succès.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'envoi du message.";
            error_log($e->getMessage());
        }
    }
    
    header('Location: /membre/tableau-de-bord');
    exit();
}

// Récupérer les articles soumis (même requête que les statistiques)
try {
    $stmt = $pdo->prepare("
        SELECT id, title, author_name, category, status, submitted_at, abstract
        FROM article_submissions 
        WHERE user_id = ? 
        ORDER BY submitted_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des articles : " . $e->getMessage());
    $articles = [];
}

// Définir le titre de la page
$pageTitle = "Tableau de bord";

// Inclure le header APRÈS tout traitement PHP qui pourrait nécessiter des redirections
require_once '../includes/header.php';

// Afficher l'erreur si elle existe
if ($error): ?>
    <div class="alert alert-danger">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<main>

    <section class="py-5">
        <div class="container">
            <!-- Sidebar en haut -->
            <div class="row mb-5">
                <div class="col-12">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up">
                        <div class="card-header bg-gradient-primary text-white py-3 border-0">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="bi bi-person-circle me-2"></i>
                                Navigation rapide - <?php echo htmlspecialchars($user['username']); ?>
                            </h5>
        </div>
                        <div class="card-body p-0">
                            <div class="row g-0">
                                <!-- Profil -->
                                <div class="col-md-2 col-6">
                                    <a href="/membre/profil" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-person-circle text-primary me-2"></i>
                                        <span class="small">Mon profil</span>
                                    </a>
        </div>
                                <div class="col-md-2 col-6">
                                    <a href="/membre/modifier-profil" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-pencil-square text-info me-2"></i>
                                        <span class="small">Modifier profil</span>
                                    </a>
                        </div>
                                <div class="col-md-2 col-6">
                                    <a href="/membre/changer-mot-de-passe" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-key text-warning me-2"></i>
                                        <span class="small">Mot de passe</span>
                                    </a>
                    </div>
                                <div class="col-md-2 col-6">
                                    <button type="button" class="nav-item d-flex align-items-center p-3 text-decoration-none border-0 bg-transparent w-100" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                        <i class="bi bi-envelope text-success me-2"></i>
                                        <span class="small">Nouveau message</span>
                                    </button>
                            </div>
                                <div class="col-md-2 col-6">
                                    <a href="tel:+33612345678" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-telephone-fill text-danger me-2"></i>
                                        <span class="small">Support</span>
                                    </a>
                        </div>
                                <div class="col-md-2 col-6">
                                    <a href="/soumettre-article" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-file-earmark-plus text-success me-2"></i>
                                        <span class="small">Soumettre article</span>
                                    </a>
                            </div>
                                <div class="col-md-2 col-6">
                                    <a href="/membre/creer-evenement" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-calendar-plus text-warning me-2"></i>
                                        <span class="small">Créer événement</span>
                                    </a>
                        </div>
                                <div class="col-md-2 col-6">
                                    <a href="/membre/articles-blog" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-pencil-square text-secondary me-2"></i>
                                        <span class="small">Mes articles</span>
                                    </a>
                            </div>
                                <div class="col-md-2 col-6">
                                    <a href="/membre/mes-evenements" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-calendar-check text-info me-2"></i>
                                        <span class="small">Mes événements</span>
                                    </a>
                        </div>
                                <div class="col-md-2 col-6">
                                    <a href="/membre/mes-achats" class="nav-item d-flex align-items-center p-3 text-decoration-none">
                                        <i class="bi bi-cart-check text-info me-2"></i>
                                        <span class="small">Mes achats</span>
                                    </a>
                    </div>
                </div>
                        </div>
                        </div>
                    </div>
                </div>

            <!-- Statistiques des articles soumis -->
            <div class="row mb-5">
                <div class="col-12">
                    <div class="card shadow-sm border-0 rounded-4 overflow-hidden" data-aos="fade-up">
                        <div class="card-header bg-gradient-primary text-white py-4 border-0">
                            <h2 class="h4 mb-0 d-flex align-items-center">
                                <i class="bi bi-file-earmark-text me-3"></i>
                                Statistiques de vos articles soumis
                                    </h2>
                                </div>
                        <div class="card-body p-4">
                            <div class="row g-4">
                                <!-- Total des articles -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-files text-primary" style="font-size: 2rem;"></i>
                                </div>
                                        <h3 class="fw-bold text-primary mb-1"><?php echo $total_articles; ?></h3>
                                        <p class="text-muted mb-0 small">Total Articles soumis</p>
                        </div>
                    </div>

                                <!-- Articles en attente -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-clock text-warning" style="font-size: 2rem;"></i>
                        </div>
                                        <h3 class="fw-bold text-warning mb-1"><?php echo $pending_articles; ?></h3>
                                        <p class="text-muted mb-0 small">En attente</p>
                                            </div>
                                        </div>

                                <!-- Articles en cours d'évaluation -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-info bg-opacity-10 border border-info border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-search text-info" style="font-size: 2rem;"></i>
                                </div>
                                        <h3 class="fw-bold text-info mb-1"><?php echo $reviewing_articles; ?></h3>
                                        <p class="text-muted mb-0 small">En cours d'évaluation</p>
                                            </div>
                                        </div>

                                <!-- Articles acceptés -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-check-circle text-success" style="font-size: 2rem;"></i>
                                </div>
                                        <h3 class="fw-bold text-success mb-1"><?php echo $accepted_articles; ?></h3>
                                        <p class="text-muted mb-0 small">Acceptés</p>
                                            </div>
                                        </div>

                                <!-- Articles prêts à publier -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-upload text-primary" style="font-size: 2rem;"></i>
                                </div>
                                        <h3 class="fw-bold text-primary mb-1"><?php echo $ready_articles; ?></h3>
                                        <p class="text-muted mb-0 small">Prêts à publier</p>
                                            </div>
                                        </div>

                                <!-- Articles rejetés -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-x-circle text-danger" style="font-size: 2rem;"></i>
                                </div>
                                        <h3 class="fw-bold text-danger mb-1"><?php echo $rejected_articles; ?></h3>
                                        <p class="text-muted mb-0 small">Rejetés</p>
                                            </div>
                                        </div>

                                <!-- Articles à réviser -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-pencil-square text-warning" style="font-size: 2rem;"></i>
                                </div>
                                        <h3 class="fw-bold text-warning mb-1"><?php echo $revision_articles; ?></h3>
                                        <p class="text-muted mb-0 small">À réviser</p>
                                            </div>
                                        </div>

                                <!-- Bouton soumettre un article -->
                                <div class="col-6 col-md-3">
                                    <div class="stats-card text-center p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25 h-100 d-flex flex-column justify-content-center">
                                        <div class="stats-icon-container mb-3">
                                            <i class="bi bi-plus-circle text-success" style="font-size: 2rem;"></i>
                                        </div>
                                        <a href="/soumettre-article" class="btn btn-success btn-sm">
                                            <i class="bi bi-plus me-1"></i>
                                            Soumettre un article
                                    </a>
                                </div>
                                            </div>
                                        </div>
                                </div>
                                            </div>
                                        </div>
                                </div>

            <!-- Tableau des articles soumis -->
            <div class="row mb-5">
                <div class="col-12">
                    <div class="card shadow-sm border-0 rounded-4 overflow-hidden" data-aos="fade-up">
                        <div class="card-header bg-gradient-primary text-white py-4 border-0">
                            <h2 class="h4 mb-0 d-flex align-items-center">
                                <i class="bi bi-table me-3"></i>
                                Mes articles soumis
                            </h2>
                                            </div>
                        <div class="card-body p-0">
                            <?php if (!empty($articles)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="border-0 py-3 px-4">
                                                    <i class="bi bi-file-earmark-text text-primary me-2"></i>
                                                    Titre
                                                </th>
                                                <th class="border-0 py-3 px-4">
                                                    <i class="bi bi-calendar text-primary me-2"></i>
                                                    Date de soumission
                                                </th>
                                                <th class="border-0 py-3 px-4">
                                                    <i class="bi bi-tag text-primary me-2"></i>
                                                    Catégorie
                                                </th>
                                                <th class="border-0 py-3 px-4">
                                                    <i class="bi bi-info-circle text-primary me-2"></i>
                                                    Statut
                                                </th>
                                                <th class="border-0 py-3 px-4">
                                                    <i class="bi bi-file-earmark text-primary me-2"></i>
                                                    Résumé
                                                </th>
                                                <th class="border-0 py-3 px-4 text-center">
                                                    <i class="bi bi-gear text-primary me-2"></i>
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($articles as $article): ?>
                                                <tr class="article-row">
                                                    <td class="py-3 px-4">
                                                        <div class="d-flex align-items-center">
                                                            <div class="article-icon me-3">
                                                                <i class="bi bi-file-earmark-text text-primary"></i>
                                        </div>
                                                            <div>
                                                                <h6 class="mb-1 fw-medium"><?php echo htmlspecialchars($article['title']); ?></h6>
                                                                <small class="text-muted">
                                                                    <i class="bi bi-person me-1"></i>
                                                                    <?php echo htmlspecialchars($article['author_name']); ?>
                                                                </small>
                                </div>
                                            </div>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <span class="text-muted">
                                                            <?php echo date('d/m/Y', strtotime($article['submitted_at'])); ?>
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <span class="badge bg-light text-dark">
                                                            <?php echo htmlspecialchars($article['category']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <?php
                                                        $statusClass = '';
                                                        $statusIcon = '';
                                                        switch($article['status']) {
                                                            case 'pending':
                                                                $statusClass = 'bg-warning text-dark';
                                                                $statusIcon = 'bi-clock';
                                                                break;
                                                            case 'reviewing':
                                                                $statusClass = 'bg-info text-white';
                                                                $statusIcon = 'bi-search';
                                                                break;
                                                            case 'accepted':
                                                                $statusClass = 'bg-success text-white';
                                                                $statusIcon = 'bi-check-circle';
                                                                break;
                                                            case 'rejected':
                                                                $statusClass = 'bg-danger text-white';
                                                                $statusIcon = 'bi-x-circle';
                                                                break;
                                                            case 'revision_needed':
                                                                $statusClass = 'bg-warning text-dark';
                                                                $statusIcon = 'bi-pencil-square';
                                                                break;
                                                            case 'ready_for_publication':
                                                                $statusClass = 'bg-primary text-white';
                                                                $statusIcon = 'bi-upload';
                                                                break;
                                                            default:
                                                                $statusClass = 'bg-secondary text-white';
                                                                $statusIcon = 'bi-question-circle';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $statusClass; ?>">
                                                            <i class="bi <?php echo $statusIcon; ?> me-1"></i>
                                                            <?php echo ucfirst(str_replace('_', ' ', $article['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($article['abstract']); ?>">
                                                            <?php echo htmlspecialchars(substr($article['abstract'], 0, 100)); ?>
                                                            <?php if (strlen($article['abstract']) > 100): ?>...<?php endif; ?>
                                        </div>
                                                    </td>
                                                    <td class="py-3 px-4 text-center">
                                                        <div class="btn-group" role="group">
                                                            <button type="button" 
                                                                    class="btn btn-sm btn-outline-info" 
                                                                    title="Voir"
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#viewModal<?php echo $article['id']; ?>">
                                                                <i class="bi bi-eye"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-file-earmark-text text-muted" style="font-size: 3rem;"></i>
                                    <h5 class="text-muted mt-3">Aucun article soumis</h5>
                                    <p class="text-muted">Vous n'avez pas encore soumis d'articles.</p>
                                    <a href="/soumettre-article" class="btn btn-success">
                                        <i class="bi bi-plus-circle me-2"></i>
                                        Soumettre votre premier article
                                    </a>
                                </div>
                            <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

            <div class="row">
                <div class="col-12">

                    <!-- Messages récents -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0 d-flex align-items-center">
                                <i class="bi bi-chat-left-text text-primary me-2"></i>
                                Messages récents
                            </h5>
                            <a href="/membre/messages" class="btn btn-sm btn-primary rounded-pill px-3">
                                <i class="bi bi-envelope"></i> Tous les messages
                                <?php if ($unread_messages_count > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo $unread_messages_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($recent_messages)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-4">De</th>
                                                <th>Sujet</th>
                                                <th>Date</th>
                                                <th class="text-end pe-4">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_messages as $index => $message): ?>
                                                <tr class="<?php echo $message['is_read'] ? '' : 'table-warning'; ?>" data-aos="fade-up" data-aos-delay="<?php echo 250 + ($index * 50); ?>">
                                                    <td class="ps-4">
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-circle bg-<?php echo $message['is_read'] ? 'light' : 'warning'; ?> me-2 d-flex align-items-center justify-content-center rounded-circle" style="width: 36px; height: 36px;">
                                                                <i class="bi bi-person text-secondary"></i>
                                                            </div>
                                                            <span><?php echo htmlspecialchars($message['sender_name']); ?></span>
                                                        </div>
                                                    </td>
                                                    <td class="text-truncate" style="max-width: 250px;">
                                                        <?php if (!$message['is_read']): ?>
                                                            <span class="badge bg-danger rounded-circle me-1" style="width: 8px; height: 8px; padding: 0;"></span>
                                                        <?php endif; ?>
                                                        <?php echo htmlspecialchars($message['subject']); ?>
                                                    </td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></td>
                                                    <td class="text-end pe-4">
                                                        <div class="btn-group">
                                                            <a href="/membre/message/<?php echo $message['id']; ?>" class="btn btn-sm btn-light border-0 rounded-start-pill">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                            <a href="/membre/repondre/<?php echo $message['id']; ?>" class="btn btn-sm btn-light border-0 rounded-end-pill">
                                                                <i class="bi bi-reply"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5" data-aos="fade-up">
                                    <i class="bi bi-envelope-open text-muted opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Aucun message récent</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>







                    <!-- Section Forum -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="600">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h2 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-chat-dots text-success me-2"></i>
                                Activité sur le forum
                            </h2>
                            <a href="/forum" class="btn btn-sm btn-success rounded-pill px-3">
                                <i class="bi bi-arrow-right"></i> Voir le forum
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php
                            try {
                                // Récupérer les derniers sujets de l'utilisateur
                                $stmt = $pdo->prepare("
                                    SELECT ft.*, 
                                           fc.name as category_name,
                                           (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count
                                    FROM forum_topics ft
                                    JOIN forum_categories fc ON ft.category_id = fc.id
                                    WHERE ft.user_id = ?
                                    ORDER BY ft.created_at DESC
                                    LIMIT 5
                                ");
                                $stmt->execute([$_SESSION['user_id']]);
                                $user_topics = $stmt->fetchAll();

                                // Récupérer les dernières réponses de l'utilisateur
                                $stmt = $pdo->prepare("
                                    SELECT fr.*, 
                                           ft.title as topic_title,
                                           fc.name as category_name
                                    FROM forum_replies fr
                                    JOIN forum_topics ft ON fr.topic_id = ft.id
                                    JOIN forum_categories fc ON ft.category_id = fc.id
                                    WHERE fr.user_id = ?
                                    ORDER BY fr.created_at DESC
                                    LIMIT 5
                                ");
                                $stmt->execute([$_SESSION['user_id']]);
                                $user_replies = $stmt->fetchAll();
                            } catch (PDOException $e) {
                                error_log("Erreur lors de la récupération des activités forum : " . $e->getMessage());
                                $user_topics = [];
                                $user_replies = [];
                            }
                            ?>

                            <?php if (!empty($user_topics) || !empty($user_replies)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($user_topics as $topic): ?>
                                        <div class="list-group-item border-0 p-3" data-aos="fade-up">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">
                                                        <a href="/forum/sujet/<?php echo $topic['id']; ?>" class="text-dark text-decoration-none">
                                                            <?php echo htmlspecialchars($topic['title']); ?>
                                                        </a>
                                                    </h6>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-light text-dark me-2">
                                                            <?php echo htmlspecialchars($topic['category_name']); ?>
                                                        </span>
                                                        <small class="text-muted">
                                                            <?php echo $topic['reply_count']; ?> réponses
                                                        </small>
                                                    </div>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($topic['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <?php foreach ($user_replies as $reply): ?>
                                        <div class="list-group-item border-0 p-3" data-aos="fade-up">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">
                                                        <a href="/forum/sujet/<?php echo $reply['topic_id']; ?>" class="text-dark text-decoration-none">
                                                            Réponse à : <?php echo htmlspecialchars($reply['topic_title']); ?>
                                                        </a>
                                                    </h6>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-light text-dark me-2">
                                                            <?php echo htmlspecialchars($reply['category_name']); ?>
                                                        </span>
                                                        <small class="text-muted">
                                                            <?php echo substr(htmlspecialchars($reply['content']), 0, 100); ?>...
                                                        </small>
                                                    </div>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($reply['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5" data-aos="fade-up">
                                    <i class="bi bi-chat-dots text-muted opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Aucune activité sur le forum</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    
                    <!-- Notifications d'articles -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="100">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-bell text-primary me-2"></i>
                                Notifications d'articles
                            </h3>
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-primary rounded-pill px-3 py-2"><?php echo $unread_count; ?> nouveau(x)</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($notifications)): ?>
                                <div class="notifications-list">
                                    <?php foreach ($notifications as $index => $notification): ?>
                                        <div class="notification-item p-4 <?php echo $index < count($notifications) - 1 ? 'border-bottom' : ''; ?> <?php echo isset($notification['notification_status']) && $notification['notification_status'] === 'unread' ? 'bg-light' : ''; ?>" data-aos="fade-up" data-aos-delay="<?php echo 150 + ($index * 50); ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="d-flex align-items-start">
                                                    <div class="notification-icon me-3">
                                                        <?php if (isset($notification['status']) && $notification['status'] === 'accepted'): ?>
                                                            <div class="status-icon-container bg-success bg-opacity-10 rounded-circle p-2">
                                                                <i class="bi bi-check-circle-fill text-success fs-4"></i>
                                                            </div>
                                                        <?php elseif (isset($notification['status']) && $notification['status'] === 'rejected'): ?>
                                                            <div class="status-icon-container bg-danger bg-opacity-10 rounded-circle p-2">
                                                                <i class="bi bi-x-circle-fill text-danger fs-4"></i>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="status-icon-container bg-warning bg-opacity-10 rounded-circle p-2">
                                                                <i class="bi bi-clock-fill text-warning fs-4"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <h4 class="h6 mb-2 fw-medium"><?php echo htmlspecialchars($notification['title'] ?? ''); ?></h4>
                                                        <div class="d-flex align-items-center mb-2 flex-wrap">
                                                            <span class="badge bg-<?php echo $notification['status_class'] ?? 'secondary'; ?> me-2">
                                                                <?php echo $notification['status_text'] ?? 'Statut inconnu'; ?>
                                                            </span>
                                                            <small class="text-muted d-flex align-items-center">
                                                                <i class="bi bi-calendar3 me-1"></i>
                                                                <?php echo isset($notification['submitted_at']) ? date('d/m/Y', strtotime($notification['submitted_at'])) : date('d/m/Y'); ?>
                                                            </small>
                                                        </div>
                                                        <?php if (!empty($notification['admin_comment'])): ?>
                                                            <div class="notification-comment mt-2 p-2 bg-white rounded-3 border-start border-primary border-2">
                                                                <small class="text-muted d-block">
                                                                    <i class="bi bi-chat-left-quote text-primary me-1"></i>
                                                                    <?php echo htmlspecialchars(substr($notification['admin_comment'], 0, 100)) . (strlen($notification['admin_comment']) > 100 ? '...' : ''); ?>
                                                                </small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php if (isset($notification['notification_status']) && $notification['notification_status'] === 'unread'): ?>
                                                    <form method="POST" action="/membre/marquer-lu" class="d-inline">
                                                        <input type="hidden" name="article_id" value="<?php echo $notification['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-circle">
                                                            <i class="bi bi-check2"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center py-3">
                                    <a href="/membre/mes-articles" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        <i class="bi bi-arrow-right me-1"></i> Voir tous mes articles
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5" data-aos="fade-up">
                                    <i class="bi bi-bell-slash text-muted opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Aucune notification d'article</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Activité récente -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="200">
                        <div class="card-header bg-white py-3 border-0">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-activity text-primary me-2"></i>
                                Activité récente
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="activity-list">
                                <div class="activity-item mb-4" data-aos="fade-up" data-aos-delay="250">
                                    <div class="d-flex align-items-center">
                                        <div class="activity-icon-container bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-person-circle text-primary fs-4"></i>
                                        </div>
                                        <div>
                                            <h4 class="h6 mb-0 fw-medium">Connexion réussie</h4>
                                            <small class="text-muted">Il y a quelques minutes</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="activity-item mb-4" data-aos="fade-up" data-aos-delay="300">
                                    <div class="d-flex align-items-center">
                                        <div class="activity-icon-container bg-success bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-calendar-check text-success fs-4"></i>
                                        </div>
                                        <div>
                                            <h4 class="h6 mb-0 fw-medium">Inscription</h4>
                                            <small class="text-muted"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></small>
                                        </div>
                                    </div>
                                </div>
                                <div class="activity-item" data-aos="fade-up" data-aos-delay="350">
                                    <div class="d-flex align-items-center">
                                        <div class="activity-icon-container bg-info bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-clock-history text-info fs-4"></i>
                                        </div>
                                        <div>
                                            <h4 class="h6 mb-0 fw-medium">Dernière connexion</h4>
                                            <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Achats récents -->
                    <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="250">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-cart-check text-primary me-2"></i>
                                Achats récents
                            </h3>
                            <a href="/membre/mes-achats" class="view-all-link">Voir tout <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($recent_purchases)): ?>
                                <div class="purchases-list">
                                    <?php foreach ($recent_purchases as $index => $purchase): ?>
                                        <div class="purchase-item p-4 <?php echo $index < count($recent_purchases) - 1 ? 'border-bottom' : ''; ?>" data-aos="fade-up" data-aos-delay="<?php echo 300 + ($index * 50); ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="d-flex align-items-start">
                                                    <div class="purchase-icon me-3">
                                                        <div class="status-icon-container bg-info bg-opacity-10 rounded-circle p-2">
                                                            <i class="bi bi-file-earmark-text text-info fs-4"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <h4 class="h6 mb-1 fw-medium"><?php echo htmlspecialchars($purchase['article_title']); ?></h4>
                                                        <div class="d-flex align-items-center mb-0">
                                                            <span class="badge bg-success me-2">
                                                                <?php echo number_format($purchase['amount'], 2) . ' ' . htmlspecialchars($purchase['currency']); ?>
                                                            </span>
                                                            <small class="text-muted d-flex align-items-center">
                                                                <i class="bi bi-calendar3 me-1"></i>
                                                                <?php echo date('d/m/Y', strtotime($purchase['payment_date'])); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                <a href="/article/<?php echo $purchase['article_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                    <i class="bi bi-eye me-1"></i> Voir
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5" data-aos="fade-up">
                                    <i class="bi bi-cart text-muted opacity-25" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-3 mb-0">Aucun achat récent</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Informations du compte -->
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="400">
                        <div class="card-header bg-white py-3 border-0">
                            <h3 class="h5 mb-0 d-flex align-items-center">
                                <i class="bi bi-person-badge text-primary me-2"></i>
                                Informations du compte
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="user-info p-3 bg-light rounded-4 mb-3" data-aos="fade-up" data-aos-delay="450">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="user-avatar rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px;">
                                        <span class="fw-bold fs-4"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></span>
                                    </div>
                                    <div>
                                        <h4 class="h5 mb-1 fw-medium"><?php echo htmlspecialchars($user['username']); ?></h4>
                                        <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'success'; ?> rounded-pill">
                                            <?php echo $user['role'] === 'admin' ? 'Administrateur' : 'Membre'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3" data-aos="fade-up" data-aos-delay="500">
                                <label class="form-label text-muted small">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="bi bi-envelope text-primary"></i>
                                    </span>
                                    <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                </div>
                            </div>
                            <div data-aos="fade-up" data-aos-delay="550">
                                <label class="form-label text-muted small">Membre depuis</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="bi bi-calendar-date text-primary"></i>
                                    </span>
                                    <input type="text" class="form-control bg-light" value="<?php echo date('d/m/Y', strtotime($user['created_at'])); ?>" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Modal Nouveau message -->
<div class="modal fade" id="newMessageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header bg-light border-0">
                <h5 class="modal-title d-flex align-items-center">
                    <i class="bi bi-envelope-plus text-primary me-2"></i>
                    Nouveau message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/membre/messages">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="receiver_search" class="form-label small fw-medium">Destinataire</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">
                                <i class="bi bi-person text-primary"></i>
                            </span>
                            <input type="text" class="form-control" id="receiver_search" placeholder="Rechercher un utilisateur...">
                        </div>
                        <input type="hidden" id="receiver_id" name="receiver_id" required>
                        <div id="search_results" class="list-group mt-2 rounded-3 shadow-sm" style="display: none;"></div>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label small fw-medium">Sujet</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">
                                <i class="bi bi-chat-left-text text-primary"></i>
                            </span>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="content" class="form-label small fw-medium">Message</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light align-self-start" style="height: 39px;">
                                <i class="bi bi-chat-text text-primary"></i>
                            </span>
                            <textarea class="form-control" id="content" name="content" rows="5" required style="min-height: 120px;"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x me-1"></i> Annuler
                    </button>
                    <button type="submit" name="send_message" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-send me-1"></i> Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Script pour la recherche d'utilisateurs
    const receiverSearch = document.getElementById('receiver_search');
    const receiverId = document.getElementById('receiver_id');
    const searchResults = document.getElementById('search_results');
    let searchTimeout;

    receiverSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();

        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(() => {
            fetch(`/membre/recherche-utilisateurs?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(users => {
                    searchResults.innerHTML = '';
                    if (users.length > 0) {
                        users.forEach(user => {
                            const item = document.createElement('a');
                            item.href = '#';
                            item.className = 'list-group-item list-group-item-action d-flex align-items-center';
                            
                            const userInitial = document.createElement('div');
                            userInitial.className = 'user-initial rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2';
                            userInitial.style.width = '30px';
                            userInitial.style.height = '30px';
                            userInitial.textContent = user.username.charAt(0).toUpperCase();
                            
                            const userName = document.createElement('span');
                            userName.textContent = user.username;
                            
                            const roleBadge = document.createElement('span');
                            roleBadge.className = user.role === 'admin' ? 
                                'badge bg-danger ms-auto rounded-pill' : 
                                'badge bg-success ms-auto rounded-pill';
                            roleBadge.textContent = user.role === 'admin' ? 'Admin' : 'Membre';
                            
                            item.appendChild(userInitial);
                            item.appendChild(userName);
                            item.appendChild(roleBadge);
                            
                            item.addEventListener('click', function(e) {
                                e.preventDefault();
                                receiverSearch.value = user.username;
                                receiverId.value = user.id;
                                searchResults.style.display = 'none';
                            });
                            
                            searchResults.appendChild(item);
                        });
                        searchResults.style.display = 'block';
                    } else {
                        searchResults.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Erreur lors de la recherche:', error);
                    searchResults.style.display = 'none';
                });
        }, 300);
    });

    // Fermer les résultats de recherche lors du clic en dehors
    document.addEventListener('click', function(e) {
        if (!receiverSearch.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });
    
    // Initialisation de AOS pour les animations
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-out',
            once: true
        });
    }
    
    // Animation des compteurs dans le hero
    const counterElements = document.querySelectorAll('.counter-value');
    if (counterElements.length > 0) {
        counterElements.forEach(function(counter) {
            const finalValue = parseInt(counter.textContent);
            let startValue = 0;
            const duration = 2000;
            const step = Math.ceil(finalValue / (duration / 20));
            
            function updateCounter() {
                startValue += step;
                if (startValue > finalValue) {
                    counter.textContent = finalValue;
                    return;
                }
                counter.textContent = startValue;
                setTimeout(updateCounter, 20);
            }
            
            updateCounter();
        });
    }
    
    // Animation pour les statistiques
    const statsCounters = document.querySelectorAll('.stats-counter');
    if (statsCounters.length > 0) {
        statsCounters.forEach(function(counter) {
            const finalValue = parseInt(counter.textContent);
            let startValue = 0;
            const duration = 2000;
            const step = Math.ceil(finalValue / (duration / 30));
            
            function updateCounter() {
                startValue += step;
                if (startValue > finalValue) {
                    counter.textContent = finalValue;
                    return;
                }
                counter.textContent = startValue;
                setTimeout(updateCounter, 30);
            }
            
            updateCounter();
        });
    }
    
    // Animation interactive pour l'image du hero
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
});
</script>

<style>
/* Hero section */
.hero-bg-pattern {
    background-size: cover;
    z-index: 0;
}

.hero-section {
    min-height: 60vh;
    display: flex;
    align-items: center;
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

.animate-pulse-badge {
    animation: pulse-badge 1.5s infinite;
}

@keyframes pulse-badge {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Cards & Buttons */
.card {
    transition: all 0.3s ease;
    overflow: hidden;
}

.action-card {
    transition: all 0.3s ease;
}

.action-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}

.action-icon {
    transition: all 0.3s ease;
}

.action-card:hover .action-icon {
    transform: scale(1.1);
}

.btn {
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

/* Styles pour les statistiques */
.stats-card {
    transition: all 0.3s ease;
    cursor: pointer;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.bg-gradient-primary {
    background: linear-gradient(135deg, #009d3d 0%, #008534 100%);
}

.stats-card .stats-icon-container {
    transition: all 0.3s ease;
}

.stats-card:hover .stats-icon-container {
    transform: scale(1.1);
}

.stats-icon-container {
    transition: all 0.3s ease;
}

/* Sidebar styles */
.sidebar-sticky {
    position: sticky;
    top: 2rem;
}

.list-group-item-action {
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.list-group-item-action:hover {
    background-color: rgba(0, 157, 61, 0.1);
    border-left-color: #009d3d;
    transform: translateX(5px);
}

.list-group-item-action:active {
    background-color: rgba(0, 157, 61, 0.2);
}

.list-group-item-action i {
    transition: all 0.3s ease;
}

.list-group-item-action:hover i {
    transform: scale(1.1);
}

/* Navigation en haut */
.nav-item {
    transition: all 0.3s ease;
    border-bottom: 2px solid transparent;
}

.nav-item:hover {
    background-color: rgba(0, 157, 61, 0.1);
    border-bottom-color: #009d3d;
    transform: translateY(-2px);
}

.nav-item:active {
    background-color: rgba(0, 157, 61, 0.2);
}

.nav-item i {
    transition: all 0.3s ease;
}

.nav-item:hover i {
    transform: scale(1.1);
}

/* Tableau des articles */
.article-row {
    transition: all 0.3s ease;
}

.article-row:hover {
    background-color: rgba(0, 157, 61, 0.05);
    transform: translateX(5px);
}

.article-icon {
    width: 40px;
    height: 40px;
    background-color: rgba(0, 157, 61, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.article-row:hover .article-icon {
    background-color: rgba(0, 157, 61, 0.2);
    transform: scale(1.1);
}

.btn-group .btn {
    transition: all 0.3s ease;
}

.btn-group .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.table th {
    font-weight: 600;
    color: #495057;
}

.table td {
    vertical-align: middle;
}

.stats-card:hover .stats-icon-container {
    transform: scale(1.1);
}

/* Notification & Activity items */
.notification-item, .activity-item {
    transition: all 0.3s ease;
}

.notification-item:hover, .activity-item:hover {
    background-color: rgba(0, 0, 0, 0.02);
}

.status-icon-container {
    transition: all 0.3s ease;
}

.notification-item:hover .status-icon-container,
.article-item:hover .status-icon-container,
.activity-item:hover .activity-icon-container {
    transform: scale(1.1);
}

/* Chat/Messages styles */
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

/* Misc utilities */
.backdrop-blur {
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
}

.view-all-link {
    display: flex;
    align-items-center;
    justify-content-center;
    padding: 0.75rem 1rem;
    background-color: #f8f9fa;
    border-radius: 0.25rem;
    color: #0d6efd;
    transition: all 0.3s ease;
}

.view-all-link:hover {
    background-color: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
</style>

<!-- Modal de succès pour la soumission d'article -->
<?php if (isset($_SESSION['show_dashboard_modal']) && $_SESSION['show_dashboard_modal']): ?>
<div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white border-0">
                <h5 class="modal-title" id="successModalLabel">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Article soumis avec succès !
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <i class="bi bi-file-earmark-text text-success" style="font-size: 3rem;"></i>
                </div>
                <h6 class="text-success mb-3">Félicitations !</h6>
                <p class="text-muted mb-4">
                    Votre article a été soumis avec succès et est maintenant en cours d'évaluation par notre équipe éditoriale.
                    Vous pouvez suivre son évolution dans ce tableau de bord.
                </p>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-success btn-lg" data-bs-dismiss="modal">
                        <i class="bi bi-eye me-2"></i>
                        Voir mes articles
                    </button>
                    <a href="/soumettre-article" class="btn btn-outline-success">
                        <i class="bi bi-plus-circle me-2"></i>
                        Soumettre un autre article
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var successModal = new bootstrap.Modal(document.getElementById('successModal'));
    successModal.show();
});
</script>

<?php 
    unset($_SESSION['show_dashboard_modal']);
endif; 
?>

<!-- Modals pour voir et modifier les articles -->
<?php foreach ($articles as $article): ?>
    <!-- Modal pour voir l'article -->
    <div class="modal fade" id="viewModal<?php echo $article['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $article['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-info text-white border-0">
                    <h5 class="modal-title" id="viewModalLabel<?php echo $article['id']; ?>">
                        <i class="bi bi-eye me-2"></i>
                        Détails de l'article
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="mb-3"><?php echo htmlspecialchars($article['title']); ?></h4>
                            <div class="mb-3">
                                <strong>Auteur :</strong> <?php echo htmlspecialchars($article['author_name']); ?>
                            </div>
                            <div class="mb-3">
                                <strong>Catégorie :</strong> 
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($article['category']); ?></span>
                            </div>
                            <div class="mb-3">
                                <strong>Date de soumission :</strong> 
                                <?php echo date('d/m/Y à H:i', strtotime($article['submitted_at'])); ?>
                            </div>
                            <div class="mb-3">
                                <strong>Statut :</strong>
                                <?php
                                $statusClass = '';
                                $statusIcon = '';
                                switch($article['status']) {
                                    case 'pending':
                                        $statusClass = 'bg-warning text-dark';
                                        $statusIcon = 'bi-clock';
                                        break;
                                    case 'reviewing':
                                        $statusClass = 'bg-info text-white';
                                        $statusIcon = 'bi-search';
                                        break;
                                    case 'accepted':
                                        $statusClass = 'bg-success text-white';
                                        $statusIcon = 'bi-check-circle';
                                        break;
                                    case 'rejected':
                                        $statusClass = 'bg-danger text-white';
                                        $statusIcon = 'bi-x-circle';
                                        break;
                                    case 'revision_needed':
                                        $statusClass = 'bg-warning text-dark';
                                        $statusIcon = 'bi-pencil-square';
                                        break;
                                    case 'ready_for_publication':
                                        $statusClass = 'bg-primary text-white';
                                        $statusIcon = 'bi-upload';
                                        break;
                                    default:
                                        $statusClass = 'bg-secondary text-white';
                                        $statusIcon = 'bi-question-circle';
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?> ms-2">
                                    <i class="bi <?php echo $statusIcon; ?> me-1"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $article['status'])); ?>
                                </span>
                            </div>
                            <div class="mb-3">
                                <strong>Résumé :</strong>
                                <div class="mt-2 p-3 bg-light rounded">
                                    <?php echo nl2br(htmlspecialchars($article['abstract'])); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light border-0">
                                <div class="card-body text-center">
                                    <i class="bi bi-file-earmark-text text-primary" style="font-size: 3rem;"></i>
                                    <h6 class="mt-3">Actions rapides</h6>
                                    <div class="d-grid gap-2 mt-3">
                                        <a href="/membre/telecharger-article/<?php echo $article['id']; ?>" class="btn btn-success btn-sm">
                                            <i class="bi bi-download me-1"></i>
                                            Télécharger
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section des articles et commentaires -->
  
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?> 
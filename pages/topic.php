<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Vous devez être connecté pour accéder au forum.";
    header('Location: /membre/connexion');
    exit();
}

// Récupérer l'ID du sujet depuis l'URL
$topic_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($topic_id <= 0) {
    $_SESSION['error_message'] = "ID de sujet invalide.";
    header('Location: /forum');
    exit();
}

// Définir le chemin de base pour les ressources
$is_home = false;
$GLOBALS['base_path'] = '../';

// Définir les variables nécessaires avant l'inclusion du header
$pageTitle = "Sujet du forum - Forum Scientifique";

// Traitement de la soumission d'une réponse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_reply'])) {
    $reply_content = trim($_POST['reply_content']);

    if (empty($reply_content)) {
        $reply_error = "Le contenu de la réponse ne peut pas être vide.";
    } else {
        try {
            $pdo->beginTransaction();

            // Insérer la réponse
            $stmt = $pdo->prepare("INSERT INTO forum_replies (topic_id, user_id, content, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$topic_id, $_SESSION['user_id'], $reply_content]);

            // Mettre à jour la date de dernière réponse et l'auteur de la dernière réponse dans le sujet
            $stmt = $pdo->prepare("UPDATE forum_topics SET last_reply_at = NOW(), last_reply_by = ? WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $topic_id]);

            $pdo->commit();

            $_SESSION['success_message'] = "Votre réponse a été ajoutée avec succès.";
            header("Location: /forum/sujet/".$topic_id);
            exit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Erreur lors de l'ajout de la réponse : " . $e->getMessage());
            $reply_error = "Une erreur est survenue lors de l'ajout de votre réponse.";
        }
    }
}

// Récupérer les informations du sujet et les réponses
try {
    // Récupérer le sujet
    $stmt = $pdo->prepare("
        SELECT ft.*, fc.name as category_name, u.username as author_name, u.profile_image as author_image
        FROM forum_topics ft
        JOIN forum_categories fc ON ft.category_id = fc.id
        JOIN users u ON ft.user_id = u.id
        WHERE ft.id = ?
    ");
    $stmt->execute([$topic_id]);
    $topic = $stmt->fetch();

    if (!$topic) {
        $_SESSION['error_message'] = "Sujet non trouvé.";
        header('Location: /forum');
        exit();
    }

    // Mettre à jour le titre de la page avec le titre du sujet
    $pageTitle = htmlspecialchars($topic['title']) . " - Forum Scientifique";

    // Récupérer les réponses
    $stmt = $pdo->prepare("
        SELECT fr.*, u.username as author_name, u.profile_image as author_image
        FROM forum_replies fr
        JOIN users u ON fr.user_id = u.id
        WHERE fr.topic_id = ?
        ORDER BY fr.created_at ASC
    ");
    $stmt->execute([$topic_id]);
    $replies = $stmt->fetchAll();

    // Mettre à jour le compteur de vues
    $stmt = $pdo->prepare("UPDATE forum_topics SET views = views + 1 WHERE id = ?");
    $stmt->execute([$topic_id]);

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération du sujet ou des réponses : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors du chargement du sujet.";
    header('Location: /forum');
    exit();
}

// Inclure le header une seule fois
require_once '../includes/header.php';
?>

<main class="container-fluid px-4">
    <!-- Section Héro -->
    <section class="hero-section py-5 position-relative overflow-hidden">
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10"></div>
        
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-12 text-center" data-aos="fade-up">
                    <h1 class="display-4 fw-bold mb-4">
                        <span class="text-gradient"><?php echo htmlspecialchars($topic['title']); ?></span>
                    </h1>
                    <p class="lead mb-4">
                        Dans la catégorie <?php echo htmlspecialchars($topic['category_name']); ?>
                    </p>
                    <div class="d-flex gap-3 justify-content-center">
                        <a href="/forum" class="btn btn-primary btn-lg rounded-pill px-4">
                            <i class="bi bi-arrow-left me-2"></i>Retour au forum
                        </a>
                        <a href="/forum/nouveau-sujet" class="btn btn-outline-primary btn-lg rounded-pill px-4">
                            <i class="bi bi-plus-circle me-2"></i>Nouveau sujet
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="row g-4">
                <!-- Fil d'Ariane -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/forum" class="text-decoration-none">Forum</a></li>
                        <li class="breadcrumb-item"><a href="/forum/categorie/<?php echo urlencode(strtolower(str_replace(' ', '-', $topic['category_name']))); ?>" class="text-decoration-none hover-link"><?php echo htmlspecialchars($topic['category_name']); ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($topic['title']); ?></li>
                    </ol>
                </nav>

                <!-- Success Message -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php 
                        echo $_SESSION['success_message'];
                        unset($_SESSION['success_message']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="col-lg-9">
                    <!-- Sujet Principal -->
                    <div class="card shadow border-0 rounded-4 mb-4 topic-card" id="topic-start">
                        <div class="card-header bg-white p-4 border-0">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h1 class="h3 fw-bold mb-0"><?php echo htmlspecialchars($topic['title']); ?></h1>
                                <?php if ($topic['status'] === 'closed'): ?>
                                    <span class="badge bg-secondary rounded-pill px-3 py-2">
                                        <i class="bi bi-lock-fill me-1"></i>Fermé
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    <?php echo htmlspecialchars($topic['category_name']); ?>
                                </span>
                                <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                                    <i class="bi bi-eye me-1"></i> <?php echo number_format($topic['views']); ?> vues
                                </span>
                                <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                                    <i class="bi bi-chat me-1"></i> <?php echo count($replies); ?> réponses
                                </span>
                            </div>
                            
                            <?php if ($topic['tags']): ?>
                                <div class="mt-3 topic-tags">
                                    <small class="text-muted me-2"><i class="bi bi-tags"></i> Tags:</small>
                                    <?php foreach (explode(',', $topic['tags']) as $tag): ?>
                                        <a href="/forum/sujets?tag=<?php echo urlencode(trim($tag)); ?>" class="badge bg-info bg-opacity-10 text-info text-decoration-none me-1 px-3 py-1 rounded-pill">
                                            <?php echo htmlspecialchars(trim($tag)); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <hr class="m-0">

                        <div class="card-body p-4">
                            <div class="d-flex gap-3">
                                <!-- Auteur -->
                                <div class="flex-shrink-0 text-center">
                                    <div class="author-avatar mb-2">
                                        <img src="<?php echo !empty($topic['author_image']) ? '../uploads/profiles/' . htmlspecialchars($topic['author_image']) : '../assets/images/default-avatar.png'; ?>" 
                                             alt="<?php echo htmlspecialchars($topic['author_name']); ?>" 
                                             class="rounded-circle shadow-sm" width="64" height="64">
                                    </div>
                                    <div class="author-name fw-semibold">
                                        <?php echo htmlspecialchars($topic['author_name']); ?>
                                    </div>
                                    <div class="author-role">
                                        <span class="badge bg-primary bg-opacity-10 text-primary">Auteur</span>
                                    </div>
                                </div>

                                <!-- Contenu -->
                                <div class="flex-grow-1">
                                    <div class="topic-content mb-3">
                                        <?php echo nl2br(htmlspecialchars($topic['content'])); ?>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i> Posté le <?php echo date('d/m/Y à H:i', strtotime($topic['created_at'])); ?>
                                        </small>
                                        <div class="topic-actions">
                                            <button class="btn btn-sm btn-outline-secondary rounded-pill" onclick="shareTopic(<?php echo $topic_id; ?>)">
                                                <i class="bi bi-share me-1"></i>Partager
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Réponses -->
                    <?php if (!empty($replies)): ?>
                        <div class="replies-section">
                            <h2 class="h4 mb-3 fw-bold">Réponses (<?php echo count($replies); ?>)</h2>
                            
                            <?php foreach ($replies as $index => $reply): ?>
                                <div class="card shadow border-0 rounded-4 mb-3 reply-card" id="reply-<?php echo $reply['id']; ?>">
                                    <div class="card-body p-4">
                                        <div class="d-flex gap-3">
                                            <!-- Auteur de la réponse -->
                                            <div class="flex-shrink-0 text-center">
                                                <div class="author-avatar mb-2">
                                                    <img src="<?php echo !empty($reply['author_image']) ? '../uploads/profiles/' . htmlspecialchars($reply['author_image']) : '../assets/images/default-avatar.png'; ?>" 
                                                         alt="<?php echo htmlspecialchars($reply['author_name']); ?>" 
                                                         class="rounded-circle shadow-sm" width="48" height="48">
                                                </div>
                                                <div class="author-name small fw-semibold">
                                                    <?php echo htmlspecialchars($reply['author_name']); ?>
                                                </div>
                                            </div>
                                            
                                            <!-- Contenu de la réponse -->
                                            <div class="flex-grow-1">
                                                <div class="reply-content mb-3">
                                                    <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                                </div>
                                                
                                                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                                    <small class="text-muted">
                                                        <i class="bi bi-calendar3 me-1"></i> Posté le <?php echo date('d/m/Y à H:i', strtotime($reply['created_at'])); ?>
                                                    </small>
                                                    <span class="badge bg-light text-secondary rounded-pill">
                                                        #<?php echo $index + 1; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-replies text-center bg-white p-5 rounded-4 shadow border-0 mb-4">
                            <i class="bi bi-chat-dots text-muted display-4 mb-3"></i>
                            <h3 class="h5 fw-bold">Aucune réponse pour le moment</h3>
                            <p class="text-muted mb-4">Soyez le premier à répondre à ce sujet.</p>
                        </div>
                    <?php endif; ?>

                    <!-- Formulaire de Réponse -->
                    <?php if ($topic['status'] === 'open'): ?>
                        <div class="card shadow border-0 rounded-4 mt-4" id="reply-form">
                            <div class="card-body p-4">
                                <h3 class="h5 fw-bold mb-3">
                                    <i class="bi bi-reply me-2"></i>Laisser une réponse
                                </h3>
                                
                                <?php if (isset($reply_error)): ?>
                                    <div class="alert alert-danger rounded-3">
                                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($reply_error); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="/forum/sujet/<?php echo $topic_id; ?>#reply-form" class="reply-form">
                                    <div class="mb-3">
                                        <label for="reply_content" class="form-label visually-hidden">Votre réponse</label>
                                        <textarea class="form-control form-control-lg" id="reply_content" name="reply_content" rows="5" required placeholder="Écrivez votre réponse ici..."><?php echo isset($_POST['reply_content']) ? htmlspecialchars($_POST['reply_content']) : ''; ?></textarea>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">Soyez courtois et respectueux dans vos réponses.</small>
                                        <button type="submit" name="submit_reply" class="btn btn-primary rounded-pill px-4 py-2">
                                            <i class="bi bi-send me-2"></i>Envoyer la réponse
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-secondary rounded-3 mt-4">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <i class="bi bi-lock-fill text-secondary fs-4"></i>
                                </div>
                                <div>
                                    <h4 class="h6 mb-1">Sujet fermé</h4>
                                    <p class="mb-0">Ce sujet est fermé et n'accepte plus de nouvelles réponses.</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-3">
                    <!-- Informations et Actions -->
                    <div class="card shadow border-0 rounded-4 mb-4 sticky-top" style="top: 100px;">
                        <div class="card-body p-4">
                            <h4 class="h6 fw-bold mb-3">À propos de l'auteur</h4>
                            <div class="text-center mb-3">
                                 <img src="<?php echo !empty($topic['author_image']) ? '../uploads/profiles/' . htmlspecialchars($topic['author_image']) : '../assets/images/default-avatar.png'; ?>" 
                                      alt="<?php echo htmlspecialchars($topic['author_name']); ?>" 
                                      class="rounded-circle shadow mb-2" width="80" height="80">
                                <h5 class="h6 fw-semibold mb-0"><?php echo htmlspecialchars($topic['author_name']); ?></h5>
                            </div>
                            
                            <hr class="my-3">
                            
                            <h4 class="h6 fw-bold mb-3">Actions</h4>
                            <div class="d-grid gap-2">
                                <a href="#reply-form" class="btn btn-primary btn-sm rounded-pill <?php echo $topic['status'] !== 'open' ? 'disabled' : ''; ?>">
                                    <i class="bi bi-reply-fill me-1"></i> Répondre au sujet
                                </a>
                                <a href="/forum" class="btn btn-outline-secondary btn-sm rounded-pill">
                                    <i class="bi bi-arrow-left me-1"></i>Retour au forum
                                </a>
                                <a href="/forum/nouveau-sujet" class="btn btn-primary btn-sm rounded-pill">
                                    <i class="bi bi-plus-circle me-1"></i>Nouveau sujet
                                </a>
                            </div>
                            
                            <hr class="my-3">
                            
                            <h4 class="h6 fw-bold mb-3">Informations</h4>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item bg-transparent px-0 py-1 d-flex justify-content-between">
                                    <span>Date de création:</span>
                                    <span class="text-muted"><?php echo date('d/m/Y', strtotime($topic['created_at'])); ?></span>
                                </li>
                                <li class="list-group-item bg-transparent px-0 py-1 d-flex justify-content-between">
                                    <span>Dernière réponse:</span>
                                    <span class="text-muted"><?php echo date('d/m/Y', strtotime($topic['last_reply_at'])); ?></span>
                                </li>
                                <li class="list-group-item bg-transparent px-0 py-1 d-flex justify-content-between">
                                    <span>Vues:</span>
                                    <span class="text-muted"><?php echo number_format($topic['views']); ?></span>
                                </li>
                                <li class="list-group-item bg-transparent px-0 py-1 d-flex justify-content-between">
                                    <span>Réponses:</span>
                                    <span class="text-muted"><?php echo count($replies); ?></span>
                                </li>
                                <li class="list-group-item bg-transparent px-0 py-1 d-flex justify-content-between">
                                    <span>Statut:</span>
                                    <span class="badge <?php echo $topic['status'] === 'open' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $topic['status'] === 'open' ? 'Ouvert' : 'Fermé'; ?>
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
/* Styles généraux */
.topic-card, .reply-card {
    transition: transform 0.2s ease-in-out;
}
.topic-card:hover, .reply-card:hover {
    transform: translateY(-2px);
}

/* Style du contenu */
.topic-content, .reply-content {
    font-size: 1rem;
    line-height: 1.6;
}
.topic-content p, .reply-content p {
    margin-bottom: 1rem;
}
.reply-form textarea {
    border-radius: 0.75rem;
}
.reply-form textarea:focus {
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
}

/* Badge tags */
.topic-tags .badge {
    transition: all 0.2s ease;
}
.topic-tags .badge:hover {
    background-color: rgba(13, 202, 240, 0.2) !important;
    transform: translateY(-2px);
}

/* Sticky sidebar */
.sticky-top {
    z-index: 900;
}

/* Amélioration du contraste */
.text-muted {
    color: #6c757d !important;
}
.bg-light {
    background-color: #f8f9fa !important;
}

/* Styles pour la section hero */
.hero-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    margin-bottom: 2rem;
}

.hero-bg-pattern {
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23009d3d' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}

/* Animations */
.animate-pulse {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); opacity: 0.25; }
    50% { transform: scale(1.05); opacity: 0.3; }
    100% { transform: scale(1); opacity: 0.25; }
}

.animate-float {
    animation: float 3s ease-in-out infinite;
}

@keyframes float {
    0% { transform: translateY(0px); }
    50% { transform: translateY(-10px); }
    100% { transform: translateY(0px); }
}

/* Styles pour les cartes */
.card {
    border-radius: 12px;
    border: none;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
}

.card-header {
    background-color: white;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    padding: 1.25rem 1.5rem;
}

.card-title {
    color: #009d3d;
    font-weight: 600;
    margin-bottom: 0;
}

.card-body {
    padding: 1.5rem;
}

/* Styles pour les tableaux */
.table {
    border-collapse: separate;
    border-spacing: 0;
}

.table th {
    font-weight: 600;
    color: #495057;
    border-top: none;
    background-color: #f8f9fa;
    padding: 0.75rem 1rem;
}

.table td {
    padding: 1rem;
    vertical-align: middle;
    border-top: 1px solid rgba(0, 0, 0, 0.05);
}

.table tr:hover {
    background-color: rgba(0, 157, 61, 0.03);
}

/* Styles pour les badges */
.badge {
    padding: 0.5em 0.75em;
    font-weight: 500;
    border-radius: 30px;
}

/* Styles pour les boutons */
.btn {
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    border-radius: 6px;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.btn-primary {
    background-color: #009d3d;
    border-color: #009d3d;
}

.btn-primary:hover {
    background-color: #008533;
    border-color: #008533;
}

/* Styles pour les alertes */
.alert {
    border-radius: 12px;
    border: none;
    padding: 1rem 1.25rem;
}

/* Styles pour les utilisateurs en ligne */
.list-group-item {
    border: none;
    border-radius: 8px;
    margin-bottom: 0.5rem;
    transition: all 0.3s ease;
}

.list-group-item:hover {
    background-color: rgba(0, 157, 61, 0.05);
    transform: translateX(5px);
}

/* Responsive */
@media (max-width: 768px) {
    .hero-section {
        padding: 2rem 0;
    }
    .hero-section h1 {
        font-size: 2rem;
    }
    .hero-section .btn {
        width: 100%;
        margin-bottom: 1rem;
    }
}
</style>

<script>
// Fonction pour partager le sujet
function shareTopic(topicId) {
    if (navigator.share) {
        navigator.share({
            title: document.title,
            url: window.location.href
        }).then(() => {
            console.log('Sujet partagé avec succès');
        }).catch(console.error);
    } else {
        // Fallback pour les navigateurs qui ne supportent pas l'API Web Share
        const url = window.location.href;
        const textarea = document.createElement('textarea');
        textarea.value = url;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        
        // Afficher une notification
        alert('Lien copié dans le presse-papier : ' + url);
    }
}

// Highlight des réponses si un ancre est présent dans l'URL
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash && window.location.hash.startsWith('#reply-')) {
        const targetReply = document.querySelector(window.location.hash);
        if (targetReply) {
            targetReply.classList.add('bg-light');
            targetReply.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => {
                targetReply.classList.remove('bg-light');
            }, 2000);
        }
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
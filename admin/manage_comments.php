<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Vérifier si l'administrateur est connecté
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Traitement des actions sur les commentaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['comment_id'])) {
        $comment_id = $_POST['comment_id'];
        $action = $_POST['action'];
        
        try {
            switch ($action) {
                case 'approve':
                    $stmt = $pdo->prepare("UPDATE article_comments SET status = 'approved' WHERE id = ?");
                    $stmt->execute([$comment_id]);
                    $_SESSION['success_message'] = "Le commentaire a été approuvé.";
                    break;
                    
                case 'reject':
                    $stmt = $pdo->prepare("UPDATE article_comments SET status = 'rejected' WHERE id = ?");
                    $stmt->execute([$comment_id]);
                    $_SESSION['success_message'] = "Le commentaire a été rejeté.";
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM article_comments WHERE id = ?");
                    $stmt->execute([$comment_id]);
                    $_SESSION['success_message'] = "Le commentaire a été supprimé.";
                    break;
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Une erreur est survenue lors de l'action.";
            error_log($e->getMessage());
        }
        
        header('Location: /admin/commentaires');
        exit();
    }
}

// Récupérer les commentaires avec filtres
$status_filter = $_GET['status'] ?? 'pending';
$search = $_GET['search'] ?? '';

try {
    $query = "
        SELECT c.*, 
               a.title as article_title,
               u.username as user_username,
               u.email as user_email
        FROM article_comments c
        LEFT JOIN article_submissions a ON c.article_id = a.id
        LEFT JOIN users u ON c.user_id = u.id
        WHERE 1=1
    ";
    
    if ($status_filter !== 'all') {
        $query .= " AND c.status = :status";
    }
    
    if (!empty($search)) {
        $query .= " AND (c.comment LIKE :search OR a.title LIKE :search OR u.username LIKE :search)";
    }
    
    $query .= " ORDER BY c.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    
    if ($status_filter !== 'all') {
        $stmt->bindParam(':status', $status_filter);
    }
    
    if (!empty($search)) {
        $search_param = "%$search%";
        $stmt->bindParam(':search', $search_param);
    }
    
    $stmt->execute();
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des commentaires : " . $e->getMessage());
    $comments = [];
}

// Inclure le header après toutes les redirections potentielles
require_once 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Gestion des Commentaires</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php 
                            echo $_SESSION['success_message'];
                            unset($_SESSION['success_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php 
                            echo $_SESSION['error_message'];
                            unset($_SESSION['error_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Filtres -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <form method="GET" action="/admin/commentaires" class="d-flex gap-2">
                                <select name="status" class="form-select" onchange="this.form.submit()">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tous les statuts</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approuvés</option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejetés</option>
                                </select>
                                <input type="text" name="search" class="form-control" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-primary">Filtrer</button>
                            </form>
                        </div>
                    </div>

                    <!-- Liste des commentaires -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Article</th>
                                    <th>Auteur</th>
                                    <th>Commentaire</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($comments)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Aucun commentaire trouvé.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($comments as $comment): ?>
                                        <tr>
                                            <td>
                                                <a href="/article/<?php echo $comment['article_id']; ?>" target="_blank">
                                                    <?php echo htmlspecialchars($comment['article_title']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($comment['user_username'] ?? $comment['author_name']); ?>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($comment['user_email'] ?? $comment['author_email']); ?></small>
                                            </td>
                                            <td><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $comment['status'] === 'approved' ? 'success' : 
                                                        ($comment['status'] === 'rejected' ? 'danger' : 'warning'); 
                                                ?>">
                                                    <?php 
                                                    echo $comment['status'] === 'approved' ? 'Approuvé' : 
                                                        ($comment['status'] === 'rejected' ? 'Rejeté' : 'En attente'); 
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($comment['status'] === 'pending'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Approuver ce commentaire ?')">
                                                            <i class="bi bi-check-lg"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                        <input type="hidden" name="action" value="reject">
                                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Rejeter ce commentaire ?')">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce commentaire ?')">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?> 
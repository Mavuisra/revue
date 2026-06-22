<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once 'includes/header.php';

// Vérifier si l'administrateur est connecté
if (!isset($_SESSION['admin'])) {
    header('Location: /admin/connexion');
    exit();
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['post_id'])) {
        $post_id = (int)$_POST['post_id'];
        $action = $_POST['action'];
        
        try {
            switch ($action) {
                case 'approve':
                    $stmt = $pdo->prepare("UPDATE blog_posts SET status = 'approved' WHERE id = ?");
                    $stmt->execute([$post_id]);
                    $_SESSION['success_message'] = "L'article a été approuvé avec succès.";
                    break;
                    
                case 'reject':
                    $stmt = $pdo->prepare("UPDATE blog_posts SET status = 'rejected' WHERE id = ?");
                    $stmt->execute([$post_id]);
                    $_SESSION['success_message'] = "L'article a été rejeté.";
                    break;
                    
                case 'delete':
                    // Récupérer l'image de l'article
                    $stmt = $pdo->prepare("SELECT image_path FROM blog_posts WHERE id = ?");
                    $stmt->execute([$post_id]);
                    $post = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Supprimer l'image si elle existe
                    if ($post && $post['image_path']) {
                        $image_path = __DIR__ . '/../' . $post['image_path'];
                        if (file_exists($image_path)) {
                            unlink($image_path);
                        }
                    }
                    
                    // Supprimer l'article
                    $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
                    $stmt->execute([$post_id]);
                    $_SESSION['success_message'] = "L'article a été supprimé.";
                    break;
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Une erreur est survenue lors de l'action.";
            error_log("Erreur de gestion d'article : " . $e->getMessage());
        }
        
        header('Location: /admin/blog');
        exit();
    }
}

// Récupérer les articles
try {
    $stmt = $pdo->query("
        SELECT p.*, u.username as author_name 
        FROM blog_posts p 
        JOIN users u ON p.author_id = u.id 
        ORDER BY p.created_at DESC
    ");
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des articles : " . $e->getMessage());
    $posts = [];
}
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion des articles du blog</h1>
        <a href="/admin/tableau-de-bord" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>Retour au tableau de bord
        </a>
    </div>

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

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Catégorie</th>
                            <th>Auteur</th>
                            <th>Date de création</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td>
                                    <?php if ($post['image_path']): ?>
                                        <img src="<?php echo htmlspecialchars('../' . $post['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($post['title']); ?>"
                                             class="img-thumbnail me-2"
                                             style="width: 50px; height: 50px; object-fit: cover;">
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($post['category']); ?></td>
                                <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <?php
                                    $status_class = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger'
                                    ][$post['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $status_class; ?>">
                                        <?php
                                        echo [
                                            'pending' => 'En attente',
                                            'approved' => 'Approuvé',
                                            'rejected' => 'Rejeté'
                                        ][$post['status']] ?? $post['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewPostModal<?php echo $post['id']; ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if ($post['status'] === 'pending'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet article ?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php foreach ($posts as $post): ?>
        <!-- Modal de visualisation -->
        <div class="modal fade" id="viewPostModal<?php echo $post['id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <?php if ($post['image_path']): ?>
                            <img src="<?php echo htmlspecialchars('../' . $post['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($post['title']); ?>"
                                 class="img-fluid mb-3">
                        <?php endif; ?>
                        <p><strong>Catégorie :</strong> <?php echo htmlspecialchars($post['category']); ?></p>
                        <p><strong>Auteur :</strong> <?php echo htmlspecialchars($post['author_name']); ?></p>
                        <p><strong>Date de création :</strong> <?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></p>
                        <p><strong>Contenu :</strong></p>
                        <div class="border p-3 bg-light">
                            <?php echo $post['content']; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</main>

<?php require_once 'includes/footer.php'; ?> 
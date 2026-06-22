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
    if (isset($_POST['action']) && isset($_POST['event_id'])) {
        $event_id = (int)$_POST['event_id'];
        $action = $_POST['action'];
        
        try {
            switch ($action) {
                case 'approve':
                    $stmt = $pdo->prepare("UPDATE events SET status = 'approved' WHERE id = ?");
                    $stmt->execute([$event_id]);
                    $_SESSION['success_message'] = "L'événement a été approuvé avec succès.";
                    break;
                    
                case 'reject':
                    $stmt = $pdo->prepare("UPDATE events SET status = 'rejected' WHERE id = ?");
                    $stmt->execute([$event_id]);
                    $_SESSION['success_message'] = "L'événement a été rejeté.";
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
                    $stmt->execute([$event_id]);
                    $_SESSION['success_message'] = "L'événement a été supprimé.";
                    break;
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Une erreur est survenue lors de l'action.";
            error_log("Erreur de gestion d'événement : " . $e->getMessage());
        }
        
        header('Location: /admin/evenements');
        exit();
    }
}

// Récupérer les événements
try {
    $stmt = $pdo->query("
        SELECT e.*, u.username as creator_name 
        FROM events e 
        JOIN users u ON e.created_by = u.id 
        ORDER BY e.date DESC
    ");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des événements : " . $e->getMessage());
    $events = [];
}
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion des événements</h1>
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
                            <th>Date</th>
                            <th>Lieu</th>
                            <th>Créateur</th>
                            <th>Participants max</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($event['title']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($event['date'])); ?></td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td><?php echo htmlspecialchars($event['creator_name']); ?></td>
                                <td><?php echo $event['max_participants']; ?></td>
                                <td>
                                    <?php
                                    $status_class = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger'
                                    ][$event['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $status_class; ?>">
                                        <?php
                                        echo [
                                            'pending' => 'En attente',
                                            'approved' => 'Approuvé',
                                            'rejected' => 'Rejeté'
                                        ][$event['status']] ?? $event['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewEventModal<?php echo $event['id']; ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if ($event['status'] === 'pending'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet événement ?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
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

    <?php foreach ($events as $event): ?>
        <!-- Modal de visualisation -->
        <div class="modal fade" id="viewEventModal<?php echo $event['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Date :</strong> <?php echo date('d/m/Y H:i', strtotime($event['date'])); ?></p>
                        <p><strong>Lieu :</strong> <?php echo htmlspecialchars($event['location']); ?></p>
                        <p><strong>Créateur :</strong> <?php echo htmlspecialchars($event['creator_name']); ?></p>
                        <p><strong>Participants maximum :</strong> <?php echo $event['max_participants']; ?></p>
                        <p><strong>Description :</strong></p>
                        <div class="border p-3 bg-light">
                            <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</main>

<?php require_once 'includes/footer.php'; ?> 
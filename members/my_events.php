<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

$pageTitle = "Mes Événements";
include '../includes/header.php';
?>

<!-- Section Héro -->
<section class="hero-section bg-primary text-white py-5 mb-5" style="margin-top: 80px;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-4 fw-bold mb-3">Mes Événements</h1>
                <p class="lead mb-4">Gérez tous vos événements en un seul endroit</p>
                <a href="/membre/creer-evenement" class="btn btn-light btn-lg">
                    <i class="bi bi-plus-circle me-2"></i>Créer un nouvel événement
                </a>
            </div>
            <div class="col-md-4 text-center">
                <i class="bi bi-calendar-event display-1"></i>
            </div>
        </div>
    </div>
</section>

<main class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Mes Événements</h1>
        <a href="/membre/creer-evenement" class="btn btn-primary">
            <i class="bi bi-plus-circle me-2"></i>Créer un événement
        </a>
    </div>

    <?php if (empty($my_events)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>Vous n'avez pas encore créé d'événements.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($my_events as $event): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <?php if ($event['featured_image']): ?>
                            <img src="<?php echo htmlspecialchars($event['featured_image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($event['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    <?php echo date('d/m/Y', strtotime($event['event_date'])); ?>
                                </small>
                            </div>
                            <p class="card-text"><?php echo htmlspecialchars(substr($event['description'], 0, 150)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-primary me-2">
                                        <?php echo $event['participant_count']; ?> participants
                                    </span>
                                    <span class="badge bg-success">
                                        <?php echo $event['registration_count']; ?> inscriptions
                                    </span>
                                </div>
                                <div class="btn-group">
                                    <a href="/membre/modifier-evenement?id=<?php echo $event['id']; ?>" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="/evenement/<?php echo $event['id']; ?>" 
                                       class="btn btn-outline-info btn-sm">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button type="button" 
                                            class="btn btn-outline-danger btn-sm"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteEventModal<?php echo $event['id']; ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal de confirmation de suppression -->
                <div class="modal fade" id="deleteEventModal<?php echo $event['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Confirmer la suppression</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                Êtes-vous sûr de vouloir supprimer l'événement "<?php echo htmlspecialchars($event['title']); ?>" ?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                <form action="/membre/supprimer-evenement" method="POST" class="d-inline">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <button type="submit" class="btn btn-danger">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include '../includes/footer.php'; ?> 
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = "Détails de l'événement";
require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier si l'ID de l'événement est fourni
if (!isset($_GET['id'])) {
    error_log("ID d'événement non fourni");
    header('Location: /evenements');
    exit;
}

$event_id = $_GET['id'];
error_log("Tentative de récupération de l'événement ID: " . $event_id);

// Récupérer les détails de l'événement
try {
    $stmt = $pdo->prepare("
        SELECT e.*, u.username as organizer_name, u.profile_image
        FROM congo_afrique.events e
        LEFT JOIN congo_afrique.users u ON e.organizer_id = u.id
        WHERE e.id = ?
    ");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        error_log("Événement non trouvé avec l'ID: " . $event_id);
        header('Location: /evenements');
        exit;
    }

    error_log("Événement trouvé: " . print_r($event, true));

    // Récupérer les participants
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as participant_count
        FROM congo_afrique.event_participants
        WHERE event_id = ?
    ");
    $stmt->execute([$event_id]);
    $participant_count = $stmt->fetch(PDO::FETCH_ASSOC)['participant_count'];

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération de l'événement : " . $e->getMessage());
    header('Location: /evenements');
    exit;
}

// Inclure le header après toutes les redirections possibles
include '../includes/header.php';
?>

<main>
    <!-- Section Héro -->
    <section class="hero py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4 mb-4"><?php echo htmlspecialchars($event['title']); ?></h1>
                    <div class="d-flex justify-content-center align-items-center gap-3 text-muted">
                        <span><i class="bi bi-calendar-event me-1"></i> <?php echo date('d/m/Y', strtotime($event['event_date'])); ?></span>
                        <span><i class="bi bi-clock me-1"></i> <?php echo date('H:i', strtotime($event['event_time'])); ?></span>
                        <span><i class="bi bi-geo-alt me-1"></i> <?php echo htmlspecialchars($event['location']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-5">
        <div class="row">
            <!-- Contenu principal -->
            <div class="col-lg-8">
                <?php if ($event['featured_image']): ?>
                    <img src="<?php echo htmlspecialchars($event['featured_image']); ?>" 
                         class="img-fluid rounded mb-4" 
                         alt="<?php echo htmlspecialchars($event['title']); ?>">
                <?php endif; ?>

                <div class="card mb-4">
                    <div class="card-body">
                        <h2 class="card-title h4 mb-4">À propos de l'événement</h2>
                        <div class="description">
                            <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                        </div>
                    </div>
                </div>

                <?php if ($event['program']): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="card-title h4 mb-4">Programme</h2>
                            <div class="program">
                                <?php echo nl2br(htmlspecialchars($event['program'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($event['speakers']): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="card-title h4 mb-4">Intervenants</h2>
                            <div class="speakers">
                                <?php echo nl2br(htmlspecialchars($event['speakers'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <?php if ($event['profile_image']): ?>
                                <img src="<?php echo htmlspecialchars($event['profile_image']); ?>" 
                                     class="rounded-circle me-2" 
                                     width="48" 
                                     height="48" 
                                     alt="<?php echo htmlspecialchars($event['organizer_name']); ?>">
                            <?php endif; ?>
                            <div>
                                <h5 class="card-title mb-0"><?php echo htmlspecialchars($event['organizer_name']); ?></h5>
                                <small class="text-muted">Organisateur</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6 class="mb-2">Informations pratiques</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="bi bi-calendar-event me-2"></i>
                                    <?php echo date('d/m/Y', strtotime($event['event_date'])); ?>
                                </li>
                                <li class="mb-2">
                                    <i class="bi bi-clock me-2"></i>
                                    <?php echo date('H:i', strtotime($event['event_time'])); ?>
                                </li>
                                <li class="mb-2">
                                    <i class="bi bi-geo-alt me-2"></i>
                                    <?php echo htmlspecialchars($event['location']); ?>
                                </li>
                                <?php if ($event['max_participants']): ?>
                                    <li class="mb-2">
                                        <i class="bi bi-people me-2"></i>
                                        <?php echo $participant_count; ?>/<?php echo $event['max_participants']; ?> participants
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <?php if ($event['category']): ?>
                            <div class="mb-3">
                                <h6 class="mb-2">Catégorie</h6>
                                <a href="/evenements/categorie/<?php echo urlencode($event['category']); ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    <?php echo htmlspecialchars($event['category']); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($event['tags']): ?>
                            <div class="mb-3">
                                <h6 class="mb-2">Tags</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php foreach (explode(',', $event['tags']) as $tag): ?>
                                        <a href="/evenements/tag/<?php echo urlencode(trim($tag)); ?>" 
                                           class="btn btn-outline-secondary btn-sm">
                                            <?php echo htmlspecialchars(trim($tag)); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($event['registration_link']): ?>
                            <a href="<?php echo htmlspecialchars($event['registration_link']); ?>" 
                               class="btn btn-primary w-100" 
                               target="_blank">
                                S'inscrire à l'événement
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($event['related_events']): ?>
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Événements similaires</h5>
                            <div class="list-group list-group-flush">
                                <?php
                                $related_events = explode(',', $event['related_events']);
                                foreach ($related_events as $related_id) {
                                    $stmt = $pdo->prepare("SELECT id, title FROM congo_afrique.events WHERE id = ?");
                                    $stmt->execute([trim($related_id)]);
                                    $related = $stmt->fetch(PDO::FETCH_ASSOC);
                                    if ($related) {
                                        echo '<a href="/evenement/' . $related['id'] . '" class="list-group-item list-group-item-action">';
                                        echo htmlspecialchars($related['title']);
                                        echo '</a>';
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?> 
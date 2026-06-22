<?php
$pageTitle = "Événements";
require_once '../config/database.php';
require_once '../includes/functions.php';
include '../includes/header.php';

// Récupérer les événements
try {
    $stmt = $pdo->query("
        SELECT e.*, u.username as organizer_name, u.profile_image
        FROM events e
        LEFT JOIN users u ON e.organizer_id = u.id
        WHERE e.event_date >= CURDATE()
        ORDER BY e.event_date ASC
    ");
    $upcoming_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les événements passés
    $stmt = $pdo->query("
        SELECT e.*, u.username as organizer_name, u.profile_image
        FROM events e
        LEFT JOIN users u ON e.organizer_id = u.id
        WHERE e.event_date < CURDATE()
        ORDER BY e.event_date DESC
        LIMIT 5
    ");
    $past_events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des événements : " . $e->getMessage());
    $upcoming_events = [];
    $past_events = [];
}
?>

<main>
    <!-- Section Hero -->
    <section class="hero py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4 mb-4">Événements</h1>
                    <p class="lead">Découvrez nos prochains événements et conférences sur le développement de l'Afrique</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Événements à venir -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Événements à venir</h2>
            <div class="row g-4">
                <?php if (empty($upcoming_events)): ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Aucun événement à venir pour le moment.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($upcoming_events as $event): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100">
                                <?php if ($event['featured_image']): ?>
                                    <img src="<?php echo htmlspecialchars($event['featured_image']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($event['title']); ?>"
                                         style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <?php if ($event['profile_image']): ?>
                                            <img src="<?php echo htmlspecialchars($event['profile_image']); ?>" 
                                                 class="rounded-circle me-2" 
                                                 width="32" 
                                                 height="32" 
                                                 alt="<?php echo htmlspecialchars($event['organizer_name']); ?>">
                                        <?php endif; ?>
                                        <div>
                                            <small class="text-muted">Organisé par <?php echo htmlspecialchars($event['organizer_name']); ?></small>
                                        </div>
                                    </div>
                                    <h3 class="card-title h5"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($event['description'], 0, 150)) . '...'; ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="bi bi-calendar-event me-1"></i>
                                            <?php echo date('d/m/Y H:i', strtotime($event['event_date'] . ' ' . $event['event_time'])); ?>
                                        </div>
                                        <a href="/evenement/<?php echo $event['id']; ?>" class="btn btn-primary">
                                            Plus d'infos
                                            <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Événements passés -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-4">Événements passés</h2>
            <div class="row g-4">
                <?php if (empty($past_events)): ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Aucun événement passé disponible.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($past_events as $event): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100">
                                <?php if ($event['featured_image']): ?>
                                    <img src="<?php echo htmlspecialchars($event['featured_image']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($event['title']); ?>"
                                         style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <?php if ($event['profile_image']): ?>
                                            <img src="<?php echo htmlspecialchars($event['profile_image']); ?>" 
                                                 class="rounded-circle me-2" 
                                                 width="32" 
                                                 height="32" 
                                                 alt="<?php echo htmlspecialchars($event['organizer_name']); ?>">
                                        <?php endif; ?>
                                        <div>
                                            <small class="text-muted">Organisé par <?php echo htmlspecialchars($event['organizer_name']); ?></small>
                                        </div>
                                    </div>
                                    <h3 class="card-title h5"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($event['description'], 0, 150)) . '...'; ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="bi bi-calendar-event me-1"></i>
                                            <?php echo date('d/m/Y H:i', strtotime($event['event_date'] . ' ' . $event['event_time'])); ?>
                                        </div>
                                        <a href="/evenement/<?php echo $event['id']; ?>" class="btn btn-outline-primary">
                                            Voir les détails
                                            <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?> 
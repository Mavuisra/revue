<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once 'includes/header.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Traitement de la création/modification d'un plan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_plan'])) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO subscription_plans (name, description, price, duration, features)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'],
                $_POST['price'],
                $_POST['duration'],
                json_encode($_POST['features'])
            ]);
            $_SESSION['success_message'] = "Le plan a été créé avec succès.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Une erreur est survenue lors de la création du plan.";
            error_log("Erreur création plan : " . $e->getMessage());
        }
    } elseif (isset($_POST['update_plan'])) {
        try {
            $stmt = $pdo->prepare("
                UPDATE subscription_plans 
                SET name = ?, description = ?, price = ?, duration = ?, features = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['name'],
                $_POST['description'],
                $_POST['price'],
                $_POST['duration'],
                json_encode($_POST['features']),
                $_POST['plan_id']
            ]);
            $_SESSION['success_message'] = "Le plan a été mis à jour avec succès.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Une erreur est survenue lors de la mise à jour du plan.";
            error_log("Erreur mise à jour plan : " . $e->getMessage());
        }
    }
    
    header('Location: manage_subscriptions.php');
    exit();
}

// Récupérer les plans d'abonnement
try {
    $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY price ASC");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur récupération plans : " . $e->getMessage());
    $plans = [];
}

// Récupérer les abonnements actifs
try {
    $stmt = $pdo->query("
        SELECT as.*, u.username, sp.name as plan_name
        FROM active_subscriptions as
        JOIN users u ON as.user_id = u.id
        JOIN subscription_plans sp ON as.plan_id = sp.id
        ORDER BY as.created_at DESC
    ");
    $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur récupération abonnements : " . $e->getMessage());
    $subscriptions = [];
}
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Gestion des abonnements</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPlanModal">
            <i class="bi bi-plus-lg me-1"></i>Nouveau plan
        </button>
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

    <!-- Plans d'abonnement -->
    <div class="card mb-4">
        <div class="card-header">
            <h2 class="h5 mb-0">Plans d'abonnement</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($plans as $plan): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h3 class="card-title"><?php echo htmlspecialchars($plan['name']); ?></h3>
                                <p class="card-text"><?php echo htmlspecialchars($plan['description']); ?></p>
                                <ul class="list-unstyled">
                                    <?php foreach (json_decode($plan['features'], true) as $feature): ?>
                                        <li><i class="bi bi-check-circle-fill text-success me-2"></i><?php echo htmlspecialchars($feature); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="mt-3">
                                    <h4 class="h5"><?php echo number_format($plan['price'], 2); ?> €</h4>
                                    <p class="text-muted">Durée : <?php echo $plan['duration']; ?> jours</p>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editPlanModal<?php echo $plan['id']; ?>">
                                    <i class="bi bi-pencil"></i> Modifier
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Abonnements actifs -->
    <div class="card">
        <div class="card-header">
            <h2 class="h5 mb-0">Abonnements actifs</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Utilisateur</th>
                            <th>Plan</th>
                            <th>Date de début</th>
                            <th>Date de fin</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subscriptions as $subscription): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($subscription['username']); ?></td>
                                <td><?php echo htmlspecialchars($subscription['plan_name']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($subscription['start_date'])); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($subscription['end_date'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $subscription['status'] === 'active' ? 'success' : ($subscription['status'] === 'expired' ? 'danger' : 'warning'); ?>">
                                        <?php echo ucfirst($subscription['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal de création de plan -->
<div class="modal fade" id="createPlanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nouveau plan d'abonnement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom du plan</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="price" class="form-label">Prix (€)</label>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label for="duration" class="form-label">Durée (jours)</label>
                        <input type="number" class="form-control" id="duration" name="duration" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fonctionnalités</label>
                        <div id="features-container">
                            <div class="input-group mb-2">
                                <input type="text" class="form-control" name="features[]" required>
                                <button type="button" class="btn btn-outline-danger" onclick="removeFeature(this)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addFeature()">
                            <i class="bi bi-plus-lg"></i> Ajouter une fonctionnalité
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="create_plan" class="btn btn-primary">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modals de modification de plan -->
<?php foreach ($plans as $plan): ?>
<div class="modal fade" id="editPlanModal<?php echo $plan['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Modifier le plan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_name_<?php echo $plan['id']; ?>" class="form-label">Nom du plan</label>
                        <input type="text" class="form-control" id="edit_name_<?php echo $plan['id']; ?>" name="name" value="<?php echo htmlspecialchars($plan['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description_<?php echo $plan['id']; ?>" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description_<?php echo $plan['id']; ?>" name="description" rows="3" required><?php echo htmlspecialchars($plan['description']); ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_price_<?php echo $plan['id']; ?>" class="form-label">Prix (€)</label>
                        <input type="number" class="form-control" id="edit_price_<?php echo $plan['id']; ?>" name="price" step="0.01" value="<?php echo $plan['price']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_duration_<?php echo $plan['id']; ?>" class="form-label">Durée (jours)</label>
                        <input type="number" class="form-control" id="edit_duration_<?php echo $plan['id']; ?>" name="duration" value="<?php echo $plan['duration']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fonctionnalités</label>
                        <div id="edit-features-container-<?php echo $plan['id']; ?>">
                            <?php foreach (json_decode($plan['features'], true) as $feature): ?>
                            <div class="input-group mb-2">
                                <input type="text" class="form-control" name="features[]" value="<?php echo htmlspecialchars($feature); ?>" required>
                                <button type="button" class="btn btn-outline-danger" onclick="removeFeature(this)">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addFeature('edit-features-container-<?php echo $plan['id']; ?>')">
                            <i class="bi bi-plus-lg"></i> Ajouter une fonctionnalité
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="update_plan" class="btn btn-primary">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
function addFeature(containerId = 'features-container') {
    const container = document.getElementById(containerId);
    const div = document.createElement('div');
    div.className = 'input-group mb-2';
    div.innerHTML = `
        <input type="text" class="form-control" name="features[]" required>
        <button type="button" class="btn btn-outline-danger" onclick="removeFeature(this)">
            <i class="bi bi-trash"></i>
        </button>
    `;
    container.appendChild(div);
}

function removeFeature(button) {
    button.closest('.input-group').remove();
}
</script>

<?php require_once 'includes/footer.php'; ?> 
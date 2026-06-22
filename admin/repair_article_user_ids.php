<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/author_user_conversion_helper.php';

if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

$message = '';
$messageType = 'info';
$stats = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'repair') {
    $dryRun = empty($_POST['confirm_execute']);
    try {
        $stats = repairArticlesLinkedToSystemAdmin($pdo, $dryRun);
        if ($dryRun) {
            $message = 'Simulation terminée. Cochez « Appliquer » pour exécuter la réparation.';
            $messageType = 'warning';
        } else {
            $message = 'Réparation appliquée avec succès.';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Erreur : ' . $e->getMessage();
        $messageType = 'danger';
    }
} else {
    try {
        $stats = repairArticlesLinkedToSystemAdmin($pdo, true);
    } catch (Exception $e) {
        $message = 'Erreur : ' . $e->getMessage();
        $messageType = 'danger';
    }
}

$pageTitle = 'Réparation des liaisons auteur ↔ compte';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 900px;">
    <h1 class="h3 mb-3"><?php echo htmlspecialchars($pageTitle); ?></h1>
    <p class="text-muted">
        Les articles publiés via <strong>Publier un article</strong> ont été enregistrés avec le compte technique
        <code>system_admin</code> au lieu du compte de l'auteur. Cette page les rattache aux membres dont l'e-mail
        correspond à <code>author_email</code> ou <code>email</code> de l'article.
    </p>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($stats && !isset($stats['error'])): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5 card-title">État <?php echo !empty($stats['dry_run']) ? '(simulation)' : '(après action)'; ?></h2>
                <ul class="mb-0">
                    <li>ID <code>system_admin</code> : <strong><?php echo (int) $stats['system_admin_id']; ?></strong></li>
                    <li>Articles encore liés à ce compte : <strong><?php echo (int) $stats['total']; ?></strong></li>
                    <li>Rattachement possible par e-mail : <strong><?php echo (int) $stats['fixed_by_email']; ?></strong></li>
                    <li>Sans compte correspondant (seront mis à <code>NULL</code>) : <strong><?php echo (int) $stats['set_null']; ?></strong></li>
                </ul>
            </div>
        </div>

        <?php if (!empty($stats['sample_unmatched'])): ?>
            <div class="card mb-4">
                <div class="card-header">Exemples sans compte membre (e-mail manquant ou inconnu)</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>ID</th><th>Auteur</th><th>E-mail article</th></tr></thead>
                        <tbody>
                        <?php foreach ($stats['sample_unmatched'] as $row): ?>
                            <tr>
                                <td><?php echo (int) $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['author_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['author_email'] ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-muted small">
                    Créez les comptes via <a href="manage_users.php">Gestion des utilisateurs</a> (conversion auteurs), puis relancez la réparation.
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post" class="card">
        <div class="card-body">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="confirm_execute" id="confirm_execute" value="1">
                <label class="form-check-label" for="confirm_execute">
                    Appliquer la réparation (décoché = simulation uniquement)
                </label>
            </div>
            <input type="hidden" name="action" value="repair">
            <button type="submit" class="btn btn-primary">Lancer</button>
            <a href="manage_users.php" class="btn btn-outline-secondary ms-2">Gestion utilisateurs</a>
            <a href="dashboard.php" class="btn btn-outline-secondary">Tableau de bord</a>
        </div>
    </form>
</div>
</body>
</html>

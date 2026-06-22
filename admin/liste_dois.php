<?php
require_once '../config/database.php';

header('Content-Type: text/html; charset=utf-8');

// Export CSV si demandé
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="liste_dois.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Titre', 'DOI', 'Statut Crossref']);
}

// Récupérer tous les articles avec DOI
$stmt = $pdo->prepare('
    SELECT a.id, a.title, a.doi,
        (SELECT status FROM crossref_deposits c WHERE c.article_id = a.id ORDER BY c.id DESC LIMIT 1) as crossref_status
    FROM article_submissions a
    WHERE a.doi IS NOT NULL AND a.doi != ''
    ORDER BY a.id DESC
');
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($output)) {
    // Export CSV
    foreach ($articles as $art) {
        $statut = $art['crossref_status'] ?: 'non soumis';
        fputcsv($output, [$art['id'], $art['title'], $art['doi'], $statut]);
    }
    fclose($output);
    exit;
}

// Affichage HTML
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des DOI existants</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-5">
    <h1 class="mb-4">Liste des DOI existants</h1>
    <a href="?export=csv" class="btn btn-success mb-3">Exporter en CSV</a>
    <table class="table table-bordered table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Titre</th>
                <th>DOI</th>
                <th>Statut Crossref</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($articles as $art): ?>
            <tr>
                <td><?= $art['id'] ?></td>
                <td><?= htmlspecialchars(mb_substr($art['title'], 0, 80)) ?></td>
                <td><a href="https://doi.org/<?= htmlspecialchars($art['doi']) ?>" target="_blank"><?= htmlspecialchars($art['doi']) ?></a></td>
                <td>
                    <?php
                    if ($art['crossref_status'] === 'success') {
                        echo '<span class="badge bg-success">Déposé</span>';
                    } elseif ($art['crossref_status'] === 'failed') {
                        echo '<span class="badge bg-danger">Échec</span>';
                    } elseif ($art['crossref_status'] === 'pending') {
                        echo '<span class="badge bg-warning text-dark">En attente</span>';
                    } else {
                        echo '<span class="badge bg-secondary">Non soumis</span>';
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="text-muted">Total : <?= count($articles) ?> DOI trouvés.</p>
</div>
</body>
</html> 
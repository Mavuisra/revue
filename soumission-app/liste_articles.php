<?php
require 'includes/db.php';

try {
    // Vérifier quelle colonne de date existe pour le tri
    $columnsStmt = $db->query("DESCRIBE articles");
    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    $dateColumn = 'id'; // Fallback sur l'ID
    if (in_array('date_creation', $columns)) {
        $dateColumn = 'date_creation';
    } elseif (in_array('date_soumission', $columns)) {
        $dateColumn = 'date_soumission';
    } elseif (in_array('created_at', $columns)) {
        $dateColumn = 'created_at';
    }
    
    $stmt = $db->query("SELECT * FROM articles ORDER BY $dateColumn DESC");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Articles | Congo-Afrique</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: linear-gradient(135deg, #009d3d 0%, #007b2e 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #009d3d;
        }
        
        .articles-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        th {
            background: #009d3d;
            color: white;
            font-weight: bold;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .doi-link {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }
        
        .doi-link:hover {
            text-decoration: underline;
        }
        
        .btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9em;
            margin: 2px;
            display: inline-block;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .no-articles {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .actions-top {
            margin-bottom: 20px;
        }
        
        .btn-large {
            padding: 12px 25px;
            font-size: 1em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Liste des Articles Soumis</h1>
            <p>Revue Congo-Afrique | Gestion des Publications</p>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= count($articles) ?></div>
                <div>Articles Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $thisYear = 0;
                    foreach ($articles as $a) {
                        $dateField = $a['date_creation'] ?? $a['date_soumission'] ?? $a['created_at'] ?? date('Y-m-d');
                        if (date('Y', strtotime($dateField)) == date('Y')) $thisYear++;
                    }
                    echo $thisYear;
                    ?>
                </div>
                <div>Cette Année</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    $thisMonth = 0;
                    foreach ($articles as $a) {
                        $dateField = $a['date_creation'] ?? $a['date_soumission'] ?? $a['created_at'] ?? date('Y-m-d');
                        if (date('Y-m', strtotime($dateField)) == date('Y-m')) $thisMonth++;
                    }
                    echo $thisMonth;
                    ?>
                </div>
                <div>Ce Mois</div>
            </div>
        </div>
        
        <div class="actions-top">
            <a href="soumettre.php" class="btn btn-success btn-large">➕ Nouvel Article</a>
            <a href="crossref_logs.php" class="btn btn-info btn-large">📊 Logs Crossref</a>
            <a href="index.php" class="btn btn-primary btn-large">🏠 Accueil</a>
        </div>
        
        <div class="articles-table">
            <?php if (empty($articles)): ?>
                <div class="no-articles">
                    <h3>Aucun article soumis pour le moment</h3>
                    <p>Commencez par <a href="soumettre.php">soumettre votre premier article</a></p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Auteur</th>
                            <th>DOI</th>
                            <th>Vol/N°</th>
                            <th>Date Pub.</th>
                            <th>Soumis le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articles as $article): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars(substr($article['titre'], 0, 50)) ?><?= strlen($article['titre']) > 50 ? '...' : '' ?></strong>
                                    <br><small><?= $article['page_debut'] ?>-<?= $article['page_fin'] ?> pages</small>
                                </td>
                                <td>
                                    <?php if (!empty($article['auteur_prenom']) && !empty($article['auteur_nom'])): ?>
                                        <?= htmlspecialchars($article['auteur_prenom'] . ' ' . $article['auteur_nom']) ?>
                                    <?php else: ?>
                                        <?= htmlspecialchars($article['auteur'] ?? 'Non spécifié') ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="#" class="doi-link"><?= htmlspecialchars($article['doi']) ?></a>
                                </td>
                                <td>
                                    Vol. <?= $article['volume'] ?><br>
                                    N° <?= $article['numero'] ?>
                                </td>
                                <td><?= sprintf("%02d/%02d/%d", $article['jour'], $article['mois'], $article['annee']) ?></td>
                                <td>
                                    <?php 
                                    $dateField = $article['date_creation'] ?? $article['date_soumission'] ?? date('Y-m-d H:i:s');
                                    ?>
                                    <?= date('d/m/Y', strtotime($dateField)) ?><br>
                                    <small><?= date('H:i', strtotime($dateField)) ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($article['fichier_pdf']) || !empty($article['pdf_filename'])): ?>
                                        <a href="uploads/<?= htmlspecialchars($article['fichier_pdf'] ?? $article['pdf_filename']) ?>" 
                                           class="btn btn-success" target="_blank">📄 PDF</a>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($article['fichier_xml']) || !empty($article['xml_filename'])): ?>
                                        <a href="crossref_exports/<?= htmlspecialchars($article['fichier_xml'] ?? $article['xml_filename']) ?>" 
                                           class="btn btn-info" target="_blank">📋 XML</a>
                                    <?php endif; ?>
                                    
                                    <a href="deposer_crossref.php?id=<?= $article['id'] ?>" class="btn btn-primary">🚀 Crossref</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 
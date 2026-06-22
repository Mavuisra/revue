<?php
require 'includes/db.php';

$article_id = $_GET['id'] ?? null;

if (!$article_id) {
    die("ID d'article manquant");
}

try {
    $stmt = $db->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$article) {
        die("Article non trouvé");
    }
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

$pdf_url = "uploads/" . $article['pdf_file'];
$xml_file = "crossref_exports/" . $article['xml_file'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview - Article Soumis | Congo-Afrique</title>
    
    <!-- Métadonnées Google Scholar -->
    <meta name="citation_title" content="<?= htmlspecialchars($article['title']) ?>">
    <meta name="citation_author" content="<?= htmlspecialchars($article['author_firstname'] . ' ' . $article['author_lastname']) ?>">
    <meta name="citation_doi" content="<?= htmlspecialchars($article['doi']) ?>">
    <meta name="citation_pdf_url" content="https://congoafrique.cd/<?= $pdf_url ?>">
    <meta name="citation_journal_title" content="Congo-Afrique">
    <meta name="citation_volume" content="<?= $article['volume'] ?>">
    <meta name="citation_issue" content="<?= $article['issue_number'] ?>">
    <meta name="citation_firstpage" content="<?= $article['first_page'] ?>">
    <meta name="citation_lastpage" content="<?= $article['last_page'] ?>">
    <meta name="citation_publication_date" content="<?= $article['publication_year'] ?>/<?= str_pad($article['publication_month'], 2, '0', STR_PAD_LEFT) ?>/<?= str_pad($article['publication_day'], 2, '0', STR_PAD_LEFT) ?>">
    <meta name="citation_language" content="fr">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #009d3d 0%, #007b2e 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header .subtitle {
            font-size: 1.2em;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .success-badge {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            display: inline-block;
            margin-bottom: 30px;
            font-weight: bold;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .info-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            border-left: 5px solid #009d3d;
        }
        
        .info-card h3 {
            color: #009d3d;
            margin-bottom: 15px;
            font-size: 1.3em;
        }
        
        .info-item {
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }
        
        .info-label {
            font-weight: bold;
            color: #495057;
            width: 140px;
            flex-shrink: 0;
        }
        
        .info-value {
            color: #212529;
            word-break: break-word;
        }
        
        .doi-highlight {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            border: 2px solid #2196f3;
            margin: 20px 0;
        }
        
        .doi-highlight strong {
            color: #1976d2;
            font-size: 1.1em;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #009d3d;
            color: white;
        }
        
        .btn-primary:hover {
            background: #007b2e;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #545b62;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .btn-info:hover {
            background: #138496;
        }
        
        .technical-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .technical-info h4 {
            color: #856404;
            margin-bottom: 15px;
        }
        
        .file-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }
        
        .file-icon {
            width: 24px;
            height: 24px;
            background: #dc3545;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .xml-icon {
            background: #fd7e14;
        }
        
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2em;
            }
            
            .content {
                padding: 20px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎉 Article Soumis avec Succès</h1>
            <p class="subtitle">Revue Congo-Afrique | Centre d'Études Pour l'Action Sociale</p>
        </div>
        
        <div class="content">
            <div class="success-badge">
                ✅ Soumission traitée le <?= date('d/m/Y à H:i', strtotime($article['created_at'])) ?>
            </div>
            
            <div class="info-grid">
                <!-- Informations de l'article -->
                <div class="info-card">
                    <h3>📄 Informations de l'Article</h3>
                    <div class="info-item">
                        <span class="info-label">Titre :</span>
                        <span class="info-value"><?= htmlspecialchars($article['title']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Auteur :</span>
                        <span class="info-value"><?= htmlspecialchars($article['author_firstname'] . ' ' . $article['author_lastname']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Pages :</span>
                        <span class="info-value"><?= $article['first_page'] ?> - <?= $article['last_page'] ?></span>
                    </div>
                </div>
                
                <!-- Informations de publication -->
                <div class="info-card">
                    <h3>📚 Informations de Publication</h3>
                    <div class="info-item">
                        <span class="info-label">Revue :</span>
                        <span class="info-value">Congo-Afrique</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Volume :</span>
                        <span class="info-value"><?= $article['volume'] ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Numéro :</span>
                        <span class="info-value"><?= $article['issue_number'] ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date :</span>
                        <span class="info-value"><?= str_pad($article['publication_day'], 2, '0', STR_PAD_LEFT) ?>/<?= str_pad($article['publication_month'], 2, '0', STR_PAD_LEFT) ?>/<?= $article['publication_year'] ?></span>
                    </div>
                </div>
            </div>
            
            <!-- DOI mis en évidence -->
            <div class="doi-highlight">
                <strong>🔗 DOI attribué : <?= htmlspecialchars($article['doi']) ?></strong>
                <br><small>Ce DOI permet l'identification unique et permanente de votre article</small>
            </div>
            
            <!-- Informations techniques -->
            <div class="technical-info">
                <h4>🔧 Informations Techniques</h4>
                <div class="file-info">
                    <div class="file-icon">PDF</div>
                    <span>Fichier PDF : <?= htmlspecialchars($article['pdf_file']) ?></span>
                </div>
                <div class="file-info">
                    <div class="file-icon xml-icon">XML</div>
                    <span>Métadonnées Crossref : <?= htmlspecialchars($article['xml_file']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">URL d'accès :</span>
                    <span class="info-value"><?= htmlspecialchars($article['url']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">ID Système :</span>
                    <span class="info-value"><?= $article['id'] ?></span>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="actions">
                <a href="<?= $pdf_url ?>" class="btn btn-primary" target="_blank">
                    📖 Voir le PDF
                </a>
                <a href="<?= $xml_file ?>" class="btn btn-info" target="_blank">
                    📋 Télécharger XML Crossref
                </a>
                <a href="index.php" class="btn btn-secondary">
                    🏠 Retour à l'accueil
                </a>
                <a href="soumettre.php" class="btn btn-secondary">
                    ➕ Nouvel article
                </a>
            </div>
        </div>
    </div>
</body>
</html> 
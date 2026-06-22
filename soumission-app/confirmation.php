<?php
require_once 'includes/crossref_config.php';

$titre = $_GET['titre'] ?? 'Article sans titre';
$doi = $_GET['doi'] ?? '';
$fichier = $_GET['fichier'] ?? '';
$articleId = $_GET['id'] ?? 0;
$url = "https://congoafrique.cd/uploads/$fichier";

// Informations Crossref depuis l'URL - avec valeurs par défaut pour éviter les warnings
$crossrefSuccess = isset($_GET['crossref_success']) ? ($_GET['crossref_success'] == '1') : null;
$crossrefError = $_GET['crossref_error'] ?? null;
$crossrefDuration = $_GET['crossref_duration'] ?? null;
$crossrefHttpCode = $_GET['crossref_http_code'] ?? null;

// Mode test ou production
$isTestMode = CROSSREF_TEST_MODE;
$depositMode = $isTestMode ? 'TEST' : 'PRODUCTION';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Article soumis - Congo-Afrique</title>
    
    <!-- Métadonnées Google Scholar -->
  <meta name="citation_title" content="<?= htmlspecialchars($titre) ?>">
  <meta name="citation_doi" content="<?= htmlspecialchars($doi) ?>">
  <meta name="citation_pdf_url" content="<?= $url ?>">
  <meta name="citation_journal_title" content="Congo-Afrique">
  <meta name="citation_language" content="fr">
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
            background: #f8f9fa;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .success-header {
            text-align: center;
            color: #28a745;
            margin-bottom: 30px;
        }
        .success-icon {
            font-size: 4em;
            margin-bottom: 15px;
        }
        .article-info {
            background: #f1f3f4;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .crossref-status {
            border: 2px solid;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .crossref-success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        .crossref-error {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .crossref-disabled {
            background: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
            margin-left: 10px;
        }
        .badge-success { background: #28a745; color: white; }
        .badge-error { background: #dc3545; color: white; }
        .badge-test { background: #17a2b8; color: white; }
        .badge-prod { background: #6f42c1; color: white; }
        .actions {
            text-align: center;
            margin: 30px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            margin: 5px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .detail-item {
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-label {
            font-weight: bold;
            color: #495057;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header de succès -->
        <div class="success-header">
            <div class="success-icon">🎉</div>
            <h1>Article soumis avec succès !</h1>
            <p>Votre article a été traité et les métadonnées ont été générées.</p>
        </div>

        <!-- Informations de l'article -->
        <div class="article-info">
            <h2>📄 Détails de l'article</h2>
            <div class="detail-item">
                <span class="detail-label">Titre :</span> <?= htmlspecialchars($titre) ?>
            </div>
            <div class="detail-item">
                <span class="detail-label">DOI :</span> <?= htmlspecialchars($doi) ?>
            </div>
            <div class="detail-item">
                <span class="detail-label">Fichier PDF :</span> <?= htmlspecialchars($fichier) ?>
            </div>
            <div class="detail-item">
                <span class="detail-label">ID Article :</span> #<?= $articleId ?>
            </div>
        </div>

        <!-- Statut du dépôt Crossref -->
        <?php if (isCrossrefAutoDepositEnabled()): ?>
            <?php if ($crossrefSuccess === true): ?>
                <div class="crossref-status crossref-success">
                    <h3>✅ Dépôt Crossref réussi !
                        <span class="status-badge badge-success">ENVOYÉ</span>
                        <span class="status-badge <?= $isTestMode ? 'badge-test' : 'badge-prod' ?>">
                            <?= $depositMode ?>
                        </span>
                    </h3>
                    <p>✅ Les métadonnées ont été envoyées avec succès vers Crossref.</p>
                    <?php if ($crossrefDuration): ?>
                        <p>⏱️ Temps de traitement : <?= $crossrefDuration ?>ms</p>
                    <?php endif; ?>
                    <?php if ($crossrefHttpCode): ?>
                        <p>🌐 Code de réponse : <?= $crossrefHttpCode ?></p>
                    <?php endif; ?>
                    <?php if ($isTestMode): ?>
                        <p><strong>ℹ️ Mode TEST :</strong> Le DOI ne sera pas activé en production. Changez CROSSREF_TEST_MODE vers false pour l'activation réelle.</p>
                    <?php else: ?>
                        <p><strong>🚀 Mode PRODUCTION :</strong> Le DOI sera activé dans les prochaines heures sur le réseau Crossref.</p>
                    <?php endif; ?>
                </div>
            <?php elseif ($crossrefSuccess === false): ?>
                <div class="crossref-status crossref-error">
                    <h3>❌ Échec du dépôt Crossref
                        <span class="status-badge badge-error">ÉCHEC</span>
                        <span class="status-badge <?= $isTestMode ? 'badge-test' : 'badge-prod' ?>">
                            <?= $depositMode ?>
                        </span>
                    </h3>
                    <p>❌ L'envoi vers Crossref a échoué.</p>
                    <?php if ($crossrefError): ?>
                        <p><strong>Erreur :</strong> <?= htmlspecialchars($crossrefError) ?></p>
                    <?php endif; ?>
                    <?php if ($crossrefHttpCode): ?>
                        <p>🌐 Code de réponse : <?= $crossrefHttpCode ?></p>
                    <?php endif; ?>
                    <p>💡 <strong>Solutions :</strong></p>
                    <ul>
                        <li>Vérifiez vos identifiants Crossref</li>
                        <li>Essayez de renvoyer manuellement plus tard</li>
                        <li>Contactez l'administrateur si le problème persiste</li>
                    </ul>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="crossref-status crossref-disabled">
                <h3>⚠️ Dépôt Crossref désactivé</h3>
                <p>L'envoi automatique vers Crossref est désactivé. Les métadonnées ont été générées localement.</p>
                <p>Pour activer l'envoi automatique, modifiez <code>CROSSREF_AUTO_DEPOSIT</code> vers <code>true</code> dans le fichier de configuration.</p>
            </div>
        <?php endif; ?>

        <!-- Actions disponibles -->
        <div class="actions">
            <h3>🔧 Actions disponibles</h3>
            
            <a href="<?= $url ?>" class="btn btn-primary" target="_blank">
                📄 Voir le PDF
            </a>
            
            <a href="preview.php?id=<?= $articleId ?>" class="btn btn-success">
                👁️ Prévisualiser l'article
            </a>
            
            <?php if (($crossrefSuccess !== true) && isCrossrefAutoDepositEnabled()): ?>
                <a href="deposer_crossref.php?id=<?= $articleId ?>" class="btn btn-secondary">
                    🔄 Retry Crossref
                </a>
            <?php endif; ?>
            
            <a href="liste_articles.php" class="btn btn-secondary">
                📋 Voir tous les articles
            </a>
            
            <a href="index.php" class="btn btn-primary">
                🏠 Nouvelle soumission
            </a>
        </div>

        <!-- Informations techniques -->
        <details style="margin-top: 30px;">
            <summary style="cursor: pointer; font-weight: bold;">🔧 Informations techniques</summary>
            <div style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 6px;">
                <p><strong>Configuration actuelle :</strong></p>
                <ul>
                    <li>Envoi automatique : <?= isCrossrefAutoDepositEnabled() ? '✅ Activé' : '❌ Désactivé' ?></li>
                    <li>Mode : <?= $isTestMode ? '🧪 Test' : '🚀 Production' ?></li>
                    <li>URL de dépôt : <?= getCrossrefDepositUrl() ?></li>
                    <li>Timeout : <?= CROSSREF_TIMEOUT ?>s</li>
                </ul>
            </div>
        </details>
    </div>
</body>
</html>

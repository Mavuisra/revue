<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est un administrateur
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Récupérer l'ID de l'article
$article_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($article_id === 0) {
    $_SESSION['error_message'] = "ID d'article invalide.";
    header('Location: /admin/articles');
    exit();
}

// Action: renvoyer un email de notification (meme logique que soumission utilisateur)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_submission_email') {
    try {
        $stmt = $pdo->prepare("SELECT * FROM article_submissions WHERE id = ?");
        $stmt->execute([$article_id]);
        $emailArticle = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$emailArticle) {
            throw new Exception("Article introuvable pour l'envoi d'email.");
        }

        require_once __DIR__ . '/../vendor/autoload.php';
        require_once __DIR__ . '/../src/Mailer.php';
        $mailer = new \App\Mailer();

        $internalRecipients = [
            'congoafrique2@gmail.com' => 'Madame la Secrétaire Gina',
            'germainkambale@gmail.com' => 'Père Germain Kambale',
            'nzadialain@gmail.com' => 'Père Alain Nzadi',
            'isramavu@gmail.com' => 'Monsieur Israel',
            'luyeyejosue@gmail.com' => 'Monsieur Josue Luyeye'
        ];

        $submittedAt = !empty($emailArticle['submitted_at']) ? date('d/m/Y H:i', strtotime($emailArticle['submitted_at'])) : date('d/m/Y H:i');
        $fileStoredName = (string)($emailArticle['file_path'] ?? '');
        $originalFileName = $fileStoredName;

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'congoafrique.cd';
        $filePublicPath = '/uploads/articles/' . ltrim($fileStoredName, '/');
        $fileUrl = $scheme . '://' . $host . $filePublicPath;

        $attachmentPath = '';
        $candidatePaths = [
            __DIR__ . '/../uploads/articles/' . $fileStoredName,
            __DIR__ . '/../members/uploads/' . $fileStoredName,
            __DIR__ . '/../uploads/' . $fileStoredName
        ];
        foreach ($candidatePaths as $candidate) {
            if ($fileStoredName !== '' && file_exists($candidate)) {
                $attachmentPath = $candidate;
                break;
            }
        }

        $adminSubject = 'Nouvelle soumission d\'article - Revue Congo-Afrique';
        $internalSentCount = 0;

        foreach ($internalRecipients as $internalRecipient => $recipientLabel) {
            $adminContent = ''
                . '<div style="font-family:Arial,sans-serif;color:#1f2937;line-height:1.55;">'
                . '<div style="max-width:760px;margin:0 auto;border:1px solid #d1d5db;border-radius:10px;overflow:hidden;background:#ffffff;">'
                . '<div style="background:#0b3d2e;color:#ffffff;padding:16px 22px;">'
                . '<h2 style="margin:0;font-size:20px;font-weight:700;">Notification Administrative</h2>'
                . '<p style="margin:6px 0 0 0;font-size:13px;opacity:0.95;">Nouvelle soumission d\'article - Revue Congo-Afrique</p>'
                . '</div>'
                . '<div style="padding:22px;">'
                . '<p style="margin:0 0 12px 0;">Bonjour ' . htmlspecialchars($recipientLabel, ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p style="margin:0 0 14px 0;">Nous vous informons qu’un article a été soumis via la plateforme éditoriale Congo Afrique.</p>'
                . '<p style="margin:0 0 16px 0;"><strong>Auteur soumissionnaire :</strong> ' . htmlspecialchars($emailArticle['author_name'] ?? 'Non spécifié', ENT_QUOTES, 'UTF-8') . '</p>'
                . '<table style="border-collapse:collapse;width:100%;font-size:14px;">'
                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;width:210px;"><strong>Titre de l\'article</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($emailArticle['title'] ?? 'Sans titre', ENT_QUOTES, 'UTF-8') . '</td></tr>'
                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Institution</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($emailArticle['institution'] ?? 'Non specifiee', ENT_QUOTES, 'UTF-8') . '</td></tr>'
                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Categorie</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($emailArticle['category'] ?? 'Non spécifiée', ENT_QUOTES, 'UTF-8') . '</td></tr>'
                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Email auteur</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($emailArticle['email'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') . '</td></tr>'
                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Date de soumission</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . $submittedAt . '</td></tr>'
                . '</table>'
                . '<h3 style="margin:20px 0 10px 0;font-size:16px;color:#111827;">Resume</h3>'
                . '<div style="border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;padding:12px;">'
                . nl2br(htmlspecialchars($emailArticle['abstract'] ?? '', ENT_QUOTES, 'UTF-8'))
                . '</div>'
                . '<h3 style="margin:20px 0 10px 0;font-size:16px;color:#111827;">Document joint</h3>'
                . '<p style="margin:0 0 14px 0;"><a href="' . htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0b3d2e;color:#ffffff;text-decoration:none;padding:10px 14px;border-radius:6px;">Consulter le document en ligne</a></p>'
                . '<p style="margin:16px 0 0 0;">Le document est egalement transmis en piece jointe pour traitement administratif.</p>'
                . '<p style="margin:20px 0 0 0;color:#4b5563;">Cordialement,<br><strong>Assistance technique</strong><br>Revue Congo-Afrique</p>'
                . '</div>'
                . '</div>'
                . '</div>';

            $attachments = [];
            if ($attachmentPath !== '') {
                $attachments[] = [
                    'path' => $attachmentPath,
                    'name' => $originalFileName !== '' ? $originalFileName : basename($attachmentPath)
                ];
            }

            $adminEmailSent = $mailer->sendEmail(
                $internalRecipient,
                $adminSubject,
                'custom',
                ['content' => $adminContent],
                'Rédaction Congo-Afrique',
                $attachments
            );

            if ($adminEmailSent) {
                $internalSentCount++;
            }
        }

        if ($internalSentCount > 0) {
            $_SESSION['success_message'] = "Email de notification envoyé avec succès.";
        } else {
            $_SESSION['error_message'] = "Aucun email n'a pu être envoyé.";
        }
    } catch (Throwable $e) {
        error_log("Erreur envoi notification depuis admin/view_article.php: " . $e->getMessage());
        $_SESSION['error_message'] = "Erreur lors de l'envoi de l'email de notification.";
    }

    header('Location: /admin/voir-article/' . $article_id);
    exit();
}

try {
    // Récupérer les détails complets de l'article
    $query = "SELECT a.*, 
              a.author_name as display_author,
              a.institution as display_institution,
              a.citation_publication_date as published_at,
              u.username as submitter_username,
              u.email as submitter_email
              FROM article_submissions a 
              LEFT JOIN users u ON a.user_id = u.id
              WHERE a.id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        $_SESSION['error_message'] = "Article non trouvé.";
        header('Location: /admin/articles');
        exit();
    }

    // Récupérer les commentaires de l'article
    $stmt = $pdo->prepare("
        SELECT c.*, u.username, u.role
        FROM article_comments c
        LEFT JOIN users u ON c.user_id = u.id
        WHERE c.article_id = ?
        ORDER BY c.created_at ASC
    ");
    $stmt->execute([$article_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les statistiques Crossref si disponibles
    $stmt = $pdo->prepare("
        SELECT * FROM crossref_deposits 
        WHERE article_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$article_id]);
    $crossref_deposit = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la récupération de l'article.";
    error_log("Erreur de récupération : " . $e->getMessage());
    header('Location: /admin/articles');
    exit();
}

// Définir le titre de la page
$pageTitle = "Lecture de l'article : " . htmlspecialchars($article['title']);

// Inclure le header
require_once 'includes/header.php';
?>

<main class="py-5 mt-5">
    <div class="container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- En-tête de l'article -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="mb-3"><?php echo htmlspecialchars($article['title']); ?></h1>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <p class="mb-1">
                            <strong>Auteur :</strong> <?php echo htmlspecialchars($article['display_author']); ?>
                        </p>
                        <p class="mb-1">
                            <strong>Institution :</strong> <?php echo htmlspecialchars($article['display_institution']); ?>
                        </p>
                        <p class="mb-1">
                            <strong>Catégorie :</strong> <?php echo htmlspecialchars($article['category']); ?>
                        </p>
                    </div>
                    <div>
                        <p class="mb-1">
                            <strong>Date de soumission :</strong> <?php echo date('d/m/Y H:i', strtotime($article['submitted_at'])); ?>
                        </p>
                        <p class="mb-1">
                            <strong>Statut :</strong>
                            <?php
                            $status_class = [
                                'pending' => 'warning',
                                'accepted' => 'success',
                                'published' => 'info',
                                'rejected' => 'danger'
                            ][$article['status']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?php echo $status_class; ?>">
                                <?php
                                echo [
                                    'pending' => 'En attente',
                                    'accepted' => 'Validé',
                                    'published' => 'Publié',
                                    'rejected' => 'Rejeté'
                                ][$article['status']] ?? $article['status'];
                                ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <a href="/admin/articles" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Retour à la liste
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Contenu principal -->
            <div class="col-md-8">
                <!-- Informations générales -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations générales</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Titre :</strong><br><?php echo htmlspecialchars($article['title']); ?></p>
                                <p><strong>Auteur :</strong><br><?php echo htmlspecialchars($article['display_author']); ?></p>
                                <p><strong>Institution :</strong><br><?php echo htmlspecialchars($article['display_institution']); ?></p>
                                <p><strong>Catégorie :</strong><br><?php echo htmlspecialchars($article['category']); ?></p>
                                <p><strong>Type d'article :</strong><br><?php echo htmlspecialchars($article['article_type'] ?? 'Non spécifié'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Date de soumission :</strong><br><?php echo date('d/m/Y H:i', strtotime($article['submitted_at'])); ?></p>
                                <?php if ($article['status'] === 'published' && !empty($article['citation_publication_date'])): ?>
                                    <p><strong>Date de publication :</strong><br><?php echo date('d/m/Y', strtotime($article['citation_publication_date'])); ?></p>
                                <?php endif; ?>
                                <p><strong>Langue :</strong><br><?php echo strtoupper(htmlspecialchars($article['citation_language'] ?? 'fr')); ?></p>
                                <p><strong>DOI :</strong><br><?php echo !empty($article['doi']) ? htmlspecialchars($article['doi']) : 'Non assigné'; ?></p>
                                <p><strong>Licence :</strong><br><?php echo htmlspecialchars($article['license'] ?? 'Non spécifiée'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Résumé -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Résumé</h5>
                    </div>
                    <div class="card-body">
                        <div class="card-text"><?php echo displayAbstract($article['abstract']); ?></div>
                    </div>
                </div>

                <!-- Mots-clés -->
                <?php if (!empty($article['citation_keywords'])): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Mots-clés</h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo htmlspecialchars($article['citation_keywords']); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Informations de citation -->
                <?php if (!empty($article['citation_title']) || !empty($article['citation_authors'])): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations de citation</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($article['citation_title'])): ?>
                            <p><strong>Titre de citation :</strong><br><?php echo htmlspecialchars($article['citation_title']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($article['citation_authors'])): ?>
                            <p><strong>Auteurs de citation :</strong><br><?php echo htmlspecialchars($article['citation_authors']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($article['citation_journal_title'])): ?>
                            <p><strong>Titre du journal :</strong><br><?php echo htmlspecialchars($article['citation_journal_title']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($article['citation_volume']) || !empty($article['citation_issue'])): ?>
                            <p><strong>Volume/Numéro :</strong><br>
                                <?php 
                                if (!empty($article['citation_volume'])) echo 'Vol. ' . htmlspecialchars($article['citation_volume']);
                                if (!empty($article['citation_volume']) && !empty($article['citation_issue'])) echo ', ';
                                if (!empty($article['citation_issue'])) echo 'N° ' . htmlspecialchars($article['citation_issue']);
                                ?>
                            </p>
                        <?php endif; ?>
                        <?php if (!empty($article['citation_firstpage']) || !empty($article['citation_lastpage'])): ?>
                            <p><strong>Pages :</strong><br>
                                <?php 
                                if (!empty($article['citation_firstpage'])) echo htmlspecialchars($article['citation_firstpage']);
                                if (!empty($article['citation_firstpage']) && !empty($article['citation_lastpage'])) echo '-';
                                if (!empty($article['citation_lastpage'])) echo htmlspecialchars($article['citation_lastpage']);
                                ?>
                            </p>
                        <?php endif; ?>
                        <?php if (!empty($article['citation_issn'])): ?>
                            <p><strong>ISSN :</strong><br><?php echo htmlspecialchars($article['citation_issn']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Article complet -->
                <?php if ($article['file_path']): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Article complet</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $file_extension = strtolower(pathinfo($article['file_path'], PATHINFO_EXTENSION));
                            $file_path = '../uploads/articles/' . $article['file_path'];
                            
                            if ($file_extension === 'pdf' && file_exists($file_path)):
                            ?>
                                <div class="mb-3">
                                    <a href="/admin/telecharger-article/<?php echo $article_id; ?>" class="btn btn-primary mb-3">
                                        <i class="bi bi-download"></i> Télécharger l'article
                                    </a>
                                </div>
                                <div class="pdf-container" style="height: 800px;">
                                    <iframe src="/admin/pdf-viewer.php?file=<?php echo urlencode($article['file_path']); ?>" 
                                            style="width: 100%; height: 100%; border: none;"></iframe>
                                </div>
                            <?php else: ?>
                                <p class="text-center">
                                    <a href="/admin/telecharger-article/<?php echo $article_id; ?>" class="btn btn-primary">
                                        <i class="bi bi-download"></i> Télécharger l'article
                                    </a>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Section des commentaires -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Commentaires</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($messages)): ?>
                            <p class="text-center text-muted">Aucun commentaire pour cet article.</p>
                        <?php else: ?>
                            <div class="comments-list">
                                <?php foreach ($messages as $message): ?>
                                    <div class="comment mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <strong><?php echo htmlspecialchars($message['username']); ?></strong>
                                                <span class="badge bg-<?php echo $message['role'] === 'admin' ? 'danger' : 'primary'; ?> ms-2">
                                                    <?php echo ucfirst($message['role']); ?>
                                                </span>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                                            </small>
                                        </div>
                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Formulaire d'ajout de commentaire -->
                        <form action="/admin/articles" method="POST" class="mt-4">
                            <input type="hidden" name="article_id" value="<?php echo $article_id; ?>">
                            <div class="mb-3">
                                <label for="message" class="form-label">Ajouter un commentaire</label>
                                <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
                            </div>
                            <div class="text-end">
                                <button type="submit" name="action" value="add_comment" class="btn btn-primary">
                                    <i class="bi bi-send"></i> Envoyer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Barre latérale -->
            <div class="col-md-4">
                <!-- Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <form action="manage_articles.php" method="POST">
                            <input type="hidden" name="article_id" value="<?php echo $article_id; ?>">
                            
                            <?php if ($article['status'] === 'pending'): ?>
                                <div class="d-grid gap-2">
                                    <button type="submit" name="action" value="accept" class="btn btn-success">
                                        <i class="bi bi-check-circle"></i> Accepter l'article
                                    </button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger">
                                        <i class="bi bi-x-circle"></i> Rejeter l'article
                                    </button>
                                </div>
                            <?php elseif ($article['status'] === 'accepted'): ?>
                                <div class="d-grid">
                                    <button type="submit" name="action" value="publish" class="btn btn-primary">
                                        <i class="bi bi-globe"></i> Publier l'article
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>
                        
                        <hr>
                        
                        <div class="d-grid gap-2">
                            <a href="/admin/modifier-article/<?php echo $article_id; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Modifier l'article
                            </a>
                            <a href="/admin/telecharger-article/<?php echo $article_id; ?>" class="btn btn-info">
                                <i class="bi bi-download"></i> Télécharger
                            </a>
                            <form method="POST" action="/admin/voir-article/<?php echo $article_id; ?>">
                                <input type="hidden" name="action" value="send_submission_email">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-envelope-paper"></i> Envoyer email de soumission
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Informations système -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations système</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <strong>ID de l'article :</strong><br>
                                <?php echo $article_id; ?>
                            </li>
                            <li class="mb-2">
                                <strong>Soumis par :</strong><br>
                                <?php echo htmlspecialchars($article['submitter_username'] ?? 'Utilisateur système'); ?>
                            </li>
                            <?php if (!empty($article['submitter_email'])): ?>
                            <li class="mb-2">
                                <strong>Email :</strong><br>
                                <?php echo htmlspecialchars($article['submitter_email']); ?>
                            </li>
                            <?php endif; ?>
                            <li class="mb-2">
                                <strong>Date de soumission :</strong><br>
                                <?php echo date('d/m/Y H:i', strtotime($article['submitted_at'])); ?>
                            </li>
                            <?php if ($article['status'] === 'published' && !empty($article['citation_publication_date'])): ?>
                                <li class="mb-2">
                                    <strong>Date de publication :</strong><br>
                                    <?php echo date('d/m/Y H:i', strtotime($article['citation_publication_date'])); ?>
                                </li>
                            <?php endif; ?>
                            <li class="mb-2">
                                <strong>Fichier :</strong><br>
                                <?php echo !empty($article['file_path']) ? htmlspecialchars($article['file_path']) : 'Aucun fichier'; ?>
                            </li>
                            <?php if (!empty($article['xml_filename'])): ?>
                            <li class="mb-2">
                                <strong>Fichier XML :</strong><br>
                                <?php echo htmlspecialchars($article['xml_filename']); ?>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Statut Crossref -->
                <?php if ($crossref_deposit): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Statut Crossref</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <strong>Statut :</strong><br>
                                <span class="badge bg-<?php echo $crossref_deposit['success'] ? 'success' : 'danger'; ?>">
                                    <?php echo $crossref_deposit['success'] ? 'Succès' : 'Échec'; ?>
                                </span>
                            </li>
                            <?php if (!empty($crossref_deposit['http_code'])): ?>
                            <li class="mb-2">
                                <strong>Code HTTP :</strong><br>
                                <?php echo $crossref_deposit['http_code']; ?>
                            </li>
                            <?php endif; ?>
                            <?php if (!empty($crossref_deposit['deposit_url'])): ?>
                            <li class="mb-2">
                                <strong>URL de dépôt :</strong><br>
                                <a href="<?php echo htmlspecialchars($crossref_deposit['deposit_url']); ?>" target="_blank">
                                    Voir le dépôt
                                </a>
                            </li>
                            <?php endif; ?>
                            <li class="mb-2">
                                <strong>Date de dépôt :</strong><br>
                                <?php echo date('d/m/Y H:i', strtotime($crossref_deposit['created_at'])); ?>
                            </li>
                            <?php if (!empty($crossref_deposit['error_message'])): ?>
                            <li class="mb-2">
                                <strong>Erreur :</strong><br>
                                <small class="text-danger"><?php echo htmlspecialchars($crossref_deposit['error_message']); ?></small>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Images associées -->
                <?php if (!empty($article['author_photo']) || !empty($article['article_image'])): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Images associées</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($article['author_photo'])): ?>
                        <div class="mb-3">
                            <strong>Photo de l'auteur :</strong><br>
                            <img src="/uploads/authors/<?php echo htmlspecialchars($article['author_photo']); ?>" 
                                 class="img-fluid rounded" style="max-height: 150px;" alt="Photo de l'auteur">
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($article['article_image'])): ?>
                        <div class="mb-3">
                            <strong>Image de l'article :</strong><br>
                            <img src="/uploads/articles/<?php echo htmlspecialchars($article['article_image']); ?>" 
                                 class="img-fluid rounded" style="max-height: 150px;" alt="Image de l'article">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?> 
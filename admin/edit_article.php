<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier la connexion à la base de données
try {
    $pdo->query("SELECT 1");
    error_log("Connexion à la base de données réussie");
} catch (PDOException $e) {
    error_log("Erreur de connexion à la base de données : " . $e->getMessage());
    die("Une erreur est survenue lors de la connexion à la base de données.");
}

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Vérifier si l'ID de l'article est fourni
if (!isset($_GET['id'])) {
    header('Location: /admin/articles');
    exit();
}

$article_id = $_GET['id'];

// Récupérer les informations de l'article
try {
    $stmt = $pdo->prepare("SELECT * FROM article_submissions WHERE id = ?");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        $_SESSION['error_message'] = "Article non trouvé.";
        header('Location: /admin/articles');
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la récupération de l'article.";
    header('Location: /admin/articles');
    exit();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = $_POST['title'] ?? '';
        $author_name = $_POST['author_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $institution = $_POST['institution'] ?? '';
        $department = $_POST['department'] ?? '';
        $institution_city = $_POST['institution_city'] ?? '';
        $institution_country = $_POST['institution_country'] ?? '';
        $category = $_POST['category'] ?? '';
        $abstract = $_POST['abstract'] ?? '';
        $keywords = $_POST['keywords'] ?? '';
        $citation_title = $_POST['citation_title'] ?? '';
        $citation_authors = $_POST['citation_authors'] ?? '';
        $citation_journal_title = $_POST['citation_journal_title'] ?? '';
        $citation_volume = $_POST['citation_volume'] ?? '';
        $citation_issue = $_POST['citation_issue'] ?? '';
        $citation_firstpage = $_POST['citation_firstpage'] ?? '';
        $citation_lastpage = $_POST['citation_lastpage'] ?? '';
        $citation_publication_date = $_POST['citation_publication_date'] ?? '';
        $citation_issn = $_POST['citation_issn'] ?? '';
        $citation_language = $_POST['citation_language'] ?? '';
        $citation_keywords = $_POST['citation_keywords'] ?? '';
        $doi = $_POST['doi'] ?? '';
        $status = $_POST['status'] ?? $article['status'];

        // Validation des données
        if (empty($title) || empty($author_name) || empty($abstract)) {
            throw new Exception("Les champs titre, auteur et résumé sont obligatoires.");
        }

        // Gestion de la photo de l'auteur
        $author_photo_path = $article['author_photo'] ?? null;
        if (isset($_FILES['author_photo']) && $_FILES['author_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['author_photo'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($file_extension, ['jpg', 'jpeg', 'png'])) {
                throw new Exception("Format de photo non autorisé. Utilisez JPG ou PNG.");
            }
            if ($file['size'] > 2 * 1024 * 1024) { // 2MB
                throw new Exception("La photo est trop volumineuse. Taille maximum : 2MB");
            }
            $upload_dir = __DIR__ . '/../uploads/authors/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_name = 'author_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $author_photo_path = '/uploads/authors/' . $file_name;
            } else {
                throw new Exception("Erreur lors du téléchargement de la photo.");
            }
        }

        // Gestion du fichier PDF
        $pdf_file_path = $article['file_path'] ?? null;
        if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['pdf_file'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if ($file_extension !== 'pdf') {
                throw new Exception("Format de fichier non autorisé. Utilisez PDF.");
            }
            
            // Vérifier la taille (50MB max)
            if ($file['size'] > 50 * 1024 * 1024) {
                throw new Exception("Le fichier PDF est trop volumineux. Taille maximum : 50MB");
            }
            
            $upload_dir = __DIR__ . '/../uploads/articles/pdfs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Supprimer l'ancien PDF s'il existe
            if ($pdf_file_path && file_exists(__DIR__ . '/..' . $pdf_file_path)) {
                @unlink(__DIR__ . '/..' . $pdf_file_path);
            }
            
            $file_name = 'article_' . uniqid() . '.pdf';
            $file_path_full = $upload_dir . $file_name;
            
            if (move_uploaded_file($file['tmp_name'], $file_path_full)) {
                $pdf_file_path = '/uploads/articles/pdfs/' . $file_name;
            } else {
                throw new Exception("Erreur lors du téléchargement du fichier PDF.");
            }
        }

        // Mise à jour de l'article
        $stmt = $pdo->prepare("
            UPDATE article_submissions 
            SET title = ?, 
                author_name = ?, 
                email = ?,  
                institution = ?, 
                department = ?,
                institution_city = ?,
                institution_country = ?,
                category = ?, 
                abstract = ?,
                keywords = ?,
                citation_title = ?, 
                citation_authors = ?, 
                citation_journal_title = ?,
                citation_volume = ?,
                citation_issue = ?,
                citation_firstpage = ?,
                citation_lastpage = ?,
                citation_publication_date = ?, 
                citation_issn = ?,
                citation_language = ?,
                citation_keywords = ?,
                doi = ?,
                author_photo = ?,
                file_path = ?,
                status = ?,
                updated_at = NOW()
            WHERE id = ?
        ");

        $stmt->execute([
            $title,
            $author_name,
            $email,
            $institution,
            $department,
            $institution_city,
            $institution_country,
            $category,
            $abstract,
            $keywords,
            $citation_title,
            $citation_authors,
            $citation_journal_title,
            $citation_volume,
            $citation_issue,
            $citation_firstpage,
            $citation_lastpage,
            $citation_publication_date,
            $citation_issn,
            $citation_language,
            $citation_keywords,
            $doi,
            $author_photo_path,
            $pdf_file_path,
            $status,
            $article_id
        ]);

        $_SESSION['success_message'] = "L'article a été modifié avec succès.";
        header('Location: /admin/articles');
        exit();

    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Inclure le header après toutes les redirections possibles
require_once 'includes/header.php';
require_once 'includes/functions.php';
?>

<main>
    <section class="hero py-5 mt-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4">Modifier l'article</h1>
                    <p class="lead">Modifiez les informations de l'article #<?php echo $article_id; ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php 
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- Informations générales -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations générales</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="title" class="form-label">Titre de l'article *</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($article['title'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="author_name" class="form-label">Nom de l'auteur *</label>
                                <input type="text" class="form-control" id="author_name" name="author_name" value="<?php echo htmlspecialchars($article['author_name'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email de l'auteur</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($article['email'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label">Catégorie</label>
                                <select class="form-select" id="category" name="category">
                                    <option value="">Sélectionnez une catégorie</option>
                                    <option value="actualite" <?php echo ($article['category'] ?? '') === 'actualite' ? 'selected' : ''; ?>>Actualité</option>
                                    <option value="economie" <?php echo ($article['category'] ?? '') === 'economie' ? 'selected' : ''; ?>>Économie</option>
                                    <option value="politique" <?php echo ($article['category'] ?? '') === 'politique' ? 'selected' : ''; ?>>Politique</option>
                                    <option value="vie_sociale" <?php echo ($article['category'] ?? '') === 'vie_sociale' ? 'selected' : ''; ?>>Vie Sociale</option>
                                    <option value="culture" <?php echo ($article['category'] ?? '') === 'culture' ? 'selected' : ''; ?>>Culture</option>
                                    <option value="recension" <?php echo ($article['category'] ?? '') === 'recension' ? 'selected' : ''; ?>>RECENSION</option>
                                    <option value="bnb" <?php echo ($article['category'] ?? '') === 'bnb' ? 'selected' : ''; ?>>Basic Needs Basket (BNB)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="citation_language" class="form-label">Langue</label>
                                <select class="form-select" id="citation_language" name="citation_language">
                                    <option value="fr" <?php echo ($article['citation_language'] ?? '') === 'fr' ? 'selected' : ''; ?>>Français</option>
                                    <option value="en" <?php echo ($article['citation_language'] ?? '') === 'en' ? 'selected' : ''; ?>>Anglais</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="doi" class="form-label">DOI</label>
                                <input type="text" class="form-control" id="doi" name="doi" value="<?php echo htmlspecialchars($article['doi'] ?? ''); ?>" placeholder="10.xxxx/xxxxx">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations de l'auteur -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations de l'auteur</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="institution" class="form-label">Institution principale</label>
                                <input type="text" class="form-control" id="institution" name="institution" value="<?php echo htmlspecialchars($article['institution'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="department" class="form-label">Département</label>
                                <input type="text" class="form-control" id="department" name="department" value="<?php echo htmlspecialchars($article['department'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="institution_city" class="form-label">Ville de l'institution</label>
                                <input type="text" class="form-control" id="institution_city" name="institution_city" value="<?php echo htmlspecialchars($article['institution_city'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="institution_country" class="form-label">Pays de l'institution</label>
                                <input type="text" class="form-control" id="institution_country" name="institution_country" value="<?php echo htmlspecialchars($article['institution_country'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="author_photo" class="form-label">Photo de l'auteur</label>
                                <input type="file" class="form-control" id="author_photo" name="author_photo" accept="image/*">
                                <?php if (!empty($article['author_photo'])): ?>
                                    <div class="mt-2">
                                        <img src="<?php echo htmlspecialchars($article['author_photo']); ?>" alt="Photo actuelle" style="width:60px;height:60px;object-fit:cover;border-radius:50%;border:1px solid #ccc;">
                                        <span class="small text-muted ms-2">Photo actuelle</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contenu de l'article -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Contenu de l'article</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="abstract" class="form-label">Résumé *</label>
                            <textarea class="form-control" id="abstract" name="abstract" rows="5" required><?php echo htmlspecialchars($article['abstract'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="keywords" class="form-label">Mots-clés (séparés par des virgules)</label>
                            <input type="text" class="form-control" id="keywords" name="keywords" value="<?php echo htmlspecialchars($article['keywords'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="citation_keywords" class="form-label">Mots-clés de citation</label>
                            <input type="text" class="form-control" id="citation_keywords" name="citation_keywords" value="<?php echo htmlspecialchars($article['citation_keywords'] ?? ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="pdf_file" class="form-label">Fichier PDF de l'article</label>
                            <?php if (!empty($article['file_path'])): ?>
                                <div class="mb-2 p-3 bg-light rounded border">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <i class="bi bi-file-pdf text-danger me-2"></i>
                                            <span class="fw-semibold">PDF actuel :</span>
                                            <a href="<?php echo htmlspecialchars($article['file_path']); ?>" target="_blank" class="text-decoration-none">
                                                <?php echo htmlspecialchars(basename($article['file_path'])); ?>
                                            </a>
                                            <span class="text-muted small ms-2">
                                                (<?php 
                                                $file_path_full = __DIR__ . '/..' . $article['file_path'];
                                                if (file_exists($file_path_full)) {
                                                    $file_size = filesize($file_path_full);
                                                    echo number_format($file_size / 1024 / 1024, 2) . ' MB';
                                                } else {
                                                    echo 'Fichier non trouvé';
                                                }
                                                ?>)
                                            </span>
                                        </div>
                                        <a href="<?php echo htmlspecialchars($article['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> Voir
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info mb-2">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Aucun PDF n'est actuellement attaché à cet article.
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" id="pdf_file" name="pdf_file" accept=".pdf">
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                Téléchargez un nouveau PDF pour remplacer le fichier actuel. Format accepté : PDF uniquement. Taille maximum : 50MB.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informations de citation -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Informations de citation</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="citation_title" class="form-label">Titre de la citation</label>
                                <input type="text" class="form-control" id="citation_title" name="citation_title" value="<?php echo htmlspecialchars($article['citation_title'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="citation_authors" class="form-label">Auteurs de la citation</label>
                                <input type="text" class="form-control" id="citation_authors" name="citation_authors" value="<?php echo htmlspecialchars($article['citation_authors'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="citation_journal_title" class="form-label">Titre du journal</label>
                                <input type="text" class="form-control" id="citation_journal_title" name="citation_journal_title" value="<?php echo htmlspecialchars($article['citation_journal_title'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="citation_issn" class="form-label">ISSN</label>
                                <input type="text" class="form-control" id="citation_issn" name="citation_issn" value="<?php echo htmlspecialchars($article['citation_issn'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="citation_volume" class="form-label">Volume</label>
                                <input type="text" class="form-control" id="citation_volume" name="citation_volume" value="<?php echo htmlspecialchars($article['citation_volume'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="citation_issue" class="form-label">Numéro</label>
                                <input type="text" class="form-control" id="citation_issue" name="citation_issue" value="<?php echo htmlspecialchars($article['citation_issue'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="citation_firstpage" class="form-label">Première page</label>
                                <input type="text" class="form-control" id="citation_firstpage" name="citation_firstpage" value="<?php echo htmlspecialchars($article['citation_firstpage'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="citation_lastpage" class="form-label">Dernière page</label>
                                <input type="text" class="form-control" id="citation_lastpage" name="citation_lastpage" value="<?php echo htmlspecialchars($article['citation_lastpage'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="citation_publication_date" class="form-label">Date de publication</label>
                            <input type="date" class="form-control" id="citation_publication_date" name="citation_publication_date" value="<?php echo htmlspecialchars($article['citation_publication_date'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <!-- Statut et actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Statut et actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="status" class="form-label">Statut</label>
                            <select class="form-select" id="status" name="status">
                                <option value="pending" <?php echo ($article['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                <option value="accepted" <?php echo ($article['status'] ?? '') === 'accepted' ? 'selected' : ''; ?>>Accepté</option>
                                <option value="published" <?php echo ($article['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Publié</option>
                                <option value="rejected" <?php echo ($article['status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rejeté</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="/admin/articles" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Retour à la liste
                            </a>
                            <div>
                                <a href="/admin/voir-article/<?php echo $article_id; ?>" class="btn btn-info me-2">
                                    <i class="bi bi-eye"></i> Voir l'article
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Enregistrer les modifications
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</main>

<?php require_once 'includes/footer.php'; ?> 
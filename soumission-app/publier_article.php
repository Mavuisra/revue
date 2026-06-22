<?php
ob_start();
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once 'includes/header.php';
require_once 'includes/functions.php';
require_once 'includes/modals.php';

// Fonction pour générer un DOI
function generateDOI($journal_prefix, $year, $article_id) {
    return "10.{$journal_prefix}/congo-afrique.{$year}.{$article_id}";
}

// Fonction pour générer l'URL canonique
function generateCanonicalURL($article_id) {
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
    return $base_url . "/article/" . $article_id;
}

// Fonction pour formater l'affiliation
function formatInstitution($main_institution, $department, $city, $country) {
    $parts = [];
    if (!empty($main_institution)) $parts[] = $main_institution;
    if (!empty($department)) $parts[] = $department;
    if (!empty($city)) $parts[] = $city;
    if (!empty($country)) $parts[] = $country;
    return implode(', ', $parts);
}

// Configuration de la revue
define('JOURNAL_NAME', 'Congo-Afrique');
define('JOURNAL_PREFIX', '1819'); // ISSN prefix
define('JOURNAL_ISSN', '1819-1010');
define('JOURNAL_PUBLISHER', 'Centre d\'Études pour l\'Action Sociale (CEPAS)');
define('JOURNAL_CITY', 'Kinshasa');
define('JOURNAL_COUNTRY', 'RDC');

// Liste des villes de la RDC
$villes_rdc = [
    'Kinshasa',
    'Lubumbashi',
    'Mbuji-Mayi',
    'Kananga',
    'Kisangani',
    'Bukavu',
    'Goma',
    'Kolwezi',
    'Matadi',
    'Boma',
    'Kikwit',
    'Tshikapa',
    'Uvira',
    'Butembo',
    'Bunia'
];

// Liste des pays
$pays = [
    'RDC' => 'République Démocratique du Congo',
    'Congo' => 'République du Congo',
    'Burundi' => 'Burundi',
    'Rwanda' => 'Rwanda',
    'Ouganda' => 'Ouganda',
    'Tanzanie' => 'Tanzanie',
    'Zambie' => 'Zambie',
    'Angola' => 'Angola',
    'RCA' => 'République Centrafricaine',
    'Soudan' => 'Soudan',
    'Soudan du Sud' => 'Soudan du Sud',
    'Autre' => 'Autre'
];

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Récupérer l'ID de l'administrateur connecté
$admin_id = $_SESSION['admin']['id'];

// Fonction pour rechercher la photo d'un auteur existant
function getExistingAuthorPhoto($pdo, $author_name) {
    try {
        $stmt = $pdo->prepare("SELECT author_photo FROM article_submissions 
                              WHERE author_name = ? AND author_photo IS NOT NULL 
                              ORDER BY submitted_at DESC LIMIT 1");
        $stmt->execute([$author_name]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['author_photo'] : null;
    } catch (PDOException $e) {
        error_log("Erreur lors de la recherche de photo d'auteur: " . $e->getMessage());
        return null;
    }
}

// Traitement de la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Récupération et nettoyage des données
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $abstract = trim($_POST['abstract'] ?? '');
        
        // Créer un utilisateur système pour les articles publiés par les administrateurs
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'system_admin'");
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si l'utilisateur système n'existe pas, le créer
        if (!$user) {
            // Créer un utilisateur système
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([
                'system_admin',
                'admin@congo-afrique.cd',
                password_hash('system_admin_' . time(), PASSWORD_DEFAULT),
                'admin'
            ]);
            
            $user_id = $pdo->lastInsertId();
        } else {
            $user_id = $user['id'];
        }
        
        // Traitement des auteurs
        $authors = [];
        if (isset($_POST['authors']) && is_array($_POST['authors'])) {
            foreach ($_POST['authors'] as $author) {
                if (!empty($author['name'])) {
                    $authors[] = [
                        'name' => trim($author['name']),
                        'institution' => trim($author['institution'] ?? ''),
                        'email' => trim($author['email'] ?? '')
                    ];
                }
            }
        }

        if (empty($authors)) {
            throw new Exception("Au moins un auteur est requis.");
        }

        // Données de citation
        $citation_title = trim($_POST['citation_title'] ?? '');
        $citation_authors = json_encode(array_column($authors, 'name')); // Stocke les noms des auteurs en JSON
        $citation_journal_title = trim($_POST['citation_journal_title'] ?? '');
        $citation_volume = trim($_POST['citation_volume'] ?? '');
        $citation_issue = trim($_POST['citation_issue'] ?? '');
        $citation_firstpage = trim($_POST['citation_firstpage'] ?? '');
        $citation_lastpage = trim($_POST['citation_lastpage'] ?? '');
        $citation_publication_date = trim($_POST['citation_publication_date'] ?? '');
        $citation_issn = trim($_POST['citation_issn'] ?? '');
        $citation_language = trim($_POST['citation_language'] ?? '');
        $citation_keywords = trim($_POST['citation_keywords'] ?? '');

        // Gestion des fichiers
        $author_photo_path = null;
        $article_image_path = null;
        $file_path = null;

        // Gestion de la photo de l'auteur
        if (isset($_POST['use_existing_photo'][0]) && !empty($_POST['use_existing_photo'][0])) {
            // Utiliser la photo existante pour le premier auteur
            $author_photo_path = $_POST['use_existing_photo'][0];
        } else if (isset($_FILES['author_photo']) && $_FILES['author_photo']['error'] === UPLOAD_ERR_OK) {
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
            
            $temp_file = $file['tmp_name'];
            $file_name = 'author_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (resizeImage($temp_file, $file_path, 150, 150, 80)) {
                $author_photo_path = '/uploads/authors/' . $file_name;
            } else {
                throw new Exception("Erreur lors du traitement de la photo.");
            }
        } else {
            // Chercher si cet auteur a déjà une photo dans la base de données
            $author_photo_path = getExistingAuthorPhoto($pdo, $authors[0]['name']);
        }

        // Gestion de l'image descriptive
        if (isset($_FILES['article_image']) && $_FILES['article_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['article_image'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, ['jpg', 'jpeg', 'png'])) {
                throw new Exception("Format d'image non autorisé. Utilisez JPG ou PNG.");
            }
            
            $upload_dir = __DIR__ . '/../uploads/articles/images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $temp_file = $file['tmp_name'];
            $file_name = 'article_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (resizeImage($temp_file, $file_path, 800, 600, 80)) {
                $article_image_path = '/uploads/articles/images/' . $file_name;
            } else {
                throw new Exception("Erreur lors du traitement de l'image descriptive.");
            }
        }

        // Gestion du fichier PDF
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['file'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if ($file_extension !== 'pdf') {
                throw new Exception("Format de fichier non autorisé. Utilisez PDF.");
            }
            
            $upload_dir = __DIR__ . '/../uploads/articles/pdfs/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = 'article_' . uniqid() . '.pdf';
            $file_path = $upload_dir . $file_name;
            
            if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                throw new Exception("Erreur lors du téléchargement du fichier PDF.");
            }
            
            $file_path = '/uploads/articles/pdfs/' . $file_name;
        }

        // Insertion dans la base de données
        $stmt = $pdo->prepare("
            INSERT INTO article_submissions (
                title, author_name, institution, category, abstract,
                citation_title, citation_authors, citation_journal_title,
                citation_volume, citation_issue, citation_firstpage,
                citation_lastpage, citation_publication_date, citation_issn,
                citation_language, citation_keywords, file_path,
                author_photo, article_image, status, submitted_at, user_id
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', NOW(), ?
            )
        ");

        // Utiliser le premier auteur comme auteur principal
        $main_author = $authors[0];
        $main_institution = $main_author['institution'];

        $stmt->execute([
            $title, $main_author['name'], $main_institution, $category, $abstract,
            $citation_title, $citation_authors, $citation_journal_title,
            $citation_volume, $citation_issue, $citation_firstpage,
            $citation_lastpage, $citation_publication_date, $citation_issn,
            $citation_language, $citation_keywords, $file_path,
            $author_photo_path, $article_image_path, $user_id
        ]);

        $_SESSION['success_message'] = "L'article a été publié avec succès.";
        header('Location: /admin/articles');
        exit();

    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        error_log("Erreur de soumission : " . $e->getMessage());
    }
}

// Traitement de la modification d'un article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_article'])) {
    $article_id = (int)$_POST['article_id'];
    $title = trim($_POST['title']);
    $author_name = trim($_POST['author_name']);
    $main_institution = trim($_POST['main_institution']);
    $department = trim($_POST['department']);
    $institution_city = trim($_POST['institution_city']);
    $institution_country = trim($_POST['institution_country']);
    $category = trim($_POST['category']);
    $abstract = trim($_POST['abstract']);
    
    try {
        // Gestion des fichiers
        $author_photo_path = null;
        $article_image_path = null;
        
        // Gestion de la photo de l'auteur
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
            
            $file_name = 'author_' . $article_id . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                throw new Exception("Erreur lors du téléchargement de la photo.");
            }
            
            $author_photo_path = '/uploads/authors/' . $file_name;
        }
        
        // Gestion de l'image descriptive
        if (isset($_FILES['article_image']) && $_FILES['article_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['article_image'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, ['jpg', 'jpeg', 'png'])) {
                throw new Exception("Format d'image non autorisé. Utilisez JPG ou PNG.");
            }
            
            if ($file['size'] > 20 * 1024) { // 20KB
                throw new Exception("L'image est trop volumineuse. Taille maximum : 20KB");
            }
            
            $upload_dir = __DIR__ . '/../uploads/articles/images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = 'article_' . $article_id . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                throw new Exception("Erreur lors du téléchargement de l'image.");
            }
            
            $article_image_path = '/uploads/articles/images/' . $file_name;
        }
        
        // Mise à jour de l'article
        $sql = "UPDATE article_submissions SET 
                title = ?, author_name = ?, main_institution = ?, department = ?, 
                institution_city = ?, institution_country = ?, category = ?, abstract = ?,
                citation_title = ?, citation_authors = ?, citation_journal_title = ?,
                citation_volume = ?, citation_issue = ?, citation_firstpage = ?,
                citation_lastpage = ?, citation_publication_date = ?, citation_issn = ?,
                citation_language = ?, citation_keywords = ?";
        
        $params = [
            $title, $author_name, $main_institution, $department, 
            $institution_city, $institution_country, $category, $abstract,
            $_POST['citation_title'], $_POST['citation_authors'], $_POST['citation_journal_title'],
            $_POST['citation_volume'], $_POST['citation_issue'], $_POST['citation_firstpage'],
            $_POST['citation_lastpage'], $_POST['citation_publication_date'], $_POST['citation_issn'],
            $_POST['citation_language'], $_POST['citation_keywords']
        ];
        
        if ($author_photo_path) {
            $sql .= ", author_photo = ?";
            $params[] = $author_photo_path;
        }
        
        if ($article_image_path) {
            $sql .= ", article_image = ?";
            $params[] = $article_image_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $article_id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['success_message'] = "L'article a été modifié avec succès.";
        $_SESSION['redirect_to'] = 'publish_articles.php';
        
        // Redirection JavaScript
        echo "<script>window.location.href = 'publish_articles.php';</script>";
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        error_log("Erreur de modification : " . $e->getMessage());
    }
}

// Récupérer les articles publiés
try {
    $stmt = $pdo->query("SELECT * FROM article_submissions WHERE status = 'published' ORDER BY submitted_at DESC");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la récupération des articles.";
    error_log("Erreur de récupération : " . $e->getMessage());
    $articles = [];
}
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Publier un article</h1>
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Retour au tableau de bord
        </a>
    </div>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php 
            echo $_SESSION['error_message'];
            unset($_SESSION['error_message']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="/admin/publier-article" enctype="multipart/form-data">
                <!-- Informations de base -->
                <h5 class="card-title mb-3">Informations de base</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label">Titre de l'article</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="col-md-6">
                        <label for="category" class="form-label">Catégorie</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Sélectionnez une catégorie</option>
                            <option value="actualite">Actualité</option>
                            <option value="economie">Économie</option>
                            <option value="politique">Politique</option>
                            <option value="vie_sociale">Vie Sociale</option>
                            <option value="culture">Culture</option>
                            <option value="recension">RECENSION</option>
                            <option value="bnb">Basic Needs Basket (BNB)</option>
                        </select>
                    </div>
                </div>

                <!-- Auteurs -->
                <h5 class="card-title mb-3 mt-4">Auteurs</h5>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Nouveau :</strong> Vous pouvez <a href="/admin/search_articles.php" target="_blank" class="alert-link">rechercher des auteurs existants</a> pour réutiliser leurs informations (photo, institution, etc.)
                </div>
                <div id="authors-container">
                    <div class="author-entry mb-3">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Nom de l'auteur</label>
                                <input type="text" class="form-control" name="authors[0][name]" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Institution</label>
                                <input type="text" class="form-control" name="authors[0][institution]">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="authors[0][email]">
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-outline-primary" id="add-author">
                    <i class="bi bi-plus-circle"></i> Ajouter un auteur
                </button>

                <!-- Localisation -->
                <h5 class="card-title mb-3 mt-4">Localisation</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="institution_city" class="form-label">Ville</label>
                        <select class="form-select" id="institution_city" name="institution_city">
                            <option value="">Sélectionnez une ville</option>
                            <?php foreach ($villes_rdc as $ville): ?>
                                <option value="<?php echo htmlspecialchars($ville); ?>"><?php echo htmlspecialchars($ville); ?></option>
                            <?php endforeach; ?>
                            <option value="autre">Autre ville</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="institution_country" class="form-label">Pays</label>
                        <select class="form-select" id="institution_country" name="institution_country">
                            <option value="">Sélectionnez un pays</option>
                            <?php foreach ($pays as $code => $nom): ?>
                                <option value="<?php echo htmlspecialchars($code); ?>"><?php echo htmlspecialchars($nom); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Résumé -->
                <h5 class="card-title mb-3 mt-4">Résumé</h5>
                <div class="mb-3">
                    <label for="abstract" class="form-label">Résumé de l'article</label>
                    
                    <!-- Éditeur Quill.js -->
                    <div class="editor-container">
                        <!-- Barre d'outils personnalisée -->
                        <div id="toolbar">
                            <select class="ql-header">
                                <option value="1">Titre 1</option>
                                <option value="2">Titre 2</option>
                                <option selected>Paragraphe</option>
                            </select>
                            <button class="ql-bold"></button>
                            <button class="ql-italic"></button>
                            <button class="ql-underline"></button>
                            <button class="ql-link"></button>
                            <button class="ql-list" value="ordered"></button>
                            <button class="ql-list" value="bullet"></button>
                            <button class="ql-align" value=""></button>
                            <button class="ql-align" value="center"></button>
                            <button class="ql-align" value="right"></button>
                            <button class="ql-clean"></button>
                        </div>

                        <!-- Zone d'édition -->
                        <div id="editor">
                            
                        </div>
                    </div>
                    
                    <!-- Champ caché pour stocker le contenu -->
                    <textarea id="abstract" name="abstract" style="display: none;" required></textarea>
                    
                    <div class="form-text">Utilisez l'éditeur pour formater votre résumé (gras, italique, listes, etc.)</div>
                </div>

                <!-- Informations de citation -->
                <h5 class="card-title mb-3 mt-4">Informations de citation</h5>
                <div class="alert alert-info mb-3">
                    <i class="bi bi-info-circle me-2"></i>
                    Les champs de citation seront automatiquement remplis à partir des informations de base de l'article.
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="citation_title" class="form-label">Titre de la citation</label>
                        <input type="text" class="form-control" id="citation_title" name="citation_title" readonly>
                        <div class="form-text">Ce champ est automatiquement rempli avec le titre de l'article</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_authors" class="form-label">Auteurs de la citation</label>
                        <input type="text" class="form-control" id="citation_authors" name="citation_authors" readonly>
                        <div class="form-text">Ce champ est automatiquement rempli avec les noms des auteurs</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_journal_title" class="form-label">Titre du journal</label>
                        <input type="text" class="form-control" id="citation_journal_title" name="citation_journal_title" value="Congo-Afrique" readonly>
                        <div class="form-text">Nom officiel de la revue</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_volume" class="form-label">Volume</label>
                        <input type="text" class="form-control" id="citation_volume" name="citation_volume" placeholder="Ex: 63">
                        <div class="form-text">Numéro du volume de la revue</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_issue" class="form-label">Numéro</label>
                        <input type="text" class="form-control" id="citation_issue" name="citation_issue" placeholder="Ex: 1">
                        <div class="form-text">Numéro du fascicule dans le volume</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_firstpage" class="form-label">Première page</label>
                        <input type="text" class="form-control" id="citation_firstpage" name="citation_firstpage" placeholder="Ex: 5">
                        <div class="form-text">Numéro de la première page de l'article</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_lastpage" class="form-label">Dernière page</label>
                        <input type="text" class="form-control" id="citation_lastpage" name="citation_lastpage" placeholder="Ex: 25">
                        <div class="form-text">Numéro de la dernière page de l'article</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_publication_date" class="form-label">Date de publication</label>
                        <input type="date" class="form-control" id="citation_publication_date" name="citation_publication_date">
                        <div class="form-text">Date de publication de l'article</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_issn" class="form-label">ISSN</label>
                        <input type="text" class="form-control" id="citation_issn" name="citation_issn" value="1819-1010" readonly>
                        <div class="form-text">Numéro ISSN de la revue</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_language" class="form-label">Langue</label>
                        <select class="form-select" id="citation_language" name="citation_language">
                            <option value="fr">Français</option>
                            <option value="en">English</option>
                        </select>
                        <div class="form-text">Langue principale de l'article</div>
                    </div>
                    <div class="col-md-6">
                        <label for="citation_keywords" class="form-label">Mots-clés</label>
                        <input type="text" class="form-control" id="citation_keywords" name="citation_keywords" placeholder="Ex: développement, économie, politique">
                        <div class="form-text">Mots-clés séparés par des virgules</div>
                    </div>
                </div>

                <!-- Fichiers -->
                <h5 class="card-title mb-3 mt-4">Fichiers</h5>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    <strong>Astuce :</strong> Le système recherchera automatiquement si l'auteur possède déjà une photo et vous proposera de la réutiliser.
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="author_photo" class="form-label">Photo de l'auteur</label>
                        <input type="file" class="form-control" id="author_photo" name="author_photo" accept="image/*">
                        <div class="form-text">Si une photo existante est détectée, elle sera utilisée automatiquement.</div>
                        <?php if (!empty($article['author_photo'])): ?>
                            <div class="mt-2">
                                <img src="<?php echo htmlspecialchars($article['author_photo']); ?>" alt="Photo actuelle" style="width:40px;height:40px;object-fit:cover;border-radius:50%;border:1px solid #ccc;">
                                <span class="small text-muted ms-2">Photo actuelle</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label for="article_image" class="form-label">Image descriptive</label>
                        <input type="file" class="form-control" id="article_image" name="article_image" accept="image/*">
                    </div>
                    <div class="col-md-4">
                        <label for="file" class="form-label">Fichier PDF</label>
                        <input type="file" class="form-control" id="file" name="file" accept=".pdf" required>
                    </div>
                </div>

                <div class="form-group">
                    <a href="/admin/articles" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Annuler
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Publier l'article
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php
// Afficher les modals pour chaque article
foreach ($articles as $article) {
    renderEditArticleModal($article);
    renderDeleteArticleModal($article);
}

require_once 'includes/footer.php';
?>

<!-- JavaScript pour la détection et proposition de photos d'auteurs -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sélectionner les champs pour les auteurs (peut être multiple si plusieurs auteurs)
    const authorNameInputs = document.querySelectorAll('input[name="authors[0][name]"], #author_name');
    const authorPhotoInputs = document.querySelectorAll('input[name="author_photo"], input[type="file"][name="author_photo"]');
    
    // Pour chaque champ de nom d'auteur
    authorNameInputs.forEach(function(input, index) {
        // Ajouter un conteneur pour les résultats de recherche après chaque champ de photo
        const resultContainer = document.createElement('div');
        resultContainer.className = 'mt-2 author-photo-results';
        resultContainer.id = 'author-photo-results-' + index;
        resultContainer.style.display = 'none';
        
        // Ajouter le conteneur après le champ de photo
        if (authorPhotoInputs[index]) {
            authorPhotoInputs[index].parentNode.appendChild(resultContainer);
        }
        
        // Ajouter un délai pour éviter trop de requêtes
        let searchTimeout;
        
        // Écouter l'événement input sur le champ de nom d'auteur
        input.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            
            // Définir un délai pour la recherche (500ms après la fin de la saisie)
            searchTimeout = setTimeout(function() {
                const authorName = input.value.trim();
                
                // Ne rechercher que si le nom a au moins 3 caractères
                if (authorName.length >= 3) {
                    searchAuthorPhoto(authorName, index);
                } else {
                    document.getElementById('author-photo-results-' + index).style.display = 'none';
                }
            }, 500);
        });
    });
    
    // Fonction pour rechercher les photos d'auteurs
    function searchAuthorPhoto(authorName, index) {
        fetch('/admin/search_author_photo.php?author_name=' + encodeURIComponent(authorName))
            .then(response => response.json())
            .then(data => {
                const resultContainer = document.getElementById('author-photo-results-' + index);
                
                if (data.success && data.authors && data.authors.length > 0) {
                    // Afficher les résultats
                    resultContainer.innerHTML = '<div class="alert alert-info">' +
                        '<p><i class="bi bi-info-circle me-2"></i>Photos existantes trouvées pour cet auteur:</p>' +
                        '<div class="d-flex flex-wrap gap-3 mt-2 author-photos"></div>' +
                        '</div>';
                    
                    const photosContainer = resultContainer.querySelector('.author-photos');
                    
                    // Afficher les photos des auteurs
                    data.authors.forEach(author => {
                        const photoDiv = document.createElement('div');
                        photoDiv.className = 'text-center';
                        photoDiv.innerHTML = `
                            <div class="position-relative author-photo-item mb-2" style="cursor:pointer;">
                                <img src="${author.author_photo}" alt="${author.author_name}" 
                                     class="img-thumbnail" style="width:60px;height:60px;object-fit:cover;">
                                <div class="position-absolute top-0 end-0">
                                    <span class="badge bg-success rounded-circle">
                                        <i class="bi bi-check"></i>
                                    </span>
                                </div>
                            </div>
                            <span class="small d-block text-truncate" style="max-width:90px;">${author.author_name}</span>
                        `;
                        
                        // Ajouter un événement de clic pour utiliser cette photo
                        photoDiv.querySelector('.author-photo-item').addEventListener('click', function() {
                            useExistingAuthor(author, index);
                        });
                        
                        photosContainer.appendChild(photoDiv);
                    });
                    
                    resultContainer.style.display = 'block';
                } else {
                    resultContainer.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Erreur lors de la recherche:', error);
            });
    }
    
    // Fonction pour utiliser une photo et des informations existantes
    function useExistingAuthor(author, index) {
        // Créer un champ caché pour stocker le chemin de la photo
        let hiddenInput = document.querySelector('input[name="use_existing_photo[' + index + ']"]');
        
        if (!hiddenInput) {
            hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'use_existing_photo[' + index + ']';
            document.querySelector('form').appendChild(hiddenInput);
        }
        
        // Définir la valeur
        hiddenInput.value = author.author_photo;
        
        // Afficher un aperçu de la photo sélectionnée
        const photoPreview = document.createElement('div');
        photoPreview.className = 'selected-author-photo mt-2';
        photoPreview.innerHTML = `
            <div class="alert alert-success">
                <div class="d-flex align-items-center">
                    <img src="${author.author_photo}" alt="${author.author_name}" 
                         class="img-thumbnail me-3" style="width:50px;height:50px;object-fit:cover;">
                    <div>
                        <p class="mb-1"><strong>Photo sélectionnée</strong></p>
                        <button type="button" class="btn btn-sm btn-outline-danger cancel-photo">
                            <i class="bi bi-x-circle"></i> Annuler
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        // Remplacer l'aperçu précédent s'il existe
        const existingPreview = document.querySelector('.selected-author-photo');
        if (existingPreview) {
            existingPreview.remove();
        }
        
        // Ajouter l'aperçu après le champ de photo
        if (authorPhotoInputs[index]) {
            authorPhotoInputs[index].parentNode.appendChild(photoPreview);
            // Désactiver le champ de téléchargement de photo
            authorPhotoInputs[index].disabled = true;
        }
        
        // Masquer les résultats de recherche
        document.getElementById('author-photo-results-' + index).style.display = 'none';
        
        // Ajouter un événement pour annuler la sélection
        photoPreview.querySelector('.cancel-photo').addEventListener('click', function() {
            photoPreview.remove();
            hiddenInput.value = '';
            if (authorPhotoInputs[index]) {
                authorPhotoInputs[index].disabled = false;
            }
        });
        
        // Remplir également les champs d'institution si disponibles
        if (author.institution) {
            const institutionInput = document.querySelector('input[name="institution"], input[name="authors[' + index + '][institution]"]');
            if (institutionInput && !institutionInput.value) {
                institutionInput.value = author.institution;
            }
        }
        
        if (author.department) {
            const departmentInput = document.querySelector('input[name="department"]');
            if (departmentInput && !departmentInput.value) {
                departmentInput.value = author.department;
            }
        }
        
        if (author.institution_city) {
            const cityInput = document.querySelector('input[name="institution_city"]');
            if (cityInput && !cityInput.value) {
                cityInput.value = author.institution_city;
            }
        }
        
        if (author.institution_country) {
            const countryInput = document.querySelector('input[name="institution_country"]');
            if (countryInput && !countryInput.value) {
                countryInput.value = author.institution_country;
            }
        }
    }
});
</script>

<!-- Quill.js CSS et JS -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<!-- Styles personnalisés pour l'éditeur -->
<style>
    .editor-container {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #dee2e6;
        margin-bottom: 10px;
    }

    #editor {
        height: 300px;
        font-family: 'Segoe UI', sans-serif;
    }

    .ql-toolbar.ql-snow {
        border-radius: 6px 6px 0 0;
        border-bottom: 1px solid #dee2e6;
        background-color: #f8f9fa;
    }

    .ql-container.ql-snow {
        border-radius: 0 0 6px 6px;
        border-top: none;
    }

    .ql-editor {
        font-size: 14px;
        line-height: 1.6;
    }

    .ql-editor.ql-blank::before {
        color: #6c757d;
        font-style: italic;
    }
</style>

<script>
// Initialiser Quill.js pour l'éditeur de résumé
const quill = new Quill('#editor', {
    modules: {
        toolbar: '#toolbar'
    },
    theme: 'snow',
    placeholder: 'Rédigez votre résumé ici...'
});

// Fonction pour nettoyer le contenu HTML de Quill
function getCleanHTML() {
    let html = quill.root.innerHTML;
    
    // Supprimer les balises <p> vides
    html = html.replace(/<p[^>]*><\/p>/g, '');
    html = html.replace(/<p[^>]*>&nbsp;<\/p>/g, '');
    
    // Si le contenu n'a qu'un seul paragraphe, on peut supprimer les balises <p>
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = html;
    const paragraphs = tempDiv.querySelectorAll('p');
    
    if (paragraphs.length === 1 && paragraphs[0].innerHTML.trim() === tempDiv.innerHTML.replace(/<\/?p[^>]*>/g, '').trim()) {
        html = paragraphs[0].innerHTML;
    }
    
    return html.trim();
}

// Synchroniser le contenu de Quill avec le textarea caché
quill.on('text-change', function() {
    const abstractTextarea = document.getElementById('abstract');
    abstractTextarea.value = getCleanHTML();
});

// S'assurer que le contenu est synchronisé avant la soumission du formulaire
document.querySelector('form').addEventListener('submit', function() {
    const abstractTextarea = document.getElementById('abstract');
    abstractTextarea.value = getCleanHTML();
});
</script>

</body>
</html> 
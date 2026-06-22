
<?php
ob_start();
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/links.php';

// Traitement de la recherche d'auteurs via AJAX
if (isset($_GET['action']) && $_GET['action'] === 'search_authors') {
    if (!isAdmin()) {
        error_log("Tentative d'accès non autorisé à la recherche d'auteurs");
        http_response_code(403);
        exit(json_encode(['error' => 'Accès non autorisé']));
    }

    $search = trim($_GET['q'] ?? '');
    error_log("Recherche d'auteurs avec le terme: " . $search);

    // Accepter les recherches avec au moins 1 caractère
    if (strlen($search) < 1) {
        error_log("Terme de recherche trop court");
        header('Content-Type: application/json');
        echo json_encode([]);
        exit();
    }

    try {
        error_log("Début de la requête SQL");
        // Rechercher les auteurs dans la table article_submissions
        $stmt = $pdo->prepare("
            SELECT DISTINCT 
                author_name,
                email,
                institution,
                department,
                title,
                author_photo
            FROM article_submissions
            WHERE 
                author_name LIKE ? 
                OR email LIKE ?
                OR institution LIKE ?
                OR department LIKE ?
            ORDER BY 
                CASE 
                    WHEN author_name LIKE ? THEN 1
                    WHEN author_name LIKE ? THEN 2
                    ELSE 3
                END,
                author_name ASC
            LIMIT 10
        ");

        $startPattern = $search . '%';
        $containsPattern = '%' . $search . '%';
        
        error_log("Paramètres de recherche - startPattern: " . $startPattern . ", containsPattern: " . $containsPattern);
        
        $stmt->execute([
            $containsPattern,
            $containsPattern,
            $containsPattern,
            $containsPattern,
            $startPattern,
            $containsPattern
        ]);
        
        $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Nombre d'auteurs trouvés : " . count($authors));
        error_log("Résultat de la recherche d'auteurs : " . print_r($authors, true));

        header('Content-Type: application/json');
        echo json_encode($authors);
        exit();
    } catch (PDOException $e) {
        error_log("Erreur SQL lors de la recherche des auteurs : " . $e->getMessage());
        error_log("Code d'erreur SQL : " . $e->getCode());
        error_log("État SQL : " . print_r($stmt->errorInfo(), true));
        http_response_code(500);
        exit(json_encode(['error' => 'Erreur lors de la recherche des auteurs: ' . $e->getMessage()]));
    }
}

require_once 'includes/header.php';
require_once 'includes/functions.php';
require_once 'includes/modals.php';

// Fonction pour générer un DOI
function generateDOI($year, $volume, $issue, $article_id) {
    return DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article_id}";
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
                title, author_name, email, institution, category, abstract,
                citation_title, citation_authors, citation_journal_title,
                citation_volume, citation_issue, citation_firstpage,
                citation_lastpage, citation_publication_date, citation_issn,
                citation_language, citation_keywords, file_path,
                author_photo, article_image, status, submitted_at, user_id
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', NOW(), ?
            )
        ");

        // Utiliser le premier auteur comme auteur principal
        $main_author = $authors[0];
        $main_institution = $main_author['institution'];

        $stmt->execute([
            $title, 
            $main_author['name'], 
            $main_author['email'],  // Ajout de l'email
            $main_institution, 
            $category, 
            $abstract,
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
            $file_path,
            $author_photo_path, 
            $article_image_path, 
            $user_id
        ]);

        // Récupérer l'ID de l'article inséré et générer le DOI
        $article_id = $pdo->lastInsertId();
        $final_doi = generateDOI(date('Y'), $citation_volume, $citation_issue, $article_id);
        
        // Mettre à jour le DOI dans la base de données
        $update_stmt = $pdo->prepare("UPDATE article_submissions SET doi = ? WHERE id = ?");
        $update_stmt->execute([$final_doi, $article_id]);


        $_SESSION['success_message'] = "L'article a été publié avec succès.";

        // --- AJOUT Crossref ---
        try {
            require_once dirname(__DIR__) . '/soumission-app/CrossrefXMLGenerator.php';
            require_once dirname(__DIR__) . '/soumission-app/includes/crossref_config.php';
            require_once dirname(__DIR__) . '/soumission-app/includes/crossref_deposit.php';

            // CORRECTION : Utiliser author_name directement au lieu de séparer prénom/nom
            // Le CrossrefXMLGenerator attend author_name et gère la séparation automatiquement

            // Préparer les données pour CrossrefXMLGenerator
            $article_crossref = [
                'id' => $article_id,
                'title' => $title,
                'author_name' => $main_author['name'], // ✅ CORRECTION : Utiliser author_name directement
                'author_email' => $main_author['email'],
                'author_affiliation' => '', // Toujours vide pour Crossref
                'author_orcid' => '',
                'keywords' => $citation_keywords,
                'language' => $citation_language,
                'article_type' => 'full_text',
                'license' => '',
                'doi' => $final_doi, // Utiliser le DOI final généré
                'url' => getArticleUrl($article_id),
                'volume' => $citation_volume,
                'issue' => $citation_issue,
                'date_pub' => $citation_publication_date,
                'first_page' => $citation_firstpage,
                'last_page' => $citation_lastpage,
                'institution' => $main_institution // Ajouter l'institution pour l'affiliation
            ];
            
            $generator = new CrossrefXMLGenerator($article_crossref, __DIR__ . '/../soumission-app/crossref_exports/');
            $xmlFile = $generator->generate();

            // Dépôt Crossref
            $crossrefLogin = CROSSREF_LOGIN;
            $crossrefDeposit = new CrossrefDeposit(
                $crossrefLogin,
                CROSSREF_PASSWORD,
                CROSSREF_TEST_MODE
            );
            $crossrefResult = $crossrefDeposit->deposit($xmlFile);
            
            // Affichage du résultat Crossref (succès ou erreur)
            if ($crossrefResult['success']) {
                $_SESSION['success_message'] .= "<br>🎉 DOI soumis à Crossref avec succès.";
            } else {
                $_SESSION['success_message'] .= "<br>⚠️ Article publié, mais dépôt Crossref échoué : " . $crossrefResult['error'];
            }
        } catch (Exception $e) {
            $_SESSION['success_message'] .= "<br>⚠️ Article publié, mais erreur Crossref : " . $e->getMessage();
            error_log("Erreur Crossref dans publish_articles.php : " . $e->getMessage());
        }
        // --- FIN AJOUT Crossref ---

        header('Location: https://congoafrique.cd/admin/articles');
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
                <div id="authors-container">
                    <div class="author-entry mb-3">
                        <div class="row g-3">
                            <div class="col-md-4 position-relative">
                                <label class="form-label">Nom de l'auteur</label>
                                <input type="text" class="form-control" name="authors[0][name]" id="author_search" required>
                                <div id="author_search_results" class="list-group position-absolute w-100 mt-1 shadow-sm rounded-3" style="display: none; z-index: 1000;"></div>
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
                    </div>
                    <div class="col-md-4">
                        <label for="article_image" class="form-label">Image descriptive</label>
                        <input type="file" class="form-control" id="article_image" name="article_image" accept="image/*">
                    </div>
                    <div class="col-md-4">
                        <label for="file" class="form-label">Fichier PDF</label>
                        <input type="file" class="form-control" id="file" name="file" accept=".pdf" required>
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
// Fonction pour la recherche d'auteurs en temps réel
function onTypingSearch(input, resultsDiv, institutionInput, emailInput) {
    let timeoutId;
    
    input.addEventListener('input', function() {
        clearTimeout(timeoutId);
        const searchText = this.value.trim();
        
        if (searchText.length > 0) {
            timeoutId = setTimeout(() => {
                // Afficher un indicateur de chargement
                resultsDiv.innerHTML = '<div class="text-center p-2"><div class="spinner-border spinner-border-sm text-primary" role="status"></div></div>';
                resultsDiv.style.display = 'block';
                
                // Faire la requête AJAX
                const url = `/admin/publier-article?action=search_authors&q=${encodeURIComponent(searchText)}`;
                console.log('URL de recherche:', url);
                
                fetch(url)
                    .then(response => {
                        console.log('Statut de la réponse:', response.status);
                        if (!response.ok) {
                            throw new Error(`Erreur HTTP: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(authors => {
                        console.log('Résultats reçus:', authors);
                        resultsDiv.innerHTML = '';
                        
                        if (authors.error) {
                            throw new Error(authors.error);
                        }
                        
                        if (authors.length > 0) {
                            authors.forEach(author => {
                                const div = document.createElement('div');
                                div.className = 'list-group-item list-group-item-action py-2';
                                div.innerHTML = `
                                    <div class="d-flex align-items-center">
                                        <div class="me-3">
                                            <img src="${author.author_photo || '/assets/images/default-avatar.png'}" 
                                                class="rounded-circle" 
                                                width="32" 
                                                height="32" 
                                                alt="${author.author_name}"
                                                style="object-fit: cover;">
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="fw-medium">${author.author_name}</div>
                                            <small class="text-muted d-block">
                                                ${author.institution || ''}
                                                ${author.department ? ` - ${author.department}` : ''}
                                            </small>
                                            <small class="text-primary">
                                                <i class="bi bi-envelope"></i> ${author.email || 'Email non disponible'}
                                            </small>
                                        </div>
                                    </div>
                                `;
                                
                                // Ajouter l'événement de clic
                                div.addEventListener('click', () => {
                                    // Remplir les champs avec les données de l'auteur
                                    input.value = author.author_name;
                                    institutionInput.value = author.institution || '';
                                    emailInput.value = author.email || '';
                                    
                                    // Ajouter une animation de confirmation
                                    input.classList.add('is-valid');
                                    emailInput.classList.add('is-valid');
                                    institutionInput.classList.add('is-valid');
                                    
                                    // Retirer l'animation après 2 secondes
                                    setTimeout(() => {
                                        input.classList.remove('is-valid');
                                        emailInput.classList.remove('is-valid');
                                        institutionInput.classList.remove('is-valid');
                                    }, 2000);
                                    
                                    // Cacher les résultats
                                    resultsDiv.style.display = 'none';
                                });
                                
                                resultsDiv.appendChild(div);
                            });
                            
                            resultsDiv.style.display = 'block';
                        } else {
                            resultsDiv.innerHTML = '<div class="text-center p-2 text-muted">Aucun auteur trouvé</div>';
                            resultsDiv.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Erreur détaillée:', error);
                        resultsDiv.innerHTML = `<div class="text-center p-2 text-danger">Erreur lors de la recherche: ${error.message}</div>`;
                    });
            }, 300);
        } else {
            resultsDiv.style.display = 'none';
        }
    });
    
    // Fermer les résultats lors du clic en dehors
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const authorsContainer = document.getElementById('authors-container');
    const addAuthorBtn = document.getElementById('add-author');
    let authorCount = 1;

    // Initialiser la recherche pour le premier auteur
    const firstAuthorSearch = document.querySelector('input[name="authors[0][name]"]');
    const firstAuthorResults = document.getElementById('author_search_results');
    const firstAuthorInstitution = document.querySelector('input[name="authors[0][institution]"]');
    const firstAuthorEmail = document.querySelector('input[name="authors[0][email]"]');
    
    // Configurer la recherche pour le premier auteur
    onTypingSearch(firstAuthorSearch, firstAuthorResults, firstAuthorInstitution, firstAuthorEmail);

    // Gestion du bouton "Ajouter un auteur"
    addAuthorBtn.addEventListener('click', function() {
        const newAuthorHtml = `
            <div class="author-entry mb-3">
                <div class="row g-3">
                    <div class="col-md-4 position-relative">
                        <label class="form-label">Nom de l'auteur</label>
                        <input type="text" class="form-control" name="authors[${authorCount}][name]" required>
                        <div class="list-group position-absolute w-100 mt-1 shadow-sm rounded-3" style="display: none; z-index: 1000; background: white;"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Institution</label>
                        <input type="text" class="form-control" name="authors[${authorCount}][institution]">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="authors[${authorCount}][email]">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-danger remove-author">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        authorsContainer.insertAdjacentHTML('beforeend', newAuthorHtml);
        
        // Configurer la recherche pour le nouvel auteur
        const newAuthorEntry = authorsContainer.lastElementChild;
        const newAuthorSearch = newAuthorEntry.querySelector('input[name$="[name]"]');
        const newAuthorResults = newAuthorEntry.querySelector('.list-group');
        const newAuthorInstitution = newAuthorEntry.querySelector('input[name$="[institution]"]');
        const newAuthorEmail = newAuthorEntry.querySelector('input[name$="[email]"]');
        
        onTypingSearch(newAuthorSearch, newAuthorResults, newAuthorInstitution, newAuthorEmail);
        
        authorCount++;
    });

    // Gestion de la suppression d'auteur
    authorsContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-author')) {
            e.target.closest('.author-entry').remove();
        }
    });
});
</script>

<!-- Quill.js CSS et JS -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<!-- Styles personnalisés pour l'éditeur et la recherche d'auteurs -->
<style>
    /* Styles pour la recherche d'auteurs */
    #author_search_results {
        max-height: 300px;
        overflow-y: auto;
        background: white;
        border: 1px solid rgba(0,0,0,.125);
    }
    
    #author_search_results .list-group-item:hover {
        background-color: #f8f9fa;
        cursor: pointer;
    }

    #author_search_results .list-group-item {
        border-left: none;
        border-right: none;
    }

    #author_search_results .list-group-item:first-child {
        border-top: none;
    }

    #author_search_results .list-group-item:last-child {
        border-bottom: none;
    }

    /* Styles pour l'éditeur */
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

<?php 
// Configuration et inclusions
define('BASE_PATH', dirname(dirname(__FILE__)));

// Démarrer la session en premier
session_start();

// Inclure les fichiers nécessaires dans le bon ordre
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';

// Vérification de l'authentification AVANT tout affichage
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit();
}

// Ne pas inclure le header ici - on l'inclura après toutes les redirections possibles

// Générer un token de session s'il n'existe pas
if (!isset($_SESSION['form_token'])) {
    $_SESSION['form_token'] = bin2hex(random_bytes(32));
}

// Définir le titre de la page
$pageTitle = "Soumettre un Article";

// Variables pour le formulaire
$formData = [
    'title' => '',
    'name' => '',
    'title_academic' => '',
    'email' => '',
    'phone' => '',
    'institution' => '',
    'category' => '',
    'abstract' => ''
];

// Repopulation du formulaire en cas d'erreur
if (isset($_SESSION['submission_data'])) {
    $formData = array_merge($formData, $_SESSION['submission_data']);
    unset($_SESSION['submission_data']);
}

// Récupérer le nombre d'articles en attente pour l'utilisateur (optimisé)
$pending_articles_count = 0;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM article_submissions WHERE user_id = ? AND status = 'pending'");
        $stmt->execute([$_SESSION['user_id']]);
        $pending_articles_count = $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération du nombre d'articles en attente : " . $e->getMessage());
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Vérifier le token de session
        if (!isset($_POST['form_token']) || $_POST['form_token'] !== $_SESSION['form_token']) {
            throw new Exception("Token de formulaire invalide");
        }

                // Récupération et nettoyage des données (optimisé)
        $formData['title'] = trim($_POST['title'] ?? '');
        $formData['name'] = trim($_POST['name'] ?? '');
        $formData['title_academic'] = trim($_POST['title_academic'] ?? '');
        $formData['email'] = trim($_POST['email'] ?? '');
        $formData['phone'] = trim($_POST['phone'] ?? '');
        $formData['institution'] = trim($_POST['institution'] ?? '');
        $formData['category'] = trim($_POST['category'] ?? '');
        $formData['abstract'] = trim($_POST['abstract'] ?? '');
        
        // Validation des données (optimisée)
        $errors = [];
        
        // Validation des champs requis avec messages clairs
        if (empty(trim($formData['title']))) {
            $errors[] = "Le titre de l'article est obligatoire";
        }
        
        if (empty(trim($formData['name']))) {
            $errors[] = "Le nom de l'auteur est obligatoire";
        }
        
        if (empty(trim($formData['email']))) {
            $errors[] = "L'adresse email est obligatoire";
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Format d'email invalide";
        }
        
        if (empty(trim($formData['abstract']))) {
            $errors[] = "Le résumé de l'article est obligatoire";
        }
        
        if (empty(trim($formData['category']))) {
            $errors[] = "La catégorie de l'article est obligatoire";
        }
        
        // Vérification rapide des doublons (optimisée pour la performance)
        $duplicate_check = $pdo->prepare("
            SELECT COUNT(*) FROM article_submissions 
            WHERE user_id = ? 
            AND title = ? 
            AND submitted_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $duplicate_check->execute([
            $_SESSION['user_id'],
            $formData['title']
        ]);
        
        if ($duplicate_check->fetchColumn() > 0) {
            $errors[] = "Un article avec le même titre a déjà été soumis récemment. Veuillez modifier le titre ou contacter l'équipe éditoriale pour une révision.";
        }

        // Validation du fichier (optimisée)
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            if (!isset($_FILES['file'])) {
                $errors[] = "Aucun fichier n'a été sélectionné";
            } elseif ($_FILES['file']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['file']['error'] === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = "Le fichier est trop volumineux (maximum 10MB)";
            } elseif ($_FILES['file']['error'] === UPLOAD_ERR_PARTIAL) {
                $errors[] = "Le téléchargement du fichier a été interrompu";
            } else {
                $errors[] = "Erreur lors du téléchargement du fichier";
            }
        } else {
            $fileInfo = pathinfo($_FILES['file']['name']);
            $extension = strtolower($fileInfo['extension']);
            
            if (!in_array($extension, ['doc', 'docx'])) {
                $errors[] = "Le fichier doit être au format .doc ou .docx";
            }
            
            if ($_FILES['file']['size'] > 10 * 1024 * 1024) {
                $errors[] = "Le fichier ne doit pas dépasser 10MB";
            }
        }

        // Traitement de la photo de l'auteur
        $author_photo_path = null;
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

        // Traitement si pas d'erreurs
        if (empty($errors)) {
            $newFileName = uniqid() . '_' . date('Ymd') . '.' . $extension;
            $uploadPath = BASE_PATH . '/uploads/articles/' . $newFileName;
            
            // Création du dossier si nécessaire
            if (!file_exists(BASE_PATH . '/uploads/articles/')) {
                mkdir(BASE_PATH . '/uploads/articles/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadPath)) {
                // Insertion dans la base de données (optimisée)
                $stmt = $pdo->prepare("
                    INSERT INTO article_submissions (
                        user_id, title, author_name, email, institution, category, 
                        abstract, file_path, author_photo, status, submitted_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW()
                    )
                ");
                
                $stmt->execute([
                    $_SESSION['user_id'],
                    $formData['title'],
                    $formData['name'],
                    $formData['email'],
                    $formData['institution'],
                    $formData['category'],
                    $formData['abstract'],
                    $newFileName,
                    $author_photo_path
                ]);

                // Récupérer l'ID de la soumission
                $submissionId = $pdo->lastInsertId();

                // Envoyer l'email de confirmation + notification interne
                try {
                    $autoloadPath = BASE_PATH . '/vendor/autoload.php';
                    if (file_exists($autoloadPath)) {
                        require_once $autoloadPath;
                    } else {
                        error_log("⚠️ Autoload introuvable pour soumettre-article: " . $autoloadPath);
                    }
                    require_once BASE_PATH . '/src/Mailer.php';
                    $mailer = new \App\Mailer();
                } catch (\Throwable $e) {
                    $mailer = null;
                    error_log("❌ Initialisation Mailer impossible: " . $e->getMessage());
                }

                if ($mailer instanceof \App\Mailer) {
                    // 1) Confirmation à l'auteur (non bloquant)
                    try {
                        $emailSent = $mailer->sendSubmissionConfirmation(
                            $formData['email'],
                            $formData['name'],
                            $formData['title'],
                            $submissionId
                        );

                        if ($emailSent) {
                            error_log("✅ Email de confirmation envoyé avec succès à: " . $formData['email']);
                        } else {
                            error_log("⚠️ Échec de l'envoi de l'email de confirmation à: " . $formData['email']);
                        }
                    } catch (\Throwable $e) {
                        error_log("❌ Erreur email confirmation auteur: " . $e->getMessage());
                    }

                    // 2) Notification interne (indépendante du mail auteur)
                    try {
                        // Notification administrative envoyee aux destinataires officiels
                        $internalRecipients = [
                            'congoafrique2@gmail.com' => 'Madame la Secrétaire Gina',
                            'germainkambale@gmail.com' => 'Père Germain Kambale',
                            'nzadialain@gmail.com' => 'Père Alain Nzadi',
                            'isramavu@gmail.com' => 'Monsieur  israel',
                            'luyeyejosue@gmail.com' => 'Monsieur  joseu luyeye',
                        
                        ];
                        $submittedAt = date('d/m/Y H:i');
                        $originalFileName = isset($_FILES['file']['name']) ? basename((string)$_FILES['file']['name']) : $newFileName;
                        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                        $host = $_SERVER['HTTP_HOST'] ?? 'congoafrique.cd';
                        $filePublicPath = '/uploads/articles/' . $newFileName;
                        $fileUrl = $scheme . '://' . $host . $filePublicPath;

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
                                . '<p style="margin:0 0 16px 0;"><strong>Auteur soumissionnaire :</strong> ' . htmlspecialchars($formData['name'], ENT_QUOTES, 'UTF-8') . '</p>'
                                . '<table style="border-collapse:collapse;width:100%;font-size:14px;">'
                                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;width:210px;"><strong>Titre de l\'article</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($formData['title'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
                                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Institution</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($formData['institution'] ?: 'Non specifiee', ENT_QUOTES, 'UTF-8') . '</td></tr>'
                                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Categorie</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($formData['category'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
                                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Email auteur</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
                                . '<tr><td style="border:1px solid #e5e7eb;padding:9px;background:#f8fafc;"><strong>Date de soumission</strong></td><td style="border:1px solid #e5e7eb;padding:9px;">' . $submittedAt . '</td></tr>'
                                . '</table>'
                                . '<h3 style="margin:20px 0 10px 0;font-size:16px;color:#111827;">Resume</h3>'
                                . '<div style="border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;padding:12px;">'
                                . nl2br(htmlspecialchars($formData['abstract'], ENT_QUOTES, 'UTF-8'))
                                . '</div>'
                                . '<h3 style="margin:20px 0 10px 0;font-size:16px;color:#111827;">Document joint</h3>'
                                . '<p style="margin:0 0 14px 0;"><a href="' . htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0b3d2e;color:#ffffff;text-decoration:none;padding:10px 14px;border-radius:6px;">Consulter le document en ligne</a></p>'
                                . '<p style="margin:16px 0 0 0;">Le document est egalement transmis en piece jointe pour traitement administratif.</p>'
                                . '<p style="margin:20px 0 0 0;color:#4b5563;">Cordialement,<br><strong>Assistance technique</strong><br>Revue Congo-Afrique</p>'
                                . '</div>'
                                . '</div>'
                                . '</div>';

                            $adminEmailSent = $mailer->sendEmail(
                                $internalRecipient,
                                $adminSubject,
                                'custom',
                                ['content' => $adminContent],
                                'Rédaction Congo-Afrique',
                                [
                                    [
                                        'path' => $uploadPath,
                                        'name' => $originalFileName
                                    ]
                                ]
                            );

                            if ($adminEmailSent) {
                                $internalSentCount++;
                                error_log("✅ Notification interne envoyée à: " . $internalRecipient . " pour la soumission #" . $submissionId);
                            } else {
                                error_log("⚠️ Échec notification interne à: " . $internalRecipient . " pour la soumission #" . $submissionId);
                            }
                        }

                        if ($internalSentCount === 0) {
                            error_log("❌ Aucune notification interne n'a pu être envoyée pour la soumission #" . $submissionId);
                        } else {
                            error_log("✅ Notification interne soumission #" . $submissionId . " envoyée à " . $internalSentCount . " destinataire(s)");
                        }
                    } catch (\Throwable $e) {
                        error_log("❌ Erreur notification interne soumission: " . $e->getMessage());
                    }
                }

                $_SESSION['success_message'] = "✅ Votre article a été soumis avec succès ! Un email de confirmation vous a été envoyé.";
                $_SESSION['show_dashboard_modal'] = true;
                
                // Régénérer le token de session
                $_SESSION['form_token'] = bin2hex(random_bytes(32));
                
                // Rediriger vers le tableau de bord
                header('Location: /membre/tableau-de-bord');
                exit();
            } else {
                $errors[] = "Erreur lors du téléchargement du fichier";
            }
        }
    } catch (Exception $e) {
        $errors[] = "Une erreur est survenue lors de la soumission de l'article.";
        error_log($e->getMessage());
    }
}

// Inclure le header APRÈS toutes les redirections possibles
require_once BASE_PATH . '/includes/header.php';

// Affichage des messages
if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php 
        echo $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($pending_articles_count > 0): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>
        Vous avez <?php echo $pending_articles_count; ?> article(s) en attente d'évaluation.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<style>
/* Variables de couleurs Congo-Afrique */
:root {
    --ca-primary: #009d3d;
    --ca-primary-light: rgba(0, 157, 61, 0.1);
    --ca-primary-hover: #008534;
}

/* Styles généraux */
.text-ca-primary { color: var(--ca-primary) !important; }
.bg-ca-primary { background-color: var(--ca-primary) !important; }
.border-ca-primary { border-color: var(--ca-primary) !important; }

/* Hero section avec motif de fond */
.hero {
    min-height: 60vh;
    display: flex;
    align-items: center;
    position: relative;
}

.hero-content {
    backdrop-filter: blur(5px);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    z-index: 10;
}

.hero-content:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
}

/* Animation pour l'image */
.animate-tilt {
    transition: transform 0.5s ease;
}

.animate-tilt:hover {
    transform: perspective(1000px) rotateY(2deg) rotateX(1deg);
}

.backdrop-blur {
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
}

/* Divider custom */
.divider-custom {
    width: 100%;
    max-width: 150px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.divider-custom-line {
    width: 100%;
    max-width: 45px;
    height: 2px;
    background-color: #009d3d;
    border-radius: 2px;
}

.divider-custom-icon {
    font-size: 1.5rem;
    margin: 0 12px;
}

/* Progress steps */
.submission-steps {
    display: flex;
    justify-content: space-between;
    margin: 2rem 0 1rem;
    position: relative;
}

.step-item {
    flex: 1;
    text-align: center;
    padding: 1rem;
    position: relative;
    z-index: 1;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--ca-primary-light, rgba(0, 157, 61, 0.1));
    color: var(--ca-primary, #009d3d);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 0.5rem;
    font-weight: bold;
    transition: all 0.3s ease;
}

.step-item.active .step-number {
    background: var(--ca-primary, #009d3d);
    color: white;
}

.step-title {
    font-size: 0.9rem;
    color: #6c757d;
    margin: 0;
}

.step-item.active .step-title {
    color: var(--ca-primary, #009d3d);
    font-weight: bold;
}

/* Animation pour les étapes */
.step-item {
    opacity: 0;
    transform: translateY(20px);
    animation: fadeInUp 0.5s ease forwards;
}

@keyframes fadeInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.step-item:nth-child(1) { animation-delay: 0.2s; }
.step-item:nth-child(2) { animation-delay: 0.4s; }
.step-item:nth-child(3) { animation-delay: 0.6s; }

/* Style pour le défilement fluide */
.smooth-scroll {
    position: relative;
    z-index: 15;
}

html {
    scroll-behavior: smooth;
}

/* Cards design */
.card {
    border: none;
    border-radius: 1rem;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
}

/* Accordion styling */
.accordion-button:not(.collapsed) {
    background-color: var(--ca-primary-light);
    color: var(--ca-primary);
}

.accordion-button:focus {
    border-color: var(--ca-primary);
    box-shadow: 0 0 0 0.25rem var(--ca-primary-light);
}

/* Form styling */
.form-control, .form-select {
    border-radius: 0.75rem;
    padding: 0.75rem 1rem;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: var(--ca-primary);
    box-shadow: 0 0 0 0.25rem var(--ca-primary-light);
}

/* Custom file input */
.file-upload {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.file-upload-label {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border: 2px dashed #dee2e6;
    border-radius: 0.75rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-upload-label:hover {
    border-color: var(--ca-primary);
    background-color: var(--ca-primary-light);
}

/* Alerts customization */
.alert {
    border: none;
    border-radius: 1rem;
    padding: 1rem 1.5rem;
}

.alert-success {
    background-color: #d1e7dd;
    color: #0f5132;
}

.alert-danger {
    background-color: #f8d7da;
    color: #842029;
}

.alert-info {
    background-color: #cff4fc;
    color: #055160;
}

/* Buttons */
.btn {
    padding: 0.75rem 1.5rem;
    border-radius: 0.75rem;
    transition: all 0.3s ease;
    font-weight: 500;
}

.btn-ca-primary {
    background-color: var(--ca-primary);
    border-color: var(--ca-primary);
    color: white;
}

.btn-ca-primary:hover {
    background-color: var(--ca-primary-hover);
    border-color: var(--ca-primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 157, 61, 0.3);
}

/* Animation des icônes */
.bi {
    transition: transform 0.3s ease;
}

.card:hover .bi,
.btn:hover .bi {
    transform: translateY(-2px);
}

/* Liste avec icônes */
.requirements-list li {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.5rem 0;
    transition: all 0.3s ease;
}

.requirements-list li:hover {
    transform: translateX(10px);
    color: var(--ca-primary);
}

.requirements-list .bi {
    font-size: 1.2rem;
    color: var(--ca-primary);
}
</style>

<main>
    <section class="hero py-5 position-relative overflow-hidden mt-5">
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10" style="background-size: cover; z-index: 1;"></div>
        
        <div class="position-absolute rounded-circle bg-success opacity-10" style="width: 300px; height: 300px; top: -100px; right: -100px; z-index: 1;"></div>
        <div class="position-absolute rounded-circle bg-primary opacity-10" style="width: 200px; height: 200px; bottom: -50px; left: -50px; z-index: 1;"></div>
        
        <div class="container position-relative" style="z-index: 5;">
            <div class="row align-items-center">
                <div class="col-lg-7" data-aos="fade-right" data-aos-duration="800">
                    <div class="hero-content p-4 p-md-5 bg-white bg-opacity-75 rounded-4 shadow-sm backdrop-blur">
                        <span class="badge bg-ca-primary px-3 py-2 mb-3">Publication Scientifique</span>
                        <h1 class="display-4 fw-bold mb-3">
                            <span class="text-dark">Soumettre un </span><span class="text-ca-primary">Article</span>
                        </h1>
                        <p class="lead text-muted mb-4">Contribuez à la revue scientifique Congo-Afrique, organe d'expression du Centre d'Études pour l'Action Sociale (CEPAS)</p>
                        
                        <div class="d-flex justify-content-center mt-3 mb-2">
                            <div class="divider-custom">
                                <div class="divider-custom-line"></div>
                                <div class="divider-custom-icon"><i class="bi bi-journal-text text-ca-primary"></i></div>
                                <div class="divider-custom-line"></div>
                            </div>
                        </div>
                        
                        <div class="submission-steps mt-4">
                            <div class="step-item active">
                                <div class="step-number">1</div>
                                <p class="step-title">Préparation</p>
                            </div>
                            <div class="step-item">
                                <div class="step-number">2</div>
                                <p class="step-title">Soumission</p>
                            </div>
                            <div class="step-item">
                                <div class="step-number">3</div>
                                <p class="step-title">Évaluation</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-5 d-none d-lg-block" data-aos="fade-left" data-aos-delay="300">
                    <div class="hero-image-container p-3 rounded-4 border border-2 border-ca-primary border-opacity-25 position-relative animate-tilt">
                        <div class="position-absolute top-0 start-0 w-100 h-100 rounded-4" style="background: radial-gradient(circle at 30% 30%, rgba(0, 157, 61, 0.08) 0%, rgba(255, 255, 255, 0) 70%); z-index: -1;"></div>
                        <img src="../assets/images/soumettre-article.png" class="img-fluid rounded-4 shadow-sm" alt="Soumettre un article" style="max-height: 450px;">
                        <div class="position-absolute border border-2 border-dashed border-ca-primary border-opacity-50 rounded-4 top-0 start-0 w-100 h-100" style="transform: translate(8px, 8px); z-index: -1;"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Guide de soumission -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="card-title h4 mb-4">
                                <i class="bi bi-file-earmark-text me-2 text-ca-primary"></i>
                                Protocole de Rédaction
                            </h2>
                            <div class="accordion" id="guideAccordion">
                                <div class="accordion-item border-0 mb-3">
                                    <h3 class="accordion-header">
                                        <button class="accordion-button rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#format">
                                            <i class="bi bi-list-check me-2"></i>
                                            Exigences rédactionnelles
                                        </button>
                                    </h3>
                                    <div id="format" class="accordion-collapse collapse show" data-bs-parent="#guideAccordion">
                                        <div class="accordion-body">
                                            <ul class="requirements-list list-unstyled">
                                                <li class="mb-3">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <span>Maximum 6000 mots (environ 15 pages)</span>
                                                </li>
                                                <li class="mb-3">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <span>Police Times New Roman, 12pt (texte) et 14pt (titres)</span>
                                                </li>
                                                <li class="mb-3">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <span>Interligne simple (1.0)</span>
                                                </li>
                                                <li class="mb-3">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <span>Notes de bas de page limitées à 3 lignes</span>
                                                </li>
                                                <li class="mb-3">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    <span>Résumé (abstract) de 6 à 8 lignes</span>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Formulaire de soumission -->
                    <div class="card">
                        <div class="card-body">
                            <h2 class="card-title h4 mb-4">
                                <i class="bi bi-send me-2 text-ca-primary"></i>
                                Formulaire de soumission
                            </h2>
                            <form action="" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                                <input type="hidden" name="form_token" value="<?php echo $_SESSION['form_token']; ?>">
                                
                                <div class="mb-4">
                                    <label for="title" class="form-label">Titre de l'article</label>
                                    <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($formData['title']); ?>" required>
                                    <div class="invalid-feedback">Veuillez entrer le titre de l'article</div>
                                </div>

                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Nom et prénom</label>
                                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($formData['name']); ?>" required>
                                        <div class="invalid-feedback">Veuillez entrer votre nom complet</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="title_academic" class="form-label">Titre académique</label>
                                        <input type="text" class="form-control" id="title_academic" name="title_academic" value="<?php echo htmlspecialchars($formData['title_academic']); ?>" required>
                                        <div class="invalid-feedback">Veuillez entrer votre titre académique</div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($formData['email']); ?>" required>
                                        <div class="invalid-feedback">Veuillez entrer une adresse email valide</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Téléphone</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($formData['phone']); ?>" required>
                                        <div class="invalid-feedback">Veuillez entrer votre numéro de téléphone</div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="institution" class="form-label">Institution et adresse</label>
                                    <input type="text" class="form-control" id="institution" name="institution" value="<?php echo htmlspecialchars($formData['institution']); ?>" required>
                                    <div class="invalid-feedback">Veuillez entrer votre institution</div>
                                </div>

                                <div class="mb-4">
                                    <label for="category" class="form-label">Catégorie</label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">Sélectionnez une catégorie</option>
                                        <option value="economie" <?php echo $formData['category'] === 'economie' ? 'selected' : ''; ?>>Économie</option>
                                        <option value="politique" <?php echo $formData['category'] === 'politique' ? 'selected' : ''; ?>>Politique</option>
                                        <option value="droit" <?php echo $formData['category'] === 'droit' ? 'selected' : ''; ?>>Droit</option>
                                        <option value="social" <?php echo $formData['category'] === 'social' ? 'selected' : ''; ?>>Vie Sociale</option>
                                        <option value="culture" <?php echo $formData['category'] === 'culture' ? 'selected' : ''; ?>>Culture</option>
                                        <option value="bnb" <?php echo $formData['category'] === 'bnb' ? 'selected' : ''; ?>>Basic Needs Basket (BNB)</option>
                                    </select>
                                    <div class="invalid-feedback">Veuillez sélectionner une catégorie</div>
                                </div>

                                <div class="mb-4">
                                    <label for="abstract" class="form-label">Résumé (6-8 lignes)</label>
                                    <textarea class="form-control" id="abstract" name="abstract" rows="6" required><?php echo htmlspecialchars($formData['abstract']); ?></textarea>
                                    <div class="invalid-feedback">Veuillez entrer un résumé</div>
                                </div>

                                <div class="mb-4">
                                    <div class="file-upload">
                                        <label for="file" class="file-upload-label">
                                            <i class="bi bi-cloud-arrow-up fs-3 text-ca-primary"></i>
                                            <div>
                                                <strong>Déposez votre fichier ici</strong>
                                                <p class="text-muted mb-0">ou cliquez pour sélectionner</p>
                                                <small class="text-muted">Format accepté: .doc, .docx (Max 10MB)</small>
                                            </div>
                                        </label>
                                        <input type="file" class="form-control d-none" id="file" name="file" accept=".doc,.docx" required>
                                        <div class="invalid-feedback">Veuillez sélectionner un fichier au format .doc ou .docx</div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="author_photo" class="form-label">Photo de l'auteur</label>
                                    <input type="file" class="form-control" id="author_photo" name="author_photo" accept="image/*">
                                    <div class="form-text">Format accepté : JPG, PNG. Taille maximale : 2MB</div>
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-ca-primary">
                                        <i class="bi bi-send me-2"></i>
                                        Soumettre l'article
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Processus de publication -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Processus de publication</h3>
                            <div class="timeline">
                                <div class="timeline-item mb-4 d-flex align-items-start">
                                    <div class="timeline-icon me-3">
                                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle">
                                            <i class="bi bi-file-earmark-text text-primary fs-5"></i>
                                        </div>
                                    </div>
                                    <div class="timeline-content">
                                        <h4 class="h6 mb-1">1. Soumission</h4>
                                        <p class="small text-muted mb-0">Envoi de l'article à la rédaction via le formulaire</p>
                                    </div>
                                </div>

                                <div class="timeline-item mb-4 d-flex align-items-start">
                                    <div class="timeline-icon me-3">
                                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle">
                                            <i class="bi bi-clipboard-check text-primary fs-5"></i>
                                        </div>
                                    </div>
                                    <div class="timeline-content">
                                        <h4 class="h6 mb-1">2. Évaluation initiale</h4>
                                        <p class="small text-muted mb-0">Examen par l'équipe de Rédaction</p>
                                    </div>
                                </div>

                                <div class="timeline-item mb-4 d-flex align-items-start">
                                    <div class="timeline-icon me-3">
                                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle">
                                            <i class="bi bi-search text-primary fs-5"></i>
                                        </div>
                                    </div>
                                    <div class="timeline-content">
                                        <h4 class="h6 mb-1">3. Évaluation scientifique</h4>
                                        <p class="small text-muted mb-0">Examen par le Conseil Scientifique</p>
                                    </div>
                                </div>

                                <div class="timeline-item mb-4 d-flex align-items-start">
                                    <div class="timeline-icon me-3">
                                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle">
                                            <i class="bi bi-pencil-square text-primary fs-5"></i>
                                        </div>
                                    </div>
                                    <div class="timeline-content">
                                        <h4 class="h6 mb-1">4. Révisions éventuelles</h4>
                                        <p class="small text-muted mb-0">Corrections suggérées à l'auteur</p>
                                    </div>
                                </div>

                                <div class="timeline-item d-flex align-items-start">
                                    <div class="timeline-icon me-3">
                                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle">
                                            <i class="bi bi-journal-check text-primary fs-5"></i>
                                        </div>
                                    </div>
                                    <div class="timeline-content">
                                        <h4 class="h6 mb-1">5. Publication</h4>
                                        <p class="small text-muted mb-0">Alignement dans le numéro du mois</p>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 p-3 bg-light rounded">
                                <p class="small text-muted mb-0">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Le processus d'examen peut prendre plus d'un mois. La publication est entièrement gratuite.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Contact -->
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Contact</h3>
                            <p class="mb-3">Pour toute question :</p>
                            <ul class="list-unstyled mb-3">
                                <li><i class="bi bi-envelope me-2"></i><?php echo $site_links['contact_info']['email']; ?></li>
                                <li><i class="bi bi-telephone me-2"></i>Secrétariat : <?php echo $site_links['contact_info']['phone']['secretariat']; ?></li>
                                <li><i class="bi bi-telephone me-2"></i>Marketing : <?php echo $site_links['contact_info']['phone']['marketing']; ?></li>
                                <li><i class="bi bi-geo-alt me-2"></i><?php echo $site_links['contact_info']['address']; ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
// Validation du formulaire
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()

// Gestion du fichier uploadé
document.getElementById('file').addEventListener('change', function(e) {
    const fileName = e.target.files[0]?.name
    if (fileName) {
        const label = document.querySelector('.file-upload-label')
        label.innerHTML = `
            <i class="bi bi-file-earmark-check fs-3 text-ca-primary"></i>
            <div>
                <strong>${fileName}</strong>
                <p class="text-muted mb-0">Fichier sélectionné</p>
            </div>
        `
    }
})

// Animation des étapes
document.querySelectorAll('.step-item').forEach((step, index) => {
    step.style.animationDelay = `${index * 200}ms`
    step.classList.add('fade-in')
})

// Animation pour l'image
const heroImage = document.querySelector('.hero-image-container');
if (heroImage) {
    heroImage.addEventListener('mousemove', function(e) {
        const x = (window.innerWidth / 2 - e.pageX) / 50;
        const y = (window.innerHeight / 2 - e.pageY) / 50;
        
        const img = this.querySelector('img');
        if (img) {
            img.style.transform = `translateX(${x}px) translateY(${y}px)`;
        }
    });
    
    heroImage.addEventListener('mouseleave', function() {
        const img = this.querySelector('img');
        if (img) {
            img.style.transform = 'translateX(0) translateY(0)';
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?> 
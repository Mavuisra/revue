<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ui.php';
require_once __DIR__ . '/../includes/about_team.php';

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isLoggedIn() || !isAdmin()) {
    header('Location: /admin/connexion');
    exit;
}

// Traitement des mises à jour des paramètres
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $submitScope = $_POST['submit_scope'] ?? 'all';

        if ($submitScope === 'all') {
            // Paramètres généraux
            $site_name = trim($_POST['site_name']);
            $site_description = trim($_POST['site_description']);
            $contact_email = trim($_POST['contact_email']);
            $contact_phone = trim($_POST['contact_phone']);
            $address = trim($_POST['address']);
            
            // Paramètres de la revue
            $journal_name = trim($_POST['journal_name']);
            $journal_prefix = trim($_POST['journal_prefix']);
            $journal_issn = trim($_POST['journal_issn']);
            $journal_publisher = trim($_POST['journal_publisher']);
            $journal_city = trim($_POST['journal_city']);
            $journal_country = trim($_POST['journal_country']);
            
            // Paramètres de soumission
            $max_file_size = (int)$_POST['max_file_size'];
            $allowed_file_types = trim($_POST['allowed_file_types']);
            $max_image_width = (int)$_POST['max_image_width'];
            $max_image_height = (int)$_POST['max_image_height'];
            
            // Validation des données
            if (empty($site_name) || empty($site_description) || empty($contact_email)) {
                throw new Exception("Les champs obligatoires ne peuvent pas être vides.");
            }
            
            if (!filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("L'adresse email n'est pas valide.");
            }
            
            // Mise à jour des paramètres dans la base de données
            $stmt = $pdo->prepare("
                UPDATE settings SET 
                    site_name = ?,
                    site_description = ?,
                    contact_email = ?,
                    contact_phone = ?,
                    address = ?,
                    journal_name = ?,
                    journal_prefix = ?,
                    journal_issn = ?,
                    journal_publisher = ?,
                    journal_city = ?,
                    journal_country = ?,
                    max_file_size = ?,
                    allowed_file_types = ?,
                    max_image_width = ?,
                    max_image_height = ?
                WHERE id = 1
            ");
            
            $stmt->execute([
                $site_name,
                $site_description,
                $contact_email,
                $contact_phone,
                $address,
                $journal_name,
                $journal_prefix,
                $journal_issn,
                $journal_publisher,
                $journal_city,
                $journal_country,
                $max_file_size,
                $allowed_file_types,
                $max_image_width,
                $max_image_height
            ]);
        }

        // Mise a jour de l'equipe de la page A propos (nom + role + photo)
        $currentMembers = loadAboutTeamMembers();
        $membersByKey = [];
        foreach ($currentMembers as $member) {
            $membersByKey[$member['key']] = $member;
        }

        $uploadDirFs = dirname(__DIR__) . '/uploads/team/';
        if (!is_dir($uploadDirFs)) {
            mkdir($uploadDirFs, 0777, true);
        }

        foreach ($currentMembers as $member) {
            $key = $member['key'];
            $updated = $member;

            $nameField = 'team_name_' . $key;
            $roleField = 'team_role_' . $key;
            $photoInput = 'team_photo_' . $key;
            $existingField = 'team_existing_photo_' . $key;

            $updated['name'] = trim($_POST[$nameField] ?? $member['name']);
            $updated['role'] = trim($_POST[$roleField] ?? $member['role']);

            if ($updated['name'] === '') {
                $updated['name'] = $member['name'];
            }
            if ($updated['role'] === '') {
                $updated['role'] = $member['role'];
            }

            $updated['alt'] = $updated['name'];
            $updated['photo'] = trim($_POST[$existingField] ?? $member['photo']);

            if (isset($_FILES[$photoInput]) && ($_FILES[$photoInput]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmpPath = $_FILES[$photoInput]['tmp_name'];
                $originalName = $_FILES[$photoInput]['name'] ?? '';
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new Exception("Format photo invalide pour " . $updated['name'] . ". Formats autorises: jpg, jpeg, png, webp.");
                }

                $newFilename = $key . '_' . time() . '.' . $ext;
                $destFs = $uploadDirFs . $newFilename;

                if (!move_uploaded_file($tmpPath, $destFs)) {
                    throw new Exception("Impossible d'enregistrer la photo pour " . $updated['name'] . ".");
                }

                $updated['photo'] = '/uploads/team/' . $newFilename;
            }

            $membersByKey[$key] = $updated;
        }

        $finalMembers = [];
        foreach ($currentMembers as $member) {
            $finalMembers[] = $membersByKey[$member['key']];
        }

        if (!saveAboutTeamMembers($finalMembers)) {
            throw new Exception("Impossible de sauvegarder les profils de la page A propos.");
        }
        
        if ($submitScope === 'team') {
            $_SESSION['success'] = "Les profils de l'equipe ont ete mis a jour avec succes.";
        } else {
            $_SESSION['success'] = "Les paramètres et les profils de l'equipe ont ete mis a jour avec succes.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

// Récupération des paramètres actuels
try {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Erreur lors de la récupération des paramètres.";
    $settings = [];
}

$aboutTeamMembers = loadAboutTeamMembers();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Administration Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a237e;
            --secondary-color: #283593;
            --accent-color: #3f51b5;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --light-bg: #f8f9fa;
            --card-shadow: 0 4px 20px rgba(0,0,0,0.08);
            --border-radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .settings-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            margin: 2rem auto;
            overflow: hidden;
        }

        .settings-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .settings-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.05)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.08)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }

        .settings-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
            position: relative;
            z-index: 2;
        }

        .settings-header p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 0;
            position: relative;
            z-index: 2;
        }

        .settings-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .settings-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            opacity: 0;
            transition: var(--transition);
        }

        .settings-section:hover::before {
            opacity: 1;
        }

        .settings-section:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .settings-section h3 {
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e3f2fd;
            font-weight: 600;
            display: flex;
            align-items: center;
            font-size: 1.4rem;
        }

        .settings-section h3 i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
            color: var(--accent-color);
        }

        .form-label {
            font-weight: 600;
            color: #37474f;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }

        .form-label i {
            margin-right: 0.5rem;
            color: var(--accent-color);
            font-size: 0.9rem;
        }

        .required::after {
            content: "*";
            color: var(--danger-color);
            margin-left: 4px;
            font-weight: bold;
        }

        .form-control, .form-select, textarea {
            border: 2px solid #e3f2fd;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: var(--transition);
            background: #fafafa;
        }

        .form-control:focus, .form-select:focus, textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(63, 81, 181, 0.15);
            background: white;
            transform: translateY(-1px);
        }

        .input-group-text {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 8px 0 0 8px;
        }

        .btn-save {
            background: linear-gradient(135deg, var(--success-color) 0%, #66bb6a 100%);
            border: none;
            border-radius: 50px;
            padding: 1rem 2rem;
            font-weight: 600;
            font-size: 1.1rem;
            color: white;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
            color: white;
        }

        .btn-save i {
            margin-right: 0.5rem;
            font-size: 1.1rem;
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: currentColor;
        }

        .alert-success {
            background: linear-gradient(135deg, #e8f5e8, #f1f8e9);
            color: #2e7d32;
        }

        .alert-danger {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            color: #c62828;
        }

        .card-info {
            background: linear-gradient(135deg, #e3f2fd, #f3e5f5);
            border: none;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }

        .card-info .card-body {
            padding: 1.5rem;
        }

        .text-muted {
            color: #78909c !important;
        }

        .section-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.2rem;
        }

        .section-general .section-icon {
            background: linear-gradient(135deg, #2196f3, #21cbf3);
            color: white;
        }

        .section-journal .section-icon {
            background: linear-gradient(135deg, #ff9800, #ffb74d);
            color: white;
        }

        .section-upload .section-icon {
            background: linear-gradient(135deg, #4caf50, #81c784);
            color: white;
        }

        /* Animation d'entrée */
        .settings-section {
            animation: slideInUp 0.6s ease-out forwards;
            opacity: 0;
            transform: translateY(30px);
        }

        .settings-section:nth-child(1) { animation-delay: 0.1s; }
        .settings-section:nth-child(2) { animation-delay: 0.2s; }
        .settings-section:nth-child(3) { animation-delay: 0.3s; }

        @keyframes slideInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .settings-header h1 {
                font-size: 2rem;
            }

            .settings-section {
                padding: 1.5rem;
            }

            .btn-save {
                width: 100%;
                margin-top: 1rem;
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--primary-color));
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid px-4 py-4">
        <div class="settings-container">
            <div class="settings-header">
                <h1><i class="fas fa-cogs me-3"></i>Paramètres du Site</h1>
                <p>Configuration générale de Congo-Afrique</p>
            </div>

            <div class="container-fluid px-4 py-4">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/admin/parametres" id="settingsForm" enctype="multipart/form-data">
                    <!-- Paramètres généraux -->
                    <div class="settings-section section-general">
                        <h3><i class="fas fa-cog"></i>Paramètres généraux</h3>
                        <div class="card-info mb-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="section-icon">
                                        <i class="fas fa-info-circle"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Informations de base du site</h6>
                                        <p class="text-muted mb-0 small">Ces paramètres définissent l'identité et les coordonnées de votre revue scientifique.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-globe"></i>Nom du site
                                </label>
                                <input type="text" class="form-control" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'Congo-Afrique'); ?>" required>
                                <small class="text-muted">Le nom principal de votre plateforme</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-file-alt"></i>Description du site
                                </label>
                                <input type="text" class="form-control" name="site_description" value="<?php echo htmlspecialchars($settings['site_description'] ?? 'Revue scientifique panafricaine'); ?>" required>
                                <small class="text-muted">Une brève description de votre revue</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-envelope"></i>Email de contact
                                </label>
                                <input type="email" class="form-control" name="contact_email" value="<?php echo htmlspecialchars($settings['contact_email'] ?? 'contact@congoafrique.cd'); ?>" required>
                                <small class="text-muted">Adresse email pour les communications officielles</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label">
                                    <i class="fas fa-phone"></i>Téléphone de contact
                                </label>
                                <input type="tel" class="form-control" name="contact_phone" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? '+243 XXX XXX XXX'); ?>" placeholder="+243 XXX XXX XXX">
                                <small class="text-muted">Numéro de téléphone pour joindre l'équipe</small>
                            </div>
                            <div class="col-12 mb-4">
                                <label class="form-label">
                                    <i class="fas fa-map-marker-alt"></i>Adresse
                                </label>
                                <textarea class="form-control" name="address" rows="3" placeholder="Adresse complète de l'institution"><?php echo htmlspecialchars($settings['address'] ?? 'Kinshasa, République Démocratique du Congo'); ?></textarea>
                                <small class="text-muted">Adresse physique de l'éditeur ou de l'institution</small>
                            </div>
                        </div>
                    </div>

                    <!-- Paramètres de la revue -->
                    <div class="settings-section section-journal">
                        <h3><i class="fas fa-book"></i>Paramètres de la revue</h3>
                        <div class="card-info mb-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="section-icon">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Informations académiques</h6>
                                        <p class="text-muted mb-0 small">Configuration des métadonnées de la revue pour l'identification internationale et l'indexation.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-newspaper"></i>Nom de la revue
                                </label>
                                <input type="text" class="form-control" name="journal_name" value="<?php echo htmlspecialchars($settings['journal_name'] ?? 'Congo-Afrique : Revue Scientifique Panafricaine'); ?>" required>
                                <small class="text-muted">Nom complet officiel de la revue</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-hashtag"></i>Préfixe DOI
                                </label>
                                <input type="text" class="form-control" name="journal_prefix" value="<?php echo htmlspecialchars($settings['journal_prefix'] ?? '10.5281/zenodo.1234567'); ?>" required>
                                <small class="text-muted">Préfixe DOI pour l'identification unique des articles</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-barcode"></i>ISSN
                                </label>
                                <input type="text" class="form-control" name="journal_issn" value="<?php echo htmlspecialchars($settings['journal_issn'] ?? '1234-5678'); ?>" required placeholder="XXXX-XXXX">
                                <small class="text-muted">Numéro ISSN officiel de la revue</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-building"></i>Éditeur
                                </label>
                                <input type="text" class="form-control" name="journal_publisher" value="<?php echo htmlspecialchars($settings['journal_publisher'] ?? 'Université de Kinshasa'); ?>" required>
                                <small class="text-muted">Institution éditrice de la revue</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-city"></i>Ville
                                </label>
                                <input type="text" class="form-control" name="journal_city" value="<?php echo htmlspecialchars($settings['journal_city'] ?? 'Kinshasa'); ?>" required>
                                <small class="text-muted">Ville du siège de l'éditeur</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-flag"></i>Pays
                                </label>
                                <input type="text" class="form-control" name="journal_country" value="<?php echo htmlspecialchars($settings['journal_country'] ?? 'République Démocratique du Congo'); ?>" required>
                                <small class="text-muted">Pays d'origine de la revue</small>
                            </div>
                        </div>
                    </div>

                    <!-- Paramètres de soumission -->
                    <div class="settings-section section-upload">
                        <h3><i class="fas fa-upload"></i>Paramètres de soumission</h3>
                        <div class="card-info mb-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="section-icon">
                                        <i class="fas fa-file-upload"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Contrôles de fichiers</h6>
                                        <p class="text-muted mb-0 small">Définissez les limites et formats acceptés pour les soumissions d'articles et d'images.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-weight"></i>Taille maximale des fichiers (MB)
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="max_file_size" value="<?php echo htmlspecialchars($settings['max_file_size'] ?? 10); ?>" required min="1" max="100">
                                    <span class="input-group-text">MB</span>
                                </div>
                                <small class="text-muted">Taille maximale autorisée pour les manuscrits PDF</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-file-alt"></i>Types de fichiers autorisés
                                </label>
                                <input type="text" class="form-control" name="allowed_file_types" value="<?php echo htmlspecialchars($settings['allowed_file_types'] ?? 'pdf,doc,docx'); ?>" required>
                                <small class="text-muted">Extensions séparées par des virgules (ex: pdf,doc,docx)</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-expand-arrows-alt"></i>Largeur maximale des images (px)
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="max_image_width" value="<?php echo htmlspecialchars($settings['max_image_width'] ?? 1920); ?>" required min="100" max="5000">
                                    <span class="input-group-text">px</span>
                                </div>
                                <small class="text-muted">Largeur maximale pour les images des articles</small>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label required">
                                    <i class="fas fa-arrows-alt-v"></i>Hauteur maximale des images (px)
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="max_image_height" value="<?php echo htmlspecialchars($settings['max_image_height'] ?? 1080); ?>" required min="100" max="5000">
                                    <span class="input-group-text">px</span>
                                </div>
                                <small class="text-muted">Hauteur maximale pour les images des articles</small>
                            </div>
                        </div>
                    </div>

                    <div class="settings-section section-upload">
                        <h3><i class="fas fa-users"></i>Equipe - page A propos</h3>
                        <div class="card-info mb-4">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="section-icon">
                                        <i class="fas fa-image"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Photos et noms affiches sur la page A propos</h6>
                                        <p class="text-muted mb-0 small">Modifiez les noms, les roles et remplacez les photos des personnes depuis cette section.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <?php foreach ($aboutTeamMembers as $member): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="border rounded-3 p-3 h-100">
                                        <div class="d-flex align-items-center mb-3">
                                            <img src="<?php echo htmlspecialchars($member['photo']); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:50%;border:2px solid #e5e7eb;" class="me-3 js-team-preview" id="preview_<?php echo htmlspecialchars($member['key']); ?>">
                                            <div>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($member['name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($member['role']); ?></small>
                                            </div>
                                        </div>

                                        <input type="hidden" name="team_existing_photo_<?php echo htmlspecialchars($member['key']); ?>" value="<?php echo htmlspecialchars($member['photo']); ?>">

                                        <div class="mb-3">
                                            <label class="form-label"><i class="fas fa-user"></i>Nom</label>
                                            <input type="text" class="form-control" name="team_name_<?php echo htmlspecialchars($member['key']); ?>" value="<?php echo htmlspecialchars($member['name']); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label"><i class="fas fa-briefcase"></i>Role</label>
                                            <input type="text" class="form-control" name="team_role_<?php echo htmlspecialchars($member['key']); ?>" value="<?php echo htmlspecialchars($member['role']); ?>" required>
                                        </div>

                                        <div>
                                            <label class="form-label"><i class="fas fa-camera"></i>Nouvelle photo</label>
                                            <input type="file" class="form-control js-team-photo-input" data-preview-id="preview_<?php echo htmlspecialchars($member['key']); ?>" name="team_photo_<?php echo htmlspecialchars($member['key']); ?>" accept=".jpg,.jpeg,.png,.webp">
                                            <small class="text-muted">Laissez vide pour garder la photo actuelle.</small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="submit" class="btn btn-outline-primary" name="submit_scope" value="team" formnovalidate>
                                <i class="fas fa-user-check me-2"></i>Enregistrer l'equipe uniquement
                            </button>
                        </div>
                    </div>

                    <!-- Section Actions -->
                    <div class="settings-section">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="mb-3 mb-md-0">
                                <h5 class="mb-1 text-muted">Actions de configuration</h5>
                                <small class="text-muted">Enregistrez vos modifications pour appliquer les nouveaux paramètres</small>
                            </div>
                            <button type="submit" class="btn btn-save" name="submit_scope" value="all">
                                <i class="fas fa-save"></i>Enregistrer les modifications
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validation côté client améliorée
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const submitter = e.submitter;
            const isTeamOnlySubmit = submitter && submitter.name === 'submit_scope' && submitter.value === 'team';
            if (isTeamOnlySubmit) {
                return;
            }

            const requiredFields = document.querySelectorAll('input[required], textarea[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                    field.classList.add('is-valid');
                }
            });

            // Validation email
            const emailField = document.querySelector('input[name="contact_email"]');
            if (emailField && emailField.value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailField.value)) {
                    emailField.classList.add('is-invalid');
                    isValid = false;
                }
            }

            // Validation ISSN
            const issnField = document.querySelector('input[name="journal_issn"]');
            if (issnField && issnField.value) {
                const issnRegex = /^\d{4}-\d{4}$/;
                if (!issnRegex.test(issnField.value)) {
                    issnField.classList.add('is-invalid');
                    isValid = false;
                }
            }

            if (!isValid) {
                e.preventDefault();
                // Afficher un message d'erreur
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-danger alert-dismissible fade show mb-4';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Veuillez corriger les erreurs dans le formulaire avant de soumettre.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                `;

                const form = document.getElementById('settingsForm');
                form.parentNode.insertBefore(alertDiv, form);

                // Scroll vers la première erreur
                const firstError = document.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
            }
        });

        // Effets visuels pour les champs
        document.querySelectorAll('.form-control').forEach(field => {
            field.addEventListener('focus', function() {
                this.parentElement.classList.add('field-focused');
            });

            field.addEventListener('blur', function() {
                this.parentElement.classList.remove('field-focused');
            });

            field.addEventListener('input', function() {
                if (this.classList.contains('is-invalid') && this.value.trim()) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
        });

        // Animation des sections au scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.transform = 'translateY(0)';
                    entry.target.style.opacity = '1';
                }
            });
        }, observerOptions);

        // Observer toutes les sections
        document.querySelectorAll('.settings-section').forEach(section => {
            observer.observe(section);
        });

        // Tooltip pour les champs d'aide
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Preview instantane des photos de l'equipe (avant enregistrement)
        document.querySelectorAll('.js-team-photo-input').forEach(input => {
            input.addEventListener('change', function () {
                const previewId = this.getAttribute('data-preview-id');
                const preview = previewId ? document.getElementById(previewId) : null;
                const file = this.files && this.files[0] ? this.files[0] : null;

                if (!preview || !file) return;

                const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format image non supporte. Utilisez JPG, PNG ou WEBP.');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target && e.target.result ? e.target.result : preview.src;
                };
                reader.readAsDataURL(file);
            });
        });

        // Confirmation avant soumission
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const submitter = e.submitter;
            const targetBtn = submitter && submitter.tagName === 'BUTTON' ? submitter : submitBtn;
            if (!targetBtn) return;
            const originalText = targetBtn.innerHTML;

            targetBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Enregistrement...';
            targetBtn.disabled = true;

            // Réactiver le bouton après 10 secondes (au cas où)
            setTimeout(() => {
                targetBtn.innerHTML = originalText;
                targetBtn.disabled = false;
            }, 10000);
        });
    </script>
</body>
</html> 
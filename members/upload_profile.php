<?php
// Démarrer la session et faire les vérifications au tout début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/functions.php';

// Définir le chemin de base
$base_path = '../';

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception("Utilisateur non trouvé");
    }
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des données utilisateur : " . $e->getMessage());
    header('Location: /membre/profil?error=1');
    exit;
} catch(Exception $e) {
    error_log("Erreur : " . $e->getMessage());
    header('Location: /membre/profil?error=2');
    exit;
}

// Traitement de l'upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    $file = $_FILES['profile_image'];
    $errors = [];

    // Vérifier s'il y a eu une erreur lors de l'upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Une erreur est survenue lors de l'upload du fichier.";
    } else {
        // Vérifier le type de fichier
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "Le fichier doit être une image (JPG, PNG ou GIF).";
        }

        // Vérifier la taille du fichier (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = "L'image ne doit pas dépasser 5MB.";
        }

        // Si aucune erreur, procéder à l'upload
        if (empty($errors)) {
            try {
                // Créer le dossier d'upload s'il n'existe pas
                $upload_dir = $base_path . 'uploads/profiles/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                // Générer un nom de fichier unique
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid('profile_') . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;

                // Vérifier si GD est disponible
                if (extension_loaded('gd')) {
                    try {
                        // Redimensionner l'image avec GD
                        $source_image = imagecreatefromstring(file_get_contents($file['tmp_name']));
                        $width = imagesx($source_image);
                        $height = imagesy($source_image);
                        
                        // Calculer les nouvelles dimensions (carré de 150x150)
                        $new_size = 150;
                        $new_image = imagecreatetruecolor($new_size, $new_size);
                        
                        // Préserver la transparence pour les PNG
                        if ($file_extension === 'png') {
                            imagealphablending($new_image, false);
                            imagesavealpha($new_image, true);
                            $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
                            imagefilledrectangle($new_image, 0, 0, $new_size, $new_size, $transparent);
                        }
                        
                        // Calculer les dimensions pour le redimensionnement proportionnel
                        $ratio = min($new_size / $width, $new_size / $height);
                        $new_width = $width * $ratio;
                        $new_height = $height * $ratio;
                        
                        // Calculer les coordonnées pour centrer l'image
                        $x = ($new_size - $new_width) / 2;
                        $y = ($new_size - $new_height) / 2;
                        
                        // Redimensionner l'image
                        imagecopyresampled(
                            $new_image,
                            $source_image,
                            $x, $y, 0, 0,
                            $new_width,
                            $new_height,
                            $width,
                            $height
                        );
                        
                        // Sauvegarder l'image redimensionnée avec compression maximale
                        if ($file_extension === 'png') {
                            imagepng($new_image, $upload_path, 9);
                        } else {
                            // Pour JPEG, on utilise une qualité de 60 pour réduire la taille
                            imagejpeg($new_image, $upload_path, 60);
                        }
                        
                        // Libérer la mémoire
                        imagedestroy($source_image);
                        imagedestroy($new_image);
                    } catch(Exception $e) {
                        error_log("Erreur lors du redimensionnement de l'image : " . $e->getMessage());
                        // En cas d'erreur avec GD, utiliser l'image originale
                        move_uploaded_file($file['tmp_name'], $upload_path);
                    }
                } else {
                    // Si GD n'est pas disponible, utiliser l'image originale
                    move_uploaded_file($file['tmp_name'], $upload_path);
                }

                // Supprimer l'ancienne image si elle existe
                if (!empty($user['profile_image'])) {
                    $old_image_path = $upload_dir . $user['profile_image'];
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }

                // Mettre à jour la base de données
                $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->execute([$new_filename, $_SESSION['user_id']]);

                // Rediriger vers la page de profil avec un message de succès
                header('Location: /membre/profil?success=2');
                exit;
            } catch(Exception $e) {
                error_log("Erreur lors de l'upload de l'image : " . $e->getMessage());
                $errors[] = "Une erreur est survenue lors de l'upload de l'image.";
            }
        }
    }
}

// Définir le titre de la page
$pageTitle = "Changer la photo de profil";

// Inclure le header APRÈS tout traitement PHP qui pourrait nécessiter des redirections
require_once '../includes/header.php';
?>

<!-- Section Hero -->
<section class="hero py-5 position-relative overflow-hidden" style="background-color: #009c3d; min-height: 50vh;">
    <!-- Patron d'arrière-plan -->
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('<?php echo $base_path; ?>assets/images/pattern-dot.png'); opacity: 0.1;"></div>
    
    <!-- Cercles décoratifs -->
    <div class="position-absolute top-0 start-0 translate-middle-y" data-aos="fade-right">
        <div class="rounded-circle animate-pulse" style="width: 300px; height: 300px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(4px);"></div>
    </div>
    <div class="position-absolute bottom-0 end-0 translate-middle-y" data-aos="fade-left">
        <div class="rounded-circle animate-float" style="width: 250px; height: 250px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(3px);"></div>
    </div>

    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right">
                <div class="hero-content p-4">
                    <div class="mb-2 d-inline-block px-3 py-1 rounded-pill" style="background-color: rgba(191, 229, 187, 0.1); color: #bfe5bb; font-weight: 500;">
                        <i class="bi bi-image me-2"></i>Photo de profil
                    </div>
                    <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Changer votre photo</h1>
                    <p class="lead mb-4" style="color: #bfe5bb;">Personnalisez votre profil avec une photo qui vous représente. Une bonne photo de profil permet aux autres membres de vous reconnaître plus facilement.</p>
                    <div class="d-flex gap-4">
                        <a href="/membre/profil" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i> Retour au profil
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left">
                <div class="hero-image text-center position-relative p-4">
                    <!-- Fond radial -->
                    <div class="position-absolute top-50 start-50 translate-middle" style="width: 85%; height: 85%; background: radial-gradient(circle, rgba(191, 229, 187, 0.1) 0%, rgba(255,255,255,0) 70%); z-index: -1;"></div>
                    
                    <!-- Image avec bordure en pointillés -->
                    <div class="position-relative img-container overflow-hidden" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                        <div class="position-absolute top-0 start-0 w-100 h-100" style="border: 2px dashed rgba(191, 229, 187, 0.3); border-radius: 20px; transform: translate(10px, 10px);"></div>
                        <img src="<?php echo $base_path; ?>assets/images/edit-profile.png" alt="Changer la photo de profil" class="img-fluid" style="max-width: 300px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                    </div>
                    
                    <!-- Badges flottants -->
                    <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-camera-fill text-primary"></i>
                    </div>
                    <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); animation-delay: 0.5s;">
                        <i class="bi bi-person-circle text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="upload-profile-page py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8" data-aos="fade-up">
                <div class="card border-0 shadow-sm upload-profile">
                    <div class="card-body p-4">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <div class="text-center mb-4">
                            <div class="profile-image-container mb-3">
                                <?php if (!empty($user['profile_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($base_path . 'uploads/profiles/' . $user['profile_image']); ?>" 
                                         alt="Photo de profil" class="profile-image-preview">
                                <?php else: ?>
                                    <i class="bi bi-person-circle profile-image-placeholder"></i>
                                <?php endif; ?>
                            </div>
                            <h4 class="mb-3">Votre photo actuelle</h4>
                            <p class="text-muted mb-4">Formats acceptés : JPG, PNG, GIF (max 5MB)</p>
                        </div>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-4">
                                <label for="profile_image" class="form-label">Choisir une nouvelle photo</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-image"></i>
                                    </span>
                                    <input type="file" class="form-control" id="profile_image" name="profile_image" 
                                           accept="image/jpeg,image/png,image/gif" required>
                                </div>
                                <div class="form-text">L'image sera redimensionnée en carré (150x150px)</div>
                            </div>

                            <div class="d-flex gap-3 mt-4">
                                <a href="/membre/profil" class="btn btn-outline-primary">
                                    <i class="bi bi-arrow-left me-2"></i> Retour au profil
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-upload me-2"></i> Uploader la photo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.animate-pulse {
    animation: pulse 3s infinite;
}

.animate-float {
    animation: float 4s ease-in-out infinite;
}

.delay-1 {
    animation-delay: 1s;
}

@keyframes pulse {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
    100% {
        transform: scale(1);
    }
}

@keyframes float {
    0% {
        transform: translateY(0px);
    }
    50% {
        transform: translateY(-10px);
    }
    100% {
        transform: translateY(0px);
    }
}

.hero-image img {
    transition: transform 0.3s ease-out;
}

.hero-image:hover img {
    transform: scale(1.05);
}

.card {
    transition: transform 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
}

.btn-primary {
    background-color: #009c3d;
    border-color: #009c3d;
}

.btn-primary:hover {
    background-color: #008733;
    border-color: #008733;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 156, 61, 0.3);
    transition: all 0.3s ease;
}

.hero .btn-outline-light {
    border-color: #bfe5bb;
    color: #bfe5bb;
}

.hero .btn-outline-light:hover {
    background: #bfe5bb;
    color: #009c3d;
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0, 156, 61, 0.2);
}

.btn-outline-primary {
    border-color: #009c3d;
    color: #009c3d;
}

.btn-outline-primary:hover {
    background-color: #009c3d;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 156, 61, 0.2);
    transition: all 0.3s ease;
}

.profile-image-container {
    width: 150px;
    height: 150px;
    margin: 0 auto;
    border-radius: 50%;
    overflow: hidden;
    background-color: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid #bfe5bb;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.profile-image-preview {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.profile-image-placeholder {
    font-size: 80px;
    color: #009c3d;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des animations AOS
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            offset: 100,
            once: true,
            easing: 'ease-in-out'
        });
    }
    
    // Animation de l'image au survol et au mouvement de la souris
    const heroImage = document.getElementById('hero-image');
    const heroContainer = heroImage?.closest('.hero-image');
    
    if (heroContainer && heroImage) {
        heroContainer.addEventListener('mousemove', function(e) {
            const rect = heroContainer.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            // Calculer le pourcentage de position de la souris
            const xPercent = (x / rect.width - 0.5) * 20;
            const yPercent = (y / rect.height - 0.5) * 20;
            
            // Appliquer la transformation 3D
            heroImage.style.transform = `perspective(1000px) rotateY(${xPercent}deg) rotateX(${-yPercent}deg) scale3d(1.05, 1.05, 1.05)`;
        });
        
        heroContainer.addEventListener('mouseleave', function() {
            // Réinitialiser la transformation
            heroImage.style.transform = 'perspective(1000px) rotateY(0) rotateX(0) scale3d(1, 1, 1)';
        });
    }
    
    // Prévisualisation de l'image sélectionnée
    const profileImageInput = document.getElementById('profile_image');
    const profileImagePreview = document.querySelector('.profile-image-preview');
    const profileImagePlaceholder = document.querySelector('.profile-image-placeholder');
    
    if (profileImageInput && (profileImagePreview || profileImagePlaceholder)) {
        profileImageInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    if (profileImagePreview) {
                        profileImagePreview.src = e.target.result;
                    } else if (profileImagePlaceholder) {
                        // Remplacer le placeholder par une image
                        const container = profileImagePlaceholder.parentElement;
                        profileImagePlaceholder.remove();
                        
                        const newImg = document.createElement('img');
                        newImg.src = e.target.result;
                        newImg.alt = "Prévisualisation";
                        newImg.className = "profile-image-preview";
                        container.appendChild(newImg);
                    }
                };
                
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>

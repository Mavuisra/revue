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
    header('Location: /membre/tableau-de-bord?error=1');
    exit;
} catch(Exception $e) {
    error_log("Erreur : " . $e->getMessage());
    header('Location: /membre/tableau-de-bord?error=2');
    exit;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $bio = trim($_POST['bio']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Vérifier si le nom d'utilisateur existe déjà (sauf pour l'utilisateur actuel)
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = "Ce nom d'utilisateur est déjà utilisé.";
        }
    } catch(PDOException $e) {
        error_log("Erreur lors de la vérification du nom d'utilisateur : " . $e->getMessage());
        $errors[] = "Une erreur est survenue lors de la vérification du nom d'utilisateur.";
    }
    
    // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = "Cette adresse email est déjà utilisée.";
        }
    } catch(PDOException $e) {
        error_log("Erreur lors de la vérification de l'email : " . $e->getMessage());
        $errors[] = "Une erreur est survenue lors de la vérification de l'email.";
    }
    
    // Vérifier que le numéro de téléphone est au bon format
    if (empty($phone)) {
        $errors[] = "Le numéro de téléphone est obligatoire pour les paiements.";
    } elseif (!preg_match('/^\+[0-9]{10,15}$/', $phone)) {
        $errors[] = "Le format du numéro de téléphone est invalide. Utilisez le format international (ex: +243XXXXXXXXX).";
    }
    
    // Vérifier le mot de passe si l'utilisateur veut le changer
    if (!empty($new_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = "Le mot de passe actuel est incorrect.";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Les nouveaux mots de passe ne correspondent pas.";
        } elseif (strlen($new_password) < 8) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
        }
    }
    
    // Si aucune erreur, mettre à jour les informations
    if (empty($errors)) {
        try {
            // Préparer la requête de base
            $sql = "UPDATE users SET 
                    username = :username,
                    email = :email,
                    full_name = :full_name,
                    phone = :phone,
                    address = :address,
                    bio = :bio";
            
            $params = [
                ':username' => $username,
                ':email' => $email,
                ':full_name' => $full_name,
                ':phone' => $phone,
                ':address' => $address,
                ':bio' => $bio
            ];
            
            // Si le mot de passe est changé, l'ajouter à la requête
            if (!empty($new_password)) {
                $sql .= ", password = :password";
                $params[':password'] = password_hash($new_password, PASSWORD_DEFAULT);
            }
            
            $sql .= " WHERE id = :id";
            $params[':id'] = $_SESSION['user_id'];
            
            $stmt = $pdo->prepare($sql);
            $success = $stmt->execute($params);
            
            if ($success) {
                // Mettre à jour les informations en session
                $_SESSION['username'] = $username;
                $_SESSION['full_name'] = $full_name;
                
                // Rediriger vers la page de profil avec un message de succès
                header('Location: /membre/profil?success=1');
                exit;
            } else {
                throw new PDOException("La mise à jour n'a pas été effectuée");
            }
        } catch(PDOException $e) {
            error_log("Erreur lors de la mise à jour du profil : " . $e->getMessage());
            $errors[] = "Une erreur est survenue lors de la mise à jour du profil. Veuillez réessayer.";
        }
    }
}

// Définir le titre de la page
$pageTitle = "Modifier le Profil";

// Inclure le header APRÈS tout traitement PHP qui pourrait nécessiter des redirections
require_once '../includes/header.php';
?>

<!-- Section Hero -->
<section class="hero py-5 position-relative overflow-hidden" style="background-color: #194f41; min-height: 50vh;">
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
                        <i class="bi bi-pencil-square me-2"></i>Profil
                    </div>
                    <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Modifier le Profil</h1>
                    <p class="lead mb-4" style="color: #bfe5bb;">Personnalisez votre profil et mettez à jour vos informations pour mieux vous faire connaître dans notre communauté.</p>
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
                        <img src="<?php echo $base_path; ?>assets/images/edit-profile.png" alt="Modifier le profil" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                    </div>
                    
                    <!-- Badges flottants -->
                    <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-person-fill text-primary"></i>
                    </div>
                    <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); animation-delay: 0.5s;">
                        <i class="bi bi-pencil text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="edit-profile-page py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8" data-aos="fade-up">
                <div class="card border-0 shadow-sm">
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

                        <form method="POST" action="">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Nom d'utilisateur</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-person"></i>
                                            </span>
                                            <input type="text" class="form-control" id="username" name="username" 
                                                   value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-envelope"></i>
                                            </span>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="mb-4">
                                <h3 class="h5 mb-3">Informations personnelles</h3>
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="full_name" class="form-label">Nom complet</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-person-badge"></i>
                                                </span>
                                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">Téléphone <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-telephone"></i>
                                                </span>
                                                <input type="tel" class="form-control" id="phone" name="phone" 
                                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                                       placeholder="+243XXXXXXXXX">
                                            </div>
                                            <div class="form-text text-danger small">
                                                <i class="bi bi-info-circle"></i> Un numéro de téléphone valide est obligatoire pour les paiements avec FlexPay.
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="address" class="form-label">Adresse</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-geo-alt"></i>
                                                </span>
                                                <input type="text" class="form-control" id="address" name="address" 
                                                       value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="mb-3">
                                            <label for="bio" class="form-label">Biographie</label>
                                            <textarea class="form-control" id="bio" name="bio" rows="3"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="mb-4">
                                <h3 class="h5 mb-3">Changer le mot de passe</h3>
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="current_password" class="form-label">Mot de passe actuel</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-lock"></i>
                                                </span>
                                                <input type="password" class="form-control" id="current_password" name="current_password">
                                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="new_password" class="form-label">Nouveau mot de passe</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-key"></i>
                                                </span>
                                                <input type="password" class="form-control" id="new_password" name="new_password">
                                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-key"></i>
                                                </span>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                                <button class="btn btn-outline-secondary toggle-password" type="button">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="/membre/profil" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left me-2"></i> Retour au profil
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg me-2"></i> Enregistrer les modifications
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
    background-color: #194f41;
    border-color: #194f41;
}

.btn-primary:hover {
    background-color: #143c32;
    border-color: #143c32;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(25, 79, 65, 0.3);
    transition: all 0.3s ease;
}

.hero .btn-outline-light {
    border-color: #bfe5bb;
    color: #bfe5bb;
}

.hero .btn-outline-light:hover {
    background: #bfe5bb;
    color: #194f41;
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(25, 79, 65, 0.2);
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
    
    // Fonction pour basculer la visibilité du mot de passe
    function togglePassword(input, button) {
        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        
        // Mettre à jour l'icône en utilisant les classes Bootstrap Icons
        const icon = button.querySelector('i');
        if (type === 'text') {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }

    // Ajouter les écouteurs d'événements pour tous les boutons de basculement de mot de passe
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.previousElementSibling;
            togglePassword(input, this);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>

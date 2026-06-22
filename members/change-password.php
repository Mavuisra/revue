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

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Vérifier que $pdo est défini
if (!isset($pdo)) {
    die("Erreur : La connexion à la base de données n'a pas pu être établie.");
}

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des informations utilisateur: " . $e->getMessage());
    $error_message = "Une erreur est survenue lors de la récupération des informations.";
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "Tous les champs sont obligatoires.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
    } else {
        // Vérifier l'ancien mot de passe
        if (password_verify($current_password, $user['password'])) {
            try {
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $success = $stmt->execute([$hashed_password, $user_id]);

                if ($success) {
                    $success_message = "Votre mot de passe a été modifié avec succès.";
                } else {
                    $error_message = "Une erreur est survenue lors de la mise à jour du mot de passe.";
                }
            } catch(PDOException $e) {
                error_log("Erreur lors de la mise à jour du mot de passe: " . $e->getMessage());
                $error_message = "Une erreur est survenue lors de la mise à jour du mot de passe.";
            }
        } else {
            $error_message = "Le mot de passe actuel est incorrect.";
        }
    }
}

// Inclure le header après tout traitement PHP qui pourrait nécessiter une redirection
require_once '../includes/header.php';
?>

<!-- Section Hero -->
<section class="hero py-5 position-relative overflow-hidden" style="background-color: #194f41; min-height: 50vh;">
    <!-- Patron d'arrière-plan -->
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('/assets/images/pattern-dot.png'); opacity: 0.1;"></div>
    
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
                        <i class="bi bi-shield-lock me-2"></i>Sécurité
                    </div>
                    <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Sécurité du compte</h1>
                    <p class="lead mb-4" style="color: #bfe5bb;">Protégez votre compte en modifiant régulièrement votre mot de passe. Assurez-vous de choisir un mot de passe fort et unique.</p>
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
                        <img src="/assets/images/change-password.png" alt="Sécurité" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                    </div>
                    
                    <!-- Badges flottants -->
                    <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <i class="bi bi-lock-fill text-primary"></i>
                    </div>
                    <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); animation-delay: 0.5s;">
                        <i class="bi bi-shield-check text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="change-password-page py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8" data-aos="fade-up">
                <div class="change-password-card card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white p-4 border-0">
                        <h2 class="card-title h4 mb-2">Changer le mot de passe</h2>
                        <p class="card-subtitle text-muted">Sécurisez votre compte en modifiant régulièrement votre mot de passe</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($success_message): ?>
                            <div class="alert alert-success">
                                <?php echo htmlspecialchars($success_message); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($error_message): ?>
                            <div class="alert alert-danger">
                                <?php echo htmlspecialchars($error_message); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="change-password-form">
                            <div class="mb-4">
                                <label for="current_password" class="form-label">Mot de passe actuel</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="new_password" class="form-label">Nouveau mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-key"></i>
                                    </span>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">Confirmer le nouveau mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-key"></i>
                                    </span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i> Enregistrer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="card-title h5 mb-4">Conseils de sécurité</h3>
                        <ul class="list-unstyled">
                            <li class="mb-3 d-flex align-items-center">
                                <div class="me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; background-color: #bfe5bb; border-radius: 50%; color: #194f41;">
                                    <i class="bi bi-shield fs-5"></i>
                                </div>
                                <span>Utilisez un mot de passe fort avec au moins 8 caractères</span>
                            </li>
                            <li class="mb-3 d-flex align-items-center">
                                <div class="me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; background-color: #bfe5bb; border-radius: 50%; color: #194f41;">
                                    <i class="bi bi-123 fs-5"></i>
                                </div>
                                <span>Combinez lettres, chiffres et caractères spéciaux</span>
                            </li>
                            <li class="mb-3 d-flex align-items-center">
                                <div class="me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; background-color: #bfe5bb; border-radius: 50%; color: #194f41;">
                                    <i class="bi bi-clock fs-5"></i>
                                </div>
                                <span>Changez régulièrement votre mot de passe</span>
                            </li>
                            <li class="mb-3 d-flex align-items-center">
                                <div class="me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; background-color: #bfe5bb; border-radius: 50%; color: #194f41;">
                                    <i class="bi bi-people fs-5"></i>
                                </div>
                                <span>Ne partagez jamais votre mot de passe</span>
                            </li>
                            <li class="d-flex align-items-center">
                                <div class="me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px; background-color: #bfe5bb; border-radius: 50%; color: #194f41;">
                                    <i class="bi bi-patch-check fs-5"></i>
                                </div>
                                <span>Activez l'authentification à deux facteurs si possible</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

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

.change-password-card {
    transition: transform 0.3s ease;
}

.change-password-card:hover {
    transform: translateY(-5px);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(var(--bs-primary-rgb), 0.3);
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

<?php require_once '../includes/footer.php'; ?> 
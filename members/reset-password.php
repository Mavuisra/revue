<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';

$error = '';
$success = '';

// Vérifier si l'email est dans la session
if (!isset($_SESSION['reset_email'])) {
    header('Location: /membre/mot-de-passe-oublie');
    exit();
}

$email = $_SESSION['reset_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($code) || empty($new_password) || empty($confirm_password)) {
        $error = "Veuillez remplir tous les champs.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (!validatePassword($new_password)) {
        $error = "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.";
    } else {
        try {
            // Vérifier le code
            $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW()");
            $stmt->execute([$email, $code]);
            $reset = $stmt->fetch();

            if (!$reset) {
                $error = "Code invalide ou expiré. Veuillez demander un nouveau code.";
            } else {
                // Mettre à jour le mot de passe
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
                $stmt->execute([$hashed_password, $email]);

                // Supprimer le code utilisé
                $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
                $stmt->execute([$email]);

                // Nettoyer la session
                unset($_SESSION['reset_email']);

                $success = "Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.";
            }
        } catch (PDOException $e) {
            error_log("Erreur lors de la réinitialisation du mot de passe : " . $e->getMessage());
            $error = "Une erreur est survenue. Veuillez réessayer plus tard.";
        }
    }
}

$pageTitle = "Réinitialisation du mot de passe";
include BASE_PATH . '/includes/header.php';
?>

<main>
    <section class="hero py-5 mt-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4">Réinitialisation du mot de passe</h1>
                    <p class="lead">Entrez le code reçu par email pour réinitialiser votre mot de passe</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card shadow-sm">
                        <div class="card-body p-4">
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($success): ?>
                                <div class="alert alert-success">
                                    <?php echo htmlspecialchars($success); ?>
                                    <div class="mt-3">
                                        <a href="/membre/connexion" class="btn btn-primary">
                                            <i class="bi bi-box-arrow-in-right"></i> Se connecter
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <form method="POST" action="" class="needs-validation" novalidate>
                                    <div class="mb-4">
                                        <label for="code" class="form-label">Code de réinitialisation</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-key"></i>
                                            </span>
                                            <input type="text" 
                                                   class="form-control" 
                                                   id="code" 
                                                   name="code" 
                                                   required
                                                   placeholder="Entrez le code reçu par email">
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="new_password" class="form-label">Nouveau mot de passe</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-lock"></i>
                                            </span>
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="new_password" 
                                                   name="new_password" 
                                                   required>
                                        </div>
                                        <div class="form-text">
                                            Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-lock-fill"></i>
                                            </span>
                                            <input type="password" 
                                                   class="form-control" 
                                                   id="confirm_password" 
                                                   name="confirm_password" 
                                                   required>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-check-circle"></i> Réinitialiser le mot de passe
                                        </button>
                                        <a href="/membre/mot-de-passe-oublie" class="btn btn-outline-secondary">
                                            <i class="bi bi-arrow-left"></i> Demander un nouveau code
                                        </a>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
// Validation côté client
(function () {
    'use strict'
    const forms = document.querySelectorAll('.needs-validation')
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()

// Validation du mot de passe en temps réel
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const isValid = password.length >= 8 
        && /[A-Z]/.test(password)
        && /[a-z]/.test(password)
        && /[0-9]/.test(password);
    
    this.setCustomValidity(isValid ? '' : 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre');
});

// Vérification de la correspondance des mots de passe
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    this.setCustomValidity(password === confirmPassword ? '' : 'Les mots de passe ne correspondent pas');
});
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?> 
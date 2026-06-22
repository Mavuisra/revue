<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/config/check_tables.php';
require_once BASE_PATH . '/config/update_tables.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    
    if (empty($email)) {
        $error = "Veuillez entrer votre adresse email.";
    } else {
        try {
            // Créer le code de réinitialisation
            $code = createPasswordResetCode($email);
            
            // Envoyer l'email
            sendPasswordResetEmail($email, $code);
            
            // Stocker l'email dans la session
            $_SESSION['reset_email'] = $email;
            
            // Rediriger vers la page de réinitialisation
            header('Location: /membre/reinitialiser-mot-de-passe');
            exit();
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = "Mot de passe oublié";
include BASE_PATH . '/includes/header.php';
?>

<main>
    <section class="hero py-5 mt-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4">Mot de passe oublié</h1>
                    <p class="lead">Entrez votre adresse email pour réinitialiser votre mot de passe</p>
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

                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success">
                                    <?php echo htmlspecialchars($success); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="" class="needs-validation" novalidate>
                                <div class="mb-4">
                                    <label for="email" class="form-label">Adresse email</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="bi bi-envelope"></i>
                                        </span>
                                        <input type="email" 
                                               class="form-control" 
                                               id="email" 
                                               name="email" 
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                               required>
                                    </div>
                                    <div class="invalid-feedback">
                                        Veuillez entrer une adresse email valide.
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-send"></i> Envoyer le lien de réinitialisation
                                    </button>
                                    <a href="/membre/connexion" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left"></i> Retour à la connexion
                                    </a>
                                </div>
                            </form>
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

// Protection contre les attaques XSS
document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    
    // Nettoyer les entrées
    const cleanEmail = email.replace(/[<>]/g, '');
    
    // Mettre à jour les valeurs nettoyées
    document.getElementById('email').value = cleanEmail;
});
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?>

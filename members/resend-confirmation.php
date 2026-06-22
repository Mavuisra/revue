<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';

$errors = [];
$success = false;

if (isset($_GET['email'])) {
    $email = filter_var($_GET['email'], FILTER_SANITIZE_EMAIL);
    
    try {
        // Vérifier si l'email existe et n'est pas confirmé
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND is_confirmed = 0");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            // Générer un nouveau token
            $token = generateToken();
            
            // Mettre à jour le token dans la base de données
            $stmt = $pdo->prepare("UPDATE users SET confirmation_token = ? WHERE email = ?");
            $stmt->execute([$token, $email]);
            
            // Envoyer le nouvel email
            if (sendConfirmationEmail($email, $token)) {
                redirectWithMessage('/membre/connexion', 
                    'Un nouvel email de confirmation a été envoyé. Veuillez vérifier votre boîte de réception.', 
                    'success');
            } else {
                redirectWithMessage('/membre/connexion', 
                    'Erreur lors de l\'envoi de l\'email. Veuillez réessayer.', 
                    'danger');
            }
        }
    } catch(PDOException $e) {
        error_log("Erreur lors du renvoi de l'email de confirmation : " . $e->getMessage());
        redirectWithMessage('/membre/connexion', 
            'Une erreur est survenue. Veuillez réessayer plus tard.', 
            'danger');
    }
}

redirectWithMessage('/membre/connexion', 'Email invalide ou compte déjà confirmé.', 'warning');

$pageTitle = "Renvoyer la confirmation";
include BASE_PATH . '/includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="text-center">Renvoyer l'email de confirmation</h3>
                </div>
                <div class="card-body">
                    <?php echo displayFlashMessage(); ?>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            Si l'adresse email existe dans notre base de données, 
                            vous recevrez un nouvel email de confirmation.
                        </div>
                    <?php else: ?>
                        <form method="POST" action="" id="resendConfirmationForm" novalidate>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer une adresse email valide.
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Renvoyer l'email de confirmation</button>
                            </div>

                            <div class="mt-3 text-center">
                                <a href="/membre/connexion">Retour à la connexion</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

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
document.getElementById('resendConfirmationForm').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    
    // Nettoyer les entrées
    const cleanEmail = email.replace(/[<>]/g, '');
    
    // Mettre à jour les valeurs nettoyées
    document.getElementById('email').value = cleanEmail;
});
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?> 
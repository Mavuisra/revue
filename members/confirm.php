<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';

$errors = [];
$success = false;

// Vérifier le token
$token = $_GET['token'] ?? '';

if (!empty($token)) {
    // Utiliser la fonction confirmAccount()
    $result = confirmAccount($token);
    
    if ($result['success']) {
        $success = true;
        redirectWithMessage($result['redirect'], $result['message'], 'success');
    } else {
        $errors[] = $result['message'];
    }
} else {
    $errors[] = "Paramètres de confirmation manquants";
}

$pageTitle = "Confirmation de compte";
include BASE_PATH . '/includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="text-center">Confirmation d'email</h3>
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
                            Votre email a été confirmé avec succès !
                            <div class="mt-3 text-center">
                                <a href="/membre/connexion" class="btn btn-primary">Se connecter</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <p>Si vous n'avez pas reçu l'email de confirmation, vous pouvez :</p>
                            <ul>
                                <li>Vérifier votre dossier spam</li>
                                <li>Demander un nouvel email de confirmation</li>
                            </ul>
                            <div class="mt-3 text-center">
                                <a href="/membre/renvoyer-confirmation" class="btn btn-primary">Renvoyer l'email de confirmation</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?> 
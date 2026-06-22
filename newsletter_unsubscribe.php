<?php
require_once __DIR__ . '/config/database.php';

// Définir le titre de la page
$pageTitle = "Désinscription de la newsletter";

// Récupérer le token et l'email depuis l'URL
$token = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_GET, 'email', FILTER_VALIDATE_EMAIL);

// Message par défaut
$message = [
    'type' => 'danger',
    'content' => 'Lien de désinscription invalide. Veuillez contacter le support si vous avez des difficultés à vous désinscrire.'
];

// Vérifier si le token est présent
if ($token && $email) {
    try {
        // Vérifier si l'email existe dans la base de données et est confirmé
        $stmt = $pdo->prepare("SELECT * FROM newsletter_subscribers WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $subscriber = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Valider le token (dans un système réel, vous voudriez un token spécifique pour la désinscription)
            // Ici, nous utilisons simplement l'email encodé pour simplifier
            $validToken = md5($email . 'unsubscribe_salt');
            
            if ($token === $validToken) {
                // Désinscrire l'abonné
                $updateStmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', updated_at = NOW() WHERE email = ?");
                $updateStmt->execute([$email]);
                
                // Message de succès
                $message = [
                    'type' => 'success',
                    'content' => 'Vous avez été désinscrit de notre newsletter avec succès. Nous regrettons de vous voir partir !'
                ];
            }
        }
    } catch (PDOException $e) {
        error_log("Erreur base de données: " . $e->getMessage());
        // Message d'erreur
        $message = [
            'type' => 'danger',
            'content' => 'Une erreur est survenue. Veuillez réessayer plus tard ou contacter le support.'
        ];
    }
}

// Inclure l'en-tête du site
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h2 class="mb-0">Désinscription de la newsletter</h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-<?php echo $message['type']; ?>">
                        <?php echo $message['content']; ?>
                    </div>
                    
                    <?php if ($message['type'] === 'success'): ?>
                        <div class="mt-4">
                            <h4>Nous aimerions savoir pourquoi vous vous désinscrivez</h4>
                            <form id="feedback-form">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="reason" id="reason1" value="trop_emails">
                                    <label class="form-check-label" for="reason1">Je reçois trop d'emails</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="reason" id="reason2" value="contenu_irrelevant">
                                    <label class="form-check-label" for="reason2">Le contenu n'est pas pertinent pour moi</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="reason" id="reason3" value="inscrit_par_erreur">
                                    <label class="form-check-label" for="reason3">Je ne me suis jamais inscrit</label>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="reason" id="reason4" value="autre">
                                    <label class="form-check-label" for="reason4">Autre raison</label>
                                </div>
                                <div class="form-group mb-3">
                                    <textarea class="form-control" name="comments" rows="3" placeholder="Commentaires additionnels (facultatif)"></textarea>
                                </div>
                                <button type="submit" class="btn btn-secondary">Envoyer mon retour</button>
                            </form>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center mt-4">
                        <a href="/" class="btn btn-primary">Retour à l'accueil</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('feedback-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Merci pour votre retour !');
            form.style.display = 'none';
        });
    }
});
</script>

<?php
// Inclure le pied de page du site
include __DIR__ . '/includes/footer.php';
?> 
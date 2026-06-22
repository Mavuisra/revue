<?php
require_once __DIR__ . '/config/database.php';

// Définir le titre de la page
$pageTitle = "Confirmation d'abonnement à la newsletter";

// Récupérer le token depuis l'URL
$token = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_STRING);

// Message par défaut
$message = [
    'type' => 'danger',
    'content' => 'Lien de confirmation invalide ou expiré. Veuillez vous réabonner.'
];

// Vérifier si le token est présent
if ($token) {
    try {
        // Vérifier si le token existe dans la base de données
        $stmt = $pdo->prepare("SELECT * FROM newsletter_subscribers WHERE confirmation_token = ? AND confirmed = FALSE AND status = 'active'");
        $stmt->execute([$token]);
        
        if ($stmt->rowCount() > 0) {
            $subscriber = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Confirmer l'abonnement
            $updateStmt = $pdo->prepare("UPDATE newsletter_subscribers SET confirmed = TRUE, confirmation_token = NULL WHERE id = ?");
            $updateStmt->execute([$subscriber['id']]);
            
            // Message de succès
            $message = [
                'type' => 'success',
                'content' => 'Félicitations ! Votre abonnement à la newsletter Congo-Afrique a été confirmé. Vous recevrez nos prochaines communications par email.'
            ];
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
                    <h2 class="mb-0">Confirmation d'abonnement</h2>
                </div>
                <div class="card-body">
                    <div class="alert alert-<?php echo $message['type']; ?>">
                        <?php echo $message['content']; ?>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="/" class="btn btn-primary">Retour à l'accueil</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Inclure le pied de page du site
include __DIR__ . '/includes/footer.php';
?> 
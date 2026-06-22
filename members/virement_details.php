<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit();
}

// Vérifier si une référence est fournie
if (!isset($_GET['ref'])) {
    header('Location: /membre/abonnement');
    exit();
}

$reference = $_GET['ref'];

try {
    // Récupérer les détails de la transaction
    $stmt = $pdo->prepare("
        SELECT t.*, sp.name as plan_name, sp.price, sp.duration
        FROM transactions t
        JOIN subscription_plans sp ON t.plan_id = sp.id
        WHERE t.transaction_id = ? AND t.user_id = ?
    ");
    $stmt->execute([$reference, $_SESSION['user_id']]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        throw new Exception("Transaction non trouvée.");
    }

    $pageTitle = "Détails du virement";
} catch (Exception $e) {
    $_SESSION['error_message'] = $e->getMessage();
    header('Location: /membre/abonnement');
    exit();
}
?>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-body">
                    <h2 class="card-title text-center mb-4">Instructions de virement</h2>
                    
                    <div class="alert alert-info">
                        <h4 class="alert-heading">Votre référence de paiement</h4>
                        <p class="mb-0"><?php echo htmlspecialchars($reference); ?></p>
                    </div>

                    <div class="mb-4">
                        <h5>Détails de l'abonnement</h5>
                        <ul class="list-unstyled">
                            <li><strong>Plan :</strong> <?php echo htmlspecialchars($transaction['plan_name']); ?></li>
                            <li><strong>Montant :</strong> <?php echo number_format($transaction['amount'], 2); ?> USD</li>
                            <li><strong>Durée :</strong> <?php echo htmlspecialchars($transaction['duration']); ?></li>
                        </ul>
                    </div>

                    <div class="mb-4">
                        <h5>Coordonnées bancaires</h5>
                        <div class="card bg-light">
                            <div class="card-body">
                                <p class="mb-1"><strong>Banque :</strong> Banque Commerciale du Congo</p>
                                <p class="mb-1"><strong>IBAN :</strong> CD12 3456 7890 1234 5678 9012 34</p>
                                <p class="mb-1"><strong>BIC :</strong> BCDCKIKK</p>
                                <p class="mb-0"><strong>Titulaire :</strong> Congo-Afrique</p>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5>Instructions importantes</h5>
                        <ol>
                            <li>Effectuez le virement en utilisant la référence exacte fournie ci-dessus</li>
                            <li>Conservez la preuve du virement</li>
                            <li>Votre abonnement sera activé dès réception du paiement</li>
                            <li>Le traitement peut prendre jusqu'à 24 heures</li>
                        </ol>
                    </div>

                    <div class="text-center">
                        <a href="/membre/abonnement" class="btn btn-secondary me-2">Retour</a>
                        <button class="btn btn-primary" onclick="window.print()">
                            <i class="bi bi-printer"></i> Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?> 
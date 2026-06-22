<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Définir le titre de la page
$pageTitle = "Confirmation de paiement";

// Initialisation des variables
$paymentStatus = '';
$message = '';
$orderNumber = '';
$showDownloadButton = false;
$articleId = 0;
$articleTitle = '';
$reference = '';

// Récupération du numéro de commande
if (isset($_GET['orderNumber'])) {
    $orderNumber = $_GET['orderNumber'];
} elseif (isset($_SESSION['payment_order_number'])) {
    $orderNumber = $_SESSION['payment_order_number'];
} else {
    $message = "Erreur: Numéro de commande manquant";
}

// Vérification du statut du paiement
if (!empty($orderNumber) && isset($_SESSION['user_id'])) {
    // Récupérer les détails de l'achat
    $stmt = $pdo->prepare("
        SELECT ap.*, a.title as article_title
        FROM article_purchases ap
        JOIN article_submissions a ON ap.article_id = a.id
        WHERE ap.order_number = ? AND ap.user_id = ?
    ");
    $stmt->execute([$orderNumber, $_SESSION['user_id']]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($purchase) {
        $articleId = $purchase['article_id'];
        $articleTitle = $purchase['article_title'] ?? 'Article';
        $reference = $purchase['reference'];
        
        switch ($purchase['status']) {
            case 'completed':
                $paymentStatus = 'completed';
                $message = "Paiement réussi! Votre transaction a été traitée avec succès.";
                $showDownloadButton = true;
                break;
            case 'pending':
                $paymentStatus = 'pending';
                $message = "Paiement en attente. Veuillez vérifier votre compte ou patienter.";
                break;
            case 'failed':
                $paymentStatus = 'failed';
                $message = "Paiement échoué. Veuillez réessayer ou contacter le support.";
                break;
            default:
                $paymentStatus = 'unknown';
                $message = "Statut de paiement inconnu.";
        }
    } else {
        $message = "Erreur: Achat non trouvé dans notre système";
    }
} else {
    if (empty($orderNumber)) {
        $message = "Erreur: Numéro de commande manquant";
    } else if (!isset($_SESSION['user_id'])) {
        $message = "Erreur: Vous devez être connecté pour vérifier votre paiement";
    }
}

// Inclure le header
include '../includes/header.php';
?>

<main class="container mt-5 pt-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card shadow border-0 rounded-4 mb-4">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <?php if ($paymentStatus === 'completed'): ?>
                            <div class="payment-icon success-icon mb-3">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                            <h1 class="h3 fw-bold text-success">Paiement réussi !</h1>
                        <?php elseif ($paymentStatus === 'pending'): ?>
                            <div class="payment-icon pending-icon mb-3">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                            <h1 class="h3 fw-bold text-warning">Paiement en cours de traitement</h1>
                        <?php else: ?>
                            <div class="payment-icon failed-icon mb-3">
                                <i class="bi bi-exclamation-circle-fill"></i>
                            </div>
                            <h1 class="h3 fw-bold text-danger">Paiement échoué</h1>
                        <?php endif; ?>
                        
                        <p class="lead"><?php echo htmlspecialchars($message); ?></p>
                        
                        <?php if (!empty($reference)): ?>
                            <div class="transaction-details mt-3 mb-4">
                                <span class="badge bg-light text-dark fs-6 py-2 px-3">
                                    <i class="bi bi-upc me-2"></i>Référence: <?php echo htmlspecialchars($reference); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($showDownloadButton && $articleId > 0): ?>
                        <div class="text-center my-4 p-4 bg-light rounded-3">
                            <h3 class="h5 mb-3">Vous pouvez maintenant accéder à l'article :</h3>
                            <p class="article-title mb-4"><?php echo htmlspecialchars($articleTitle); ?></p>
                            
                            <div class="d-grid gap-3 col-lg-8 mx-auto">
                                <a href="/article/<?php echo $articleId; ?>" class="btn btn-ca-primary btn-lg py-3">
                                    <i class="bi bi-journal-text me-2"></i>Lire l'article
                                </a>
                                <a href="/telechargement/<?php echo $articleId; ?>" class="btn btn-outline-primary btn-lg">
                                    <i class="bi bi-file-earmark-pdf me-2"></i>Télécharger le PDF
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-3 col-lg-8 mx-auto mt-4">
                        <?php if ($paymentStatus === 'pending'): ?>
                            <a href="retour.php?orderNumber=<?php echo htmlspecialchars($orderNumber); ?>" class="btn btn-warning">
                                <i class="bi bi-arrow-clockwise me-2"></i>Vérifier à nouveau le statut
                            </a>
                        <?php endif; ?>
                        
                        <a href="/membres/mes-achats" class="btn btn-outline-secondary">
                            <i class="bi bi-collection me-2"></i>Voir mes achats
                        </a>
                        
                        <a href="/accueil" class="btn btn-link text-muted">
                            <i class="bi bi-house me-2"></i>Retour à l'accueil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.payment-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    font-size: 40px;
}

.success-icon {
    background-color: rgba(25, 135, 84, 0.1);
    color: #198754;
}

.pending-icon {
    background-color: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.failed-icon {
    background-color: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.transaction-details {
    animation: fadeIn 0.5s ease-in-out;
}

.article-title {
    font-size: 1.2rem;
    font-weight: 500;
    color: #444;
}

.btn-ca-primary {
    background-color: #009d3d;
    border-color: #009d3d;
    color: white;
    transition: all 0.3s ease;
}

.btn-ca-primary:hover {
    background-color: #007a2f;
    border-color: #007a2f;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 157, 61, 0.2);
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<?php include '../includes/footer.php'; ?> 
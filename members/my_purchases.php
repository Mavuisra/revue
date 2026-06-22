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
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/constants.php';

// Traiter la suppression d'une commande si demandée
if (isset($_POST['action']) && $_POST['action'] === 'delete_purchase' && isset($_POST['purchase_id'])) {
    $purchase_id = intval($_POST['purchase_id']);
    
    try {
        // Vérifier que l'achat appartient bien à l'utilisateur
        $check_stmt = $pdo->prepare("SELECT * FROM article_purchases WHERE id = ? AND user_id = ?");
        $check_stmt->execute([$purchase_id, $_SESSION['user_id']]);
        $purchase = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($purchase) {
            // Vérifier si la transaction n'est pas complétée (on ne peut pas supprimer une transaction réussie)
            $can_delete = true;
            
            if (!empty($purchase['flexpay_response'])) {
                $flexpayData = json_decode($purchase['flexpay_response'], true);
                if (isset($flexpayData['transaction']['status']) && $flexpayData['transaction']['status'] === '0') {
                    // Transaction réussie, ne pas supprimer
                    $can_delete = false;
                }
            }
            
            if ($can_delete) {
                // Supprimer la commande
                $delete_stmt = $pdo->prepare("DELETE FROM article_purchases WHERE id = ? AND user_id = ?");
                $delete_stmt->execute([$purchase_id, $_SESSION['user_id']]);
                
                if ($delete_stmt->rowCount() > 0) {
                    $_SESSION['success_message'] = "La commande a été supprimée avec succès.";
                } else {
                    $_SESSION['error_message'] = "Impossible de supprimer cette commande.";
                }
            } else {
                $_SESSION['error_message'] = "Impossible de supprimer une commande dont le paiement a été effectué avec succès.";
            }
        } else {
            $_SESSION['error_message'] = "Cette commande n'existe pas ou ne vous appartient pas.";
        }
    } catch(PDOException $e) {
        error_log("Erreur suppression commande : " . $e->getMessage());
        $_SESSION['error_message'] = "Une erreur est survenue lors de la suppression de la commande.";
    }
    
    // Rediriger pour éviter la soumission multiple du formulaire
    header('Location: /membre/mes-achats');
    exit();
}

// Initialiser les variables
$purchases = [];
$error = null;

// Récupérer les achats de l'utilisateur
try {
    // Récupérer les articles achetés avec FlexPay
    $stmt = $pdo->prepare("
        SELECT ap.*, 
               a.title as article_title, 
               a.abstract as article_abstract,
               a.author_name as article_author,
               a.file_path as article_file_path,
               a.citation_journal_title
        FROM article_purchases ap
        JOIN article_submissions a ON ap.article_id = a.id
        WHERE ap.user_id = ? 
        ORDER BY ap.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Vérifier le statut de chaque transaction avec FlexPay si nécessaire
    foreach ($purchases as $key => $purchase) {
        // Extraire des informations de la réponse FlexPay si disponible
        if (!empty($purchase['flexpay_response'])) {
            $flexpayData = json_decode($purchase['flexpay_response'], true);
            
            // Stocker les informations FlexPay
            $purchases[$key]['flexpay_data'] = $flexpayData;
            
            // Extraire le statut de la transaction
            if (isset($flexpayData['transaction']['status'])) {
                $purchases[$key]['flexpay_status'] = $flexpayData['transaction']['status'];
                // FlexPay: status 0 = succès
                $purchases[$key]['is_completed'] = ($flexpayData['transaction']['status'] === '0');
            } else {
                $purchases[$key]['is_completed'] = false;
            }
            
            // Extraire le montant et la devise
            if (isset($flexpayData['transaction']['amount'])) {
                $purchases[$key]['amount'] = $flexpayData['transaction']['amount'];
                $purchases[$key]['currency'] = 'USD';
            }
            
            // Extraire la référence
            if (isset($flexpayData['transaction']['reference'])) {
                $purchases[$key]['reference'] = $flexpayData['transaction']['reference'];
            } elseif (isset($flexpayData['orderNumber'])) {
                $purchases[$key]['reference'] = $flexpayData['orderNumber'];
            } else {
                $purchases[$key]['reference'] = $purchase['order_number'];
            }
        } else {
            // Si pas de réponse FlexPay, vérifier l'existence d'un order_number
            if (!empty($purchase['order_number'])) {
                $purchases[$key]['reference'] = $purchase['order_number'];
                $purchases[$key]['is_completed'] = false;
                
                // Possibilité d'ajouter une vérification en direct avec l'API FlexPay ici
                // si nécessaire pour des transactions anciennes
            }
        }
        
        // Valeurs par défaut si les données ne sont pas disponibles
        if (!isset($purchases[$key]['amount'])) {
            $purchases[$key]['amount'] = 2; // Montant par défaut
        }
        if (!isset($purchases[$key]['currency'])) {
            $purchases[$key]['currency'] = 'USD';
        }
        if (!isset($purchases[$key]['is_completed'])) {
            $purchases[$key]['is_completed'] = false;
        }
    }

    // Compter les statistiques
    $total_purchases = count($purchases);
    $completed_purchases = 0;
    $total_amount = 0;
    
    foreach ($purchases as $purchase) {
        if ($purchase['is_completed']) {
            $completed_purchases++;
            $total_amount += $purchase['amount'];
        }
    }

} catch(PDOException $e) {
    error_log("Erreur my_purchases : " . $e->getMessage());
    $error = "Une erreur est survenue lors de la récupération de vos achats.";
}

// Définir le titre de la page
$pageTitle = "Mes Achats d'Articles";

// Inclure le header
include '../includes/header.php';
?>

<!-- Section Héro Modernisée -->
<section class="hero bg-gradient-primary position-relative overflow-hidden py-5 mt-5">
    <div class="bg-pattern-dots position-absolute top-0 start-0 w-100 h-100 opacity-5"></div>
    
    <div class="position-absolute rounded-circle bg-success opacity-10" style="width: 400px; height: 400px; top: -150px; right: -150px; z-index: 1;"></div>
    <div class="position-absolute rounded-circle bg-primary opacity-10" style="width: 300px; height: 300px; bottom: -100px; left: -100px; z-index: 1;"></div>
    
    <div class="container position-relative" style="z-index: 5;">
        <div class="row align-items-center">
            <div class="col-lg-7" data-aos="fade-right">
                <h1 class="display-4 fw-bold text-white mb-4">
                    <span class="border-bottom border-4 border-warning pb-2">Mes </span>
                    <span>Achats</span>
                </h1>
                
                <p class="lead mb-4 text-white opacity-90" data-aos="fade-up" data-aos-delay="200">
                    Retrouvez tous vos articles scientifiques achetés et téléchargez-les à tout moment.
                </p>
                
                <?php if (!empty($purchases)): ?>
                <div class="stats-container d-flex flex-wrap gap-4 mt-5" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card bg-white rounded-4 shadow p-3 p-md-4" style="min-width: 150px;">
                        <div class="d-flex align-items-center mb-2">
                            <div class="stat-icon me-3 rounded-circle bg-primary bg-opacity-10 p-3">
                                <i class="bi bi-journals fs-3 text-primary"></i>
                            </div>
                            <div>
                                <h2 class="h1 fw-bold text-primary mb-0"><?php echo $total_purchases; ?></h2>
                                <p class="text-muted mb-0">Articles achetés</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-4 shadow p-3 p-md-4" style="min-width: 150px;">
                        <div class="d-flex align-items-center mb-2">
                            <div class="stat-icon me-3 rounded-circle bg-success bg-opacity-10 p-3">
                                <i class="bi bi-cloud-download fs-3 text-success"></i>
                            </div>
                            <div>
                                <h2 class="h1 fw-bold text-success mb-0"><?php echo $completed_purchases; ?></h2>
                                <p class="text-muted mb-0">Téléchargeables</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-4 shadow p-3 p-md-4" style="min-width: 150px;">
                        <div class="d-flex align-items-center mb-2">
                            <div class="stat-icon me-3 rounded-circle bg-warning bg-opacity-10 p-3">
                                <i class="bi bi-cash-coin fs-3 text-warning"></i>
                            </div>
                            <div>
                                <h2 class="h1 fw-bold text-warning mb-0"><?php echo number_format($total_amount, 2); ?>$</h2>
                                <p class="text-muted mb-0">Total investi</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="col-lg-5 mt-5 mt-lg-0" data-aos="fade-left" data-aos-delay="200">
                <div class="hero-image-container position-relative">
                    <div class="shape1 position-absolute rounded bg-warning" style="width: 90%; height: 90%; bottom: -20px; right: -20px; z-index: 1;"></div>
                    <img src="../assets/images/mes-achats.png" class="img-fluid rounded-4 shadow-lg position-relative" style="z-index: 2;" alt="Illustration des achats" onerror="this.src='../assets/images/purchases-default.jpg'">
                    <div class="shape2 position-absolute rounded-pill bg-info" style="width: 40px; height: 40px; top: 15%; right: -15px; z-index: 3;"></div>
                    <div class="shape3 position-absolute rounded-pill bg-danger" style="width: 25px; height: 25px; bottom: 10%; left: -10px; z-index: 3;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<main class="container py-5 my-5 mx-auto" style="max-width: 1140px;">
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-4 border-0 mb-5" role="alert" data-aos="fade-up">
            <div class="d-flex">
                <div class="me-3">
                    <i class="bi bi-check-circle-fill fs-4"></i>
                </div>
                <div>
                    <?php 
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-4 border-0" role="alert" data-aos="fade-up">
            <div class="d-flex">
                <div class="me-3">
                    <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                </div>
                <div>
                    <?php 
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="section-header text-center mb-5" data-aos="fade-up">
        <h2 class="h1 fw-bold position-relative d-inline-block mb-4 mt-3">
            <span class="position-relative z-1">Vos Achats d'Articles</span>
            <span class="position-absolute bg-success opacity-10" style="height: 10px; width: 100%; bottom: 0; left: 0;"></span>
        </h2>
        <p class="text-muted lead mx-auto" style="max-width: 700px;">
            Retrouvez ici l'historique complet de vos achats d'articles scientifiques sur notre plateforme.
        </p>
    </div>

    <?php if (empty($purchases)): ?>
        <div class="text-center py-5 my-5 empty-state" data-aos="fade-up">
            <div class="empty-state-icon mb-4">
                <i class="bi bi-cart text-primary opacity-25" style="font-size: 6rem;"></i>
            </div>
            <h3 class="mb-3">Vous n'avez pas encore d'achats</h3>
            <p class="text-muted mb-4">Explorez notre collection d'articles scientifiques et faites votre premier achat.</p>
            <a href="/archives" class="btn btn-gradient-primary btn-lg rounded-pill px-5 py-3 shadow-sm">
                <i class="bi bi-journal-text me-2"></i>Découvrir les articles
            </a>
        </div>
    <?php else: ?>
        <div class="row g-5">
            <?php foreach ($purchases as $purchase): ?>
                <div class="col-lg-6" data-aos="fade-up" data-aos-delay="<?php echo $loop_count * 100; ?>">
                    <div class="purchase-card card h-100 rounded-4 shadow">
                        <div class="card-header border-0 bg-transparent p-4 pb-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h3 class="card-title h5 fw-bold mb-1">
                                        <?php echo htmlspecialchars($purchase['article_title']); ?>
                                    </h3>
                                    <p class="text-muted small mb-0">
                                        <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($purchase['article_author']); ?>
                                    </p>
                                </div>
                                
                                <?php if ($purchase['is_completed']): ?>
                                    <span class="badge bg-success-soft text-success rounded-pill px-3 py-2">
                                        <i class="bi bi-check-circle me-1"></i>Confirmé
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-soft text-warning rounded-pill px-3 py-2">
                                        <i class="bi bi-clock-history me-1"></i>En attente
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card-body p-4 pt-2">
                            <div class="mb-3">
                                <p class="card-text small text-muted">
                                    <i class="bi bi-journal me-2"></i><?php echo htmlspecialchars($purchase['citation_journal_title'] ?? 'Congo-Afrique'); ?>
                                </p>
                            </div>
                            
                            <div class="purchase-meta d-flex flex-wrap gap-2 mb-4">
                                <div class="purchase-meta-item px-3 py-2 bg-light rounded-4 text-center">
                                    <p class="small text-muted mb-0">Montant</p>
                                    <p class="mb-0 fw-bold"><?php echo number_format($purchase['amount'], 2); ?> $</p>
                                </div>
                                
                                <div class="purchase-meta-item px-3 py-2 bg-light rounded-4 text-center">
                                    <p class="small text-muted mb-0">Date</p>
                                    <p class="mb-0 fw-bold"><?php echo date('d/m/Y', strtotime($purchase['created_at'])); ?></p>
                                </div>
                                
                                <div class="purchase-meta-item px-3 py-2 bg-light rounded-4 text-center">
                                    <p class="small text-muted mb-0">Référence</p>
                                    <p class="mb-0 fw-bold"><?php echo substr($purchase['reference'] ?? $purchase['order_number'] ?? 'N/A', 0, 8); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-transparent border-0 p-4 pt-0">
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($purchase['is_completed'] && !empty($purchase['article_file_path'])): ?>
                                    <a href="<?php echo htmlspecialchars($purchase['article_file_path']); ?>" class="btn btn-gradient-primary rounded-pill" download>
                                        <i class="bi bi-download me-2"></i>Télécharger
                                    </a>
                                <?php elseif (!$purchase['is_completed']): ?>
                                    <a href="/paiement?order=<?php echo $purchase['order_number']; ?>&type=article" class="btn btn-gradient-warning rounded-pill">
                                        <i class="bi bi-credit-card me-2"></i>Finaliser le paiement
                                    </a>
                                    
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="delete_purchase">
                                        <input type="hidden" name="purchase_id" value="<?php echo $purchase['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger rounded-pill" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette commande?');">
                                            <i class="bi bi-trash me-2"></i>Supprimer
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-info-soft text-info rounded-pill px-3 py-2">
                                        <i class="bi bi-clock-history me-1"></i>Traitement en cours
                                    </span>
                                <?php endif; ?>
                                
                                <button type="button" class="btn btn-outline-dark rounded-pill ms-auto" data-bs-toggle="modal" data-bs-target="#purchaseDetails<?php echo $purchase['id']; ?>">
                                    <i class="bi bi-info-circle me-2"></i>Détails
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Modal des détails de l'achat -->
                <div class="modal fade" id="purchaseDetails<?php echo $purchase['id']; ?>" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow">
                            <div class="modal-header bg-light">
                                <h5 class="modal-title fw-bold">Détails de l'achat</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <h4 class="fw-bold mb-3"><?php echo htmlspecialchars($purchase['article_title']); ?></h4>
                                
                                <div class="row mt-4 g-4">
                                    <div class="col-md-6">
                                        <div class="card border-0 bg-light rounded-4 h-100">
                                            <div class="card-body p-4">
                                                <h5 class="mb-3 fw-bold">Informations de l'article</h5>
                                                <ul class="list-group list-group-flush bg-transparent">
                                                    <li class="list-group-item px-0 border-0 bg-transparent d-flex py-2">
                                                        <span class="fw-bold me-2">Auteur:</span> 
                                                        <span><?php echo htmlspecialchars($purchase['article_author']); ?></span>
                                                    </li>
                                                    <li class="list-group-item px-0 border-0 bg-transparent d-flex py-2">
                                                        <span class="fw-bold me-2">Journal:</span> 
                                                        <span><?php echo htmlspecialchars($purchase['citation_journal_title'] ?? 'Congo-Afrique'); ?></span>
                                                    </li>
                                                    <?php if (!empty($purchase['article_abstract'])): ?>
                                                        <li class="list-group-item px-0 border-0 bg-transparent py-2">
                                                            <span class="fw-bold mb-2 d-block">Résumé:</span> 
                                                            <p class="small text-muted">
                                                                <?php echo substr(htmlspecialchars($purchase['article_abstract']), 0, 200); ?>...
                                                            </p>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="card border-0 bg-light rounded-4 h-100">
                                            <div class="card-body p-4">
                                                <h5 class="mb-3 fw-bold">Détails de la transaction</h5>
                                                <ul class="list-group list-group-flush bg-transparent">
                                                    <li class="list-group-item px-0 border-0 bg-transparent d-flex py-2">
                                                        <span class="fw-bold me-2">Référence:</span> 
                                                        <span><?php echo htmlspecialchars($purchase['reference'] ?? $purchase['order_number'] ?? 'N/A'); ?></span>
                                                    </li>
                                                    <li class="list-group-item px-0 border-0 bg-transparent d-flex py-2">
                                                        <span class="fw-bold me-2">Date d'achat:</span> 
                                                        <span><?php echo date('d/m/Y H:i', strtotime($purchase['created_at'])); ?></span>
                                                    </li>
                                                    <li class="list-group-item px-0 border-0 bg-transparent d-flex py-2">
                                                        <span class="fw-bold me-2">Montant:</span> 
                                                        <span><?php echo number_format($purchase['amount'], 2); ?> <?php echo htmlspecialchars($purchase['currency']); ?></span>
                                                    </li>
                                                    <li class="list-group-item px-0 border-0 bg-transparent d-flex py-2">
                                                        <span class="fw-bold me-2">Statut:</span> 
                                                        <?php if ($purchase['is_completed']): ?>
                                                            <span class="badge bg-success-soft text-success rounded-pill px-3">Paiement confirmé</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning-soft text-warning rounded-pill px-3">Paiement en attente</span>
                                                        <?php endif; ?>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Fermer</button>
                                <?php if ($purchase['is_completed'] && !empty($purchase['article_file_path'])): ?>
                                    <a href="<?php echo htmlspecialchars($purchase['article_file_path']); ?>" class="btn btn-gradient-primary rounded-pill" download>
                                        <i class="bi bi-download me-2"></i>Télécharger
                                    </a>
                                <?php elseif (!$purchase['is_completed']): ?>
                                    <a href="/paiement?order=<?php echo $purchase['order_number']; ?>&type=article" class="btn btn-gradient-warning rounded-pill">
                                        <i class="bi bi-credit-card me-2"></i>Finaliser le paiement
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Styles personnalisés pour la page Mes Achats -->
<style>
    /* Couleurs et styles de base */
    :root {
        --ca-primary: #009d3d;
        --ca-primary-light: rgba(0, 157, 61, 0.1);
        --ca-secondary: #ffc107;
    }
    
    /* Gradient backgrounds */
    .bg-gradient-primary {
        background: linear-gradient(135deg, var(--ca-primary) 0%, #007a31 100%);
    }
    
    .btn-gradient-primary {
        background: linear-gradient(135deg, var(--ca-primary) 0%, #007a31 100%);
        color: white;
        border: none;
        transition: all 0.3s ease;
    }
    
    .btn-gradient-primary:hover {
        background: linear-gradient(135deg, #00b846 0%, var(--ca-primary) 100%);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 157, 61, 0.3);
    }
    
    .btn-gradient-warning {
        background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
        color: #212529;
        border: none;
        transition: all 0.3s ease;
    }
    
    .btn-gradient-warning:hover {
        background: linear-gradient(135deg, #ffce3a 0%, #ffc107 100%);
        color: #212529;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
    }
    
    /* Soft backgrounds for badges */
    .bg-success-soft {
        background-color: rgba(25, 135, 84, 0.15);
        font-weight: 600;
    }
    
    .bg-warning-soft {
        background-color: rgba(255, 193, 7, 0.15);
        font-weight: 600;
    }
    
    .bg-info-soft {
        background-color: rgba(13, 202, 240, 0.15);
        font-weight: 600;
    }
    
    /* Animations et effets de transition */
    .purchase-card {
        transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
        border: none;
    }
    
    .purchase-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1) !important;
    }
    
    /* Pattern de fond pour l'en-tête */
    .bg-pattern-dots {
        background-image: radial-gradient(rgba(255, 255, 255, 0.7) 1px, transparent 1px);
        background-size: 20px 20px;
    }
    
    /* Style pour l'icône des statistiques */
    .stat-icon {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Styles pour le conteneur principal */
    main.container {
        position: relative;
        width: 100%;
        margin-left: auto;
        margin-right: auto;
        padding-top: 4rem !important;
        padding-bottom: 4rem !important;
    }
    
    /* Animation des éléments */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    [data-aos="fade-up"] {
        opacity: 0;
        transform: translateY(20px);
        transition: opacity 0.6s ease, transform 0.6s ease;
    }
    
    .aos-animate[data-aos="fade-up"] {
        opacity: 1;
        transform: translateY(0);
    }
    
    /* Style pour les méta-informations */
    .purchase-meta-item {
        flex: 1;
        min-width: 100px;
    }
    
    /* Empty state design */
    .empty-state {
        background-color: rgba(0, 157, 61, 0.03);
        border-radius: 16px;
        padding: 3rem 2rem;
    }
    
    /* Responsive design */
    @media (max-width: 768px) {
        .stat-card {
            width: 100%;
        }
        
        .purchase-meta {
            gap: 10px;
        }
    }
    
    /* Amélioration de l'espacement vertical */
    .section-header {
        margin-bottom: 3rem !important;
        margin-top: 1rem !important;
    }
    
    .purchase-card {
        margin-bottom: 1.5rem;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    .alert {
        margin-bottom: 2.5rem !important;
    }
</style>

<script>
    // Initialisation des animations au chargement de la page
    document.addEventListener('DOMContentLoaded', function() {
        const animateElements = document.querySelectorAll('[data-aos]');
        
        // Ajouter un délai progressif pour chaque élément
        let delay = 0;
        animateElements.forEach(function(element, index) {
            setTimeout(function() {
                element.classList.add('aos-animate');
            }, delay);
            delay += 100;
        });
        
        // Animation des cartes au survol
        const purchaseCards = document.querySelectorAll('.purchase-card');
        purchaseCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.classList.add('card-hover-effect');
            });
            card.addEventListener('mouseleave', function() {
                this.classList.remove('card-hover-effect');
            });
        });
    });
</script>

<?php include '../includes/footer.php'; ?> 

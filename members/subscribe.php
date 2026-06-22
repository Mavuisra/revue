<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est connecté avant tout traitement
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit();
}

require_once __DIR__ . '/../includes/PaymentGateway.php';

// Récupérer les plans d'abonnement depuis la base de données
try {
    $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY price ASC");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur récupération plans : " . $e->getMessage());
    $plans = [];
}

// Récupérer l'id d'un plan par son nom (insensible à la casse)
function getPlanIdByName(array $plans, string $targetName): int {
    foreach ($plans as $plan) {
        if (isset($plan['name']) && mb_strtolower(trim((string)$plan['name'])) === mb_strtolower(trim($targetName))) {
            return (int)$plan['id'];
        }
    }
    return 0;
}

// Récupérer le profil complet de l'utilisateur pour pré-remplir le formulaire
$currentUser = [];
try {
    $stmtUser = $pdo->prepare("SELECT username, email, full_name, phone, address FROM users WHERE id = ?");
    $stmtUser->execute([$_SESSION['user_id']]);
    $currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $e) {
    error_log("Erreur récupération profil : " . $e->getMessage());
}

// Extraire nom / prénom depuis full_name (séparé sur le premier espace)
$fullNameParts = explode(' ', trim((string)($currentUser['full_name'] ?? '')), 2);
$prefillPrenom = $fullNameParts[0] ?? '';
$prefillNom    = $fullNameParts[1] ?? '';
$prefillEmail  = $currentUser['email'] ?? ($_SESSION['user_email'] ?? '');
$prefillPhone  = $currentUser['phone'] ?? '';
$prefillAdress = $currentUser['address'] ?? '';

// Récupérer l'abonnement actif de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT as.*, sp.name as plan_name, sp.duration
        FROM active_subscriptions as
        JOIN subscription_plans sp ON as.plan_id = sp.id
        WHERE as.user_id = ? AND as.status = 'active'
        ORDER BY as.end_date DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $activeSubscription = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur récupération abonnement : " . $e->getMessage());
    $activeSubscription = null;
}

// Traitement du formulaire d'abonnement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $paymentGateway = new PaymentGateway($pdo);
        
        // Récupérer les données du formulaire
        $planId = (int)$_POST['plan_id'];
        $paymentMethod = $_POST['mode_paiement'];
        $period = $_POST['period'] ?? 'annuel'; // mensuel ou annuel
        
        // Calculer le montant en fonction de la période
        $plan = array_filter($plans, function($p) use ($planId) {
            return $p['id'] == $planId;
        });
        $plan = reset($plan);
        
        $amount = $period === 'mensuel' ? $plan['price'] : $plan['price'] * 12;
        
        // Initier le paiement selon la méthode choisie
        if ($paymentMethod === 'mobile_money') {
            $phoneNumber = $_POST['telephone'];
            $result = $paymentGateway->initiateMobileMoneyPayment($_SESSION['user_id'], $planId, $phoneNumber, $amount);
        } else if ($paymentMethod === 'carte_bancaire') {
            $cardDetails = [
                'number' => $_POST['card_number'],
                'expiry' => $_POST['card_expiry'],
                'cvv' => $_POST['card_cvv'],
                'name' => $_POST['card_name']
            ];
            $result = $paymentGateway->initiateVisaPayment($_SESSION['user_id'], $planId, $cardDetails, $amount);
        } else if ($paymentMethod === 'virement') {
            // Générer un numéro de référence pour le virement
            $reference = 'VIR-' . time() . '-' . $_SESSION['user_id'];
            $result = [
                'success' => true,
                'payment_url' => '/membre/details-virement?ref=' . $reference
            ];
        }
        
        if ($result['success']) {
            header('Location: ' . $result['payment_url']);
            exit();
        } else {
            $_SESSION['error_message'] = $result['error'];
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Une erreur est survenue lors du traitement du paiement.";
        error_log("Erreur paiement : " . $e->getMessage());
    }
}

$pageTitle = "Abonnement";

// Inclure le header après avoir défini toutes les variables et effectué les redirections
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    /* Animations */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }

    @keyframes pulse {
        0% { transform: scale(1); opacity: 0.8; }
        50% { transform: scale(1.05); opacity: 0.6; }
        100% { transform: scale(1); opacity: 0.8; }
    }

    .animate-float {
        animation: float 3s ease-in-out infinite;
    }

    .animate-pulse {
        animation: pulse 2s ease-in-out infinite;
    }

    .delay-1 {
        animation-delay: 1s;
    }

    /* Image hover effect */
    .img-container {
        transition: transform 0.3s ease-in-out;
    }

    .img-container:hover {
        transform: translateY(-5px);
    }
</style>

<main>
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show container mt-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show container mt-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($activeSubscription): ?>
        <div class="alert alert-info">
            <h4 class="alert-heading">Abonnement actif</h4>
            <p>Vous êtes actuellement abonné au plan "<?php echo htmlspecialchars($activeSubscription['plan_name']); ?>"</p>
            <p>Date d'expiration : <?php echo date('d/m/Y', strtotime($activeSubscription['end_date'])); ?></p>
        </div>
    <?php endif; ?>

    <section class="hero position-relative overflow-hidden" style="background-color: #009c3d; margin-top: -1px;">
        <!-- Patron d'arrière-plan -->
        <div class="position-absolute top-0 start-0 w-100 h-100" style="background-image: url('../assets/images/pattern-dot.png'); opacity: 0.1;"></div>
        
        <!-- Cercles décoratifs -->
        <div class="position-absolute top-0 start-0 translate-middle-y" data-aos="fade-right">
            <div class="rounded-circle animate-pulse" style="width: 300px; height: 300px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(4px);"></div>
        </div>
        <div class="position-absolute bottom-0 end-0 translate-middle-y" data-aos="fade-left">
            <div class="rounded-circle animate-float" style="width: 250px; height: 250px; background: linear-gradient(45deg, rgba(191, 229, 187, 0.1), rgba(191, 229, 187, 0.05)); filter: blur(3px);"></div>
        </div>

        <div class="container position-relative py-5">
            <div class="row align-items-center">
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="hero-content p-4">
                        <div class="mb-3 d-inline-block px-3 py-1 rounded-pill" style="background-color: rgba(191, 229, 187, 0.1); color: #bfe5bb;">
                            <i class="bi bi-star me-2"></i>Abonnement
                        </div>
                        <h1 class="display-4 mb-4 fw-bold" style="color: #bfe5bb;">Abonnez-vous à Congo-Afrique</h1>
                        <p class="lead mb-4" style="color: #bfe5bb;">Accédez à plus de 60 ans de réflexion sur le développement de la RDC et de l'Afrique</p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="#abonnement" class="btn btn-light btn-lg px-4">
                                S'abonner maintenant
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                            <a href="#tarifs" class="btn btn-outline-light btn-lg px-4">
                                Voir les tarifs
                                <i class="bi bi-list-ul ms-2"></i>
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
                            <img src="../assets/images/subscribe.png" alt="Abonnement" class="img-fluid" style="max-width: 400px; border-radius: 18px; transform-style: preserve-3d;" id="hero-image">
                        </div>
                        
                        <!-- Badges flottants -->
                        <div class="position-absolute animate-float" style="top: 20%; right: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-star-fill text-success"></i>
                        </div>
                        <div class="position-absolute animate-float delay-1" style="bottom: 20%; left: 5%; background-color: white; padding: 10px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                            <i class="bi bi-journal-text text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light" id="avantages">
        <div class="container">
            <h2 class="text-center mb-5">Pourquoi s'abonner ?</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="bi bi-journal-text display-4 text-primary"></i>
                            </div>
                            <h3 class="h5">Accès aux archives</h3>
                            <p class="text-muted">Consultez tous les numéros publiés depuis 1961</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="bi bi-download display-4 text-primary"></i>
                            </div>
                            <h3 class="h5">Téléchargement PDF</h3>
                            <p class="text-muted">Téléchargez les articles pour une lecture hors ligne</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="bi bi-bell display-4 text-primary"></i>
                            </div>
                            <h3 class="h5">Alertes nouveaux numéros</h3>
                            <p class="text-muted">Soyez informé des nouvelles publications</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5" id="tarifs">
        <div class="container">
            <div class="text-center mb-5">
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill mb-3">Nos offres</span>
                <h2 class="display-5 fw-bold mb-3">Choisissez votre formule</h2>
                <p class="lead text-muted mx-auto" style="max-width: 600px;">Découvrez nos différentes formules d'abonnement et choisissez celle qui correspond le mieux à vos besoins</p>
            </div>

            <!-- Toggle annuel/mensuel -->
            <div class="text-center mb-5">
                <div class="pricing-toggle d-inline-flex align-items-center bg-light rounded-pill p-2">
                    <button class="btn btn-primary rounded-pill px-4 active" data-period="monthly">Mensuel</button>
                    <button class="btn rounded-pill px-4" data-period="yearly">
                        Annuel
                        <span class="badge bg-success ms-2">-30%</span>
                    </button>
                </div>
            </div>

            <div class="row justify-content-center g-4">
                <!-- Abonnement Ordinaire -->
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 border-0 shadow-sm hover-shadow pricing-card">
                        <div class="position-relative">
                            <div class="card-body p-4">
                                <div class="text-center mb-4">
                                    <div class="pricing-icon mb-3">
                                        <i class="bi bi-book display-6 text-primary"></i>
                                    </div>
                                    <h3 class="h4 mb-3">Ordinaire</h3>
                                    <div class="pricing-value">
                                        <div class="monthly-price">
                                            <span class="display-5 fw-bold text-dark">10</span>
                                            <span class="h5 text-muted">USD</span>
                                            <span class="text-muted fs-6 d-block">par mois</span>
                                        </div>
                                        <div class="yearly-price d-none">
                                            <span class="display-5 fw-bold text-dark">70</span>
                                            <span class="h5 text-muted">USD</span>
                                            <span class="text-muted fs-6 d-block">par an</span>
                                            <div class="savings-badge mt-2">
                                                <span class="badge bg-success">Économisez 50 USD</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <ul class="list-unstyled mb-4">
                                    <li class="mb-3 d-flex align-items-center">
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <span>Accès à tous les numéros</span>
                                    </li>
                                    <li class="mb-3 d-flex align-items-center">
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <span>Téléchargement PDF</span>
                                    </li>
                                    <li class="mb-3 d-flex align-items-center">
                                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                                        <span>Alertes nouveaux numéros</span>
                                    </li>
                                </ul>
                                <a href="#abonnement" class="btn btn-outline-primary w-100 rounded-pill btn-choose-plan" data-plan-id="<?php echo getPlanIdByName($plans, 'Ordinaire'); ?>" data-plan-type="ordinaire" data-period="mensuel">
                                    Choisir ce plan
                                    <i class="bi bi-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Abonnement Institution -->
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 border-primary pricing-card popular">
                        <div class="card-body p-4">
                            <div class="popular-badge">
                                <span class="badge bg-primary rounded-pill px-3 py-2">
                                    <i class="bi bi-star-fill me-1"></i>
                                    Recommandé
                                </span>
                            </div>
                            <div class="text-center mb-4">
                                <div class="pricing-icon mb-3">
                                    <i class="bi bi-building display-6 text-primary"></i>
                                </div>
                                <h3 class="h4 mb-3">Institution</h3>
                                <div class="pricing-value">
                                    <span class="display-5 fw-bold text-primary">100</span>
                                    <span class="h5 text-muted">USD</span>
                                    <span class="text-muted fs-6 d-block">par an</span>
                                </div>
                            </div>
                            <ul class="list-unstyled mb-4">
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Tous les avantages Ordinaire</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Accès multi-utilisateurs</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Support prioritaire</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Archives complètes</span>
                                </li>
                            </ul>
                            <a href="#abonnement" class="btn btn-primary w-100 rounded-pill btn-choose-plan" data-plan-id="<?php echo getPlanIdByName($plans, 'Institution'); ?>" data-plan-type="institution" data-period="annuel">
                                Choisir ce plan
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Abonnement Soutien -->
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 border-0 shadow-sm hover-shadow pricing-card">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <div class="pricing-icon mb-3">
                                    <i class="bi bi-heart display-6 text-primary"></i>
                                </div>
                                <h3 class="h4 mb-3">Soutien</h3>
                                <div class="pricing-value">
                                    <span class="display-5 fw-bold text-dark">150</span>
                                    <span class="h5 text-muted">USD</span>
                                    <span class="text-muted fs-6 d-block">par an</span>
                                </div>
                            </div>
                            <ul class="list-unstyled mb-4">
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Tous les avantages Institution</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Mention spéciale</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Support dédié</span>
                                </li>
                            </ul>
                            <a href="#abonnement" class="btn btn-outline-primary w-100 rounded-pill btn-choose-plan" data-plan-id="<?php echo getPlanIdByName($plans, 'Soutien'); ?>" data-plan-type="soutien" data-period="annuel">
                                Choisir ce plan
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Abonnement Honneur -->
                <div class="col-lg-3 col-md-6">
                    <div class="card h-100 border-0 shadow-sm hover-shadow pricing-card premium">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <div class="pricing-icon mb-3">
                                    <i class="bi bi-award display-6 text-warning"></i>
                                </div>
                                <h3 class="h4 mb-3" style="color: #B8860B;">Honneur</h3>
                                <div class="pricing-value">
                                    <span class="display-5 fw-bold" style="color: #B8860B;">200</span>
                                    <span class="h5 text-muted">USD</span>
                                    <span class="text-muted fs-6 d-block">par an</span>
                                </div>
                            </div>
                            <ul class="list-unstyled mb-4">
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Tous les avantages Soutien</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Statut membre d'honneur</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Invitations événements</span>
                                </li>
                                <li class="mb-3 d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    <span>Éditions spéciales</span>
                                </li>
                            </ul>
                            <a href="#abonnement" class="btn btn-outline-warning w-100 rounded-pill btn-choose-plan" style="border-color: #B8860B; color: #B8860B;" data-plan-id="<?php echo getPlanIdByName($plans, 'Honneur'); ?>" data-plan-type="honneur" data-period="annuel">
                                Choisir ce plan
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Prix au numéro -->
            <div class="text-center mt-5">
                <div class="d-inline-block bg-light rounded-pill px-4 py-3">
                    <span class="me-3">Achat au numéro disponible</span>
                    <span class="h5 mb-0 text-primary me-3">10 USD</span>
                    <a href="#abonnement" class="btn btn-sm btn-primary rounded-pill px-4 btn-choose-plan" data-plan-id="<?php echo getPlanIdByName($plans, 'Ordinaire'); ?>" data-plan-type="ordinaire" data-period="mensuel">
                        Acheter
                        <i class="bi bi-cart ms-2"></i>
                    </a>
                </div>
            </div>
        </div>

        <style>
        .pricing-card {
            transition: all 0.3s ease;
            border-radius: 15px;
        }

        .pricing-card:hover {
            transform: translateY(-5px);
        }

        .pricing-card.popular {
            position: relative;
            border-width: 2px;
            transform: scale(1.05);
        }

        .pricing-card.popular:hover {
            transform: scale(1.05) translateY(-5px);
        }

        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
        }

        .pricing-icon {
            width: 70px;
            height: 70px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(var(--bs-primary-rgb), 0.1);
            border-radius: 50%;
            margin-bottom: 1rem;
        }

        .pricing-toggle .btn {
            transition: all 0.3s ease;
        }

        .pricing-toggle .btn.active {
            font-weight: 600;
        }

        .pricing-toggle .btn:not(.active) {
            background: transparent;
            color: var(--bs-body-color);
        }

        .premium {
            background: linear-gradient(145deg, rgba(255,215,0,0.1) 0%, rgba(255,255,255,1) 100%);
        }
        </style>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButtons = document.querySelectorAll('.pricing-toggle button');
            const monthlyPrices = document.querySelectorAll('.monthly-price');
            const yearlyPrices = document.querySelectorAll('.yearly-price');

            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    toggleButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');

                    if (this.dataset.period === 'monthly') {
                        monthlyPrices.forEach(price => price.classList.remove('d-none'));
                        yearlyPrices.forEach(price => price.classList.add('d-none'));
                    } else {
                        monthlyPrices.forEach(price => price.classList.add('d-none'));
                        yearlyPrices.forEach(price => price.classList.remove('d-none'));
                    }
                });
            });
        });
        </script>
    </section>

    <section class="py-5 bg-light" id="abonnement">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow">
                        <div class="card-body">
                            <h2 class="card-title text-center mb-4">Formulaire d'Abonnement</h2>
                            <?php if ($prefillPrenom || $prefillNom || $prefillEmail): ?>
                            <div class="alert alert-info d-flex align-items-center py-2 mb-3">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                <small>Vos informations ont été pré-remplies depuis votre profil. Vous pouvez les modifier si nécessaire.</small>
                            </div>
                            <?php endif; ?>
                            <form action="/membre/traiter-abonnement" method="POST" class="needs-validation" novalidate>
                                <input type="hidden" name="plan_id" id="selected_plan_id">
                                <input type="hidden" name="period" id="selected_period">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="nom" class="form-label">Nom</label>
                                        <input type="text" class="form-control" id="nom" name="nom" required
                                               value="<?php echo htmlspecialchars($prefillNom, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="prenom" class="form-label">Prénom</label>
                                        <input type="text" class="form-control" id="prenom" name="prenom" required
                                               value="<?php echo htmlspecialchars($prefillPrenom, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" required
                                               value="<?php echo htmlspecialchars($prefillEmail, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="telephone" class="form-label">Téléphone</label>
                                        <input type="tel" class="form-control" id="telephone" name="telephone"
                                               value="<?php echo htmlspecialchars($prefillPhone, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="col-12">
                                        <label for="adresse" class="form-label">Adresse de livraison</label>
                                        <textarea class="form-control" id="adresse" name="adresse" rows="3" required><?php echo htmlspecialchars($prefillAdress, ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="pays" class="form-label">Pays</label>
                                        <select class="form-select" id="pays" name="pays" required>
                                            <option value="">Choisir...</option>
                                            <option value="RDC">RD Congo</option>
                                            <option value="autres_afrique">Autres pays d'Afrique</option>
                                            <option value="amerique_asie">Amérique & Asie</option>
                                            <option value="europe">Europe</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="type_abonnement" class="form-label">Type d'abonnement</label>
                                        <select class="form-select" id="type_abonnement" name="type_abonnement" required>
                                            <option value="">Choisir...</option>
                                            <option value="ordinaire">Ordinaire</option>
                                            <option value="institution">Institution</option>
                                            <option value="soutien">Soutien</option>
                                            <option value="honneur">Honneur</option>
                                        </select>
                                        <div id="plan_selected_badge" class="mt-2 d-none">
                                            <span class="badge bg-success fs-6 px-3 py-2">
                                                <i class="bi bi-check-circle-fill me-1"></i>
                                                Plan sélectionné : <span id="plan_selected_label"></span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label for="mode_paiement" class="form-label">Mode de paiement</label>
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="mode_paiement" id="mobile_money" value="mobile_money" required>
                                                    <label class="form-check-label" for="mobile_money">
                                                        Mobile Money
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="mode_paiement" id="carte_bancaire" value="carte_bancaire">
                                                    <label class="form-check-label" for="carte_bancaire">
                                                        Carte bancaire
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="mode_paiement" id="virement" value="virement">
                                                    <label class="form-check-label" for="virement">
                                                        Virement bancaire
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg w-100">S'abonner maintenant</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <h2 class="mb-4">Besoin d'aide ?</h2>
                    <p class="lead mb-4">Notre équipe est à votre disposition pour répondre à toutes vos questions</p>
                    <div class="row g-4 justify-content-center">
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-envelope-fill text-primary fs-2"></i>
                            </div>
                            <h3 class="h5">Email</h3>
                            <p class="mb-0">congoafrique2@gmail.com</p>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-telephone-fill text-primary fs-2"></i>
                            </div>
                            <h3 class="h5">Téléphone</h3>
                            <p class="mb-0">+243 81 123 4567</p>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <i class="bi bi-geo-alt-fill text-primary fs-2"></i>
                            </div>
                            <h3 class="h5">Adresse</h3>
                            <p class="mb-0">CEPAS, Kinshasa, RDC</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
// Validation du formulaire
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()

// Mise à jour dynamique du prix en fonction du pays et du type d'abonnement
document.getElementById('pays').addEventListener('change', updatePrice)
document.getElementById('type_abonnement').addEventListener('change', updatePrice)

function updatePrice() {
    const pays = document.getElementById('pays').value
    const type = document.getElementById('type_abonnement').value
    let prix = 0

    if (pays === 'RDC') {
        switch(type) {
            case 'ordinaire': prix = 70; break
            case 'institution': prix = 100; break
            case 'soutien': prix = 150; break
            case 'honneur': prix = 200; break
        }
    } else if (pays === 'autres_afrique') {
        if (type === 'ordinaire') prix = 130
    } else if (pays === 'amerique_asie') {
        if (type === 'ordinaire') prix = 230
    } else if (pays === 'europe') {
        if (type === 'ordinaire') prix = 130
    }

    // Afficher le prix si un élément avec l'ID 'prix' existe
    const prixElement = document.getElementById('prix')
    if (prixElement) {
        prixElement.textContent = prix > 0 ? `${prix} ${pays === 'europe' ? 'EUR' : 'USD'}` : '-'
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const mensuelBtn = document.getElementById('mensuel');
    const annuelBtn = document.getElementById('annuel');
    const priceMonthly = document.querySelector('.price-monthly');
    const priceYearly = document.querySelector('.price-yearly');

    mensuelBtn.addEventListener('change', function() {
        priceMonthly.classList.remove('d-none');
        priceYearly.classList.add('d-none');
    });

    annuelBtn.addEventListener('change', function() {
        priceMonthly.classList.add('d-none');
        priceYearly.classList.remove('d-none');
    });
});

document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const targetId = this.getAttribute('href').substring(1);
        const targetElement = document.getElementById(targetId);
        
        if (targetElement) {
            targetElement.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

function scrollToElement(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        const headerHeight = 100; // Ajustez selon la hauteur de votre header
        const elementPosition = element.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - headerHeight;

        window.scrollTo({
            top: offsetPosition,
            behavior: 'smooth'
        });
    }
}

// Gestion de la sélection du plan
document.querySelectorAll('.btn-choose-plan').forEach(button => {
    button.addEventListener('click', function() {
        const planId = this.dataset.planId || '';
        const planType = this.dataset.planType || '';
        let period = this.dataset.period || 'annuel';

        // Pour le plan ordinaire, suivre le toggle actif mensuel/annuel
        if (planType === 'ordinaire') {
            const activeToggle = document.querySelector('.pricing-toggle button.active');
            if (activeToggle) {
                period = activeToggle.dataset.period === 'monthly' ? 'mensuel' : 'annuel';
            }
        }

        const hiddenPlanInput  = document.getElementById('selected_plan_id');
        const hiddenPeriodInput = document.getElementById('selected_period');
        const typeSelect       = document.getElementById('type_abonnement');
        const badge            = document.getElementById('plan_selected_badge');
        const badgeLabel       = document.getElementById('plan_selected_label');

        if (hiddenPlanInput)  hiddenPlanInput.value  = planId;
        if (hiddenPeriodInput) hiddenPeriodInput.value = period;
        if (typeSelect && planType) typeSelect.value = planType;

        // Afficher le badge de confirmation du plan choisi
        if (badge && badgeLabel && planType) {
            const labels = {
                ordinaire:   'Ordinaire',
                institution: 'Institution',
                soutien:     'Soutien',
                honneur:     'Honneur'
            };
            badgeLabel.textContent = (labels[planType] || planType) + ' (' + period + ')';
            badge.classList.remove('d-none');
        }

        // Scroll vers le formulaire et focus sur le champ téléphone (ou nom si vide)
        setTimeout(() => {
            const section = document.getElementById('abonnement');
            if (section) {
                const offsetTop = section.getBoundingClientRect().top + window.pageYOffset - 80;
                window.scrollTo({ top: offsetTop, behavior: 'smooth' });
            }
            setTimeout(() => {
                const tel = document.getElementById('telephone');
                const nom = document.getElementById('nom');
                // Focus sur téléphone si vide, sinon sur nom si vide, sinon adresse
                if (tel && !tel.value) { tel.focus(); }
                else if (nom && !nom.value) { nom.focus(); }
                else {
                    const adresse = document.getElementById('adresse');
                    if (adresse && !adresse.value) adresse.focus();
                }
            }, 500);
        }, 100);
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const heroImage = document.getElementById('hero-image');
    const container = heroImage.parentElement;
    
    container.addEventListener('mousemove', (e) => {
        const rect = container.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const moveX = (x - centerX) / centerX * 15;
        const moveY = (y - centerY) / centerY * 15;
        
        heroImage.style.transform = `perspective(1000px) rotateY(${moveX}deg) rotateX(${-moveY}deg) scale3d(1.1, 1.1, 1.1)`;
    });
    
    container.addEventListener('mouseleave', () => {
        heroImage.style.transform = 'perspective(1000px) rotateY(0) rotateX(0) scale3d(1, 1, 1)';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?> 
<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/PaymentGateway.php';
require_once __DIR__ . '/../src/Mailer.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit();
}

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /membre/abonnement');
    exit();
}

try {
    // Valider les données du formulaire
    $required_fields = ['nom', 'prenom', 'email', 'adresse', 'pays', 'type_abonnement', 'mode_paiement'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Le champ $field est requis.");
        }
    }

    // Récupérer les données du formulaire
    $planId         = (int)($_POST['plan_id'] ?? 0);
    $period         = trim((string)($_POST['period'] ?? 'annuel'));
    $paymentMethod  = trim((string)($_POST['mode_paiement'] ?? ''));
    $nom            = trim((string)($_POST['nom'] ?? ''));
    $prenom         = trim((string)($_POST['prenom'] ?? ''));
    $email          = trim((string)($_POST['email'] ?? ''));
    $telephone      = trim((string)($_POST['telephone'] ?? ''));
    $adresse        = trim((string)($_POST['adresse'] ?? ''));
    $pays           = trim((string)($_POST['pays'] ?? ''));
    $typeAbonnement = trim((string)($_POST['type_abonnement'] ?? ''));

    // Récupérer les détails du plan — chercher d'abord par id, puis par name/type
    $plan = null;

    if ($planId > 0) {
        $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Fallback : chercher par name uniquement (pas de colonne 'type' dans la table)
    if (!$plan && $typeAbonnement !== '') {
        $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) LIMIT 1");
        $stmt->execute([$typeAbonnement]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Dernier recours : correspondance partielle sur le nom
    if (!$plan && $typeAbonnement !== '') {
        $allPlans = $pdo->query("SELECT * FROM subscription_plans ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
        $tAbo = mb_strtolower($typeAbonnement);
        foreach ($allPlans as $p) {
            $pName = mb_strtolower(trim((string)($p['name'] ?? '')));
            if (str_contains($pName, $tAbo) || str_contains($tAbo, $pName)) {
                $plan = $p;
                break;
            }
        }
    }

    if (!$plan) {
        // Utiliser des tarifs fixes si la table ne contient pas les bons noms
        $tarifsFixes = [
            'ordinaire'   => ['id' => 0, 'name' => 'Ordinaire',   'price' => 10],
            'institution' => ['id' => 0, 'name' => 'Institution',  'price' => 100],
            'soutien'     => ['id' => 0, 'name' => 'Soutien',      'price' => 150],
            'honneur'     => ['id' => 0, 'name' => 'Honneur',      'price' => 200],
        ];
        $plan = $tarifsFixes[mb_strtolower($typeAbonnement)] ?? null;
    }

    if (!$plan) {
        throw new Exception("Type d'abonnement non reconnu : \"" . htmlspecialchars($typeAbonnement) . "\". Veuillez sélectionner un plan valide.");
    }

    // Calculer le montant en fonction de la période
    $amount = $period === 'mensuel' ? (float)$plan['price'] : (float)$plan['price'] * 12;
    $planName = $plan['name'] ?? ucfirst($typeAbonnement);
    $planDbId = (int)($plan['id'] ?? 0); // 0 = plan non enregistré en BD

    // ── Envoyer la notification email à l'administrateur (toujours, non bloquant) ──
    try {
        $content = '<h2 style="color:#009d3d;">Nouvelle demande d\'abonnement</h2>'
            . '<table style="border-collapse:collapse;width:100%;">'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Nom complet</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars(trim($prenom . ' ' . $nom), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Email</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Téléphone</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars($telephone ?: 'Non renseigné', ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Pays</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars($pays, ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Adresse</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . nl2br(htmlspecialchars($adresse, ENT_QUOTES, 'UTF-8')) . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Plan</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars($planName, ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Période</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars($period, ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Mode de paiement</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:6px 12px;border-bottom:1px solid #eee;"><strong>Montant</strong></td><td style="padding:6px 12px;border-bottom:1px solid #eee;">' . number_format($amount, 2) . ' USD</td></tr>'
            . '<tr><td style="padding:6px 12px;"><strong>Date</strong></td><td style="padding:6px 12px;">' . date('d/m/Y H:i:s') . '</td></tr>'
            . '</table>';

        $mailer = new \App\Mailer();
        $mailer->sendEmail('isramavu@gmail.com', "Nouvelle demande d'abonnement — " . $planName, 'custom', ['content' => $content], 'Admin Congo-Afrique');
    } catch (\Throwable $mailError) {
        error_log("Notification abonnement non envoyée : " . $mailError->getMessage());
    }

    // ── Traitement du paiement ──
    // Si le plan n'existe pas en BD (planDbId = 0), on bypasse le PaymentGateway
    // et on traite manuellement (virement / demande manuelle).
    if ($planDbId <= 0) {
        $reference = 'ABO-' . strtoupper(substr($typeAbonnement, 0, 3)) . '-' . time() . '-' . $_SESSION['user_id'];
        $_SESSION['success_message'] = "Votre demande d'abonnement <strong>" . htmlspecialchars($planName) . "</strong> a bien été enregistrée. "
            . "Notre équipe vous contactera à l'adresse <strong>" . htmlspecialchars($email) . "</strong> pour finaliser le paiement. "
            . "Référence : <code>" . $reference . "</code>";
        header('Location: /membre/abonnement');
        exit();
    }

    // Plan trouvé en BD → utiliser le PaymentGateway normalement
    $paymentGateway = new PaymentGateway($pdo);

    switch ($paymentMethod) {
        case 'mobile_money':
            if (empty($_POST['telephone'])) {
                throw new Exception("Le numéro de téléphone est requis pour le paiement Mobile Money.");
            }
            $result = $paymentGateway->initiateMobileMoneyPayment($_SESSION['user_id'], $planDbId, $_POST['telephone']);
            break;

        case 'carte_bancaire':
            foreach (['card_number', 'card_expiry', 'card_cvv', 'card_name'] as $field) {
                if (empty($_POST[$field])) throw new Exception("Les informations de carte sont incomplètes.");
            }
            $result = $paymentGateway->initiateVisaPayment($_SESSION['user_id'], $planDbId, [
                'number' => $_POST['card_number'],
                'expiry' => $_POST['card_expiry'],
                'cvv'    => $_POST['card_cvv'],
                'name'   => $_POST['card_name'],
            ]);
            break;

        case 'virement':
            $reference = 'VIR-' . time() . '-' . $_SESSION['user_id'];
            $result = ['success' => true, 'payment_url' => '/membre/details-virement?ref=' . $reference];
            break;

        default:
            throw new Exception("Mode de paiement non supporté.");
    }

    if ($result['success']) {
        header('Location: ' . $result['payment_url']);
        exit();
    } else {
        throw new Exception($result['error'] ?? "Une erreur est survenue lors du traitement du paiement.");
    }

} catch (Exception $e) {
    $_SESSION['error_message'] = $e->getMessage();
    header('Location: /membre/abonnement');
    exit();
} 
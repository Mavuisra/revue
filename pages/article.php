<?php
// Démarrer la session et faire les vérifications au tout début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Définir le chemin de base
$root_path = dirname(__DIR__);

// Inclure les fichiers dans le bon ordre
require_once $root_path . '/config/constants.php';
require_once $root_path . '/config/database.php';
require_once $root_path . '/includes/env.php';
require_once $root_path . '/config/config.php';
require_once $root_path . '/includes/functions.php';
require_once $root_path . '/vendor/autoload.php';

// Classe de paiement intégrée directement
class ArticlePaymentSystem {
    private $pdo;
    private $article_id;
    private $user_id;
    private $amount = 2;
    private $merchantId;
    private $token;
    private $mobileMoneyUrl = 'https://backend.flexpay.cd/api/rest/v1/paymentService';
    private $cardPaymentUrl = 'https://cardpayment.flexpay.cd/v1.1/pay';
    private $checkTransactionUrl = 'https://backend.flexpay.cd/api/rest/v1/check/';

    public function __construct($pdo, $article_id, $user_id = null) {
        $this->pdo = $pdo;
        $this->article_id = $article_id;
        $this->user_id = $user_id;
        
        // Vérifier la structure de la table
        $this->checkTableStructure();
        
        // Log pour debug de l'initialisation
        error_log("Initialisation FlexPay - Vérification des variables d'environnement");
        error_log("FLEXPAY_MERCHANT_ID: " . (isset($_ENV['FLEXPAY_MERCHANT_ID']) ? 'défini' : 'non défini'));
        error_log("FLEXPAY_TOKEN: " . (isset($_ENV['FLEXPAY_TOKEN']) ? 'défini' : 'non défini'));
        
        // Récupérer les identifiants FlexPay
        $this->merchantId = $_ENV['FLEXPAY_MERCHANT_ID'] ?? getenv('FLEXPAY_MERCHANT_ID');
        $this->token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');

        // Log des valeurs récupérées
        error_log("MerchantID récupéré: " . (!empty($this->merchantId) ? $this->merchantId : 'vide'));
        error_log("Token récupéré: " . (!empty($this->token) ? 'présent' : 'vide'));

        if (empty($this->merchantId) || empty($this->token)) {
            throw new Exception("Configuration FlexPay manquante. Veuillez vérifier les variables d'environnement.");
        }
    }

    private function checkTableStructure() {
        try {
            // Vérifier si la colonne flexpay_response existe
            $stmt = $this->pdo->query("SHOW COLUMNS FROM article_purchases LIKE 'flexpay_response'");
            if ($stmt->rowCount() === 0) {
                error_log(" La colonne flexpay_response n'existe pas, création en cours...");
                
                // Ajouter la colonne flexpay_response
                $this->pdo->exec("
                    ALTER TABLE article_purchases 
                    ADD COLUMN flexpay_response TEXT NULL AFTER order_number
                ");
                
                error_log("âÂÂ Colonne flexpay_response ajoutée avec succès");
            }
            
            // Noter que nous n'avons plus besoin de la colonne provider_order_number
            // car nous utilisons désormais directement l'orderNumber de FlexPay
            
        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la vérification de la structure de la table: " . $e->getMessage());
            throw new Exception("Erreur lors de la vérification de la structure de la table: " . $e->getMessage());
        }
    }

    public function checkPurchase() {
        try {
            error_log("ðÂÂÂ Vérification d'achat pour user_id: " . $this->user_id . " et article_id: " . $this->article_id);
            
            // Récupérer le dernier ordre d'achat pour cet utilisateur et cet article
            $stmt = $this->pdo->prepare("
                SELECT order_number FROM article_purchases 
                WHERE user_id = ? 
                AND article_id = ? 
                ORDER BY created_at DESC
                LIMIT 1
            ");
            
            $stmt->execute([$this->user_id, $this->article_id]);
            $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($purchase && !empty($purchase['order_number'])) {
                // Vérifier directement auprès de FlexPay
                $result = $this->checkTransactionStatus($purchase['order_number']);
                
                // Si la transaction existe et a le statut 0 (réussi)
                if ($result['success'] && isset($result['transaction']) && $result['transaction']['status'] === '0') {
                    error_log("âÂÂ Paiement vérifié via API FlexPay avec statut: " . $result['transaction']['status']);
                    return true;
                }
            }

            error_log("âÂÂ Aucun paiement valide trouvé via API FlexPay");
            return false;

        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la vérification de l'achat: " . $e->getMessage());
            return false;
        }
    }

    public function checkPendingPayment() {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM article_purchases 
                WHERE user_id = ? AND article_id = ? AND status = 'pending'
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$this->user_id, $this->article_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Erreur lors de la vérification du paiement en attente: " . $e->getMessage());
            return false;
        }
    }

    public function createPayment() {
        try {
            // Génération d'une référence unique
            $timestamp = time();
            $articleId = str_pad($this->article_id, 4, '0', STR_PAD_LEFT);
            $reference = "CA" . $articleId . substr($timestamp, -6);

            // Récupérer le numéro de téléphone
            $phone = $this->getUserPhone();
            if (empty($phone)) {
                return [
                    'success' => false,
                    'message' => "Votre numéro de téléphone est nécessaire pour le paiement."
                ];
            }

            // Préparer les données pour FlexPay selon la documentation
            $data = [
                "merchant" => $this->merchantId,
                "amount" => $this->amount,
                "currency" => "USD",
                "reference" => $reference,
                "phone" => $phone,
                "description" => "Achat de l'article " . $this->article_id,
                "callbackUrl" => "https://" . $_SERVER['HTTP_HOST'] . "/callback.php",
                "type" => 1,
            ];

            // Appel à l'API FlexPay
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $this->mobileMoneyUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($data),
                CURLOPT_HTTPHEADER => [
                    "Authorization: " . $this->token,
                    "Content-Type: application/json"
                ]
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Log de la réponse
            error_log("ðÂÂ¥ Réponse FlexPay - Code HTTP: " . $httpCode);
            error_log("ðÂÂ¥ Réponse FlexPay - Contenu: " . $response);

            $result = json_decode($response, true);

            // Vérification de la réponse selon la documentation
            if ($result['code'] === '0') {
                // Récupérer le orderNumber renvoyé par FlexPay
                $flexPayOrderNumber = $result['orderNumber'] ?? $result['order_number'] ?? null;
                
                if (empty($flexPayOrderNumber)) {
                    error_log("Aucun orderNumber renvoyé par FlexPay");
                    return [
                        'success' => false,
                        'message' => "Impossible de récupérer l'identifiant de transaction."
                    ];
                }
                
                // Enregistrer la réponse dans la base de données avec le montant
                $stmt = $this->pdo->prepare("
                    INSERT INTO article_purchases (
                        user_id, 
                        article_id, 
                        order_number,
                        amount,
                        currency,
                        flexpay_response,
                        status,
                        created_at,
                        updated_at
                    ) VALUES (?, ?, ?, ?, 'USD', ?, 'pending', NOW(), NOW())
                ");
                
                $stmt->execute([
                    $this->user_id,
                    $this->article_id,
                    $flexPayOrderNumber,
                    $this->amount, // Inclure le montant
                    $response
                ]);

                error_log("✅ Réponse FlexPay enregistrée avec orderNumber: " . $flexPayOrderNumber);
                
                // Chercher l'URL de paiement dans différentes clés possibles
                // FlexPay DOIT retourner l'URL directement - ne pas la construire
                $paymentUrl = $result['payment_url'] ?? 
                             $result['url'] ?? 
                             $result['paymentUrl'] ?? 
                             $result['payment-url'] ?? 
                             $result['checkout_url'] ?? 
                             null;
                
                // Log détaillé de la réponse complète pour déboguer
                error_log("📋 Réponse complète FlexPay: " . json_encode($result, JSON_PRETTY_PRINT));
                error_log("📋 URL de paiement trouvée: " . ($paymentUrl ?? 'NULL'));
                
                // NE PAS construire l'URL - FlexPay doit la fournir
                // Si aucune URL n'est fournie, c'est une erreur de configuration côté FlexPay
                if (empty($paymentUrl)) {
                    error_log("⚠️ ATTENTION: FlexPay n'a pas retourné d'URL de paiement dans la réponse");
                    error_log("⚠️ Structure de la réponse: " . print_r($result, true));
                }

                return [
                    'success' => true,
                    'payment_url' => $paymentUrl, // Peut être null si FlexPay ne la retourne pas
                    'reference' => $reference,
                    'orderNumber' => $flexPayOrderNumber
                ];
            } else {
                error_log("âÂÂ Erreur FlexPay: " . ($result['message'] ?? 'Erreur inconnue'));
                return [
                    'success' => false,
                    'message' => $result['message'] ?? "Une erreur est survenue lors du paiement."
                ];
            }

        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la création du paiement: " . $e->getMessage());
            return [
                'success' => false,
                'message' => "Erreur technique: " . $e->getMessage()
            ];
        }
    }

    public function createCardPayment() {
        try {
            // Génération d'une référence unique
            $timestamp = time();
            $articleId = str_pad($this->article_id, 4, '0', STR_PAD_LEFT);
            $reference = "CA" . $articleId . substr($timestamp, -6);

            // Construire les URLs de redirection - à mettre à jour avec orderNumber une fois reçu
            $baseUrl = "https://" . $_SERVER['HTTP_HOST'];
            $callbackBaseUrl = $baseUrl . "/callback.php?reference=" . urlencode($reference);
            $approveBaseUrl = $baseUrl . "/paiement_success.php?reference=" . urlencode($reference);
            $cancelBaseUrl = $baseUrl . "/paiement_cancel.php?reference=" . urlencode($reference);
            $declineBaseUrl = $baseUrl . "/paiement_decline.php?reference=" . urlencode($reference);

            // Préparer les données pour FlexPay selon la documentation
            $data = [
                "merchant" => $this->merchantId,
                "amount" => $this->amount,
                "currency" => "USD",
                "reference" => $reference,
                "description" => "Achat de l'article " . $this->article_id,
                "callback_url" => $callbackBaseUrl,
                "approve_url" => $approveBaseUrl,
                "cancel_url" => $cancelBaseUrl,
                "decline_url" => $declineBaseUrl,
                "authorization" => $this->token
            ];

            // Appel à l'API FlexPay
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $this->cardPaymentUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($data),
                CURLOPT_HTTPHEADER => [
                    "Content-Type: application/json"
                ]
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Log de la réponse
            error_log("ðÂÂ¥ Réponse FlexPay - Code HTTP: " . $httpCode);
            error_log("ðÂÂ¥ Réponse FlexPay - Contenu: " . $response);

            $result = json_decode($response, true);

            // Vérification de la réponse selon la documentation
            if ($result['code'] === '0') {
                // Récupérer le orderNumber renvoyé par FlexPay
                $flexPayOrderNumber = $result['orderNumber'] ?? $result['order_number'] ?? null;
                
                if (empty($flexPayOrderNumber)) {
                    error_log("âÂï¸Â Aucun orderNumber renvoyé par FlexPay");
                    return [
                        'success' => false,
                        'message' => "Impossible de récupérer l'identifiant de transaction."
                    ];
                }
                
                // Enregistrer la réponse dans la base de données avec le montant
                $stmt = $this->pdo->prepare("
                    INSERT INTO article_purchases (
                        user_id, 
                        article_id, 
                        order_number,
                        amount,
                        currency,
                        flexpay_response,
                        status,
                        created_at,
                        updated_at
                    ) VALUES (?, ?, ?, ?, 'USD', ?, 'pending', NOW(), NOW())
                ");
                
                $stmt->execute([
                    $this->user_id,
                    $this->article_id,
                    $flexPayOrderNumber,
                    $this->amount, // Inclure le montant
                    $response
                ]);

                error_log("✅ Réponse FlexPay enregistrée avec orderNumber: " . $flexPayOrderNumber);
                
                // Chercher l'URL de paiement dans différentes clés possibles pour les cartes
                // FlexPay DOIT retourner l'URL directement - ne pas la construire
                $paymentUrl = $result['url'] ?? 
                             $result['payment_url'] ?? 
                             $result['paymentUrl'] ?? 
                             $result['payment-url'] ?? 
                             $result['checkout_url'] ?? 
                             null;
                
                // Log détaillé de la réponse complète pour déboguer
                error_log("📋 Réponse complète FlexPay (carte): " . json_encode($result, JSON_PRETTY_PRINT));
                error_log("📋 URL de paiement trouvée: " . ($paymentUrl ?? 'NULL'));
                
                // NE PAS construire l'URL - FlexPay doit la fournir
                // Si aucune URL n'est fournie, c'est une erreur de configuration côté FlexPay
                if (empty($paymentUrl)) {
                    error_log("⚠️ ATTENTION: FlexPay n'a pas retourné d'URL de paiement dans la réponse (carte)");
                    error_log("⚠️ Structure de la réponse: " . print_r($result, true));
                }

                return [
                    'success' => true,
                    'payment_url' => $paymentUrl, // Peut être null si FlexPay ne la retourne pas
                    'reference' => $reference,
                    'orderNumber' => $flexPayOrderNumber
                ];
            } else {
                error_log("âÂÂ Erreur FlexPay: " . ($result['message'] ?? 'Erreur inconnue'));
                return [
                    'success' => false,
                    'message' => $result['message'] ?? "Une erreur est survenue lors du paiement."
                ];
            }

        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la création du paiement par carte: " . $e->getMessage());
            return [
                'success' => false,
                'message' => "Erreur technique: " . $e->getMessage()
            ];
        }
    }

    public function checkTransactionStatus($orderNumber) {
        try {
            error_log("ðÂÂÂ Vérification du statut pour orderNumber FlexPay: " . $orderNumber);
            
            // URL avec l'orderNumber directement dans le chemin
            $url = $this->checkTransactionUrl . $orderNumber;
            
            // Appel à l'API FlexPay en GET (sans payload)
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPGET => true, // Explicitement spécifier GET
                CURLOPT_HTTPHEADER => [
                    "Authorization: " . $this->token,
                    "Content-Type: application/json"
                ]
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Log de la réponse
            error_log("ðÂÂ¥ Réponse FlexPay - Code HTTP: " . $httpCode);
            error_log("ðÂÂ¥ Réponse FlexPay - Contenu: " . $response);

            // Mettre à jour la réponse dans la base de données
            $stmt = $this->pdo->prepare("
                UPDATE article_purchases 
                SET flexpay_response = ?,
                    updated_at = NOW()
                WHERE order_number = ?
            ");
            
            $stmt->execute([$response, $orderNumber]);

            error_log("âÂÂ Réponse FlexPay mise à jour pour orderNumber: " . $orderNumber);

            // Décoder et retourner la réponse
            $result = json_decode($response, true);
            
            // Vérification selon la documentation
            if ($result['code'] === '0' && isset($result['transaction'])) {
                error_log("ðÂÂÂ Transaction trouvée: " . json_encode($result['transaction']));
                return [
                    'success' => true,
                    'code' => $result['code'],
                    'transaction' => $result['transaction'],
                    'message' => $result['message'] ?? 'Transaction trouvée'
                ];
            } else {
                error_log("âÂÂ Transaction non trouvée ou invalide");
                return [
                    'success' => false,
                    'message' => $result['message'] ?? "Transaction non trouvée"
                ];
            }

        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la vérification du statut: " . $e->getMessage());
            return [
                'success' => false,
                'message' => "Erreur: " . $e->getMessage()
            ];
        }
    }

    public function getPaymentStatus() {
        try {
            // Récupérer le dernier ordre d'achat pour cet utilisateur et cet article
            $stmt = $this->pdo->prepare("
                SELECT order_number FROM article_purchases 
                WHERE user_id = ? AND article_id = ? 
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$this->user_id, $this->article_id]);
            $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($purchase && !empty($purchase['order_number'])) {
                // Vérifier directement auprès de FlexPay
                return $this->checkTransactionStatus($purchase['order_number']);
            }
            
            return [
                'success' => false,
                'message' => 'Aucun ordre d\'achat trouvé'
            ];
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération du statut du paiement: " . $e->getMessage());
            return [
                'success' => false,
                'message' => "Erreur: " . $e->getMessage()
            ];
        }
    }

    private function getUserPhone() {
        try {
            $stmt = $this->pdo->prepare("SELECT phone FROM users WHERE id = ?");
            $stmt->execute([$this->user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $user['phone'] ?? '';
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération du numéro de téléphone: " . $e->getMessage());
            return '';
        }
    }

    private function handleSuccessfulPayment($orderNumber, $result, $transaction) {
        try {
            // Vérifier à nouveau auprès de FlexPay pour confirmer le statut
            $verificationResult = $this->checkTransactionStatus($orderNumber);
            
            if (!$verificationResult['success'] || !isset($verificationResult['transaction']) || $verificationResult['transaction']['status'] !== '0') {
                error_log("âÂï¸Â Vérification FlexPay a échoué pour orderNumber: " . $orderNumber);
                return [
                    'success' => false,
                    'status' => 'failed',
                    'message' => 'La vérification FlexPay a échoué'
                ];
            }
            
            $stmt = $this->pdo->prepare("
                UPDATE article_purchases 
                SET status = 'completed',
                    updated_at = NOW(),
                    payment_response = ?,
                    payment_status = 'success',
                    payment_details = ?,
                    provider_reference = ?,
                    amount_customer = ?,
                    channel = ?
                WHERE order_number = ? AND status = 'pending'
            ");
            
            $stmt->execute([
                json_encode($result),
                json_encode($transaction),
                $transaction['reference'] ?? null,
                $transaction['amountCustomer'] ?? $transaction['amount'] ?? null,
                $transaction['channel'] ?? 'card',
                $orderNumber
            ]);
            
            error_log("âÂÂ Transaction réussie - Mise à jour effectuée");
            return [
                'success' => true,
                'status' => 'completed',
                'message' => 'Paiement réussi',
                'transaction' => $transaction
            ];
        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la mise à jour: " . $e->getMessage());
            throw $e;
        }
    }

    private function handleFailedPayment($orderNumber, $result, $transaction) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE article_purchases 
                SET status = 'failed',
                    updated_at = NOW(),
                    payment_response = ?,
                    payment_status = 'failed',
                    payment_details = ?
                WHERE order_number = ? AND status = 'pending'
            ");
            
            $stmt->execute([
                json_encode($result),
                json_encode($transaction),
                $orderNumber
            ]);
            
            error_log("âÂÂ Transaction échouée - Mise à jour effectuée");
            return [
                'success' => false,
                'status' => 'failed',
                'message' => $result['message'] ?? 'Paiement échoué',
                'transaction' => $transaction
            ];
        } catch (Exception $e) {
            error_log("âÂÂ Erreur lors de la mise à jour: " . $e->getMessage());
            throw $e;
        }
    }

    private function handleUnknownStatus($orderNumber, $result, $transaction) {
        error_log("âÂï¸Â Statut de transaction inconnu: " . ($transaction['status'] ?? 'non défini'));
        return [
            'success' => false,
            'status' => 'unknown',
            'message' => 'Statut de transaction inconnu',
            'transaction' => $transaction
        ];
    }

    private function searchForUrl($array, $possibleKeys) {
        foreach ($array as $key => $value) {
            if (in_array($key, $possibleKeys) && is_string($value) && filter_var($value, FILTER_VALIDATE_URL)) {
                return $value;
            }
            if (is_array($value)) {
                $result = $this->searchForUrl($value, $possibleKeys);
                if ($result) {
                    return $result;
                }
            }
        }
        return null;
    }
}

// Récupérer l'ID de l'article
$article_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$article_id) {
    header('Location: /accueil');
    exit();
}

try {
    // Initialisation du système de paiement
    $paymentSystem = new ArticlePaymentSystem($pdo, $article_id, isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);

    // Récupérer les informations de l'article avant de vérifier l'achat
    $stmt = $pdo->prepare("
        SELECT a.*, 
               (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') as comment_count,
               (SELECT COUNT(*) FROM article_submissions WHERE author_name = a.author_name AND status = 'published') as publication_count
        FROM article_submissions a
        WHERE a.id = ? AND a.status = 'published'
    ");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        header('Location: /accueil');
        exit();
    }

    // Vérifier si l'article est dans une catégorie à accès gratuit (actualité ou BNB)
    $categoryLower = strtolower($article['category']);
    $isFreeAccess = in_array($categoryLower, ['actualité', 'actualite', 'bnb']);

    // Vérifier si l'utilisateur a déjà acheté l'article (seulement si ce n'est pas un article gratuit)
    $purchase = $isFreeAccess ? true : $paymentSystem->checkPurchase();

    // Traitement du formulaire d'achat simplifié
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'direct_payment') {
        if (!$purchase) {
            // Vérifier si l'utilisateur est connecté
            if (!isset($_SESSION['user_id'])) {
                $_SESSION['error_message'] = "Vous devez être connecté pour acheter cet article.";
                header('Location: /membre/connexion');
                exit();
            }

            // Déterminer le type de paiement
            $paymentType = isset($_POST['payment_type']) ? $_POST['payment_type'] : 'mobile';

            if ($paymentType === 'mobile') {
                // Mettre à jour le numéro de téléphone si fourni
                if (isset($_POST['telephone']) && !empty($_POST['telephone'])) {
                    try {
                        $phone = trim($_POST['telephone']);
                        $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
                        $stmt->execute([$phone, $_SESSION['user_id']]);
                        $_SESSION['user_phone'] = $phone;
                    } catch (Exception $e) {
                        error_log("Erreur lors de la mise à jour du téléphone: " . $e->getMessage());
                    }
                }

                // Créer le paiement Mobile Money
                $payment = $paymentSystem->createPayment();
            } else {
                // Créer le paiement par carte
                $payment = $paymentSystem->createCardPayment();
            }
            
            if ($payment['success']) {
                // Chercher l'URL de paiement dans différentes clés possibles
                $paymentUrl = $payment['payment_url'] ?? 
                             $payment['paymentUrl'] ?? 
                             $payment['url'] ?? 
                             null;
                
                $orderNumber = $payment['orderNumber'] ?? $payment['order_number'] ?? null;
                
                // Log détaillé pour déboguer
                error_log("🔍 Vérification de l'URL de paiement - payment_url: " . ($paymentUrl ?? 'NULL'));
                error_log("🔍 OrderNumber: " . ($orderNumber ?? 'NULL'));
                error_log("🔍 Type de paiement: " . ($paymentType ?? 'mobile'));
                error_log("🔍 Structure complète de \$payment: " . json_encode($payment));
                
                if (!empty($paymentUrl)) {
                    // URL fournie par FlexPay - rediriger normalement
                    error_log("✅ Redirection vers l'URL de paiement: " . $paymentUrl);
                    header('Location: ' . $paymentUrl);
                    exit();
                } elseif ($paymentType === 'mobile' && !empty($orderNumber)) {
                    // Pour Mobile Money, FlexPay envoie le code OTP directement au téléphone
                    // Pas besoin d'URL de redirection - le paiement se fait sur le téléphone
                    error_log("✅ Paiement Mobile Money initié - Code OTP envoyé au téléphone");
                    error_log("✅ OrderNumber: " . $orderNumber);
                    
                    // Stocker l'orderNumber en session pour vérification ultérieure
                    $_SESSION['pending_payment_order'] = $orderNumber;
                    $_SESSION['pending_payment_article'] = $article_id;
                    
                    // Message de succès indiquant que la demande de paiement a été envoyée
                    $_SESSION['success_message'] = "Une demande de paiement a été envoyée à votre téléphone. " . 
                        "Vérifiez votre téléphone - un popup va apparaître pour confirmer le paiement avec votre mot de passe Mobile Money. " .
                        "Votre transaction sera confirmée automatiquement une fois validée.";
                    
                    // Rediriger vers une page de confirmation qui vérifie le statut
                    header('Location: /article/' . $article_id . '?payment=pending&order=' . urlencode($orderNumber));
                    exit();
                } elseif ($paymentType === 'card' && !empty($orderNumber)) {
                    // Pour les cartes, une URL devrait être fournie
                    error_log("⚠️ Paiement par carte sans URL - OrderNumber: " . $orderNumber);
                    $_SESSION['error_message'] = "Le service de paiement n'a pas retourné d'URL de paiement pour la carte. " . 
                        "Veuillez réessayer ou contacter le support.";
                    header('Location: /article/' . $article_id);
                    exit();
                } else {
                    // Cas d'erreur réel
                    error_log("❌ URL de paiement ET orderNumber non trouvés dans la réponse FlexPay");
                    error_log("❌ Réponse complète: " . json_encode($payment, JSON_PRETTY_PRINT));
                    
                    $_SESSION['error_message'] = "Le service de paiement n'a pas retourné les informations nécessaires. " . 
                        "Veuillez réessayer dans quelques instants ou contacter le support si le problème persiste.";
                    header('Location: /article/' . $article_id);
                    exit();
                }
            } else {
                $errorMessage = $payment['message'] ?? $payment['error'] ?? "Une erreur est survenue lors de l'initiation du paiement.";
                error_log("❌ Échec de création du paiement: " . $errorMessage);
                
                // Messages d'erreur plus spécifiques et professionnels selon le type d'erreur
                if (stripos($errorMessage, 'phone') !== false || stripos($errorMessage, 'téléphone') !== false) {
                    $_SESSION['error_message'] = "Veuillez entrer un numéro de téléphone au format 243XXXXXXXXX (exemple: 243900000000).";
                } elseif (stripos($errorMessage, 'network') !== false || stripos($errorMessage, 'réseau') !== false || stripos($errorMessage, 'connexion') !== false) {
                    $_SESSION['error_message'] = "Problème de connexion au service de paiement. Veuillez vérifier votre connexion internet et réessayer.";
                } elseif (stripos($errorMessage, 'timeout') !== false) {
                    $_SESSION['error_message'] = "Le service de paiement met trop de temps à répondre. Veuillez réessayer dans quelques instants.";
                } elseif (stripos($errorMessage, 'config') !== false || stripos($errorMessage, 'token') !== false) {
                    $_SESSION['error_message'] = "Erreur de configuration du service de paiement. Veuillez contacter le support technique.";
                } else {
                    // Message générique mais plus professionnel
                    $shortMessage = strlen($errorMessage) < 100 ? $errorMessage : "";
                    $_SESSION['error_message'] = "Impossible d'initier le paiement pour le moment. " . 
                        ($shortMessage ? $shortMessage . ". " : "") . 
                        "Veuillez réessayer dans quelques instants ou contacter le support si le problème persiste.";
                }
            }
        } else {
            $_SESSION['warning_message'] = "Vous avez déjà acheté cet article.";
        }
    }

    // Vérifier si c'est une page de confirmation de paiement en attente
    $isPendingPayment = isset($_GET['payment']) && $_GET['payment'] === 'pending' && isset($_GET['order']);
    $pendingOrderNumber = $isPendingPayment ? $_GET['order'] : null;
    
    // Traitement de l'annulation d'un paiement en attente
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_pending_payment') {
        if (isset($_SESSION['user_id']) && isset($_POST['order_number'])) {
            $orderNumberToCancel = $_POST['order_number'];
            
            // Vérifier que le paiement appartient à l'utilisateur et est en attente
            $stmt = $pdo->prepare("
                SELECT id, status FROM article_purchases 
                WHERE order_number = ? AND user_id = ? AND article_id = ? AND status = 'pending'
            ");
            $stmt->execute([$orderNumberToCancel, $_SESSION['user_id'], $article_id]);
            $pendingPayment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($pendingPayment) {
                // Marquer le paiement comme annulé
                $stmt = $pdo->prepare("
                    UPDATE article_purchases 
                    SET status = 'cancelled',
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$pendingPayment['id']]);
                
                // Nettoyer les variables de session
                unset($_SESSION['pending_payment_order']);
                unset($_SESSION['pending_payment_article']);
                
                $_SESSION['info_message'] = "Le paiement en attente a été annulé. Vous pouvez initier un nouveau paiement si nécessaire.";
                
                // Rediriger vers la page de l'article sans les paramètres de paiement
                header('Location: /article/' . $article_id);
                exit();
            } else {
                $_SESSION['warning_message'] = "Aucun paiement en attente trouvé à annuler.";
                header('Location: /article/' . $article_id);
                exit();
            }
        }
    }
    
    // Traitement du formulaire de vérification
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_payment') {
        if (isset($_SESSION['user_id'])) {
            // Récupérer le dernier ordre d'achat
            $stmt = $pdo->prepare("
                SELECT order_number FROM article_purchases 
                WHERE user_id = ? AND article_id = ?
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$_SESSION['user_id'], $article_id]);
            $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $paymentVerified = false;
            if ($purchase && !empty($purchase['order_number'])) {
                // Vérifier directement auprès de FlexPay
                $currentStatus = $paymentSystem->checkTransactionStatus($purchase['order_number']);
                
                if ($currentStatus['success'] && isset($currentStatus['transaction'])) {
                    $transaction = $currentStatus['transaction'];
                    if ($transaction['status'] === '0') {
                        // Mettre à jour le statut dans la base de données
                        $stmt = $pdo->prepare("
                            UPDATE article_purchases 
                            SET status = 'completed',
                                updated_at = NOW()
                            WHERE order_number = ? AND status = 'pending'
                        ");
                        $stmt->execute([$purchase['order_number']]);
                        
                        $paymentVerified = true;
                        $_SESSION['success_message'] = "Votre paiement a été confirmé. Vous pouvez maintenant accéder à l'article.";
                    }
                }
            }
            
            if (!$paymentVerified) {
                $_SESSION['warning_message'] = "Aucun paiement valide n'a été trouvé. Veuillez effectuer un nouveau paiement.";
            }
            
            // Rediriger pour rafraîchir la page
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit();
        }
    }

    // Ancienne méthode de traitement (maintenant redirigée)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'buy') {
        if (!$purchase) {
            // Rediriger vers la nouvelle page de paiement
            header('Location: /paiement.php?article_id=' . $article_id);
            exit();
        }
    }

    // Récupérer le statut du paiement - vérification uniquement via API FlexPay
    $canAccessPDF = false;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("
            SELECT order_number FROM article_purchases 
            WHERE user_id = ? AND article_id = ?
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$_SESSION['user_id'], $article_id]);
        $purchase = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($purchase && !empty($purchase['order_number'])) {
            // Vérifier auprès de FlexPay
            $currentStatus = $paymentSystem->checkTransactionStatus($purchase['order_number']);
            if ($currentStatus['success'] && isset($currentStatus['transaction']) && $currentStatus['transaction']['status'] === '0') {
                $canAccessPDF = true;
                
                // Mettre à jour le statut dans la base de données si nécessaire
                $stmt = $pdo->prepare("
                    UPDATE article_purchases 
                    SET status = 'completed',
                        updated_at = NOW()
                    WHERE order_number = ? AND status != 'completed'
                ");
                $stmt->execute([$purchase['order_number']]);
                
                error_log("âÂÂ Accès PDF accordé après vérification FlexPay pour orderNumber: " . $purchase['order_number']);
            } else {
                error_log("âÂÂ Accès PDF refusé - Vérification FlexPay échouée pour orderNumber: " . $purchase['order_number']);
            }
        } else {
            error_log("âÂÂ Accès PDF refusé - Aucun ordre d'achat trouvé");
        }
    } else {
        error_log("âÂÂ Accès PDF refusé - Utilisateur non connecté");
    }
    
    // Incrémenter le compteur de vues
    $stmt = $pdo->prepare("UPDATE article_submissions SET views = views + 1 WHERE id = ?");
    $stmt->execute([$article_id]);

    // Récupérer les commentaires approuvés
    $stmt = $pdo->prepare("
        SELECT c.*, u.username 
        FROM article_comments c 
        LEFT JOIN users u ON c.user_id = u.id 
        WHERE c.article_id = ? AND c.status = 'approved' 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$article_id]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Traitement du formulaire de commentaire
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
        $author_name = trim($_POST['author_name'] ?? '');
        $author_email = trim($_POST['author_email'] ?? '');
        $comment = trim($_POST['comment'] ?? '');
        $user_id = isset($_SESSION['user']) ? $_SESSION['user']['id'] : null;

        if (!empty($comment)) {
            $stmt = $pdo->prepare("
                INSERT INTO article_comments (article_id, user_id, author_name, author_email, comment)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$article_id, $user_id, $author_name, $author_email, $comment]);
            
            $_SESSION['success_message'] = "Votre commentaire a été soumis et est en attente d'approbation.";
            header("Location: /article/" . $article_id . "#comments");
            exit();
        }
    }

    // Récupérer les auteurs
    $authors = [];
    if (!empty($article['citation_authors'])) {
        $authors = json_decode($article['citation_authors'], true);
        if (!is_array($authors)) {
            $authors = [$article['author_name']];
        }
    } else {
        $authors = [$article['author_name']];
    }
    
    // Récupération des IDs d'auteurs si disponibles
    $author_ids = !empty($article['author_ids']) ? json_decode($article['author_ids'], true) : [];
    
    // Définir le titre de la page
    $pageTitle = $article['title'] . " | " . $article['citation_journal_title'];

    // Construire l'URL du PDF et vérifier son existence
    $pdf_url = '';
    if (!empty($article['file_path'])) {
        // Vérifier d'abord dans le dossier pdfs
        $pdf_path = '../uploads/articles/pdfs/' . basename($article['file_path']);
        if (file_exists($pdf_path)) {
            $pdf_url = $pdf_path;
            error_log("PDF trouvé pour l'article {$article_id}: {$pdf_path}");
        } else {
            error_log("PDF non trouvé dans le dossier pdfs pour l'article {$article_id}: {$pdf_path}");
            
            // Vérifier dans le dossier racine des uploads
            $alt_pdf_path = '../uploads/articles/' . basename($article['file_path']);
            if (file_exists($alt_pdf_path)) {
                $pdf_url = $alt_pdf_path;
                error_log("PDF trouvé dans le dossier racine pour l'article {$article_id}: {$alt_pdf_path}");
            } else {
                error_log("PDF non trouvé dans le dossier racine pour l'article {$article_id}: {$alt_pdf_path}");
                
                // Vérifier si le fichier existe avec une extension différente
                $file_info = pathinfo($article['file_path']);
                $possible_extensions = ['pdf', 'PDF', 'Pdf'];
                foreach ($possible_extensions as $ext) {
                    $test_path = '../uploads/articles/' . $file_info['filename'] . '.' . $ext;
                    if (file_exists($test_path)) {
                        $pdf_url = $test_path;
                        error_log("PDF trouvé avec extension {$ext} pour l'article {$article_id}: {$test_path}");
                        break;
                    }
                }
            }
        }
    } else {
        error_log("Aucun chemin de fichier défini pour l'article {$article_id}");
    }

    // Si aucun PDF n'est trouvé, afficher un message d'erreur
    if (empty($pdf_url)) {
        error_log("Aucun PDF trouvé pour l'article {$article_id}");
        $_SESSION['error_message'] = "Le fichier PDF de l'article n'est pas disponible pour le moment.";
    }

    // Générer l'URL canonique
    $canonical_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

    // Définir l'URL de base pour les boutons de partage
    $base_url = defined('BASE_URL') ? BASE_URL : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]");

    // Préparer les balises meta pour l'indexation académique
    $scholarMetaTags = '';
    
    // Balises meta pour Google Scholar
    $scholarMetaTags .= '<meta name="citation_title" content="' . htmlspecialchars($article['title']) . '">' . "\n";
    
    // Gestion des auteurs pour les métadonnées
    if (!empty($article['citation_authors'])) {
        $authors = json_decode($article['citation_authors'], true);
        if (!is_array($authors)) {
            $authors = [$article['author_name']];
        }
    } else {
        $authors = [$article['author_name']];
    }
    
    // Ajouter les balises meta pour chaque auteur
    foreach ($authors as $author) {
        if (!empty($author)) {
            $scholarMetaTags .= '<meta name="citation_author" content="' . htmlspecialchars($author) . '">' . "\n";
        }
    }
    
    $scholarMetaTags .= '<meta name="citation_journal_title" content="' . htmlspecialchars($article['citation_journal_title']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_volume" content="' . htmlspecialchars($article['citation_volume']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_issue" content="' . htmlspecialchars($article['citation_issue']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_firstpage" content="' . htmlspecialchars($article['citation_firstpage']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_lastpage" content="' . htmlspecialchars($article['citation_lastpage']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_publication_date" content="' . htmlspecialchars($article['citation_publication_date']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_pdf_url" content="' . htmlspecialchars($pdf_url) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_issn" content="' . htmlspecialchars($article['citation_issn']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_language" content="' . htmlspecialchars($article['citation_language']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="citation_keywords" content="' . htmlspecialchars($article['citation_keywords']) . '">' . "\n";
    
    // Ajouter le DOI dans Dublin Core si disponible
    if (!empty($article['doi'])) {
        $scholarMetaTags .= '<meta name="citation_doi" content="' . htmlspecialchars($article['doi']) . '">' . "\n";
        $scholarMetaTags .= '<meta name="citation_abstract_html_url" content="' . htmlspecialchars($canonical_url) . '">' . "\n";
    }
    
    // Métadonnées Dublin Core
    $scholarMetaTags .= '<meta name="DC.title" content="' . htmlspecialchars($article['title']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="DC.creator" content="' . htmlspecialchars(implode(', ', $authors)) . '">' . "\n";
    $scholarMetaTags .= '<meta name="DC.publisher" content="' . htmlspecialchars($article['citation_journal_title']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="DC.date" content="' . htmlspecialchars($article['citation_publication_date']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="DC.identifier" content="' . htmlspecialchars($article['citation_issn']) . '">' . "\n";
    
    // Ajouter le DOI dans Dublin Core si disponible
    if (!empty($article['doi'])) {
        $scholarMetaTags .= '<meta name="DC.identifier.DOI" content="' . htmlspecialchars($article['doi']) . '">' . "\n";
        $scholarMetaTags .= '<meta name="DC.identifier.URI" content="https://doi.org/' . htmlspecialchars($article['doi']) . '">' . "\n";
    }
    
    $scholarMetaTags .= '<meta name="DC.language" content="' . htmlspecialchars($article['citation_language']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="DC.rights" content="© ' . date('Y') . ' ' . htmlspecialchars($article['citation_journal_title']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="DC.type" content="Text">' . "\n";
    $scholarMetaTags .= '<meta name="DC.format" content="application/pdf">' . "\n";
    
    // Balises Open Graph
    $scholarMetaTags .= '<meta property="og:title" content="' . htmlspecialchars($article['title']) . '">' . "\n";
    $scholarMetaTags .= '<meta property="og:type" content="article">' . "\n";
    $scholarMetaTags .= '<meta property="og:url" content="' . htmlspecialchars($canonical_url) . '">' . "\n";
    $scholarMetaTags .= '<meta property="og:description" content="' . htmlspecialchars(prepareAbstractForMeta($article['abstract'])) . '">' . "\n";
    $scholarMetaTags .= '<meta property="og:site_name" content="' . htmlspecialchars($article['citation_journal_title']) . '">' . "\n";
    
    // Ajouter les métadonnées Open Graph spécifiques aux articles académiques
    if (!empty($article['doi'])) {
        $scholarMetaTags .= '<meta property="article:doi" content="' . htmlspecialchars($article['doi']) . '">' . "\n";
    }
    if (!empty($article['citation_publication_date'])) {
        $scholarMetaTags .= '<meta property="article:published_time" content="' . htmlspecialchars($article['citation_publication_date']) . '">' . "\n";
    }
    if (!empty($authors)) {
        foreach ($authors as $author) {
            $scholarMetaTags .= '<meta property="article:author" content="' . htmlspecialchars($author) . '">' . "\n";
        }
    }
    
    // Balises Twitter Card
    $scholarMetaTags .= '<meta name="twitter:card" content="summary">' . "\n";
    $scholarMetaTags .= '<meta name="twitter:title" content="' . htmlspecialchars($article['title']) . '">' . "\n";
    $scholarMetaTags .= '<meta name="twitter:description" content="' . htmlspecialchars(prepareAbstractForMeta($article['abstract'])) . '">' . "\n";
    
    // URL canonique
    $scholarMetaTags .= '<link rel="canonical" href="' . htmlspecialchars($canonical_url) . '">' . "\n";

    // Inclure le header avec les balises meta
    include '../includes/header.php';
} catch (Exception $e) {
    error_log("Erreur dans article.php: " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors du chargement de l'article.";
    header('Location: /accueil');
    exit();
}
?>

<main class="container mt-5 pt-5">
    <div class="row">
        <!-- Colonne gauche : Détails de l'article -->
        <div class="col-lg-8">
            <div class="card shadow border-0 rounded-4">
                <div class="card-body p-md-5">
                    <div class="mb-3">
                        <span class="badge bg-ca-primary mb-3"><?php echo htmlspecialchars($article['category']); ?></span>
                        <?php if ($isFreeAccess): ?>
                            <span class="badge bg-success ms-2 mb-3">
                                <i class="bi bi-unlock-fill me-1"></i>GRATUIT
                            </span>
                        <?php endif; ?>
                    </div>
                    <h1 class="card-title h2 mb-4 fw-bold"><?php echo htmlspecialchars($article['title']); ?></h1>
                    <?php if (!empty($article['doi'])): ?>
                        <div class="mb-4">
                            <div class="alert alert-light border border-ca-primary d-flex align-items-center gap-2 shadow-sm" style="font-size:1.1em;">
                                <i class="bi bi-fingerprint text-ca-primary fs-4"></i>
                                <div>
                                    <strong>DOI&nbsp;:</strong> <a href="https://doi.org/<?php echo htmlspecialchars($article['doi']); ?>" target="_blank" rel="noopener" class="text-decoration-none"><?php echo htmlspecialchars($article['doi']); ?></a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="article-meta mb-4">
                        <p class="authors d-flex flex-wrap align-items-center gap-2 mb-2">
                            <i class="bi bi-people-fill text-ca-primary me-2"></i>
                            <?php 
                            // Gestion des auteurs
                            $authors = [];
                            if (!empty($article['citation_authors'])) {
                                $authors = json_decode($article['citation_authors'], true);
                                if (!is_array($authors)) {
                                    $authors = [$article['author_name']];
                                }
                            } else {
                                $authors = [$article['author_name']];
                            }
                            
                            // Récupération des IDs d'auteurs si disponibles
                            $author_ids = !empty($article['author_ids']) ? json_decode($article['author_ids'], true) : [];
                            
                            foreach ($authors as $index => $author): 
                                $author_id = isset($author_ids[$index]) ? $author_ids[$index] : null;
                            ?>
                                <span class="author">
                                    <?php if ($author_id): ?>
                                        <a href="/auteur/<?php echo htmlspecialchars($author_id); ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars(trim($author)); ?>
                                        </a>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars(trim($author)); ?>
                                    <?php endif; ?>
                                    <?php if ($article['publication_count'] >= 2): ?>
                                        <img src="../assets/icons/honor-badge.png" alt="Auteur certifié" class="ms-2 honor-badge" title="Auteur certifié Congo-Afrique" style="width:20px;height:20px;">
                                    <?php endif; ?>
                                </span>
                                <?php if ($index < count($authors) - 1): ?>
                                    <span class="text-muted">•</span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </p>
                        <p class="journal-info d-flex flex-wrap gap-3 text-muted small mb-0">
                            <span><i class="bi bi-journal text-ca-primary me-1"></i> 
                                <?php if (!empty($article['journal_id'])): ?>
                                    <a href="/journal/<?php echo htmlspecialchars($article['journal_id']); ?>" class="text-decoration-none text-muted">
                                        <?php echo htmlspecialchars($article['citation_journal_title']); ?>
                                    </a>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($article['citation_journal_title']); ?>
                                <?php endif; ?>
                            </span>
                            <span><i class="bi bi-collection text-ca-primary me-1"></i> Vol. <?php echo htmlspecialchars($article['citation_volume']); ?>, N° <?php echo htmlspecialchars($article['citation_issue']); ?></span>
                            <span><i class="bi bi-file-text text-ca-primary me-1"></i> pp. <?php echo htmlspecialchars($article['citation_firstpage']); ?>-<?php echo htmlspecialchars($article['citation_lastpage']); ?></span>
                            <span><i class="bi bi-calendar text-ca-primary me-1"></i> <?php echo date('d/m/Y', strtotime($article['citation_publication_date'])); ?></span>
                        </p>
                    </div>

                    <div class="article-abstract mb-4 p-4 bg-light rounded-3 border-start border-4 border-ca-primary">
                        <h2 class="h5 mb-3 fw-bold text-ca-primary">Résumé</h2>
                        <div class="mb-0 text-muted"><?php echo displayAbstract($article['abstract']); ?></div>
                    </div>

                    <!-- Statistiques de l'article -->
                    <div class="article-stats mb-5">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body d-flex align-items-center justify-content-center p-3">
                                        <i class="bi bi-eye fs-4 text-ca-primary me-3"></i>
                                        <div>
                                            <div class="h5 mb-0"><?php echo number_format($article['views']); ?></div>
                                            <div class="small text-muted">vues</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body d-flex align-items-center justify-content-center p-3">
                                        <i class="bi bi-download fs-4 text-ca-primary me-3"></i>
                                        <div>
                                            <div class="h5 mb-0"><?php echo number_format($article['downloads']); ?></div>
                                            <div class="small text-muted">téléchargements</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body d-flex align-items-center justify-content-center p-3">
                                        <i class="bi bi-chat fs-4 text-ca-primary me-3"></i>
                                        <div>
                                            <div class="h5 mb-0"><?php echo number_format($article['comment_count']); ?></div>
                                            <div class="small text-muted">commentaires</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($pdf_url)): ?>
                    <div class="article-pdf-viewer mb-5">
                        <h2 class="h4 mb-4 pb-2 border-bottom text-ca-primary fw-bold">Accéder à l'article</h2>
                        <?php 
                        // Modifier la condition pour permettre l'accès aux articles gratuits (actualités et BNB)
                        if ($canAccessPDF || $isFreeAccess): 
                        ?>
                            <!-- Affichage du PDF -->
                            <div id="pdf-viewer" class="pdf-container shadow-sm mb-4" style="height: 800px; border: 1px solid #eee; border-radius: 8px; overflow: hidden;">
                                <embed 
                                    src="<?php echo htmlspecialchars($pdf_url); ?>" 
                                    type="application/pdf"
                                    width="100%"
                                    height="100%"
                                >
                            </div>
                            
                            <!-- Bouton de téléchargement -->
                            <div class="text-center">
                                <a href="<?php echo htmlspecialchars($pdf_url); ?>" 
                                   class="btn btn-ca-primary btn-lg px-5 py-3" 
                                   download="<?php echo htmlspecialchars($article['title']); ?>.pdf"
                                   onclick="incrementDownloads(<?php echo $article_id; ?>)">
                                    <i class="bi bi-download me-2"></i>Télécharger l'article
                                </a>
                            </div>
                        <?php else: ?>
                            <!-- Message d'accès restreint -->
                            <div class="access-restricted-notice text-center p-4 bg-light rounded-3 shadow-sm">
                                <i class="bi bi-lock-fill display-4 text-ca-primary mb-3"></i>
                                <h3 class="h5 mb-3">Contenu protégé</h3>
                                <p class="mb-0">Pour accéder au contenu complet de l'article, veuillez procéder au paiement dans le panier.</p>
                                                    </div>
                                                <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Le fichier PDF de l'article n'est pas disponible pour le moment. Veuillez réessayer plus tard.
                                                    </div>
                                                <?php endif; ?>

                    <!-- Section Propriété Intellectuelle -->
                    <div class="intellectual-property mb-5">
                        <div class="card bg-light border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h2 class="h5 mb-3 text-ca-primary fw-bold">
                                    <i class="bi bi-shield-check me-2"></i>
                                    Propriété Intellectuelle
                                </h2>
                                <div class="alert alert-light mb-3 small">
                                    <p class="mb-0">
                                        <strong>Protection du contenu :</strong> L'ensemble du contenu de ce site (textes, images, vidéos, etc.) est protégé par les lois relatives à la propriété intellectuelle. Toute reproduction, représentation, modification, publication, transmission, dénaturation, totale ou partielle du site ou de son contenu, par quelque procédé que ce soit, et sur quelque support que ce soit est interdite sans l'autorisation écrite préalable.
                                    </p>
                                </div>
                                
                                <!-- Licence Creative Commons -->
                                <div class="cc-license mt-3 pt-3 border-top">
                                    <p class="mb-2 small">
                                        <strong>Licence :</strong> Cet article est distribué sous licence 
                                        <a href="https://creativecommons.org/licenses/by-nc/4.0/" target="_blank" rel="license noopener" class="text-decoration-none">
                                            Creative Commons Attribution - Pas d'Utilisation Commerciale 4.0 International (CC BY-NC 4.0)
                                        </a>
                                    </p>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <a href="https://creativecommons.org/licenses/by-nc/4.0/" target="_blank" rel="license noopener" class="text-decoration-none">
                                            <img alt="Creative Commons License" style="border-width:0" src="https://i.creativecommons.org/l/by-nc/4.0/88x31.png" />
                                        </a>
                                    </div>
                                    <p class="mb-0 small text-muted">
                                        Vous êtes libre de partager (copier et redistribuer le matériel dans n'importe quel support ou format) et d'adapter (remixer, transformer et créer à partir du matériel) à condition de donner le crédit approprié, de fournir un lien vers la licence et d'indiquer si des modifications ont été apportées. Vous ne pouvez pas utiliser le matériel à des fins commerciales.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Colonne droite : Panier (Desktop seulement) -->
        <div class="col-lg-4 d-none d-lg-block">
            <div class="cart-sidebar">
                <div class="card shadow border-0 rounded-4 sticky-top" style="top: 20px;">
                    <div class="card-header bg-ca-primary text-white">
                        <h3 class="card-title h5 mb-0 d-flex align-items-center">
                            <i class="bi bi-cart3 me-2"></i>Votre panier
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if ($isFreeAccess): ?>
                            <!-- Article gratuit -->
                            <div class="cart-item mb-4">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="cart-item-image">
                                        <i class="bi bi-file-earmark-text fs-1 text-ca-primary"></i>
                                    </div>
                                    <div class="cart-item-details flex-grow-1">
                                        <h6 class="cart-item-title mb-2"><?php echo htmlspecialchars($article['title']); ?></h6>
                                        <div class="cart-item-meta small text-muted mb-2">
                                            <span><?php echo htmlspecialchars($article['citation_journal_title']); ?></span>
                                        </div>
                                        <div class="cart-item-price">
                                            <span class="badge bg-success fs-6 px-3 py-2">
                                                <i class="bi bi-unlock-fill me-1"></i>GRATUIT
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cart-summary border-top pt-3">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="fw-bold">Total</span>
                                    <span class="fs-5 fw-bold text-success">0 USD</span>
                                </div>
                                <div class="alert alert-success mb-3">
                                    <i class="bi bi-check-circle-fill me-2"></i>
                                    Cet article est accessible gratuitement
                                </div>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a href="#pdf-viewer" class="btn btn-success btn-lg w-100">
                                        <i class="bi bi-eye me-2"></i>Consulter l'article
                                    </a>
                                <?php else: ?>
                                    <a href="/membre/connexion" class="btn btn-ca-primary btn-lg w-100">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter pour accéder
                                    </a>
                                <?php endif; ?>
                            </div>

                        <?php else: ?>
                            <!-- Article payant -->
                            <div class="cart-item mb-4">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="cart-item-image">
                                        <i class="bi bi-file-earmark-text fs-1 text-ca-primary"></i>
                                    </div>
                                    <div class="cart-item-details flex-grow-1">
                                        <h6 class="cart-item-title mb-2"><?php echo htmlspecialchars($article['title']); ?></h6>
                                        <div class="cart-item-meta small text-muted mb-2">
                                            <span><?php echo htmlspecialchars($article['citation_journal_title']); ?></span>
                                        </div>
                                        <div class="cart-item-quantity mb-2">
                                            <span class="small text-muted">Quantité:</span>
                                            <span class="badge bg-light text-dark ms-2">1</span>
                                        </div>
                                        <div class="cart-item-price">
                                            <span class="fs-5 fw-bold text-ca-primary">2 USD</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="cart-summary border-top pt-3">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Sous-total</span>
                                    <span>2 USD</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Frais de service</span>
                                    <span>0 USD</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <span class="fw-bold fs-5">Total</span>
                                    <span class="fs-5 fw-bold text-ca-primary">2 USD</span>
                                </div>

                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <?php if ($isPendingPayment && !empty($pendingOrderNumber)): ?>
                                        <!-- Section de confirmation de paiement Mobile Money en attente -->
                                        <div class="payment-pending-confirmation mb-4">
                                            <div class="alert alert-info border-0 shadow-sm">
                                                <div class="d-flex align-items-start">
                                                    <div class="me-3">
                                                        <i class="bi bi-phone-vibrate fs-1 text-primary"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h5 class="alert-heading mb-2">
                                                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                                                            Demande de paiement envoyée !
                                                        </h5>
                                                        <p class="mb-2">
                                                            Une demande de paiement a été envoyée à votre numéro de téléphone Mobile Money.
                                                        </p>
                                                        <p class="mb-2 fw-bold">
                                                            Instructions :
                                                        </p>
                                                        <ol class="mb-2 ps-3">
                                                            <li>Vérifiez votre téléphone - un popup de confirmation va apparaître</li>
                                                            <li>Confirmez le paiement en entrant votre mot de passe Mobile Money dans le popup</li>
                                                            <li>Votre transaction sera confirmée automatiquement une fois validée</li>
                                                        </ol>
                                                        <div class="alert alert-light border-start border-primary border-3 mb-2">
                                                            <small>
                                                                <i class="bi bi-info-circle me-1"></i>
                                                                <strong>Note :</strong> Si le popup n'apparaît pas, vérifiez que votre application Mobile Money est ouverte et active.
                                                            </small>
                                                        </div>
                                                        <p class="mb-0 small">
                                                            <strong>Numéro de transaction :</strong> <code><?php echo htmlspecialchars($pendingOrderNumber); ?></code>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Indicateur de vérification automatique -->
                                            <div class="payment-status-checker text-center mb-3">
                                                <div class="spinner-border text-primary" role="status" id="paymentStatusSpinner">
                                                    <span class="visually-hidden">Vérification en cours...</span>
                                                </div>
                                                <p class="mt-2 mb-0 small text-muted">
                                                    Vérification automatique du statut du paiement...
                                                </p>
                                            </div>
                                            
                                            <!-- Boutons d'action -->
                                            <div class="d-grid gap-2 mb-3">
                                                <form method="POST" action="" class="mb-2">
                                                    <input type="hidden" name="action" value="verify_payment">
                                                    <button type="submit" class="btn btn-outline-primary w-100">
                                                        <i class="bi bi-arrow-clockwise me-2"></i>
                                                        Vérifier maintenant
                                                    </button>
                                                </form>
                                                
                                                <form method="POST" action="" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler ce paiement ? Vous pourrez en initier un nouveau si nécessaire.');">
                                                    <input type="hidden" name="action" value="cancel_pending_payment">
                                                    <input type="hidden" name="order_number" value="<?php echo htmlspecialchars($pendingOrderNumber); ?>">
                                                    <button type="submit" class="btn btn-outline-danger w-100">
                                                        <i class="bi bi-x-circle me-2"></i>
                                                        Annuler ce paiement
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                    <!-- Formulaire d'achat intégré dans le panier -->
                                    <form method="POST" action="" id="cart-payment-form">
                                        <input type="hidden" name="action" value="direct_payment">

                                        <?php if (isset($_SESSION['success_message'])): ?>
                                            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                                                <?php
                                                echo $_SESSION['success_message'];
                                                unset($_SESSION['success_message']);
                                                ?>
                                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (isset($_SESSION['error_message'])): ?>
                                            <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                                                <?php
                                                echo $_SESSION['error_message'];
                                                unset($_SESSION['error_message']);
                                                ?>
                                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (isset($_SESSION['warning_message'])): ?>
                                            <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                                                <?php
                                                echo $_SESSION['warning_message'];
                                                unset($_SESSION['warning_message']);
                                                ?>
                                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (isset($_SESSION['info_message'])): ?>
                                            <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                                                <?php
                                                echo $_SESSION['info_message'];
                                                unset($_SESSION['info_message']);
                                                ?>
                                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Sélection du mode de paiement -->
                                        <div class="payment-method-selection mb-4">
                                            <h6 class="mb-3 fw-bold">Mode de paiement</h6>

                                            <div class="payment-options">
                                                <!-- Mobile Money -->
                                                <div class="form-check payment-option mb-3">
                                                    <input class="form-check-input" type="radio" name="payment_type" id="mobile_money" value="mobile" checked>
                                                    <label class="form-check-label d-flex align-items-center" for="mobile_money">
                                                        <i class="bi bi-phone fs-5 me-3 text-ca-primary"></i>
                                                        <div>
                                                            <div class="fw-bold">Mobile Money</div>
                                                            <small class="text-muted">Paiement instantané via votre téléphone</small>
                                                        </div>
                                                    </label>
                                                </div>

                                                <!-- Carte Bancaire -->
                                                <div class="form-check payment-option mb-3">
                                                    <input class="form-check-input" type="radio" name="payment_type" id="card_payment" value="card">
                                                    <label class="form-check-label d-flex align-items-center" for="card_payment">
                                                        <i class="bi bi-credit-card fs-5 me-3 text-ca-primary"></i>
                                                        <div>
                                                            <div class="fw-bold">Carte bancaire</div>
                                                            <small class="text-muted">Visa, MasterCard, sécurisé</small>
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>

                                            <!-- Champ téléphone pour Mobile Money -->
                                            <div id="mobile-money-fields" class="mt-3">
                                                <div class="form-floating">
                                                    <input type="tel" class="form-control" id="cart_telephone" name="telephone" placeholder="243XXXXXXXXX"
                                                        <?php
                                                        if (isset($_SESSION['user_phone']) && !empty($_SESSION['user_phone'])) {
                                                            echo 'value="' . htmlspecialchars($_SESSION['user_phone']) . '"';
                                                        }
                                                        ?>>
                                                    <label for="cart_telephone">Numéro de téléphone (Mobile Money)</label>
                                                    <div class="form-text text-start">Format: 243XXXXXXXXX</div>
                                                </div>
                                            </div>

                                            <!-- Info pour carte bancaire -->
                                            <div id="card-payment-info" class="mt-3 d-none">
                                                <div class="alert alert-info">
                                                    <i class="bi bi-info-circle me-2"></i>
                                                    Vous serez redirigé vers la page sécurisée de FlexPay pour effectuer votre paiement par carte bancaire.
                                                </div>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-ca-primary btn-lg w-100 mb-3">
                                            <i class="bi bi-credit-card me-2"></i>Procéder au paiement
                                        </button>

                                        <div class="payment-security text-center">
                                            <div class="d-flex align-items-center justify-content-center mb-2">
                                                <i class="bi bi-shield-check text-success me-2"></i>
                                                <small class="text-muted">Paiement 100% sécurisé</small>
                                            </div>
                                            <div class="d-flex justify-content-center gap-2">
                                                <span class="badge bg-light text-dark p-2 border">
                                                    <i class="bi bi-phone me-1"></i> Mobile Money
                                                </span>
                                                <span class="badge bg-light text-dark p-2 border">
                                                    <i class="bi bi-credit-card me-1"></i> Visa/MasterCard
                                                </span>
                                            </div>
                                        </div>
                                    </form>
                                    <?php endif; // Fin du else pour isPendingPayment ?>
                                <?php else: // Utilisateur non connecté ?>
                                    <div class="alert alert-info mb-3">
                                        <i class="bi bi-info-circle me-2"></i>
                                        Connectez-vous pour acheter cet article
                                    </div>
                                    <a href="/membre/connexion" class="btn btn-ca-primary btn-lg w-100">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                                    </a>
                                <?php endif; // Fin du if isset($_SESSION['user_id']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</main>

<!-- Section des éléments côte à côte -->
<section class="article-actions-section">
    <div class="container">
        <div class="row g-4">
            <!-- Partager cet article -->
            <div class="col-lg-4 col-md-6">
                <div class="share-section h-100">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title mb-3 d-flex align-items-center fw-bold text-ca-primary">
                                <i class="bi bi-share-fill me-2"></i> Partager cet article
                            </h5>
                            <p class="text-muted small mb-3">Diffusez le savoir et la connaissance en partageant cet article avec votre réseau</p>
                            <div class="social-share-buttons flex-grow-1">
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode($base_url . '/article/' . $article_id); ?>&text=<?php echo urlencode($article['title'] ?? ''); ?>" target="_blank" class="btn-social btn-twitter" rel="noopener" title="Partager sur Twitter" aria-label="Partager sur Twitter">
                                    <i class="bi bi-twitter-x"></i>
                                </a>
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($base_url . '/article/' . $article_id); ?>" target="_blank" class="btn-social btn-facebook" rel="noopener" title="Partager sur Facebook" aria-label="Partager sur Facebook">
                                    <i class="bi bi-facebook"></i>
                                </a>
                                <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode($base_url . '/article/' . $article_id); ?>&title=<?php echo urlencode($article['title'] ?? ''); ?>" target="_blank" class="btn-social btn-linkedin" rel="noopener" title="Partager sur LinkedIn" aria-label="Partager sur LinkedIn">
                                    <i class="bi bi-linkedin"></i>
                                </a>
                                <a href="https://api.whatsapp.com/send?text=<?php echo urlencode($article['title'] . ' ' . $base_url . '/article/' . $article_id); ?>" target="_blank" class="btn-social btn-whatsapp" rel="noopener" title="Partager sur WhatsApp" aria-label="Partager sur WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                                <a href="https://t.me/share/url?url=<?php echo urlencode($base_url . '/article/' . $article_id); ?>&text=<?php echo urlencode($article['title'] ?? ''); ?>" target="_blank" class="btn-social btn-telegram" rel="noopener" title="Partager sur Telegram" aria-label="Partager sur Telegram">
                                    <i class="bi bi-telegram"></i>
                                </a>
                                <a href="mailto:?subject=<?php echo urlencode('Article scientifique: ' . ($article['title'] ?? '')); ?>&body=<?php echo urlencode('Bonjour,\n\nJ\'ai trouvé cet article scientifique qui pourrait vous intéresser:\n' . $article['title'] . '\n\n' . $base_url . '/article/' . $article_id); ?>" class="btn-social btn-email" title="Partager par email" aria-label="Partager par email">
                                    <i class="bi bi-envelope"></i>
                                </a>
                                <button class="btn-social btn-copy" id="copyLinkBtn" data-link="<?php echo $base_url . '/article/' . $article_id; ?>" title="Copier le lien" aria-label="Copier le lien">
                                    <i class="bi bi-link-45deg"></i>
                                </button>
                            </div>
                            <div class="copy-alert mt-2" id="copyAlert" style="display: none;">Lien copié !</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Référence -->
            <div class="col-lg-4 col-md-6">
                <div class="reference-section h-100">
                    <?php if (isset($article['doi']) && !empty($article['doi'])): ?>
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="mb-3 d-flex align-items-center fw-bold text-ca-primary">
                                <i class="bi bi-fingerprint me-2"></i> Référence
                            </h5>
                            <div class="flex-grow-1 d-flex align-items-center">
                                <p class="mb-0"><strong>DOI:</strong> <a href="https://doi.org/<?php echo htmlspecialchars($article['doi']); ?>" target="_blank" rel="noopener" class="text-decoration-none"><?php echo htmlspecialchars($article['doi']); ?></a></p>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column justify-content-center text-center">
                            <i class="bi bi-info-circle fs-1 text-muted mb-3"></i>
                            <p class="text-muted small mb-0">Aucune référence DOI disponible</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Commentaires -->
            <div class="col-lg-4 col-md-12">
                <div class="comments-section h-100">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="mb-3 d-flex align-items-center fw-bold text-ca-primary">
                                <i class="bi bi-chat-quote me-2"></i> Commentaires
                            </h5>
                            <div class="flex-grow-1 d-flex flex-column justify-content-center">
                                <p class="text-muted small mb-3">
                                    <strong><?php echo number_format($article['comment_count']); ?></strong> commentaire<?php echo $article['comment_count'] > 1 ? 's' : ''; ?>
                                </p>
                                <button type="button" class="btn btn-ca-primary w-100" data-bs-toggle="modal" data-bs-target="#commentModal">
                                    <i class="bi bi-chat-quote me-2"></i>Laisser un commentaire
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Section pleine largeur : Articles de la même catégorie -->
<?php if (!empty($related_articles)): ?>
<section class="related-articles-section">
    <div class="container-fluid">
        <div class="container">
            <h2 class="h4 mb-4 pb-2 border-bottom text-ca-primary fw-bold text-center">
                <i class="bi bi-collection me-2"></i>Articles dans la même catégorie
                                </h2>

            <div class="row g-4">
                <?php foreach ($related_articles as $related): ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card h-100 border-0 shadow-sm related-article-card">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="related-article-icon">
                                    <i class="bi bi-file-earmark-text fs-2 text-ca-primary"></i>
                                    </div>
                                <div class="flex-grow-1">
                                    <h6 class="card-title mb-2 fw-bold">
                                        <a href="/article/<?php echo $related['id']; ?>" class="text-decoration-none text-dark stretched-link">
                                            <?php echo htmlspecialchars(substr($related['title'], 0, 80)); ?>
                                            <?php if (strlen($related['title']) > 80): ?>...<?php endif; ?>
                                        </a>
                                    </h6>

                                    <?php if (!empty($related['abstract'])): ?>
                                    <p class="card-text small text-muted mb-2">
                                        <?php echo htmlspecialchars(substr(strip_tags($related['abstract']), 0, 120)); ?>
                                        <?php if (strlen(strip_tags($related['abstract'])) > 120): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="bi bi-calendar me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($related['citation_publication_date'])); ?>
                                        </small>
                                        <?php if ($related['comment_count'] > 0): ?>
                                        <small class="text-muted">
                                            <i class="bi bi-chat me-1"></i><?php echo $related['comment_count']; ?>
                                        </small>
                        <?php endif; ?>
                    </div>
                        </div>
                        </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                    </div>

            <!-- Lien vers tous les articles de la catégorie -->
            <div class="text-center mt-5">
                <a href="/recherche?category=<?php echo urlencode($article['category']); ?>" class="btn btn-outline-ca-primary btn-lg">
                    <i class="bi bi-grid me-2"></i>Voir tous les articles <?php echo htmlspecialchars($article['category']); ?>
                </a>
                                </div>
                            </div>
                        </div>
</section>
<?php endif; ?>

<!-- Modal pour les commentaires -->
<div class="modal fade" id="commentModal" tabindex="-1" aria-labelledby="commentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-ca-primary text-white">
                <h5 class="modal-title fw-bold" id="commentModalLabel">
                    <i class="bi bi-chat-quote me-2"></i>Laisser un commentaire
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

            <div class="modal-body p-4">
                <form method="POST" action="" id="commentForm">
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                            <?php
                            echo $_SESSION['success_message'];
                            unset($_SESSION['success_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                            <?php
                            echo $_SESSION['error_message'];
                            unset($_SESSION['error_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <p class="text-muted small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Partagez votre avis sur cet article scientifique. Votre commentaire sera examiné avant publication.
                        </p>
                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                            <label for="modal_author_name" class="form-label fw-bold">Nom complet</label>
                            <input type="text" class="form-control form-control-lg" id="modal_author_name" name="author_name"
                                                value="<?php echo isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']['username']) : ''; ?>" 
                                <?php echo isset($_SESSION['user']) ? 'readonly' : ''; ?> required>
                            <?php if (!isset($_SESSION['user'])): ?>
                                <div class="form-text">Votre nom sera affiché avec votre commentaire</div>
                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                            <label for="modal_author_email" class="form-label fw-bold">Adresse email</label>
                            <input type="email" class="form-control form-control-lg" id="modal_author_email" name="author_email"
                                                value="<?php echo isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']['email']) : ''; ?>" 
                                <?php echo isset($_SESSION['user']) ? 'readonly' : ''; ?> required>
                            <?php if (!isset($_SESSION['user'])): ?>
                                <div class="form-text">Votre email ne sera pas publié</div>
                            <?php endif; ?>
                                        </div>
                                    </div>

                    <div class="mb-4">
                        <label for="modal_comment" class="form-label fw-bold">Votre commentaire</label>
                        <textarea class="form-control form-control-lg" id="modal_comment" name="comment" rows="5" required
                            placeholder="Partagez votre analyse, vos questions ou vos remarques sur cet article..."></textarea>
                        <div class="form-text">Commentaire constructif et respectueux (minimum 10 caractères)</div>
                                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i>Annuler
                        </button>
                        <button type="submit" name="submit_comment" class="btn btn-ca-primary">
                                        <i class="bi bi-send me-2"></i>Publier le commentaire
                                    </button>
                    </div>
                                </form>
            </div>
        </div>
                            </div>
</div>

<!-- Section Commentaires - Liste des commentaires -->
<div id="comments" class="article-comments mt-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <h2 class="h4 mb-0 text-ca-primary fw-bold">Commentaires (<?php echo number_format($article['comment_count']); ?>)</h2>
        </div>

                        <!-- Liste des commentaires -->
                        <?php if (empty($comments)): ?>
                            <p class="text-muted">Aucun commentaire pour le moment. Soyez le premier à commenter !</p>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="card mb-3 border-0 shadow-sm">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h4 class="card-subtitle mb-0 fw-bold">
                                                <i class="bi bi-person-circle me-2 text-ca-primary"></i>
                                                <?php echo htmlspecialchars($comment['username'] ?? $comment['author_name']); ?>
                                            </h4>
                                            <small class="text-muted">
                                                <i class="bi bi-clock me-1"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?>
                                            </small>
                                        </div>
                                        <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Articles de la même catégorie -->
                    <?php
                    // Récupérer les articles de la même catégorie (5 maximum, excluant l'article actuel)
                    $stmt = $pdo->prepare("
                        SELECT a.id, a.title, a.abstract, a.category, a.citation_publication_date,
                               (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') as comment_count
                        FROM article_submissions a
                        WHERE a.category = ? AND a.id != ? AND a.status = 'published'
                        ORDER BY a.citation_publication_date DESC
                        LIMIT 5
                    ");
                    $stmt->execute([$article['category'], $article_id]);
                    $related_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Section pleine largeur : Articles de la même catégorie -->
<?php if (!empty($related_articles)): ?>
<section class="related-articles-section">
    <div class="container-fluid">
        <div class="container">
            <h2 class="h4 mb-4 pb-2 border-bottom text-ca-primary fw-bold text-center">
                <i class="bi bi-collection me-2"></i>Articles dans la même catégorie
            </h2>

            <div class="row g-4">
                <?php foreach ($related_articles as $related): ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card h-100 border-0 shadow-sm related-article-card">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="related-article-icon">
                                    <i class="bi bi-file-earmark-text fs-2 text-ca-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="card-title mb-2 fw-bold">
                                        <a href="/article/<?php echo $related['id']; ?>" class="text-decoration-none text-dark stretched-link">
                                            <?php echo htmlspecialchars(substr($related['title'], 0, 80)); ?>
                                            <?php if (strlen($related['title']) > 80): ?>...<?php endif; ?>
                                        </a>
                                    </h6>

                                    <?php if (!empty($related['abstract'])): ?>
                                    <p class="card-text small text-muted mb-2">
                                        <?php echo htmlspecialchars(substr(strip_tags($related['abstract']), 0, 120)); ?>
                                        <?php if (strlen(strip_tags($related['abstract'])) > 120): ?>...<?php endif; ?>
                                    </p>
                                    <?php endif; ?>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="bi bi-calendar me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($related['citation_publication_date'])); ?>
                                        </small>
                                        <?php if ($related['comment_count'] > 0): ?>
                                        <small class="text-muted">
                                            <i class="bi bi-chat me-1"></i><?php echo $related['comment_count']; ?>
                                        </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Lien vers tous les articles de la catégorie -->
            <div class="text-center mt-5">
                <a href="/recherche?category=<?php echo urlencode($article['category']); ?>" class="btn btn-outline-ca-primary btn-lg">
                    <i class="bi bi-grid me-2"></i>Voir tous les articles <?php echo htmlspecialchars($article['category']); ?>
                </a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

                </div>
            </div>
        </div>

       
        <?php if (!$isFreeAccess): ?>
        <div class="d-lg-none">
            <div class="mobile-purchase-banner">
                <div class="container-fluid px-3 py-3">
                    <div class="row align-items-center">
                        <div class="col-7">
                            <div class="mobile-banner-content">
                                <div class="mobile-banner-price">
                                    <span class="price-amount">2 USD</span>
                            </div>
                                <div class="mobile-banner-text">
                                    <strong>Article scientifique complet</strong><br>
                                    <small class="text-muted">Paiement sécurisé</small>
                        </div>
                    </div>
                        </div>
                        <div class="col-5 text-end">
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <button type="button" class="btn btn-ca-primary btn-lg px-4 py-2" data-bs-toggle="modal" data-bs-target="#mobilePaymentModal">
                                    <i class="bi bi-credit-card me-2"></i>Acheter
                                </button>
                            <?php else: ?>
                                <a href="/membre/connexion" class="btn btn-ca-primary btn-lg px-4 py-2">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                                </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Modal de paiement mobile -->
<?php if (!$isFreeAccess && isset($_SESSION['user_id'])): ?>
<div class="modal fade" id="mobilePaymentModal" tabindex="-1" aria-labelledby="mobilePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <!-- Header professionnel -->
            <div class="modal-header bg-ca-primary text-white">
                <h1 class="modal-title h4 mb-0 fw-bold" id="mobilePaymentModalLabel">
                    Accès à l'article scientifique
                </h1>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Informations de prix -->
                <div class="price-section text-center mb-4">
                    <div class="price-display mb-3">
                        <span class="price-amount">2 USD</span>
                    </div>
                    <p class="text-muted small">Article scientifique complet - Accès immédiat</p>
                </div>

                <!-- Formulaire de paiement -->
                <form method="POST" action="" id="mobile-payment-form">
                    <input type="hidden" name="action" value="direct_payment">

                    <!-- Messages d'état -->
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                            <?php
                            echo $_SESSION['success_message'];
                            unset($_SESSION['success_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                            <?php
                            echo $_SESSION['error_message'];
                            unset($_SESSION['error_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['warning_message'])): ?>
                        <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert">
                            <?php
                            echo $_SESSION['warning_message'];
                            unset($_SESSION['warning_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Sélection du mode de paiement -->
                    <div class="payment-method-selection mb-4">
                        <h5 class="mb-3 fw-bold text-center">
                            Mode de paiement
                        </h5>

                        <div class="payment-options">
                            <!-- Mobile Money -->
                            <div class="form-check payment-option-mobile mb-3">
                                <input class="form-check-input" type="radio" name="payment_type" id="mobile_money_modal" value="mobile" checked>
                                <label class="form-check-label d-flex align-items-center w-100" for="mobile_money_modal">
                                    <div class="payment-icon-wrapper me-3">
                                        <i class="bi bi-phone fs-4 text-ca-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">Mobile Money</div>
                                        <div class="text-muted small">Orange Money, M-Pesa, Airtel Money</div>
                                    </div>
                                    <div class="text-end">
                                        <i class="bi bi-check-circle-fill text-success fs-4 d-none" id="mobile-check"></i>
                                    </div>
                                </label>
                            </div>

                            <!-- Carte Bancaire -->
                            <div class="form-check payment-option-mobile mb-3">
                                <input class="form-check-input" type="radio" name="payment_type" id="card_payment_modal" value="card">
                                <label class="form-check-label d-flex align-items-center w-100" for="card_payment_modal">
                                    <div class="payment-icon-wrapper me-3">
                                        <i class="bi bi-credit-card fs-4 text-ca-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">Carte bancaire</div>
                                        <div class="text-muted small">Visa, MasterCard</div>
                                    </div>
                                    <div class="text-end">
                                        <i class="bi bi-check-circle-fill text-success fs-4 d-none" id="card-check"></i>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Champ téléphone pour Mobile Money -->
                        <div id="mobile-money-fields-modal" class="mt-4">
                            <div class="form-floating">
                                <input type="tel" class="form-control form-control-lg" id="modal_telephone" name="telephone" placeholder="243XXXXXXXXX"
                                    <?php
                                    if (isset($_SESSION['user_phone']) && !empty($_SESSION['user_phone'])) {
                                        echo 'value="' . htmlspecialchars($_SESSION['user_phone']) . '"';
                                    }
                                    ?>>
                                <label for="modal_telephone">
                                    <i class="bi bi-phone me-2"></i>Numéro de téléphone
                                </label>
                                <div class="form-text">Format: 243XXXXXXXXX</div>
                            </div>
                        </div>

                        <!-- Info pour carte bancaire -->
                        <div id="card-payment-info-modal" class="mt-4 d-none">
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                Vous serez redirigé vers la page sécurisée de FlexPay.
                            </div>
                        </div>
                    </div>

                    <!-- Bouton d'achat -->
                    <div class="purchase-button-section">
                        <button type="submit" class="btn btn-ca-primary btn-lg w-100 mb-3">
                            <i class="bi bi-credit-card me-2"></i>
                            Procéder au paiement
                        </button>

                        <div class="text-center">
                            <small class="text-muted">
                                Paiement sécurisé • Accès immédiat
                            </small>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function incrementDownloads(articleId) {
    fetch('/api/increment-download/' + articleId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        }
    });
}

// Vérification automatique du statut du paiement Mobile Money
<?php if ($isPendingPayment && !empty($pendingOrderNumber)): ?>
let checkInterval = null;

function checkPaymentStatus() {
    const orderNumber = '<?php echo htmlspecialchars($pendingOrderNumber, ENT_QUOTES); ?>';
    const articleId = <?php echo $article_id; ?>;
    
    fetch('/api/check-payment-status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            order_number: orderNumber,
            article_id: articleId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.status === 'completed') {
            // Paiement confirmé - arrêter la vérification et recharger la page
            if (checkInterval) {
                clearInterval(checkInterval);
            }
            window.location.href = '/article/' + articleId + '?payment=success';
        } else if (data.success && data.status === 'failed') {
            // Paiement échoué - arrêter la vérification
            if (checkInterval) {
                clearInterval(checkInterval);
            }
            document.getElementById('paymentStatusSpinner').style.display = 'none';
            document.querySelector('.payment-status-checker p').innerHTML = 
                '<span class="text-danger"><i class="bi bi-x-circle me-2"></i>Paiement échoué. Veuillez réessayer.</span>';
        }
        // Si pending, continuer à vérifier
    })
    .catch(error => {
        console.debug('Erreur vérification paiement:', error);
    });
}

// Vérifier toutes les 5 secondes pendant 2 minutes
checkInterval = setInterval(checkPaymentStatus, 5000);
setTimeout(() => {
    if (checkInterval) {
        clearInterval(checkInterval);
        checkInterval = null;
    }
    const spinner = document.getElementById('paymentStatusSpinner');
    const checkerText = document.querySelector('.payment-status-checker p');
    if (spinner) spinner.style.display = 'none';
    if (checkerText) {
        checkerText.innerHTML = 
            '<span class="text-muted">Vérification automatique terminée. Utilisez le bouton "Vérifier maintenant" si nécessaire.</span>';
    }
}, 120000); // 2 minutes

// Arrêter la vérification si l'utilisateur clique sur "Annuler"
document.addEventListener('DOMContentLoaded', function() {
    const cancelForm = document.querySelector('form[action=""][onsubmit*="annuler"]');
    if (cancelForm) {
        cancelForm.addEventListener('submit', function() {
            if (checkInterval) {
                clearInterval(checkInterval);
                checkInterval = null;
            }
        });
    }
});
<?php endif; ?>

// Script pour copier le lien
document.addEventListener('DOMContentLoaded', function() {
    const copyBtn = document.getElementById('copyLinkBtn');
    const copyAlert = document.getElementById('copyAlert');
    
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const link = this.getAttribute('data-link');
            navigator.clipboard.writeText(link).then(function() {
                copyAlert.style.display = 'block';
                copyAlert.classList.add('show-alert');
                setTimeout(function() {
                    copyAlert.classList.remove('show-alert');
                    setTimeout(function() {
                        copyAlert.style.display = 'none';
                    }, 300);
                }, 2000);
            });
        });
    }

    // Gestion des méthodes de paiement dans le panier
    const paymentOptions = document.querySelectorAll('input[name="payment_type"]');
    const mobileMoneyFields = document.getElementById('mobile-money-fields');
    const cardPaymentInfo = document.getElementById('card-payment-info');

    if (paymentOptions && mobileMoneyFields && cardPaymentInfo) {
        paymentOptions.forEach(option => {
            option.addEventListener('change', function() {
                if (this.value === 'mobile') {
                    mobileMoneyFields.classList.remove('d-none');
                    cardPaymentInfo.classList.add('d-none');
                } else if (this.value === 'card') {
                    mobileMoneyFields.classList.add('d-none');
                    cardPaymentInfo.classList.remove('d-none');
                }
            });
        });
    }

    // Gestion des onglets de paiement (ancienne méthode - conservée pour compatibilité)
    const paymentTabs = document.getElementById('paymentTabs');
    const paymentForm = document.getElementById('payment-form');
    
    if (paymentTabs && paymentForm) {
        // Ajouter un champ caché pour le type de paiement
        const paymentTypeInput = document.createElement('input');
        paymentTypeInput.type = 'hidden';
        paymentTypeInput.name = 'payment_type';
        paymentTypeInput.value = 'mobile';
        paymentForm.appendChild(paymentTypeInput);

        // Gérer le changement d'onglet
        paymentTabs.addEventListener('click', function(e) {
            if (e.target.matches('button[data-bs-toggle="pill"]')) {
                const target = e.target.getAttribute('data-bs-target');
                if (target === '#mobile') {
                    paymentTypeInput.value = 'mobile';
                } else if (target === '#card') {
                    paymentTypeInput.value = 'card';
                }
            }
        });
    }

    // Animation des options de paiement
    const paymentOptionElements = document.querySelectorAll('.payment-option');
    paymentOptionElements.forEach(option => {
        option.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 8px rgba(0,0,0,0.1)';
        });

        option.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });

    // Gestion de la modal mobile
    const mobilePaymentModal = document.getElementById('mobilePaymentModal');
    if (mobilePaymentModal) {
        // Gestion des options de paiement dans la modal
        const modalPaymentOptions = document.querySelectorAll('input[name="payment_type"]');
        const mobileMoneyFieldsModal = document.getElementById('mobile-money-fields-modal');
        const cardPaymentInfoModal = document.getElementById('card-payment-info-modal');

        if (modalPaymentOptions && mobileMoneyFieldsModal && cardPaymentInfoModal) {
            modalPaymentOptions.forEach(option => {
                option.addEventListener('change', function() {
                    if (this.value === 'mobile') {
                        mobileMoneyFieldsModal.classList.remove('d-none');
                        cardPaymentInfoModal.classList.add('d-none');
                    } else if (this.value === 'card') {
                        mobileMoneyFieldsModal.classList.add('d-none');
                        cardPaymentInfoModal.classList.remove('d-none');
                    }
                });
            });
        }
    }

    // Gestion de la modal des commentaires
    const commentModal = document.getElementById('commentModal');
    if (commentModal) {
        // Réinitialiser le formulaire quand la modal se ferme
        commentModal.addEventListener('hidden.bs.modal', function () {
            const form = document.getElementById('commentForm');
            if (form) {
                form.reset();
                // Supprimer les messages d'alerte
                const alerts = form.querySelectorAll('.alert');
                alerts.forEach(alert => alert.remove());
            }
        });

        // Validation du formulaire
        const commentForm = document.getElementById('commentForm');
        if (commentForm) {
            commentForm.addEventListener('submit', function(e) {
                const commentTextarea = document.getElementById('modal_comment');
                if (commentTextarea && commentTextarea.value.trim().length < 10) {
                    e.preventDefault();
                    alert('Votre commentaire doit contenir au moins 10 caractères.');
                    return false;
                }
            });
        }
    }
});
</script>

<style>
/* Couleurs Congo-Afrique */
.text-ca-primary {
    color: #009d3d !important;
}

.bg-ca-primary {
    background-color: #009d3d !important;
}

.border-ca-primary {
    border-color: #009d3d !important;
}

/* Styles des boutons */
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

/* Style des onglets de paiement */
.nav-pills .nav-link {
    color: #333;
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    margin: 0 5px;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.nav-pills .nav-link:hover {
    background-color: #e9ecef;
    border-color: #ced4da;
}

.nav-pills .nav-link.active {
    background-color: #009d3d;
    color: white;
    border-color: #009d3d;
    box-shadow: 0 2px 4px rgba(0, 157, 61, 0.2);
}

.nav-pills .nav-link i {
    margin-right: 8px;
    font-size: 1.1em;
}

/* Style des badges de paiement */
.payment-methods .badge {
    background-color: #f8f9fa;
    color: #333;
    border: 1px solid #dee2e6;
    padding: 8px 12px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.payment-methods .badge:hover {
    background-color: #e9ecef;
    border-color: #ced4da;
}

.payment-methods .badge i {
    color: #009d3d;
    margin-right: 5px;
}

/* Style du formulaire de paiement */
.form-floating > .form-control:focus {
    border-color: #009d3d;
    box-shadow: 0 0 0 0.25rem rgba(0, 157, 61, 0.25);
}

.form-floating > label {
    color: #495057;
}

.form-text {
    color: #6c757d;
}

/* Style des alertes */
.alert-info {
    background-color: #e8f4f8;
    border-color: #b8dae4;
    color: #0c5460;
}

.alert-info i {
    color: #009d3d;
}

/* Style des cartes */
.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,.05) !important;
}

/* Style de l'abstract */
.article-abstract {
    transition: all 0.3s ease;
}

.article-abstract:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,.05);
}

/* Style des statistiques */
.article-stats .card-body {
    transition: all 0.3s ease;
}

.article-stats .card-body:hover {
    background-color: #f8f9fa;
}

.article-stats .card-body:hover i {
    transform: scale(1.2);
}

.article-stats i {
    transition: transform 0.3s ease;
}

/* Style du formulaire de commentaire */
#comment {
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

#comment:focus {
    border-color: #009d3d;
    box-shadow: 0 0 0 0.25rem rgba(0, 157, 61, 0.25);
}

/* Animation des icônes */
.bi {
    transition: transform 0.3s ease;
}

.card:hover .bi {
    transform: scale(1.1);
}

/* Styles pour les boutons de partage */
.social-share-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    justify-content: flex-start;
}

.btn-social {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    color: white;
    text-decoration: none;
    font-size: 20px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    box-shadow: 0 3px 5px rgba(0,0,0,0.1);
}

.btn-social:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 10px rgba(0,0,0,0.15);
}

.btn-twitter {
    background-color: #1DA1F2;
}

.btn-facebook {
    background-color: #4267B2;
}

.btn-linkedin {
    background-color: #0077B5;
}

.btn-whatsapp {
    background-color: #25D366;
}

.btn-telegram {
    background-color: #0088cc;
}

.btn-email {
    background-color: #D44638;
}

.btn-copy {
    background-color: #6c757d;
}

.copy-alert {
    background-color: rgba(0, 157, 61, 0.9);
    color: white;
    padding: 6px 12px;
    border-radius: 4px;
    display: inline-block;
    font-size: 14px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.copy-alert.show-alert {
    opacity: 1;
}

/* Responsive design pour les boutons de partage */
@media (max-width: 576px) {
    .social-share-buttons {
        justify-content: center;
    }
    
    .btn-social {
        width: 40px;
        height: 40px;
        font-size: 18px;
    }
}

.honor-badge {
    width: 18px;
    height: 18px;
    vertical-align: middle;
    margin-left: 5px;
    object-fit: cover;
}

/* Styles pour le panier */
.cart-sidebar .card {
    transition: all 0.3s ease;
}

.cart-sidebar .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.cart-item {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    background-color: #f8f9fa;
    transition: all 0.3s ease;
}

.cart-item:hover {
    background-color: #fff;
    border-color: #009d3d;
    box-shadow: 0 2px 8px rgba(0, 157, 61, 0.1);
}

.cart-item-image {
    flex-shrink: 0;
}

.cart-item-title {
    font-size: 0.95rem;
    line-height: 1.3;
    color: #333;
}

.cart-item-price {
    font-weight: 600;
}

.cart-summary {
    background-color: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
}

.payment-option {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    background-color: #fff;
    transition: all 0.3s ease;
    cursor: pointer;
}

.payment-option:hover {
    border-color: #009d3d;
    background-color: #f8fff9;
}

.payment-option input[type="radio"]:checked + label {
    color: #009d3d;
}

.payment-option input[type="radio"]:checked ~ .payment-option {
    border-color: #009d3d;
    background-color: #f8fff9;
}

/* Styles pour la bannière mobile */
.mobile-purchase-banner {
    background-color: #009d3d;
    color: white;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 1050;
    box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
}

.mobile-banner-content {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.mobile-banner-price {
    margin-bottom: 4px;
}

.price-amount {
    font-size: 1.4rem;
    font-weight: bold;
}

.mobile-banner-text strong {
    font-size: 0.9rem;
    display: block;
    margin-bottom: 2px;
}

.mobile-purchase-banner .btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.mobile-purchase-banner .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

/* Styles pour la modal mobile */
.modal-content {
    border-radius: 12px;
    overflow: hidden;
}

/* Prix dans la modal */
.price-display {
    padding: 20px;
    background-color: #f8f9fa;
    border-radius: 8px;
    border: 2px solid #009d3d;
}

.price-amount {
    font-size: 2rem;
    font-weight: bold;
    color: #009d3d;
}

/* Options de paiement mobile */
.payment-option-mobile {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 16px;
    background-color: #fff;
    transition: all 0.3s ease;
    cursor: pointer;
    margin-bottom: 12px;
}

.payment-option-mobile:hover {
    border-color: #009d3d;
    background-color: #f8f9fa;
}

.payment-option-mobile input[type="radio"]:checked + label {
    border-color: #009d3d !important;
    background-color: #f8fff9 !important;
}

.payment-icon-wrapper {
    width: 48px;
    height: 48px;
    border-radius: 8px;
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Section bouton d'achat */
.purchase-button-section .btn {
    transition: all 0.3s ease;
}

.purchase-button-section .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 157, 61, 0.3);
}

/* Section pleine largeur pour les articles liés */
.related-articles-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    padding: 4rem 0;
    margin-top: 3rem;
    border-top: 1px solid #e9ecef;
}

.related-articles-section .container-fluid {
    padding-left: 0;
    padding-right: 0;
}

.related-articles-section .container {
    max-width: 1200px;
    padding-left: 2rem;
    padding-right: 2rem;
}

.related-article-card {
    transition: all 0.3s ease;
    border-radius: 12px;
    overflow: hidden;
    background: white;
}

.related-article-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.15);
}

.related-article-icon {
    opacity: 0.7;
    transition: opacity 0.3s ease;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: 50%;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.related-article-card:hover .related-article-icon {
    opacity: 1;
    background: linear-gradient(135deg, #009d3d, #007a2f);
    color: white;
    transform: scale(1.1);
}

.related-article-card .stretched-link {
    position: relative;
    z-index: 2;
}

.related-article-card .card-body {
    position: relative;
}

.btn-outline-ca-primary {
    color: #009d3d;
    border-color: #009d3d;
    background-color: transparent;
    transition: all 0.3s ease;
    font-weight: 600;
    padding: 0.75rem 2rem;
}

.btn-outline-ca-primary:hover {
    color: white;
    background-color: #009d3d;
    border-color: #009d3d;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 157, 61, 0.4);
}

/* Responsive pour les articles liés */
@media (max-width: 992px) {
    .related-articles-section {
        padding: 3rem 0;
    }

    .related-articles-section .container {
        padding-left: 1.5rem;
        padding-right: 1.5rem;
    }
}

@media (max-width: 768px) {
    .related-articles-section {
        padding: 2.5rem 0;
        margin-top: 2rem;
    }

    .related-article-card:hover {
        transform: translateY(-4px);
    }
}

@media (max-width: 576px) {
    .related-articles-section .row {
        --bs-gutter-x: 1rem;
    }

    .related-articles-section .container {
        padding-left: 1rem;
        padding-right: 1rem;
    }

    .related-article-card {
        margin-bottom: 1rem;
    }

    .btn-outline-ca-primary {
        width: 100%;
        padding: 0.875rem 1.5rem;
    }
}

/* Styles pour la section des actions d'article */
.article-actions-section {
    background-color: #f8f9fa;
    padding: 3rem 0;
    margin-top: 2rem;
    border-top: 1px solid #e9ecef;
    border-bottom: 1px solid #e9ecef;
}

.article-actions-section .card {
    transition: all 0.3s ease;
    height: 100%;
}

.article-actions-section .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.article-actions-section .card-body {
    padding: 2rem;
}

.mobile-cart-section .btn {
    transition: all 0.3s ease;
}

.mobile-cart-section .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 157, 61, 0.3);
}

/* Responsive pour la section des actions */
@media (max-width: 768px) {
    .article-actions-section {
        padding: 2rem 0;
        margin-top: 1.5rem;
    }

    .article-actions-section .card-body {
        padding: 1.5rem;
    }
}

@media (max-width: 576px) {
    .article-actions-section .row {
        --bs-gutter-x: 1rem;
    }

    .article-actions-section .card-body {
        padding: 1rem;
    }

    .share-section .social-share-buttons {
        justify-content: center;
    }
}

/* Responsive pour la modal */
@media (max-width: 991.98px) {
    /* Ajouter du padding bottom pour la bannière mobile */
    body {
        padding-bottom: 80px;
    }
}

@media (max-width: 576px) {
    .modal-dialog {
        margin: 10px;
    }

    .mobile-purchase-banner .col-7 {
        padding-right: 8px;
    }

    .mobile-purchase-banner .col-5 {
        padding-left: 8px;
    }

    body {
        padding-bottom: 100px;
    }
}

.payment-security .badge {
    font-size: 0.75rem;
}

/* Animation du panier */
@keyframes cartPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.02); }
    100% { transform: scale(1); }
}

.cart-sidebar .card-header {
    background: linear-gradient(135deg, #009d3d, #007a2f);
    border-bottom: none;
}

/* Responsive pour le panier */
@media (max-width: 991.98px) {
    .cart-sidebar {
        margin-top: 30px;
    }

    .cart-sidebar .sticky-top {
        position: static !important;
    }

    .cart-item {
        padding: 12px;
    }

    .cart-summary {
        padding: 15px;
    }
}

@media (max-width: 576px) {
    .cart-item-image {
        display: none;
    }

    .cart-item-details {
        min-width: 0;
    }

    .payment-option {
        padding: 12px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 
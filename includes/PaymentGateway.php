<?php

class PaymentGateway {
    private $pdo;
    private $mobileMoneyApiKey;
    private $mobileMoneyApiSecret;
    private $visaApiKey;
    private $visaApiSecret;
    private $webhookSecret;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->mobileMoneyApiKey = getenv('MOBILE_MONEY_API_KEY');
        $this->mobileMoneyApiSecret = getenv('MOBILE_MONEY_API_SECRET');
        $this->visaApiKey = getenv('VISA_API_KEY');
        $this->visaApiSecret = getenv('VISA_API_SECRET');
        $this->webhookSecret = getenv('PAYMENT_WEBHOOK_SECRET');
    }

    // Initialiser un paiement Mobile Money
    public function initiateMobileMoneyPayment($userId, $planId, $phoneNumber) {
        try {
            // Récupérer les informations du plan
            $stmt = $this->pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
            $stmt->execute([$planId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                throw new Exception("Plan d'abonnement non trouvé");
            }

            // Générer un ID de transaction unique
            $transactionId = 'MM_' . time() . '_' . uniqid();

            // Appeler l'API Mobile Money
            $response = $this->callMobileMoneyApi([
                'amount' => $plan['price'],
                'phone_number' => $phoneNumber,
                'transaction_id' => $transactionId,
                'callback_url' => SITE_URL . '/payment/callback.php'
            ]);

            // Enregistrer la transaction
            $stmt = $this->pdo->prepare("
                INSERT INTO transactions (user_id, plan_id, amount, payment_method, transaction_id, payment_details)
                VALUES (?, ?, ?, 'mobile_money', ?, ?)
            ");
            $stmt->execute([
                $userId,
                $planId,
                $plan['price'],
                $transactionId,
                json_encode($response)
            ]);

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'payment_url' => $response['payment_url']
            ];

        } catch (Exception $e) {
            error_log("Erreur de paiement Mobile Money : " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    // Initialiser un paiement Visa
    public function initiateVisaPayment($userId, $planId, $cardDetails) {
        try {
            // Récupérer les informations du plan
            $stmt = $this->pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
            $stmt->execute([$planId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                throw new Exception("Plan d'abonnement non trouvé");
            }

            // Générer un ID de transaction unique
            $transactionId = 'VISA_' . time() . '_' . uniqid();

            // Appeler l'API Visa
            $response = $this->callVisaApi([
                'amount' => $plan['price'],
                'card_details' => $cardDetails,
                'transaction_id' => $transactionId,
                'callback_url' => SITE_URL . '/payment/callback.php'
            ]);

            // Enregistrer la transaction
            $stmt = $this->pdo->prepare("
                INSERT INTO transactions (user_id, plan_id, amount, payment_method, transaction_id, payment_details)
                VALUES (?, ?, ?, 'visa', ?, ?)
            ");
            $stmt->execute([
                $userId,
                $planId,
                $plan['price'],
                $transactionId,
                json_encode($response)
            ]);

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'payment_url' => $response['payment_url']
            ];

        } catch (Exception $e) {
            error_log("Erreur de paiement Visa : " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    // Traiter le callback de paiement
    public function handlePaymentCallback($data) {
        try {
            // Vérifier la signature du webhook
            if (!$this->verifyWebhookSignature($data)) {
                throw new Exception("Signature invalide");
            }

            $transactionId = $data['transaction_id'];
            $status = $data['status'];

            // Mettre à jour le statut de la transaction
            $stmt = $this->pdo->prepare("
                UPDATE transactions 
                SET status = ?, payment_details = JSON_MERGE_PATCH(payment_details, ?)
                WHERE transaction_id = ?
            ");
            $stmt->execute([
                $status,
                json_encode($data),
                $transactionId
            ]);

            if ($status === 'completed') {
                // Récupérer les informations de la transaction
                $stmt = $this->pdo->prepare("
                    SELECT t.*, p.duration 
                    FROM transactions t 
                    JOIN subscription_plans p ON t.plan_id = p.id 
                    WHERE t.transaction_id = ?
                ");
                $stmt->execute([$transactionId]);
                $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

                // Créer l'abonnement actif
                $stmt = $this->pdo->prepare("
                    INSERT INTO active_subscriptions 
                    (user_id, plan_id, transaction_id, start_date, end_date)
                    VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY))
                ");
                $stmt->execute([
                    $transaction['user_id'],
                    $transaction['plan_id'],
                    $transaction['id'],
                    $transaction['duration']
                ]);
            }

            return ['success' => true];

        } catch (Exception $e) {
            error_log("Erreur de callback de paiement : " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    // Vérifier la signature du webhook
    private function verifyWebhookSignature($data) {
        $signature = $_SERVER['HTTP_X_PAYMENT_SIGNATURE'] ?? '';
        $payload = json_encode($data);
        $expectedSignature = hash_hmac('sha256', $payload, $this->webhookSecret);
        return hash_equals($expectedSignature, $signature);
    }

    // Appeler l'API Mobile Money
    private function callMobileMoneyApi($data) {
        $ch = curl_init('https://api.mobilemoney.com/v1/payments');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->mobileMoneyApiKey,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new Exception("Erreur API Mobile Money : " . $response);
        }

        return json_decode($response, true);
    }

    // Appeler l'API Visa
    private function callVisaApi($data) {
        $ch = curl_init('https://api.visa.com/v1/payments');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->visaApiKey,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new Exception("Erreur API Visa : " . $response);
        }

        return json_decode($response, true);
    }
} 
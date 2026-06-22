<?php

namespace App\Services;

class FlexPayService
{
    private $merchantId;
    private $token;
    private $baseUrl;

    public function __construct()
    {
        $this->merchantId = $_ENV['FLEXPAY_MERCHANT_ID'] ?? getenv('FLEXPAY_MERCHANT_ID');
        $this->token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');
        $this->baseUrl = 'https://backend.flexpay.cd/api/rest/v1/paymentService';

        if (empty($this->merchantId) || empty($this->token)) {
            throw new \Exception("Configuration FlexPay manquante. Veuillez vérifier les variables d'environnement.");
        }
    }

    public function createPayment($amount, $phone, $description = 'Paiement Congo Afrique')
    {
        try {
            $client = new \GuzzleHttp\Client();
            
            $orderNumber = uniqid('CA') . time();
            
            $response = $client->post($this->baseUrl, [
                'headers' => [
                    'Authorization' => $this->token,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'merchant' => $this->merchantId,
                    'amount' => $amount,
                    'currency' => 'USD',
                    'phone' => $phone,
                    'orderNumber' => $orderNumber,
                    'description' => $description,
                    'callbackUrl' => 'https://' . $_SERVER['HTTP_HOST'] . '/payment/callback.php',
                    'returnUrl' => 'https://' . $_SERVER['HTTP_HOST'] . '/payment/retour.php'
                ]
            ]);

            $result = json_decode($response->getBody()->getContents(), true);

            if ($result['code'] === '1') {
                return [
                    'success' => true,
                    'payment_url' => $result['payment_url'] ?? null,
                    'reference' => $result['reference'],
                    'orderNumber' => $orderNumber
                ];
            }

            return [
                'success' => false,
                'message' => $result['message'] ?? 'Erreur lors de la création du paiement'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
} 
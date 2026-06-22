<?php
// includes/crossref_deposit.php - Fonction de dépôt Crossref conforme à la documentation officielle

class CrossrefDeposit {
    private $login;
    private $password;
    private $testMode;
    private $depositUrl;
    
    public function __construct($login, $password, $testMode = false) {
        $this->login = $login;
        $this->password = $password;
        $this->testMode = $testMode;
        
        // URLs Crossref officielles selon la documentation
        $testUrl = "https://test.crossref.org/servlet/deposit";
        $prodUrl = "https://doi.crossref.org/servlet/deposit";
        $this->depositUrl = $this->testMode ? $testUrl : $prodUrl;
    }
    
    public function getDepositUrl() {
        return $this->depositUrl;
    }
    
    public function setDepositUrl($url) {
        $this->depositUrl = $url;
    }
    
    public function deposit($xmlFilePath, $method = 'POST') {
        // Vérifier que le fichier existe
        if (!file_exists($xmlFilePath)) {
            return [
                'success' => false,
                'error' => 'Fichier XML introuvable : ' . $xmlFilePath,
                'http_code' => 0,
                'response' => '',
                'duration' => 0,
                'url' => $this->depositUrl
            ];
        }
        
        // Préparer la requête cURL selon la documentation Crossref
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->depositUrl);
        
        // Configurer la méthode HTTP
        if ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, file_get_contents($xmlFilePath));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/xml',
                'Accept: */*',
                'Accept-Language: fr-FR,fr;q=0.9,en;q=0.8'
            ]);
        } else {
            // Méthode POST par défaut
            curl_setopt($ch, CURLOPT_POST, true);
            
            // Format multipart/form-data requis par Crossref
            curl_setopt($ch, CURLOPT_POSTFIELDS, [
                'operation' => 'doMDUpload',           // Type d'opération pour métadonnées
                'usr' => $this->login,                 // Nom d'utilisateur Crossref (CORRIGÉ)
                'pwd' => $this->password,              // Mot de passe Crossref (CORRIGÉ)
                'fname' => new CURLFile($xmlFilePath)  // Fichier XML à déposer
            ]);
            
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Accept: */*',
                'Accept-Language: fr-FR,fr;q=0.9,en;q=0.8'
            ]);
        }
        
        // Options cURL recommandées
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);  // Timeout plus long pour les gros fichiers
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Submission System v1.0');
        
        // Exécuter la requête
        $startTime = microtime(true);
        $response = curl_exec($ch);
        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000);
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        
        // Analyser le résultat selon les codes de réponse Crossref
        $success = false;
        $error = null;
        
        if ($curlError) {
            $error = 'Erreur de connexion : ' . $curlError;
        } elseif ($httpCode == 200) {
            // Vérifier si la réponse contient des erreurs XML
            if (stripos($response, 'SUCCESS') !== false || stripos($response, 'batch_id') !== false) {
                $success = true;
            } else {
                $error = 'Dépôt rejeté par Crossref - Vérifiez le contenu XML';
            }
        } elseif ($httpCode == 401) {
            $error = 'Authentification échouée (401) - Vérifiez vos identifiants Crossref';
        } elseif ($httpCode == 429) {
            $error = 'Limite de soumissions atteinte (429) - Plus de 10,000 soumissions en attente';
        } elseif ($httpCode == 400) {
            $error = 'Requête invalide (400) - Format XML ou paramètres incorrects';
        } elseif ($httpCode == 500) {
            $error = 'Erreur serveur Crossref (500) - Réessayez plus tard';
        } else {
            $error = 'Erreur HTTP ' . $httpCode . ' - Réponse: ' . substr($response, 0, 200);
        }
        
        return [
            'success' => $success,
            'error' => $error,
            'http_code' => $httpCode,
            'response' => $response,
            'duration' => $duration,
            'url' => $effectiveUrl ?: $this->depositUrl
        ];
    }
    
    /**
     * Méthode utilitaire pour tester la connexion Crossref
     */
    public function testConnection() {
        $testXml = '<?xml version="1.0" encoding="UTF-8"?>
<doi_batch version="4.3.7" xmlns="http://www.crossref.org/schema/4.3.7">
    <head>
        <doi_batch_id>test_' . time() . '</doi_batch_id>
        <timestamp>' . time() . '</timestamp>
        <depositor>
            <depositor_name>Test Congo-Afrique</depositor_name>
            <email_address>' . $this->login . '</email_address>
        </depositor>
        <registrant>Congo-Afrique</registrant>
    </head>
    <body/>
</doi_batch>';
        
        $tempFile = tempnam(sys_get_temp_dir(), 'crossref_test_');
        file_put_contents($tempFile, $testXml);
        
        $result = $this->deposit($tempFile);
        unlink($tempFile);
        
        return $result;
    }
}
?> 
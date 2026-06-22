<?php
// includes/crossref_deposit_v2.php - Version corrigée avec les bonnes URLs Crossref

class CrossrefDepositV2 {
    private $login;
    private $password;
    private $testMode;
    
    public function __construct($login, $password, $testMode = false) {
        $this->login = $login;
        $this->password = $password;
        $this->testMode = $testMode;
    }
    
    public function deposit($xmlFilePath) {
        // URLs Crossref officielles CORRIGÉES
        $testUrl = "https://test.crossref.org/servlet/deposit";
        $prodUrl = "https://doi.crossref.org/servlet/deposit";
        $depositUrl = $this->testMode ? $testUrl : $prodUrl;
        
        // Vérifier que le fichier existe
        if (!file_exists($xmlFilePath)) {
            return [
                'success' => false,
                'error' => 'Fichier XML introuvable : ' . $xmlFilePath,
                'http_code' => 0,
                'response' => '',
                'duration' => 0,
                'url' => $depositUrl
            ];
        }
        
        // Essayer différentes méthodes de dépôt
        $methods = [
            'method1' => $this->depositMethod1($xmlFilePath, $depositUrl),
            'method2' => $this->depositMethod2($xmlFilePath, $depositUrl),
            'method3' => $this->depositMethod3($xmlFilePath, $depositUrl)
        ];
        
        // Retourner le premier succès ou la dernière erreur
        foreach ($methods as $method => $result) {
            if ($result['success']) {
                $result['method_used'] = $method;
                return $result;
            }
        }
        
        // Si aucune méthode n'a fonctionné, retourner la dernière erreur
        $lastResult = end($methods);
        $lastResult['error'] = 'Toutes les méthodes de dépôt ont échoué. ' . $lastResult['error'];
        return $lastResult;
    }
    
    /**
     * Méthode 1 : Dépôt standard avec multipart/form-data
     */
    private function depositMethod1($xmlFilePath, $depositUrl) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $depositUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'operation' => 'doMDUpload',
            'login_id' => $this->login,
            'login_passwd' => $this->password,
            'fname' => new CURLFile($xmlFilePath)
        ]);
        
        return $this->executeCurlRequest($ch, $depositUrl);
    }
    
    /**
     * Méthode 2 : Dépôt avec XML en contenu brut
     */
    private function depositMethod2($xmlFilePath, $depositUrl) {
        $xmlContent = file_get_contents($xmlFilePath);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $depositUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xmlContent);
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/xml',
            'Content-Length: ' . strlen($xmlContent),
            'Authorization: Basic ' . base64_encode($this->login . ':' . $this->password)
        ]);
        
        return $this->executeCurlRequest($ch, $depositUrl);
    }
    
    /**
     * Méthode 3 : Dépôt avec paramètres URL
     */
    private function depositMethod3($xmlFilePath, $depositUrl) {
        $xmlContent = file_get_contents($xmlFilePath);
        
        $ch = curl_init();
        $url = $depositUrl . '?' . http_build_query([
            'operation' => 'doMDUpload',
            'login_id' => $this->login,
            'login_passwd' => $this->password
        ]);
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xmlContent);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/xml'
        ]);
        
        return $this->executeCurlRequest($ch, $url);
    }
    
    /**
     * Exécute une requête cURL et analyse la réponse
     */
    private function executeCurlRequest($ch, $url) {
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Congo-Afrique Submission System v2.0');
        
        $startTime = microtime(true);
        $response = curl_exec($ch);
        $endTime = microtime(true);
        $duration = round(($endTime - $startTime) * 1000);
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        
        // Analyser la réponse
        $success = false;
        $error = null;
        
        if ($curlError) {
            $error = 'Erreur de connexion : ' . $curlError;
        } elseif ($httpCode == 200) {
            // Vérifier si la réponse contient des indicateurs de succès
            if (stripos($response, 'SUCCESS') !== false || 
                stripos($response, 'batch_id') !== false ||
                stripos($response, 'doi_batch_diagnostic') !== false) {
                $success = true;
            } else {
                $error = 'Dépôt rejeté - Réponse: ' . substr($response, 0, 200);
            }
        } elseif ($httpCode == 401) {
            $error = 'Authentification échouée (401) - Vérifiez vos identifiants';
        } elseif ($httpCode == 403) {
            $error = 'Accès refusé (403) - Vérifiez vos permissions Crossref';
        } elseif ($httpCode == 429) {
            $error = 'Limite de soumissions atteinte (429)';
        } elseif ($httpCode == 400) {
            $error = 'Requête invalide (400) - Format XML incorrect';
        } elseif ($httpCode == 500) {
            $error = 'Erreur serveur Crossref (500)';
        } else {
            $error = 'Erreur HTTP ' . $httpCode . ' - Réponse: ' . substr($response, 0, 200);
        }
        
        return [
            'success' => $success,
            'error' => $error,
            'http_code' => $httpCode,
            'response' => $response,
            'duration' => $duration,
            'url' => $effectiveUrl ?: $url
        ];
    }
    
    /**
     * Test de connexion avec XML minimal
     */
    public function testConnection() {
        $testXml = '<?xml version="1.0" encoding="UTF-8"?>
<doi_batch version="4.4.2" xmlns="http://www.crossref.org/schema/4.4.2">
    <head>
        <doi_batch_id>test_' . time() . '</doi_batch_id>
        <timestamp>' . date('YmdHis') . '000</timestamp>
        <depositor>
            <depositor_name>' . $this->login . '</depositor_name>
            <email_address>' . $this->login . '</email_address>
        </depositor>
        <registrant>WEB-FORM</registrant>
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
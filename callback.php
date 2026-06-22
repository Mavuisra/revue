<?php
/**
 * Callback FlexPay - VERSION SÉCURISÉE
 * Version: 2.0
 * Date: 2025-01-18
 * 
 * Ce fichier reçoit les notifications de paiement de FlexPay
 * et met à jour le statut des transactions dans la base de données
 * 
 * SÉCURITÉ:
 * - Vérification de signature HMAC
 * - Vérification IP FlexPay
 * - Validation des montants
 * - Transaction SQL avec lock
 * - Logging détaillé
 * - Protection contre double traitement
 */

// Configuration stricte des erreurs
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/security_config.php';
require_once __DIR__ . '/includes/security_helpers.php';

// Définir les headers de sécurité
setSecurityHeaders();

// Fonction pour répondre avec une erreur
function respondError($message, $code = 400, $details = []) {
    securityLog('callback_error', array_merge(['message' => $message], $details), 'WARNING');
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

// Fonction pour répondre avec succès
function respondSuccess($message, $data = []) {
    securityLog('callback_success', array_merge(['message' => $message], $data), 'INFO');
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
    exit;
}

try {
    // ========================================================================
    // 1. LOGS INITIAL
    // ========================================================================
    securityLog('callback_received', [
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ], 'INFO');

    // ========================================================================
    // 2. RÉCUPÉRATION DES DONNÉES
    // ========================================================================
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        respondError('Aucune donnée reçue', 400);
    }

    // Vérifier la taille des données (protection DoS)
    if (strlen($input) > MAX_JSON_SIZE) {
        respondError('Données trop volumineuses', 413);
    }

    // Log des données brutes (sans informations sensibles)
    securityLog('callback_data_received', [
        'size' => strlen($input),
        'preview' => substr($input, 0, 100)
    ], 'DEBUG');

    // Décoder les données JSON
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        respondError('Données JSON invalides: ' . json_last_error_msg(), 400);
    }

    // ========================================================================
    // 3. VALIDATION DES CHAMPS OBLIGATOIRES
    // ========================================================================
    $requiredFields = ['reference', 'orderNumber'];
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            respondError("Champ obligatoire manquant: {$field}", 400, ['field' => $field]);
        }
    }

    $reference = sanitizeInput($data['reference'], 'string');
    $orderNumber = sanitizeInput($data['orderNumber'], 'string');

    securityLog('callback_processing', [
        'reference' => $reference,
        'orderNumber' => $orderNumber
    ], 'INFO');

    // ========================================================================
    // 3.5. LOG AUTOMATIQUE DES IPs (MODE TEMPORAIRE)
    // ========================================================================
    // Si LOG_ALL_CALLBACK_IPS est activé, logger toutes les IPs reçues
    // pour identification ultérieure des IPs FlexPay officielles
    if (defined('LOG_ALL_CALLBACK_IPS') && LOG_ALL_CALLBACK_IPS) {
        $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $forwardedIP = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        $realIP = $_SERVER['HTTP_X_REAL_IP'] ?? '';
        
        securityLog('callback_ip_logged', [
            'orderNumber' => $orderNumber,
            'remote_addr' => $clientIP,
            'x_forwarded_for' => $forwardedIP,
            'x_real_ip' => $realIP,
            'all_headers' => getallheaders(),
            'note' => 'IP loguée pour identification FlexPay - À ajouter dans FLEXPAY_ALLOWED_IPS'
        ], 'INFO');
        
        // Écrire aussi dans un fichier dédié pour faciliter la consultation
        $ipLogFile = __DIR__ . '/logs/flexpay_ips.log';
        $ipLogDir = dirname($ipLogFile);
        if (!is_dir($ipLogDir)) {
            mkdir($ipLogDir, 0755, true);
        }
        
        $ipLogEntry = date('Y-m-d H:i:s') . " | Order: {$orderNumber} | IP: {$clientIP}";
        if (!empty($forwardedIP)) {
            $ipLogEntry .= " | Forwarded: {$forwardedIP}";
        }
        if (!empty($realIP)) {
            $ipLogEntry .= " | Real-IP: {$realIP}";
        }
        $ipLogEntry .= PHP_EOL;
        
        file_put_contents($ipLogFile, $ipLogEntry, FILE_APPEND | LOCK_EX);
    }

    // ========================================================================
    // 4. VÉRIFICATION DE SÉCURITÉ FLEXPAY
    // ========================================================================
    
    $verificationMode = FLEXPAY_VERIFICATION_MODE;
    $isAuthenticated = false;
    
    switch ($verificationMode) {
        case 'signature':
            // Vérification par signature HMAC
            $signature = $_SERVER['HTTP_X_FLEXPAY_SIGNATURE'] ?? 
                        $_SERVER['HTTP_FLEXPAY_SIGNATURE'] ?? 
                        $data['signature'] ?? '';
            
            if (empty($signature)) {
                securityLog('callback_no_signature', [
                    'orderNumber' => $orderNumber,
                    'headers' => getallheaders()
                ], 'CRITICAL');
                
                // En mode production strict, bloquer si pas de signature
                if (!SECURITY_DEV_MODE) {
                    respondError('Signature manquante', 403);
    }

                // En mode dev, log et continuer
                error_log("⚠️ WARNING: Callback sans signature (mode dev)");
                $isAuthenticated = true;
            } else {
                $isAuthenticated = verifyFlexPaySignature($data, $signature);
                
                if (!$isAuthenticated) {
                    securityLog('callback_invalid_signature', [
                        'orderNumber' => $orderNumber,
                        'signature' => substr($signature, 0, 20) . '...'
                    ], 'CRITICAL');
                    respondError('Signature invalide', 403);
                }
            }
            break;
            
        case 'ip':
            // Vérification par IP
            $isAuthenticated = verifyFlexPayIP();
            
            if (!$isAuthenticated) {
                // En mode temporaire (sans IPs FlexPay), accepter si signature valide
                // et logger l'IP pour identification ultérieure
                $signature = $_SERVER['HTTP_X_FLEXPAY_SIGNATURE'] ?? 
                            $_SERVER['HTTP_FLEXPAY_SIGNATURE'] ?? 
                            $data['signature'] ?? '';
                
                if (!empty($signature) && verifyFlexPaySignature($data, $signature)) {
                    // Signature valide mais IP non autorisée - Mode temporaire
                    securityLog('callback_ip_not_whitelisted_but_signature_valid', [
                        'ip' => $_SERVER['REMOTE_ADDR'],
                        'orderNumber' => $orderNumber,
                        'note' => 'IP non dans whitelist mais signature valide - Mode temporaire accepté'
                    ], 'WARNING');
                    $isAuthenticated = true;
                } else {
                    securityLog('callback_invalid_ip', [
                        'ip' => $_SERVER['REMOTE_ADDR'],
                        'orderNumber' => $orderNumber
                    ], 'CRITICAL');
                    respondError('IP non autorisée', 403);
                }
            }
            break;
            
        case 'both':
            // Vérification signature ET IP
            $signature = $_SERVER['HTTP_X_FLEXPAY_SIGNATURE'] ?? 
                        $_SERVER['HTTP_FLEXPAY_SIGNATURE'] ?? 
                        $data['signature'] ?? '';
            
            $signatureValid = !empty($signature) && verifyFlexPaySignature($data, $signature);
            $ipValid = verifyFlexPayIP();
            
            if (!$signatureValid || !$ipValid) {
                securityLog('callback_auth_failed', [
                    'signature_valid' => $signatureValid,
                    'ip_valid' => $ipValid,
                    'orderNumber' => $orderNumber
                ], 'CRITICAL');
                respondError('Authentification échouée', 403);
            }
            
            $isAuthenticated = true;
            break;
            
        case 'disabled':
            // Mode désactivé (DANGER - uniquement pour tests)
            if (!SECURITY_DEV_MODE) {
                respondError('Configuration de sécurité invalide', 500);
            }
            error_log("⚠️ DANGER: Vérification de sécurité désactivée!");
            $isAuthenticated = true;
            break;
            
        default:
            respondError('Mode de vérification invalide', 500);
    }

    if (!$isAuthenticated) {
        respondError('Non autorisé', 403);
    }

    securityLog('callback_authenticated', [
        'orderNumber' => $orderNumber,
        'method' => $verificationMode
    ], 'INFO');

    // ========================================================================
    // 5. TRANSACTION SQL SÉCURISÉE AVEC LOCK
    // ========================================================================
    
    $result = executePaymentTransaction($pdo, $orderNumber, function($purchase, $pdo) use ($data, $input, $orderNumber) {
        
        // Vérifier si déjà traité (idempotence)
        if ($purchase['status'] === 'completed') {
            securityLog('callback_already_processed', [
                'orderNumber' => $orderNumber,
                'status' => $purchase['status']
            ], 'INFO');
            
            return [
                'already_processed' => true,
                'message' => 'Paiement déjà traité'
            ];
        }

        // Mettre à jour la réponse FlexPay brute
    $stmt = $pdo->prepare("
        UPDATE article_purchases 
        SET flexpay_response = ?,
            updated_at = NOW()
        WHERE order_number = ?
    ");
    $stmt->execute([$input, $orderNumber]);

        // Vérifier le statut de la transaction
        $transactionStatus = null;
        $transactionAmount = null;
        
        if (isset($data['transaction'])) {
            $transaction = $data['transaction'];
            $transactionStatus = $transaction['status'] ?? null;
            $transactionAmount = $transaction['amount'] ?? null;
            
            securityLog('callback_transaction_status', [
                'orderNumber' => $orderNumber,
                'status' => $transactionStatus,
                'amount' => $transactionAmount
            ], 'INFO');
            
            // Vérifier le montant si disponible
            if ($transactionAmount !== null) {
                $expectedAmount = $purchase['amount'];
                
                if (!validatePaymentAmount($transactionAmount, $expectedAmount, AMOUNT_VALIDATION_TOLERANCE)) {
                    securityLog('callback_amount_mismatch', [
                        'orderNumber' => $orderNumber,
                        'expected' => $expectedAmount,
                        'received' => $transactionAmount
                    ], 'CRITICAL');

                    // Marquer comme failed
                    $stmt = $pdo->prepare("
                        UPDATE article_purchases 
                        SET status = 'failed',
                            updated_at = NOW()
                        WHERE order_number = ?
                    ");
                    $stmt->execute([$orderNumber]);
                    
                    throw new Exception('Montant incorrect');
                }
            }
            
            // Si le paiement est réussi (status = '0' selon FlexPay)
            if ($transactionStatus === '0' || $transactionStatus === 0) {
                // Récupérer le montant depuis la transaction FlexPay
                $amountFromFlexPay = null;
    if (isset($data['transaction'])) {
        $transaction = $data['transaction'];
                    // Chercher le montant dans différentes structures possibles
                    if (isset($transaction['amountMerchant'])) {
                        $amountFromFlexPay = floatval($transaction['amountMerchant']);
                    } elseif (isset($transaction['amount'])) {
                        $amountFromFlexPay = floatval($transaction['amount']);
                    } elseif (isset($transaction['amountCustomer'])) {
                        $amountFromFlexPay = floatval($transaction['amountCustomer']);
                    }
                }
                
                // Si le montant n'est pas trouvé dans FlexPay, garder celui de la base ou utiliser 2.00 par défaut
                if ($amountFromFlexPay === null || $amountFromFlexPay == 0) {
                    // Utiliser le montant existant dans la base, ou 2.00 si NULL/0
                    $existingAmount = floatval($purchase['amount'] ?? 0);
                    $amountFromFlexPay = ($existingAmount > 0) ? $existingAmount : 2.00;
                }
                
                $stmt = $pdo->prepare("
                    UPDATE article_purchases 
                    SET status = 'completed',
                        amount = ?,
                        updated_at = NOW()
                    WHERE order_number = ?
                ");
                $stmt->execute([$amountFromFlexPay, $orderNumber]);
                
                securityLog('callback_payment_completed', [
                    'orderNumber' => $orderNumber,
                    'user_id' => $purchase['user_id'],
                    'article_id' => $purchase['article_id'],
                    'amount' => $purchase['amount']
                ], 'INFO');
                
                // Marquer l'achat abandonné comme complété (si système d'abandons actif)
                try {
                    $stmt = $pdo->prepare("
                        UPDATE abandoned_purchases 
                        SET status = 'completed', completed_at = NOW()
                        WHERE user_id = ? AND article_id = ? AND status = 'active'
                    ");
                    $stmt->execute([$purchase['user_id'], $purchase['article_id']]);
                } catch (Exception $e) {
                    // Table n'existe peut-être pas, ignorer l'erreur
                    error_log("Note: Impossible de mettre à jour abandoned_purchases: " . $e->getMessage());
                }
                
                return [
                    'status' => 'completed',
                    'message' => 'Paiement validé avec succès'
                ];
            } else {
                // Paiement échoué ou en attente
                $newStatus = ($transactionStatus === '1') ? 'failed' : 'pending';
                
                $stmt = $pdo->prepare("
                    UPDATE article_purchases 
                    SET status = ?,
                        updated_at = NOW()
                    WHERE order_number = ?
                ");
                $stmt->execute([$newStatus, $orderNumber]);
                
                securityLog('callback_payment_' . $newStatus, [
                    'orderNumber' => $orderNumber,
                    'transaction_status' => $transactionStatus
                ], 'INFO');
                
                return [
                    'status' => $newStatus,
                    'message' => 'Paiement ' . $newStatus
                ];
            }
        }
        
        // Pas d'informations de transaction
        return [
            'status' => 'updated',
            'message' => 'Callback enregistré sans statut de transaction'
        ];
    });

    // ========================================================================
    // 6. RÉPONSE FINALE
    // ========================================================================
    
    if ($result['already_processed'] ?? false) {
        respondSuccess('Paiement déjà traité', ['orderNumber' => $orderNumber]);
    }
    
    respondSuccess('Callback traité avec succès', [
        'orderNumber' => $orderNumber,
        'status' => $result['status'] ?? 'unknown'
    ]);

} catch (Exception $e) {
    // Log de l'erreur
    securityLog('callback_exception', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => SECURITY_DEV_MODE ? $e->getTraceAsString() : 'hidden'
    ], 'CRITICAL');
    
    // Réponse d'erreur
    $errorMessage = SECURITY_SHOW_ERRORS ? $e->getMessage() : 'Erreur serveur';
    respondError($errorMessage, 500);
}

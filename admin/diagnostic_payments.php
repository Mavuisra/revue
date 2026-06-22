<?php
/**
 * Script de diagnostic pour identifier les paiements manqués
 * Vérifie les incohérences entre les statuts dans la base et les réponses FlexPay
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit;
}

$pageTitle = "Diagnostic des Paiements";
require_once 'includes/header.php';

// Action pour corriger les paiements manqués
$corrections = [];
if (isset($_POST['fix_payments'])) {
    $paymentIds = $_POST['payment_ids'] ?? [];
    
    if (!empty($paymentIds)) {
        try {
            $pdo->beginTransaction();
            
            foreach ($paymentIds as $paymentId) {
                $stmt = $pdo->prepare("UPDATE article_purchases SET status = 'completed', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$paymentId]);
                $corrections[] = $paymentId;
            }
            
            $pdo->commit();
            $successMessage = count($corrections) . " paiement(s) corrigé(s) avec succès.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $errorMessage = "Erreur lors de la correction : " . $e->getMessage();
        }
    }
}

// Action pour corriger les montants à 0
$zeroAmountCorrections = [];
if (isset($_POST['fix_zero_amounts'])) {
    $paymentIds = $_POST['zero_payment_ids'] ?? [];
    $amounts = $_POST['zero_amounts'] ?? [];
    
    if (!empty($paymentIds)) {
        try {
            $pdo->beginTransaction();
            
            foreach ($paymentIds as $paymentId) {
                $newAmount = isset($amounts[$paymentId]) ? floatval($amounts[$paymentId]) : 2.00;
                $stmt = $pdo->prepare("UPDATE article_purchases SET amount = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$newAmount, $paymentId]);
                $zeroAmountCorrections[] = $paymentId;
            }
            
            $pdo->commit();
            $successMessage = (isset($successMessage) ? $successMessage . " " : "") . count($zeroAmountCorrections) . " montant(s) corrigé(s) avec succès.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $errorMessage = (isset($errorMessage) ? $errorMessage . " " : "") . "Erreur lors de la correction des montants : " . $e->getMessage();
        }
    }
}

// Analyser tous les paiements
try {
    // 1. Récupérer tous les paiements avec leurs réponses FlexPay
    $stmt = $pdo->query("
        SELECT 
            ap.id,
            ap.order_number,
            ap.amount,
            ap.status as db_status,
            ap.created_at,
            ap.flexpay_response,
            ap.payment_response,
            u.id as user_id,
            u.name as user_name,
            u.email as user_email,
            a.id as article_id,
            a.title as article_title
        FROM article_purchases ap
        LEFT JOIN users u ON ap.user_id = u.id
        LEFT JOIN article_submissions a ON ap.article_id = a.id
        ORDER BY ap.created_at DESC
    ");
    
    $allPayments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. Analyser chaque paiement pour détecter les incohérences
    $paymentsAnalysis = [
        'total' => count($allPayments),
        'completed_in_db' => 0,
        'pending_in_db' => 0,
        'failed_in_db' => 0,
        'successful_in_flexpay' => [],
        'missing_payments' => [],
        'zero_amount_payments' => [],
        'status_breakdown' => []
    ];
    
    foreach ($allPayments as $payment) {
        // Compter les statuts dans la base
        switch ($payment['db_status']) {
            case 'completed':
                $paymentsAnalysis['completed_in_db']++;
                // Vérifier les paiements complétés avec montant 0 ou NULL
                $amount = floatval($payment['amount'] ?? 0);
                if ($amount == 0) {
                    $paymentsAnalysis['zero_amount_payments'][] = [
                        'id' => $payment['id'],
                        'order_number' => $payment['order_number'],
                        'amount' => $payment['amount'],
                        'db_status' => $payment['db_status'],
                        'user_name' => $payment['user_name'],
                        'user_email' => $payment['user_email'],
                        'article_title' => $payment['article_title'],
                        'created_at' => $payment['created_at'],
                        'flexpay_response' => $payment['flexpay_response'],
                        'payment_response' => $payment['payment_response']
                    ];
                }
                break;
            case 'pending':
                $paymentsAnalysis['pending_in_db']++;
                break;
            case 'failed':
            case 'cancelled':
                $paymentsAnalysis['failed_in_db']++;
                break;
        }
        
        // Analyser la réponse FlexPay pour détecter les paiements réussis non marqués
        $flexpayData = null;
        if (!empty($payment['flexpay_response'])) {
            $flexpayData = json_decode($payment['flexpay_response'], true);
        } elseif (!empty($payment['payment_response'])) {
            $flexpayData = json_decode($payment['payment_response'], true);
        }
        
        if ($flexpayData) {
            // Vérifier le statut dans la réponse FlexPay
            $flexpayStatus = null;
            
            // Chercher le statut dans différentes structures possibles
            if (isset($flexpayData['transaction']['status'])) {
                $flexpayStatus = $flexpayData['transaction']['status'];
            } elseif (isset($flexpayData['status'])) {
                $flexpayStatus = $flexpayData['status'];
            } elseif (isset($flexpayData['data']['transaction']['status'])) {
                $flexpayStatus = $flexpayData['data']['transaction']['status'];
            }
            
            // Vérifier si le paiement est réussi selon FlexPay (status = '0' ou 'clos')
            $isSuccessful = false;
            $statusText = '';
            
            if ($flexpayStatus === '0' || $flexpayStatus === 0) {
                $isSuccessful = true;
                $statusText = 'clos (status=0)';
            } elseif (isset($flexpayData['transaction']['statusText'])) {
                $statusText = strtolower($flexpayData['transaction']['statusText']);
                if (strpos($statusText, 'clos') !== false || 
                    strpos($statusText, 'capturé') !== false ||
                    strpos($statusText, 'success') !== false) {
                    $isSuccessful = true;
                }
            }
            
            // Si le paiement est réussi selon FlexPay mais pas marqué comme completed dans la DB
            if ($isSuccessful && $payment['db_status'] !== 'completed') {
                $paymentsAnalysis['missing_payments'][] = [
                    'id' => $payment['id'],
                    'order_number' => $payment['order_number'],
                    'amount' => $payment['amount'],
                    'db_status' => $payment['db_status'],
                    'flexpay_status' => $statusText,
                    'user_name' => $payment['user_name'],
                    'user_email' => $payment['user_email'],
                    'article_title' => $payment['article_title'],
                    'created_at' => $payment['created_at'],
                    'flexpay_data' => $flexpayData
                ];
            }
            
            // Si le paiement est marqué comme completed dans la DB
            if ($payment['db_status'] === 'completed') {
                $paymentsAnalysis['successful_in_flexpay'][] = [
                    'id' => $payment['id'],
                    'order_number' => $payment['order_number'],
                    'amount' => $payment['amount'],
                    'flexpay_status' => $statusText
                ];
            }
        }
    }
    
    // Statistiques finales
    $totalSuccessful = $paymentsAnalysis['completed_in_db'] + count($paymentsAnalysis['missing_payments']);
    $totalRevenue = 0;
    
    // Calculer le revenu total
    foreach ($allPayments as $payment) {
        if ($payment['db_status'] === 'completed') {
            $totalRevenue += floatval($payment['amount']);
        }
    }
    
    foreach ($paymentsAnalysis['missing_payments'] as $missing) {
        $totalRevenue += floatval($missing['amount']);
    }
    
} catch (Exception $e) {
    $errorMessage = "Erreur lors de l'analyse : " . $e->getMessage();
    error_log("Erreur diagnostic paiements : " . $e->getMessage());
    $allPayments = [];
    $paymentsAnalysis = [
        'total' => 0,
        'completed_in_db' => 0,
        'pending_in_db' => 0,
        'failed_in_db' => 0,
        'successful_in_flexpay' => [],
        'missing_payments' => [],
        'status_breakdown' => []
    ];
    $totalSuccessful = 0;
    $totalRevenue = 0;
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h5 class="m-0 font-weight-bold text-primary">
                        <i class="bi bi-search me-2"></i>Diagnostic des Paiements
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (isset($successMessage)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <?php echo $successMessage; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($errorMessage)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <?php echo $errorMessage; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Statistiques -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <h6 class="mb-0">Total transactions</h6>
                                    <h4 class="mb-0"><?php echo $paymentsAnalysis['total']; ?></h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <h6 class="mb-0">Complétées (DB)</h6>
                                    <h4 class="mb-0"><?php echo $paymentsAnalysis['completed_in_db']; ?></h4>
                                </div>
                            </div>
                        </div>
                                    <div class="col-md-2">
                                        <div class="card bg-warning text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Paiements manqués</h6>
                                                <h4 class="mb-0"><?php echo count($paymentsAnalysis['missing_payments']); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card bg-danger text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Montant 0</h6>
                                                <h4 class="mb-0"><?php echo count($paymentsAnalysis['zero_amount_payments']); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <h6 class="mb-0">Total réel (estimé)</h6>
                                    <h4 class="mb-0"><?php echo $totalSuccessful; ?></h4>
                                    <small>Revenu: $<?php echo number_format($totalRevenue, 2, '.', ','); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Répartition des statuts -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Répartition des statuts dans la base de données</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <p><strong>Complétées:</strong> <?php echo $paymentsAnalysis['completed_in_db']; ?> 
                                            (<?php echo $paymentsAnalysis['total'] > 0 ? number_format(($paymentsAnalysis['completed_in_db'] / $paymentsAnalysis['total']) * 100, 1) : 0; ?>%)</p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>En attente:</strong> <?php echo $paymentsAnalysis['pending_in_db']; ?> 
                                            (<?php echo $paymentsAnalysis['total'] > 0 ? number_format(($paymentsAnalysis['pending_in_db'] / $paymentsAnalysis['total']) * 100, 1) : 0; ?>%)</p>
                                        </div>
                                        <div class="col-md-4">
                                            <p><strong>Échouées:</strong> <?php echo $paymentsAnalysis['failed_in_db']; ?> 
                                            (<?php echo $paymentsAnalysis['total'] > 0 ? number_format(($paymentsAnalysis['failed_in_db'] / $paymentsAnalysis['total']) * 100, 1) : 0; ?>%)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Paiements complétés avec montant 0 -->
                    <?php if (!empty($paymentsAnalysis['zero_amount_payments'])): ?>
                        <div class="card border-danger mb-4">
                            <div class="card-header bg-danger text-white">
                                <h6 class="mb-0">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    Paiements complétés avec montant 0 ou NULL (<?php echo count($paymentsAnalysis['zero_amount_payments']); ?>)
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-warning">
                                    <strong>Problème détecté:</strong> Ces paiements sont marqués comme "completed" mais ont un montant de 0. 
                                    Le montant peut être récupéré depuis la réponse FlexPay.
                                </div>
                                
                                <form method="POST" id="fixZeroAmountForm">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm">
                                            <thead class="table-danger">
                                                <tr>
                                                    <th><input type="checkbox" id="selectAllZero" onchange="toggleAllZero(this)"></th>
                                                    <th>Date</th>
                                                    <th>Utilisateur</th>
                                                    <th>Article</th>
                                                    <th>Montant DB</th>
                                                    <th>Montant FlexPay</th>
                                                    <th>Référence</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($paymentsAnalysis['zero_amount_payments'] as $zeroPayment): ?>
                                                    <?php
                                                    // Essayer de récupérer le montant depuis FlexPay
                                                    $flexpayAmount = null;
                                                    $flexpayData = null;
                                                    
                                                    if (!empty($zeroPayment['flexpay_response'])) {
                                                        $flexpayData = json_decode($zeroPayment['flexpay_response'], true);
                                                    } elseif (!empty($zeroPayment['payment_response'])) {
                                                        $flexpayData = json_decode($zeroPayment['payment_response'], true);
                                                    }
                                                    
                                                    if ($flexpayData) {
                                                        // Chercher le montant dans différentes structures
                                                        if (isset($flexpayData['transaction']['amountMerchant'])) {
                                                            $flexpayAmount = floatval($flexpayData['transaction']['amountMerchant']);
                                                        } elseif (isset($flexpayData['transaction']['amount'])) {
                                                            $flexpayAmount = floatval($flexpayData['transaction']['amount']);
                                                        } elseif (isset($flexpayData['amount'])) {
                                                            $flexpayAmount = floatval($flexpayData['amount']);
                                                        } elseif (isset($flexpayData['data']['transaction']['amountMerchant'])) {
                                                            $flexpayAmount = floatval($flexpayData['data']['transaction']['amountMerchant']);
                                                        }
                                                    }
                                                    
                                                    // Si pas de montant trouvé, utiliser 2.00 par défaut (montant standard)
                                                    if ($flexpayAmount === null || $flexpayAmount == 0) {
                                                        $flexpayAmount = 2.00;
                                                    }
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <input type="checkbox" name="zero_payment_ids[]" value="<?php echo $zeroPayment['id']; ?>" class="zero-payment-checkbox">
                                                            <input type="hidden" name="zero_amounts[<?php echo $zeroPayment['id']; ?>]" value="<?php echo $flexpayAmount; ?>">
                                                        </td>
                                                        <td>
                                                            <small><?php echo date('d/m/Y H:i', strtotime($zeroPayment['created_at'])); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php if ($zeroPayment['user_name']): ?>
                                                                <strong><?php echo htmlspecialchars($zeroPayment['user_name']); ?></strong><br>
                                                                <small class="text-muted"><?php echo htmlspecialchars($zeroPayment['user_email']); ?></small>
                                                            <?php else: ?>
                                                                <small class="text-muted">Utilisateur supprimé</small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small><?php echo htmlspecialchars($zeroPayment['article_title'] ?: 'Article #' . $zeroPayment['id']); ?></small>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-danger">$<?php echo number_format(floatval($zeroPayment['amount'] ?? 0), 2, '.', ','); ?></span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-success">$<?php echo number_format($flexpayAmount, 2, '.', ','); ?></span>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted font-monospace"><?php echo htmlspecialchars(substr($zeroPayment['order_number'], 0, 20)); ?>...</small>
                                                        </td>
                                                        <td>
                                                            <small class="text-info">
                                                                <?php if ($flexpayAmount > 0): ?>
                                                                    <i class="bi bi-check-circle me-1"></i>Montant trouvé
                                                                <?php else: ?>
                                                                    <i class="bi bi-question-circle me-1"></i>Montant par défaut
                                                                <?php endif; ?>
                                                            </small>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button type="submit" name="fix_zero_amounts" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir corriger les montants de ces paiements ?');">
                                            <i class="bi bi-currency-dollar me-2"></i>Corriger les montants sélectionnés
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('fixZeroAmountForm').reset();">
                                            <i class="bi bi-x-circle me-2"></i>Désélectionner tout
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Paiements manqués -->
                    <?php if (!empty($paymentsAnalysis['missing_payments'])): ?>
                        <div class="card border-warning mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    Paiements réussis non marqués comme "completed" (<?php echo count($paymentsAnalysis['missing_payments']); ?>)
                                </h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="fixPaymentsForm">
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm">
                                            <thead class="table-warning">
                                                <tr>
                                                    <th><input type="checkbox" id="selectAllMissing" onchange="toggleAllMissing(this)"></th>
                                                    <th>Date</th>
                                                    <th>Utilisateur</th>
                                                    <th>Article</th>
                                                    <th>Montant</th>
                                                    <th>Référence</th>
                                                    <th>Statut DB</th>
                                                    <th>Statut FlexPay</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($paymentsAnalysis['missing_payments'] as $missing): ?>
                                                    <tr>
                                                        <td>
                                                            <input type="checkbox" name="payment_ids[]" value="<?php echo $missing['id']; ?>" class="payment-checkbox">
                                                        </td>
                                                        <td>
                                                            <small><?php echo date('d/m/Y H:i', strtotime($missing['created_at'])); ?></small>
                                                        </td>
                                                        <td>
                                                            <?php if ($missing['user_name']): ?>
                                                                <strong><?php echo htmlspecialchars($missing['user_name']); ?></strong><br>
                                                                <small class="text-muted"><?php echo htmlspecialchars($missing['user_email']); ?></small>
                                                            <?php else: ?>
                                                                <small class="text-muted">Utilisateur supprimé</small>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small><?php echo htmlspecialchars($missing['article_title'] ?: 'Article #' . $missing['id']); ?></small>
                                                        </td>
                                                        <td>
                                                            <strong class="text-success">$<?php echo number_format($missing['amount'], 2, '.', ','); ?></strong>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted font-monospace"><?php echo htmlspecialchars(substr($missing['order_number'], 0, 20)); ?>...</small>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-danger"><?php echo $missing['db_status']; ?></span>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-success"><?php echo htmlspecialchars($missing['flexpay_status']); ?></span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <button type="submit" name="fix_payments" class="btn btn-success" onclick="return confirm('Êtes-vous sûr de vouloir corriger ces paiements ?');">
                                            <i class="bi bi-check-circle me-2"></i>Corriger les paiements sélectionnés
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('fixPaymentsForm').reset();">
                                            <i class="bi bi-x-circle me-2"></i>Désélectionner tout
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>
                            Aucun paiement manquant détecté. Tous les paiements réussis sont correctement marqués comme "completed".
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleAllMissing(checkbox) {
    const checkboxes = document.querySelectorAll('.payment-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
}

function toggleAllZero(checkbox) {
    const checkboxes = document.querySelectorAll('.zero-payment-checkbox');
    checkboxes.forEach(cb => cb.checked = checkbox.checked);
}
</script>

<?php require_once 'includes/footer.php'; ?>


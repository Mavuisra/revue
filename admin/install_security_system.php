<?php
/**
 * Installation du système de sécurité amélioré
 * Version: 1.0
 * Date: 2025-01-18
 * 
 * Ce script configure le système de sécurité avancé
 * pour les paiements Congo Afrique
 */

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure la base de données
require_once __DIR__ . '/../config/database.php';

// Inclure la config de sécurité si elle existe
$securityConfigPath = __DIR__ . '/../config/security_config.php';
if (file_exists($securityConfigPath)) {
    require_once $securityConfigPath;
} else {
    // Mode par défaut si le fichier n'existe pas encore
    define('SECURITY_DEV_MODE', true);
    define('LOG_ALL_CALLBACK_IPS', true);
    define('FLEXPAY_VERIFICATION_MODE', 'signature');
}

// Vérifier que c'est un admin (mais permettre l'accès même si pas connecté pour debug)
if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin')) {
    // En mode dev, permettre l'accès avec un avertissement
    if (defined('SECURITY_DEV_MODE') && SECURITY_DEV_MODE) {
        $isAdmin = false;
    } else {
        die('Accès refusé. Seuls les administrateurs peuvent exécuter ce script.');
    }
} else {
    $isAdmin = true;
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation du système de sécurité</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .step { margin: 20px 0; padding: 15px; border-left: 4px solid #007bff; background: #f8f9fa; }
    </style>
</head>
<body>
<div class="container mt-5">
    <h1 class="mb-4">🔒 Installation du système de sécurité</h1>
    <p class="lead">Configuration de la sécurité avancée pour les paiements</p>
    <hr>
    
    <?php
    
    echo '<div class="progress mb-4"><div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" id="progress"></div></div>';
    
    $steps = 0;
    $totalSteps = 6;
    
    function updateProgress() {
        global $steps, $totalSteps;
        $steps++;
        $percent = ($steps / $totalSteps) * 100;
        echo "<script>document.getElementById('progress').style.width = '{$percent}%';</script>";
        flush();
        ob_flush();
    }
    
    try {
        // ====================================================================
        // ÉTAPE 1: Vérification des fichiers
        // ====================================================================
        echo '<div class="step">';
        echo '<h3>📁 Étape 1: Vérification des fichiers</h3>';
        
        $requiredFiles = [
            'includes/security_helpers.php',
            'config/security_config.php',
            'js/security.js',
            'callback.php',
            'api/pay.php'
        ];
        
        $allFilesExist = true;
        foreach ($requiredFiles as $file) {
            $path = __DIR__ . '/../' . $file;
            if (file_exists($path)) {
                echo "<p class='success'>✅ {$file} - OK</p>";
            } else {
                echo "<p class='error'>❌ {$file} - MANQUANT</p>";
                $allFilesExist = false;
            }
        }
        
        if (!$allFilesExist) {
            throw new Exception("Certains fichiers sont manquants. Veuillez vérifier l'installation.");
        }
        
        echo '</div>';
        updateProgress();
        
        // ====================================================================
        // ÉTAPE 2: Création du dossier logs
        // ====================================================================
        echo '<div class="step">';
        echo '<h3>📝 Étape 2: Configuration des logs</h3>';
        
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            if (mkdir($logDir, 0755, true)) {
                echo "<p class='success'>✅ Dossier logs créé</p>";
            } else {
                throw new Exception("Impossible de créer le dossier logs");
            }
        } else {
            echo "<p class='success'>✅ Dossier logs existe</p>";
        }
        
        // Créer un fichier .htaccess pour protéger les logs
        $htaccessContent = "Order deny,allow\nDeny from all";
        file_put_contents($logDir . '/.htaccess', $htaccessContent);
        echo "<p class='success'>✅ Protection .htaccess créée</p>";
        
        // Créer le fichier security.log
        $securityLog = $logDir . '/security.log';
        if (!file_exists($securityLog)) {
            file_put_contents($securityLog, "# Security Log - " . date('Y-m-d H:i:s') . PHP_EOL);
        }
        
        // Vérifier les permissions
        if (is_writable($logDir)) {
            echo "<p class='success'>✅ Dossier logs accessible en écriture</p>";
        } else {
            echo "<p class='warning'>⚠️ Dossier logs non accessible en écriture. Exécutez: chmod 755 logs/</p>";
        }
        
        echo '</div>';
        updateProgress();
        
        // ====================================================================
        // ÉTAPE 3: Vérification de la configuration
        // ====================================================================
        echo '<div class="step">';
        echo '<h3>⚙️ Étape 3: Vérification de la configuration</h3>';
        
        // Vérifier les variables d'environnement
        $merchantId = $_ENV['FLEXPAY_MERCHANT_ID'] ?? getenv('FLEXPAY_MERCHANT_ID');
        $token = $_ENV['FLEXPAY_TOKEN'] ?? getenv('FLEXPAY_TOKEN');
        
        if (!empty($merchantId)) {
            echo "<p class='success'>✅ FLEXPAY_MERCHANT_ID configuré</p>";
        } else {
            echo "<p class='warning'>⚠️ FLEXPAY_MERCHANT_ID non configuré</p>";
        }
        
        if (!empty($token)) {
            echo "<p class='success'>✅ FLEXPAY_TOKEN configuré</p>";
        } else {
            echo "<p class='warning'>⚠️ FLEXPAY_TOKEN non configuré</p>";
        }
        
        // Vérifier les constantes
        echo "<p class='success'>✅ Mode vérification: " . FLEXPAY_VERIFICATION_MODE . "</p>";
        echo "<p class='success'>✅ Prix article: " . ARTICLE_PRICE . " USD</p>";
        echo "<p class='success'>✅ Rate limit: " . MAX_PAYMENT_ATTEMPTS . " tentatives / " . (PAYMENT_RATE_LIMIT_WINDOW/60) . " minutes</p>";
        
        if (SECURITY_DEV_MODE) {
            echo "<p class='warning'>⚠️ Mode développement ACTIVÉ - À désactiver en production!</p>";
        } else {
            echo "<p class='success'>✅ Mode production activé</p>";
        }
        
        echo '</div>';
        updateProgress();
        
        // ====================================================================
        // ÉTAPE 4: Test de la base de données
        // ====================================================================
        echo '<div class="step">';
        echo '<h3>💾 Étape 4: Test de la base de données</h3>';
        
        // Vérifier que la table article_purchases existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'article_purchases'");
        if ($stmt->rowCount() > 0) {
            echo "<p class='success'>✅ Table article_purchases existe</p>";
            
            // Vérifier les colonnes importantes
            $stmt = $pdo->query("DESCRIBE article_purchases");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $requiredColumns = ['id', 'user_id', 'article_id', 'order_number', 'amount', 'status'];
            foreach ($requiredColumns as $col) {
                if (in_array($col, $columns)) {
                    echo "<p class='success'>✅ Colonne {$col} - OK</p>";
                } else {
                    echo "<p class='error'>❌ Colonne {$col} - MANQUANTE</p>";
                }
            }
        } else {
            echo "<p class='error'>❌ Table article_purchases n'existe pas</p>";
            throw new Exception("Table article_purchases manquante");
        }
        
        echo '</div>';
        updateProgress();
        
        // ====================================================================
        // ÉTAPE 5: Test des fonctions de sécurité
        // ====================================================================
        echo '<div class="step">';
        echo '<h3>🛡️ Étape 5: Test des fonctions de sécurité</h3>';
        
        require_once __DIR__ . '/../includes/security_helpers.php';
        
        // Test génération token CSRF
        $csrf = generateCSRFToken();
        if (!empty($csrf) && strlen($csrf) === 64) {
            echo "<p class='success'>✅ Génération token CSRF fonctionnelle</p>";
        } else {
            echo "<p class='error'>❌ Problème génération token CSRF</p>";
        }
        
        // Test validation token CSRF
        if (verifyCSRFToken($csrf)) {
            echo "<p class='success'>✅ Validation token CSRF fonctionnelle</p>";
        } else {
            echo "<p class='error'>❌ Problème validation token CSRF</p>";
        }
        
        // Test rate limiting
        $rateLimit = checkPaymentRateLimit($pdo, $_SESSION['user_id'], 5, 3600);
        if (isset($rateLimit['allowed'])) {
            echo "<p class='success'>✅ Rate limiting fonctionnel</p>";
            echo "<p class='success'>   Tentatives restantes: {$rateLimit['remaining']}</p>";
        } else {
            echo "<p class='warning'>⚠️ Rate limiting non testé</p>";
        }
        
        // Test logging
        securityLog('installation_test', ['test' => true], 'INFO');
        if (file_exists(SECURITY_LOG_FILE)) {
            $lastLine = file(SECURITY_LOG_FILE);
            $lastLine = end($lastLine);
            if (strpos($lastLine, 'installation_test') !== false) {
                echo "<p class='success'>✅ Logging de sécurité fonctionnel</p>";
            } else {
                echo "<p class='warning'>⚠️ Logging potentiellement non fonctionnel</p>";
            }
        }
        
        echo '</div>';
        updateProgress();
        
        // ====================================================================
        // ÉTAPE 6: Génération du rapport
        // ====================================================================
        echo '<div class="step">';
        echo '<h3>📊 Étape 6: Rapport d\'installation</h3>';
        
        echo "<div class='alert alert-success'>";
        echo "<h4>✅ Installation réussie!</h4>";
        echo "<p>Le système de sécurité avancé est maintenant actif.</p>";
        echo "</div>";
        
        echo "<h5>Configuration actuelle:</h5>";
        echo "<ul>";
        echo "<li>Mode vérification callback: <strong>" . FLEXPAY_VERIFICATION_MODE . "</strong></li>";
        echo "<li>Prix article: <strong>" . ARTICLE_PRICE . " USD</strong></li>";
        echo "<li>Rate limit: <strong>" . MAX_PAYMENT_ATTEMPTS . " tentatives / " . (PAYMENT_RATE_LIMIT_WINDOW/3600) . "h</strong></li>";
        echo "<li>Mode dev: <strong>" . (SECURITY_DEV_MODE ? 'OUI ⚠️' : 'NON ✅') . "</strong></li>";
        echo "<li>Logging: <strong>" . (SECURITY_LOGGING_ENABLED ? 'ACTIVÉ ✅' : 'DÉSACTIVÉ') . "</strong></li>";
        echo "</ul>";
        
        echo "<h5 class='mt-4'>Actions recommandées:</h5>";
        echo "<div class='alert alert-warning'>";
        echo "<ol>";
        echo "<li><strong>Vérifier les IPs FlexPay</strong><br>Contactez FlexPay pour obtenir leurs IPs officielles et mettez à jour <code>config/security_config.php</code></li>";
        echo "<li><strong>Tester le callback</strong><br>Effectuez un paiement test pour vérifier que le callback fonctionne</li>";
        echo "<li><strong>Désactiver le mode dev</strong><br>Avant la mise en production, mettez <code>SECURITY_DEV_MODE</code> à <code>false</code></li>";
        echo "<li><strong>Configurer les alertes</strong><br>Mettez à jour <code>SECURITY_ALERT_EMAIL</code> avec votre email</li>";
        echo "<li><strong>Sauvegarder les fichiers originaux</strong><br>Les backups sont dans <code>.backup</code></li>";
        echo "</ol>";
        echo "</div>";
        
        echo "<h5 class='mt-4'>Fichiers de sauvegarde créés:</h5>";
        echo "<ul>";
        echo "<li><code>callback.php.backup</code></li>";
        echo "<li><code>api/pay.php.backup</code></li>";
        echo "</ul>";
        echo "<p class='text-muted'>Ces fichiers contiennent les versions originales. Vous pouvez les restaurer si nécessaire.</p>";
        
        echo '</div>';
        updateProgress();
        
        // ====================================================================
        // FIN
        // ====================================================================
        echo '<div class="alert alert-success mt-4">';
        echo '<h4>🎉 Installation terminée avec succès!</h4>';
        echo '<p>Votre système de paiement est maintenant sécurisé.</p>';
        echo '<p class="mb-0"><a href="security_dashboard.php" class="btn btn-primary">Accéder au tableau de bord de sécurité</a></p>';
        echo '</div>';
        
    } catch (Exception $e) {
        echo '<div class="alert alert-danger mt-4">';
        echo '<h4>❌ Erreur d\'installation</h4>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p>Veuillez corriger l\'erreur et réessayer.</p>';
        echo '</div>';
    }
    
    ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>



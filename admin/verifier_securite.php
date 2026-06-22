<?php
/**
 * Script de vérification rapide de la sécurité
 * Exécutez ce script pour vérifier que tout est bien configuré
 */

// Style CSS simple
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification Sécurité</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        .header p { opacity: 0.9; }
        .content { padding: 30px; }
        .check-item { display: flex; align-items: center; padding: 15px; margin: 10px 0; border-radius: 8px; background: #f9f9f9; }
        .check-item.success { background: #d4edda; border-left: 4px solid #28a745; }
        .check-item.error { background: #f8d7da; border-left: 4px solid #dc3545; }
        .check-item.warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .icon { font-size: 24px; margin-right: 15px; min-width: 30px; }
        .check-content { flex: 1; }
        .check-title { font-weight: 600; margin-bottom: 5px; }
        .check-desc { font-size: 14px; color: #666; }
        .score { text-align: center; padding: 20px; margin: 20px 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; }
        .score-number { font-size: 48px; font-weight: bold; margin: 10px 0; }
        .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; transition: all 0.3s; }
        .btn:hover { background: #764ba2; transform: translateY(-2px); }
        .section { margin: 30px 0; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px; }
        .section h2 { margin-bottom: 15px; color: #333; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔒 Vérification de Sécurité</h1>
            <p>Analyse rapide de votre système de paiement</p>
        </div>
        
        <div class="content">
            <?php
            $score = 0;
            $totalChecks = 12;
            $criticalIssues = [];
            $warnings = [];
            
            // ====================================================================
            // 1. Vérification des fichiers
            // ====================================================================
            echo '<div class="section"><h2>📁 Fichiers de sécurité</h2>';
            
            $requiredFiles = [
                'includes/security_helpers.php' => 'Fonctions de sécurité',
                'config/security_config.php' => 'Configuration sécurité',
                'js/security.js' => 'JavaScript sécurité',
                'callback.php.backup' => 'Sauvegarde callback',
                'api/pay.php.backup' => 'Sauvegarde API'
            ];
            
            foreach ($requiredFiles as $file => $desc) {
                $path = __DIR__ . '/../' . $file;
                if (file_exists($path)) {
                    echo "<div class='check-item success'>";
                    echo "<div class='icon'>✅</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>{$desc}</div>";
                    echo "<div class='check-desc'>{$file}</div>";
                    echo "</div></div>";
                    $score++;
                } else {
                    echo "<div class='check-item error'>";
                    echo "<div class='icon'>❌</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>{$desc} - MANQUANT</div>";
                    echo "<div class='check-desc'>{$file}</div>";
                    echo "</div></div>";
                    $criticalIssues[] = "Fichier manquant: {$file}";
                }
            }
            
            echo '</div>';
            
            // ====================================================================
            // 2. Vérification de la configuration
            // ====================================================================
            echo '<div class="section"><h2>⚙️ Configuration</h2>';
            
            if (file_exists(__DIR__ . '/../config/security_config.php')) {
                require_once __DIR__ . '/../config/security_config.php';
                
                // Mode développement
                if (defined('SECURITY_DEV_MODE') && SECURITY_DEV_MODE === false) {
                    echo "<div class='check-item success'>";
                    echo "<div class='icon'>✅</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>Mode production activé</div>";
                    echo "<div class='check-desc'>SECURITY_DEV_MODE = false</div>";
                    echo "</div></div>";
                    $score++;
                } else {
                    echo "<div class='check-item warning'>";
                    echo "<div class='icon'>⚠️</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>Mode développement activé</div>";
                    echo "<div class='check-desc'>À désactiver en production!</div>";
                    echo "</div></div>";
                    $warnings[] = "Mode développement encore activé";
                }
                
                // IPs FlexPay
                if (defined('FLEXPAY_ALLOWED_IPS') && count(FLEXPAY_ALLOWED_IPS) > 0) {
                    $hasRealIPs = false;
                    foreach (FLEXPAY_ALLOWED_IPS as $ip) {
                        if ($ip !== '127.0.0.1' && $ip !== '::1') {
                            $hasRealIPs = true;
                            break;
                        }
                    }
                    
                    if ($hasRealIPs) {
                        echo "<div class='check-item success'>";
                        echo "<div class='icon'>✅</div>";
                        echo "<div class='check-content'>";
                        echo "<div class='check-title'>IPs FlexPay configurées</div>";
                        echo "<div class='check-desc'>" . count(FLEXPAY_ALLOWED_IPS) . " IPs autorisées</div>";
                        echo "</div></div>";
                        $score++;
                    } else {
                        echo "<div class='check-item warning'>";
                        echo "<div class='icon'>⚠️</div>";
                        echo "<div class='check-content'>";
                        echo "<div class='check-title'>IPs FlexPay par défaut</div>";
                        echo "<div class='check-desc'>Contactez FlexPay pour les IPs officielles</div>";
                        echo "</div></div>";
                        $warnings[] = "IPs FlexPay à mettre à jour";
                    }
                }
                
                // Prix article
                if (defined('ARTICLE_PRICE') && ARTICLE_PRICE === 2.0) {
                    echo "<div class='check-item success'>";
                    echo "<div class='icon'>✅</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>Prix article configuré</div>";
                    echo "<div class='check-desc'>2.00 USD</div>";
                    echo "</div></div>";
                    $score++;
                } else {
                    echo "<div class='check-item warning'>";
                    echo "<div class='icon'>⚠️</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>Prix article différent</div>";
                    echo "<div class='check-desc'>Vérifiez config/security_config.php</div>";
                    echo "</div></div>";
                }
                
            } else {
                echo "<div class='check-item error'>";
                echo "<div class='icon'>❌</div>";
                echo "<div class='check-content'>";
                echo "<div class='check-title'>Fichier de configuration manquant</div>";
                echo "<div class='check-desc'>config/security_config.php</div>";
                echo "</div></div>";
                $criticalIssues[] = "Configuration manquante";
            }
            
            echo '</div>';
            
            // ====================================================================
            // 3. Variables d'environnement
            // ====================================================================
            echo '<div class="section"><h2>🔑 Variables d\'environnement</h2>';
            
            $envFile = __DIR__ . '/../.env';
            if (file_exists($envFile)) {
                $envContent = file_get_contents($envFile);
                
                if (strpos($envContent, 'FLEXPAY_MERCHANT_ID') !== false) {
                    echo "<div class='check-item success'>";
                    echo "<div class='icon'>✅</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>FLEXPAY_MERCHANT_ID présent</div>";
                    echo "</div></div>";
                    $score++;
                } else {
                    echo "<div class='check-item error'>";
                    echo "<div class='icon'>❌</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>FLEXPAY_MERCHANT_ID manquant</div>";
                    echo "</div></div>";
                    $criticalIssues[] = "FLEXPAY_MERCHANT_ID non configuré";
                }
                
                if (strpos($envContent, 'FLEXPAY_TOKEN') !== false) {
                    echo "<div class='check-item success'>";
                    echo "<div class='icon'>✅</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>FLEXPAY_TOKEN présent</div>";
                    echo "</div></div>";
                    $score++;
                } else {
                    echo "<div class='check-item error'>";
                    echo "<div class='icon'>❌</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>FLEXPAY_TOKEN manquant</div>";
                    echo "</div></div>";
                    $criticalIssues[] = "FLEXPAY_TOKEN non configuré";
                }
            } else {
                echo "<div class='check-item warning'>";
                echo "<div class='icon'>⚠️</div>";
                echo "<div class='check-content'>";
                echo "<div class='check-title'>Fichier .env non trouvé</div>";
                echo "<div class='check-desc'>Créez-le depuis env.example</div>";
                echo "</div></div>";
                $warnings[] = "Fichier .env manquant";
            }
            
            echo '</div>';
            
            // ====================================================================
            // 4. Dossier logs
            // ====================================================================
            echo '<div class="section"><h2>📝 Système de logs</h2>';
            
            $logsDir = __DIR__ . '/../logs';
            if (is_dir($logsDir)) {
                echo "<div class='check-item success'>";
                echo "<div class='icon'>✅</div>";
                echo "<div class='check-content'>";
                echo "<div class='check-title'>Dossier logs existe</div>";
                echo "</div></div>";
                $score++;
                
                if (is_writable($logsDir)) {
                    echo "<div class='check-item success'>";
                    echo "<div class='icon'>✅</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>Dossier logs accessible en écriture</div>";
                    echo "</div></div>";
                    $score++;
                } else {
                    echo "<div class='check-item error'>";
                    echo "<div class='icon'>❌</div>";
                    echo "<div class='check-content'>";
                    echo "<div class='check-title'>Dossier logs non accessible</div>";
                    echo "<div class='check-desc'>Exécutez: chmod 755 logs/</div>";
                    echo "</div></div>";
                    $criticalIssues[] = "Dossier logs non accessible en écriture";
                }
            } else {
                echo "<div class='check-item warning'>";
                echo "<div class='icon'>⚠️</div>";
                echo "<div class='check-content'>";
                echo "<div class='check-title'>Dossier logs n'existe pas</div>";
                echo "<div class='check-desc'>Sera créé automatiquement</div>";
                echo "</div></div>";
            }
            
            echo '</div>';
            
            // ====================================================================
            // Score final
            // ====================================================================
            $percentage = round(($score / $totalChecks) * 100);
            $scoreColor = $percentage >= 80 ? '#28a745' : ($percentage >= 60 ? '#ffc107' : '#dc3545');
            
            echo "<div class='score' style='background: {$scoreColor};'>";
            echo "<div style='font-size: 18px;'>Score de Sécurité</div>";
            echo "<div class='score-number'>{$percentage}%</div>";
            echo "<div>{$score}/{$totalChecks} vérifications réussies</div>";
            echo "</div>";
            
            // ====================================================================
            // Problèmes critiques
            // ====================================================================
            if (count($criticalIssues) > 0) {
                echo "<div class='section' style='border-color: #dc3545;'>";
                echo "<h2 style='color: #dc3545;'>🚨 Problèmes Critiques</h2>";
                foreach ($criticalIssues as $issue) {
                    echo "<div class='check-item error'>";
                    echo "<div class='icon'>❌</div>";
                    echo "<div class='check-content'>{$issue}</div>";
                    echo "</div>";
                }
                echo "</div>";
            }
            
            // ====================================================================
            // Avertissements
            // ====================================================================
            if (count($warnings) > 0) {
                echo "<div class='section' style='border-color: #ffc107;'>";
                echo "<h2 style='color: #856404;'>⚠️ Avertissements</h2>";
                foreach ($warnings as $warning) {
                    echo "<div class='check-item warning'>";
                    echo "<div class='icon'>⚠️</div>";
                    echo "<div class='check-content'>{$warning}</div>";
                    echo "</div>";
                }
                echo "</div>";
            }
            
            // ====================================================================
            // Recommandations
            // ====================================================================
            if ($percentage < 100) {
                echo "<div class='section'>";
                echo "<h2>📋 Prochaines Étapes</h2>";
                
                if (count($criticalIssues) > 0) {
                    echo "<p style='margin-bottom: 15px;'><strong>Corrigez d'abord les problèmes critiques:</strong></p>";
                    echo "<ol style='margin-left: 20px;'>";
                    foreach ($criticalIssues as $issue) {
                        echo "<li style='margin: 10px 0;'>{$issue}</li>";
                    }
                    echo "</ol>";
                }
                
                if (count($warnings) > 0) {
                    echo "<p style='margin: 20px 0 15px 0;'><strong>Puis résolvez les avertissements:</strong></p>";
                    echo "<ol style='margin-left: 20px;'>";
                    foreach ($warnings as $warning) {
                        echo "<li style='margin: 10px 0;'>{$warning}</li>";
                    }
                    echo "</ol>";
                }
                
                echo "</div>";
            } else {
                echo "<div class='section' style='background: #d4edda; border-color: #28a745;'>";
                echo "<h2 style='color: #155724;'>🎉 Parfait!</h2>";
                echo "<p>Toutes les vérifications sont passées avec succès!</p>";
                echo "<p style='margin-top: 10px;'>Votre système de paiement est sécurisé et prêt pour la production.</p>";
                echo "</div>";
            }
            ?>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="install_security_system.php" class="btn">🔧 Installation Complète</a>
                <a href="../SECURITE_PAIEMENTS_README.md" class="btn" download>📖 Documentation</a>
                <a href="?refresh=1" class="btn">🔄 Recharger</a>
            </div>
        </div>
    </div>
</body>
</html>









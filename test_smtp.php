<?php
/**
 * Script de test SMTP autonome
 * 
 * Ce script teste directement la connexion SMTP avec les identifiants configurés
 * Pour l'utiliser : http://localhost/congoafrique/test_smtp.php
 */

require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Charger la configuration
$config = require __DIR__ . '/config/smtp.php';

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <title>Test SMTP - Congo-Afrique</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { color: green; background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { color: red; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { color: #004085; background: #cce5ff; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
        h1 { color: #039600; }
    </style>
</head>
<body>
    <h1>🔧 Test de configuration SMTP</h1>
";

echo "<div class='info'><strong>Configuration actuelle :</strong><br>";
echo "Serveur : <strong>" . htmlspecialchars($config['smtp_host']) . "</strong><br>";
echo "Port : <strong>" . htmlspecialchars($config['smtp_port']) . "</strong><br>";
echo "Encryption : <strong>" . htmlspecialchars($config['smtp_encryption']) . "</strong><br>";
echo "Username : <strong>" . htmlspecialchars($config['smtp_username']) . "</strong><br>";
echo "Mot de passe : <strong>" . str_repeat('*', strlen($config['smtp_password'])) . "</strong> (" . strlen($config['smtp_password']) . " caractères)<br>";
echo "</div>";

// Test 1 : Connexion au serveur SMTP
echo "<h2>Test 1 : Connexion au serveur SMTP</h2>";

$mail = new PHPMailer(true);

try {
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;
    $mail->isSMTP();
    $mail->Host = $config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp_username'];
    $mail->Password = $config['smtp_password'];
    $mail->SMTPSecure = $config['smtp_encryption'];
    $mail->Port = $config['smtp_port'];
    
    ob_start();
    $connected = $mail->smtpConnect();
    $debug_output = ob_get_clean();
    
    if ($connected) {
        echo "<div class='success'>✅ <strong>CONNEXION RÉUSSIE !</strong><br>";
        echo "Le serveur SMTP est accessible et les identifiants sont corrects.</div>";
        
        $mail->smtpClose();
        
        // Test 2 : Envoi d'un email de test
        if (isset($_GET['send_test']) && $_GET['send_test'] === '1') {
            echo "<h2>Test 2 : Envoi d'un email de test</h2>";
            
            $testEmail = $_GET['test_email'] ?? 'isramavu@gmail.com';
            
            $mail->clearAddresses();
            $mail->setFrom($config['from_email'], $config['from_name']);
            $mail->addAddress($testEmail);
            $mail->addReplyTo($config['reply_to'], $config['from_name']);
            
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = 'Test SMTP - Congo-Afrique';
            $mail->Body = '<h1>Test réussi !</h1><p>Cet email confirme que la configuration SMTP fonctionne correctement.</p><p>Date : ' . date('d/m/Y H:i:s') . '</p>';
            $mail->AltBody = 'Test réussi ! Cet email confirme que la configuration SMTP fonctionne correctement.';
            
            ob_start();
            $sent = $mail->send();
            $send_output = ob_get_clean();
            
            if ($sent) {
                echo "<div class='success'>✅ <strong>EMAIL ENVOYÉ AVEC SUCCÈS !</strong><br>";
                echo "Un email de test a été envoyé à : <strong>" . htmlspecialchars($testEmail) . "</strong></div>";
            } else {
                echo "<div class='error'>❌ <strong>ÉCHEC DE L'ENVOI</strong><br>";
                echo "Erreur : " . htmlspecialchars($mail->ErrorInfo) . "</div>";
                echo "<pre>" . htmlspecialchars($send_output) . "</pre>";
            }
        } else {
            echo "<div class='info'><strong>Pour envoyer un email de test :</strong><br>";
            echo "<a href='?send_test=1&test_email=isramavu@gmail.com' style='color: #039600; font-weight: bold;'>Cliquez ici pour envoyer un email de test</a>";
            echo "</div>";
        }
        
    } else {
        echo "<div class='error'>❌ <strong>ÉCHEC DE LA CONNEXION</strong><br>";
        echo "Impossible de se connecter au serveur SMTP.<br>";
        echo "Erreur : " . htmlspecialchars($mail->ErrorInfo) . "</div>";
    }
    
    echo "<h3>Détails de la connexion :</h3>";
    echo "<pre>" . htmlspecialchars($debug_output) . "</pre>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ <strong>ERREUR EXCEPTION</strong><br>";
    echo htmlspecialchars($e->getMessage()) . "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr><div class='info'>";
echo "<h3>💡 Solutions possibles si l'authentification échoue :</h3>";
echo "<ol>";
echo "<li><strong>Mot de passe incorrect</strong> : Vérifiez le mot de passe dans <code>config/smtp.php</code></li>";
echo "<li><strong>Mauvais serveur</strong> : Essayez <code>mail.congoafrique.cd</code> au lieu de <code>mail68.lwspanel.com</code> (ou inversement)</li>";
echo "<li><strong>Compte inexistant</strong> : Vérifiez que le compte <code>contact@congoafrique.cd</code> existe vraiment</li>";
echo "<li><strong>Port bloqué</strong> : Essayez le port 587 avec encryption TLS au lieu de 465/SSL</li>";
echo "<li><strong>Authentification en 2 étapes</strong> : Désactivez-la pour le compte email ou créez un mot de passe d'application</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";

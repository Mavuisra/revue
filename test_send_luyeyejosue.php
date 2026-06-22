<?php
/**
 * Test d'envoi d'email à luyeyejosue@gmail.com
 * Utilise le même Mailer que la newsletter.
 * 
 * Exécution : ouvrir dans le navigateur
 *   http://localhost/congoafrique/test_send_luyeyejosue.php
 * ou en ligne :
 *   https://congoafrique.cd/test_send_luyeyejosue.php
 */

$testEmail = 'luyeyejosue@gmail.com';
$testName  = 'Josué Luyeye';

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/Mailer.php';

header('Content-Type: text/html; charset=utf-8');
echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Test envoi</title>";
echo "<style>body{font-family:sans-serif;max-width:600px;margin:40px auto;padding:20px;} .ok{color:green;background:#d4edda;padding:15px;border-radius:8px;} .err{color:#721c24;background:#f8d7da;padding:15px;border-radius:8px;} pre{background:#f5f5f5;padding:10px;}</style></head><body>";
echo "<h1>Test envoi vers " . htmlspecialchars($testEmail) . "</h1>";

try {
    $mailer = new \App\Mailer();
    $subject = 'Test Congo-Afrique - ' . date('d/m/Y H:i');
    $content = '<p>Bonjour ' . htmlspecialchars($testName) . ',</p>';
    $content .= '<p>Ceci est un <strong>email de test</strong> envoyé depuis le système Congo-Afrique.</p>';
    $content .= '<p>Si vous recevez ce message, l\'envoi SMTP fonctionne correctement.</p>';
    $content .= '<p>Date : ' . date('d/m/Y à H:i:s') . '</p>';
    $content .= '<p>— Équipe Congo-Afrique</p>';

    $result = $mailer->sendEmail($testEmail, $subject, 'custom', ['content' => $content], $testName);

    if ($result) {
        echo "<div class='ok'><strong>✅ Email envoyé avec succès</strong><br>";
        echo "Destinataire : <strong>" . htmlspecialchars($testEmail) . "</strong><br>";
        echo "Vérifiez votre boîte de réception et le dossier <strong>Spam / Courrier indésirable</strong>.</div>";
    } else {
        echo "<div class='err'><strong>❌ L'envoi a échoué</strong><br>";
        echo "Consultez le fichier <code>logs/newsletter_debug.log</code> pour les détails SMTP.</div>";
    }
} catch (\Throwable $e) {
    echo "<div class='err'><strong>❌ Erreur</strong><br><pre>" . htmlspecialchars($e->getMessage()) . "</pre></div>";
}

echo "<p><a href='test_send_luyeyejosue.php'>Relancer le test</a></p>";
echo "</body></html>";

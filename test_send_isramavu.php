<?php
/**
 * Test d'envoi d'un email à isramavu@gmail.com
 * Exécuter : php test_send_isramavu.php
 * Ou en navigateur : /test_send_isramavu.php (à supprimer après test)
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$testEmail = 'isramavu@gmail.com';
$subject = 'Test envoi Congo-Afrique - ' . date('d/m/Y H:i');

$content = '
<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
    <h2 style="color: #039600;">Test d\'envoi</h2>
    <p>Ceci est un email de test envoyé par le système Congo-Afrique.</p>
    <p>Date/heure : ' . date('d/m/Y à H:i:s') . '</p>
    <p>Si vous recevez ce message, l\'envoi SMTP fonctionne correctement.</p>
    <p><strong>Congo-Afrique</strong></p>
</div>';

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/Mailer.php';

echo "Envoi du test vers $testEmail...\n";

try {
    $mailer = new \App\Mailer();
    $ok = $mailer->sendEmail($testEmail, $subject, 'custom', ['content' => $content], 'Israel');
    if ($ok) {
        echo "OK : Email envoyé avec succès à $testEmail.\n";
        echo "Vérifiez votre boîte (et le dossier Spam si besoin).\n";
    } else {
        echo "ÉCHEC : Le serveur SMTP a refusé ou une erreur s'est produite.\n";
        echo "Consultez logs/newsletter_debug.log pour les détails.\n";
    }
} catch (\Throwable $e) {
    echo "ERREUR : " . $e->getMessage() . "\n";
    echo "Fichier : " . $e->getFile() . " ligne " . $e->getLine() . "\n";
}

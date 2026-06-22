<?php
session_start();
require_once '../config/config.php';

// Vérification des paramètres
$article_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$order_number = isset($_GET['order']) ? $_GET['order'] : '';

// Vérification de la validité de la demande
if ($article_id <= 0 || empty($order_number)) {
    die("Paramètres invalides");
}

// Vérification que l'utilisateur a bien payé pour cet article
$payment_verified = false;

// Initialisation de cURL pour vérifier le statut du paiement
$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => FLEXPAY_CHECK_URL . '/' . $order_number,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_CUSTOMREQUEST => 'GET',
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . FLEXPAY_TOKEN
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);

curl_close($curl);

if (!$err) {
    $result = json_decode($response, true);
    
    // Vérification que le paiement est bien réussi
    if (isset($result['status']) && ($result['status'] === 'SUCCESSFUL' || $result['status'] === 'COMPLETED')) {
        // Vérifier également que l'article_id en session correspond à l'article demandé
        if (isset($_SESSION['payment_article_id']) && $_SESSION['payment_article_id'] == $article_id) {
            $payment_verified = true;
        }
    }
}

// Si le paiement n'est pas vérifié, redirection
if (!$payment_verified) {
    header('Location: ../payment/paiement.php?article_id=' . $article_id);
    exit;
}

// Recherche du fichier d'article (à adapter selon votre structure de données)
$article_file = __DIR__ . '/' . $article_id . '-article1.html'; // Exemple simplifié

// Vérification de l'existence du fichier
if (!file_exists($article_file)) {
    die("Article non trouvé");
}

// Lecture du contenu de l'article
$article_content = file_get_contents($article_file);

// Préparation pour le téléchargement
$filename = "article-" . $article_id . ".html";

// En-têtes pour le téléchargement
header('Content-Type: text/html');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($article_content));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Envoi du contenu
echo $article_content;
exit; 
<?php
session_start();

// Vérifie si l'utilisateur est connecté (adapte selon ta logique d'authentification)
if (!isset($_SESSION['user_id'])) {
    // Redirige vers la page de connexion
    header('Location: /login.php');
    exit;
}

// Récupère le nom du fichier demandé (ex: download.php?file=article_6863a4da2f0ad.pdf)
if (!isset($_GET['file'])) {
    http_response_code(400);
    echo "Fichier non spécifié.";
    exit;
}

$filename = basename($_GET['file']); // Sécurise le nom du fichier
$filepath = __DIR__ . '/private/uploads/articles_pdfs/' . $filename;

// Vérifie que le fichier existe
if (!file_exists($filepath)) {
    http_response_code(404);
    echo "Fichier introuvable.";
    exit;
}

// (Optionnel) Ajoute ici ta logique pour vérifier si l'utilisateur a le droit d'accéder à ce PDF
// Exemple : if (!userHasAccessToFile($_SESSION['user_id'], $filename)) { ... }

// Sert le fichier PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
readfile($filepath);
exit;
?> 
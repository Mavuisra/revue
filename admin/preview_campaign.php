<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';

// Vérifier si l'admin est connecté
if (!isAdminLoggedIn()) {
    header('Location: connexion.php');
    exit;
}

// Récupérer l'ID de la campagne
$campaign_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$campaign_id) {
    die('ID de campagne invalide');
}

try {
    // Récupérer les détails de la campagne
    $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
    $stmt->execute([$campaign_id]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$campaign) {
        die('Campagne introuvable');
    }
    
    // Préparer les variables pour le template
    $title = $campaign['title'];
    $content = $campaign['content'];
    $unsubscribeLink = '#unsubscribe'; // Lien fictif pour l'aperçu
    
    // Charger le template et afficher la newsletter
    include __DIR__ . '/../templates/emails/newsletter_template.php';
    
} catch (PDOException $e) {
    die('Erreur lors de la récupération de la campagne: ' . $e->getMessage());
} 
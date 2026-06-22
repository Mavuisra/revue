<?php
// Script de nettoyage automatique - à exécuter via cron
require_once "config/database.php";

// Nettoyer les anciennes entrées du cache de doublons (plus de 60 jours)
$pdo->exec("DELETE FROM duplicate_cache WHERE created_at < DATE_SUB(NOW(), INTERVAL 60 DAY)");

// Nettoyer les emails en échec après 3 tentatives (plus de 7 jours)
$pdo->exec("DELETE FROM email_queue WHERE status = \"failed\" AND attempts >= 3 AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");

// Nettoyer les emails envoyés (plus de 30 jours)
$pdo->exec("DELETE FROM email_queue WHERE status = \"sent\" AND sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");

echo "Nettoyage terminé : " . date("Y-m-d H:i:s") . "\n";
?>
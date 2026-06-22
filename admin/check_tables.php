<?php
require_once __DIR__ . '/../config/database.php';

echo "=== VÉRIFICATION DES TABLES DE TRACKING ===\n";

// Vérifier visitor_sessions
$stmt = $pdo->query("SHOW TABLES LIKE 'visitor_sessions'");
$visitorSessionsExists = $stmt->rowCount() > 0;
echo "visitor_sessions: " . ($visitorSessionsExists ? "EXISTS" : "NOT EXISTS") . "\n";

// Vérifier daily_visits
$stmt = $pdo->query("SHOW TABLES LIKE 'daily_visits'");
$dailyVisitsExists = $stmt->rowCount() > 0;
echo "daily_visits: " . ($dailyVisitsExists ? "EXISTS" : "NOT EXISTS") . "\n";

if ($visitorSessionsExists) {
    // Compter les sessions
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM visitor_sessions");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "Sessions enregistrées: $count\n";
    
    // Dernières sessions
    $stmt = $pdo->query("SELECT session_id, ip_address, visit_date, page_count, first_visit FROM visitor_sessions ORDER BY first_visit DESC LIMIT 3");
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\nDernières sessions:\n";
    foreach ($sessions as $session) {
        echo "- Session: " . substr($session['session_id'], 0, 20) . "... | IP: {$session['ip_address']} | Date: {$session['visit_date']} | Pages: {$session['page_count']}\n";
    }
}

if ($dailyVisitsExists) {
    // Compter les statistiques quotidiennes
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM daily_visits");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "\nJours de statistiques: $count\n";
    
    // Dernières statistiques
    $stmt = $pdo->query("SELECT visit_date, page_views, unique_visitors, total_visits FROM daily_visits ORDER BY visit_date DESC LIMIT 3");
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "\nDernières statistiques:\n";
    foreach ($stats as $stat) {
        echo "- Date: {$stat['visit_date']} | Pages: {$stat['page_views']} | Visiteurs: {$stat['unique_visitors']} | Total: {$stat['total_visits']}\n";
    }
}

echo "\n=== INFORMATIONS DE SESSION ACTUELLE ===\n";
echo "Session ID: " . session_id() . "\n";
echo "IP Address: " . ($_SERVER['REMOTE_ADDR'] ?? 'Non détectée') . "\n";
echo "User Agent: " . substr($_SERVER['HTTP_USER_AGENT'] ?? 'Non détecté', 0, 50) . "...\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
?>

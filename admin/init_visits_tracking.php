<?php
/**
 * Script d'initialisation du système de tracking des visites
 * À exécuter une seule fois pour configurer le système
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/visit_tracker.php';

echo "<h1>🚀 Initialisation du système de tracking des visites</h1>";
echo "<p><strong>Objectif :</strong> Configurer le système de suivi des visites pour Congo-Afrique</p>";
echo "<hr>";

try {
    // 1. Créer les tables
    echo "<h2>📊 Étape 1 : Création des tables</h2>";
    require_once __DIR__ . '/create_visits_table.php';
    echo "<p style='color: green;'>✅ Tables créées avec succès</p>";
    
    // 2. Initialiser le tracker
    echo "<h2>🔧 Étape 2 : Initialisation du tracker</h2>";
    $tracker = new VisitTracker($pdo);
    echo "<p style='color: green;'>✅ Tracker initialisé</p>";
    
    // 3. Tester l'API
    echo "<h2>🧪 Étape 3 : Test de l'API</h2>";
    $testStats = $tracker->getVisitStats(7);
    echo "<p style='color: green;'>✅ API fonctionnelle - " . count($testStats) . " jours de données trouvés</p>";
    
    // 4. Instructions pour l'intégration
    echo "<h2>📝 Étape 4 : Instructions d'intégration</h2>";
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>✅ Intégration automatique</h3>";
    echo "<p>Le système est maintenant configuré ! Voici ce qui a été ajouté :</p>";
    echo "<ul>";
    echo "<li><strong>Tableau de bord :</strong> Graphique des visites ajouté</li>";
    echo "<li><strong>API :</strong> /admin/api/visits_data.php</li>";
    echo "<li><strong>Tracking :</strong> Système de suivi des sessions</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>⚠️ Action requise</h3>";
    echo "<p>Pour activer le tracking sur toutes les pages du site, ajoutez ce code au début de chaque page :</p>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 5px;'>";
    echo htmlspecialchars('<?php
require_once __DIR__ . "/admin/includes/visit_tracker.php";
$tracker = new VisitTracker($pdo);
$tracker->trackVisit();
?>');
    echo "</pre>";
    echo "</div>";
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🎯 Fonctionnalités disponibles</h3>";
    echo "<ul>";
    echo "<li><strong>Graphique interactif :</strong> Évolution des visites sur 7, 30 ou 90 jours</li>";
    echo "<li><strong>Statistiques du jour :</strong> Pages vues, visiteurs uniques, total visites</li>";
    echo "<li><strong>Résumé de période :</strong> Totaux et moyennes</li>";
    echo "<li><strong>Données de test :</strong> 30 jours de données simulées pour démonstration</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h2>🎉 Installation terminée !</h2>";
    echo "<p><a href='/admin/tableau-de-bord' class='btn btn-primary'>Voir le tableau de bord</a></p>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>❌ Erreur lors de l'installation</h3>";
    echo "<p><strong>Erreur :</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<?php
/**
 * Script pour ajouter automatiquement le tracking des visites
 * à toutes les pages du site
 */

echo "<h1>🔧 Ajout du tracking des visites aux pages</h1>";
echo "<p><strong>Objectif :</strong> Intégrer le tracking sur toutes les pages du site</p>";
echo "<hr>";

// Code de tracking à ajouter
$trackingCode = '<?php
// Tracking des visites - Congo-Afrique
if (file_exists(__DIR__ . "/admin/includes/visit_tracker.php")) {
    try {
        require_once __DIR__ . "/admin/includes/visit_tracker.php";
        if (isset($pdo)) {
            $tracker = new VisitTracker($pdo);
            $tracker->trackVisit();
        }
    } catch (Exception $e) {
        // Silencieux - ne pas interrompre le chargement de la page
        error_log("Erreur tracking visites : " . $e->getMessage());
    }
}
?>';

// Pages à modifier
$pagesToUpdate = [
    '../index.php',
    '../pages/numeros.php',
    '../pages/archives.php',
    '../pages/contact.php',
    '../pages/a-propos.php',
    '../blog/post.php',
    '../members/index.php'
];

$updatedCount = 0;
$errorCount = 0;

echo "<h2>📝 Mise à jour des pages</h2>";

foreach ($pagesToUpdate as $page) {
    $fullPath = __DIR__ . '/' . $page;
    
    if (file_exists($fullPath)) {
        try {
            $content = file_get_contents($fullPath);
            
            // Vérifier si le tracking n'est pas déjà présent
            if (strpos($content, 'visit_tracker.php') === false) {
                // Ajouter le tracking après la balise PHP d'ouverture
                $content = preg_replace(
                    '/^<\?php\s*/',
                    "<?php\n" . $trackingCode . "\n",
                    $content
                );
                
                file_put_contents($fullPath, $content);
                echo "<p style='color: green;'>✅ {$page} - Tracking ajouté</p>";
                $updatedCount++;
            } else {
                echo "<p style='color: orange;'>⚠️ {$page} - Déjà configuré</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ {$page} - Erreur : " . $e->getMessage() . "</p>";
            $errorCount++;
        }
    } else {
        echo "<p style='color: gray;'>➖ {$page} - Fichier non trouvé</p>";
    }
}

echo "<hr>";
echo "<h2>📊 Résumé</h2>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
echo "<p><strong>Pages mises à jour :</strong> {$updatedCount}</p>";
echo "<p><strong>Erreurs :</strong> {$errorCount}</p>";
echo "</div>";

if ($updatedCount > 0) {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>⚠️ Important</h3>";
    echo "<p>Le tracking a été ajouté aux pages principales. Pour une couverture complète :</p>";
    echo "<ul>";
    echo "<li>Vérifiez que les pages se chargent correctement</li>";
    echo "<li>Testez le tableau de bord admin</li>";
    echo "<li>Ajoutez manuellement le tracking aux autres pages si nécessaire</li>";
    echo "</ul>";
    echo "</div>";
}

echo "<p><a href='/admin/tableau-de-bord' class='btn btn-primary'>Voir le tableau de bord</a></p>";
?>

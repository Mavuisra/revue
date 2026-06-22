<?php
// Simuler le chargement de publish_articles.php SANS base de données
echo "=== DEBUG PUBLISH_ARTICLES (sans BDD) ===\n";

ob_start();
// session_start(); // Commenté pour éviter le warning

echo "1. Chargement includes/auth.php...\n";
require_once __DIR__ . '/includes/auth.php';

echo "2. Chargement config/links.php...\n";
require_once __DIR__ . '/config/links.php';

echo "3. Définition de la fonction generateDOI...\n";
// Fonction pour générer un DOI
function generateDOI($year, $volume, $issue, $article_id) {
    echo "   → DOI_PREFIX défini: " . (defined('DOI_PREFIX') ? 'OUI' : 'NON') . "\n";
    if (defined('DOI_PREFIX')) {
        echo "   → Valeur DOI_PREFIX: " . DOI_PREFIX . "\n";
    }
    return DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article_id}";
}

echo "4. Test de génération DOI...\n";
try {
    $final_doi = generateDOI('2025', '56', '510', '931');
    echo "   ✅ DOI généré avec succès: " . $final_doi . "\n";
} catch (Error $e) {
    echo "   ❌ Erreur fatale: " . $e->getMessage() . "\n";
    echo "   → Fichier: " . $e->getFile() . "\n";
    echo "   → Ligne: " . $e->getLine() . "\n";
} catch (Exception $e) {
    echo "   ❌ Exception: " . $e->getMessage() . "\n";
}

echo "=== FIN DEBUG ===\n";





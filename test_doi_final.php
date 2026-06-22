<?php
echo "=== TEST FINAL DOI_PREFIX ===\n";

// Charger config/links.php
require_once __DIR__ . '/config/links.php';

// Fonction generateDOI comme dans publish_articles.php
function generateDOI($year, $volume, $issue, $article_id) {
    if (!defined('DOI_PREFIX')) {
        define('DOI_PREFIX', '10.64065'); // Valeur par défaut si non définie
    }
    return DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article_id}";
}

echo "DOI_PREFIX défini: " . (defined('DOI_PREFIX') ? 'OUI' : 'NON') . "\n";
if (defined('DOI_PREFIX')) {
    echo "Valeur DOI_PREFIX: " . DOI_PREFIX . "\n";
}

echo "\nTest de génération DOI:\n";
try {
    $doi = generateDOI('2025', '56', '510', '931');
    echo "✅ DOI généré: " . $doi . "\n";
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

echo "\n=== FIN TEST ===\n";





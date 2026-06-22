<?php
echo "Test de chargement des constantes DOI...\n\n";

// Simuler le même ordre de chargement que publish_articles.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/links.php';

echo "✅ Chargement terminé\n";

if (defined('DOI_PREFIX')) {
    echo "DOI_PREFIX: " . DOI_PREFIX . "\n";
} else {
    echo "❌ DOI_PREFIX non défini\n";
}

// Tester la fonction generateDOI
function generateDOI($year, $volume, $issue, $article_id) {
    return DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article_id}";
}

try {
    $doi = generateDOI('2025', '56', '510', '931');
    echo "DOI généré: " . $doi . "\n";
} catch (Exception $e) {
    echo "❌ Erreur lors de la génération du DOI: " . $e->getMessage() . "\n";
}





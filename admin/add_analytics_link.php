<?php
/**
 * Script pour ajouter un lien vers les analytiques d'achat dans le dashboard
 */

$dashboardFile = 'admin/dashboard.php';
$content = file_get_contents($dashboardFile);

// Code HTML à ajouter dans la section des statistiques d'achat
$analyticsLink = '
            <!-- Lien vers les analytiques détaillées -->
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <a href="purchase_analytics.php" class="btn btn-outline-primary btn-lg">
                        <i class="bi bi-graph-up me-2"></i>
                        Voir les analytiques détaillées des achats
                    </a>
                </div>
            </div>
';

// Trouver la position pour insérer le lien (après les statistiques d'aujourd'hui)
$insertPosition = strpos($content, '<!-- Graphique des visites -->');
if ($insertPosition !== false) {
    $newContent = substr_replace($content, $analyticsLink . "\n\n            ", $insertPosition, 0);
    file_put_contents($dashboardFile, $newContent);
    echo "✅ Lien vers les analytiques ajouté au dashboard\n";
} else {
    echo "❌ Position d'insertion non trouvée\n";
}

echo "✅ Intégration terminée !\n";
?>

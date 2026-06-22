<?php
/**
 * Réparation des article_submissions rattachés au compte system_admin.
 *
 * Usage :
 *   php scripts/repair_article_user_ids.php           # simulation
 *   php scripts/repair_article_user_ids.php --execute # applique les changements
 */
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/author_user_conversion_helper.php';

$execute = in_array('--execute', $argv ?? [], true);
$dryRun = !$execute;

echo "=== Réparation user_id (system_admin) ===\n";
echo $dryRun ? "Mode : SIMULATION (--execute pour appliquer)\n\n" : "Mode : EXÉCUTION\n\n";

try {
    $stats = repairArticlesLinkedToSystemAdmin($pdo, $dryRun);
} catch (Exception $e) {
    fwrite(STDERR, "Erreur : " . $e->getMessage() . "\n");
    exit(1);
}

if (isset($stats['error'])) {
    fwrite(STDERR, $stats['error'] . "\n");
    exit(1);
}

echo "Compte system_admin : id " . $stats['system_admin_id'] . "\n";
echo "Articles concernés : " . $stats['total'] . "\n";
echo "Corrigeables par e-mail : " . $stats['fixed_by_email'] . "\n";
echo ($dryRun ? 'Seront mis à NULL (sans compte) : ' : 'Mis à NULL (sans compte) : ') . $stats['set_null'] . "\n";
echo "Restants sur system_admin : " . $stats['still_on_system_admin'] . "\n";

if (!empty($stats['sample_unmatched'])) {
    echo "\nExemples encore sur system_admin (max 15) :\n";
    foreach ($stats['sample_unmatched'] as $row) {
        $email = $row['author_email'] ?? '(pas d\'email)';
        echo "  #{$row['id']} | {$row['author_name']} | {$email}\n";
    }
    echo "\n→ Créez les comptes via admin/manage_users.php (conversion auteurs), puis relancez ce script.\n";
}

if ($dryRun && $stats['total'] > 0) {
    echo "\nPour appliquer : php scripts/repair_article_user_ids.php --execute\n";
}

exit(0);

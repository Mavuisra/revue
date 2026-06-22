<?php
// Script d'installation principal pour le site

// Inclure les configurations
require_once __DIR__ . '/../config/database.php';

// Créer les tables nécessaires
$installations = [
    'create_tables.sql', 
    'create_blog_table.php',
    'init_settings.php',
    'create_admin.php',
    'update_tables.sql',
    'update_users_table.php',
    'create_newsletter_table.php' // Ajout de la création des tables newsletter
];

$success = true;
$messages = [];

foreach ($installations as $script) {
    try {
        if (substr($script, -4) === '.php') {
            // Exécuter les scripts PHP
            ob_start();
            include __DIR__ . '/' . $script;
            $output = ob_get_clean();
            $messages[] = "Script $script exécuté avec succès. Sortie: " . $output;
        } else if (substr($script, -4) === '.sql') {
            // Exécuter les scripts SQL
            $sql = file_get_contents(__DIR__ . '/' . $script);
            $pdo->exec($sql);
            $messages[] = "Script SQL $script exécuté avec succès.";
        }
    } catch (Exception $e) {
        $success = false;
        $messages[] = "Erreur lors de l'exécution de $script: " . $e->getMessage();
    }
}

// Afficher les résultats
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation du site</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h2 class="mb-0">Installation du site</h2>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <strong>Installation réussie !</strong> Toutes les tables ont été créées avec succès.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                <strong>Erreur d'installation</strong> Certaines opérations ont échoué.
                            </div>
                        <?php endif; ?>
                        
                        <h4 class="mt-4">Journaux d'installation</h4>
                        <div class="bg-light p-3 mt-2" style="max-height: 300px; overflow-y: auto;">
                            <?php foreach ($messages as $message): ?>
                                <div class="mb-2"><?php echo $message; ?></div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="/admin/" class="btn btn-primary">Aller au tableau de bord</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 
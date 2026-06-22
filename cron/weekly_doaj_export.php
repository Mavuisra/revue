<?php
/**
 * Script CRON pour génération automatique des exports DOAJ
 * Ce script est destiné à être exécuté automatiquement chaque semaine
 */

// Chemin absolu vers le répertoire racine du projet
$root_dir = dirname(__DIR__);

// Inclusion des fichiers nécessaires
require_once $root_dir . '/config/database.php';
require_once $root_dir . '/includes/env.php';
require_once $root_dir . '/includes/doaj_functions.php';

// Vérifier si le script est exécuté en ligne de commande
$is_cli = php_sapi_name() === 'cli';

// Journal d'exécution
$log = [];
$log[] = date('Y-m-d H:i:s') . " - Début de l'export DOAJ automatique";

try {
    // Générer le XML
    $xml_content = generateDOAJXML();
    $log[] = date('Y-m-d H:i:s') . " - XML généré avec succès";
    
    // Définir le nom du fichier avec la date
    $filename = 'doaj-export-' . date('Y-m-d') . '.xml';
    $save_path = $root_dir . '/exports/generated/' . $filename;
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($root_dir . '/exports/generated/')) {
        mkdir($root_dir . '/exports/generated/', 0755, true);
        $log[] = date('Y-m-d H:i:s') . " - Dossier de destination créé";
    }
    
    // Sauvegarder le fichier XML
    if (file_put_contents($save_path, $xml_content)) {
        $log[] = date('Y-m-d H:i:s') . " - Fichier XML sauvegardé : " . $filename;
        
        // Enregistrer l'action dans les logs de la base de données
        $query = "INSERT INTO logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([0, 'DOAJ XML export created (automatic)', 'File: ' . $filename, 'CRON']);
        $log[] = date('Y-m-d H:i:s') . " - Action enregistrée dans la base de données";
        
        // Conserver seulement les 10 derniers fichiers XML
        cleanupOldFiles($root_dir . '/exports/generated/', 'xml', 10);
        $log[] = date('Y-m-d H:i:s') . " - Nettoyage des anciens fichiers effectué";
    } else {
        throw new Exception("Impossible de sauvegarder le fichier XML");
    }
    
    // Envoi à l'API DOAJ si configuré
    $doaj_api_key = getenv('DOAJ_API_KEY');
    if (!empty($doaj_api_key)) {
        $log[] = date('Y-m-d H:i:s') . " - Tentative d'envoi à l'API DOAJ";
        
        // Code pour envoyer le fichier à l'API DOAJ
        // Cette partie nécessite une implémentation spécifique selon la documentation DOAJ
        $log[] = date('Y-m-d H:i:s') . " - Envoi à l'API DOAJ en cours de développement";
    }
    
    $log[] = date('Y-m-d H:i:s') . " - Export DOAJ automatique terminé avec succès";
} catch (Exception $e) {
    $error_message = date('Y-m-d H:i:s') . " - ERREUR : " . $e->getMessage();
    $log[] = $error_message;
    
    // Enregistrer l'erreur dans la base de données
    $query = "INSERT INTO logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->execute([0, 'DOAJ XML export error', $e->getMessage(), 'CRON']);
}

// Enregistrer le journal d'exécution
$log_content = implode("\n", $log);
file_put_contents($root_dir . '/logs/doaj_cron_' . date('Y-m-d') . '.log', $log_content);

// Afficher le journal si exécuté en ligne de commande
if ($is_cli) {
    echo $log_content . "\n";
}

/**
 * Nettoie les anciens fichiers en ne gardant que les X plus récents
 * 
 * @param string $directory Répertoire à nettoyer
 * @param string $extension Extension des fichiers à conserver
 * @param int $keep_count Nombre de fichiers à conserver
 * @return void
 */
function cleanupOldFiles($directory, $extension, $keep_count = 10) {
    if (!is_dir($directory)) {
        return;
    }
    
    $files = [];
    $handle = opendir($directory);
    
    while (false !== ($file = readdir($handle))) {
        if ($file != "." && $file != ".." && pathinfo($file, PATHINFO_EXTENSION) == $extension) {
            $files[$file] = filemtime($directory . '/' . $file);
        }
    }
    
    closedir($handle);
    
    // Trier par date (plus récent en premier)
    arsort($files);
    
    // Garder seulement les X premiers fichiers
    $count = 0;
    foreach ($files as $file => $time) {
        $count++;
        if ($count > $keep_count) {
            unlink($directory . '/' . $file);
        }
    }
}
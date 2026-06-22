<?php
/**
 * Script de génération XML pour DOAJ (Directory of Open Access Journals)
 * Ce script génère un fichier XML au format DOAJ pour l'indexation des articles
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/doaj_functions.php';

// Vérification de sécurité
if (!isAdmin() && (!isset($_GET['token']) || $_GET['token'] !== getenv('DOAJ_EXPORT_TOKEN'))) {
    header('HTTP/1.1 403 Forbidden');
    exit('Accès non autorisé');
}

// Traitement des paramètres
$article_id = isset($_GET['article_id']) ? intval($_GET['article_id']) : null;
$action = isset($_GET['action']) ? $_GET['action'] : 'view';
$save = isset($_GET['save']) && $_GET['save'] === 'true';

// Génération du XML
$xml_content = generateDOAJXML($article_id);

// Sauvegarde du XML si demandé
if ($save) {
    $filename = 'doaj-export-' . date('Y-m-d') . ($article_id ? '-article-' . $article_id : '') . '.xml';
    $save_path = __DIR__ . '/generated/' . $filename;
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir(__DIR__ . '/generated/')) {
        mkdir(__DIR__ . '/generated/', 0755, true);
    }
    
    file_put_contents($save_path, $xml_content);
    
    // Enregistrer l'action dans les logs
    logAction('DOAJ XML export created', 'File: ' . $filename . ' | User: ' . $_SESSION['user_id']);
}

// Retourner le XML ou rediriger selon l'action
if ($action === 'generate') {
    header('Content-Type: application/xml');
    header('Content-Disposition: attachment; filename="doaj-export-' . date('Y-m-d') . '.xml"');
    echo $xml_content;
    exit;
} elseif ($action === 'view') {
    header('Content-Type: application/xml');
    echo $xml_content;
    exit;
} elseif ($action === 'save' && $save) {
    // Rediriger vers la page d'administration avec un message de succès
    $_SESSION['message'] = 'Le fichier XML DOAJ a été généré et sauvegardé avec succès.';
    $_SESSION['message_type'] = 'success';
    header('Location: ../admin/doaj_management.php');
    exit;
}
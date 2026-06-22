<?php
// Démarrer la session
session_start();

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/env.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit;
}

// Vérifier l'ID de l'article
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /pages/error.php?message=ID d\'article invalide');
    exit;
}

$article_id = (int)$_GET['id'];

try {
    // Vérifier si l'utilisateur a acheté l'article
    $stmt = $pdo->prepare("
        SELECT a.*, ap.status as purchase_status 
        FROM article_submissions a
        LEFT JOIN article_purchases ap ON a.id = ap.article_id AND ap.user_id = ? AND ap.status = 'completed'
        WHERE a.id = ? AND a.status = 'published'
    ");
    $stmt->execute([$_SESSION['user_id'], $article_id]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        header('Location: /pages/error.php?message=Article non trouvé');
        exit;
    }

    if (!$article['purchase_status']) {
        header('Location: /pages/error.php?message=Vous devez acheter l\'article pour le télécharger');
        exit;
    }

    // Vérifier si le fichier existe
    $pdf_path = '';
    if (!empty($article['file_path'])) {
        // Vérifier d'abord dans le dossier pdfs
        $pdf_path = '../uploads/articles/pdfs/' . basename($article['file_path']);
        if (!file_exists($pdf_path)) {
            // Vérifier dans le dossier racine des uploads
            $pdf_path = '../uploads/articles/' . basename($article['file_path']);
            if (!file_exists($pdf_path)) {
                // Vérifier si le fichier existe avec une extension différente
                $file_info = pathinfo($article['file_path']);
                $possible_extensions = ['pdf', 'PDF', 'Pdf'];
                foreach ($possible_extensions as $ext) {
                    $test_path = '../uploads/articles/' . $file_info['filename'] . '.' . $ext;
                    if (file_exists($test_path)) {
                        $pdf_path = $test_path;
                        break;
                    }
                }
            }
        }
    }

    if (empty($pdf_path) || !file_exists($pdf_path)) {
        header('Location: /pages/error.php?message=Le fichier PDF n\'est pas disponible');
        exit;
    }

    // Vérifier que le fichier est bien un PDF
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $pdf_path);
    finfo_close($finfo);

    if ($mime_type !== 'application/pdf') {
        header('Location: /pages/error.php?message=Le fichier n\'est pas un PDF valide');
        exit;
    }

    // Incrémenter le compteur de téléchargements
    $stmt = $pdo->prepare("UPDATE article_submissions SET downloads = downloads + 1 WHERE id = ?");
    $stmt->execute([$article_id]);

    // Envoyer le fichier avec des en-têtes de sécurité
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($pdf_path) . '"');
    header('Content-Length: ' . filesize($pdf_path));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    readfile($pdf_path);
    exit;

} catch (Exception $e) {
    error_log("Erreur téléchargement: " . $e->getMessage());
    header('Location: /pages/error.php?message=Une erreur est survenue lors du téléchargement');
    exit;
} 
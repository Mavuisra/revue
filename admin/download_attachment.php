<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: login.php');
    exit();
}

// Vérifier si l'ID de la pièce jointe est fourni
if (!isset($_GET['id'])) {
    header('Location: messages.php');
    exit();
}

$attachment_id = (int)$_GET['id'];

try {
    // Récupérer les informations de la pièce jointe
    $stmt = $pdo->prepare("
        SELECT ma.*, m.sender_id, m.receiver_id 
        FROM message_attachments ma
        JOIN messages m ON ma.message_id = m.id
        WHERE ma.id = ?
    ");
    $stmt->execute([$attachment_id]);
    $attachment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$attachment) {
        $_SESSION['error_message'] = "Pièce jointe non trouvée.";
        header('Location: messages.php');
        exit();
    }

    // Vérifier si l'utilisateur a accès à ce message
    if ($_SESSION['user_id'] != $attachment['sender_id'] && $_SESSION['user_id'] != $attachment['receiver_id']) {
        $_SESSION['error_message'] = "Vous n'avez pas accès à cette pièce jointe.";
        header('Location: messages.php');
        exit();
    }

    $file_path = __DIR__ . '/../' . $attachment['file_path'];
    
    // Vérifier si le fichier existe
    if (!file_exists($file_path)) {
        $_SESSION['error_message'] = "Le fichier n'existe plus.";
        header('Location: messages.php');
        exit();
    }

    // Envoyer le fichier
    header('Content-Type: ' . $attachment['file_type']);
    header('Content-Disposition: attachment; filename="' . $attachment['file_name'] . '"');
    header('Content-Length: ' . $attachment['file_size']);
    header('Cache-Control: no-cache');
    readfile($file_path);
    exit();

} catch (PDOException $e) {
    error_log("Erreur lors du téléchargement de la pièce jointe : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors du téléchargement.";
    header('Location: messages.php');
    exit();
} 
<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Vérifier si l'ID de l'article est fourni
if (!isset($_POST['article_id'])) {
    header('Location: /membre/tableau-de-bord');
    exit();
}

// Inclure la configuration de la base de données
require_once __DIR__ . '/../config/database.php';

try {
    // Mettre à jour le statut de la notification
    $stmt = $pdo->prepare("
        UPDATE article_submissions 
        SET notification_status = 'read' 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$_POST['article_id'], $_SESSION['user_id']]);

    $_SESSION['success_message'] = "Notification marquée comme lue.";
} catch (PDOException $e) {
    error_log("Erreur lors du marquage de la notification comme lue : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors du marquage de la notification.";
}

// Rediriger vers le tableau de bord
header('Location: /membre/tableau-de-bord');
exit(); 
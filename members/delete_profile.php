<?php
// Démarrer la session et faire les vérifications au tout début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Vous devez être connecté pour accéder à cette page";
    header('Location: /membre/connexion');
    exit;
}

// Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/functions.php';

// Définir le chemin de base
$base_path = '../';

try {
    // Récupérer les informations de l'utilisateur
    $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && !empty($user['profile_image'])) {
        // Supprimer le fichier image
        $image_path = $base_path . 'uploads/profiles/' . $user['profile_image'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }

        // Mettre à jour la base de données
        $stmt = $pdo->prepare("UPDATE users SET profile_image = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);

        // Rediriger avec un message de succès
        header('Location: /deconnexion');
    } else {
        header('Location: /membre/profil?error=3');
    }
} catch(Exception $e) {
    error_log("Erreur lors de la suppression de la photo de profil : " . $e->getMessage());
    header('Location: /membre/profil?error=4');
}
exit; 
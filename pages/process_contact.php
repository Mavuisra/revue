<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /contact');
    exit();
}

// Récupérer les données du formulaire
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$subject = $_POST['subject'] ?? '';
$message = $_POST['message'] ?? '';

// Validation simple
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    $_SESSION['contact_error'] = "Veuillez remplir tous les champs du formulaire.";
    header('Location: /contact');
    exit();
}

try {
    // Récupérer un administrateur
    $stmt = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'editor') AND status = 'active' LIMIT 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        throw new Exception("Aucun administrateur disponible.");
    }

    // Préparer le message
    $messageContent = "Message de contact :\n\n";
    $messageContent .= "De : " . $name . " (" . $email . ")\n";
    $messageContent .= "Sujet : " . $subject . "\n\n";
    $messageContent .= $message;

    // Envoyer le message
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, content, is_read) VALUES (0, ?, ?, ?, FALSE)");
    $stmt->execute([$admin['id'], "Message de contact : " . $subject, $messageContent]);

    // Rediriger avec succès
    $_SESSION['contact_success'] = "Votre message a été envoyé avec succès !";
    header('Location: /contact');
    exit();

} catch (Exception $e) {
    $_SESSION['contact_error'] = "Une erreur est survenue. Veuillez réessayer plus tard.";
    header('Location: /contact');
    exit();
}
?> 
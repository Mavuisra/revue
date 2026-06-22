<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et nettoyage des données
    $name = htmlspecialchars($_POST['name']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $preferences = isset($_POST['preferences']) ? $_POST['preferences'] : [];

    // Validation de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: /newsletter?status=error");
        exit();
    }

    // Ici, vous pouvez ajouter le code pour :
    // 1. Enregistrer dans la base de données
    // 2. Envoyer un email de confirmation
    // 3. Ajouter à votre système de newsletter

    // Exemple d'email de confirmation
    $to = $email;
    $subject = "Confirmation d'inscription à la newsletter Congo-Afrique";
    $message = "Cher(e) $name,\n\n".
               "Merci de vous être inscrit(e) à notre newsletter.\n".
               "Vous recevrez désormais nos actualités régulièrement.\n\n".
               "Cordialement,\n".
               "L'équipe Congo-Afrique";
    
    $headers = "From: newsletter@congoafrique.com\r\n".
               "Reply-To: contact@congoafrique.com\r\n".
               "X-Mailer: PHP/".phpversion();

    if(mail($to, $subject, $message, $headers)) {
        header("Location: /newsletter?status=success");
    } else {
        header("Location: /newsletter?status=error");
    }
} else {
    header("Location: /newsletter");
}
?> 
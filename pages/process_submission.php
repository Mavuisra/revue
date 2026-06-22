<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Vérification des données soumises
    if(empty($_POST['title']) || empty($_POST['resume']) || empty($_FILES['article_file'])) {
        header("Location: /soumettre-article?status=error");
        exit();
    }

    // Configuration du dossier de téléchargement
    $upload_dir = "../uploads/articles/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Traitement du fichier
    $file = $_FILES['article_file'];
    $file_name = time() . '_' . basename($file['name']);
    $target_file = $upload_dir . $file_name;

    // Vérification du type de fichier
    $allowed_types = ['doc', 'docx'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, $allowed_types)) {
        header("Location: /soumettre-article?status=error");
        exit();
    }

    // Déplacement du fichier
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Enregistrement des données dans la base de données (à implémenter)
        // ...

        // Envoi d'une notification à l'éditeur
        require_once '../src/Mailer.php';
        $mailer = new \App\Mailer();

        $templateData = [
            'title' => $_POST['title'] ?? '',
            'summary' => $_POST['resume'] ?? '',
            'author' => $_POST['author'] ?? '',
            'authorEmail' => $_POST['email'] ?? '',
            'fileName' => basename($_FILES['article_file']['name'] ?? ''),
            'reviewUrl' => 'https://congoafrique.cd/admin/review_article.php?id=',
            'adminUrl' => 'https://congoafrique.cd/admin/manage_articles.php'
        ];

        $mailer->sendEmail(
            'editeur@congoafrique.com',
            'Nouvelle soumission d\'article - Congo-Afrique',
            'editor_submission_notification',
            $templateData
        );

        header("Location: /soumettre-article?status=success");
    } else {
        header("Location: /soumettre-article?status=error");
    }
} else {
    header("Location: /soumettre-article");
}
?> 
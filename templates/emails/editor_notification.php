<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Nouvelle soumission d'article</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #2c3e50;">Nouvelle soumission d'article</h2>
        
        <p>Un nouvel article a été soumis :</p>
        <ul style="list-style: none; padding: 0;">
            <li style="margin-bottom: 10px;">
                <strong>Titre :</strong><br>
                <span style="color: #2c3e50;"><?php echo $articleTitle; ?></span>
            </li>
            <li style="margin-bottom: 10px;">
                <strong>Auteur :</strong><br>
                <span style="color: #2c3e50;"><?php echo $authorName; ?></span>
            </li>
            <li style="margin-bottom: 10px;">
                <strong>ID de soumission :</strong><br>
                <span style="color: #2c3e50;"><?php echo $submissionId; ?></span>
            </li>
        </ul>
        
        <p>Veuillez examiner cet article dans votre espace rédacteur.</p>
        
        <p>Cordialement,<br>Le système de <?php echo SITE_NAME; ?></p>
        
        <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
        
        <p style="font-size: 12px; color: #666;">
            Cet email a été envoyé automatiquement, merci de ne pas y répondre.
        </p>
    </div>
</body>
</html> 
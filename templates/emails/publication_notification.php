<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Votre article a été publié</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #2c3e50;">Félicitations ! Votre article a été publié</h2>
        
        <p>Cher(e) auteur(e),</p>
        
        <p>Nous sommes ravis de vous informer que votre article intitulé :</p>
        <p style="font-weight: bold; color: #2c3e50;"><?php echo $articleTitle; ?></p>
        
        <p>a été publié le <strong><?php echo $publicationDate; ?></strong> dans <?php echo SITE_NAME; ?>.</p>
        
        <p>Vous pouvez consulter votre article publié sur notre site.</p>
        
        <p>Nous vous remercions de votre confiance et vous souhaitons une excellente journée.</p>
        
        <p>Cordialement,<br>L'équipe de <?php echo SITE_NAME; ?></p>
        
        <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
        
        <p style="font-size: 12px; color: #666;">
            Cet email a été envoyé automatiquement, merci de ne pas y répondre.
        </p>
    </div>
</body>
</html> 
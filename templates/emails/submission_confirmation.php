<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Confirmation de soumission d'article</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #2c3e50;">Confirmation de soumission d'article</h2>
        
        <p>Cher(e) auteur(e),</p>
        
        <p>Nous avons bien reçu votre article intitulé :</p>
        <p style="font-weight: bold; color: #2c3e50;"><?php echo $articleTitle; ?></p>
        
        <p>Votre numéro de soumission est :</p>
        <p style="font-weight: bold; color: #2c3e50;"><?php echo $submissionId; ?></p>
        
        <p>Nous vous informerons de l'évolution de votre soumission dans les plus brefs délais.</p>
        
        <p>Pour toute question, n'hésitez pas à nous contacter à l'adresse :</p>
        <p style="color: #2c3e50;"><?php echo SITE_EMAIL; ?></p>
        
        <p>Cordialement,<br>L'équipe de <?php echo SITE_NAME; ?></p>
        
        <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
        
        <p style="font-size: 12px; color: #666;">
            Cet email a été envoyé automatiquement, merci de ne pas y répondre.
        </p>
    </div>
</body>
</html> 
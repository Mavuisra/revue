<?php
require_once __DIR__ . '/../../includes/congo_afrique_email_signature.php';
// Traiter le contenu pour convertir tous les liens relatifs en absolus
// La fonction convertRelativeLinksToAbsolute() est définie dans newsletter.php
if (isset($content) && function_exists('convertRelativeLinksToAbsolute')) {
    $content = convertRelativeLinksToAbsolute($content);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title ?? 'Newsletter Congo-Afrique'); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #000000;
            max-width: 650px;
            margin: 0 auto;
            background-color: #ffffff;
        }
        .header {
            background-color: #039600;
            color: #ffffff;
            padding: 20px;
            text-align: center;
        }
        .header img {
            max-width: 100%;
            height: auto;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            margin-bottom: 15px;
        }
        .header h1 {
            color: #ffffff;
            margin: 10px 0;
        }
        .header h2 {
            color: #ffffff;
            margin: 10px 0;
            font-size: 20px;
        }
        .content {
            padding: 20px;
            background-color: #ffffff;
            color: #000000;
        }
        .content a {
            color: #039600;
        }
        .footer {
            font-size: 12px;
            text-align: center;
            padding: 20px;
            background-color: #f9f9f9;
            color: #000000;
            border-top: 3px solid #039600;
        }
        .footer a {
            color: #039600;
            text-decoration: none;
            font-weight: bold;
        }
        .button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #039600;
            color: #ffffff;
            text-decoration: none;
            border-radius: 4px;
            margin: 15px 0;
            font-weight: bold;
        }
        .unsubscribe {
            color: #666;
            font-size: 11px;
        }
        .unsubscribe a {
            color: #039600;
        }
        /* Grille catalogue (campagnes auteurs + blocs articles insérés) */
        .content img {
            max-width: 100% !important;
            height: auto !important;
        }
        .nl-sp-root {
            -webkit-text-size-adjust: 100%;
            word-wrap: break-word;
        }
        table.nl-sp-card {
            border-collapse: separate !important;
        }
        @media only screen and (max-width: 600px) {
            .content {
                padding: 12px 10px !important;
            }
            .nl-sp-hero-pad {
                padding: 18px 14px !important;
            }
            .nl-sp-inner-pad {
                padding: 16px 10px 28px !important;
            }
            .nl-sp-intro-pad {
                padding: 18px 14px !important;
            }
            td.nl-sp-grid-col {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 8px 4px !important;
            }
            td.nl-sp-author-left,
            td.nl-sp-author-right {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
            }
            td.nl-sp-author-right {
                padding-top: 12px !important;
            }
            table.nl-sp-card {
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>

    
    <div class="content">
        <?php echo $content; ?>
    </div>
    
    <div class="footer">
        <?php echo congoAfriqueEmailSignatureHtml(); ?>
    </div>
</body>
</html> 
<?php

namespace App;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class AbandonedPurchaseMailer
{
    private $pdo;
    private $mailer;
    private $config;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->config = $this->loadConfig();
        $this->initializeMailer();
    }

    private function loadConfig()
    {
        return [
            'smtp_host' => 'mail.congoafrique.cd',
            'smtp_port' => 465,
            'smtp_username' => 'contact@congoafrique.cd',
            'smtp_password' => 'CAadmin@2025',
            'smtp_encryption' => 'ssl',
            'from_email' => 'contact@congoafrique.cd',
            'from_name' => 'CongoAfrique - Votre article vous attend !'
        ];
    }

    private function initializeMailer()
    {
        $this->mailer = new PHPMailer(true);

        try {
            $this->mailer->isSMTP();
            $this->mailer->Host = $this->config['smtp_host'];
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = $this->config['smtp_username'];
            $this->mailer->Password = $this->config['smtp_password'];
            $this->mailer->SMTPSecure = $this->config['smtp_encryption'];
            $this->mailer->Port = $this->config['smtp_port'];
            $this->mailer->CharSet = 'UTF-8';
            $this->mailer->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mailer->isHTML(true);
            $this->mailer->SMTPDebug = SMTP::DEBUG_OFF;

        } catch (Exception $e) {
            error_log("Erreur d'initialisation PHPMailer pour achats abandonnés: " . $e->getMessage());
            throw new Exception("Impossible d'initialiser le système d'emails pour achats abandonnés");
        }
    }

    /**
     * Envoyer l'email de rappel immédiat (même jour)
     */
    public function sendImmediateReminder($abandonedPurchaseId)
    {
        try {
            $purchase = $this->getAbandonedPurchaseData($abandonedPurchaseId);
            
            if (!$purchase) {
                throw new Exception("Achat abandonné non trouvé: $abandonedPurchaseId");
            }

            $this->mailer->clearAddresses();
            $this->mailer->addAddress($purchase['user_email'], $purchase['user_name']);

            $this->mailer->Subject = '🛒 Vous avez oublié quelque chose d\'important !';
            $this->mailer->Body = $this->getImmediateReminderTemplate($purchase);
            $this->mailer->AltBody = $this->getImmediateReminderText($purchase);

            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmailSent($abandonedPurchaseId, 'abandoned_purchase_1', $purchase);
                error_log("✅ Email de rappel immédiat envoyé avec succès à: " . $purchase['user_email']);
                return true;
            } else {
                error_log("❌ Échec de l'envoi de l'email de rappel immédiat à: " . $purchase['user_email']);
                return false;
            }

        } catch (Exception $e) {
            error_log("❌ Erreur lors de l'envoi de l'email de rappel immédiat: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Envoyer l'email de suivi (3 jours après)
     */
    public function sendFollowUpReminder($abandonedPurchaseId)
    {
        try {
            $purchase = $this->getAbandonedPurchaseData($abandonedPurchaseId);
            
            if (!$purchase) {
                throw new Exception("Achat abandonné non trouvé: $abandonedPurchaseId");
            }

            $this->mailer->clearAddresses();
            $this->mailer->addAddress($purchase['user_email'], $purchase['user_name']);

            $this->mailer->Subject = '⏰ Dernière chance - Votre article vous attend !';
            $this->mailer->Body = $this->getFollowUpReminderTemplate($purchase);
            $this->mailer->AltBody = $this->getFollowUpReminderText($purchase);

            $result = $this->mailer->send();
            
            if ($result) {
                $this->logEmailSent($abandonedPurchaseId, 'abandoned_purchase_3', $purchase);
                error_log("✅ Email de suivi envoyé avec succès à: " . $purchase['user_email']);
                return true;
            } else {
                error_log("❌ Échec de l'envoi de l'email de suivi à: " . $purchase['user_email']);
                return false;
            }

        } catch (Exception $e) {
            error_log("❌ Erreur lors de l'envoi de l'email de suivi: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Template HTML pour le rappel immédiat
     */
    private function getImmediateReminderTemplate($purchase)
    {
        $userName = htmlspecialchars($purchase['user_name']);
        $articleTitle = htmlspecialchars($purchase['article_title']);
        $articlePrice = number_format($purchase['article_price'], 2);
        $purchaseUrl = "https://congoafrique.cd/paiement?article_id=" . $purchase['article_id'] . "&utm_source=abandoned_purchase&utm_medium=email&utm_campaign=immediate";
        $articleUrl = "https://congoafrique.cd/article.php?id=" . $purchase['article_id'];
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Votre article vous attend</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; background: #f8f9fa; }
                .article-card { background: white; border-radius: 10px; padding: 20px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .article-title { font-size: 18px; font-weight: bold; color: #2c3e50; margin-bottom: 10px; }
                .article-price { font-size: 24px; color: #27ae60; font-weight: bold; margin: 15px 0; }
                .cta-button { display: inline-block; background: linear-gradient(45deg, #e74c3c, #c0392b); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; margin: 10px 5px; }
                .cta-button:hover { background: linear-gradient(45deg, #c0392b, #a93226); }
                .urgency-box { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; color: #7f8c8d; font-size: 14px; }
                .testimonial { background: #e8f5e8; border-left: 4px solid #27ae60; padding: 15px; margin: 20px 0; font-style: italic; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🛒 Vous avez oublié quelque chose !</h1>
                    <p>Congo-Afrique Revue</p>
                </div>
                
                <div class='content'>
                    <h2>Bonjour {$userName},</h2>
                    
                    <p>Nous avons remarqué que vous vous êtes intéressé à l'article <strong>{$articleTitle}</strong> mais n'avez pas encore finalisé votre achat.</p>
                    
                    <div class='article-card'>
                        <div class='article-title'>{$articleTitle}</div>
                        <div class='article-price'>$" . $articlePrice . "</div>
                        <p style='margin: 15px 0; color: #7f8c8d;'>Contenu exclusif et de qualité académique qui vous attend.</p>
                    </div>
                    
                    <div class='urgency-box'>
                        <h3>⏰ Ne laissez pas passer cette opportunité !</h3>
                        <p>Finalisez votre achat maintenant et accédez immédiatement à ce contenu exclusif.</p>
                    </div>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$purchaseUrl}' class='cta-button'>💰 Finaliser l'achat</a>
                        <a href='{$articleUrl}' class='cta-button' style='background: linear-gradient(45deg, #74b9ff, #0984e3);'>👁️ Voir l'article</a>
                    </div>
                    
                    <div class='testimonial'>
                        <p>\"Les articles de Congo-Afrique m'ont aidé dans mes recherches. La qualité est exceptionnelle et l'accès immédiat après paiement est très pratique.\"</p>
                        <p style='text-align: right; margin-top: 10px;'><strong>- Dr. Marie K., Chercheuse</strong></p>
                    </div>
                    
                    <p><strong>Besoin d'aide ?</strong> Contactez-nous à <a href='mailto:contact@congoafrique.cd'>contact@congoafrique.cd</a></p>
                </div>
                
                <div class='footer'>
                    <p>© 2025 Congo-Afrique. Tous droits réservés.</p>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Template HTML pour le rappel après 3 jours
     */
    private function getFollowUpReminderTemplate($purchase)
    {
        $userName = htmlspecialchars($purchase['user_name']);
        $articleTitle = htmlspecialchars($purchase['article_title']);
        $articlePrice = number_format($purchase['article_price'], 2);
        $purchaseUrl = "https://congoafrique.cd/paiement?article_id=" . $purchase['article_id'] . "&utm_source=abandoned_purchase&utm_medium=email&utm_campaign=follow_up";
        $articleUrl = "https://congoafrique.cd/article.php?id=" . $purchase['article_id'];
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Dernière chance</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; }
                .header { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; background: #f8f9fa; }
                .article-card { background: white; border-radius: 10px; padding: 20px; margin: 20px 0; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .article-title { font-size: 18px; font-weight: bold; color: #2c3e50; margin-bottom: 10px; }
                .article-price { font-size: 24px; color: #27ae60; font-weight: bold; margin: 15px 0; }
                .cta-button { display: inline-block; background: linear-gradient(45deg, #e74c3c, #c0392b); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; margin: 10px 5px; }
                .cta-button:hover { background: linear-gradient(45deg, #c0392b, #a93226); }
                .urgency-box { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; color: #7f8c8d; font-size: 14px; }
                .testimonial { background: #e8f5e8; border-left: 4px solid #27ae60; padding: 15px; margin: 20px 0; font-style: italic; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>⏰ Dernière chance !</h1>
                    <p>Congo-Afrique Revue</p>
                </div>
                
                <div class='content'>
                    <h2>Bonjour {$userName},</h2>
                    
                    <p>Nous avons remarqué que vous vous intéressez à l'article <strong>{$articleTitle}</strong> mais n'avez pas encore finalisé votre achat. Nous comprenons que parfois les priorités changent, mais nous ne voulons pas que vous ratiez cette opportunité !</p>
                    
                    <div class='article-card'>
                        <div class='article-title'>{$articleTitle}</div>
                        <div class='article-price'>$" . $articlePrice . "</div>
                        <p style='margin: 15px 0; color: #7f8c8d;'>Contenu exclusif et de qualité académique qui vous attend.</p>
                    </div>
                    
                    <div class='urgency-box'>
                        <h3>⏰ Ne laissez pas passer cette opportunité !</h3>
                        <p>Finalisez votre achat maintenant et accédez immédiatement à ce contenu exclusif.</p>
                    </div>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$purchaseUrl}' class='cta-button'>💰 Finaliser l'achat</a>
                        <a href='{$articleUrl}' class='cta-button' style='background: linear-gradient(45deg, #74b9ff, #0984e3);'>👁️ Voir l'article</a>
                    </div>
                    
                    <div class='testimonial'>
                        <p>\"Les articles de Congo-Afrique m'ont aidé dans mes recherches. La qualité est exceptionnelle.\"</p>
                        <p style='text-align: right; margin-top: 10px;'><strong>- Dr. Marie K., Chercheuse</strong></p>
                    </div>
                    
                    <p><strong>Besoin d'aide ?</strong> Contactez-nous à <a href='mailto:contact@congoafrique.cd'>contact@congoafrique.cd</a></p>
                </div>
                
                <div class='footer'>
                    <p>© 2025 Congo-Afrique. Tous droits réservés.</p>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Version texte simple pour le rappel immédiat
     */
    private function getImmediateReminderText($purchase)
    {
        $purchaseUrl = "https://congoafrique.cd/paiement?article_id=" . $purchase['article_id'];
        
        return "
        VOUS AVEZ OUBLIÉ QUELQUE CHOSE !
        
        Bonjour {$purchase['user_name']},
        
        Nous avons remarqué que vous vous êtes intéressé à l'article :
        {$purchase['article_title']}
        
        Prix : $" . number_format($purchase['article_price'], 2) . "
        
        Ne laissez pas passer cette opportunité !
        
        Finalisez votre achat maintenant :
        {$purchaseUrl}
        
        Témoignage client :
        \"Les articles de Congo-Afrique m'ont aidé dans mes recherches. La qualité est exceptionnelle.\"
        - Dr. Marie K., Chercheuse
        
        Questions ? Contactez-nous : contact@congoafrique.cd
        
        © 2025 Congo-Afrique. Tous droits réservés.";
    }

    /**
     * Version texte simple pour le rappel après 3 jours
     */
    private function getFollowUpReminderText($purchase)
    {
        $purchaseUrl = "https://congoafrique.cd/paiement?article_id=" . $purchase['article_id'];
        
        return "
        DERNIÈRE CHANCE !
        
        Bonjour {$purchase['user_name']},
        
        Nous avons remarqué que vous vous intéressez à l'article :
        {$purchase['article_title']}
        
        Prix : $" . number_format($purchase['article_price'], 2) . "
        
        Ne laissez pas passer cette opportunité !
        
        Finalisez votre achat maintenant :
        {$purchaseUrl}
        
        Témoignage client :
        \"Les articles de Congo-Afrique m'ont aidé dans mes recherches. La qualité est exceptionnelle.\"
        - Dr. Marie K., Chercheuse
        
        Questions ? Contactez-nous : contact@congoafrique.cd
        
        © 2025 Congo-Afrique. Tous droits réservés.";
    }

    /**
     * Récupérer les données de l'achat abandonné
     */
    private function getAbandonedPurchaseData($abandonedPurchaseId)
    {
        $stmt = $this->pdo->prepare("
            SELECT ap.*, u.name as user_name, ap.user_email
            FROM abandoned_purchases ap
            JOIN admins u ON ap.user_id = u.id
            WHERE ap.id = ? AND ap.status = 'active'
        ");
        $stmt->execute([$abandonedPurchaseId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Enregistrer l'envoi d'email dans la base de données
     */
    private function logEmailSent($abandonedPurchaseId, $campaignType, $purchase)
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO email_campaigns (
                    abandoned_purchase_id, campaign_type, email_subject, 
                    recipient_email, status, sent_at
                ) VALUES (?, ?, ?, ?, 'sent', NOW())
            ");
            
            $subject = $campaignType === 'abandoned_purchase_1' 
                ? '🛒 Vous avez oublié quelque chose d\'important !'
                : '⏰ Dernière chance - Votre article vous attend !';
                
            $stmt->execute([
                $abandonedPurchaseId,
                $campaignType,
                $subject,
                $purchase['user_email']
            ]);
            
        } catch (Exception $e) {
            error_log("Erreur lors de l'enregistrement de la campagne: " . $e->getMessage());
        }
    }
}

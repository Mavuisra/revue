<?php

namespace App;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    /** Permet de vérifier sur le serveur que le bon Mailer.php est déployé */
    public const SMTP_BUILD = '2026-02-15-smtp-v2';

    private $mailer;
    private $config;

    public function __construct()
    {
        $this->config = $this->loadConfig();
        $this->initializeMailer();
    }

    private function loadConfig()
    {
        // Charger la configuration SMTP depuis le fichier de config
        $configFile = __DIR__ . '/../config/smtp.php';
        
        if (file_exists($configFile)) {
            $config = require $configFile;
            
            // Vérifier que le mot de passe a été configuré
            if ($config['smtp_password'] === 'VOTRE_MOT_DE_PASSE_ICI') {
                error_log("⚠️ ATTENTION : Le mot de passe SMTP n'a pas été configuré dans config/smtp.php");
            }
            
            return $this->applyMailTransportEnv($config);
        }
        
        // Fallback : configuration par défaut (ne fonctionnera pas sans le mot de passe)
        error_log("⚠️ ATTENTION : Fichier config/smtp.php introuvable, utilisation de la config par défaut");
        return $this->applyMailTransportEnv([
            'smtp_host' => 'mail.congoafrique.cd',
            'smtp_port' => 465,
            'smtp_username' => 'contact@congoafrique.cd',
            'smtp_password' => 'VOTRE_MOT_DE_PASSE_ICI', // ⚠️ À configurer dans config/smtp.php
            'smtp_encryption' => 'ssl',
            'from_email' => 'contact@congoafrique.cd',
            'from_name' => 'Congo-Afrique',
            'reply_to' => 'contact@congoafrique.cd',
            'mail_transport' => 'smtp',
            'resend_api_key' => '',
        ]);
    }

    private function applyMailTransportEnv(array $config): array
    {
        $config['mail_transport'] = isset($config['mail_transport']) ? strtolower(trim((string) $config['mail_transport'])) : 'smtp';
        $config['resend_api_key'] = isset($config['resend_api_key']) ? trim((string) $config['resend_api_key']) : '';
        $rk = getenv('RESEND_API_KEY');
        if ($rk !== false && trim((string) $rk) !== '') {
            $config['resend_api_key'] = trim((string) $rk);
        }
        $mt = getenv('MAIL_TRANSPORT');
        if ($mt !== false && trim((string) $mt) !== '') {
            $config['mail_transport'] = strtolower(trim((string) $mt));
        }

        if (empty($config['smtp_password'])) {
            error_log('⚠️ SMTP : mot de passe vide — créez config/smtp.local.php ou SMTP_PASSWORD dans .env');
        }

        return $config;
    }

    /**
     * @return list<array{host: string, port: int, encryption: string}>
     */
    private function getSmtpConnectionProfiles(): array
    {
        $primaryHost = (string) ($this->config['smtp_host'] ?? 'mail68.lwspanel.com');
        $primaryPort = (int) ($this->config['smtp_port'] ?? 465);
        $primaryEnc = (string) ($this->config['smtp_encryption'] ?? 'ssl');

        $profiles = [
            ['host' => $primaryHost, 'port' => $primaryPort, 'encryption' => $primaryEnc],
        ];

        if ($primaryPort === 465 && $primaryEnc === 'ssl') {
            $profiles[] = ['host' => $primaryHost, 'port' => 587, 'encryption' => 'tls'];
        } elseif ($primaryPort === 587 && $primaryEnc === 'tls') {
            $profiles[] = ['host' => $primaryHost, 'port' => 465, 'encryption' => 'ssl'];
        }

        foreach (['mail.congoafrique.cd', 'mail68.lwspanel.com'] as $altHost) {
            if ($altHost !== $primaryHost) {
                $profiles[] = ['host' => $altHost, 'port' => 465, 'encryption' => 'ssl'];
                $profiles[] = ['host' => $altHost, 'port' => 587, 'encryption' => 'tls'];
            }
        }

        $seen = [];
        $unique = [];
        foreach ($profiles as $p) {
            $key = $p['host'] . ':' . $p['port'] . ':' . $p['encryption'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $p;
            }
        }

        return $unique;
    }

    private function applySmtpConnectionProfile(array $profile): void
    {
        $this->mailer->Host = $profile['host'];
        $this->mailer->Port = $profile['port'];
        $this->mailer->SMTPSecure = $profile['encryption'];
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = $this->config['smtp_username'];
        $this->mailer->Password = $this->config['smtp_password'];
    }

    private function isSmtpAuthError(string $message): bool
    {
        $m = strtolower($message);
        return strpos($m, 'authenticate') !== false
            || strpos($m, 'authentication') !== false
            || strpos($m, '535') !== false
            || strpos($m, '534') !== false;
    }

    private function sendWithSmtpProfileFallback(): bool
    {
        $lastError = '';
        foreach ($this->getSmtpConnectionProfiles() as $profile) {
            try {
                $this->mailer->smtpClose();
                $this->applySmtpConnectionProfile($profile);
                if ($this->mailer->send()) {
                    error_log("✅ SMTP OK via {$profile['host']}:{$profile['port']} ({$profile['encryption']})");
                    return true;
                }
                $lastError = $this->mailer->ErrorInfo ?? 'send() false';
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }
            error_log("⚠️ SMTP échec {$profile['host']}:{$profile['port']} ({$profile['encryption']}): {$lastError}");
            if (!$this->isSmtpAuthError($lastError)) {
                break;
            }
        }
        if ($lastError !== '') {
            $this->mailer->ErrorInfo = $lastError;
        }
        return false;
    }

    private function initializeMailer()
    {
        $this->mailer = new PHPMailer(true);

        try {
            // Configuration du serveur
            $this->mailer->isSMTP();
            $profiles = $this->getSmtpConnectionProfiles();
            $this->applySmtpConnectionProfile($profiles[0]);
            $this->mailer->CharSet = 'UTF-8';

            // Configuration de l'expéditeur
            // Utiliser contact@congoafrique.cd comme FROM (identique à l'adresse d'authentification)
            $this->mailer->setFrom($this->config['from_email'], $this->config['from_name']);
            // Configurer Reply-To vers contact pour les réponses
            $replyTo = $this->config['reply_to'] ?? $this->config['from_email'];
            $this->mailer->addReplyTo($replyTo, $this->config['from_name']);

            // Mode debug (désactiver en production)
            if (isset($_ENV['MAIL_DEBUG']) && $_ENV['MAIL_DEBUG'] === 'true') {
                $this->mailer->SMTPDebug = SMTP::DEBUG_SERVER;
            } else {
                $this->mailer->SMTPDebug = SMTP::DEBUG_OFF;
            }

        } catch (Exception $e) {
            error_log("Erreur d'initialisation PHPMailer: " . $e->getMessage());
            throw new Exception("Impossible d'initialiser le système d'emails");
        }
    }

    /**
     * Méthode générique pour envoyer tous les types d'emails
     * Utilise le même processus que sendSubmissionConfirmation
     */
    public function sendEmail($email, $subject, $templateName, $templateData = [], $recipientName = '', array $attachments = [])
    {
        try {
            $this->mailer->clearAddresses();
            $this->mailer->clearReplyTos();
            $this->mailer->clearAttachments();
            $this->mailer->addAddress($email, $recipientName ?: $email);
            // Réajouter le Reply-To contact pour chaque email
            $replyTo = $this->config['reply_to'] ?? $this->config['from_email'];
            $this->mailer->addReplyTo($replyTo, $this->config['from_name']);

            $this->mailer->isHTML(true);
            $this->mailer->Subject = $subject;

            // Générer le contenu HTML selon le template
            $htmlBody = $this->getEmailTemplate($templateName, $templateData);
            
            // Log pour déboguer le template custom
            if ($templateName === 'custom') {
                error_log("📧 Mailer::sendEmail - Template: custom");
                error_log("📧 Données templateData keys: " . implode(', ', array_keys($templateData)));
                error_log("📧 Contenu présent: " . (isset($templateData['content']) ? 'OUI (' . strlen($templateData['content']) . ' caractères)' : 'NON'));
                error_log("📧 Longueur htmlBody: " . strlen($htmlBody) . " caractères");
                if (strlen($htmlBody) > 0) {
                    error_log("📧 htmlBody (premiers 500 caractères): " . substr($htmlBody, 0, 500));
                }
            }
            
            $this->mailer->Body = $htmlBody;

            // Version texte simple
            $textBody = $this->getEmailText($templateName, $templateData);
            $this->mailer->AltBody = $textBody;

            // Pièces jointes optionnelles
            foreach ($attachments as $attachment) {
                $filePath = null;
                $displayName = '';

                if (is_string($attachment)) {
                    $filePath = $attachment;
                } elseif (is_array($attachment) && isset($attachment['path'])) {
                    $filePath = (string) $attachment['path'];
                    $displayName = isset($attachment['name']) ? (string) $attachment['name'] : '';
                }

                if (!$filePath || !file_exists($filePath)) {
                    error_log("⚠️ Pièce jointe ignorée (introuvable): " . (string) $filePath);
                    continue;
                }

                if ($displayName !== '') {
                    $this->mailer->addAttachment($filePath, $displayName);
                } else {
                    $this->mailer->addAttachment($filePath);
                }
            }

            // Envoi (essaie d'autres hôtes/ports si erreur d'authentification)
            $result = $this->sendWithSmtpProfileFallback();
            
            // Si l'envoi échoue et que FROM est noreply, réessayer avec l'adresse d'authentification
            if (!$result && $this->mailer->From === $this->config['from_email']) {
                $errorInfo = strtolower($this->mailer->ErrorInfo ?? '');
                // Vérifier si l'erreur est liée à l'adresse FROM
                if (strpos($errorInfo, 'from') !== false || strpos($errorInfo, 'sender') !== false || strpos($errorInfo, '550') !== false || strpos($errorInfo, '553') !== false) {
                    error_log("⚠️ L'adresse FROM {$this->config['from_email']} a été rejetée, réessai avec {$this->config['smtp_username']}");
                    $this->mailer->setFrom($this->config['smtp_username'], $this->config['from_name']);
                    $result = $this->sendWithSmtpProfileFallback();
                }
            }
            
            if ($result) {
                error_log("✅ Email envoyé avec succès à: $email (Template: $templateName) - FROM: {$this->mailer->From}");
                $logFile = __DIR__ . '/../logs/newsletter_debug.log';
                $logDir = dirname($logFile);
                if (!is_dir($logDir)) mkdir($logDir, 0777, true);
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Mailer] ✅ Envoi réussi à: $email\n", FILE_APPEND);
                return true;
            } else {
                $errorInfo = $this->mailer->ErrorInfo ?? 'Aucun détail disponible';
                error_log("❌ Échec de l'envoi de l'email à: $email (Template: $templateName)");
                error_log("❌ Détails SMTP: " . $errorInfo);
                
                $logFile = __DIR__ . '/../logs/newsletter_debug.log';
                $logDir = dirname($logFile);
                if (!is_dir($logDir)) mkdir($logDir, 0777, true);
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Mailer] ❌ ÉCHEC pour: $email\n", FILE_APPEND);
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Mailer] Erreur SMTP: $errorInfo\n", FILE_APPEND);
                return false;
            }

        } catch (\Throwable $e) {
            error_log("❌ Erreur lors de l'envoi de l'email: " . $e->getMessage());
            $smtpError = (isset($this->mailer->ErrorInfo) && $this->mailer->ErrorInfo) ? $this->mailer->ErrorInfo : '';
            
            $logFile = __DIR__ . '/../logs/newsletter_debug.log';
            $logDir = dirname($logFile);
            if (!is_dir($logDir)) mkdir($logDir, 0777, true);
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Mailer] ❌ EXCEPTION: " . $e->getMessage() . "\n", FILE_APPEND);
            if ($smtpError) file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Mailer] ErrorInfo SMTP: " . $smtpError . "\n", FILE_APPEND);
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Mailer] Stack: " . $e->getTraceAsString() . "\n", FILE_APPEND);
            return false;
        }
    }

    /**
     * Envoyer un email de confirmation de soumission d'article (maintenant utilise sendEmail)
     */
    public function sendSubmissionConfirmation($email, $authorName, $articleTitle, $submissionId)
    {
        $templateData = [
            'authorName' => $authorName,
            'articleTitle' => $articleTitle,
            'submissionId' => $submissionId
        ];

        return $this->sendEmail(
            $email,
            'Confirmation de soumission - Article soumis avec succès',
            'submission_confirmation',
            $templateData,
            $authorName
        );
    }

    /**
     * Template HTML pour la confirmation de soumission
     */
    private function getSubmissionConfirmationTemplate($authorName, $articleTitle, $submissionId)
    {
        $currentDate = date('d/m/Y à H:i');
        
        return "
        <!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Confirmation de soumission</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                .success-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                .article-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                .btn:hover { background: #2980b9; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎉 Article soumis avec succès !</h1>
                    <p>Revue Congo-Afrique</p>
                </div>
                
                <div class='content'>
                    <div class='success-icon'>✅</div>
                    
                    <h2>Bonjour {$authorName},</h2>
                    
                    <p>Nous avons bien reçu votre article et nous vous en remercions !</p>
                    
                    <div class='article-info'>
                        <h3>📝 Détails de votre soumission :</h3>
                        <p><strong>Titre :</strong> {$articleTitle}</p>
                        <p><strong>Numéro de soumission :</strong> #{$submissionId}</p>
                        <p><strong>Date de soumission :</strong> {$currentDate}</p>
                    </div>
                    
                    <p>Votre article est maintenant en cours d'évaluation par notre équipe éditoriale. 
                    Ce processus peut prendre quelques jours à plusieurs semaines selon la complexité de votre travail.</p>
                    
                    <h3>📋 Prochaines étapes :</h3>
                    <ul>
                        <li>Notre équipe va examiner votre article</li>
                        <li>Vous recevrez une notification par email du statut</li>
                        <li>Vous pouvez suivre l'évolution dans votre tableau de bord</li>
                    </ul>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='https://congoafrique.cd/membre/tableau-de-bord' class='btn'>Voir mon tableau de bord</a>
                        <a href='https://congoafrique.cd/soumettre-article' class='btn'>Soumettre un autre article</a>
                    </div>
                    
                    <p><strong>Besoin d'aide ?</strong> N'hésitez pas à nous contacter à <a href='mailto:contact@congoafrique.cd'>contact@congoafrique.cd</a></p>
                </div>
                
                <div class='footer'>
                    <p>© 2025 Revue Congo-Afrique. Tous droits réservés.</p>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    /**
     * Version texte simple pour la confirmation
     */
    private function getSubmissionConfirmationText($authorName, $articleTitle, $submissionId)
    {
        $currentDate = date('d/m/Y à H:i');
        
        return "
        CONFIRMATION DE SOUMISSION D'ARTICLE
        
        Bonjour {$authorName},
        
        Nous avons bien reçu votre article et nous vous en remercions !
        
        Détails de votre soumission :
        - Titre : {$articleTitle}
        - Numéro de soumission : #{$submissionId}
        - Date de soumission : {$currentDate}
        
        Votre article est maintenant en cours d'évaluation par notre équipe éditoriale.
        
        Prochaines étapes :
        1. Notre équipe va examiner votre article
        2. Vous recevrez une notification par email du statut
        3. Vous pouvez suivre l'évolution dans votre tableau de bord
        
        Liens utiles :
        - Tableau de bord : https://congoafrique.cd/membre/tableau-de-bord
        - Soumettre un autre article : https://congoafrique.cd/soumettre-article
        
        Besoin d'aide ? Contactez-nous à contact@congoafrique.cd
        
        © 2025 Revue Congo-Afrique. Tous droits réservés.";
    }

    /**
     * Génère le contenu HTML d'un email selon le template spécifié
     */
    private function getEmailTemplate($templateName, $data = [])
    {
        $currentDate = date('d/m/Y à H:i');

        switch ($templateName) {
            case 'custom':
                // Pour le template custom, utiliser directement le contenu fourni
                if (isset($data['content']) && !empty($data['content'])) {
                    return $data['content'];
                }
                // Fallback si pas de contenu
                return "<html><body><p>" . ($data['message'] ?? 'Contenu de la notification') . "</p></body></html>";
                
            case 'submission_confirmation':
                return $this->getSubmissionConfirmationTemplate(
                    $data['authorName'] ?? '',
                    $data['articleTitle'] ?? '',
                    $data['submissionId'] ?? ''
                );

            case 'welcome_email':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Bienvenue sur Congo-Afrique</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .success-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .welcome-message { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🎉 Bienvenue sur Congo-Afrique !</h1>
                            <p>Revue Scientifique</p>
                        </div>

                        <div class='content'>
                            <div class='success-icon'>✅</div>

                            <h2>Bonjour " . htmlspecialchars($data['username'] ?? '') . ",</h2>

                            <div class='welcome-message'>
                                <h3>👋 Bienvenue dans notre communauté scientifique !</h3>
                                <p>Merci de vous être inscrit sur <strong>Congo-Afrique</strong>, la revue mensuelle du Centre d'Études Pour l'Action Sociale (CEPAS).</p>
                                <p>Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter pour accéder à votre espace personnel et profiter de toutes les fonctionnalités réservées à nos membres.</p>
                            </div>

                            <h3>🚀 Que pouvez-vous faire maintenant ?</h3>
                            <ul>
                                <li>Soumettre vos articles scientifiques</li>
                                <li>Accéder à notre bibliothèque d'articles</li>
                                <li>Participer aux discussions et forums</li>
                                <li>Recevoir nos newsletters et actualités</li>
                            </ul>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['app_url'] ?? 'https://congoafrique.cd') . "/membre/connexion' class='btn'>Se connecter à mon compte</a>
                                <a href='" . ($data['app_url'] ?? 'https://congoafrique.cd') . "/soumettre-article' class='btn'>Soumettre un article</a>
                            </div>

                            <p><strong>Besoin d'aide ?</strong> N'hésitez pas à nous contacter à <a href='mailto:contact@congoafrique.cd'>contact@congoafrique.cd</a></p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'new_article_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Nouvel article publié</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .notification-icon { font-size: 48px; color: #3498db; text-align: center; margin: 20px 0; }
                        .article-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
                        .article-title { color: #2c3e50; font-size: 24px; margin-bottom: 15px; }
                        .btn { display: inline-block; padding: 12px 24px; background: #27ae60; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #229954; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>📰 Nouvel article publié !</h1>
                            <p>Revue Congo-Afrique</p>
                        </div>

                        <div class='content'>
                            <div class='notification-icon'>📰</div>

                            <h2>Bonjour " . htmlspecialchars($data['username'] ?? '') . ",</h2>

                            <p>Un nouvel article vient d'être publié sur notre revue scientifique !</p>

                            <div class='article-info'>
                                <h3 class='article-title'>" . htmlspecialchars($data['articleTitle'] ?? '') . "</h3>
                                <p><strong>Auteur :</strong> " . htmlspecialchars($data['authorName'] ?? '') . "</p>
                                <p><strong>Publié le :</strong> {$currentDate}</p>
                                " . (!empty($data['abstract']) ? "<p><strong>Résumé :</strong> " . htmlspecialchars($data['abstract']) . "</p>" : "") . "
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['articleUrl'] ?? '#') . "' class='btn'>📖 Lire l'article complet</a>
                            </div>

                            <p>Restez informé des dernières publications en vous connectant régulièrement à votre compte.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'admin_login_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Connexion administrateur détectée</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #e74c3c; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .warning-icon { font-size: 48px; color: #e74c3c; text-align: center; margin: 20px 0; }
                        .login-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #e74c3c; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🔐 Connexion administrateur détectée</h1>
                            <p>Revue Congo-Afrique - Alerte de sécurité</p>
                        </div>

                        <div class='content'>
                            <div class='warning-icon'>🔐</div>

                            <h2>Bonjour " . htmlspecialchars($data['adminName'] ?? '') . ",</h2>

                            <p>Une connexion à l'interface d'administration a été détectée.</p>

                            <div class='login-info'>
                                <h3>📋 Détails de la connexion :</h3>
                                <ul>
                                    <li><strong>Administrateur connecté :</strong> " . htmlspecialchars($data['loggedInAdmin'] ?? '') . "</li>
                                    <li><strong>Date et heure :</strong> {$currentDate}</li>
                                    <li><strong>Adresse IP :</strong> " . htmlspecialchars($data['ip'] ?? '') . "</li>
                                    <li><strong>Navigateur :</strong> " . htmlspecialchars($data['userAgent'] ?? '') . "</li>
                                </ul>
                            </div>

                            <p style='color: #e74c3c; font-weight: bold;'>⚠️ Si vous n'êtes pas à l'origine de cette connexion, veuillez nous contacter immédiatement.</p>

                            <p>Pour des raisons de sécurité, toutes les connexions administrateur sont surveillées et notifiées.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'new_article_admin_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Nouvel article soumis</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .notification-icon { font-size: 48px; color: #3498db; text-align: center; margin: 20px 0; }
                        .article-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>📝 Nouvel article soumis</h1>
                            <p>Congo-Afrique - Notification administrative</p>
                        </div>

                        <div class='content'>
                            <div class='notification-icon'>📝</div>

                            <h2>Bonjour,</h2>

                            <p>Un nouvel article a été soumis sur la plateforme :</p>

                            <div class='article-info'>
                                <h3>📄 Détails de l'article :</h3>
                                <p><strong>Titre :</strong> " . htmlspecialchars($data['articleTitle'] ?? '') . "</p>
                                <p><strong>Auteur :</strong> " . htmlspecialchars($data['authorName'] ?? '') . "</p>
                                <p><strong>Date de soumission :</strong> {$currentDate}</p>
                                <p><strong>ID de l'article :</strong> #" . htmlspecialchars($data['articleId'] ?? '') . "</p>
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['app_url'] ?? '#') . "/admin/review_article.php?id=" . ($data['articleId'] ?? '') . "' class='btn'>📖 Examiner l'article</a>
                                <a href='" . ($data['app_url'] ?? '#') . "/admin/manage_articles.php' class='btn'>📋 Gérer les articles</a>
                            </div>

                            <p>Veuillez examiner cet article et prendre les mesures appropriées.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'new_comment_admin_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Nouveau commentaire</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .notification-icon { font-size: 48px; color: #3498db; text-align: center; margin: 20px 0; }
                        .comment-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                        .comment-text { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; font-style: italic; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>💬 Nouveau commentaire</h1>
                            <p>Congo-Afrique - Notification administrative</p>
                        </div>

                        <div class='content'>
                            <div class='notification-icon'>💬</div>

                            <h2>Bonjour,</h2>

                            <p>Un nouveau commentaire a été posté sur un article :</p>

                            <div class='comment-info'>
                                <h3>📝 Détails du commentaire :</h3>
                                <p><strong>Article :</strong> " . htmlspecialchars($data['articleTitle'] ?? '') . "</p>
                                <p><strong>Auteur du commentaire :</strong> " . htmlspecialchars($data['authorName'] ?? '') . "</p>
                                <p><strong>Date :</strong> {$currentDate}</p>
                                <div class='comment-text'>
                                    <strong>Commentaire :</strong><br>
                                    " . nl2br(htmlspecialchars($data['comment'] ?? '')) . "
                                </div>
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['app_url'] ?? '#') . "/admin/manage_comments.php' class='btn'>💬 Gérer les commentaires</a>
                            </div>

                            <p>Veuillez modérer ce commentaire si nécessaire.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'new_user_admin_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Nouvel utilisateur inscrit</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .notification-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .user-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>👤 Nouvel utilisateur inscrit</h1>
                            <p>Congo-Afrique - Notification administrative</p>
                        </div>

                        <div class='content'>
                            <div class='notification-icon'>👤</div>

                            <h2>Bonjour,</h2>

                            <p>Un nouvel utilisateur s'est inscrit sur la plateforme :</p>

                            <div class='user-info'>
                                <h3>📋 Informations de l'utilisateur :</h3>
                                <p><strong>Nom d'utilisateur :</strong> " . htmlspecialchars($data['username'] ?? '') . "</p>
                                <p><strong>Email :</strong> " . htmlspecialchars($data['email'] ?? '') . "</p>
                                <p><strong>Date d'inscription :</strong> {$currentDate}</p>
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['app_url'] ?? '#') . "/admin/manage_users.php' class='btn'>👥 Gérer les utilisateurs</a>
                            </div>

                            <p>Le nouvel utilisateur a été automatiquement activé.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'new_payment_admin_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Nouveau paiement reçu</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .notification-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .payment-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
                        .amount { font-size: 24px; font-weight: bold; color: #27ae60; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>💰 Nouveau paiement reçu</h1>
                            <p>Congo-Afrique - Notification administrative</p>
                        </div>

                        <div class='content'>
                            <div class='notification-icon'>💰</div>

                            <h2>Bonjour,</h2>

                            <p>Un nouveau paiement a été reçu :</p>

                            <div class='payment-info'>
                                <h3>💳 Détails du paiement :</h3>
                                <p><strong>Montant :</strong> <span class='amount'>" . htmlspecialchars($data['amount'] ?? '') . " USD</span></p>
                                <p><strong>Client :</strong> " . htmlspecialchars($data['customerName'] ?? '') . "</p>
                                <p><strong>Email du client :</strong> " . htmlspecialchars($data['customerEmail'] ?? '') . "</p>
                                <p><strong>Date :</strong> {$currentDate}</p>
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['app_url'] ?? '#') . "/admin/manage_payments.php' class='btn'>💰 Voir les détails</a>
                            </div>

                            <p>Le paiement a été traité avec succès.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'contact_form_reply':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Confirmation de réception</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .success-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .message { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>✅ Message reçu</h1>
                            <p>Congo-Afrique</p>
                        </div>

                        <div class='content'>
                            <div class='success-icon'>✅</div>

                            <h2>Cher visiteur,</h2>

                            <div class='message'>
                                <p>Nous avons bien reçu votre message. Notre équipe vous répondra dans les plus brefs délais.</p>
                                " . (!empty($data['message']) ? "<p><strong>Votre message :</strong></p><p>" . nl2br(htmlspecialchars($data['message'])) . "</p>" : "") . "
                            </div>

                            <p>Merci de votre intérêt pour Congo-Afrique.</p>

                            <p>Cordialement,<br>L'équipe Congo-Afrique</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'login_success_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Connexion réussie</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .success-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .login-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🔐 Connexion réussie</h1>
                            <p>Congo-Afrique - Notification de sécurité</p>
                        </div>

                        <div class='content'>
                            <div class='success-icon'>🔐</div>

                            <h2>Bonjour " . htmlspecialchars($data['username'] ?? '') . ",</h2>

                            <p>Une connexion à votre compte a été détectée avec succès.</p>

                            <div class='login-info'>
                                <h3>📋 Détails de la connexion :</h3>
                                <ul>
                                    <li><strong>Date et heure :</strong> {$currentDate}</li>
                                    <li><strong>Adresse IP :</strong> " . htmlspecialchars($data['ip'] ?? '') . "</li>
                                    <li><strong>Navigateur :</strong> " . htmlspecialchars($data['userAgent'] ?? '') . "</li>
                                </ul>
                            </div>

                            <p>Si vous n'êtes pas à l'origine de cette connexion, veuillez nous contacter immédiatement.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'editor_submission_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Nouvelle soumission d'article</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .notification-icon { font-size: 48px; color: #3498db; text-align: center; margin: 20px 0; }
                        .submission-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                        .article-title { color: #2c3e50; font-size: 24px; margin-bottom: 15px; }
                        .summary { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; font-style: italic; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>📝 Nouvelle soumission d'article</h1>
                            <p>Congo-Afrique - Notification éditoriale</p>
                        </div>

                        <div class='content'>
                            <div class='notification-icon'>📝</div>

                            <h2>Bonjour,</h2>

                            <p>Un nouvel article a été soumis sur la plateforme Congo-Afrique.</p>

                            <div class='submission-info'>
                                <h3 class='article-title'>" . htmlspecialchars($data['title'] ?? '') . "</h3>

                                <div class='summary'>
                                    <strong>Résumé :</strong><br>
                                    " . nl2br(htmlspecialchars($data['summary'] ?? '')) . "
                                </div>

                                <p><strong>Auteur :</strong> " . htmlspecialchars($data['author'] ?? 'Non spécifié') . "</p>
                                <p><strong>Email de l'auteur :</strong> " . htmlspecialchars($data['authorEmail'] ?? 'Non spécifié') . "</p>
                                <p><strong>Date de soumission :</strong> {$currentDate}</p>
                                " . (!empty($data['fileName']) ? "<p><strong>Fichier :</strong> " . htmlspecialchars($data['fileName']) . "</p>" : "") . "
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['reviewUrl'] ?? '#') . "' class='btn'>📖 Examiner l'article</a>
                                <a href='" . ($data['adminUrl'] ?? '#') . "' class='btn'>⚙️ Accéder à l'administration</a>
                            </div>

                            <p>Veuillez examiner cette soumission et prendre les mesures appropriées.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'newsletter_confirmation':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Confirmation d'abonnement newsletter</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .success-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .confirmation-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #3498db; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>📧 Confirmation d'abonnement</h1>
                            <p>Congo-Afrique - Newsletter</p>
                        </div>

                        <div class='content'>
                            <div class='success-icon'>📧</div>

                            <h2>Bonjour " . htmlspecialchars($data['name'] ?: 'cher(e) lecteur(trice)') . ",</h2>

                            <div class='confirmation-info'>
                                <h3>🎉 Merci de vous être abonné à notre newsletter !</h3>
                                <p>Pour finaliser votre abonnement à la newsletter de Congo-Afrique, veuillez confirmer votre adresse email en cliquant sur le bouton ci-dessous :</p>

                                <div style='text-align: center; margin: 30px 0;'>
                                    <a href='" . ($data['confirmationLink'] ?? '#') . "' class='btn'>✅ Confirmer mon abonnement</a>
                                </div>

                                <p><strong>Ce lien est valable pendant 7 jours.</strong></p>
                                <p>Si vous n'avez pas demandé cet abonnement, ignorez simplement cet email.</p>
                            </div>

                            <p>En vous abonnant à notre newsletter, vous recevrez régulièrement :</p>
                            <ul>
                                <li>Les derniers articles publiés</li>
                                <li>Les actualités de la recherche scientifique</li>
                                <li>Les événements et conférences</li>
                                <li>Les appels à contribution</li>
                            </ul>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'login_attempt_notification':
                // Définir le message selon le type de tentative
                switch ($data['attemptType'] ?? '') {
                    case 'email_not_found':
                        $message = "Une tentative de connexion a été effectuée avec une adresse email inexistante : " . htmlspecialchars($data['email'] ?? '');
                        break;
                    case 'wrong_password':
                        $message = "Une tentative de connexion a été effectuée avec un mot de passe incorrect pour l'email : " . htmlspecialchars($data['email'] ?? '');
                        break;
                    case 'failed':
                        $message = "Une tentative de connexion a échoué pour l'email : " . htmlspecialchars($data['email'] ?? '');
                        break;
                    default:
                        $message = "Une tentative de connexion a été détectée pour l'email : " . htmlspecialchars($data['email'] ?? '');
                }

                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Paiement confirmé</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #27ae60; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .success-icon { font-size: 48px; color: #27ae60; text-align: center; margin: 20px 0; }
                        .payment-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #27ae60; }
                        .amount { font-size: 24px; font-weight: bold; color: #27ae60; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>✅ Paiement confirmé</h1>
                            <p>Congo-Afrique - Transaction réussie</p>
                        </div>

                        <div class='content'>
                            <div class='success-icon'>✅</div>

                            <h2>Bonjour " . htmlspecialchars($data['username'] ?? '') . ",</h2>

                            <p>Votre paiement a été traité avec succès !</p>

                            <div class='payment-info'>
                                <h3>💳 Détails de votre paiement :</h3>
                                <p><strong>Montant :</strong> <span class='amount'>" . htmlspecialchars($data['amount'] ?? '') . " USD</span></p>
                                <p><strong>Description :</strong> " . htmlspecialchars($data['description'] ?? '') . "</p>
                                <p><strong>Référence :</strong> " . htmlspecialchars($data['reference'] ?? '') . "</p>
                                <p><strong>Date :</strong> {$currentDate}</p>
                                <p><strong>Statut :</strong> <span style='color: #27ae60; font-weight: bold;'>Confirmé</span></p>
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['downloadUrl'] ?? '#') . "' class='btn'>📥 Télécharger l'article</a>
                                <a href='" . ($data['dashboardUrl'] ?? '#') . "' class='btn'>📊 Mon tableau de bord</a>
                            </div>

                            <p>Vous pouvez maintenant accéder à votre contenu depuis votre espace membre.</p>
                            <p>Un reçu de paiement a été joint à cet email.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'login_attempt_notification':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Alerte de sécurité</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #e74c3c; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .warning-icon { font-size: 48px; color: #e74c3c; text-align: center; margin: 20px 0; }
                        .alert-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #e74c3c; }
                        .warning { color: #e74c3c; font-weight: bold; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>⚠️ Alerte de sécurité</h1>
                            <p>Congo-Afrique</p>
                        </div>

                        <div class='content'>
                            <div class='warning-icon'>⚠️</div>

                            <h2>Alerte de sécurité</h2>

                            <div class='alert-info'>
                                <p class='warning'>" . $message . "</p>
                                <p><strong>Détails de la tentative :</strong></p>
                                <ul>
                                    <li><strong>Date et heure :</strong> {$currentDate}</li>
                                    <li><strong>Adresse IP :</strong> " . htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '') . "</li>
                                    <li><strong>Navigateur :</strong> " . htmlspecialchars($_SERVER['HTTP_USER_AGENT'] ?? '') . "</li>
                                </ul>
                            </div>

                            <p>Si vous n'êtes pas à l'origine de cette tentative, veuillez nous contacter immédiatement.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'article_recommendations':
                $html = "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Découvrez les articles populaires</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .recommendation-icon { font-size: 48px; color: #3498db; text-align: center; margin: 20px 0; }
                        .article-card { background: white; border-radius: 12px; padding: 25px; margin: 20px 0; border-left: 4px solid #3498db; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                        .article-title { color: #2c3e50; font-size: 20px; font-weight: bold; margin-bottom: 15px; }
                        .marketing-phrase { background: #e8f4fd; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #3498db; font-style: italic; color: #2c3e50; }
                        .article-meta { color: #7f8c8d; font-size: 14px; margin: 10px 0; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; font-weight: bold; transition: background 0.3s ease; }
                        .btn:hover { background: #2980b9; }
                        .btn-primary { background: #27ae60; }
                        .btn-primary:hover { background: #229954; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; padding-top: 20px; border-top: 1px solid #dee2e6; }
                        .stats { background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107; }
                        .stats strong { color: #856404; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🌟 Articles Scientifiques Populaires</h1>
                            <p>Découvrez les contributions les plus appréciées de notre communauté</p>
                        </div>

                        <div class='content'>
                            <div class='recommendation-icon'>📚</div>

                            <h2>Bonjour " . htmlspecialchars($data['username'] ?? '') . ",</h2>

                            <p>Dans le cadre de notre engagement à promouvoir l'excellence scientifique, nous vous proposons de découvrir les articles les plus populaires de notre revue Congo-Afrique.</p>

                            <div class='stats'>
                                <p><strong>🤓 Ces recommandations sont basées sur :</strong></p>
                                <ul>
                                    <li>Le nombre de lectures et de téléchargements</li>
                                    <li>Les interactions de la communauté scientifique</li>
                                    <li>La pertinence et l'actualité des sujets traités</li>
                                </ul>
                            </div>

                            <h3>🔥 Articles les plus populaires cette semaine :</h3>
                ";

                foreach (($data['articles'] ?? []) as $article) {
                    $html .= "
                            <div class='article-card'>
                                <h3 class='article-title'>" . htmlspecialchars($article['title'] ?? '') . "</h3>

                                <div class='marketing-phrase'>
                                    \"" . htmlspecialchars($article['marketing_phrase'] ?? '') . "\"
                                </div>

                                <div class='article-meta'>
                                    <p><strong>📖 Vues :</strong> " . number_format($article['views'] ?? 0) . " |
                                    <strong>⬇️ Téléchargements :</strong> " . number_format($article['downloads'] ?? 0) . " |
                                    <strong>💬 Commentaires :</strong> " . number_format($article['comment_count'] ?? 0) . "</p>
                                    <p><strong>🏷️ Domaine :</strong> " . htmlspecialchars($article['category'] ?? 'Non spécifié') . " |
                                    <strong>📅 Publié le :</strong> " . date('d/m/Y', strtotime($article['citation_publication_date'] ?? $article['submitted_at'])) . "</p>
                                </div>

                                <div style='text-align: center; margin-top: 20px;'>
                                    <a href='" . ($data['app_url'] ?? '#') . "/article/" . ($article['id'] ?? '') . "' class='btn'>📖 Lire l'article complet</a>
                                    <a href='" . ($data['app_url'] ?? '#') . "/article/" . ($article['id'] ?? '') . "#download' class='btn btn-primary'>⬇️ Télécharger</a>
                                </div>
                            </div>
                    ";
                }

                $html .= "
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['app_url'] ?? '#') . "/numeros' class='btn'>📚 Explorer tous les numéros</a>
                                <a href='" . ($data['app_url'] ?? '#') . "/soumettre-article' class='btn btn-primary'>✍️ Soumettre votre article</a>
                            </div>

                            <p><strong>💡 Conseil de lecture :</strong> Ces articles représentent l'état de l'art de la recherche scientifique africaine. Ils offrent des perspectives uniques et des analyses approfondies sur des questions contemporaines.</p>

                            <p>Restez informé des dernières publications en consultant régulièrement notre plateforme !</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email de recommandation vous est envoyé automatiquement. Pour vous désabonner, contactez-nous.</p>
                        </div>
                    </div>
                </body>
                </html>";

                return $html;

            case 'payment_reminder':
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Rappel de paiement en attente</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #f39c12; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .reminder-icon { font-size: 48px; color: #f39c12; text-align: center; margin: 20px 0; }
                        .payment-info { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #f39c12; }
                        .amount { font-size: 24px; font-weight: bold; color: #e74c3c; }
                        .btn { display: inline-block; padding: 12px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; margin: 10px 5px; }
                        .btn:hover { background: #2980b9; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>💳 Rappel de paiement</h1>
                            <p>Revue Congo-Afrique</p>
                        </div>

                        <div class='content'>
                            <div class='reminder-icon'>💳</div>

                            <h2>Bonjour " . htmlspecialchars($data['username'] ?? '') . ",</h2>

                            <p>Nous avons détecté un paiement en attente sur votre compte.</p>

                            <div class='payment-info'>
                                <h3>📄 Détails du paiement :</h3>
                                <p><strong>Description :</strong> " . htmlspecialchars($data['description'] ?? '') . "</p>
                                <p><strong>Montant :</strong> <span class='amount'>" . htmlspecialchars($data['amount'] ?? '') . " " . htmlspecialchars($data['currency'] ?? 'USD') . "</span></p>
                                <p><strong>Date de création :</strong> " . htmlspecialchars($data['createdDate'] ?? '') . "</p>
                                <p><strong>Statut :</strong> <span style='color: #f39c12; font-weight: bold;'>En attente</span></p>
                            </div>

                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . ($data['paymentUrl'] ?? '#') . "' class='btn'>💳 Procéder au paiement</a>
                                <a href='" . ($data['contactUrl'] ?? '#') . "' class='btn'>📞 Nous contacter</a>
                            </div>

                            <p>Veuillez finaliser votre paiement pour accéder à votre contenu.</p>
                            <p style='color: #e74c3c; font-weight: bold;'>⚠️ Les paiements en attente peuvent être annulés après un certain délai.</p>
                        </div>

                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                            <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                        </div>
                    </div>
                </body>
                </html>";

            default:
                // Template par défaut
                return "
                <!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Notification Congo-Afrique</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
                        .footer { text-align: center; margin-top: 30px; color: #7f8c8d; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h3 style='font-size: 18px; font-weight: 600; margin: 0; color:rgb(255, 255, 255);'>Congo-Afrique</h3>
                        </div>
                        <div class='content'>
                            <p>" . ($data['message'] ?? 'Contenu de la notification') . "</p>
                        </div>
                        <div class='footer'>
                            <p>© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.</p>
                        </div>
                    </div>
                </body>
                </html>";

            case 'custom':
                // Pour le template custom, utiliser directement le contenu HTML fourni
                if (isset($data['content']) && !empty($data['content'])) {
                    // Log pour déboguer
                    error_log("📧 Template custom - Contenu reçu: " . substr($data['content'], 0, 200) . "...");
                    return $data['content'];
                }
                // Log d'erreur si pas de contenu
                error_log("⚠️ Template custom - Pas de contenu fourni dans \$data['content']");
                error_log("⚠️ Données reçues: " . print_r(array_keys($data), true));
                // Fallback si pas de contenu
                return "<!DOCTYPE html>
                <html lang='fr'>
                <head>
                    <meta charset='UTF-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                    <title>Notification</title>
                </head>
                <body>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px; font-family: Arial, sans-serif;'>
                        <p>" . ($data['message'] ?? 'Contenu de la notification') . "</p>
                    </div>
                </body>
                </html>";
        }
        
        // Si aucun template ne correspond, retourner un message par défaut
        return "<!DOCTYPE html>
        <html lang='fr'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Notification</title>
        </head>
        <body>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px; font-family: Arial, sans-serif;'>
                <p>" . ($data['message'] ?? 'Contenu de la notification') . "</p>
            </div>
        </body>
        </html>";
    }

    /**
     * Génère la version texte d'un email selon le template spécifié
     */
    private function getEmailText($templateName, $data = [])
    {
        $currentDate = date('d/m/Y à H:i');

        switch ($templateName) {
            case 'submission_confirmation':
                return $this->getSubmissionConfirmationText(
                    $data['authorName'] ?? '',
                    $data['articleTitle'] ?? '',
                    $data['submissionId'] ?? ''
                );

            case 'welcome_email':
                return "
BIENVENUE SUR CONGO-AFRIQUE

Bonjour " . ($data['username'] ?? '') . ",

Bienvenue dans notre communauté scientifique !

Merci de vous être inscrit sur Congo-Afrique, la revue mensuelle du Centre d'Études Pour l'Action Sociale (CEPAS).

Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter pour accéder à votre espace personnel.

Liens utiles :
- Connexion : " . ($data['app_url'] ?? 'https://congoafrique.cd') . "/membre/connexion
- Soumettre un article : " . ($data['app_url'] ?? 'https://congoafrique.cd') . "/soumettre-article

Besoin d'aide ? Contactez-nous à contact@congoafrique.cd

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'new_article_notification':
                return "
NOUVEL ARTICLE PUBLIÉ - CONGO-AFRIQUE

Bonjour " . ($data['username'] ?? '') . ",

Un nouvel article vient d'être publié sur notre revue scientifique !

Titre : " . ($data['articleTitle'] ?? '') . "
Auteur : " . ($data['authorName'] ?? '') . "
Publié le : {$currentDate}

" . (!empty($data['abstract']) ? "Résumé : " . ($data['abstract']) . "\n\n" : "") . "
Lire l'article : " . ($data['articleUrl'] ?? '#') . "

Restez informé des dernières publications en vous connectant régulièrement à votre compte.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'admin_login_notification':
                return "
ALERTE DE SÉCURITÉ - CONGO-AFRIQUE

Bonjour " . ($data['adminName'] ?? '') . ",

Une connexion à l'interface d'administration a été détectée.

Détails de la connexion :
- Administrateur connecté : " . ($data['loggedInAdmin'] ?? '') . "
- Date et heure : {$currentDate}
- Adresse IP : " . ($data['ip'] ?? '') . "
- Navigateur : " . ($data['userAgent'] ?? '') . "

Si vous n'êtes pas à l'origine de cette connexion, veuillez nous contacter immédiatement.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'new_article_admin_notification':
                return "
NOUVEL ARTICLE SOUMIS - CONGO-AFRIQUE

Bonjour,

Un nouvel article a été soumis sur la plateforme.

Détails de l'article :
- Titre : " . ($data['articleTitle'] ?? '') . "
- Auteur : " . ($data['authorName'] ?? '') . "
- Date de soumission : {$currentDate}
- ID de l'article : #" . ($data['articleId'] ?? '') . "

Examiner l'article : " . ($data['app_url'] ?? '#') . "/admin/review_article.php?id=" . ($data['articleId'] ?? '') . "
Gérer les articles : " . ($data['app_url'] ?? '#') . "/admin/manage_articles.php

Veuillez examiner cet article et prendre les mesures appropriées.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'new_comment_admin_notification':
                return "
NOUVEAU COMMENTAIRE - CONGO-AFRIQUE

Bonjour,

Un nouveau commentaire a été posté sur un article.

Détails du commentaire :
- Article : " . ($data['articleTitle'] ?? '') . "
- Auteur du commentaire : " . ($data['authorName'] ?? '') . "
- Date : {$currentDate}
- Commentaire : " . ($data['comment'] ?? '') . "

Gérer les commentaires : " . ($data['app_url'] ?? '#') . "/admin/manage_comments.php

Veuillez modérer ce commentaire si nécessaire.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'new_user_admin_notification':
                return "
NOUVEL UTILISATEUR INSCRIT - CONGO-AFRIQUE

Bonjour,

Un nouvel utilisateur s'est inscrit sur la plateforme.

Informations de l'utilisateur :
- Nom d'utilisateur : " . ($data['username'] ?? '') . "
- Email : " . ($data['email'] ?? '') . "
- Date d'inscription : {$currentDate}

Gérer les utilisateurs : " . ($data['app_url'] ?? '#') . "/admin/manage_users.php

Le nouvel utilisateur a été automatiquement activé.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'new_payment_admin_notification':
                return "
NOUVEAU PAIEMENT REÇU - CONGO-AFRIQUE

Bonjour,

Un nouveau paiement a été reçu.

Détails du paiement :
- Montant : " . ($data['amount'] ?? '') . " USD
- Client : " . ($data['customerName'] ?? '') . "
- Email du client : " . ($data['customerEmail'] ?? '') . "
- Date : {$currentDate}

Voir les détails : " . ($data['app_url'] ?? '#') . "/admin/manage_payments.php

Le paiement a été traité avec succès.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'editor_submission_notification':
                return "
NOUVELLE SOUMISSION D'ARTICLE - CONGO-AFRIQUE

Bonjour,

Un nouvel article a été soumis sur la plateforme Congo-Afrique.

Détails de la soumission :
- Titre : " . ($data['title'] ?? '') . "
- Résumé : " . ($data['summary'] ?? '') . "
- Auteur : " . ($data['author'] ?? 'Non spécifié') . "
- Email de l'auteur : " . ($data['authorEmail'] ?? 'Non spécifié') . "
- Date de soumission : {$currentDate}
" . (!empty($data['fileName']) ? "- Fichier : " . ($data['fileName']) . "\n" : "") . "
Examiner l'article : " . ($data['reviewUrl'] ?? '#') . "
Accéder à l'administration : " . ($data['adminUrl'] ?? '#') . "

Veuillez examiner cette soumission et prendre les mesures appropriées.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'payment_success_notification':
                return "
PAIEMENT CONFIRMÉ - CONGO-AFRIQUE

Bonjour " . ($data['username'] ?? '') . ",

Votre paiement a été traité avec succès !

Détails de votre paiement :
- Montant : " . ($data['amount'] ?? '') . " USD
- Description : " . ($data['description'] ?? '') . "
- Référence : " . ($data['reference'] ?? '') . "
- Date : {$currentDate}
- Statut : Confirmé

Télécharger l'article : " . ($data['downloadUrl'] ?? '#') . "
Mon tableau de bord : " . ($data['dashboardUrl'] ?? '#') . "

Vous pouvez maintenant accéder à votre contenu depuis votre espace membre.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'newsletter_confirmation':
                return "
CONFIRMATION D'ABONNEMENT NEWSLETTER - CONGO-AFRIQUE

Bonjour " . ($data['name'] ?: 'cher(e) lecteur(trice)') . ",

Merci de vous être abonné à la newsletter de Congo-Afrique !

Pour finaliser votre abonnement, veuillez confirmer votre adresse email en cliquant sur le lien suivant :

" . ($data['confirmationLink'] ?? '#') . "

Ce lien est valable pendant 7 jours.

Si vous n'avez pas demandé cet abonnement, ignorez simplement cet email.

En vous abonnant à notre newsletter, vous recevrez régulièrement :
- Les derniers articles publiés
- Les actualités de la recherche scientifique
- Les événements et conférences
- Les appels à contribution

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'article_recommendations':
                $text = "
ARTICLES SCIENTIFIQUES POPULAIRES - CONGO-AFRIQUE

Bonjour " . ($data['username'] ?? '') . ",

Dans le cadre de notre engagement à promouvoir l'excellence scientifique, nous vous proposons de découvrir les articles les plus populaires de notre revue Congo-Afrique.

Ces recommandations sont basées sur :
- Le nombre de lectures et de téléchargements
- Les interactions de la communauté scientifique
- La pertinence et l'actualité des sujets traités

=== ARTICLES LES PLUS POPULAIRES CETTE SEMAINE ===

";

                foreach (($data['articles'] ?? []) as $i => $article) {
                    $text .= "
" . ($i + 1) . ". " . ($article['title'] ?? '') . "

" . ($article['marketing_phrase'] ?? '') . "

📖 Vues : " . number_format($article['views'] ?? 0) . "
⬇️ Téléchargements : " . number_format($article['downloads'] ?? 0) . "
💬 Commentaires : " . number_format($article['comment_count'] ?? 0) . "
🏷️ Domaine : " . ($article['category'] ?? 'Non spécifié') . "
📅 Publié le : " . date('d/m/Y', strtotime($article['citation_publication_date'] ?? $article['submitted_at'])) . "

Lire l'article : " . ($data['app_url'] ?? '#') . "/article/" . ($article['id'] ?? '') . "

---
";
                }

                $text .= "

💡 Conseil de lecture : Ces articles représentent l'état de l'art de la recherche scientifique africaine. Ils offrent des perspectives uniques et des analyses approfondies sur des questions contemporaines.

Explorer tous les numéros : " . ($data['app_url'] ?? '#') . "/numeros
Soumettre votre article : " . ($data['app_url'] ?? '#') . "/soumettre-article

Restez informé des dernières publications en consultant régulièrement notre plateforme !

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.
Cet email de recommandation vous est envoyé automatiquement. Pour vous désabonner, contactez-nous.
";

                return $text;

            case 'contact_form_reply':
                return "
MESSAGE REÇU - CONGO-AFRIQUE

Cher visiteur,

Nous avons bien reçu votre message. Notre équipe vous répondra dans les plus brefs délais.

" . (!empty($data['message']) ? "Votre message :\n" . ($data['message']) : "") . "

Merci de votre intérêt pour Congo-Afrique.

Cordialement,
L'équipe Congo-Afrique

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'login_success_notification':
                return "
CONNEXION RÉUSSIE - CONGO-AFRIQUE

Bonjour " . ($data['username'] ?? '') . ",

Une connexion à votre compte a été détectée avec succès.

Détails de la connexion :
- Date et heure : {$currentDate}
- Adresse IP : " . ($data['ip'] ?? '') . "
- Navigateur : " . ($data['userAgent'] ?? '') . "

Si vous n'êtes pas à l'origine de cette connexion, veuillez nous contacter immédiatement.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'login_attempt_notification':
                // Définir le message selon le type de tentative
                switch ($data['attemptType'] ?? '') {
                    case 'email_not_found':
                        $message = "Une tentative de connexion a été effectuée avec une adresse email inexistante : " . ($data['email'] ?? '');
                        break;
                    case 'wrong_password':
                        $message = "Une tentative de connexion a été effectuée avec un mot de passe incorrect pour l'email : " . ($data['email'] ?? '');
                        break;
                    case 'failed':
                        $message = "Une tentative de connexion a échoué pour l'email : " . ($data['email'] ?? '');
                        break;
                    default:
                        $message = "Une tentative de connexion a été détectée pour l'email : " . ($data['email'] ?? '');
                }

                return "
ALERTE DE SÉCURITÉ - CONGO-AFRIQUE

Alerte de sécurité

" . $message . "

Détails de la tentative :
- Date et heure : {$currentDate}
- Adresse IP : " . ($_SERVER['REMOTE_ADDR'] ?? '') . "
- Navigateur : " . ($_SERVER['HTTP_USER_AGENT'] ?? '') . "

Si vous n'êtes pas à l'origine de cette tentative, veuillez nous contacter immédiatement.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'payment_reminder':
                return "
RAPPEL DE PAIEMENT - CONGO-AFRIQUE

Bonjour " . ($data['username'] ?? '') . ",

Nous avons détecté un paiement en attente sur votre compte.

Détails du paiement :
- Description : " . ($data['description'] ?? '') . "
- Montant : " . ($data['amount'] ?? '') . " " . ($data['currency'] ?? 'USD') . "
- Date de création : " . ($data['createdDate'] ?? '') . "
- Statut : En attente

Procéder au paiement : " . ($data['paymentUrl'] ?? '#') . "
Nous contacter : " . ($data['contactUrl'] ?? '#') . "

Veuillez finaliser votre paiement pour accéder à votre contenu.

© " . date('Y') . " Revue Congo-Afrique. Tous droits réservés.";

            case 'custom':
                // Pour le template custom, extraire le texte du HTML
                if (isset($data['content']) && !empty($data['content'])) {
                    // Retirer les balises HTML et nettoyer
                    $text = strip_tags($data['content']);
                    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
                    // Nettoyer les espaces multiples
                    $text = preg_replace('/\s+/', ' ', $text);
                    $text = trim($text);
                    return $text;
                }
                return $data['message'] ?? 'Contenu de la notification';
                
            default:
                return $data['textMessage'] ?? 'Contenu de la notification - Congo-Afrique';
        }
    }

    /**
     * Test SMTP détaillé (admin / diagnostic prod).
     *
     * @return array<string, mixed>
     */
    public function testSmtpDiagnostics(): array
    {
        $smtpFile = realpath(__DIR__ . '/../config/smtp.php') ?: (__DIR__ . '/../config/smtp.php');
        $localFile = __DIR__ . '/../config/smtp.local.php';
        $pwd = (string) ($this->config['smtp_password'] ?? '');

        $report = [
            'mailer_build' => self::SMTP_BUILD,
            'mailer_file' => realpath(__FILE__) ?: __FILE__,
            'smtp_config_file' => $smtpFile,
            'smtp_local_exists' => is_file($localFile),
            'env_smtp_password_set' => (getenv('SMTP_PASSWORD') !== false && trim((string) getenv('SMTP_PASSWORD')) !== ''),
            'username' => (string) ($this->config['smtp_username'] ?? ''),
            'from_email' => (string) ($this->config['from_email'] ?? ''),
            'password_configured' => $pwd !== '',
            'password_length' => strlen($pwd),
            'attempts' => [],
            'success' => false,
            'working_profile' => null,
            'last_error' => '',
        ];

        foreach ($this->getSmtpConnectionProfiles() as $profile) {
            $entry = [
                'host' => $profile['host'],
                'port' => $profile['port'],
                'encryption' => $profile['encryption'],
                'ok' => false,
                'error' => '',
            ];
            try {
                $this->mailer->smtpClose();
                $this->applySmtpConnectionProfile($profile);
                $this->mailer->smtpConnect();
                $this->mailer->smtpClose();
                $entry['ok'] = true;
                $report['attempts'][] = $entry;
                $report['success'] = true;
                $report['working_profile'] = $profile;
                error_log("✅ Test SMTP OK via {$profile['host']}:{$profile['port']} ({$profile['encryption']})");
                return $report;
            } catch (Exception $e) {
                $entry['error'] = $e->getMessage();
                $report['attempts'][] = $entry;
                $report['last_error'] = $e->getMessage();
                error_log("Test SMTP échec {$profile['host']}:{$profile['port']}: {$entry['error']}");
            }
        }

        return $report;
    }

    /**
     * Vérifier la configuration des emails
     */
    public function testConnection()
    {
        return $this->testSmtpDiagnostics()['success'];
    }
} 
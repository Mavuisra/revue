<?php
require_once __DIR__ . '/../src/Mailer.php';

class EmailNotifications {
    private $mailer;
    private static $instance = null;

    /**
     * Constructeur - initialise le mailer unifié
     */
    public function __construct() {
        $this->mailer = new \App\Mailer();
    }

    /**
     * Obtenir une instance singleton de la classe
     *
     * @return EmailNotifications
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Obtenir l'instance du mailer
     *
     * @return \App\Mailer
     */
    public function getMailer() {
        return $this->mailer;
    }

    /**
     * Envoie un email de bienvenue aux nouveaux utilisateurs
     *
     * @param string $email Adresse email de l'utilisateur
     * @param string $username Nom d'utilisateur
     * @return bool Succès ou échec de l'envoi
     */
    public function sendWelcomeEmail($email, $username) {
        $templateData = [
            'username' => $username,
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        return $this->mailer->sendEmail(
            $email,
            'Bienvenue sur Congo-Afrique',
            'welcome_email',
            $templateData,
            $username
        );
    }

    /**
     * Envoie un email générique (maintenant utilise le système unifié)
     *
     * @param string $to Adresse email du destinataire
     * @param string $subject Sujet de l'email
     * @param string $message Contenu HTML de l'email
     * @param array $attachments Tableau de pièces jointes (chemins ou tableaux path/name pour Mailer)
     * @param string $recipientName Nom affiché côté client mail (optionnel)
     * @return bool Succès ou échec de l'envoi
     */
    public function sendAutoReply($to, $subject, $message, $attachments = [], $recipientName = '') {
        // Pour les emails génériques/newsletters, on utilise le template 'custom' qui accepte du HTML complet
        $templateData = [
            'content' => $message,  // 'custom' template attend 'content' pas 'message'
            'message' => $message   // Garder pour compatibilité avec fallback
        ];

        $attach = is_array($attachments) ? $attachments : [];

        return $this->mailer->sendEmail($to, $subject, 'custom', $templateData, $recipientName, $attach);
    }

    public function notifyNewArticle($article) {
        $templateData = [
            'articleTitle' => $article['title'] ?? '',
            'authorName' => $article['author'] ?? '',
            'articleId' => $article['id'] ?? '',
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        $email_redaction = getenv('EMAIL_REDACTION') ?: 'contact@congoafrique.cd';

        return $this->mailer->sendEmail(
            $email_redaction,
            'Nouvel article soumis - Congo-Afrique',
            'new_article_admin_notification',
            $templateData
        );
    }

    public function notifyNewComment($comment) {
        $templateData = [
            'articleTitle' => $comment['article_title'] ?? '',
            'authorName' => $comment['author'] ?? '',
            'comment' => $comment['content'] ?? '',
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        $email_redaction = getenv('EMAIL_REDACTION') ?: 'contact@congoafrique.cd';

        return $this->mailer->sendEmail(
            $email_redaction,
            'Nouveau commentaire - Congo-Afrique',
            'new_comment_admin_notification',
            $templateData
        );
    }

    public function notifyNewUser($user) {
        $templateData = [
            'username' => $user['username'] ?? '',
            'email' => $user['email'] ?? '',
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        $email_admin = getenv('EMAIL_ADMIN') ?: 'contact@congoafrique.cd';

        return $this->mailer->sendEmail(
            $email_admin,
            'Nouvel utilisateur inscrit - Congo-Afrique',
            'new_user_admin_notification',
            $templateData
        );
    }

    public function notifyPayment($payment) {
        $templateData = [
            'amount' => $payment['amount'] ?? '',
            'customerName' => $payment['customer_name'] ?? '',
            'customerEmail' => $payment['customer_email'] ?? '',
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        $email_billing = getenv('EMAIL_BILLING') ?: 'contact@congoafrique.cd';

        return $this->mailer->sendEmail(
            $email_billing,
            'Nouveau paiement reçu - Congo-Afrique',
            'new_payment_admin_notification',
            $templateData
        );
    }

    public function sendContactFormReply($to, $message) {
        return $this->mailer->sendEmail(
            $to,
            'Confirmation de réception - Congo-Afrique',
            'contact_form_reply',
            ['message' => $message]
        );
    }

    public function sendLoginSuccessNotification($email, $username, $ip, $userAgent) {
        $templateData = [
            'username' => $username,
            'ip' => $ip,
            'userAgent' => $userAgent,
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        return $this->mailer->sendEmail(
            $email,
            'Connexion réussie - Congo-Afrique',
            'login_success_notification',
            $templateData,
            $username
        );
    }

    public function sendAdminLoginNotification($to, $adminName, $loggedInAdmin, $ip, $userAgent) {
        $templateData = [
            'adminName' => $adminName,
            'loggedInAdmin' => $loggedInAdmin,
            'ip' => $ip,
            'userAgent' => $userAgent,
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        return $this->mailer->sendEmail(
            $to,
            'Connexion administrateur détectée - Congo-Afrique',
            'admin_login_notification',
            $templateData,
            $adminName
        );
    }

    public function sendLoginAttemptNotification($email, $attemptType) {
        $templateData = [
            'email' => $email,
            'attemptType' => $attemptType,
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        $email_admin = getenv('EMAIL_ADMIN') ?: 'contact@congoafrique.cd';

        return $this->mailer->sendEmail(
            $email_admin,
            'Tentative de connexion - Congo-Afrique',
            'login_attempt_notification',
            $templateData
        );
    }

    public function notifySubscribersNewArticle($article) {
        global $pdo;

        // Récupérer tous les utilisateurs actifs
        $stmt = $pdo->prepare("
            SELECT email, username
            FROM users
            WHERE status = 'active'
        ");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $siteName = defined('SITE_NAME') ? SITE_NAME : 'Congo-Afrique';

        foreach ($users as $user) {
            $templateData = [
                'username' => $user['username'],
                'articleTitle' => $article['title'] ?? '',
                'authorName' => $article['author'] ?? '',
                'abstract' => $article['abstract'] ?? '',
                'articleUrl' => (getenv('APP_URL') ?: 'https://congoafrique.cd') . "/article.php?id=" . ($article['id'] ?? ''),
                'siteName' => $siteName,
                'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
            ];

            $this->mailer->sendEmail(
                $user['email'],
                "Nouvel article publié - " . $siteName,
                'new_article_notification',
                $templateData,
                $user['username']
            );
        }

        return true;
    }
}
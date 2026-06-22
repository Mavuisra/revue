<?php
/**
 * Configuration des emails
 * 
 * Ce fichier contient les paramètres de configuration pour l'envoi d'emails
 * via SMTP (Gmail, Outlook, etc.)
 */

// Configuration SMTP par défaut (Gmail)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls');

// Configuration de l'expéditeur
define('FROM_EMAIL', 'info@congoafrique.cd');
define('FROM_NAME', 'Congo-Afrique Revue');

// Configuration des emails de contact
define('CONTACT_EMAIL', 'contact@congoafrique.cd');
define('SUPPORT_EMAIL', 'support@congoafrique.cd');

// Configuration des emails des rédacteurs (optionnel)
define('EDITOR_EMAILS', [
    'redacteur1@congoafrique.cd',
    'redacteur2@congoafrique.cd'
]);

// Mode debug des emails (désactiver en production)
define('MAIL_DEBUG', false);

// Configuration des templates d'emails
define('EMAIL_TEMPLATES', [
    'submission_confirmation' => [
        'subject' => 'Confirmation de soumission - Article soumis avec succès',
        'from_name' => 'Congo-Afrique Revue'
    ],
    'status_update' => [
        'subject' => 'Mise à jour du statut de votre article',
        'from_name' => 'Congo-Afrique Revue'
    ],
    'revision_request' => [
        'subject' => 'Demande de révision - Votre article',
        'from_name' => 'Congo-Afrique Revue'
    ]
]);

// Configuration des délais d'envoi (en secondes)
define('EMAIL_DELAYS', [
    'submission_confirmation' => 0,      // Immédiat
    'status_update' => 0,                // Immédiat
    'revision_request' => 0              // Immédiat
]);

// Configuration des tentatives d'envoi
define('EMAIL_MAX_ATTEMPTS', 3);
define('EMAIL_RETRY_DELAY', 300); // 5 minutes

// Configuration des logs
define('EMAIL_LOG_ENABLED', true);
define('EMAIL_LOG_FILE', __DIR__ . '/../logs/email.log');

// Configuration de sécurité
define('EMAIL_ALLOWED_DOMAINS', [
    'congoafrique.cd',
    'gmail.com',
    'yahoo.com',
    'hotmail.com',
    'outlook.com'
]);

// Configuration des pièces jointes
define('EMAIL_MAX_ATTACHMENT_SIZE', 10 * 1024 * 1024); // 10 MB
define('EMAIL_ALLOWED_ATTACHMENT_TYPES', [
    'pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png'
]);

// Configuration des notifications
define('EMAIL_NOTIFICATIONS', [
    'submission_confirmation' => true,
    'status_update' => true,
    'revision_request' => true,
    'publication_notification' => true,
    'editor_notification' => false // Désactivé par défaut
]); 
<?php
// Configuration des emails du système
define('EMAIL_ADMIN', 'admin@congoafrique.cd');
define('EMAIL_CONTACT', 'contact@congoafrique.cd');
define('EMAIL_INFO', 'info@congoafrique.cd');
define('EMAIL_SUPPORT', 'support@congoafrique.cd');
define('EMAIL_REDACTION', 'redaction@congoafrique.cd');
define('EMAIL_EDITEUR', 'editeur@congoafrique.cd');
define('EMAIL_BILLING', 'billing@congoafrique.cd');
define('EMAIL_ABONNEMENT', 'abonnement@congoafrique.cd');
define('EMAIL_PUBLICITE', 'publicite@congoafrique.cd');
define('EMAIL_PARTENARIAT', 'partenariat@congoafrique.cd');

// Noms associés aux emails
define('ADMIN_NAME', 'Administrateur Congo-Afrique');
define('CONTACT_NAME', 'Service Contact Congo-Afrique');
define('INFO_NAME', 'Service Information Congo-Afrique');
define('SUPPORT_NAME', 'Support Technique Congo-Afrique');
define('REDACTION_NAME', 'Rédaction Congo-Afrique');
define('EDITEUR_NAME', 'Éditeur Congo-Afrique');
define('BILLING_NAME', 'Service Facturation Congo-Afrique');
define('ABONNEMENT_NAME', 'Service Abonnement Congo-Afrique');
define('PUBLICITE_NAME', 'Service Publicité Congo-Afrique');
define('PARTENARIAT_NAME', 'Service Partenariat Congo-Afrique');

// Configuration des réponses automatiques
define('AUTO_REPLY_SUBJECT', 'Confirmation de réception - Congo-Afrique');
define('AUTO_REPLY_MESSAGE', 'Nous avons bien reçu votre message. Notre équipe vous répondra dans les plus brefs délais.');

// Configuration des notifications
define('NOTIFICATION_NEW_ARTICLE', EMAIL_REDACTION);
define('NOTIFICATION_NEW_COMMENT', EMAIL_REDACTION);
define('NOTIFICATION_NEW_USER', EMAIL_ADMIN);
define('NOTIFICATION_PAYMENT', EMAIL_BILLING); 
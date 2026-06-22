# 📧 Système d'Emails - Congo-Afrique Revue

Ce document explique comment configurer et utiliser le système d'emails automatiques pour la soumission d'articles.

## 🚀 Fonctionnalités

- ✅ **Email de confirmation** automatique lors de la soumission d'un article
- ✅ **Templates HTML** professionnels et responsifs
- ✅ **Version texte** pour compatibilité maximale
- ✅ **Gestion d'erreurs** robuste
- ✅ **Logs détaillés** pour le débogage
- ✅ **Configuration flexible** via variables d'environnement

## 📋 Prérequis

- PHP 7.4 ou supérieur
- PHPMailer 6.9+ (déjà installé via Composer)
- Serveur SMTP (Gmail, Outlook, etc.)
- Composer installé

## ⚙️ Configuration

### 1. Créer le fichier de configuration

```bash
# Copier le fichier d'exemple
cp env.example .env

# Éditer le fichier .env
nano .env
```

### 2. Configuration SMTP Gmail (Recommandé)

```env
# Configuration SMTP Gmail
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=votre_email@gmail.com
SMTP_PASSWORD=votre_mot_de_passe_d_application

# Configuration de l'expéditeur
FROM_EMAIL=noreply@congoafrique.cd
FROM_NAME=Congo-Afrique Revue

# Mode debug (désactiver en production)
MAIL_DEBUG=false
```

### 3. Configuration Gmail - Étapes détaillées

#### Étape 1 : Activer l'authentification à 2 facteurs
1. Allez sur [myaccount.google.com](https://myaccount.google.com)
2. Sécurité → Authentification à 2 facteurs → Activer
3. Choisissez votre méthode (SMS, app, etc.)

#### Étape 2 : Générer un mot de passe d'application
1. Sécurité → Mots de passe d'application
2. Sélectionnez "Mail" ou "Autre (nom personnalisé)"
3. Copiez le mot de passe généré (16 caractères)
4. Utilisez ce mot de passe dans `SMTP_PASSWORD`

#### Étape 3 : Autoriser l'accès moins sécurisé (Alternative)
⚠️ **Moins sécurisé** - Utilisez uniquement pour les tests
1. Sécurité → Connexion à Google → Accès moins sécurisé
2. Activez l'accès pour votre application

### 4. Configuration SMTP Outlook

```env
SMTP_HOST=smtp-mail.outlook.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=votre_email@outlook.com
SMTP_PASSWORD=votre_mot_de_passe
```

### 5. Configuration SMTP personnalisé

```env
SMTP_HOST=votre_serveur_smtp.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=votre_utilisateur
SMTP_PASSWORD=votre_mot_de_passe
```

## 🧪 Test de la configuration

### 1. Test rapide

```bash
php test_mail.php
```

### 2. Test d'envoi d'email

Ajoutez dans votre fichier `.env` :

```env
TEST_EMAIL=votre_email_de_test@example.com
```

Puis relancez le test :

```bash
php test_mail.php
```

### 3. Vérification des logs

```bash
# Vérifier les logs PHP
tail -f /var/log/php_errors.log

# Vérifier les logs de l'application
tail -f logs/email.log
```

## 📧 Utilisation

### 1. Email automatique lors de la soumission

L'email est envoyé automatiquement quand un membre soumet un article. Aucune action supplémentaire n'est requise.

### 2. Envoi manuel d'email

```php
<?php
require_once 'src/Mailer.php';

$mailer = new \App\Mailer();

$emailSent = $mailer->sendSubmissionConfirmation(
    'auteur@example.com',
    'Nom de l\'auteur',
    'Titre de l\'article',
    'ID-12345'
);

if ($emailSent) {
    echo "Email envoyé avec succès !";
} else {
    echo "Échec de l'envoi de l'email";
}
?>
```

## 🔧 Personnalisation

### 1. Modifier les templates d'emails

Éditez les méthodes dans `src/Mailer.php` :
- `getSubmissionConfirmationTemplate()` - Template HTML
- `getSubmissionConfirmationText()` - Version texte

### 2. Ajouter de nouveaux types d'emails

```php
public function sendStatusUpdate($email, $authorName, $articleTitle, $newStatus) {
    // Votre logique d'envoi
}
```

### 3. Modifier la configuration

Éditez `config/mail.php` pour ajouter de nouveaux paramètres.

## 🚨 Dépannage

### Erreur : "SMTP connect() failed"

**Causes possibles :**
- Mauvais nom d'utilisateur/mot de passe
- Authentification à 2 facteurs non configurée (Gmail)
- Port ou chiffrement incorrect
- Pare-feu bloquant la connexion

**Solutions :**
1. Vérifiez vos identifiants SMTP
2. Utilisez un mot de passe d'application (Gmail)
3. Testez avec `MAIL_DEBUG=true`
4. Vérifiez les logs d'erreur

### Erreur : "Authentication failed"

**Solutions :**
1. Vérifiez que l'authentification à 2 facteurs est activée
2. Générez un nouveau mot de passe d'application
3. Vérifiez que l'email n'est pas bloqué par Google

### Erreur : "Connection timeout"

**Solutions :**
1. Vérifiez votre connexion internet
2. Testez avec un autre serveur SMTP
3. Vérifiez les paramètres de pare-feu

## 📊 Monitoring

### 1. Logs d'emails

```bash
# Vérifier les emails envoyés
grep "Email de confirmation envoyé" logs/email.log

# Vérifier les échecs
grep "Échec de l'envoi" logs/email.log
```

### 2. Statistiques

Le système enregistre automatiquement :
- ✅ Emails envoyés avec succès
- ❌ Échecs d'envoi
- ⚠️ Erreurs de configuration
- 📊 Temps de traitement

## 🔒 Sécurité

### 1. Bonnes pratiques

- ✅ Utilisez des mots de passe d'application (Gmail)
- ✅ Limitez l'accès SMTP aux IPs nécessaires
- ✅ Désactivez le mode debug en production
- ✅ Utilisez TLS/SSL pour le chiffrement

### 2. Variables sensibles

Ne committez JAMAIS le fichier `.env` dans Git :

```bash
# Ajouter à .gitignore
.env
*.env
```

## 📚 Ressources

- [Documentation PHPMailer](https://github.com/PHPMailer/PHPMailer)
- [Configuration Gmail SMTP](https://support.google.com/mail/answer/7126229)
- [Configuration Outlook SMTP](https://support.microsoft.com/en-us/office/pop-imap-and-smtp-settings-8361e398-8af4-4e97-b147-6c6c4ac95353)

## 🆘 Support

En cas de problème :

1. Vérifiez les logs d'erreur
2. Testez avec `test_mail.php`
3. Vérifiez la configuration SMTP
4. Consultez la documentation PHPMailer

---

**Note :** Ce système est conçu pour être simple et robuste. Il gère automatiquement les erreurs et ne bloque jamais le processus de soumission d'articles.



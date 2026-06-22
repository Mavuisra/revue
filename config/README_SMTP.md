# Configuration SMTP pour Congo-Afrique

## 🔧 Configuration requise

Pour que l'envoi d'emails fonctionne, vous devez configurer le mot de passe SMTP.

### Étape 1 : Ouvrez le fichier de configuration

Ouvrez le fichier : `config/smtp.php`

### Étape 2 : Remplacez le mot de passe

Trouvez cette ligne :
```php
'smtp_password' => 'VOTRE_MOT_DE_PASSE_ICI',
```

Remplacez `VOTRE_MOT_DE_PASSE_ICI` par le **vrai mot de passe** du compte `contact@congoafrique.cd`

### Étape 3 : Sauvegardez

Sauvegardez le fichier et testez l'envoi.

## 📧 Paramètres SMTP actuels

| Paramètre | Valeur |
|-----------|--------|
| **Serveur SMTP** | mail.congoafrique.cd |
| **Port** | 465 (SSL) |
| **Nom d'utilisateur** | contact@congoafrique.cd |
| **Mot de passe** | ⚠️ À configurer dans `config/smtp.php` |
| **Encryption** | SSL |
| **Email FROM** | contact@congoafrique.cd |
| **Reply-To** | contact@congoafrique.cd |

## ✅ Test de la configuration

1. Connectez-vous à l'admin : `/admin/newsletter.php`
2. Cliquez sur le bouton **"Tester SMTP"** en haut de la page
3. Si le test réussit ✅ → La configuration est correcte
4. Si le test échoue ❌ → Vérifiez le mot de passe

## 🔍 Diagnostic des problèmes

### Le bouton "Voir les logs" ne montre rien

→ Envoyez d'abord une campagne pour générer des logs

### Erreur "Authentication failed"

→ Le mot de passe dans `config/smtp.php` est incorrect

### Erreur "Connection refused"

→ Le serveur `mail.congoafrique.cd` n'est pas accessible depuis votre réseau

### L'email part mais n'arrive pas

→ Vérifiez les dossiers SPAM du destinataire

## 🔒 Sécurité

⚠️ **IMPORTANT** : Ne partagez jamais le fichier `config/smtp.php` publiquement car il contient le mot de passe du compte email.

Le fichier `config/smtp.php` est déjà dans `.gitignore` pour éviter qu'il soit versionné.

# 🛒 Système de Paniers Abandonnés - Congo-Afrique

## 🎯 Vue d'ensemble

Le système de paniers abandonnés automatise l'envoi d'e-mails marketing ciblés aux utilisateurs qui ont initié un achat mais ne l'ont pas finalisé. Le système envoie deux e-mails :

1. **E-mail immédiat** : Envoyé le même jour, 2 heures après l'abandon du panier
2. **E-mail de suivi** : Envoyé 3 jours après le premier e-mail avec une offre spéciale

## 🚀 Fonctionnalités

### ✨ Fonctionnalités principales
- **Tracking automatique** des interactions utilisateur
- **E-mails marketing persuasifs** avec design professionnel
- **Planification automatique** via tâches cron
- **Tableau de bord d'administration** complet
- **Statistiques en temps réel** et taux de conversion
- **Gestion des campagnes** et historique des envois

### 📧 Templates d'e-mails
- **Design responsive** adapté mobile et desktop
- **Langage marketing persuasif** et personnalisé
- **Offres spéciales** dans l'e-mail de suivi (15% de réduction)
- **Call-to-action** clairs et incitatifs
- **Version texte** pour compatibilité maximale

## 📋 Installation

### 1. Créer les tables de base de données

Exécutez le script de création :
```
https://votre-site.com/admin/create_abandoned_cart_system.php
```

### 2. Configurer la tâche cron

Ajoutez cette ligne à votre crontab :
```bash
# Exécuter toutes les heures
0 * * * * /usr/bin/php /path/to/admin/abandoned_cart_cron.php
```

### 3. Intégrer le tracking

Ajoutez dans vos pages de processus d'achat :
```php
require_once 'includes/cart_tracking_integration.php';
echo getCartTrackingJavaScript();
```

## 🗄️ Structure de la base de données

### Table `abandoned_carts`
```sql
- id (INT, PRIMARY KEY)
- user_id (INT, NOT NULL)
- article_id (INT, NOT NULL)
- article_title (VARCHAR(500))
- article_price (DECIMAL(10,2))
- cart_created_at (TIMESTAMP)
- last_activity_at (TIMESTAMP)
- email_sent_1 (BOOLEAN)
- email_sent_1_at (TIMESTAMP)
- email_sent_3 (BOOLEAN)
- email_sent_3_at (TIMESTAMP)
- status (ENUM: 'active', 'completed', 'expired')
- user_email (VARCHAR(255))
- user_name (VARCHAR(255))
```

### Table `email_campaigns`
```sql
- id (INT, PRIMARY KEY)
- campaign_type (ENUM: 'abandoned_cart_1', 'abandoned_cart_3')
- abandoned_cart_id (INT, FOREIGN KEY)
- user_id (INT)
- user_email (VARCHAR(255))
- user_name (VARCHAR(255))
- article_id (INT)
- article_title (VARCHAR(500))
- article_price (DECIMAL(10,2))
- email_subject (VARCHAR(255))
- email_content (TEXT)
- sent_at (TIMESTAMP)
- status (ENUM: 'sent', 'failed', 'bounced')
- error_message (TEXT)
- opened_at (TIMESTAMP)
- clicked_at (TIMESTAMP)
- converted_at (TIMESTAMP)
```

### Table `cart_tracking`
```sql
- id (INT, PRIMARY KEY)
- user_id (INT)
- article_id (INT)
- action (ENUM: 'view', 'add_to_cart', 'remove_from_cart', 'checkout_start', 'checkout_complete', 'abandon')
- session_id (VARCHAR(255))
- ip_address (VARCHAR(45))
- user_agent (TEXT)
- created_at (TIMESTAMP)
```

## 📧 Templates d'e-mails

### E-mail immédiat (même jour)
- **Sujet** : "🛒 Vous avez oublié quelque chose d'important !"
- **Contenu** : Rappel amical avec informations sur l'article
- **CTA** : "Finaliser mon achat" et "Voir l'article"
- **Design** : Gradient bleu, design moderne

### E-mail de suivi (3 jours)
- **Sujet** : "⏰ Dernière chance - Offre spéciale pour vous !"
- **Contenu** : Offre de 15% de réduction avec urgence
- **CTA** : "Profiter de l'offre" avec lien de checkout
- **Design** : Gradient rouge, badges de réduction

## ⚙️ Configuration

### Paramètres du système
- **Délai rappel immédiat** : 2 heures après inactivité
- **Délai rappel de suivi** : 3 jours après le premier e-mail
- **Expiration des paniers** : 7 jours après création
- **Limite d'e-mails par exécution** : 50
- **Réduction offerte** : 15%

### Configuration SMTP
Le système utilise la configuration SMTP existante :
- **Serveur** : mail.congoafrique.cd
- **Port** : 465 (SSL)
- **Expéditeur** : contact@congoafrique.cd

## 📊 Tableau de bord d'administration

### Accès
```
https://votre-site.com/admin/abandoned_cart_dashboard.php
```

### Fonctionnalités
- **Statistiques en temps réel** : Paniers actifs, conversions, e-mails envoyés
- **Liste des paniers abandonnés** avec actions manuelles
- **Envoi manuel d'e-mails** pour tests ou cas spéciaux
- **Marquage des paniers** comme complétés
- **Configuration du système** et paramètres cron

### Actions disponibles
- ✅ Envoyer rappel immédiat
- ✅ Envoyer e-mail de suivi
- ✅ Marquer comme complété
- ✅ Actualiser les statistiques

## 🔧 Utilisation

### Tracking automatique
Le système track automatiquement :
- Ajout d'articles au panier
- Début du processus de checkout
- Achats complétés
- Temps passé sur les pages

### Intégration dans le code
```php
// Dans vos pages d'articles
trackArticleView($userId, $articleId);

// Dans vos boutons d'ajout au panier
trackAddToCart($userId, $articleId);

// Dans votre processus de paiement
trackCheckoutStart($userId, $articleId);
trackCheckoutComplete($userId, $articleId);
```

### JavaScript côté client
```html
<!-- Boutons avec tracking automatique -->
<button data-action="add-to-cart" data-article-id="123">
    Ajouter au panier
</button>

<button data-action="checkout" data-article-id="123">
    Acheter maintenant
</button>
```

## 📈 Statistiques et métriques

### Métriques disponibles
- **Paniers actifs** : Nombre de paniers en cours
- **Complétés aujourd'hui** : Achats finalisés
- **E-mails envoyés** : Nombre d'e-mails du jour
- **Taux de conversion** : Pourcentage de paniers convertis

### Logs et monitoring
- **Logs détaillés** dans `/logs/abandoned_cart_cron.log`
- **Historique des campagnes** dans la table `email_campaigns`
- **Tracking des interactions** dans la table `cart_tracking`

## 🧪 Tests et validation

### Script de test
```
https://votre-site.com/admin/test_abandoned_cart_system.php
```

### Tests disponibles
- ✅ Création de paniers abandonnés
- ✅ Envoi d'e-mails immédiats
- ✅ Envoi d'e-mails de suivi
- ✅ Statistiques et métriques
- ✅ Vérification des tables

## 🚨 Dépannage

### Problèmes courants

#### E-mails non envoyés
1. Vérifier la configuration SMTP
2. Vérifier les logs dans `/logs/abandoned_cart_cron.log`
3. Tester la connexion SMTP

#### Cron non exécuté
1. Vérifier la configuration crontab
2. Vérifier les permissions d'exécution
3. Tester manuellement le script cron

#### Tracking non fonctionnel
1. Vérifier l'inclusion de `cart_tracking_integration.php`
2. Vérifier la session utilisateur
3. Vérifier les logs d'erreur PHP

### Logs utiles
```bash
# Logs du système
tail -f logs/abandoned_cart_cron.log

# Logs PHP
tail -f /var/log/php_errors.log

# Logs SMTP
tail -f /var/log/mail.log
```

## 🔒 Sécurité

### Mesures de sécurité
- **Validation des données** côté serveur
- **Protection CSRF** sur les formulaires
- **Limitation du taux** d'envoi d'e-mails
- **Logs sécurisés** sans données sensibles
- **Authentification** requise pour l'administration

### Bonnes pratiques
- Ne jamais exposer les mots de passe SMTP
- Limiter l'accès au tableau de bord d'administration
- Surveiller les logs pour détecter les abus
- Tester régulièrement le système

## 📚 Documentation technique

### Classes principales
- **`AbandonedCartMailer`** : Gestion des e-mails
- **`CartTracker`** : Tracking des interactions
- **Scripts cron** : Automatisation des envois

### API endpoints
- **`/api/track-cart-action.php`** : Tracking côté client
- **`/admin/abandoned_cart_stats.php`** : Statistiques AJAX

### Fichiers de configuration
- **`/config/database.php`** : Connexion base de données
- **`/src/AbandonedCartMailer.php`** : Configuration SMTP

## 🎉 Résultats attendus

### Amélioration des conversions
- **+15-25%** de taux de conversion des paniers abandonnés
- **Réduction des abandons** grâce aux rappels personnalisés
- **Augmentation du revenu** par utilisateur

### Engagement utilisateur
- **E-mails pertinents** et personnalisés
- **Offres spéciales** pour encourager l'achat
- **Expérience utilisateur** améliorée

---

## 📞 Support

Pour toute question ou problème :
- **Email** : contact@congoafrique.cd
- **Documentation** : Ce fichier README
- **Logs** : Vérifier les fichiers de logs pour le débogage

---

**© 2025 Congo-Afrique. Système de paniers abandonnés v1.0**

# Système de Recommandations d'Articles Populaires

## Vue d'ensemble

Le système de recommandations d'articles populaires envoie automatiquement des emails personnalisés aux utilisateurs avec les articles scientifiques les plus populaires de la plateforme Congo-Afrique.

## Fonctionnalités

### 🤖 Exécution Automatique
- **Planification** : Tous les lundis entre 9h et 10h
- **Détection** : Basée sur les visites des utilisateurs sur la page d'accueil
- **Prévention doublons** : Un seul envoi par semaine
- **Arrière-plan** : Exécution silencieuse sans impact sur les performances

### 📊 Algorithme de Popularité
```
Score = (vues × 1) + (téléchargements × 5) + (commentaires × 3)
Bonus temporal = +50% pour articles < 30 jours, +20% pour 1-3 mois
```

### 🎯 Ciblage Utilisateur
- **Éligibilité** : Utilisateurs actifs avec email valide
- **Limite** : Maximum 3 emails par utilisateur et par mois
- **Tracking** : Historique complet des envois

### 📧 Contenu des Emails
- **Template personnalisé** : Design cohérent avec la plateforme
- **Phrases marketing** : Génération automatique de contenu scientifique
- **Call-to-actions** : Liens directs vers lecture et téléchargement

## Architecture

### Fichiers Principaux

```
admin/
├── article_recommendations.php      # Interface d'administration
├── auto_recommendations.php         # Système automatique
├── trigger_recommendations.php      # API AJAX pour déclenchements manuels
└── README_RECOMMANDATIONS.md        # Cette documentation

cron/
└── send_article_recommendations.php # Script de campagne manuel

src/
└── Mailer.php                       # Templates d'emails (article_recommendations)

index.php                            # Déclencheur automatique intégré
```

### Base de Données

```sql
-- Table de tracking des recommandations
CREATE TABLE article_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    article_id INT NOT NULL,
    email_sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    email_type ENUM('weekly_popular', 'monthly_trending') DEFAULT 'weekly_popular',
    UNIQUE KEY unique_user_article_email (user_id, article_id, email_type)
);

-- Table de logs système (optionnel)
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    message TEXT,
    severity ENUM('info', 'warning', 'error') DEFAULT 'info',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

## Utilisation

### Interface d'Administration

1. **Accès** : `admin/article_recommendations.php`
2. **Statistiques** : Vue d'ensemble des métriques
3. **Actions manuelles** :
   - Campagne manuelle complète
   - Test d'email à l'admin
   - Déclenchement du système automatique
   - Réinitialisation du drapeau hebdomadaire

### Exécution Automatique

- **Automatique** : Se déclenche tout seul le lundi matin
- **Manuel** : Bouton "Déclencher auto-recommandations" dans l'admin
- **Terminal** : `php admin/auto_recommendations.php`

### Logs et Monitoring

- **Logs PHP** : `error_log()` pour les événements importants
- **Base de données** : Table `system_logs` pour l'historique
- **Interface** : Section "Historique des campagnes" dans l'admin

## Personnalisation

### Modifier l'algorithme

Éditez `cron/send_article_recommendations.php` :

```php
private function calculatePopularityScore($article)
{
    $views = (int)($article['views'] ?? 0);
    $downloads = (int)($article['downloads'] ?? 0);
    $comments = (int)($article['comment_count'] ?? 0);

    // Personnaliser les coefficients ici
    $score = ($views * 1) + ($downloads * 5) + ($comments * 3);

    // Ajuster les bonus temporels
    $daysSincePublication = (time() - strtotime($article['submitted_at'])) / (60 * 60 * 24);
    if ($daysSincePublication <= 30) {
        $score *= 1.5; // +50% pour les articles récents
    }

    return $score;
}
```

### Changer la fréquence

Éditez `index.php` (lignes 28-30) :

```php
// Modifier les conditions temporelles
if ($currentDay == 1 && $currentHour >= 9 && $currentHour < 10 && in_array($currentMinute, [0, 15, 30, 45])) {
    // Exemple : Tous les jours à 9h
    // if ($currentHour == 9 && in_array($currentMinute, [0])) {
```

### Personnaliser les phrases marketing

Éditez `cron/send_article_recommendations.php` :

```php
private function generateMarketingPhrase($article)
{
    $phrases = [
        "Découvrez cette contribution majeure à la recherche scientifique...",
        // Ajouter vos propres phrases
    ];

    $category = $article['category'] ?? 'la recherche scientifique';
    $phrase = $phrases[array_rand($phrases)];

    return sprintf($phrase, $category);
}
```

## Dépannage

### Problèmes Courants

1. **Pas d'emails envoyés**
   - Vérifier les logs PHP : `tail -f /var/log/php/error.log`
   - Tester la connexion SMTP : `php src/Mailer.php test`
   - Vérifier les utilisateurs éligibles en base

2. **Emails en double**
   - Vérifier la table `article_recommendations`
   - Utiliser le bouton "Réinitialiser drapeau hebdomadaire"

3. **Performance lente**
   - Augmenter `memory_limit` dans `php.ini`
   - Réduire le nombre d'utilisateurs traités simultanément

### Tests

```bash
# Test basique du système
php admin/test_recommendations.php

# Test d'envoi manuel
php cron/send_article_recommendations.php

# Test du système automatique
php admin/auto_recommendations.php --force
```

## Métriques et KPIs

- **Taux d'ouverture** : Suivre dans l'interface email
- **Taux de clic** : Liens vers articles et téléchargements
- **Engagement** : Vues/déchargements supplémentaires générés
- **Satisfaction** : Feedback utilisateurs (optionnel)

## Sécurité

- **Limites anti-spam** : Maximum 3 emails/mois par utilisateur
- **Tracking** : Historique complet des envois
- **Logs** : Audit trail pour conformité
- **Opt-out** : Respect des préférences utilisateurs

---

*Ce système améliore l'engagement des utilisateurs en leur proposant automatiquement du contenu de qualité, tout en respectant les bonnes pratiques d'email marketing.*

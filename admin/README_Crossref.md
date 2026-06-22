# Scripts de soumission Crossref pour articles existants

Ce dossier contient des scripts pour soumettre à Crossref les articles déjà publiés dans la base de données.

## 📁 Fichiers disponibles

### 1. `submit_existing_articles_to_crossref.php`
**Interface web** pour soumettre les articles existants à Crossref.

**Fonctionnalités :**
- ✅ Interface graphique intuitive
- ✅ Statistiques en temps réel
- ✅ Soumission par lots ou en masse
- ✅ Génération automatique des DOI manquants
- ✅ Historique des soumissions

**Accès :** 
- Interface web : `/admin/submit_existing_articles_to_crossref.php`
- Menu admin : Administration → Crossref → Soumettre articles existants
- Tableau de bord : Bouton "Soumettre à Crossref" dans les actions rapides

### 2. `batch_submit_crossref.php`
**Script de ligne de commande** pour traiter de gros volumes d'articles.

**Usage :**
```bash
# Afficher l'aide
php batch_submit_crossref.php --help

# Traiter 10 articles
php batch_submit_crossref.php --limit=10

# Mode test (sans soumettre réellement)
php batch_submit_crossref.php --limit=5 --dry-run

# Affichage détaillé
php batch_submit_crossref.php --limit=20 --verbose

# Reprendre à partir d'un certain point
php batch_submit_crossref.php --offset=50 --limit=10
```

**Options :**
- `--limit=N` : Nombre d'articles à traiter (défaut: 50)
- `--offset=N` : Décalage pour reprendre où on s'est arrêté
- `--dry-run` : Mode test sans soumettre réellement
- `--verbose` : Affichage détaillé
- `--help` : Afficher l'aide

### 3. `monitor_crossref_status.php`
**Tableau de bord** pour surveiller l'état des soumissions Crossref.

**Fonctionnalités :**
- 📊 Statistiques détaillées
- 📈 Graphiques d'évolution
- 🔄 Actions de maintenance
- 📋 Historique des soumissions et échecs

**Accès :**
- Interface web : `/admin/monitor_crossref_status.php`
- Menu admin : Administration → Crossref → Surveillance Crossref
- Tableau de bord : Bouton "Surveillance Crossref" dans les actions rapides

## 🚀 Guide d'utilisation

### Étape 1 : Vérification préalable
1. Assurez-vous que les classes `CrossrefXMLGenerator` et `Traitement` sont disponibles
2. Créez la table `crossref_deposits` en accédant à `/admin/setup_crossref_table.php`
3. Confirmez que les identifiants Crossref sont configurés dans les variables d'environnement
4. Vérifiez que la constante `DOI_PREFIX` est définie dans `config/links.php`

### Étape 2 : Génération des DOI manquants
1. Accédez à l'interface web : `/admin/submit_existing_articles_to_crossref.php`
2. Cliquez sur **"Générer les DOI manquants"**
3. Vérifiez que tous les articles publiés ont maintenant un DOI

### Étape 3 : Soumission à Crossref

#### Option A : Interface web (recommandé pour débuter)
1. Accédez à `/admin/submit_existing_articles_to_crossref.php`
2. Commencez par soumettre un petit lot (10 articles)
3. Vérifiez les résultats dans le tableau des dernières soumissions
4. Si tout fonctionne, soumettez tous les articles

#### Option B : Ligne de commande (pour gros volumes)
```bash
# Test avec 5 articles
php admin/batch_submit_crossref.php --limit=5 --dry-run

# Si le test est OK, soumettre 50 articles
php admin/batch_submit_crossref.php --limit=50

# Continuer avec les suivants
php admin/batch_submit_crossref.php --offset=50 --limit=50
```

### Étape 4 : Surveillance
1. Accédez à `/admin/monitor_crossref_status.php`
2. Vérifiez les statistiques et l'évolution
3. Identifiez les échecs éventuels
4. Utilisez les actions de maintenance si nécessaire

## 📊 Structure de la base de données

### Table `crossref_deposits`
```sql
CREATE TABLE IF NOT EXISTS crossref_deposits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    doi VARCHAR(255) NOT NULL,
    status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
    http_code INT DEFAULT 0,
    response TEXT,
    error TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_article_id (article_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);
```

## ⚠️ Points d'attention

### Limitations de l'API Crossref
- **Rate limiting** : Maximum 10 soumissions par minute
- **Taille des fichiers** : Limite de 50MB par fichier XML
- **Authentification** : Identifiants requis (email + mot de passe)

### Gestion des erreurs
- Les échecs sont automatiquement enregistrés dans `crossref_deposits`
- Utilisez le script de surveillance pour identifier les problèmes
- Les erreurs courantes :
  - DOI déjà existant
  - XML malformé
  - Problèmes de réseau
  - Identifiants invalides

### Bonnes pratiques
1. **Commencez petit** : Testez avec quelques articles avant de tout soumettre
2. **Surveillez** : Vérifiez régulièrement l'état des soumissions
3. **Sauvegardez** : Faites une sauvegarde de la base avant de commencer
4. **Documentez** : Notez les actions effectuées et les résultats

## 🔧 Dépannage

### Problème : "DOI déjà existant"
**Solution :** Vérifiez si l'article a déjà été soumis avec succès

### Problème : "XML malformé"
**Solution :** Vérifiez les données de l'article (auteurs, dates, etc.)

### Problème : "Erreur d'authentification"
**Solution :** Vérifiez les identifiants Crossref dans la configuration

### Problème : "Rate limiting"
**Solution :** Attendez quelques minutes ou réduisez la taille des lots

## 📞 Support

En cas de problème :
1. Vérifiez les logs PHP (`error_log`)
2. Consultez le tableau de bord de surveillance
3. Testez avec le mode `--dry-run`
4. Contactez l'équipe technique

---

**Note :** Ces scripts sont conçus pour être sûrs et réversibles. En cas de doute, utilisez toujours le mode `--dry-run` pour tester avant de soumettre réellement. 
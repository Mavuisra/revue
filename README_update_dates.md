# 📅 Scripts de mise à jour des dates de publication

Ce dossier contient des scripts PHP pour mettre à jour automatiquement les dates de publication de tous les articles dans la base de données MySQL, afin que leur jour de publication soit choisi **aléatoirement entre les derniers jours du mois (28, 29, 30, 31)** selon le nombre de jours du mois.

## 🎯 Logique de sélection des jours

Le script choisit aléatoirement un jour parmi les derniers jours du mois selon la règle suivante :

| Mois | Jours possibles | Raison |
|------|----------------|---------|
| Janvier, Mars, Mai, Juillet, Août, Octobre, Décembre | 28, 29, 30, 31 | 31 jours |
| Avril, Juin, Septembre, Novembre | 28, 29, 30 | 30 jours |
| Février (année normale) | 28 | 28 jours |
| Février (année bissextile) | 28, 29 | 29 jours |

## 📋 Prérequis

- PHP 7.4 ou supérieur
- Extension PDO MySQL activée
- Accès à la base de données MySQL
- Configuration de la base de données dans `config/config.php`

## 📁 Fichiers inclus

### 1. `update_publication_dates.php`
**Version web** - Script avec interface HTML pour exécution via navigateur.

**Fonctionnalités :**
- Interface graphique avec tableaux détaillés
- Affichage des jours possibles pour chaque mois
- Affichage en temps réel des modifications
- Statistiques visuelles après mise à jour
- Vérification de la structure de la base de données

**Utilisation :**
```bash
# Accéder via navigateur web
http://votre-domaine.com/update_publication_dates.php
```

### 2. `update_publication_dates_cli.php`
**Version ligne de commande** - Script optimisé pour exécution en terminal.

**Fonctionnalités :**
- Mode simulation (`--dry-run`)
- Mode détaillé (`--verbose`)
- Sortie formatée pour terminal
- Gestion des arguments en ligne de commande

**Utilisation :**
```bash
# Exécution normale
php update_publication_dates_cli.php

# Mode simulation (affiche ce qui serait fait sans modifier)
php update_publication_dates_cli.php --dry-run

# Mode détaillé (affiche toutes les informations)
php update_publication_dates_cli.php --verbose

# Combinaison des modes
php update_publication_dates_cli.php --dry-run --verbose

# Afficher l'aide
php update_publication_dates_cli.php --help
```

## 🔧 Structure de la base de données

Les scripts s'attendent à une table `articles` avec les colonnes suivantes :
- `id` : Identifiant unique de l'article
- `annee` : Année de publication (INT)
- `mois` : Mois de publication (INT, 1-12)
- `jour` : Jour de publication (INT, 1-31) ← **Cette colonne sera modifiée**

**Exemple de structure :**
```sql
CREATE TABLE articles (
    id INT PRIMARY KEY,
    titre TEXT NOT NULL,
    auteur VARCHAR(200) NOT NULL,
    annee INT NOT NULL,
    mois INT NOT NULL,
    jour INT NOT NULL,
    -- autres colonnes...
);
```

## ⚠️ Sécurité et sauvegarde

**⚠️ IMPORTANT :** Avant d'exécuter les scripts, il est fortement recommandé de :

1. **Sauvegarder votre base de données :**
   ```bash
   mysqldump -u root -p congo_afrique > backup_avant_mise_a_jour.sql
   ```

2. **Tester en mode simulation :**
   ```bash
   php update_publication_dates_cli.php --dry-run --verbose
   ```

3. **Vérifier les permissions** de votre utilisateur MySQL

## 🚀 Exécution

### Étape 1 : Vérification
```bash
# Tester la connexion et voir ce qui serait modifié
php update_publication_dates_cli.php --dry-run --verbose
```

### Étape 2 : Exécution
```bash
# Exécuter la mise à jour
php update_publication_dates_cli.php --verbose
```

### Étape 3 : Vérification
```bash
# Vérifier que tous les articles ont des jours valides
php update_publication_dates_cli.php --dry-run
```

## 📊 Exemple de sortie

### Mode simulation
```
📅 Script de mise à jour des dates de publication (CLI)
Objectif : Mettre à jour tous les articles pour que leur jour de publication soit choisi aléatoirement entre les derniers jours du mois (28, 29, 30, 31) selon le nombre de jours du mois

✅ Connexion à la base de données établie
ℹ️ Début de la mise à jour des dates de publication
⚠️ Mode simulation activé - aucune modification ne sera effectuée
✅ Structure de la table vérifiée
ℹ️ Nombre total d'articles à traiter : 25

Détail des mises à jour :
------------------------------------------------------------------------------------------
ID    Titre                              Date actuelle  Jours possibles  Nouvelle date  Statut
------------------------------------------------------------------------------------------
1     Analyse économique du Congo...     2024-03-01     28,29,30,31      2024-03-30     Sera mis à jour
2     Impact environnemental...          2024-06-20     28,29,30         2024-06-29     Sera mis à jour
3     Étude sociologique...              2024-09-15     28,29,30         2024-09-28     Sera mis à jour
4     Recherche médicale...              2024-02-15     28               2024-02-28     Sera mis à jour
------------------------------------------------------------------------------------------

Résumé de l'opération :
----------------------------------------
Total d'articles traités : 25
Articles mis à jour : 22
Articles déjà dans la plage valide : 3

ℹ️ Simulation terminée - 22 articles seraient mis à jour
```

### Mode exécution
```
📅 Script de mise à jour des dates de publication (CLI)
Objectif : Mettre à jour tous les articles pour que leur jour de publication soit choisi aléatoirement entre les derniers jours du mois (28, 29, 30, 31) selon le nombre de jours du mois

✅ Connexion à la base de données établie
ℹ️ Début de la mise à jour des dates de publication
✅ Structure de la table vérifiée
ℹ️ Nombre total d'articles à traiter : 25

Résumé de l'opération :
----------------------------------------
Total d'articles traités : 25
Articles mis à jour : 22
Articles déjà dans la plage valide : 3

🎉 Mise à jour terminée avec succès !

ℹ️ Affichage des statistiques
✅ Tous les articles ont maintenant des jours valides (28-31)

Répartition des jours utilisés :
----------------------------------------
Jour     Nombre d'articles    Pourcentage
----------------------------------------
28       8                    32.0%
29       6                    24.0%
30       7                    28.0%
31       4                    16.0%
----------------------------------------
```

## 🔍 Vérification manuelle

Après exécution, vous pouvez vérifier manuellement :

```sql
-- Vérifier que tous les articles ont des jours valides
SELECT COUNT(*) as total FROM articles WHERE jour NOT IN (28, 29, 30, 31);

-- Voir la répartition par mois
SELECT mois, COUNT(*) as nombre_articles 
FROM articles 
GROUP BY mois 
ORDER BY mois;

-- Voir la répartition des jours utilisés
SELECT jour, COUNT(*) as nombre_articles 
FROM articles 
GROUP BY jour 
ORDER BY jour;

-- Voir quelques exemples
SELECT id, titre, annee, mois, jour 
FROM articles 
ORDER BY annee DESC, mois DESC 
LIMIT 10;
```

## 🛠️ Dépannage

### Erreur de connexion
```
❌ Erreur de connexion à la base de données : SQLSTATE[HY000] [1045] Access denied
```
**Solution :** Vérifiez les paramètres de connexion dans `config/config.php`

### Table manquante
```
❌ La table 'articles' n'existe pas dans la base de données
```
**Solution :** Vérifiez le nom de la base de données et l'existence de la table

### Colonnes manquantes
```
❌ Colonnes manquantes dans la table 'articles' : annee, mois, jour
```
**Solution :** Vérifiez la structure de votre table et adaptez le script si nécessaire

## 📝 Logs et historique

Les scripts n'écrivent pas de logs automatiquement. Pour tracer les modifications :

1. **Avant l'exécution :**
   ```sql
   SELECT id, titre, annee, mois, jour FROM articles ORDER BY id;
   ```

2. **Après l'exécution :**
   ```sql
   SELECT id, titre, annee, mois, jour FROM articles ORDER BY id;
   ```

## 🎲 Aléatoire et reproductibilité

- **Aléatoire :** Chaque exécution du script génère des jours différents
- **Cohérence :** Les jours sont toujours valides pour le mois correspondant
- **Années bissextiles :** Gérées automatiquement pour février

## 🤝 Support

En cas de problème :
1. Vérifiez les prérequis
2. Testez en mode simulation
3. Vérifiez les permissions de la base de données
4. Consultez les messages d'erreur détaillés

---

**Version :** 1.1  
**Auteur :** Assistant IA  
**Date :** 2025-01-27 
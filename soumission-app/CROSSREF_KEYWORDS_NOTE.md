# Note sur les mots-clés et Crossref

## 🚨 Problème identifié

Lors de la soumission de batches XML à Crossref (schéma 4.4.2), une erreur `cvc-complex-type.2.4.a` s'est produite à cause de l'utilisation de la balise `<jats:kwd-group>`, qui n'est pas reconnue par le schéma Crossref à l'emplacement utilisé.

## ✅ Solution temporaire

**Action :** Suppression temporaire de l'élément `<jats:kwd-group>` du XML généré.

**Impact :**
- ✅ Les dépôts Crossref sont maintenant acceptés
- ✅ Les mots-clés sont toujours collectés et stockés dans la base de données
- ✅ Les mots-clés restent disponibles pour l'interface utilisateur
- ⚠️ Les mots-clés ne sont pas transmis à Crossref

## 📋 Gestion actuelle des mots-clés

### Dans le formulaire
- Les mots-clés sont toujours collectés via le champ "Mots-clés"
- Validation et formatage maintenus
- Stockage en base de données conservé

### Dans le XML Crossref
- L'élément `<jats:kwd-group>` a été supprimé
- Les mots-clés ne sont plus inclus dans le XML soumis à Crossref

### Alternative recommandée
Les mots-clés peuvent être inclus naturellement dans le résumé (`<abstract>`) :
```xml
<jats:abstract>
    Cet article traite de la politique et du développement en Afrique centrale...
    <!-- Les mots-clés sont naturellement intégrés dans le texte -->
</jats:abstract>
```

## 🔄 Plan de réintégration

**Quand :** Dès que Crossref supportera officiellement l'élément `<jats:kwd-group>` dans le schéma 4.4.2

**Comment :** Réactiver le code commenté dans `CrossrefXMLGenerator.php`

## 📝 Code concerné

**Fichier :** `CrossrefXMLGenerator.php`
**Lignes :** ~180-200
**Action :** Code temporairement commenté avec note TODO

---

*Dernière mise à jour : 27 janvier 2025*
*Statut : Temporaire - En attente de support Crossref* 
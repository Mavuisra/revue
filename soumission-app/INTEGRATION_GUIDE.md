# 🔗 Guide d'intégration Crossref

## 📁 Fichiers à copier dans votre application principale

### 1. Classes essentielles
```
/includes/
  ├── crossref_config.php       ← Configuration Crossref
  ├── crossref_deposit.php      ← Classe de dépôt
  └── CrossrefXMLGenerator.php  ← Générateur XML
```

### 2. Structure base de données
```sql
-- Table pour logs Crossref
CREATE TABLE crossref_deposits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    http_code INT,
    success BOOLEAN DEFAULT FALSE,
    error_message TEXT,
    response TEXT,
    duration INT,
    deposit_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ajouter colonnes à votre table articles existante
ALTER TABLE votre_table_articles ADD COLUMN xml_filename VARCHAR(255);
ALTER TABLE votre_table_articles ADD COLUMN doi VARCHAR(100);
```

## 🔧 Intégration dans votre code existant

### 1. Après sauvegarde d'un article
```php
// Dans votre traitement de soumission existant
require_once 'includes/crossref_config.php';
require_once 'includes/crossref_deposit.php';
require_once 'CrossrefXMLGenerator.php';

// Après sauvegarde de votre article
$articleData = [
    'id' => $articleId,
    'title' => $titre,
    'author_firstname' => $prenom,
    'author_lastname' => $nom,
    'doi' => '10.64065/congoafrique.2025.' . rand(100, 999),
    'volume' => $volume,
    'issue' => $numero,
    'year' => $annee,
    'month' => $mois,
    'day' => $jour,
    'first_page' => $page_debut,
    'last_page' => $page_fin,
    'pdf_file' => $pdfFilename
];

// 1. Générer XML Crossref
$generator = new CrossrefXMLGenerator($articleData);
$xmlFile = $generator->generate();

// 2. Envoi automatique (si activé)
if (isCrossrefAutoDepositEnabled()) {
    $crossrefDeposit = new CrossrefDeposit(
        CROSSREF_LOGIN, 
        CROSSREF_PASSWORD, 
        CROSSREF_TEST_MODE
    );
    
    $result = $crossrefDeposit->deposit($xmlFile);
    
    // 3. Logger le résultat
    $logStmt = $db->prepare("INSERT INTO crossref_deposits 
        (article_id, http_code, success, error_message, response, duration, deposit_url) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $logStmt->execute([
        $articleId,
        $result['http_code'],
        $result['success'] ? 1 : 0,
        $result['error'],
        $result['response'],
        $result['duration'],
        $result['url']
    ]);
}
```

### 2. Dans votre page de confirmation
```php
// Ajouter les informations Crossref
$crossrefSuccess = $_GET['crossref_success'] ?? null;
$crossrefError = $_GET['crossref_error'] ?? null;

if ($crossrefSuccess === '1') {
    echo "<div class='alert alert-success'>✅ Article envoyé vers Crossref avec succès !</div>";
} elseif ($crossrefSuccess === '0') {
    echo "<div class='alert alert-warning'>⚠️ Erreur Crossref : " . htmlspecialchars($crossrefError) . "</div>";
}
```

### 3. Configuration minimale
```php
// includes/crossref_config.php
define('CROSSREF_LOGIN', 'votre_email@domaine.com');
define('CROSSREF_PASSWORD', 'votre_mot_de_passe');
define('CROSSREF_AUTO_DEPOSIT', true);  // true = automatique
define('CROSSREF_TEST_MODE', false);    // false = production
```

## 🎯 Fonctionnalités optionnelles

### 1. Page d'administration Crossref
- Liste des dépôts avec statuts
- Retry manuel pour les échecs
- Statistiques de succès

### 2. Envoi en lot
```php
// Pour envoyer plusieurs articles d'un coup
function sendBatchToCrossref($articleIds) {
    foreach ($articleIds as $id) {
        // Logique d'envoi
    }
}
```

### 3. Gestion des erreurs
- Retry automatique en cas d'échec
- Notification admin en cas de problème
- Queue système pour les envois différés

## ⚙️ Variables d'environnement

```php
// Configuration par environnement
if ($_SERVER['HTTP_HOST'] === 'localhost') {
    // Développement
    define('CROSSREF_TEST_MODE', true);
    define('CROSSREF_AUTO_DEPOSIT', false);
} else {
    // Production
    define('CROSSREF_TEST_MODE', false);
    define('CROSSREF_AUTO_DEPOSIT', true);
}
```

## 🔍 Tests à effectuer

1. **Test de génération XML** - Vérifier la conformité
2. **Test d'authentification** - Valider les identifiants
3. **Test d'envoi** - Un article de test
4. **Test de logs** - Vérifier l'historique
5. **Test d'erreurs** - Gestion des échecs

## 📋 Checklist d'intégration

- [ ] Copier les classes PHP
- [ ] Créer/modifier les tables DB
- [ ] Configurer les identifiants Crossref
- [ ] Intégrer dans le workflow de soumission
- [ ] Tester l'envoi avec un article
- [ ] Vérifier les logs
- [ ] Documenter pour l'équipe

## 🎉 Résultat final

Votre application principale aura :
- ✅ Génération automatique de DOI
- ✅ XML Crossref conforme
- ✅ Envoi automatique vers Crossref
- ✅ Logs complets des opérations
- ✅ Interface d'administration

**Le module est 100% prêt pour l'intégration ! 🚀** 
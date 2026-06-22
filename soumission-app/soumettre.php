<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Soumettre un article - Congo-Afrique</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
    .form-group { margin-bottom: 15px; }
    label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; }
    input[type="text"], input[type="number"], input[type="date"], input[type="email"], textarea, select { 
      width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; 
    }
    textarea { resize: vertical; min-height: 80px; }
    .required { color: red; }
    .optional { color: #666; font-size: 12px; }
    .author-section { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
    .publication-section { background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 15px 0; }
    .file-section { background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; }
    button { background: #007bff; color: white; padding: 12px 30px; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
    button:hover { background: #0056b3; }
    .help-text { font-size: 12px; color: #666; margin-top: 3px; }
    h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 5px; }
    .crossref-info { background: #d1ecf1; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
  </style>
</head>
<body>
  <h1>📝 Formulaire de soumission d'article</h1>
  <div class="crossref-info">
    <strong>🎯 Système conforme aux standards Crossref</strong> - Tous les champs sont optimisés pour la génération automatique de DOI et le référencement international.
  </div>

  <form action="traitement.php" method="POST" enctype="multipart/form-data">
    
    <!-- SECTION ARTICLE -->
    <h2>📄 Informations de l'article</h2>
    
    <div class="form-group">
      <label for="titre">Titre de l'article <span class="required">*</span></label>
      <input type="text" id="titre" name="titre" required maxlength="500">
      <div class="help-text">Titre complet de l'article tel qu'il apparaîtra dans les bases de données internationales</div>
    </div>



    <div class="form-group">
      <label for="mots_cles">Mots-clés</label>
      <input type="text" id="mots_cles" name="mots_cles" placeholder="mot-clé1, mot-clé2, mot-clé3" maxlength="500">
      <div class="help-text">Mots-clés séparés par des virgules (optionnel, conservés dans la base de données pour référence interne)</div>
    </div>

    <div class="form-group">
      <label for="langue">Langue de l'article</label>
      <select id="langue" name="langue">
        <option value="fr" selected>Français</option>
        <option value="en">Anglais</option>
        <option value="es">Espagnol</option>
        <option value="pt">Portugais</option>
        <option value="de">Allemand</option>
        <option value="it">Italien</option>
      </select>
      <div class="help-text">Langue principale de l'article (utilisée pour les métadonnées Crossref)</div>
    </div>

    <!-- SECTION AUTEUR -->
    <div class="author-section">
      <h2>👤 Informations de l'auteur</h2>
      
      <div class="form-group">
        <label for="auteur_prenom">Prénom de l'auteur <span class="required">*</span></label>
        <input type="text" id="auteur_prenom" name="auteur_prenom" required maxlength="100">
        <div class="help-text">Prénom(s) de l'auteur principal (requis par Crossref)</div>
      </div>

      <div class="form-group">
        <label for="auteur_nom">Nom de famille <span class="required">*</span></label>
        <input type="text" id="auteur_nom" name="auteur_nom" required maxlength="100">
        <div class="help-text">Nom de famille de l'auteur principal (requis par Crossref)</div>
      </div>

      <div class="form-group">
        <label for="auteur_email">Email de l'auteur</label>
        <input type="email" id="auteur_email" name="auteur_email" maxlength="150">
        <div class="help-text">Adresse email de contact (optionnel)</div>
      </div>

      <div class="form-group">
        <label for="affiliation">Affiliation institutionnelle <span class="required">*</span></label>
        <textarea id="affiliation" name="affiliation" rows="3" maxlength="500" placeholder="Ex: Enseignant à l'Institut Superieur de Développement Rural (ISDR) de Mbeo / Idiofa / RD Congo. Doctorant en Économie et Développement à l'Université Catholique du Congo (UCC)." required></textarea>
        <div class="help-text">Description complète de l'affiliation institutionnelle (comme dans votre XML de succès)</div>
      </div>

      <div class="form-group">
        <label for="orcid">ORCID de l'auteur</label>
        <input type="text" id="orcid" name="orcid" placeholder="0000-0000-0000-0000" pattern="[0-9]{4}-[0-9]{4}-[0-9]{4}-[0-9]{4}" maxlength="19" title="Format ORCID: 0000-0000-0000-0000">
        <div class="help-text">Identifiant unique chercheur (format: 0000-0000-0000-0000) - optionnel mais valorisant pour Crossref</div>
      </div>
    </div>

    <!-- SECTION PUBLICATION -->
    <div class="publication-section">
      <h2>📚 Détails de publication</h2>
      
      <div style="display: flex; gap: 15px;">
        <div class="form-group" style="flex: 1;">
          <label for="volume">Volume <span class="required">*</span></label>
          <input type="number" id="volume" name="volume" required min="1" max="999">
        </div>

        <div class="form-group" style="flex: 1;">
          <label for="numero">Numéro <span class="required">*</span></label>
          <input type="number" id="numero" name="numero" required min="1" max="999">
        </div>
      </div>

      <div class="form-group">
        <label for="date_pub">Date de publication <span class="required">*</span></label>
        <input type="date" id="date_pub" name="date_pub" required>
        <div class="help-text">Date de publication de l'article (utilisée pour le schéma Crossref 5.4.0)</div>
      </div>

      <div style="display: flex; gap: 15px;">
        <div class="form-group" style="flex: 1;">
          <label for="page_debut">Première page <span class="required">*</span></label>
          <input type="number" id="page_debut" name="page_debut" required min="1" max="9999">
        </div>

        <div class="form-group" style="flex: 1;">
          <label for="page_fin">Dernière page <span class="required">*</span></label>
          <input type="number" id="page_fin" name="page_fin" required min="1" max="9999">
        </div>
      </div>

      <div class="form-group">
        <label for="type_article">Type d'article</label>
        <select id="type_article" name="type_article">
          <option value="research-article" selected>Article de recherche</option>
          <option value="review-article">Article de revue</option>
          <option value="book-review">Recension</option>
          <option value="editorial">Éditorial</option>
          <option value="brief-report">Rapport bref</option>
          <option value="case-report">Étude de cas</option>
          <option value="other">Autre</option>
        </select>
      </div>
    </div>

    <!-- SECTION FICHIER -->
    <div class="file-section">
      <h2>📎 Fichier PDF</h2>
      
      <div class="form-group">
        <label for="pdf">Fichier PDF de l'article <span class="required">*</span></label>
        <input type="file" id="pdf" name="pdf" accept="application/pdf" required>
        <div class="help-text">
          <strong>Formats acceptés :</strong> PDF uniquement<br>
          <strong>Taille max :</strong> 50 MB<br>
          <strong>Recommandation :</strong> PDF/A pour l'archivage long terme
        </div>
      </div>

      <div class="form-group">
        <label for="licence">Licence de publication</label>
        <select id="licence" name="licence">
          <option value="">Sélectionner une licence (optionnel)</option>
          <option value="CC-BY">Creative Commons Attribution (CC BY)</option>
          <option value="CC-BY-SA">Creative Commons Attribution-ShareAlike (CC BY-SA)</option>
          <option value="CC-BY-NC">Creative Commons Attribution-NonCommercial (CC BY-NC)</option>
          <option value="CC-BY-NC-SA">Creative Commons Attribution-NonCommercial-ShareAlike (CC BY-NC-SA)</option>
          <option value="all-rights-reserved">Tous droits réservés</option>
        </select>
        <div class="help-text">Licence sous laquelle l'article sera publié</div>
      </div>
    </div>

    <!-- INFORMATIONS LÉGALES -->
    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;">
      <h3>📋 Déclaration de l'auteur</h3>
      <label style="display: flex; align-items: flex-start; gap: 8px;">
        <input type="checkbox" required style="margin-top: 4px; width: auto;">
        <span>Je déclare que cet article est original, qu'il n'a pas été publié ailleurs et que je dispose des droits nécessaires pour cette publication. Je comprends qu'un DOI sera automatiquement généré et que l'article sera référencé dans les bases de données internationales via Crossref.</span>
      </label>
    </div>

    <div style="text-align: center; margin: 30px 0;">
      <button type="submit">🚀 Soumettre l'article</button>
    </div>
  </form>

  <script>
    // Validation automatique des pages
    document.getElementById('page_fin').addEventListener('input', function() {
      const pageDebut = parseInt(document.getElementById('page_debut').value);
      const pageFin = parseInt(this.value);
      
      if (pageDebut && pageFin && pageFin < pageDebut) {
        this.setCustomValidity('La dernière page doit être supérieure ou égale à la première page');
      } else {
        this.setCustomValidity('');
      }
    });

    // Formatage ORCID automatique
    document.getElementById('orcid').addEventListener('input', function() {
      let value = this.value.replace(/[^0-9]/g, '');
      if (value.length > 0) {
        value = value.match(/.{1,4}/g).join('-');
        if (value.length > 19) value = value.substr(0, 19);
        this.value = value;
      }
    });

    // Validation ORCID
    document.getElementById('orcid').addEventListener('blur', function() {
      const orcidPattern = /^\d{4}-\d{4}-\d{4}-\d{4}$/;
      if (this.value && !orcidPattern.test(this.value)) {
        this.setCustomValidity('Format ORCID invalide. Utilisez le format: 0000-0000-0000-0000');
      } else {
        this.setCustomValidity('');
      }
    });

    // Validation des mots-clés
    document.getElementById('mots_cles').addEventListener('input', function() {
      if (this.value.length > 500) {
        this.setCustomValidity('Les mots-clés ne peuvent pas dépasser 500 caractères');
      } else {
        this.setCustomValidity('');
      }
    });

    // Validation du titre
    document.getElementById('titre').addEventListener('input', function() {
      if (this.value.length > 500) {
        this.setCustomValidity('Le titre ne peut pas dépasser 500 caractères');
      } else if (this.value.trim().length < 10) {
        this.setCustomValidity('Le titre doit contenir au moins 10 caractères');
      } else {
        this.setCustomValidity('');
      }
    });

    // Validation du formulaire
    document.querySelector('form').addEventListener('submit', function(e) {
      const requiredFields = ['titre', 'auteur_prenom', 'auteur_nom', 'affiliation', 'volume', 'numero', 'date_pub', 'page_debut', 'page_fin', 'pdf'];
      let isValid = true;
      let errorMessages = [];
      
      requiredFields.forEach(fieldName => {
        const field = document.getElementById(fieldName);
        if (!field.value.trim()) {
          field.style.borderColor = 'red';
          isValid = false;
          errorMessages.push(`Le champ "${field.previousElementSibling.textContent.replace('*', '').trim()}" est obligatoire`);
        } else {
          field.style.borderColor = '#ddd';
        }
      });
      
      // Validation supplémentaire des pages
      const pageDebut = parseInt(document.getElementById('page_debut').value);
      const pageFin = parseInt(document.getElementById('page_fin').value);
      if (pageDebut && pageFin && pageFin < pageDebut) {
        isValid = false;
        errorMessages.push('La dernière page doit être supérieure ou égale à la première page');
      }
      
      if (!isValid) {
        e.preventDefault();
        alert('Erreurs de validation:\n' + errorMessages.join('\n'));
      }
    });
  </script>
</body>
</html>

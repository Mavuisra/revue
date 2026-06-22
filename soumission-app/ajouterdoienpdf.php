<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Ajout DOI dans PDF</title>
  <script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
  <style>
    body {
      font-family: Arial, sans-serif;
      max-width: 800px;
      margin: 40px auto;
      padding: 20px;
      border: 1px solid #ccc;
      border-radius: 12px;
    }
    input, button, textarea {
      display: block;
      width: 100%;
      padding: 10px;
      margin-top: 15px;
      font-size: 16px;
    }
    h2 {
      text-align: center;
    }
    .form-group {
      margin-bottom: 15px;
    }
    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: bold;
    }
    .btn-primary {
      background-color: #007bff;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    .btn-success {
      background-color: #28a745;
      color: white;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    .alert {
      padding: 10px;
      margin: 10px 0;
      border-radius: 5px;
    }
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    .alert-info {
      background-color: #d1ecf1;
      color: #0c5460;
      border: 1px solid #bee5eb;
    }
  </style>
</head>
<body>
  <h2>Ajout automatique du DOI dans un PDF</h2>
  
  <div id="info-message" class="alert alert-info" style="display: none;">
    <strong>Informations pré-remplies :</strong> Les champs sont automatiquement remplis avec les données de l'article.
  </div>

  <div class="form-group">
    <label for="pdfInput">Fichier PDF de l'article</label>
    <input type="file" id="pdfInput" accept="application/pdf" required>
  </div>

  <div class="form-group">
    <label for="doiInput">DOI de l'article</label>
    <input type="text" id="doiInput" placeholder="Ex: 10.64065/congo-afrique.2025.123" required>
  </div>

  <div class="form-group">
    <label for="titleInput">Titre de l'article</label>
    <input type="text" id="titleInput" placeholder="Titre de l'article">
  </div>

  <div class="form-group">
    <label for="authorInput">Auteur(s)</label>
    <input type="text" id="authorInput" placeholder="Nom de l'auteur">
  </div>

  <div class="form-group">
    <label for="abstractInput">Résumé</label>
    <textarea id="abstractInput" rows="4" placeholder="Résumé de l'article"></textarea>
  </div>

  <button onclick="ajouterDOI()" class="btn-primary">Modifier le PDF avec DOI</button>
  <button onclick="sauvegarderArticle()" class="btn-success" style="display: none;" id="saveBtn">Sauvegarder l'article avec PDF modifié</button>

  <div id="result-message"></div>

  <script>
    // Récupérer les paramètres GET
    const urlParams = new URLSearchParams(window.location.search);
    const doi = urlParams.get('doi');
    const title = urlParams.get('title');
    const author = urlParams.get('author');
    const abstract = urlParams.get('abstract');

    // Pré-remplir les champs si des paramètres sont fournis
    if (doi || title || author || abstract) {
      document.getElementById('info-message').style.display = 'block';
      if (doi) document.getElementById('doiInput').value = doi;
      if (title) document.getElementById('titleInput').value = title;
      if (author) document.getElementById('authorInput').value = author;
      if (abstract) document.getElementById('abstractInput').value = abstract;
    }

    let modifiedPdfBlob = null;

    async function ajouterDOI() {
      const pdfFile = document.getElementById('pdfInput').files[0];
      const doi = document.getElementById('doiInput').value;

      if (!pdfFile || !doi) {
        alert("Veuillez choisir un fichier PDF et entrer le DOI.");
        return;
      }

      const reader = new FileReader();
      reader.readAsArrayBuffer(pdfFile);

      reader.onload = async function () {
        try {
          const pdfDoc = await PDFLib.PDFDocument.load(reader.result);
          const pages = pdfDoc.getPages();
          const firstPage = pages[0];

          const { width, height } = firstPage.getSize();
          const fontSize = 14;

          // Position : en haut à droite, avec une marge de 50px
          firstPage.drawText(`DOI: ${doi}`, {
            x: width - 50 - (doi.length * fontSize * 0.5),
            y: height - 30,
            size: fontSize,
          });

          const modifiedPdfBytes = await pdfDoc.save();
          modifiedPdfBlob = new Blob([modifiedPdfBytes], { type: 'application/pdf' });
          
          // Créer un lien de téléchargement
          const url = URL.createObjectURL(modifiedPdfBlob);
          const a = document.createElement('a');
          a.href = url;
          a.download = "article_avec_doi.pdf";
          a.click();

          // Afficher le message de succès et le bouton de sauvegarde
          document.getElementById('result-message').innerHTML = 
            '<div class="alert alert-success">✅ PDF modifié avec succès ! Le DOI a été ajouté sur la première page.</div>';
          document.getElementById('saveBtn').style.display = 'block';

        } catch (error) {
          document.getElementById('result-message').innerHTML = 
            '<div class="alert alert-danger">❌ Erreur lors de la modification du PDF : ' + error.message + '</div>';
        }
      };
    }

    async function sauvegarderArticle() {
      if (!modifiedPdfBlob) {
        alert("Veuillez d'abord modifier le PDF avec le DOI.");
        return;
      }

      const formData = new FormData();
      formData.append('pdf', modifiedPdfBlob, 'article_avec_doi.pdf');
      formData.append('doi', document.getElementById('doiInput').value);
      formData.append('title', document.getElementById('titleInput').value);
      formData.append('author', document.getElementById('authorInput').value);
      formData.append('abstract', document.getElementById('abstractInput').value);
      formData.append('action', 'save_article');

      try {
        const response = await fetch('save_article_with_doi.php', {
          method: 'POST',
          body: formData
        });

        const result = await response.json();
        
        if (result.success) {
          document.getElementById('result-message').innerHTML = 
            '<div class="alert alert-success">✅ Article sauvegardé avec succès !</div>';
        } else {
          document.getElementById('result-message').innerHTML = 
            '<div class="alert alert-danger">❌ Erreur lors de la sauvegarde : ' + result.error + '</div>';
        }
      } catch (error) {
        document.getElementById('result-message').innerHTML = 
          '<div class="alert alert-danger">❌ Erreur de communication : ' + error.message + '</div>';
      }
    }
  </script>
</body>
</html>

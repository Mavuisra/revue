<?php
/**
 * Classe avancée pour ajouter le DOI directement dans les PDFs existants
 * Utilise pdf-lib.js côté client pour une modification directe et propre
 * Inspirée de l'approche dans ajouterdoienpdf.php
 */

class PDFDOIAdderAdvanced {
    private $pdfPath;
    private $doi;
    private $articleData;
    private $outputDir;
    
    public function __construct($pdfPath, $doi, $articleData = []) {
        $this->pdfPath = $pdfPath;
        $this->doi = $doi;
        $this->articleData = $articleData;
        $this->outputDir = dirname($pdfPath);
    }
    
    /**
     * Génère l'interface HTML pour modifier le PDF avec le DOI
     * Retourne le HTML complet avec pdf-lib.js intégré
     */
    public function generateDOIInjectionInterface() {
        $articleUrl = isset($this->articleData['url']) ? $this->articleData['url'] : '';
        $title = isset($this->articleData['title']) ? htmlspecialchars($this->articleData['title']) : '';
        $author = isset($this->articleData['authors']) ? htmlspecialchars($this->articleData['authors']) : '';
        $abstract = isset($this->articleData['abstract']) ? htmlspecialchars($this->articleData['abstract']) : '';
        
        $html = '<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Modification PDF avec DOI - Congo Afrique</title>
  <script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .doi-container {
      max-width: 900px;
      margin: 40px auto;
      padding: 30px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      border-radius: 12px;
      background: white;
    }
    .pdf-preview {
      border: 2px dashed #007bff;
      padding: 40px;
      text-align: center;
      border-radius: 8px;
      margin: 20px 0;
    }
    .form-floating label {
      color: #495057;
    }
    .btn-gradient {
      background: linear-gradient(45deg, #007bff, #0056b3);
      border: none;
      color: white;
    }
    .success-animation {
      animation: pulse 0.6s ease-in-out;
    }
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
  </style>
</head>
<body class="bg-light">
  <div class="container">
    <div class="doi-container">
      <div class="text-center mb-4">
        <h2 class="fw-bold text-primary">
          <i class="bi bi-file-earmark-pdf-fill"></i>
          Injection DOI dans PDF
        </h2>
        <p class="text-muted">Modification directe du PDF avec les métadonnées DOI</p>
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="pdf-preview" id="dropZone">
            <i class="bi bi-cloud-upload-fill fs-1 text-primary"></i>
            <p class="mt-3"><strong>Cliquez ou glissez le PDF ici</strong></p>
            <input type="file" id="pdfInput" accept="application/pdf" class="d-none" required>
            <button type="button" class="btn btn-outline-primary mt-2" onclick="document.getElementById(\'pdfInput\').click()">
              Choisir le fichier PDF
            </button>
          </div>
          
          <div id="pdfInfo" class="alert alert-info d-none">
            <h6>📄 Fichier PDF sélectionné :</h6>
            <div id="fileDetails"></div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="form-floating mb-3">
            <input type="text" class="form-control" id="doiInput" value="' . htmlspecialchars($this->doi) . '" required>
            <label for="doiInput">DOI de l\'article</label>
          </div>

          <div class="form-floating mb-3">
            <input type="text" class="form-control" id="titleInput" value="' . $title . '">
            <label for="titleInput">Titre de l\'article</label>
          </div>

          <div class="form-floating mb-3">
            <input type="text" class="form-control" id="authorInput" value="' . $author . '">
            <label for="authorInput">Auteur(s)</label>
          </div>

          <div class="form-floating mb-3">
            <input type="url" class="form-control" id="urlInput" value="' . htmlspecialchars($articleUrl) . '">
            <label for="urlInput">URL de l\'article</label>
          </div>
        </div>
      </div>

      <div class="form-floating mb-3">
        <textarea class="form-control" id="abstractInput" style="height: 100px">' . $abstract . '</textarea>
        <label for="abstractInput">Résumé de l\'article</label>
      </div>

      <div class="d-grid gap-2 d-md-flex justify-content-md-center">
        <button onclick="modifierPDFAvecDOI()" class="btn btn-gradient btn-lg px-4" id="modifyBtn">
          <i class="bi bi-magic"></i> Modifier le PDF avec DOI
        </button>
        <button onclick="sauvegarderArticle()" class="btn btn-success btn-lg px-4 d-none" id="saveBtn">
          <i class="bi bi-check-circle"></i> Sauvegarder l\'article
        </button>
      </div>

      <div id="resultMessage" class="mt-4"></div>
      <div id="progressBar" class="mt-3 d-none">
        <div class="progress">
          <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
        </div>
      </div>
    </div>
  </div>

  <script>
    let modifiedPdfBlob = null;
    let originalFileName = "";

    // Configuration de la zone de drop
    const dropZone = document.getElementById("dropZone");
    const pdfInput = document.getElementById("pdfInput");

    dropZone.addEventListener("dragover", (e) => {
      e.preventDefault();
      dropZone.style.backgroundColor = "#e3f2fd";
    });

    dropZone.addEventListener("dragleave", () => {
      dropZone.style.backgroundColor = "";
    });

    dropZone.addEventListener("drop", (e) => {
      e.preventDefault();
      dropZone.style.backgroundColor = "";
      const files = e.dataTransfer.files;
      if (files.length > 0 && files[0].type === "application/pdf") {
        pdfInput.files = files;
        afficherInfoFichier(files[0]);
      }
    });

    pdfInput.addEventListener("change", (e) => {
      if (e.target.files.length > 0) {
        afficherInfoFichier(e.target.files[0]);
      }
    });

    function afficherInfoFichier(file) {
      originalFileName = file.name;
      const sizeKB = (file.size / 1024).toFixed(2);
      document.getElementById("fileDetails").innerHTML = `
        <strong>Nom :</strong> ${file.name}<br>
        <strong>Taille :</strong> ${sizeKB} KB<br>
        <strong>Type :</strong> ${file.type}
      `;
      document.getElementById("pdfInfo").classList.remove("d-none");
    }

    function afficherProgres(pourcentage) {
      const progressBar = document.getElementById("progressBar");
      const bar = progressBar.querySelector(".progress-bar");
      progressBar.classList.remove("d-none");
      bar.style.width = pourcentage + "%";
      bar.textContent = Math.round(pourcentage) + "%";
    }

    async function modifierPDFAvecDOI() {
      const pdfFile = pdfInput.files[0];
      const doi = document.getElementById("doiInput").value.trim();
      const title = document.getElementById("titleInput").value.trim();
      const author = document.getElementById("authorInput").value.trim();
      const url = document.getElementById("urlInput").value.trim();

      if (!pdfFile) {
        alert("Veuillez sélectionner un fichier PDF.");
        return;
      }

      if (!doi) {
        alert("Veuillez entrer le DOI.");
        return;
      }

      const modifyBtn = document.getElementById("modifyBtn");
      modifyBtn.disabled = true;
      modifyBtn.innerHTML = \'<i class="bi bi-hourglass-split"></i> Modification en cours...\';

      try {
        afficherProgres(10);

        const reader = new FileReader();
        reader.readAsArrayBuffer(pdfFile);

        reader.onload = async function () {
          try {
            afficherProgres(30);
            
            const pdfDoc = await PDFLib.PDFDocument.load(reader.result);
            const pages = pdfDoc.getPages();
            const firstPage = pages[0];
            const { width, height } = firstPage.getSize();

            afficherProgres(50);

            // Ajouter le DOI en haut à droite
            const doiText = `DOI: ${doi}`;
            const doiFont = await pdfDoc.embedFont(PDFLib.StandardFonts.HelveticaBold);
            const doiFontSize = 10;

            firstPage.drawText(doiText, {
              x: width - 250,
              y: height - 25,
              size: doiFontSize,
              font: doiFont,
              color: PDFLib.rgb(0, 0, 0.8)
            });

            afficherProgres(70);

            // Ajouter l\'URL si fournie
            if (url) {
              const urlText = `URL: ${url}`;
              firstPage.drawText(urlText, {
                x: width - 250,
                y: height - 40,
                size: 8,
                font: doiFont,
                color: PDFLib.rgb(0.4, 0.4, 0.4)
              });
            }

            // Modifier les métadonnées du PDF
            pdfDoc.setTitle(title || "Article - Congo Afrique");
            pdfDoc.setAuthor(author || "Congo Afrique Revue");
            pdfDoc.setSubject(`Article scientifique - DOI: ${doi}`);
            pdfDoc.setKeywords([doi, "Congo Afrique", "recherche", "article scientifique"]);
            pdfDoc.setProducer("Congo Afrique Revue Scientifique");
            pdfDoc.setCreator("PDFDOIAdder Advanced v2.0");

            afficherProgres(90);

            const modifiedPdfBytes = await pdfDoc.save();
            modifiedPdfBlob = new Blob([modifiedPdfBytes], { type: "application/pdf" });

            afficherProgres(100);

            // Télécharger automatiquement le PDF modifié
            const url_download = URL.createObjectURL(modifiedPdfBlob);
            const a = document.createElement("a");
            a.href = url_download;
            a.download = originalFileName.replace(".pdf", "_avec_DOI.pdf");
            a.click();
            URL.revokeObjectURL(url_download);

            // Afficher le message de succès
            document.getElementById("resultMessage").innerHTML = `
              <div class="alert alert-success success-animation">
                <h5><i class="bi bi-check-circle-fill"></i> PDF modifié avec succès !</h5>
                <p class="mb-2"><strong>Modifications apportées :</strong></p>
                <ul class="mb-0">
                  <li>DOI ajouté en haut à droite : <code>${doi}</code></li>
                  ${url ? `<li>URL ajoutée : <code>${url}</code></li>` : ""}
                  <li>Métadonnées PDF mises à jour</li>
                  <li>Titre, auteur et mots-clés intégrés</li>
                </ul>
              </div>
            `;

            document.getElementById("saveBtn").classList.remove("d-none");

            setTimeout(() => {
              document.getElementById("progressBar").classList.add("d-none");
            }, 2000);

          } catch (error) {
            console.error("Erreur lors de la modification:", error);
            document.getElementById("resultMessage").innerHTML = `
              <div class="alert alert-danger">
                <h5><i class="bi bi-exclamation-triangle-fill"></i> Erreur de modification</h5>
                <p>Erreur lors de la modification du PDF : ${error.message}</p>
              </div>
            `;
          }

          modifyBtn.disabled = false;
          modifyBtn.innerHTML = \'<i class="bi bi-magic"></i> Modifier le PDF avec DOI\';
        };

      } catch (error) {
        console.error("Erreur générale:", error);
        document.getElementById("resultMessage").innerHTML = `
          <div class="alert alert-danger">
            <h5><i class="bi bi-exclamation-triangle-fill"></i> Erreur</h5>
            <p>Une erreur est survenue : ${error.message}</p>
          </div>
        `;
        modifyBtn.disabled = false;
        modifyBtn.innerHTML = \'<i class="bi bi-magic"></i> Modifier le PDF avec DOI\';
      }
    }

    async function sauvegarderArticle() {
      if (!modifiedPdfBlob) {
        alert("Veuillez d\'abord modifier le PDF avec le DOI.");
        return;
      }

      const saveBtn = document.getElementById("saveBtn");
      saveBtn.disabled = true;
      saveBtn.innerHTML = \'<i class="bi bi-hourglass-split"></i> Sauvegarde...\';

      const formData = new FormData();
      formData.append("pdf", modifiedPdfBlob, originalFileName.replace(".pdf", "_avec_DOI.pdf"));
      formData.append("doi", document.getElementById("doiInput").value);
      formData.append("title", document.getElementById("titleInput").value);
      formData.append("author", document.getElementById("authorInput").value);
      formData.append("abstract", document.getElementById("abstractInput").value);
      formData.append("url", document.getElementById("urlInput").value);
      formData.append("action", "save_article_advanced");

      try {
        const response = await fetch("save_article_with_doi_advanced.php", {
          method: "POST",
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          document.getElementById("resultMessage").innerHTML += `
            <div class="alert alert-success mt-3">
              <h5><i class="bi bi-database-check"></i> Article sauvegardé !</h5>
              <p>L\'article avec PDF modifié a été sauvegardé avec succès.</p>
              <p><strong>ID Article :</strong> ${result.article_id}</p>
              <p><strong>Fichier :</strong> ${result.file_path}</p>
            </div>
          `;
        } else {
          throw new Error(result.error);
        }
      } catch (error) {
        document.getElementById("resultMessage").innerHTML += `
          <div class="alert alert-danger mt-3">
            <h5><i class="bi bi-exclamation-triangle-fill"></i> Erreur de sauvegarde</h5>
            <p>Erreur : ${error.message}</p>
          </div>
        `;
      }

      saveBtn.disabled = false;
      saveBtn.innerHTML = \'<i class="bi bi-check-circle"></i> Sauvegarder l\\\'article\';
    }
  </script>
  
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</body>
</html>';

        return $html;
    }
    
    /**
     * Génère une version compacte pour intégration dans une page existante
     */
    public function generateCompactInterface() {
        $html = '
<div class="pdf-doi-injection-compact">
  <style>
    .pdf-doi-compact { 
      background: #f8f9fa; 
      padding: 20px; 
      border-radius: 8px; 
      border: 1px solid #dee2e6; 
    }
    .doi-drop-zone {
      border: 2px dashed #007bff;
      padding: 30px;
      text-align: center;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .doi-drop-zone:hover { background-color: #f0f8ff; }
  </style>
  
  <div class="pdf-doi-compact">
    <h5><i class="bi bi-file-earmark-pdf"></i> Injection DOI directe</h5>
    
    <div class="doi-drop-zone mb-3" onclick="document.getElementById(\'pdfInputCompact\').click()">
      <i class="bi bi-cloud-upload fs-4 text-primary"></i>
      <p class="mb-2">Cliquez pour sélectionner le PDF</p>
      <small class="text-muted">Le DOI sera ajouté directement dans le fichier</small>
      <input type="file" id="pdfInputCompact" accept="application/pdf" class="d-none">
    </div>
    
    <div class="input-group mb-2">
      <span class="input-group-text">DOI:</span>
      <input type="text" class="form-control" id="doiCompact" value="' . htmlspecialchars($this->doi) . '">
    </div>
    
    <button onclick="modifierPDFCompact()" class="btn btn-primary btn-sm w-100" id="modifyCompactBtn">
      <i class="bi bi-magic"></i> Modifier PDF
    </button>
    
    <div id="resultCompact" class="mt-2"></div>
  </div>
  
  <script>
    async function modifierPDFCompact() {
      const pdfFile = document.getElementById("pdfInputCompact").files[0];
      const doi = document.getElementById("doiCompact").value;
      
      if (!pdfFile || !doi) {
        alert("Veuillez sélectionner un PDF et entrer le DOI.");
        return;
      }
      
      const btn = document.getElementById("modifyCompactBtn");
      btn.disabled = true;
      btn.innerHTML = \'<i class="bi bi-hourglass-split"></i> Modification...\';
      
      try {
        const reader = new FileReader();
        reader.readAsArrayBuffer(pdfFile);
        
        reader.onload = async function() {
          const pdfDoc = await PDFLib.PDFDocument.load(reader.result);
          const pages = pdfDoc.getPages();
          const firstPage = pages[0];
          const { width, height } = firstPage.getSize();
          
          // Ajouter le DOI
          firstPage.drawText(`DOI: ${doi}`, {
            x: width - 250,
            y: height - 25,
            size: 10,
            color: PDFLib.rgb(0, 0, 0.8)
          });
          
          const modifiedPdfBytes = await pdfDoc.save();
          const blob = new Blob([modifiedPdfBytes], { type: "application/pdf" });
          
          // Télécharger
          const url = URL.createObjectURL(blob);
          const a = document.createElement("a");
          a.href = url;
          a.download = pdfFile.name.replace(".pdf", "_avec_DOI.pdf");
          a.click();
          URL.revokeObjectURL(url);
          
          document.getElementById("resultCompact").innerHTML = 
            \'<div class="alert alert-success alert-sm mt-2">✅ PDF modifié avec succès !</div>\';
        };
      } catch (error) {
        document.getElementById("resultCompact").innerHTML = 
          \'<div class="alert alert-danger alert-sm mt-2">❌ Erreur: \' + error.message + \'</div>\';
      }
      
      btn.disabled = false;
      btn.innerHTML = \'<i class="bi bi-magic"></i> Modifier PDF\';
    }
  </script>
</div>';

        return $html;
    }
    
    /**
     * Sauvegarde directe du fichier PDF modifié sur le serveur
     */
    public function saveModifiedPDF($modifiedPdfData, $newFileName = null) {
        if (!$newFileName) {
            $pathInfo = pathinfo($this->pdfPath);
            $newFileName = $pathInfo['filename'] . '_avec_DOI.' . $pathInfo['extension'];
        }
        
        $outputPath = $this->outputDir . '/' . $newFileName;
        
        if (file_put_contents($outputPath, $modifiedPdfData)) {
            return $outputPath;
        }
        
        return false;
    }
    
    /**
     * Génère les métadonnées complètes pour le PDF modifié
     */
    public function generateMetadata() {
        return [
            'doi' => $this->doi,
            'original_file' => basename($this->pdfPath),
            'modification_date' => date('Y-m-d H:i:s'),
            'url' => $this->articleData['url'] ?? '',
            'title' => $this->articleData['title'] ?? '',
            'authors' => $this->articleData['authors'] ?? '',
            'crossref_url' => 'https://doi.org/' . $this->doi,
            'method' => 'direct_modification_pdf_lib',
            'version' => '2.0'
        ];
    }
}

/**
 * Fonction utilitaire pour générer rapidement l'interface d'injection DOI
 */
function genererInterfaceInjectionDOI($pdfPath, $doi, $articleData = [], $compact = false) {
    $adder = new PDFDOIAdderAdvanced($pdfPath, $doi, $articleData);
    
    if ($compact) {
        return $adder->generateCompactInterface();
    } else {
        return $adder->generateDOIInjectionInterface();
    }
}

/**
 * Fonction pour générer une page complète d'injection DOI
 */
function genererPageInjectionDOI($doi, $articleData = []) {
    $adder = new PDFDOIAdderAdvanced('', $doi, $articleData);
    return $adder->generateDOIInjectionInterface();
}
?> 
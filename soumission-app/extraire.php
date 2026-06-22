<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Extraction d'Articles PDF - Congo-Afrique</title>
  <script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 20px;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      background: white;
      border-radius: 20px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
      overflow: hidden;
    }

    .header {
      background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
      color: white;
      padding: 30px;
      text-align: center;
    }

    .header h1 {
      font-size: 2.5em;
      margin-bottom: 10px;
      font-weight: 300;
    }

    .header p {
      font-size: 1.1em;
      opacity: 0.9;
    }

    .content {
      padding: 40px;
    }

    .upload-section {
      background: #f8f9fa;
      border-radius: 15px;
      padding: 30px;
      margin-bottom: 30px;
      border: 2px dashed #dee2e6;
      transition: all 0.3s ease;
    }

    .upload-section:hover {
      border-color: #667eea;
      background: #f0f2ff;
    }

    .file-input-wrapper {
      position: relative;
      display: inline-block;
      width: 100%;
    }

    .file-input {
      position: absolute;
      opacity: 0;
      width: 100%;
      height: 100%;
      cursor: pointer;
    }

    .file-input-label {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 40px;
      background: white;
      border-radius: 10px;
      border: 2px dashed #667eea;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .file-input-label:hover {
      background: #f8f9ff;
      transform: translateY(-2px);
    }

    .file-input-label i {
      font-size: 3em;
      color: #667eea;
      margin-bottom: 15px;
    }

    .file-input-label span {
      font-size: 1.2em;
      color: #495057;
      font-weight: 500;
    }

    .selected-file {
      margin-top: 20px;
      padding: 15px;
      background: #e8f5e8;
      border-radius: 10px;
      border-left: 4px solid #28a745;
    }

    .articles-section {
      margin-bottom: 30px;
    }

    .section-title {
      font-size: 1.5em;
      color: #2c3e50;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .article-block {
      background: white;
      border: 1px solid #e9ecef;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 20px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
    }

    .article-block:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }

    .article-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .article-title {
      font-size: 1.3em;
      color: #2c3e50;
      font-weight: 600;
    }

    .remove-btn {
      background: #dc3545;
      color: white;
      border: none;
      border-radius: 50%;
      width: 35px;
      height: 35px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .remove-btn:hover {
      background: #c82333;
      transform: scale(1.1);
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 20px;
      margin-bottom: 15px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
    }

    .form-group label {
      font-weight: 600;
      color: #495057;
      margin-bottom: 8px;
    }

    .form-control {
      padding: 12px 15px;
      border: 2px solid #e9ecef;
      border-radius: 8px;
      font-size: 1em;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      outline: none;
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .btn {
      padding: 12px 25px;
      border: none;
      border-radius: 8px;
      font-size: 1em;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .btn-success {
      background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
      color: white;
    }

    .btn-success:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
    }

    .btn-danger {
      background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
      color: white;
    }

    .btn-danger:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
    }

    .actions {
      display: flex;
      gap: 15px;
      margin-top: 30px;
      flex-wrap: wrap;
    }

    .history-section {
      background: #f8f9fa;
      border-radius: 15px;
      padding: 30px;
      margin-top: 30px;
    }

    .history-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .history-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    }

    .history-table th,
    .history-table td {
      padding: 15px;
      text-align: left;
      border-bottom: 1px solid #dee2e6;
    }

    .history-table th {
      background: #e9ecef;
      font-weight: 600;
      color: #495057;
    }

    .history-table tr:hover {
      background: #f8f9fa;
    }

    .status-badge {
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 0.85em;
      font-weight: 600;
    }

    .status-success {
      background: #d4edda;
      color: #155724;
    }

    .status-error {
      background: #f8d7da;
      color: #721c24;
    }

    .loading {
      display: none;
      text-align: center;
      padding: 20px;
    }

    .spinner {
      border: 4px solid #f3f3f3;
      border-top: 4px solid #667eea;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      animation: spin 1s linear infinite;
      margin: 0 auto 15px;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    .alert {
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .alert-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    .empty-history {
      text-align: center;
      padding: 40px;
      color: #6c757d;
    }

    .empty-history i {
      font-size: 3em;
      margin-bottom: 15px;
      opacity: 0.5;
    }

    @media (max-width: 768px) {
      .form-row {
        grid-template-columns: 1fr;
      }
      
      .actions {
        flex-direction: column;
      }
      
      .header h1 {
        font-size: 2em;
      }

      .history-table {
        font-size: 0.9em;
      }

      .history-table th,
      .history-table td {
        padding: 10px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1><i class="fas fa-file-pdf"></i> Extraction d'Articles PDF</h1>
      <p>Extrayez facilement plusieurs articles depuis un seul fichier PDF</p>
    </div>

    <div class="content">
      <!-- Section Upload -->
      <div class="upload-section">
        <h2 class="section-title">
          <i class="fas fa-cloud-upload-alt"></i>
          Sélectionner le fichier PDF source
        </h2>
        
        <div class="file-input-wrapper">
          <input type="file" id="pdfInput" accept="application/pdf" class="file-input">
          <label for="pdfInput" class="file-input-label">
            <i class="fas fa-file-pdf"></i>
            <span>Cliquez pour sélectionner un fichier PDF</span>
          </label>
        </div>
        
        <div id="selectedFileInfo" class="selected-file" style="display: none;">
          <i class="fas fa-check-circle"></i>
          <span id="fileName"></span>
        </div>
      </div>

      <!-- Section Articles -->
      <div class="articles-section">
        <h2 class="section-title">
          <i class="fas fa-list"></i>
          Configuration des articles à extraire
        </h2>
        
        <!-- Mode de numérotation -->
        <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; margin-bottom: 20px; border-radius: 10px;">
          <h4 style="color: #856404; margin-bottom: 15px;">
            <i class="fas fa-cog"></i> 
            Mode de numérotation
          </h4>
          
          <div style="display: flex; gap: 20px; align-items: center; margin-bottom: 15px;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
              <input type="radio" name="pageMode" value="auto" checked style="margin: 0;">
              <span style="color: #856404; font-weight: 600;">Détection automatique</span>
            </label>
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
              <input type="radio" name="pageMode" value="normal" style="margin: 0;">
              <span style="color: #856404; font-weight: 600;">Pages normales (1, 2, 3...)</span>
            </label>
          </div>
          
          <div id="autoModeInfo" style="background: #e3f2fd; border-left: 4px solid #2196f3; padding: 15px; border-radius: 8px;">
            <h5 style="color: #1976d2; margin-bottom: 10px;">
              <i class="fas fa-info-circle"></i> Mode automatique
            </h5>
            <p style="color: #1565c0; margin: 0; font-size: 0.95em;">
              <strong>Exemple :</strong> Si vous voyez "866" en bas de la première page de votre article, 
              entrez "866" dans "Page de début". Si la dernière page affiche "870", entrez "870" dans "Page de fin".
            </p>
          </div>
          
          <div id="normalModeInfo" style="background: #e8f5e8; border-left: 4px solid #28a745; padding: 15px; border-radius: 8px; display: none;">
            <h5 style="color: #155724; margin-bottom: 10px;">
              <i class="fas fa-info-circle"></i> Mode pages normales
            </h5>
            <p style="color: #0f5132; margin: 0; font-size: 0.95em;">
              <strong>Exemple :</strong> Si votre article commence à la première page du PDF, entrez "1" dans "Page de début". 
              Si votre article se termine à la 5ème page du PDF, entrez "5" dans "Page de fin".
            </p>
          </div>
        </div>
        
        <div id="articlesContainer"></div>
        
        <div class="actions">
          <button class="btn btn-primary" onclick="addArticle()">
            <i class="fas fa-plus"></i>
            Ajouter un article
          </button>
          <button class="btn btn-success" onclick="extractArticles()">
            <i class="fas fa-download"></i>
            Extraire tous les articles
          </button>
        </div>
      </div>

      <!-- Section Historique -->
      <div class="history-section">
        <div class="history-header">
          <h2 class="section-title">
            <i class="fas fa-history"></i>
            Historique des extractions
          </h2>
          <button class="btn btn-danger" onclick="clearHistory()">
            <i class="fas fa-trash"></i>
            Effacer l'historique
          </button>
        </div>
        
        <div id="extractionHistory">
          <table class="history-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Nom du fichier</th>
                <th>Pages</th>
                <th>Dossier</th>
                <th>Statut</th>
              </tr>
            </thead>
            <tbody id="historyTableBody">
              <!-- L'historique sera chargé ici -->
            </tbody>
          </table>
          <div id="emptyHistory" class="empty-history" style="display: none;">
            <i class="fas fa-inbox"></i>
            <p>Aucune extraction effectuée pour le moment</p>
          </div>
        </div>
      </div>

      <!-- Loading -->
      <div id="loading" class="loading">
        <div class="spinner"></div>
        <p>Extraction en cours...</p>
      </div>
    </div>
  </div>

  <script>
    let articleIndex = 0;
    let extractionHistory = JSON.parse(localStorage.getItem('extractionHistory') || '[]');
    
    const articlesContainer = document.getElementById('articlesContainer');
    const pdfInput = document.getElementById('pdfInput');
    const selectedFileInfo = document.getElementById('selectedFileInfo');
    const fileName = document.getElementById('fileName');
    const loading = document.getElementById('loading');
    const historyTableBody = document.getElementById('historyTableBody');
    const emptyHistory = document.getElementById('emptyHistory');

    // Gestion du fichier sélectionné
    pdfInput.addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        fileName.textContent = `Fichier sélectionné: ${file.name}`;
        selectedFileInfo.style.display = 'block';
      }
    });

    function addArticle() {
      const div = document.createElement('div');
      div.classList.add('article-block');
      div.innerHTML = `
        <div class="article-header">
          <h3 class="article-title">Article ${articleIndex + 1}</h3>
          <button class="remove-btn" onclick="removeArticle(this)">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="name_${articleIndex}">Nom du fichier PDF</label>
            <input type="text" id="name_${articleIndex}" class="form-control" 
                   placeholder="ex: Article_Principal" value="Article_${articleIndex + 1}">
          </div>
          <div class="form-group">
            <label for="start_${articleIndex}">Page de début (numéro affiché)</label>
            <input type="number" id="start_${articleIndex}" class="form-control startPage" 
                   placeholder="ex: 18 (si la page affiche 18)" min="1">
          </div>
          <div class="form-group">
            <label for="end_${articleIndex}">Page de fin (numéro affiché)</label>
            <input type="number" id="end_${articleIndex}" class="form-control endPage" 
                   placeholder="ex: 25 (si la page affiche 25)" min="1">
          </div>
        </div>
      `;
      articlesContainer.appendChild(div);
      articleIndex++;
    }

    function removeArticle(button) {
      button.closest('.article-block').remove();
      updateArticleNumbers();
    }

    function updateArticleNumbers() {
      const blocks = document.querySelectorAll('.article-block');
      blocks.forEach((block, index) => {
        const title = block.querySelector('.article-title');
        title.textContent = `Article ${index + 1}`;
      });
    }

    async function extractArticles() {
      const pdfFile = document.getElementById('pdfInput').files[0];
      if (!pdfFile) {
        showAlert('Veuillez sélectionner un fichier PDF.', 'error');
        return;
      }

      const articleBlocks = document.querySelectorAll('.article-block');
      if (articleBlocks.length === 0) {
        showAlert('Veuillez ajouter au moins un article à extraire.', 'error');
        return;
      }

      // Récupérer le mode sélectionné
      const pageMode = document.querySelector('input[name="pageMode"]:checked').value;

      loading.style.display = 'block';

      try {
        let pageMapping = {};
        
        if (pageMode === 'auto') {
          // D'abord analyser le PDF pour détecter la numérotation
          pageMapping = await analyzePageNumbers(pdfFile);
        }
        
        const reader = new FileReader();
        reader.readAsArrayBuffer(pdfFile);

        reader.onload = async function () {
          const sourcePdf = await PDFLib.PDFDocument.load(reader.result);
          const totalPages = sourcePdf.getPageCount();
          
          // Créer le nom du dossier avec date et heure
          const now = new Date();
          const folderName = `extraction_${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}_${String(now.getHours()).padStart(2, '0')}-${String(now.getMinutes()).padStart(2, '0')}`;

          let successCount = 0;
          let errorCount = 0;

          for (let i = 0; i < articleBlocks.length; i++) {
            const block = articleBlocks[i];
            const name = block.querySelector('input[type="text"]').value || `Article_${i + 1}`;
            const startPageNumber = parseInt(block.querySelector('.startPage').value);
            const endPageNumber = parseInt(block.querySelector('.endPage').value);

            if (isNaN(startPageNumber) || isNaN(endPageNumber) || startPageNumber > endPageNumber) {
              showAlert(`Erreur dans l'article ${i + 1}. Vérifiez les numéros de pages.`, 'error');
              errorCount++;
              continue;
            }

            try {
              let startPhysicalIndex, endPhysicalIndex;
              
              if (pageMode === 'auto') {
                // Trouver les positions physiques correspondant aux numéros de pages réels
                startPhysicalIndex = pageMapping[startPageNumber];
                endPhysicalIndex = pageMapping[endPageNumber];
                
                if (startPhysicalIndex === undefined || endPhysicalIndex === undefined) {
                  showAlert(`Erreur dans l'article ${i + 1}. Les numéros de pages ${startPageNumber}-${endPageNumber} n'ont pas été trouvés dans le PDF.`, 'error');
                  errorCount++;
                  continue;
                }
              } else {
                // Mode pages normales : utiliser directement les numéros comme positions
                startPhysicalIndex = startPageNumber - 1; // Convertir en index 0
                endPhysicalIndex = endPageNumber - 1;     // Convertir en index 0
              }
              
              // Vérifier que les positions physiques sont valides
              if (startPhysicalIndex < 0 || endPhysicalIndex >= totalPages || startPhysicalIndex > endPhysicalIndex) {
                showAlert(`Erreur dans l'article ${i + 1}. Les numéros de pages ${startPageNumber}-${endPageNumber} dépassent la plage disponible (1-${totalPages}) ou sont invalides.`, 'error');
                errorCount++;
                continue;
              }

              const newPdf = await PDFLib.PDFDocument.create();
              const pages = await newPdf.copyPages(sourcePdf, Array.from({ length: endPhysicalIndex - startPhysicalIndex + 1 }, (_, k) => startPhysicalIndex + k));
              pages.forEach(p => newPdf.addPage(p));

              const pdfBytes = await newPdf.save();
              const blob = new Blob([pdfBytes], { type: 'application/pdf' });
              const url = URL.createObjectURL(blob);
              const a = document.createElement('a');
              a.href = url;
              a.download = `${folderName}/${name}_pages_${startPageNumber}-${endPageNumber}.pdf`;
              a.click();

              // Ajouter à l'historique
              const extraction = {
                id: Date.now() + i,
                date: new Date().toLocaleString('fr-FR'),
                fileName: name,
                pages: `${startPageNumber}-${endPageNumber}`,
                status: 'success',
                folder: folderName
              };
              extractionHistory.unshift(extraction);
              successCount++;
            } catch (error) {
              showAlert(`Erreur lors de l'extraction de l'article ${i + 1}: ${error.message}`, 'error');
              errorCount++;
            }
          }

          // Sauvegarder l'historique
          localStorage.setItem('extractionHistory', JSON.stringify(extractionHistory));
          
          // Mettre à jour l'affichage de l'historique
          updateHistoryDisplay();

          loading.style.display = 'none';

          if (successCount > 0) {
            showAlert(`${successCount} article(s) extrait(s) avec succès dans le dossier "${folderName}"`, 'success');
          }
        };
      } catch (error) {
        loading.style.display = 'none';
        showAlert(`Erreur lors du traitement: ${error.message}`, 'error');
      }
    }

    async function analyzePageNumbers(pdfFile) {
      try {
        // Configurer pdf.js
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        
        const arrayBuffer = await pdfFile.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({data: arrayBuffer}).promise;
        const totalPages = pdf.numPages;
        
        const pageMapping = {}; // { numéro_affiché: position_physique }
        
        // Analyser toutes les pages pour détecter les numéros
        for (let i = 1; i <= totalPages; i++) {
          const page = await pdf.getPage(i);
          const textContent = await page.getTextContent();
          const pageText = textContent.items.map(item => item.str).join(' ');
          
          // Chercher des numéros de page (patterns courants)
          const pageNumberPatterns = [
            /\b(\d{1,4})\b/g, // Numéros simples (1-4 chiffres)
            /page\s*(\d{1,4})/gi, // "Page 866"
            /(\d{1,4})\s*\/\s*\d{1,4}/g, // "866 / 1000"
            /(\d{1,4})\s*of\s*\d{1,4}/gi // "866 of 1000"
          ];
          
          let foundNumbers = [];
          pageNumberPatterns.forEach(pattern => {
            let match;
            while ((match = pattern.exec(pageText)) !== null) {
              const num = parseInt(match[1]);
              if (num > 0 && num < 10000) { // Numéros de page raisonnables
                foundNumbers.push(num);
              }
            }
          });
          
          if (foundNumbers.length > 0) {
            // Prendre le plus petit numéro trouvé sur cette page
            const pageNumber = Math.min(...foundNumbers);
            pageMapping[pageNumber] = i - 1; // Convertir en index 0
          }
        }
        
        // Afficher les informations de détection
        const detectedNumbers = Object.keys(pageMapping).map(Number).sort((a, b) => a - b);
        if (detectedNumbers.length > 0) {
          showAlert(`✅ Numérotation détectée : ${detectedNumbers.length} pages numérotées trouvées (${detectedNumbers[0]} à ${detectedNumbers[detectedNumbers.length-1]})`, 'success');
        } else {
          showAlert(`⚠️ Aucun numéro de page détecté. Vérifiez que votre PDF contient des numéros de page visibles.`, 'error');
        }
        
        return pageMapping;
      } catch (error) {
        showAlert(`Erreur lors de l'analyse de la numérotation : ${error.message}`, 'error');
        return {};
      }
    }

    function showAlert(message, type) {
      const alertDiv = document.createElement('div');
      alertDiv.className = `alert alert-${type}`;
      alertDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
        ${message}
      `;
      
      const content = document.querySelector('.content');
      content.insertBefore(alertDiv, content.firstChild);
      
      setTimeout(() => {
        alertDiv.remove();
      }, 5000);
    }

    function updateHistoryDisplay() {
      if (extractionHistory.length === 0) {
        historyTableBody.style.display = 'none';
        emptyHistory.style.display = 'block';
        return;
      }

      historyTableBody.style.display = 'table-row-group';
      emptyHistory.style.display = 'none';
      historyTableBody.innerHTML = '';

      extractionHistory.forEach(item => {
        const row = document.createElement('tr');
        row.innerHTML = `
          <td>${item.date}</td>
          <td>${item.fileName}</td>
          <td>${item.pages}</td>
          <td>${item.folder}</td>
          <td><span class="status-badge status-${item.status}">${item.status === 'success' ? 'Succès' : 'Erreur'}</span></td>
        `;
        historyTableBody.appendChild(row);
      });
    }

    function clearHistory() {
      if (confirm('Êtes-vous sûr de vouloir effacer tout l\'historique ?')) {
        extractionHistory = [];
        localStorage.removeItem('extractionHistory');
        updateHistoryDisplay();
        showAlert('Historique effacé avec succès', 'success');
      }
    }

    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
      addArticle();
      updateHistoryDisplay();
      
      // Gérer le changement de mode de numérotation
      const pageModeInputs = document.querySelectorAll('input[name="pageMode"]');
      pageModeInputs.forEach(input => {
        input.addEventListener('change', function() {
          const autoModeInfo = document.getElementById('autoModeInfo');
          const normalModeInfo = document.getElementById('normalModeInfo');
          
          if (this.value === 'auto') {
            autoModeInfo.style.display = 'block';
            normalModeInfo.style.display = 'none';
          } else {
            autoModeInfo.style.display = 'none';
            normalModeInfo.style.display = 'block';
          }
        });
      });
    });
  </script>
</body>
</html>

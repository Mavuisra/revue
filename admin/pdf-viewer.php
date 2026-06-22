<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('HTTP/1.0 403 Forbidden');
    exit('Accès refusé');
}

// Récupérer le chemin du fichier
$file = $_GET['file'] ?? '';
if (empty($file)) {
    header('HTTP/1.0 404 Not Found');
    exit('Fichier non trouvé');
}

// Sécuriser le chemin du fichier
$file = basename($file);
$file_path = __DIR__ . '/../uploads/articles/' . $file;

// Vérifier si le fichier existe
if (!file_exists($file_path)) {
    header('HTTP/1.0 404 Not Found');
    exit('Fichier non trouvé');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecteur PDF</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        #pdf-container {
            width: 100%;
            height: 100vh;
            overflow: auto;
        }
        #pdf-viewer {
            width: 100%;
            height: 100%;
        }
        .pdf-page {
            margin: 0 auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>
    <div id="pdf-container">
        <canvas id="pdf-viewer"></canvas>
    </div>

    <script>
        // Configuration de PDF.js
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        // Charger le PDF
        const loadPDF = async () => {
            try {
                const loadingTask = pdfjsLib.getDocument('<?php echo $file_path; ?>');
                const pdf = await loadingTask.promise;
                
                // Afficher la première page
                const page = await pdf.getPage(1);
                const scale = 1.5;
                const viewport = page.getViewport({ scale });

                // Préparer le canvas
                const canvas = document.getElementById('pdf-viewer');
                const context = canvas.getContext('2d');
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                // Rendre la page
                const renderContext = {
                    canvasContext: context,
                    viewport: viewport
                };
                await page.render(renderContext).promise;

                // Ajouter les contrôles de navigation
                const controls = document.createElement('div');
                controls.style.position = 'fixed';
                controls.style.bottom = '20px';
                controls.style.left = '50%';
                controls.style.transform = 'translateX(-50%)';
                controls.style.backgroundColor = 'rgba(255,255,255,0.8)';
                controls.style.padding = '10px';
                controls.style.borderRadius = '5px';
                controls.style.boxShadow = '0 0 10px rgba(0,0,0,0.2)';

                const prevButton = document.createElement('button');
                prevButton.textContent = 'Précédent';
                prevButton.onclick = () => changePage(-1);
                controls.appendChild(prevButton);

                const pageInfo = document.createElement('span');
                pageInfo.style.margin = '0 10px';
                pageInfo.textContent = `Page 1 sur ${pdf.numPages}`;
                controls.appendChild(pageInfo);

                const nextButton = document.createElement('button');
                nextButton.textContent = 'Suivant';
                nextButton.onclick = () => changePage(1);
                controls.appendChild(nextButton);

                document.body.appendChild(controls);

                // Fonction pour changer de page
                let currentPage = 1;
                async function changePage(delta) {
                    const newPage = currentPage + delta;
                    if (newPage >= 1 && newPage <= pdf.numPages) {
                        currentPage = newPage;
                        const page = await pdf.getPage(currentPage);
                        const viewport = page.getViewport({ scale });
                        
                        canvas.height = viewport.height;
                        canvas.width = viewport.width;
                        
                        const renderContext = {
                            canvasContext: context,
                            viewport: viewport
                        };
                        await page.render(renderContext).promise;
                        
                        pageInfo.textContent = `Page ${currentPage} sur ${pdf.numPages}`;
                    }
                }
            } catch (error) {
                console.error('Erreur lors du chargement du PDF:', error);
                document.body.innerHTML = '<div style="text-align: center; padding: 20px;">Erreur lors du chargement du PDF</div>';
            }
        };

        // Charger le PDF au chargement de la page
        window.onload = loadPDF;
    </script>
</body>
</html> 
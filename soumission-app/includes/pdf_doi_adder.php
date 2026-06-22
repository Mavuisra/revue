<?php
/**
 * Script pour ajouter automatiquement le DOI au PDF
 * Utilise FPDF ou une approche alternative selon la disponibilité
 */

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

class PDFDOIAdder {
    private $pdfPath;
    private $doi;
    
    public function __construct($pdfPath, $doi) {
        $this->pdfPath = $pdfPath;
        $this->doi = $doi;
    }
    
    /**
     * Ajoute le DOI au PDF et retourne le chemin du fichier modifié
     */
    public function addDOIToPDF() {
        try {
            // Essayer d'abord avec FPDF si disponible
            if (class_exists('FPDF')) {
                return $this->addDOIWithFPDF();
            }
            
            // Sinon, utiliser l'approche alternative
            return $this->addDOIAlternative();
            
        } catch (Exception $e) {
            error_log("Erreur ajout DOI au PDF: " . $e->getMessage());
            return $this->addDOIAlternative();
        }
    }
    
    /**
     * Approche avec FPDF (si disponible)
     */
    private function addDOIWithFPDF() {
        try {
            // Essayer d'ajouter le DOI directement dans le PDF
            return $this->addDOIVisuallyToPDF();
        } catch (Exception $e) {
            error_log("Erreur FPDF: " . $e->getMessage());
            return $this->addDOIAlternative();
        }
    }
    
    /**
     * Approche alternative : créer un fichier avec DOI dans le nom
     */
    private function addDOIAlternative() {
        $outputPath = $this->createPDFWithDOIName();
        $this->createDOIMetadataFile();
        return $outputPath;
    }
    
    /**
     * Crée une copie du PDF avec le DOI dans le nom de fichier
     */
    private function createPDFWithDOIName() {
        $pathInfo = pathinfo($this->pdfPath);
        $doiClean = str_replace(['/', '.'], ['_', '_'], $this->doi);
        $outputPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_DOI_' . $doiClean . '.pdf';
        
        if (copy($this->pdfPath, $outputPath)) {
            return $outputPath;
        }
        
        return false;
    }
    
    /**
     * Crée un fichier de métadonnées avec les informations du DOI
     */
    private function createDOIMetadataFile() {
        $pathInfo = pathinfo($this->pdfPath);
        $metadataPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_DOI_metadata.txt';
        
        $metadata = [
            'DOI' => $this->doi,
            'Date_ajout' => date('Y-m-d H:i:s'),
            'URL_Crossref' => 'https://doi.org/' . $this->doi,
            'Fichier_original' => basename($this->pdfPath),
            'Note' => 'Ce fichier contient les métadonnées du DOI ajouté au PDF'
        ];
        
        $content = "=== MÉTADONNÉES DOI ===\n\n";
        foreach ($metadata as $key => $value) {
            $content .= "$key: $value\n";
        }
        $content .= "\n=== INSTRUCTIONS ===\n";
        $content .= "1. Le DOI a été ajouté au nom du fichier PDF\n";
        $content .= "2. Vous pouvez vérifier le DOI sur: https://doi.org/{$this->doi}\n";
        $content .= "3. Le fichier PDF original est conservé\n";
        
        file_put_contents($metadataPath, $content);
        
        return $metadataPath;
    }
    
    /**
     * Génère un aperçu HTML du PDF avec DOI
     */
    public function generateHTMLPreview() {
        $outputPath = $this->addDOIToPDF();
        if (!$outputPath) {
            return false;
        }
        
        $html = "<div style='border: 2px solid #28a745; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
        $html .= "<h4>📄 PDF avec DOI généré</h4>";
        $html .= "<p><strong>DOI :</strong> <code>{$this->doi}</code></p>";
        $html .= "<p><strong>Fichier :</strong> " . basename($outputPath) . "</p>";
        $html .= "<p><strong>Vérifier le DOI :</strong> <a href='https://doi.org/{$this->doi}' target='_blank'>https://doi.org/{$this->doi}</a></p>";
        $html .= "<a href='$outputPath' download style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;'>⬇️ Télécharger le PDF avec DOI</a>";
        $html .= "</div>";
        
        return $html;
    }
    
    /**
     * Ajoute le DOI visuellement dans le PDF
     */
    private function addDOIVisuallyToPDF() {
        // Vérifier si FPDF est disponible
        if (!class_exists('FPDF')) {
            // Essayer avec une approche alternative
            return $this->addDOIVisuallyAlternative();
        }
        
        // Approche avec FPDF
        return $this->addDOIVisuallyWithFPDF();
    }
    
    /**
     * Approche alternative pour ajouter le DOI visuellement
     */
    private function addDOIVisuallyAlternative() {
        // Utiliser des outils système si disponibles
        if ($this->hasPDFTools()) {
            return $this->addDOIVisuallyWithPDFTools();
        }
        
        // Fallback : copie avec DOI dans le nom + métadonnées
        return $this->addDOIAlternative();
    }
    
    /**
     * Vérifie si des outils PDF sont disponibles
     */
    private function hasPDFTools() {
        // Vérifier si pdftk est disponible
        $output = shell_exec('which pdftk 2>/dev/null');
        return !empty($output);
    }
    
    /**
     * Ajoute le DOI avec des outils système (pdftk, etc.)
     */
    private function addDOIVisuallyWithPDFTools() {
        $outputPath = $this->createPDFWithDOIName();
        
        // Créer un fichier temporaire avec le DOI
        $tempTextFile = tempnam(sys_get_temp_dir(), 'doi_');
        $doiText = "DOI: {$this->doi}\nDate: " . date('Y-m-d H:i:s');
        file_put_contents($tempTextFile, $doiText);
        
        // Essayer d'ajouter le texte au PDF avec pdftk
        $command = "pdftk \"{$this->pdfPath}\" stamp \"$tempTextFile\" output \"$outputPath\"";
        exec($command, $output, $returnCode);
        
        // Nettoyer le fichier temporaire
        unlink($tempTextFile);
        
        if ($returnCode === 0 && file_exists($outputPath)) {
            $this->createDOIMetadataFile();
            return $outputPath;
        }
        
        // Si pdftk échoue, utiliser l'approche alternative
        return $this->addDOIAlternative();
    }
    
    /**
     * Ajoute le DOI avec FPDF
     */
    private function addDOIVisuallyWithFPDF() {
        // Nécessite FPDF et FPDI
        if (!class_exists('FPDF')) {
            return $this->addDOIVisuallyAlternative();
        }
        if (!class_exists('setasign\Fpdi\Fpdi')) {
            // FPDI est nécessaire pour importer un PDF existant
        return $this->addDOIVisuallyAlternative();
        }
        // Chemin du PDF original
        $src = $this->pdfPath;
        $pathInfo = pathinfo($src);
        $doiClean = str_replace(['/', '.'], ['_', '_'], $this->doi);
        $outputPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_DOI_' . $doiClean . '.pdf';

        // Importer le PDF existant et ajouter le DOI en haut à droite
        $pdf = new \setasign\Fpdi\Fpdi();
        $pageCount = $pdf->setSourceFile($src);
        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $tplIdx = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($tplIdx);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplIdx);
            // Ajouter le DOI uniquement sur la première page
            if ($pageNo === 1) {
                $pdf->SetFont('Arial', '', 14);
                $pdf->SetTextColor(100, 100, 100);
                $margin = 8;
                $text = 'DOI: ' . $this->doi;
                $textWidth = $pdf->GetStringWidth($text);
                $x = $size['width'] - $textWidth - $margin;
                $y = 10; // 10 points du haut
                $pdf->SetXY($x, $y);
                $pdf->Cell($textWidth, 5, $text, 0, 0, 'R');
            }
        }
        $pdf->Output($outputPath, 'F');
        $this->createDOIMetadataFile();
        return $outputPath;
    }
}

/**
 * Classe alternative qui utilise PDF-lib JavaScript côté serveur
 */
class PDFDOIAdderJS {
    private $pdfPath;
    private $doi;

    public function __construct($pdfPath, $doi) {
        $this->pdfPath = $pdfPath;
        $this->doi = $doi;
    }

    /**
     * Injecte le DOI dans le PDF en utilisant une approche JavaScript simulée
     */
    public function addDOIToPDF() {
        try {
            // Créer un fichier temporaire HTML avec le JavaScript
            $tempHtmlFile = tempnam(sys_get_temp_dir(), 'pdf_doi_') . '.html';
            $pdfBase64 = base64_encode(file_get_contents($this->pdfPath));
            
            $pathInfo = pathinfo($this->pdfPath);
            $outputPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_with_doi.pdf';
            
            $htmlContent = $this->generateJavaScriptInjector($pdfBase64, $this->doi, $outputPath);
            file_put_contents($tempHtmlFile, $htmlContent);
            
            // Utiliser Node.js ou un navigateur headless pour exécuter le JavaScript
            if ($this->executeJavaScript($tempHtmlFile, $outputPath)) {
                unlink($tempHtmlFile);
                return $outputPath;
            }
            
            // Fallback vers la méthode FPDF si JavaScript échoue
            unlink($tempHtmlFile);
            return $this->fallbackToFPDF();
            
        } catch (Exception $e) {
            error_log("Erreur PDFDOIAdderJS: " . $e->getMessage());
            return $this->fallbackToFPDF();
        }
    }

    /**
     * Génère le code HTML avec JavaScript pour injecter le DOI
     */
    private function generateJavaScriptInjector($pdfBase64, $doi, $outputPath) {
        return "
<!DOCTYPE html>
<html>
<head>
    <script src='https://unpkg.com/pdf-lib/dist/pdf-lib.min.js'></script>
</head>
<body>
<script>
async function injectDOI() {
    try {
        // Décoder le PDF depuis base64
        const pdfBytes = Uint8Array.from(atob('$pdfBase64'), c => c.charCodeAt(0));
        const pdfDoc = await PDFLib.PDFDocument.load(pdfBytes);
        
        const pages = pdfDoc.getPages();
        const firstPage = pages[0];
        const { width, height } = firstPage.getSize();
        
        // Ajouter le DOI en haut à droite de la première page
        firstPage.drawText('DOI: $doi', {
            x: width - 250,
            y: height - 30,
            size: 14,
            color: PDFLib.rgb(0.4, 0.4, 0.4)
        });
        
        const modifiedPdfBytes = await pdfDoc.save();
        
        // Convertir en base64 pour le retour
        const base64 = btoa(String.fromCharCode(...modifiedPdfBytes));
        
        // Envoyer le résultat au serveur
        fetch('save_modified_pdf.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pdf_base64: base64,
                output_path: '$outputPath'
            })
        }).then(() => {
            console.log('PDF modifié sauvegardé');
            window.close();
        });
        
    } catch (error) {
        console.error('Erreur:', error);
        // Signal d'échec
        fetch('save_modified_pdf.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ error: error.message })
        });
    }
}

// Exécuter automatiquement
injectDOI();
</script>
</body>
</html>";
    }

    /**
     * Exécute le JavaScript via un navigateur headless ou Node.js
     */
    private function executeJavaScript($htmlFile, $outputPath) {
        // Créer le script de sauvegarde temporaire
        $saveScript = __DIR__ . '/save_modified_pdf.php';
        if (!file_exists($saveScript)) {
            $this->createSaveScript($saveScript);
        }
        
        // Tenter d'exécuter avec différents outils
        $commands = [
            "node -e \"require('playwright').chromium.launch().then(async browser => { const page = await browser.newPage(); await page.goto('file://$htmlFile'); await page.waitForTimeout(5000); await browser.close(); })\"",
            "chromium-browser --headless --no-sandbox --run-all-compositor-stages-before-draw --dump-dom file://$htmlFile > /dev/null 2>&1",
            "google-chrome --headless --no-sandbox --run-all-compositor-stages-before-draw --dump-dom file://$htmlFile > /dev/null 2>&1"
        ];
        
        foreach ($commands as $command) {
            exec($command, $output, $returnCode);
            if ($returnCode === 0 && file_exists($outputPath)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Crée le script de sauvegarde PHP temporaire
     */
    private function createSaveScript($scriptPath) {
        $script = '<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = json_decode(file_get_contents("php://input"), true);
    
    if (isset($input["error"])) {
        error_log("Erreur JavaScript PDF: " . $input["error"]);
        exit;
    }
    
    if (isset($input["pdf_base64"]) && isset($input["output_path"])) {
        $pdfData = base64_decode($input["pdf_base64"]);
        file_put_contents($input["output_path"], $pdfData);
        echo json_encode(["success" => true]);
    }
}
?>';
        file_put_contents($scriptPath, $script);
    }

    /**
     * Fallback vers FPDF si JavaScript échoue
     */
    private function fallbackToFPDF() {
        $fpdfAdder = new PDFDOIAdder($this->pdfPath, $this->doi);
        return $fpdfAdder->addDOIToPDF();
    }
}

/**
 * Fonction utilitaire améliorée qui tente JavaScript puis FPDF
 */
function ajouterDOIAuPDF_Hybrid($pdfPath, $doi) {
    // Tenter d'abord avec JavaScript
    $jsAdder = new PDFDOIAdderJS($pdfPath, $doi);
    $result = $jsAdder->addDOIToPDF();
    
    if ($result && file_exists($result)) {
        return $result;
    }
    
    // Fallback vers FPDF
    $fpdfAdder = new PDFDOIAdder($pdfPath, $doi);
    return $fpdfAdder->addDOIToPDF();
}

/**
 * Fonction utilitaire pour ajouter le DOI au PDF
 */
function ajouterDOIAuPDF($pdfPath, $doi) {
    return ajouterDOIAuPDF_Hybrid($pdfPath, $doi);
}

/**
 * Fonction utilitaire pour générer l'aperçu HTML
 */
function genererApercuPDFAvecDOI($pdfPath, $doi) {
    $adder = new PDFDOIAdder($pdfPath, $doi);
    return $adder->generateHTMLPreview();
}
?> 
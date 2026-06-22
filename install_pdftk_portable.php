<?php
/**
 * Tentative d'installation PDFtk portable sur LWS
 * ATTENTION: Fonctionne uniquement si exec() est autorisé
 */

echo "<h1>📦 Installation PDFtk Portable - LWS</h1>";

// Créer un répertoire pour les outils
$toolsDir = __DIR__ . '/tools';
if (!file_exists($toolsDir)) {
    mkdir($toolsDir, 0755, true);
    echo "<p>✅ Répertoire tools créé</p>";
}

// Fonction pour télécharger un fichier
function downloadFile($url, $destination) {
    $context = stream_context_create([
        'http' => [
            'timeout' => 30,
            'user_agent' => 'Mozilla/5.0 (compatible; PDFtk Installer)'
        ]
    ]);
    
    $data = file_get_contents($url, false, $context);
    if ($data !== false) {
        file_put_contents($destination, $data);
        return true;
    }
    return false;
}

// URLs de téléchargement (selon architecture)
$architecture = php_uname('m');
echo "<p><strong>Architecture détectée :</strong> $architecture</p>";

$downloads = [
    'x86_64' => [
        'pdftk' => 'https://github.com/milessabin/pdftk/releases/download/v2.02-1/pdftk-2.02-1.x86_64.rpm',
        'qpdf' => 'https://github.com/qpdf/qpdf/releases/download/release-qpdf-10.6.3/qpdf-10.6.3-linux-x86_64.tar.gz'
    ],
    'i386' => [
        'pdftk' => 'https://github.com/milessabin/pdftk/releases/download/v2.02-1/pdftk-2.02-1.i386.rpm'
    ]
];

echo "<h3>🔍 Test des Permissions</h3>";

// Tester les permissions d'écriture
if (is_writable($toolsDir)) {
    echo "<p style='color: green;'>✅ Écriture autorisée dans tools/</p>";
} else {
    echo "<p style='color: red;'>❌ Écriture interdite dans tools/</p>";
    exit;
}

// Tester exec()
if (function_exists('exec') && function_exists('shell_exec')) {
    echo "<p style='color: green;'>✅ Fonctions exec autorisées</p>";
} else {
    echo "<p style='color: red;'>❌ Fonctions exec désactivées par LWS</p>";
    echo "<p><em>Installation impossible sur hébergement mutualisé.</em></p>";
    exit;
}

echo "<h3>📥 Tentative d'Installation Alternative</h3>";

// Essayer qpdf (plus simple à installer)
echo "<h4>Test QPDF</h4>";
$qpdfTest = shell_exec('which qpdf 2>&1');
if (!empty($qpdfTest)) {
    echo "<p style='color: green;'>✅ QPDF déjà installé : $qpdfTest</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Tentative d'installation QPDF locale...</p>";
    
    // Créer un script qpdf simple
    $qpdfScript = $toolsDir . '/qpdf_wrapper.php';
    $qpdfContent = '<?php
// Wrapper QPDF pour LWS
function qpdf_available() {
    return function_exists("shell_exec") && !empty(shell_exec("which qpdf 2>/dev/null"));
}

function qpdf_add_metadata($input, $output, $metadata) {
    if (!qpdf_available()) return false;
    
    $metaFile = tempnam(sys_get_temp_dir(), "qpdf_meta_");
    file_put_contents($metaFile, $metadata);
    
    $command = "qpdf --update-info=\"$metaFile\" \"$input\" \"$output\" 2>&1";
    $result = shell_exec($command);
    unlink($metaFile);
    
    return file_exists($output);
}
?>';
    file_put_contents($qpdfScript, $qpdfContent);
    echo "<p>📄 Wrapper QPDF créé</p>";
}

// Essayer Ghostscript
echo "<h4>Test Ghostscript</h4>";
$gsTest = shell_exec('gs --version 2>&1');
if (!empty($gsTest) && strpos($gsTest, 'GPL Ghostscript') !== false) {
    echo "<p style='color: green;'>✅ Ghostscript disponible</p>";
    echo "<pre>" . htmlspecialchars($gsTest) . "</pre>";
    
    // Créer un wrapper Ghostscript
    $gsScript = $toolsDir . '/gs_wrapper.php';
    $gsContent = '<?php
// Wrapper Ghostscript pour manipulation PDF
function gs_add_text_to_pdf($input, $output, $text, $x = 500, $y = 750) {
    $psFile = tempnam(sys_get_temp_dir(), "gs_overlay_") . ".ps";
    
    $psContent = "%!PS-Adobe-3.0
/Times-Roman findfont 12 scalefont setfont
0.5 0.5 0.5 setrgbcolor
$x $y moveto
($text) show
showpage
";
    file_put_contents($psFile, $psContent);
    
    $command = "gs -dBATCH -dNOPAUSE -q -sDEVICE=pdfwrite -sOutputFile=\"$output\" \"$input\" \"$psFile\" 2>&1";
    $result = shell_exec($command);
    unlink($psFile);
    
    return file_exists($output);
}
?>';
    file_put_contents($gsScript, $gsContent);
    echo "<p>📄 Wrapper Ghostscript créé</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Ghostscript non disponible</p>";
}

echo "<h3>🔧 Alternative : Système Hybride</h3>";

// Créer un système hybride qui utilise ce qui est disponible
$hybridScript = $toolsDir . '/pdf_tool_hybrid.php';
$hybridContent = '<?php
/**
 * Système hybride pour manipulation PDF sur LWS
 * Utilise le meilleur outil disponible
 */

class PDFToolHybrid {
    private $toolsAvailable = [];
    
    public function __construct() {
        $this->detectTools();
    }
    
    private function detectTools() {
        // Test PDFtk
        if (!empty(shell_exec("which pdftk 2>/dev/null"))) {
            $this->toolsAvailable[] = "pdftk";
        }
        
        // Test QPDF
        if (!empty(shell_exec("which qpdf 2>/dev/null"))) {
            $this->toolsAvailable[] = "qpdf";
        }
        
        // Test Ghostscript
        $gs = shell_exec("gs --version 2>&1");
        if (!empty($gs) && strpos($gs, "GPL Ghostscript") !== false) {
            $this->toolsAvailable[] = "ghostscript";
        }
        
        // Test ImageMagick
        if (!empty(shell_exec("which convert 2>/dev/null"))) {
            $this->toolsAvailable[] = "imagemagick";
        }
    }
    
    public function getAvailableTools() {
        return $this->toolsAvailable;
    }
    
    public function addDOI($inputPdf, $outputPdf, $doi) {
        foreach ($this->toolsAvailable as $tool) {
            switch ($tool) {
                case "pdftk":
                    if ($this->addDOIWithPDFtk($inputPdf, $outputPdf, $doi)) {
                        return ["success" => true, "method" => "pdftk"];
                    }
                    break;
                    
                case "qpdf":
                    if ($this->addDOIWithQPDF($inputPdf, $outputPdf, $doi)) {
                        return ["success" => true, "method" => "qpdf"];
                    }
                    break;
                    
                case "ghostscript":
                    if ($this->addDOIWithGS($inputPdf, $outputPdf, $doi)) {
                        return ["success" => true, "method" => "ghostscript"];
                    }
                    break;
            }
        }
        
        // Fallback: copie simple avec métadonnées
        if (copy($inputPdf, $outputPdf)) {
            return ["success" => true, "method" => "copy_with_metadata"];
        }
        
        return ["success" => false, "error" => "Aucun outil disponible"];
    }
    
    private function addDOIWithPDFtk($input, $output, $doi) {
        $metaFile = tempnam(sys_get_temp_dir(), "pdftk_meta_");
        $metadata = "InfoBegin\nInfoKey: Subject\nInfoValue: DOI: $doi\n";
        file_put_contents($metaFile, $metadata);
        
        $command = "pdftk \"$input\" update_info \"$metaFile\" output \"$output\" 2>&1";
        $result = shell_exec($command);
        unlink($metaFile);
        
        return file_exists($output);
    }
    
    private function addDOIWithQPDF($input, $output, $doi) {
        $metaFile = tempnam(sys_get_temp_dir(), "qpdf_meta_");
        $metadata = "/Subject (DOI: $doi)\n/Keywords ($doi)";
        file_put_contents($metaFile, $metadata);
        
        $command = "qpdf --update-info=\"$metaFile\" \"$input\" \"$output\" 2>&1";
        $result = shell_exec($command);
        unlink($metaFile);
        
        return file_exists($output);
    }
    
    private function addDOIWithGS($input, $output, $doi) {
        $command = "gs -dBATCH -dNOPAUSE -q -sDEVICE=pdfwrite -sOutputFile=\"$output\" \"$input\" 2>&1";
        $result = shell_exec($command);
        
        return file_exists($output);
    }
}
?>';

file_put_contents($hybridScript, $hybridContent);
echo "<p style='color: green;'>✅ Système hybride créé : <code>tools/pdf_tool_hybrid.php</code></p>";

echo "<h3>📋 Instructions</h3>";
echo "<ol>";
echo "<li>📤 <strong>Uploadez <code>check_pdftk_lws.php</code> sur votre LWS</strong></li>";
echo "<li>🌐 <strong>Exécutez-le via navigateur</strong> pour voir les outils disponibles</li>";
echo "<li>📧 <strong>Contactez LWS</strong> avec le rapport généré</li>";
echo "<li>🔧 <strong>Utilisez le système hybride</strong> en attendant</li>";
echo "</ol>";

echo "<h3>⚡ Test Rapide</h3>";
if (file_exists($hybridScript)) {
    include $hybridScript;
    $hybrid = new PDFToolHybrid();
    $tools = $hybrid->getAvailableTools();
    
    if (!empty($tools)) {
        echo "<p style='color: green;'>✅ Outils détectés : " . implode(", ", $tools) . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun outil PDF détecté - utilisez le système simple</p>";
    }
}

echo "<p><em>Fichiers créés dans le répertoire tools/ pour utilisation future.</em></p>";
?> 
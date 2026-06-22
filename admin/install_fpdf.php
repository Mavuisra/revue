<?php
// Créer le dossier fpdf s'il n'existe pas
$fpdf_dir = __DIR__ . '/../fpdf';
if (!file_exists($fpdf_dir)) {
    mkdir($fpdf_dir, 0777, true);
}

// URL de téléchargement de FPDF
$fpdf_url = 'http://www.fpdf.org/en/download/fpdf184.tgz';

// Télécharger FPDF
$temp_file = $fpdf_dir . '/fpdf.tgz';
if (file_put_contents($temp_file, file_get_contents($fpdf_url))) {
    // Extraire l'archive
    $phar = new PharData($temp_file);
    $phar->extractTo($fpdf_dir, null, true);
    
    // Supprimer le fichier temporaire
    unlink($temp_file);
    
    echo "FPDF a été installé avec succès !";
} else {
    echo "Erreur lors du téléchargement de FPDF.";
}
?> 
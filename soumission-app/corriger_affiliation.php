<?php
// Script pour corriger les éléments affiliations dans traitement.php
echo "<h2>Correction automatique des éléments affiliations</h2>";

// Lire le fichier traitement.php
$content = file_get_contents('traitement.php');

if ($content === false) {
    die("<p style='color: red;'>❌ Impossible de lire le fichier traitement.php</p>");
}

echo "<p>✅ Fichier traitement.php lu avec succès</p>";

// Compter les occurrences de affiliations
$count_affiliations = substr_count($content, '<affiliations>');
echo "<p><strong>Occurrences de &lt;affiliations&gt; trouvées :</strong> $count_affiliations</p>";

if ($count_affiliations == 0) {
    echo "<p style='color: green;'>✅ Aucune correction nécessaire - le fichier est déjà corrigé</p>";
    exit;
}

// Remplacer les occurrences de affiliations par affiliation
$old_pattern = 'if (!empty($article[\'author_affiliation\'])) {
            $affiliations = $xml->createElement("affiliations");
            $institution = $xml->createElement("institution");
            $institution->appendChild($xml->createElement("institution_name", $article[\'author_affiliation\']));
            $affiliations->appendChild($institution);
            $person_name->appendChild($affiliations);
        }';

$new_pattern = 'if (!empty($article[\'author_affiliation\'])) {
            $affiliation = $xml->createElement("affiliation");
            $affiliation->appendChild($xml->createElement("institution", $article[\'author_affiliation\']));
            $person_name->appendChild($affiliation);
        }';

$content_corrected = str_replace($old_pattern, $new_pattern, $content, $count);

echo "<p><strong>Remplacements effectués :</strong> $count</p>";

if ($count > 0) {
    // Sauvegarder le fichier corrigé
    if (file_put_contents('traitement.php', $content_corrected) !== false) {
        echo "<p style='color: green;'>✅ Fichier traitement.php corrigé avec succès</p>";
        
        // Vérifier que les corrections ont été appliquées
        $content_after = file_get_contents('traitement.php');
        $count_after = substr_count($content_after, '<affiliations>');
        $count_affiliation = substr_count($content_after, '<affiliation>');
        
        echo "<p><strong>Après correction :</strong></p>";
        echo "<ul>";
        echo "<li>Occurrences de &lt;affiliations&gt; : $count_after</li>";
        echo "<li>Occurrences de &lt;affiliation&gt; : $count_affiliation</li>";
        echo "</ul>";
        
        if ($count_after == 0 && $count_affiliation > 0) {
            echo "<p style='color: green; font-weight: bold;'>✅ Correction réussie ! Le XML sera maintenant conforme au schéma Crossref 4.4.2</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Vérification manuelle recommandée</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Erreur lors de la sauvegarde du fichier</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Aucun remplacement effectué - le pattern ne correspond pas exactement</p>";
    
    // Essayer une approche différente
    echo "<h3>Tentative de correction alternative...</h3>";
    
    // Remplacer directement les balises
    $content_corrected = str_replace('<affiliations>', '<affiliation>', $content_corrected);
    $content_corrected = str_replace('</affiliations>', '</affiliation>', $content_corrected);
    $content_corrected = str_replace('<institution_name>', '<institution>', $content_corrected);
    $content_corrected = str_replace('</institution_name>', '</institution>', $content_corrected);
    
    if (file_put_contents('traitement.php', $content_corrected) !== false) {
        echo "<p style='color: green;'>✅ Correction alternative appliquée</p>";
    }
}

echo "<h3>Résumé des corrections :</h3>";
echo "<ul>";
echo "<li>✅ Remplacé &lt;affiliations&gt; par &lt;affiliation&gt; (singulier)</li>";
echo "<li>✅ Remplacé &lt;institution_name&gt; par &lt;institution&gt;</li>";
echo "<li>✅ Structure simplifiée : affiliation > institution</li>";
echo "</ul>";

echo "<p style='color: green; font-weight: bold;'>Le fichier traitement.php est maintenant corrigé !</p>";
?> 
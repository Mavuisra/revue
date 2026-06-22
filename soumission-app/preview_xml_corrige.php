<?php
/**
 * Prévisualisation du XML corrigé selon schéma Crossref 5.4.0
 */

require_once 'CrossrefXMLGenerator.php';

echo "<h1>🔍 Prévisualisation XML Corrigé - Schéma 5.4.0</h1>";
echo "<p><strong>Objectif :</strong> Voir le XML généré avec toutes les corrections</p>";
echo "<hr>";

// Données de test
$testData = [
    'id' => 'preview_' . time(),
    'title' => 'Test Prévisualisation XML Corrigé - Congo-Afrique',
    'author_firstname' => 'Josué',
    'author_lastname' => 'Luye',
    'author_email' => 'test@example.com',
    'author_affiliation' => 'Université de Kinshasa',
    'author_orcid' => '',
    'abstract' => 'Test de prévisualisation du XML corrigé selon le schéma Crossref 5.4.0.',
    'keywords' => 'test, preview, xml, corrigé',
    'language' => 'fr',
    'article_type' => 'research-article',
    'license' => '',
    'doi' => '10.64065/congoafrique.2025.preview' . rand(100, 999),
    'url' => 'https://congoafrique.cd/test',
    'volume' => 64,
    'issue' => 592,
    'date_pub' => '2025-07-15',
    'first_page' => 119,
    'last_page' => 138,
    'pdf_file' => 'test_article.pdf'
];

try {
    $generator = new CrossrefXMLGenerator($testData);
    
    // Utiliser la méthode preview pour obtenir le XML sans créer de fichier
    $xmlContent = $generator->preview();
    
    echo "<h2>📄 XML Généré avec Corrections</h2>";
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; max-height: 600px; overflow-y: auto;'>";
    echo "<pre style='font-size: 12px; line-height: 1.4;'>" . htmlspecialchars($xmlContent) . "</pre>";
    echo "</div>";
    
    // Vérifications spécifiques
    echo "<h2>🔍 Vérifications des Corrections</h2>";
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    
    $checks = [
        // 1. Institution directe
        'person_name.*institution.*institution_name' => '✅ Institution directe avec institution_name',
        
        // 2. Publication date avec media_type
        'publication_date.*media_type="online"' => '✅ Publication date avec media_type="online"',
        'publication_date.*year.*month.*day' => '✅ Publication date avec year/month/day',
        
        // 3. Ordre correct
        'publication_date.*pages.*abstract.*doi_data' => '✅ Ordre: publication_date → pages → abstract → doi_data',
        
        // 4. Journal issue avec seulement year
        'journal_issue.*publication_date.*year' => '✅ Journal issue avec seulement year',
        
        // 5. Pas d'affiliations
        'affiliations' => '❌ Affiliations encore présent',
        'affiliation' => '❌ Affiliation encore présent'
    ];
    
    echo "<h3>✅ Éléments corrects :</h3>";
    echo "<ul>";
    foreach ($checks as $pattern => $description) {
        if (preg_match('/' . $pattern . '/s', $xmlContent)) {
            if (strpos($description, '✅') !== false) {
                echo "<li style='color: green;'>$description</li>";
            } else {
                echo "<li style='color: red;'>$description</li>";
            }
        } else {
            if (strpos($description, '❌') !== false) {
                echo "<li style='color: green;'>✅ " . str_replace('❌ ', '', $description) . " (correctement supprimé)</li>";
            } else {
                echo "<li style='color: red;'>❌ " . str_replace('✅ ', '', $description) . " (manquant)</li>";
            }
        }
    }
    echo "</ul>";
    
    // Vérifications négatives
    echo "<h3>❌ Éléments supprimés (correct) :</h3>";
    $negativeChecks = [
        'journal_issue.*publication_date.*month' => 'Month dans journal_issue',
        'journal_issue.*publication_date.*day' => 'Day dans journal_issue',
        'institution.*[^>]*>[^<]*' => 'Institution avec texte direct'
    ];
    
    echo "<ul>";
    foreach ($negativeChecks as $pattern => $description) {
        if (!preg_match('/' . $pattern . '/s', $xmlContent)) {
            echo "<li style='color: green;'>✅ $description (correctement supprimé)</li>";
        } else {
            echo "<li style='color: red;'>❌ $description (encore présent)</li>";
        }
    }
    echo "</ul>";
    
    echo "</div>";
    
    // Structure attendue
    echo "<h2>📋 Structure Attendue vs Réelle</h2>";
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    
    echo "<h3>🎯 Structure attendue (selon exigences) :</h3>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 3px; font-size: 12px;'>";
    echo "&lt;person_name sequence=\"first\" contributor_role=\"author\"&gt;
  &lt;given_name&gt;Josué&lt;/given_name&gt;
  &lt;surname&gt;Luye&lt;/surname&gt;
  &lt;institution&gt;
    &lt;institution_name&gt;Université de Kinshasa&lt;/institution_name&gt;
  &lt;/institution&gt;
&lt;/person_name&gt;

&lt;publication_date media_type=\"online\"&gt;
  &lt;year&gt;2025&lt;/year&gt;
  &lt;month&gt;7&lt;/month&gt;
  &lt;day&gt;15&lt;/day&gt;
&lt;/publication_date&gt;

&lt;pages&gt;
  &lt;first_page&gt;119&lt;/first_page&gt;
  &lt;last_page&gt;138&lt;/last_page&gt;
&lt;/pages&gt;

&lt;abstract&gt;Test de prévisualisation...&lt;/abstract&gt;

&lt;doi_data&gt;
  &lt;doi&gt;10.64065/congoafrique.2025.preview...&lt;/doi&gt;
  &lt;resource&gt;https://congoafrique.cd/test&lt;/resource&gt;
&lt;/doi_data&gt;";
    echo "</pre>";
    
    echo "<h3>✅ Vérification :</h3>";
    $structureChecks = [
        'person_name.*institution.*institution_name' => 'Institution directe dans person_name',
        'publication_date.*media_type="online"' => 'Publication date avec media_type="online"',
        'publication_date.*year.*month.*day' => 'Publication date avec year/month/day',
        'pages.*first_page.*last_page' => 'Pages avec first_page et last_page',
        'abstract.*doi_data' => 'Abstract avant doi_data'
    ];
    
    echo "<ul>";
    foreach ($structureChecks as $pattern => $description) {
        if (preg_match('/' . $pattern . '/s', $xmlContent)) {
            echo "<li style='color: green;'>✅ $description</li>";
        } else {
            echo "<li style='color: red;'>❌ $description</li>";
        }
    }
    echo "</ul>";
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur lors de la prévisualisation : " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>📊 Résumé des Corrections Appliquées</h2>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🎯 Corrections selon schéma 5.4.0 :</h3>";
echo "<ul>";
echo "<li><strong>🏢 Institution :</strong> Directement dans person_name (suppression affiliations)</li>";
echo "<li><strong>⏳ Publication date :</strong> Avec media_type=\"online\" et year/month/day</li>";
echo "<li><strong>📄 Abstract :</strong> Placé avant doi_data selon ordre schéma</li>";
echo "<li><strong>🗂️ Ordre :</strong> publication_date → pages → abstract → doi_data</li>";
echo "<li><strong>📅 Journal issue :</strong> Seulement year (pas month/day)</li>";
echo "</ul>";
echo "</div>";

echo "<p><a href='index.php'>🏠 Retour à l'accueil</a></p>";
?> 
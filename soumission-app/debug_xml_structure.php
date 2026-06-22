<?php
/**
 * Debug pour identifier l'élément month mal placé
 * Analyse détaillée de la structure XML générée
 */

require 'CrossrefXMLGenerator.php';

echo "<h2>🔍 Debug - Recherche de l'élément month mal placé</h2>";

// Données de test
$article = [
    'id' => time(),
    'title' => 'Test Debug - Recherche Month Mal Placé',
    'author_firstname' => 'Test',
    'author_lastname' => 'Debug',
    'author_email' => 'test@debug.com',
    'author_affiliation' => 'Université de Debug',
    'author_orcid' => '0000-0000-0000-0004',
    'keywords' => 'debug, month, xml',
    'language' => 'fr',
    'article_type' => 'research-article',
    'license' => 'CC-BY',
    'doi' => '10.64065/congoafrique.2025.' . rand(100, 999),
    'url' => 'https://congoafrique.cd/article/' . rand(100, 999),
    'volume' => 18,
    'issue' => 6,
    'date_pub' => '2025-08-25',
    'first_page' => 300,
    'last_page' => 320,
    'pdf_file' => 'test_debug.pdf'
];

try {
    $generator = new CrossrefXMLGenerator($article);
    $xmlFile = $generator->generate();
    
    echo "<p style='color: green;'>✅ XML généré : $xmlFile</p>";
    
    $xmlContent = file_get_contents($xmlFile);
    
    echo "<h3>🔍 Analyse détaillée de la structure :</h3>";
    
    // 1. Rechercher tous les éléments month
    $monthPositions = [];
    $pos = 0;
    while (($pos = strpos($xmlContent, '<month>', $pos)) !== false) {
        $monthPositions[] = $pos;
        $pos++;
    }
    
    echo "<h4>📍 Positions de tous les éléments &lt;month&gt; :</h4>";
    if (empty($monthPositions)) {
        echo "<p style='color: green;'>✅ Aucun élément &lt;month&gt; trouvé</p>";
    } else {
        echo "<p>Nombre d'éléments &lt;month&gt; trouvés : " . count($monthPositions) . "</p>";
        
        foreach ($monthPositions as $index => $position) {
            echo "<p><strong>Month #" . ($index + 1) . " à la position $position</strong></p>";
            
            // Extraire le contexte autour de cette position
            $start = max(0, $position - 200);
            $length = 400;
            $context = substr($xmlContent, $start, $length);
            
            echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px; font-size: 12px;'>";
            echo "Contexte autour de la position $position :\n";
            echo htmlspecialchars($context);
            echo "</pre>";
            
            // Vérifier si ce month est dans journal_issue ou journal_article
            $beforeMonth = substr($xmlContent, 0, $position);
            $lastJournalIssue = strrpos($beforeMonth, '<journal_issue>');
            $lastJournalArticle = strrpos($beforeMonth, '<journal_article>');
            
            if ($lastJournalIssue !== false && $lastJournalArticle !== false) {
                if ($lastJournalIssue > $lastJournalArticle) {
                    echo "<p style='color: red;'>❌ ERREUR : Cet élément &lt;month&gt; est dans &lt;journal_issue&gt; (interdit)</p>";
                } else {
                    echo "<p style='color: green;'>✅ Cet élément &lt;month&gt; est dans &lt;journal_article&gt; (autorisé)</p>";
                }
            } elseif ($lastJournalIssue !== false) {
                echo "<p style='color: red;'>❌ ERREUR : Cet élément &lt;month&gt; est dans &lt;journal_issue&gt; (interdit)</p>";
            } elseif ($lastJournalArticle !== false) {
                echo "<p style='color: green;'>✅ Cet élément &lt;month&gt; est dans &lt;journal_article&gt; (autorisé)</p>";
            } else {
                echo "<p style='color: orange;'>⚠️ Contexte indéterminé</p>";
            }
        }
    }
    
    // 2. Analyser la structure journal_issue
    echo "<h4>📋 Analyse de journal_issue :</h4>";
    
    $issueStart = strpos($xmlContent, '<journal_issue>');
    $issueEnd = strpos($xmlContent, '</journal_issue>');
    
    if ($issueStart !== false && $issueEnd !== false) {
        $issueSection = substr($xmlContent, $issueStart, $issueEnd - $issueStart + strlen('</journal_issue>'));
        
        echo "<pre style='background: #e8f5e8; padding: 10px; border-radius: 4px;'>";
        echo "=== SECTION JOURNAL_ISSUE ===\n";
        echo htmlspecialchars($issueSection);
        echo "</pre>";
        
        // Vérifier s'il y a des month ou day dans journal_issue
        if (strpos($issueSection, '<month>') !== false) {
            echo "<p style='color: red;'>❌ ERREUR : &lt;month&gt; trouvé dans journal_issue (interdit)</p>";
        } else {
            echo "<p style='color: green;'>✅ Aucun &lt;month&gt; dans journal_issue (correct)</p>";
        }
        
        if (strpos($issueSection, '<day>') !== false) {
            echo "<p style='color: red;'>❌ ERREUR : &lt;day&gt; trouvé dans journal_issue (interdit)</p>";
        } else {
            echo "<p style='color: green;'>✅ Aucun &lt;day&gt; dans journal_issue (correct)</p>";
        }
        
        if (strpos($issueSection, '<year>') !== false) {
            echo "<p style='color: green;'>✅ &lt;year&gt; trouvé dans journal_issue (correct)</p>";
        } else {
            echo "<p style='color: red;'>❌ ERREUR : Aucun &lt;year&gt; dans journal_issue</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ ERREUR : Section journal_issue non trouvée</p>";
    }
    
    // 3. Analyser la structure journal_article
    echo "<h4>📋 Analyse de journal_article :</h4>";
    
    $articleStart = strpos($xmlContent, '<journal_article>');
    $articleEnd = strpos($xmlContent, '</journal_article>');
    
    if ($articleStart !== false && $articleEnd !== false) {
        $articleSection = substr($xmlContent, $articleStart, $articleEnd - $articleStart + strlen('</journal_article>'));
        
        echo "<pre style='background: #fff3cd; padding: 10px; border-radius: 4px;'>";
        echo "=== SECTION JOURNAL_ARTICLE ===\n";
        echo htmlspecialchars($articleSection);
        echo "</pre>";
        
        // Vérifier l'ordre des éléments dans journal_article
        $yearPos = strpos($articleSection, '<year>');
        $monthPos = strpos($articleSection, '<month>');
        $dayPos = strpos($articleSection, '<day>');
        
        if ($yearPos !== false && $monthPos !== false && $dayPos !== false) {
            if ($yearPos < $monthPos && $monthPos < $dayPos) {
                echo "<p style='color: green;'>✅ Ordre correct : year → month → day</p>";
            } else {
                echo "<p style='color: red;'>❌ ERREUR : Ordre incorrect des éléments de date</p>";
                echo "<p>Positions : year=$yearPos, month=$monthPos, day=$dayPos</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ ERREUR : Éléments de date manquants dans journal_article</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ ERREUR : Section journal_article non trouvée</p>";
    }
    
    // 4. Vérifier s'il y a des éléments month en dehors des sections autorisées
    echo "<h4>🔍 Recherche d'éléments month mal placés :</h4>";
    
    $xmlLines = explode("\n", $xmlContent);
    $monthLines = [];
    
    foreach ($xmlLines as $lineNum => $line) {
        if (strpos($line, '<month>') !== false) {
            $monthLines[] = [
                'line' => $lineNum + 1,
                'content' => trim($line),
                'context' => $line
            ];
        }
    }
    
    if (empty($monthLines)) {
        echo "<p style='color: green;'>✅ Aucun élément &lt;month&gt; trouvé dans le XML</p>";
    } else {
        echo "<p>Éléments &lt;month&gt; trouvés :</p>";
        foreach ($monthLines as $month) {
            echo "<p><strong>Ligne {$month['line']} :</strong> " . htmlspecialchars($month['content']) . "</p>";
        }
    }
    
    // 5. Afficher le XML complet pour inspection
    echo "<h4>📄 XML complet généré :</h4>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px; max-height: 600px; overflow-y: auto; font-size: 11px;'>";
    echo htmlspecialchars($xmlContent);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERREUR : " . $e->getMessage() . "</p>";
}

echo "<div style='text-align: center; margin: 30px 0;'>";
echo "<a href='soumettre.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>📝 Tester le formulaire</a>";
echo "</div>";
?> 
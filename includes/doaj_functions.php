<?php
/**
 * Fonctions pour l'intégration DOAJ
 */

/**
 * Génère un fichier XML DOAJ basé sur les articles de la base de données
 * 
 * @param int|null $article_id ID spécifique d'un article ou null pour tous les articles récents
 * @return string Le contenu XML généré
 */
function generateDOAJXML($article_id = null) {
    global $pdo;
    
    // Si un ID d'article spécifique est fourni, récupérer cet article
    // Sinon, récupérer tous les articles publiés récemment
    if ($article_id) {
        $query = "SELECT * FROM article_submissions 
                 WHERE id = ? AND status = 'published'";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$article_id]);
    } else {
        // Par défaut, récupérer les articles publiés ces 90 derniers jours
        $query = "SELECT * FROM article_submissions 
                 WHERE status = 'published' 
                 AND citation_publication_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
                 ORDER BY citation_publication_date DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
    }
    
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Créer le document XML
    $xml = new DOMDocument('1.0', 'UTF-8');
    $xml->formatOutput = true;
    
    $records = $xml->createElement('records');
    $xml->appendChild($records);
    
    foreach ($articles as $article) {
        // Créer l'élément record
        $record = $xml->createElement('record');
        $records->appendChild($record);
        
        // Informations sur la revue
        $journal = $xml->createElement('journal');
        $record->appendChild($journal);
        
        // Ajouter les éléments de la revue
        $journal_title = $xml->createElement('title', 'Congo-Afrique');
        $journal->appendChild($journal_title);
        
        $journal_issn = $xml->createElement('issn', getenv('JOURNAL_ISSN') ?: '1819-1010');
        $journal->appendChild($journal_issn);
        
        $publisher = $xml->createElement('publisher', getenv('JOURNAL_PUBLISHER') ?: 'Centre d\'Études pour l\'Action Sociale (CEPAS)');
        $journal->appendChild($publisher);
        
        // Informations sur l'article
        $article_element = $xml->createElement('article');
        $record->appendChild($article_element);
        
        // Titre
        $title = $xml->createElement('title', htmlspecialchars($article['title']));
        $article_element->appendChild($title);
        
        // Auteurs
        $authors = $xml->createElement('authors');
        $article_element->appendChild($authors);
        
        // Gérer les auteurs (si stockés au format JSON)
        $article_authors = [];
        if (!empty($article['citation_authors'])) {
            $article_authors = json_decode($article['citation_authors'], true);
        }
        
        if (!is_array($article_authors) || empty($article_authors)) {
            // Fallback si pas en JSON ou vide
            $article_authors = [$article['author_name']];
        }
        
        foreach ($article_authors as $index => $author_name) {
            $author = $xml->createElement('author');
            $authors->appendChild($author);
            
            $name = $xml->createElement('name', htmlspecialchars($author_name));
            $author->appendChild($name);
            
            // Affiliation (si disponible)
            $affiliation_text = formatInstitution(
                $article['main_institution'] ?? '', 
                $article['department'] ?? '', 
                $article['institution_city'] ?? '', 
                $article['institution_country'] ?? ''
            );
            
            if (!empty($affiliation_text)) {
                $affiliation = $xml->createElement('affiliation', htmlspecialchars($affiliation_text));
                $author->appendChild($affiliation);
            }
            
            // Email (si disponible)
            if (!empty($article['author_email'])) {
                $email = $xml->createElement('email', htmlspecialchars($article['author_email']));
                $author->appendChild($email);
            }
        }
        
        // Identifiants
        if (!empty($article['doi'])) {
            $doi = $xml->createElement('doi', htmlspecialchars($article['doi']));
            $article_element->appendChild($doi);
        } else {
            // Générer un DOI si non disponible
            $year = date('Y', strtotime($article['citation_publication_date']));
            $generated_doi = generateDOI(getenv('JOURNAL_PREFIX') ?: '1819', $year, $article['id']);
            $doi = $xml->createElement('doi', htmlspecialchars($generated_doi));
            $article_element->appendChild($doi);
        }
        
        if (!empty($article['canonical_url'])) {
            $url = $xml->createElement('url', htmlspecialchars($article['canonical_url']));
            $article_element->appendChild($url);
        } else {
            // Générer une URL canonique si non disponible
            $year = date('Y', strtotime($article['citation_publication_date']));
            $canonical_url = generateCanonicalURL($article['id'], $year);
            $url = $xml->createElement('url', htmlspecialchars($canonical_url));
            $article_element->appendChild($url);
        }
        
        // Dates
        if (!empty($article['citation_publication_date'])) {
            $pub_date = $xml->createElement('publication_date', htmlspecialchars($article['citation_publication_date']));
            $article_element->appendChild($pub_date);
        }
        
        if (!empty($article['accepted_date'])) {
            $accepted_date = $xml->createElement('accepted_date', htmlspecialchars($article['accepted_date']));
            $article_element->appendChild($accepted_date);
        }
        
        if (!empty($article['submission_date'])) {
            $submitted_date = $xml->createElement('submitted_date', htmlspecialchars($article['submission_date']));
            $article_element->appendChild($submitted_date);
        }
        
        // Volume, numéro, pages
        if (!empty($article['citation_volume'])) {
            $volume = $xml->createElement('volume', htmlspecialchars($article['citation_volume']));
            $article_element->appendChild($volume);
        }
        
        if (!empty($article['citation_issue'])) {
            $issue = $xml->createElement('issue', htmlspecialchars($article['citation_issue']));
            $article_element->appendChild($issue);
        }
        
        if (!empty($article['citation_firstpage'])) {
            $start_page = $xml->createElement('start_page', htmlspecialchars($article['citation_firstpage']));
            $article_element->appendChild($start_page);
        }
        
        if (!empty($article['citation_lastpage'])) {
            $end_page = $xml->createElement('end_page', htmlspecialchars($article['citation_lastpage']));
            $article_element->appendChild($end_page);
        }
        
        // Contenu
        if (!empty($article['abstract'])) {
            $abstract = $xml->createElement('abstract', htmlspecialchars($article['abstract']));
            $article_element->appendChild($abstract);
        }
        
        // Mots-clés
        if (!empty($article['citation_keywords'])) {
            $keywords_element = $xml->createElement('keywords');
            $article_element->appendChild($keywords_element);
            
            $keywords_array = explode(',', $article['citation_keywords']);
            foreach ($keywords_array as $keyword_text) {
                $keyword = $xml->createElement('keyword', htmlspecialchars(trim($keyword_text)));
                $keywords_element->appendChild($keyword);
            }
        }
        
        // URL du texte intégral
        if (!empty($article['pdf_url'])) {
            $fulltext_url = $xml->createElement('fulltext_url');
            $fulltext_url->setAttribute('format', 'pdf');
            $fulltext_url->nodeValue = htmlspecialchars($article['pdf_url']);
            $article_element->appendChild($fulltext_url);
        } else if (!empty($article['file_path'])) {
            // Générer l'URL du PDF si seulement le chemin du fichier est disponible
            $base_url = getenv('BASE_URL') ?: 'https://congoafrique.cd';
            $pdf_url = $base_url . '/uploads/articles/' . basename($article['file_path']);
            
            $fulltext_url = $xml->createElement('fulltext_url');
            $fulltext_url->setAttribute('format', 'pdf');
            $fulltext_url->nodeValue = htmlspecialchars($pdf_url);
            $article_element->appendChild($fulltext_url);
        }
        
        // Langue
        if (!empty($article['citation_language'])) {
            $language = $xml->createElement('language', htmlspecialchars($article['citation_language']));
            $article_element->appendChild($language);
        } else {
            // Langue par défaut
            $language = $xml->createElement('language', 'fr');
            $article_element->appendChild($language);
        }
        
        // Licence
        $license_text = !empty($article['license']) ? $article['license'] : 'CC BY-NC-ND 4.0';
        $license = $xml->createElement('license', htmlspecialchars($license_text));
        $article_element->appendChild($license);
        
        // Copyright
        $year = date('Y', strtotime($article['citation_publication_date']));
        $publisher_name = getenv('JOURNAL_PUBLISHER') ?: 'Centre d\'Études pour l\'Action Sociale (CEPAS)';
        $copyright = $xml->createElement('copyright', "© {$year} " . htmlspecialchars($publisher_name));
        $article_element->appendChild($copyright);
    }
    
    return $xml->saveXML();
}

/**
 * Formate l'affiliation d'un auteur
 * 
 * @param string $main_institution Institution principale
 * @param string $department Département
 * @param string $city Ville
 * @param string $country Pays
 * @return string L'affiliation formatée
 */
function formatInstitution($main_institution, $department = '', $city = '', $country = '') {
    $parts = [];
    if (!empty($main_institution)) $parts[] = $main_institution;
    if (!empty($department)) $parts[] = $department;
    if (!empty($city)) $parts[] = $city;
    if (!empty($country)) $parts[] = $country;
    return implode(', ', $parts);
}

/**
 * Génère un DOI (Digital Object Identifier) pour un article
 * 
 * @param string $journal_prefix Préfixe de la revue
 * @param int $year Année de publication
 * @param int $article_id ID de l'article
 * @return string Le DOI généré
 */
function generateDOI($journal_prefix, $year, $article_id) {
    return "10.{$journal_prefix}/congo-afrique.{$year}.{$article_id}";
}

/**
 * Génère une URL canonique pour un article
 * 
 * @param int $article_id ID de l'article
 * @param int $year Année de publication
 * @return string L'URL canonique
 */
function generateCanonicalURL($article_id, $year) {
    $base_url = getenv('BASE_URL') ?: 'https://congoafrique.cd';
    return "{$base_url}/article/{$year}/{$article_id}";
}

/**
 * Enregistre une action dans les logs
 * 
 * @param string $action Description de l'action
 * @param string $details Détails supplémentaires
 * @return void
 */
function logAction($action, $details = '') {
    global $conn;
    
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $ip = $_SERVER['REMOTE_ADDR'];
    
    $query = "INSERT INTO logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id, $action, $details, $ip]);
}
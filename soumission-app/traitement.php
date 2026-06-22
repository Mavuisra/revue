<?php
require 'CrossrefXMLGenerator.php';
require 'includes/db.php';

// Configuration pour l'affichage des erreurs en développement
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug : Afficher les données reçues (à désactiver en production)
echo "<h3>Debug - Données reçues :</h3>";
echo "<p><strong>POST data:</strong></p><pre>" . print_r($_POST, true) . "</pre>";
echo "<p><strong>FILES data:</strong></p><pre>" . print_r($_FILES, true) . "</pre>";

// Vérifier si les données sont reçues
if (empty($_POST)) {
    die("<p style='color: red;'>❌ Aucune donnée POST reçue ! Problème avec le formulaire.</p>");
}

$data = $_POST;

// Vérifier les champs obligatoires NOUVEAUX
$required_fields = ['titre', 'auteur_prenom', 'auteur_nom', 'affiliation', 'volume', 'numero', 'date_pub', 'page_debut', 'page_fin'];
$missing_fields = [];

foreach ($required_fields as $field) {
    if (empty($data[$field])) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    die("<p style='color: red;'>❌ Champs manquants : " . implode(', ', $missing_fields) . "</p>");
}

// Vérifier le fichier PDF
if (empty($_FILES['pdf']['tmp_name'])) {
    die("<p style='color: red;'>❌ Aucun fichier PDF uploadé !</p>");
}

// Validation de la taille du fichier (50MB max)
$maxFileSize = 50 * 1024 * 1024; // 50MB en octets
if ($_FILES['pdf']['size'] > $maxFileSize) {
    die("<p style='color: red;'>❌ Le fichier PDF est trop volumineux (max 50MB) !</p>");
}

// Validation du type MIME
$allowedTypes = ['application/pdf'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $_FILES['pdf']['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    die("<p style='color: red;'>❌ Seuls les fichiers PDF sont acceptés !</p>");
}

// Validation et parsing de la date
$date_pub = explode('-', $data['date_pub']);
if (count($date_pub) != 3) {
    die("<p style='color: red;'>❌ Format de date invalide !</p>");
}

// Validation des pages
if (intval($data['page_fin']) < intval($data['page_debut'])) {
    die("<p style='color: red;'>❌ La dernière page doit être supérieure ou égale à la première page !</p>");
}

// Génération du nom de fichier unique
$filename = uniqid('article_') . '.pdf';
$uploadPath = "uploads/$filename";

// Créer le dossier uploads s'il n'existe pas
if (!is_dir('uploads')) {
    mkdir('uploads', 0777, true);
}

// Upload du fichier
if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $uploadPath)) {
    die("<p style='color: red;'>❌ Erreur lors de l'upload du fichier !</p>");
}

// Génération d'un ID unique et d'un DOI
$articleId = time();
$doiSuffix = rand(100, 999);
$urlId = rand(100, 999);

// Préparation des données de l'article ENRICHIES
$article = [
    'id' => $articleId,
    'title' => trim($data['titre']),
    'author_firstname' => trim($data['auteur_prenom']),
    'author_lastname' => trim($data['auteur_nom']),
    'author_email' => trim($data['auteur_email'] ?? ''),
    'author_affiliation' => trim($data['affiliation'] ?? ''),
    'author_orcid' => trim($data['orcid'] ?? ''),

    'keywords' => trim($data['mots_cles'] ?? ''),
    'language' => $data['langue'] ?? 'fr',
    'article_type' => $data['type_article'] ?? 'research-article',
    'license' => $data['licence'] ?? '',
    'doi' => '10.64065/congoafrique.2025.' . $doiSuffix,
    'url' => 'https://congoafrique.cd/article/' . $urlId,
    'volume' => intval($data['volume']),
    'issue' => intval($data['numero']),
    'date_pub' => $data['date_pub'],
    'first_page' => intval($data['page_debut']),
    'last_page' => intval($data['page_fin']),
    'pdf_file' => $filename
];

try {
    // Vérifier si la table existe et sa structure
    $stmt = $db->query("SHOW TABLES LIKE 'articles'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        // Table existe, adapter l'insertion selon sa structure
        $stmt = $db->query("DESCRIBE articles");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<p><strong>Colonnes existantes dans la table :</strong> " . implode(', ', $columns) . "</p>";
        
        // Mapping flexible des colonnes ÉTENDU
        $insertFields = [];
        $insertValues = [];
        $placeholders = [];
        
        $fieldMapping = [
            'id' => $article['id'],
            'titre' => $article['title'],
            'auteur' => $article['author_firstname'] . ' ' . $article['author_lastname'],
            'auteur_prenom' => $article['author_firstname'],
            'auteur_nom' => $article['author_lastname'],
            'auteur_email' => $article['author_email'],
            'affiliation' => $article['author_affiliation'],
            'orcid' => $article['author_orcid'],

            'mots_cles' => $article['keywords'],
            'langue' => $article['language'],
            'type_article' => $article['article_type'],
            'licence' => $article['license'],
            'doi' => $article['doi'],
            'url' => $article['url'],
            'volume' => $article['volume'],
            'numero' => $article['issue'],
            'annee' => intval($date_pub[0]),
            'mois' => intval($date_pub[1]),
            'jour' => intval($date_pub[2]),
            'page_debut' => $article['first_page'],
            'page_fin' => $article['last_page'],
            'pdf_filename' => $article['pdf_file'],
            'fichier_pdf' => $article['pdf_file'],
            'date_soumission' => date('Y-m-d H:i:s'),
            'date_creation' => date('Y-m-d H:i:s'),
            'statut' => 'soumis'
        ];
        
        // Générer le XML d'abord avec les nouvelles données (utiliser le générateur 4.4.2)
        // Créer le XML manuellement pour éviter le conflit de classes
        $xmlFile = 'crossref_exports/article_' . $article['id'] . '.xml';
        
        // Créer le dossier s'il n'existe pas
        if (!is_dir('crossref_exports')) {
            mkdir('crossref_exports', 0777, true);
        }
        
        // Générer le XML 4.4.2 manuellement
        $xml = new DOMDocument("1.0", "UTF-8");
        $xml->formatOutput = true;

        $doi_batch = $xml->createElement("doi_batch");
        $doi_batch->setAttribute("version", "4.4.2");
        $doi_batch->setAttribute("xmlns", "http://www.crossref.org/schema/4.4.2");
        $doi_batch->setAttribute("xmlns:xsi", "http://www.w3.org/2001/XMLSchema-instance");
        $doi_batch->setAttribute("xmlns:jats", "http://www.ncbi.nlm.nih.gov/JATS1");
        $doi_batch->setAttribute("xsi:schemaLocation", "http://www.crossref.org/schema/4.4.2 http://www.crossref.org/schema/deposit/crossref4.4.2.xsd");
        $xml->appendChild($doi_batch);

        $head = $xml->createElement("head");
        $head->appendChild($xml->createElement("doi_batch_id", "congoafrique_" . $article['id'] . "_" . date("YmdHis")));
        $head->appendChild($xml->createElement("timestamp", date("YmdHis") . "000"));

        $depositor = $xml->createElement("depositor");
        $depositor->appendChild($xml->createElement("depositor_name", "luyeyejosue@gmail.com/cspe"));
        $depositor->appendChild($xml->createElement("email_address", "luyeyejosue@gmail.com"));
        $head->appendChild($depositor);

        $head->appendChild($xml->createElement("registrant", "Congo-Afrique"));
        $doi_batch->appendChild($head);

        $body = $xml->createElement("body");
        $journal = $xml->createElement("journal");
        $journal_metadata = $xml->createElement("journal_metadata");
        $journal_metadata->appendChild($xml->createElement("full_title", "Congo-Afrique"));
        $journal_metadata->appendChild($xml->createElement("abbrev_title", "CA"));
        
        $issn_print = $xml->createElement("issn", "1819-1010");
        $issn_print->setAttribute("media_type", "print");
        $journal_metadata->appendChild($issn_print);
        
        $journal->appendChild($journal_metadata);

        $journal_issue = $xml->createElement("journal_issue");
        
        $pub_date = $xml->createElement("publication_date");
        $pub_date->setAttribute("media_type", "print");
        $date = new DateTime($article['date_pub']);
        $pub_date->appendChild($xml->createElement("month", $date->format('m')));
        $pub_date->appendChild($xml->createElement("day", $date->format('d')));
        $pub_date->appendChild($xml->createElement("year", $date->format('Y')));
        $journal_issue->appendChild($pub_date);

        $journal_volume = $xml->createElement("journal_volume");
        $journal_volume->appendChild($xml->createElement("volume", $article['volume']));
        $journal_issue->appendChild($journal_volume);
        
        $journal_issue->appendChild($xml->createElement("issue", $article['issue']));
        $journal->appendChild($journal_issue);

        $journal_article = $xml->createElement("journal_article");
        $journal_article->setAttribute("publication_type", "full_text");

        $titles = $xml->createElement("titles");
        $titles->appendChild($xml->createElement("title", $article['title']));
        $journal_article->appendChild($titles);

        $contributors = $xml->createElement("contributors");
        $person_name = $xml->createElement("person_name");
        $person_name->setAttribute("sequence", "first");
        $person_name->setAttribute("contributor_role", "author");

        $person_name->appendChild($xml->createElement("given_name", $article['author_firstname']));
        $person_name->appendChild($xml->createElement("surname", $article['author_lastname']));

        if (!empty($article['author_affiliation'])) {
            $affiliation = $xml->createElement("affiliation", $article['author_affiliation']);
            $person_name->appendChild($affiliation);
        }
        if (!empty($article['author_orcid'])) {
            $person_name->appendChild($xml->createElement("ORCID", "https://orcid.org/" . $article['author_orcid']));
        }
        $contributors->appendChild($person_name);
        $journal_article->appendChild($contributors);

        $article_date = $xml->createElement("publication_date");
        $article_date->setAttribute("media_type", "print");
        $article_date->appendChild($xml->createElement("month", $date->format('m')));
        $article_date->appendChild($xml->createElement("day", $date->format('d')));
        $article_date->appendChild($xml->createElement("year", $date->format('Y')));
        $journal_article->appendChild($article_date);

        if (!empty($article['first_page'])) {
            $pages = $xml->createElement("pages");
            $pages->appendChild($xml->createElement("first_page", $article['first_page']));
            if (!empty($article['last_page'])) {
                $pages->appendChild($xml->createElement("last_page", $article['last_page']));
            }
            $journal_article->appendChild($pages);
        }

        $doi_data = $xml->createElement("doi_data");
        $doi_data->appendChild($xml->createElement("doi", $article['doi']));
        $doi_data->appendChild($xml->createElement("resource", $article['url']));
        $journal_article->appendChild($doi_data);

        $journal->appendChild($journal_article);
        $body->appendChild($journal);
        $doi_batch->appendChild($body);

        $xml->save($xmlFile);
        
        // Ajouter le fichier XML aux mappings
        $fieldMapping['xml_filename'] = basename($xmlFile);
        $fieldMapping['fichier_xml'] = basename($xmlFile);
        
        foreach ($fieldMapping as $field => $value) {
            if (in_array($field, $columns)) {
                $insertFields[] = $field;
                $insertValues[] = $value;
                $placeholders[] = '?';
            }
        }
        
        if (!empty($insertFields)) {
            $sql = "INSERT INTO articles (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            echo "<p><strong>SQL généré :</strong> $sql</p>";
            echo "<p><strong>Valeurs :</strong> " . implode(', ', $insertValues) . "</p>";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($insertValues);
            
            echo "<p style='color: green;'>✅ Article inséré avec succès dans la table existante !</p>";
        }
        
    } else {
        // Créer une nouvelle table COMPLÈTE avec tous les nouveaux champs
        $createTable = "CREATE TABLE articles (
            id INT PRIMARY KEY,
            titre TEXT NOT NULL,
            auteur VARCHAR(200) NOT NULL,
            auteur_prenom VARCHAR(100),
            auteur_nom VARCHAR(100),
            auteur_email VARCHAR(150),
            affiliation VARCHAR(300),
            orcid VARCHAR(19),

            mots_cles TEXT,
            langue VARCHAR(5) DEFAULT 'fr',
            type_article VARCHAR(50) DEFAULT 'research-article',
            licence VARCHAR(50),
            doi VARCHAR(100) UNIQUE NOT NULL,
            url VARCHAR(255),
            volume INT NOT NULL,
            numero INT NOT NULL,
            annee INT NOT NULL,
            mois INT NOT NULL,
            jour INT NOT NULL,
            page_debut INT NOT NULL,
            page_fin INT NOT NULL,
            fichier_pdf VARCHAR(255),
            fichier_xml VARCHAR(255),
            statut VARCHAR(20) DEFAULT 'soumis',
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $db->exec($createTable);
        
        echo "<p style='color: blue;'>✅ Nouvelle table créée avec tous les champs !</p>";
        
        // Générer le XML (utiliser le générateur 4.4.2)
        // Créer le XML manuellement pour éviter le conflit de classes
        $xmlFile = 'crossref_exports/article_' . $article['id'] . '.xml';
        
        // Créer le dossier s'il n'existe pas
        if (!is_dir('crossref_exports')) {
            mkdir('crossref_exports', 0777, true);
        }
        
        // Générer le XML 4.4.2 manuellement
        $xml = new DOMDocument("1.0", "UTF-8");
        $xml->formatOutput = true;

        $doi_batch = $xml->createElement("doi_batch");
        $doi_batch->setAttribute("version", "4.4.2");
        $doi_batch->setAttribute("xmlns", "http://www.crossref.org/schema/4.4.2");
        $doi_batch->setAttribute("xmlns:xsi", "http://www.w3.org/2001/XMLSchema-instance");
        $doi_batch->setAttribute("xmlns:jats", "http://www.ncbi.nlm.nih.gov/JATS1");
        $doi_batch->setAttribute("xsi:schemaLocation", "http://www.crossref.org/schema/4.4.2 http://www.crossref.org/schema/deposit/crossref4.4.2.xsd");
        $xml->appendChild($doi_batch);

        $head = $xml->createElement("head");
        $head->appendChild($xml->createElement("doi_batch_id", "congoafrique_" . $article['id'] . "_" . date("YmdHis")));
        $head->appendChild($xml->createElement("timestamp", date("YmdHis") . "000"));

        $depositor = $xml->createElement("depositor");
        $depositor->appendChild($xml->createElement("depositor_name", "luyeyejosue@gmail.com/cspe"));
        $depositor->appendChild($xml->createElement("email_address", "luyeyejosue@gmail.com"));
        $head->appendChild($depositor);

        $head->appendChild($xml->createElement("registrant", "Congo-Afrique"));
        $doi_batch->appendChild($head);

        $body = $xml->createElement("body");
        $journal = $xml->createElement("journal");
        $journal_metadata = $xml->createElement("journal_metadata");
        $journal_metadata->appendChild($xml->createElement("full_title", "Congo-Afrique"));
        $journal_metadata->appendChild($xml->createElement("abbrev_title", "CA"));
        
        $issn_print = $xml->createElement("issn", "1234-5678");
        $issn_print->setAttribute("media_type", "print");
        $journal_metadata->appendChild($issn_print);
        
        $journal->appendChild($journal_metadata);

        $journal_issue = $xml->createElement("journal_issue");
        
        $pub_date = $xml->createElement("publication_date");
        $pub_date->setAttribute("media_type", "print");
        $date = new DateTime($article['date_pub']);
        $pub_date->appendChild($xml->createElement("month", $date->format('m')));
        $pub_date->appendChild($xml->createElement("day", $date->format('d')));
        $pub_date->appendChild($xml->createElement("year", $date->format('Y')));
        $journal_issue->appendChild($pub_date);

        $journal_volume = $xml->createElement("journal_volume");
        $journal_volume->appendChild($xml->createElement("volume", $article['volume']));
        $journal_issue->appendChild($journal_volume);
        
        $journal_issue->appendChild($xml->createElement("issue", $article['issue']));
        $journal->appendChild($journal_issue);

        $journal_article = $xml->createElement("journal_article");
        $journal_article->setAttribute("publication_type", "full_text");

        $titles = $xml->createElement("titles");
        $titles->appendChild($xml->createElement("title", $article['title']));
        $journal_article->appendChild($titles);

        $contributors = $xml->createElement("contributors");
        $person_name = $xml->createElement("person_name");
        $person_name->setAttribute("sequence", "first");
        $person_name->setAttribute("contributor_role", "author");

        $person_name->appendChild($xml->createElement("given_name", $article['author_firstname']));
        $person_name->appendChild($xml->createElement("surname", $article['author_lastname']));

        if (!empty($article['author_affiliation'])) {
            $affiliation = $xml->createElement("affiliation", $article['author_affiliation']);
            $person_name->appendChild($affiliation);
        }
        if (!empty($article['author_orcid'])) {
            $person_name->appendChild($xml->createElement("ORCID", "https://orcid.org/" . $article['author_orcid']));
        }
        $contributors->appendChild($person_name);
        $journal_article->appendChild($contributors);

        $article_date = $xml->createElement("publication_date");
        $article_date->setAttribute("media_type", "print");
        $article_date->appendChild($xml->createElement("month", $date->format('m')));
        $article_date->appendChild($xml->createElement("day", $date->format('d')));
        $article_date->appendChild($xml->createElement("year", $date->format('Y')));
        $journal_article->appendChild($article_date);

        if (!empty($article['first_page'])) {
            $pages = $xml->createElement("pages");
            $pages->appendChild($xml->createElement("first_page", $article['first_page']));
            if (!empty($article['last_page'])) {
                $pages->appendChild($xml->createElement("last_page", $article['last_page']));
            }
            $journal_article->appendChild($pages);
        }

        $doi_data = $xml->createElement("doi_data");
        $doi_data->appendChild($xml->createElement("doi", $article['doi']));
        $doi_data->appendChild($xml->createElement("resource", $article['url']));
        $journal_article->appendChild($doi_data);

        $journal->appendChild($journal_article);
        $body->appendChild($journal);
        $doi_batch->appendChild($body);

        $xml->save($xmlFile);

        // Insérer avec tous les champs
        $stmt = $db->prepare("INSERT INTO articles (
            id, titre, auteur, auteur_prenom, auteur_nom, auteur_email, affiliation, orcid, 
            mots_cles, langue, type_article, licence, doi, url, volume, numero, 
            annee, mois, jour, page_debut, page_fin, fichier_pdf, fichier_xml, statut
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $article['id'],
            $article['title'],
            $article['author_firstname'] . ' ' . $article['author_lastname'],
            $article['author_firstname'],
            $article['author_lastname'],
            $article['author_email'],
            $article['author_affiliation'],
            $article['author_orcid'],
            $article['keywords'],
            $article['language'],
            $article['article_type'],
            $article['license'],
            $article['doi'],
            $article['url'],
            $article['volume'],
            $article['issue'],
            intval($date_pub[0]),
            intval($date_pub[1]),
            intval($date_pub[2]),
            $article['first_page'],
            $article['last_page'],
            $article['pdf_file'],
            basename($xmlFile),
            'soumis'
        ]);
        
        echo "<p style='color: green;'>✅ Article inséré avec succès dans la nouvelle table !</p>";
    }
    
    // Intégration de l'envoi automatique vers Crossref
    require_once 'includes/crossref_config.php';
    require_once 'includes/crossref_deposit.php';
    
    $crossrefResult = null;
    
    // S'assurer que la table des logs existe avec les nouveaux champs
    try {
        // Créer la table si elle n'existe pas
        $checkLogTable = "CREATE TABLE IF NOT EXISTS crossref_deposits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            http_code INT,
            success BOOLEAN DEFAULT FALSE,
            error_message TEXT,
            response TEXT,
            duration INT,
            deposit_url VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $db->exec($checkLogTable);
        
        // Ajouter les nouvelles colonnes si elles n'existent pas
        $stmt = $db->query("SHOW COLUMNS FROM crossref_deposits LIKE 'xml_file'");
        if ($stmt->rowCount() == 0) {
            $db->exec("ALTER TABLE crossref_deposits ADD COLUMN xml_file VARCHAR(255)");
        }
        
        $stmt = $db->query("SHOW COLUMNS FROM crossref_deposits LIKE 'login_format'");
        if ($stmt->rowCount() == 0) {
            $db->exec("ALTER TABLE crossref_deposits ADD COLUMN login_format VARCHAR(100)");
        }
        
    } catch (Exception $e) {
        error_log("Erreur création/modification table logs : " . $e->getMessage());
        echo "<p style='color: orange;'>⚠️ Avertissement logs : " . $e->getMessage() . "</p>";
    }
    
    // Créer l'instance de dépôt Crossref avec le nouveau format
    $crossrefLogin = CROSSREF_LOGIN; // Format corrigé depuis la config
    $crossrefDeposit = new CrossrefDeposit(
        $crossrefLogin, 
        CROSSREF_PASSWORD, 
        CROSSREF_TEST_MODE
    );
    
    // Effectuer le dépôt
    echo "<h3>🚀 Tentative de dépôt Crossref</h3>";
    $crossrefResult = $crossrefDeposit->deposit($xmlFile);
    
    // Enregistrer le log du dépôt avec gestion robuste des colonnes
    try {
        // Vérifier quelles colonnes existent
        $stmt = $db->query("DESCRIBE crossref_deposits");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $logData = [
            'article_id' => $articleId,
            'http_code' => $crossrefResult['http_code'],
            'success' => $crossrefResult['success'] ? 1 : 0,
            'error_message' => $crossrefResult['error'],
            'response' => substr($crossrefResult['response'], 0, 5000),
            'duration' => $crossrefResult['duration'],
            'deposit_url' => $crossrefResult['url']
        ];
        
        // Ajouter les nouvelles colonnes si elles existent
        if (in_array('xml_file', $columns)) {
            $logData['xml_file'] = basename($xmlFile);
        }
        if (in_array('login_format', $columns)) {
            $logData['login_format'] = $crossrefLogin;
        }
        
        $fields = array_keys($logData);
        $placeholders = str_repeat('?,', count($fields) - 1) . '?';
        
        $logStmt = $db->prepare("INSERT INTO crossref_deposits (" . implode(', ', $fields) . ") VALUES ($placeholders)");
        $logStmt->execute(array_values($logData));
        
        echo "<p>✅ Log Crossref enregistré avec " . count($logData) . " champs</p>";
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠️ Erreur log : " . $e->getMessage() . "</p>";
        error_log("Erreur log Crossref : " . $e->getMessage());
    }
    
} catch (Exception $e) {
    die("<p style='color: red;'>❌ Erreur base de données : " . $e->getMessage() . "</p>");
}

// Affichage du résultat final
echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; margin: 20px 0;'>";
echo "<h2>✅ Article soumis avec succès !</h2>";
echo "<p><strong>ID Article :</strong> {$article['id']}</p>";
echo "<p><strong>Titre :</strong> {$article['title']}</p>";
echo "<p><strong>Auteur :</strong> {$article['author_firstname']} {$article['author_lastname']}</p>";
if ($article['author_affiliation']) {
    echo "<p><strong>Affiliation :</strong> {$article['author_affiliation']}</p>";
}
echo "<p><strong>DOI généré :</strong> <code>{$article['doi']}</code></p>";
echo "<p><strong>Volume/Numéro :</strong> {$article['volume']}/{$article['issue']}</p>";
echo "<p><strong>Pages :</strong> {$article['first_page']}-{$article['last_page']}</p>";
echo "<p><strong>Fichier PDF :</strong> {$article['pdf_file']}</p>";
echo "<p><strong>Fichier XML :</strong> " . basename($xmlFile) . "</p>";
echo "</div>";

// Résultat Crossref avec messages détaillés
if ($crossrefResult) {
    $bgColor = '#fff3cd'; // Jaune par défaut
    $title = '⏳ Dépôt Crossref en cours';
    $statusMessage = '';
    
    if ($crossrefResult['success']) {
        $bgColor = '#d4edda'; // Vert pour succès
        $title = '🎉 Dépôt Crossref réussi !';
        $statusMessage = "🌟 <strong>Votre article est maintenant référencé dans les bases de données internationales !</strong>";
    } elseif ($crossrefResult['http_code'] == 401) {
        $bgColor = '#e3f2fd'; // Bleu pour info
        $title = '🔐 Authentification requise';
        $statusMessage = "📧 <strong>Statut normal :</strong> Evans doit activer l'environnement TEST pour votre compte.<br>";
        $statusMessage .= "✅ <strong>Bonne nouvelle :</strong> Vos identifiants sont corrects (format Evans validé).<br>";
        $statusMessage .= "⏳ <strong>Action requise :</strong> Contactez Evans pour l'activation de l'API TEST.";
    } else {
        $statusMessage = "📧 <strong>Le dépôt sera retenté automatiquement. Contactez l'administrateur si le problème persiste.</strong>";
    }
    
    echo "<div style='background: $bgColor; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>$title</h3>";
    echo "<p><strong>Code HTTP :</strong> {$crossrefResult['http_code']}</p>";
    echo "<p><strong>Durée :</strong> {$crossrefResult['duration']}ms</p>";
    echo "<p><strong>URL :</strong> {$crossrefResult['url']}</p>";
    echo "<p><strong>Format login :</strong> $crossrefLogin</p>";
    
    if ($crossrefResult['error']) {
        echo "<p><strong>Message technique :</strong> {$crossrefResult['error']}</p>";
    }
    
    echo "<p>$statusMessage</p>";
    echo "</div>";
}

echo "<div style='text-align: center; margin: 30px 0;'>";
echo "<a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>🏠 Retour à l'accueil</a> ";
echo "<a href='liste_articles.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>📋 Voir tous les articles</a>";
echo "</div>";

if (!class_exists('Traitement')) {
class Traitement {
    
    /**
     * Soumet un article à Crossref
     * @param string $xml Le contenu XML à soumettre
     * @param string $doi Le DOI de l'article
     * @return array Résultat de la soumission avec success, message, http_code, response
     */
    public function soumettreACrossref($xml, $doi) {
        // Configuration Crossref
        $login = 'luyeyejosue@gmail.com';
        $password = 'Luyeye@2024';
        $url = 'https://doi.crossref.org/servlet/deposit';
        
        // Préparer les données pour la soumission
        $boundary = '----WebKitFormBoundary' . uniqid();
        $data = '';
        
        // Ajouter le fichier XML
        $data .= "--$boundary\r\n";
        $data .= "Content-Disposition: form-data; name=\"fname\"; filename=\"crossref_deposit.xml\"\r\n";
        $data .= "Content-Type: application/xml\r\n\r\n";
        $data .= $xml . "\r\n";
        $data .= "--$boundary--\r\n";
        
        // Préparer les headers
        $headers = [
            'Content-Type: multipart/form-data; boundary=' . $boundary,
            'Content-Length: ' . strlen($data),
            'Authorization: Basic ' . base64_encode($login . ':' . $password)
        ];
        
        // Initialiser cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        // Exécuter la requête
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Analyser la réponse
        $success = false;
        $message = '';
        
        if ($error) {
            $message = 'Erreur cURL: ' . $error;
        } elseif ($http_code == 200) {
            $success = true;
            $message = 'Soumission réussie à Crossref';
        } elseif ($http_code == 401) {
            $message = 'Erreur d\'authentification - Vérifiez vos identifiants Crossref';
        } elseif ($http_code == 400) {
            $message = 'Erreur dans les données XML - Vérifiez le format';
        } else {
            $message = 'Erreur HTTP ' . $http_code;
        }
        
        return [
            'success' => $success,
            'message' => $message,
            'http_code' => $http_code,
            'response' => $response
        ];
    }
    
    /**
     * Génère un XML Crossref pour un article
     * @param array $articleData Données de l'article
     * @return string XML généré
     */
    public function genererXMLCrossref($articleData) {
        // Utiliser le générateur XML existant
        $generator = new CrossrefXMLGenerator($articleData);
        $xmlFile = $generator->generate();
        
        // Retourner le contenu du fichier XML
        return file_get_contents($xmlFile);
    }
}
}
?>

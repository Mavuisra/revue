<?php
if (!class_exists('CrossrefXMLGenerator')) {
class CrossrefXMLGenerator
{
    private $article;
    private $outputPath;

    public function __construct(array $article, string $outputPath = "crossref_exports/")
    {
        $this->article = $article;
        $this->outputPath = rtrim($outputPath, '/') . '/';

        if (!is_dir($this->outputPath)) {
            mkdir($this->outputPath, 0777, true);
        }
    }

    public function generate(): string
    {
        // Vérifier et définir des valeurs par défaut
        $id = $this->article['id'] ?? uniqid();
        $filename = $this->outputPath . 'article_' . $id . '.xml';

        $xml = new DOMDocument("1.0", "UTF-8");
        $xml->formatOutput = true;

        $doi_batch = $xml->createElement("doi_batch");
        $doi_batch->setAttribute("version", "5.4.0");
        $doi_batch->setAttribute("xmlns", "http://www.crossref.org/schema/5.4.0");
        $doi_batch->setAttribute("xmlns:xsi", "http://www.w3.org/2001/XMLSchema-instance");
        $doi_batch->setAttribute("xmlns:jats", "http://www.ncbi.nlm.nih.gov/JATS1");
        $doi_batch->setAttribute("xsi:schemaLocation", 
            "http://www.crossref.org/schema/5.4.0 https://crossref.org/schemas/crossref5.4.0.xsd");
        $xml->appendChild($doi_batch);

        $head = $xml->createElement("head");
        
        //  CORRECTION : Batch ID unique avec microsecondes pour éviter les doublons
        $timestamp = microtime(true);
        $milliseconds = round(($timestamp - floor($timestamp)) * 1000);
        $batch_id = "congoafrique_" . $id . "_" . date("YmdHis") . sprintf("%03d", $milliseconds);
        $head->appendChild($xml->createElement("doi_batch_id", $batch_id));
        
        //  CORRECTION : Timestamp avec millisecondes
        $head->appendChild($xml->createElement("timestamp", date("YmdHis") . sprintf("%03d", $milliseconds)));

        $depositor = $xml->createElement("depositor");
        $depositor->appendChild($xml->createElement("depositor_name", "Congo-Afrique"));
        $depositor->appendChild($xml->createElement("email_address", "luyeyejosue@gmail.com"));
        $head->appendChild($depositor);

        $head->appendChild($xml->createElement("registrant", "Congo-Afrique"));
        $doi_batch->appendChild($head);

        $body = $xml->createElement("body");
        $journal = $xml->createElement("journal");

        $journal_metadata = $xml->createElement("journal_metadata");
        $journal_metadata->appendChild($xml->createElement("full_title", "Congo-Afrique"));
        $journal_metadata->appendChild($xml->createElement("abbrev_title", "CA"));

        $journal_doi_data = $xml->createElement("doi_data");
        $journal_doi_data->appendChild($xml->createElement("doi", $this->article['doi'] ?? '10.64065/test'));
        $journal_doi_data->appendChild($xml->createElement("resource", $this->article['url'] ?? 'https://congoafrique.cd'));
        $journal_metadata->appendChild($journal_doi_data);
        $journal->appendChild($journal_metadata);

        $journal_issue = $xml->createElement("journal_issue");
        $pub_date = $xml->createElement("publication_date");
        $pub_date->setAttribute("media_type", "online");

        // Gérer la date de publication avec valeur par défaut
        $date_string = $this->article['date_pub'] ?? date('Y-m-d');
        $date_pub = DateTime::createFromFormat('Y-m-d', $date_string);
        
        // Si la date n'est pas valide, utiliser la date actuelle
        if (!$date_pub) {
            $date_pub = new DateTime();
        }
        
        $pub_date->appendChild($xml->createElement("year", $date_pub->format('Y')));
        $journal_issue->appendChild($pub_date);

        $journal_volume = $xml->createElement("journal_volume");
        $journal_volume->appendChild($xml->createElement("volume", $this->article['volume'] ?? '1'));
        $journal_issue->appendChild($journal_volume);

        $journal_issue->appendChild($xml->createElement("issue", $this->article['issue'] ?? '1'));
        $journal->appendChild($journal_issue);

        $journal_article = $xml->createElement("journal_article");
        $journal_article->setAttribute("publication_type", "full_text");

        //  Titles
        $titles = $xml->createElement("titles");
        $titles->appendChild($xml->createElement("title", $this->article['title'] ?? 'Article sans titre'));
        $journal_article->appendChild($titles);

        //  Contributors - CORRECTION MAJEURE
        $contributors = $xml->createElement("contributors");
        
        //  CORRECTION : Gestion correcte des auteurs
        if (!empty($this->article['author_name'])) {
            // Utiliser le nom complet de l'auteur principal
            $authorName = trim($this->article['author_name']);
            
            $person_name = $xml->createElement("person_name");
            $person_name->setAttribute("contributor_role", "author");
            $person_name->setAttribute("sequence", "first");
            
            // Si le nom contient un espace, le diviser intelligemment
            if (strpos($authorName, ' ') !== false) {
                $nameParts = explode(' ', $authorName, 2);
                $firstname = trim($nameParts[0]);
                $lastname = trim($nameParts[1]);
                
                // Vérifier que les deux parties ne sont pas vides
                if (!empty($firstname) && !empty($lastname)) {
                    $person_name->appendChild($xml->createElement("given_name", $firstname));
                    $person_name->appendChild($xml->createElement("surname", $lastname));
                } else {
                    // Si division échoue, utiliser le nom complet comme nom de famille
                    $person_name->appendChild($xml->createElement("given_name", ""));
                    $person_name->appendChild($xml->createElement("surname", $authorName));
                }
            } else {
                // Si pas d'espace, utiliser le nom complet comme nom de famille
                $person_name->appendChild($xml->createElement("given_name", ""));
                $person_name->appendChild($xml->createElement("surname", $authorName));
            }

            //  CORRECTION : Ajouter l'affiliation si disponible
            if (!empty($this->article['institution'])) {
                $affiliations = $xml->createElement("affiliation");
                $institution = $xml->createElement("institution");
                $institution->appendChild($xml->createElement("institution_name", $this->article['institution']));
                $affiliations->appendChild($institution);
                $person_name->appendChild($affiliations);
            }

            $contributors->appendChild($person_name);
        } else {
            // Fallback si pas de nom d'auteur
            $person_name = $xml->createElement("person_name");
            $person_name->setAttribute("contributor_role", "author");
            $person_name->setAttribute("sequence", "first");
            $person_name->appendChild($xml->createElement("given_name", "Auteur"));
            $person_name->appendChild($xml->createElement("surname", "Inconnu"));
            $contributors->appendChild($person_name);
        }
        
        $journal_article->appendChild($contributors);

        //  CORRECTION : Ajouter l'abstract
        if (!empty($this->article['abstract'])) {
            $abstract = $xml->createElement("abstract");
            $abstract->appendChild($xml->createElement("p", $this->article['abstract']));
            $journal_article->appendChild($abstract);
        }

        //  Publication date
        $publication_date = $xml->createElement("publication_date");
        $publication_date->setAttribute("media_type", "online");
        $publication_date->appendChild($xml->createElement("year", $date_pub->format('Y')));
        $journal_article->appendChild($publication_date);

        //  Pages
        if (!empty($this->article['first_page']) && !empty($this->article['last_page'])) {
            $pages = $xml->createElement("pages");
            $pages->appendChild($xml->createElement("first_page", $this->article['first_page']));
            $pages->appendChild($xml->createElement("last_page", $this->article['last_page']));
            $journal_article->appendChild($pages);
        }

        //  DOI data
        $doi_data = $xml->createElement("doi_data");
        $doi_data->appendChild($xml->createElement("doi", $this->article['doi'] ?? '10.64065/test'));
        $doi_data->appendChild($xml->createElement("resource", $this->article['url'] ?? 'https://congoafrique.cd'));
        $journal_article->appendChild($doi_data);

        $journal->appendChild($journal_article);
        $body->appendChild($journal);
        $doi_batch->appendChild($body);

        $xml->save($filename);

        return $filename;
    }
}
}?>


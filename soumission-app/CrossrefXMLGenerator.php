<?php
if (!class_exists('CrossrefXMLGenerator')) {
class CrossrefXMLGenerator
{
    private $article;
    private $outputPath;

    public function __construct(array $article, string $outputPath = __DIR__ . "/../uploads/crossref/")
    {
        $this->article = $article;
        $this->outputPath = rtrim($outputPath, '/') . '/';
        if (!is_dir($this->outputPath)) {
            mkdir($this->outputPath, 0777, true);
        }
    }

    public function generate(): string
    {
        $filename = $this->outputPath . 'article_' . $this->article['id'] . '.xml';

        $xml = new DOMDocument("1.0", "UTF-8");
        $xml->formatOutput = true;

        // racine doi_batch
        $doi_batch = $xml->createElement("doi_batch");
        $doi_batch->setAttribute("version", "4.4.2");
        $doi_batch->setAttribute("xmlns", "http://www.crossref.org/schema/4.4.2");
        $doi_batch->setAttribute("xmlns:xsi", "http://www.w3.org/2001/XMLSchema-instance");
        $doi_batch->setAttribute("xmlns:jats", "http://www.ncbi.nlm.nih.gov/JATS1");
        $doi_batch->setAttribute("xsi:schemaLocation", "http://www.crossref.org/schema/4.4.2 http://www.crossref.org/schema/deposit/crossref4.4.2.xsd");
        $xml->appendChild($doi_batch);

        // head
        $head = $xml->createElement("head");
        $head->appendChild($xml->createElement("doi_batch_id", "congoafrique_" . $this->article['id'] . "_" . date("YmdHis")));
        $head->appendChild($xml->createElement("timestamp", date("YmdHis") . "000"));

        $depositor = $xml->createElement("depositor");
        $depositor->appendChild($xml->createElement("depositor_name", "luyeyejosue@gmail.com/cspe"));
        $depositor->appendChild($xml->createElement("email_address", "luyeyejosue@gmail.com"));
        $head->appendChild($depositor);

        $head->appendChild($xml->createElement("registrant", "Congo-Afrique"));
        $doi_batch->appendChild($head);

        // body
        $body = $xml->createElement("body");
        $journal = $xml->createElement("journal");

        // journal_metadata
        $journal_metadata = $xml->createElement("journal_metadata");
        $journal_metadata->appendChild($xml->createElement("full_title", $this->article['publication_title'] ?? 'Congo-Afrique'));
        $journal_metadata->appendChild($xml->createElement("abbrev_title", 'CA'));
        if (!empty($this->article['citation_issn'])) {
            $issn = $xml->createElement("issn", $this->article['citation_issn']);
            $issn->setAttribute("media_type", "print");
            $journal_metadata->appendChild($issn);
        }
        $journal->appendChild($journal_metadata);

        // journal_issue
        $journal_issue = $xml->createElement("journal_issue");
        
        // publication_date est OBLIGATOIRE dans journal_issue
        $pub_date = $xml->createElement("publication_date");
        $pub_date->setAttribute("media_type", "print");
        
        if (!empty($this->article['citation_publication_date'])) {
            $date = new DateTime($this->article['citation_publication_date']);
        } else {
            // Valeur par défaut si pas de date
            $date = new DateTime();
        }
        $pub_date->appendChild($xml->createElement("year", $date->format('Y')));
        $journal_issue->appendChild($pub_date);

        if (!empty($this->article['citation_volume'])) {
            $journal_volume = $xml->createElement("journal_volume");
            $journal_volume->appendChild($xml->createElement("volume", $this->article['citation_volume']));
            $journal_issue->appendChild($journal_volume);
        }

        if (!empty($this->article['citation_issue'])) {
            $journal_issue->appendChild($xml->createElement("issue", $this->article['citation_issue']));
        }
        $journal->appendChild($journal_issue);

        // journal_article
        $journal_article = $xml->createElement("journal_article");
        $journal_article->setAttribute("publication_type", "full_text");
        if (!empty($this->article['citation_language'])) {
            $journal_article->setAttribute("xml:lang", $this->article['citation_language']);
        }

        // 1. titles (OBLIGATOIRE)
        $titles = $xml->createElement("titles");
        $titles->appendChild($xml->createElement("title", $this->article['title'] ?? 'Titre de l\'article'));
        $journal_article->appendChild($titles);

        // 2. contributors (OBLIGATOIRE)
        $contributors = $xml->createElement("contributors");
        if (!empty($this->article['author_name'])) {
            $authors = explode(';', $this->article['author_name']); // séparer plusieurs auteurs par ";"
            foreach ($authors as $index => $author) {
                $author = trim($author);
                if (!empty($author)) {
                    $person_name = $xml->createElement("person_name");
                    $person_name->setAttribute("sequence", $index === 0 ? "first" : "additional");
                    $person_name->setAttribute("contributor_role", "author");

                    $name_parts = explode(' ', $author, 2);
                    $given_name = $name_parts[0];
                    $surname = $name_parts[1] ?? $given_name;
                    $person_name->appendChild($xml->createElement("given_name", $given_name));
                    $person_name->appendChild($xml->createElement("surname", $surname));

                    if (!empty($this->article['institution'])) {
                        $affiliation = $xml->createElement("affiliation");
                        $institution = $xml->createElement("institution");
                        $institution->appendChild($xml->createElement("institution_name", $this->article['institution']));
                        $affiliation->appendChild($institution);
                        $person_name->appendChild($affiliation);
                    }

                    $contributors->appendChild($person_name);
                }
            }
        } else {
            // Auteur par défaut si aucun auteur spécifié
            $person_name = $xml->createElement("person_name");
            $person_name->setAttribute("sequence", "first");
            $person_name->setAttribute("contributor_role", "author");
            $person_name->appendChild($xml->createElement("given_name", "Auteur"));
            $person_name->appendChild($xml->createElement("surname", "Inconnu"));
            $contributors->appendChild($person_name);
        }
        $journal_article->appendChild($contributors);

        // 3. abstract (optionnel)
        if (!empty($this->article['abstract'])) {
            $abstract = $xml->createElementNS("http://www.ncbi.nlm.nih.gov/JATS1", "jats:abstract");
            $abstract->setAttribute("xml:lang", $this->article['citation_language'] ?? 'fr');
            $abstract_p = $xml->createElementNS("http://www.ncbi.nlm.nih.gov/JATS1", "jats:p");
            $abstract_p->appendChild($xml->createCDATASection($this->article['abstract']));
            $abstract->appendChild($abstract_p);
            $journal_article->appendChild($abstract);
        }

        // 4. publication_date (OBLIGATOIRE)
        $publication_date = $xml->createElement("publication_date");
        $publication_date->setAttribute("media_type", "print");
        $publication_date->appendChild($xml->createElement("year", $date->format('Y')));
        $journal_article->appendChild($publication_date);

        // 5. pages (optionnel)
        if (!empty($this->article['citation_firstpage'])) {
            $pages = $xml->createElement("pages");
            $pages->appendChild($xml->createElement("first_page", $this->article['citation_firstpage']));
            if (!empty($this->article['citation_lastpage'])) {
                $pages->appendChild($xml->createElement("last_page", $this->article['citation_lastpage']));
            }
            $journal_article->appendChild($pages);
        }

        // 6. doi_data (OBLIGATOIRE)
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
}
?>

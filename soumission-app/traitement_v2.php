<?php
require 'CrossrefXMLGenerator.php';
require 'includes/db.php';

$data = $_POST;
$date = explode('-', $data['date_pub']);

$filename = uniqid('article_') . '.pdf';
move_uploaded_file($_FILES['pdf']['tmp_name'], "uploads/$filename");

$article = [
    'id' => time(),
    'title' => $data['titre'],
    'author_firstname' => explode(' ', $data['auteur'])[1] ?? '',
    'author_lastname' => explode(' ', $data['auteur'])[0],
    'doi' => '10.64065/congoafrique.2025.' . rand(100, 999),
    'url' => 'https://congoafrique.cd/article/' . rand(100, 999),
    'volume' => $data['volume'],
    'issue' => $data['numero'],
    'year' => $date[0],
    'month' => $date[1],
    'day' => $date[2],
    'first_page' => $data['page_debut'],
    'last_page' => $data['page_fin'],
    'pdf_file' => $filename
];

try {
    // Vérifier la structure de la table existante
    $stmt = $db->query("SHOW TABLES LIKE 'articles'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        // Table existe, vérifier sa structure
        $stmt = $db->query("DESCRIBE articles");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<h3>Colonnes existantes dans la table 'articles' :</h3>";
        foreach ($columns as $col) {
            echo "- " . $col . "<br>";
        }
        
        // Adapter l'insertion selon les colonnes disponibles
        $insertFields = [];
        $insertValues = [];
        $insertPlaceholders = [];
        
        // Mapping des champs selon ce qui existe
        $fieldMapping = [
            'id' => $article['id'],
            'titre' => $article['title'],
            'title' => $article['title'],
            'auteur' => $article['author_firstname'] . ' ' . $article['author_lastname'],
            'author' => $article['author_firstname'] . ' ' . $article['author_lastname'],
            'author_firstname' => $article['author_firstname'],
            'author_lastname' => $article['author_lastname'],
            'doi' => $article['doi'],
            'url' => $article['url'],
            'volume' => $article['volume'],
            'numero' => $article['issue'],
            'issue' => $article['issue'],
            'issue_number' => $article['issue'],
            'annee' => $article['year'],
            'year' => $article['year'],
            'publication_year' => $article['year'],
            'mois' => $article['month'],
            'month' => $article['month'],
            'publication_month' => $article['month'],
            'jour' => $article['day'],
            'day' => $article['day'],
            'publication_day' => $article['day'],
            'page_debut' => $article['first_page'],
            'first_page' => $article['first_page'],
            'page_fin' => $article['last_page'],
            'last_page' => $article['last_page'],
            'fichier_pdf' => $article['pdf_file'],
            'pdf_file' => $article['pdf_file'],
            'date_creation' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        foreach ($fieldMapping as $field => $value) {
            if (in_array($field, $columns)) {
                $insertFields[] = $field;
                $insertValues[] = $value;
                $insertPlaceholders[] = '?';
            }
        }
        
        if (!empty($insertFields)) {
            $sql = "INSERT INTO articles (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $insertPlaceholders) . ")";
            echo "<p>SQL préparé : " . $sql . "</p>";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($insertValues);
            
            echo "<p style='color: green;'>✅ Article sauvegardé avec succès!</p>";
        } else {
            echo "<p style='color: red;'>❌ Aucune colonne compatible trouvée!</p>";
        }
        
    } else {
        // Créer la table si elle n'existe pas
        $createTable = "CREATE TABLE articles (
            id INT PRIMARY KEY,
            titre TEXT NOT NULL,
            auteur VARCHAR(200) NOT NULL,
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
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $db->exec($createTable);
        
        $stmt = $db->prepare("INSERT INTO articles (id, titre, auteur, doi, url, volume, numero, annee, mois, jour, page_debut, page_fin, fichier_pdf, fichier_xml) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $generator = new CrossrefXMLGenerator($article);
        $xmlFile = $generator->generate();
        
        $stmt->execute([
            $article['id'],
            $article['title'],
            $article['author_firstname'] . ' ' . $article['author_lastname'],
            $article['doi'],
            $article['url'],
            $article['volume'],
            $article['issue'],
            $article['year'],
            $article['month'],
            $article['day'],
            $article['first_page'],
            $article['last_page'],
            $article['pdf_file'],
            basename($xmlFile)
        ]);
        
        echo "<p style='color: green;'>✅ Table créée et article sauvegardé!</p>";
    }
    
    // Générer le XML Crossref
    $generator = new CrossrefXMLGenerator($article);
    $xmlFile = $generator->generate();
    
    echo "<p>✅ Fichier XML généré : " . $xmlFile . "</p>";
    
    // Au lieu de rediriger, afficher les informations
    echo "<h2>🎉 Article soumis avec succès!</h2>";
    echo "<p><strong>Titre:</strong> " . htmlspecialchars($article['title']) . "</p>";
    echo "<p><strong>DOI:</strong> " . htmlspecialchars($article['doi']) . "</p>";
    echo "<p><strong>Fichier PDF:</strong> " . $filename . "</p>";
    echo "<p><a href='uploads/" . $filename . "' target='_blank'>📄 Voir le PDF</a></p>";
    echo "<p><a href='" . $xmlFile . "' target='_blank'>📋 Télécharger XML</a></p>";
    echo "<p><a href='index.php'>🏠 Retour à l'accueil</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur lors de la sauvegarde : " . $e->getMessage() . "</p>";
    echo "<p>Code d'erreur : " . $e->getCode() . "</p>";
    
    // Afficher la structure attendue vs réelle
    echo "<h3>Informations de debug :</h3>";
    try {
        $stmt = $db->query("DESCRIBE articles");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<table border='1'>";
        echo "<tr><th>Colonne</th><th>Type</th></tr>";
        foreach ($columns as $column) {
            echo "<tr><td>" . $column['Field'] . "</td><td>" . $column['Type'] . "</td></tr>";
        }
        echo "</table>";
    } catch (Exception $e2) {
        echo "<p>Impossible d'afficher la structure : " . $e2->getMessage() . "</p>";
    }
}
?> 
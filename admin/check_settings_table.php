<?php
require_once '../config/database.php';

try {
    // Vérifier si la table settings existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'settings'");
    $tableExists = $stmt->fetch();

    if ($tableExists) {
        echo "<h3>Table 'settings' existe</h3>";

        // Afficher la structure de la table
        echo "<h4>Structure de la table:</h4>";
        $stmt = $pdo->query("DESCRIBE settings");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
        echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th><th>Extra</th></tr>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "<td>{$column['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Afficher les données actuelles
        echo "<h4>Données actuelles:</h4>";
        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($settings) {
            echo "<pre>" . print_r($settings, true) . "</pre>";
        } else {
            echo "<p>Aucune donnée trouvée avec id = 1</p>";
        }
    } else {
        echo "<h3>Table 'settings' n'existe pas</h3>";
        echo "<p>Création de la table settings...</p>";

        // Créer la table settings
        $createTableSQL = "
        CREATE TABLE settings (
            id INT PRIMARY KEY DEFAULT 1,
            site_name VARCHAR(255) NOT NULL,
            site_description TEXT,
            contact_email VARCHAR(255) NOT NULL,
            contact_phone VARCHAR(50),
            address TEXT,
            journal_name VARCHAR(255) NOT NULL,
            journal_prefix VARCHAR(50) NOT NULL,
            journal_issn VARCHAR(20) NOT NULL,
            journal_publisher VARCHAR(255) NOT NULL,
            journal_city VARCHAR(100) NOT NULL,
            journal_country VARCHAR(100) NOT NULL,
            max_file_size INT DEFAULT 5,
            allowed_file_types VARCHAR(255) DEFAULT 'pdf,jpg,jpeg,png',
            max_image_width INT DEFAULT 1200,
            max_image_height INT DEFAULT 800,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        $pdo->exec($createTableSQL);
        echo "<p>Table settings créée avec succès !</p>";

        // Insérer des données par défaut
        $insertSQL = "
        INSERT INTO settings (
            site_name, site_description, contact_email, contact_phone, address,
            journal_name, journal_prefix, journal_issn, journal_publisher, journal_city, journal_country
        ) VALUES (
            'Congo-Afrique', 'Revue scientifique panafricaine', 'contact@congoafrique.cd', '+243 XXX XXX XXX',
            'Kinshasa, République Démocratique du Congo',
            'Congo-Afrique : Revue Scientifique Panafricaine', '10.5281/zenodo.1234567', '1234-5678',
            'Université de Kinshasa', 'Kinshasa', 'République Démocratique du Congo'
        )";

        $pdo->exec($insertSQL);
        echo "<p>Données par défaut insérées avec succès !</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color: red;'>Erreur : " . $e->getMessage() . "</p>";
}
?>




<?php
require_once '../config/database.php';

try {
    // Créer la table settings si elle n'existe pas
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT PRIMARY KEY DEFAULT 1,
            site_name VARCHAR(255) NOT NULL DEFAULT 'Congo-Afrique',
            site_description TEXT DEFAULT 'Revue scientifique panafricaine',
            contact_email VARCHAR(255) NOT NULL DEFAULT 'contact@congoafrique.cd',
            contact_phone VARCHAR(50) DEFAULT '+243 XXX XXX XXX',
            address TEXT DEFAULT 'Kinshasa, République Démocratique du Congo',
            journal_name VARCHAR(255) NOT NULL DEFAULT 'Congo-Afrique : Revue Scientifique Panafricaine',
            journal_prefix VARCHAR(50) NOT NULL DEFAULT '10.5281/zenodo.1234567',
            journal_issn VARCHAR(20) NOT NULL DEFAULT '1234-5678',
            journal_publisher VARCHAR(255) NOT NULL DEFAULT 'Université de Kinshasa',
            journal_city VARCHAR(100) NOT NULL DEFAULT 'Kinshasa',
            journal_country VARCHAR(100) NOT NULL DEFAULT 'République Démocratique du Congo',
            max_file_size INT DEFAULT 10,
            allowed_file_types VARCHAR(255) DEFAULT 'pdf,doc,docx',
            max_image_width INT DEFAULT 1920,
            max_image_height INT DEFAULT 1080,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    // Vérifier si des données existent déjà
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM settings WHERE id = 1");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] == 0) {
        // Insérer les données par défaut
        $stmt = $pdo->prepare("
            INSERT INTO settings (
                id, site_name, site_description, contact_email, contact_phone, address,
                journal_name, journal_prefix, journal_issn, journal_publisher, journal_city, journal_country,
                max_file_size, allowed_file_types, max_image_width, max_image_height
            ) VALUES (
                1,
                'Congo-Afrique',
                'Revue scientifique panafricaine dédiée à la publication d\'articles de recherche dans tous les domaines scientifiques',
                'contact@congoafrique.cd',
                '+243 123 456 789',
                'Faculté des Sciences, Université de Kinshasa\nAvenue de l\'Université, Commune de Lemba\nKinshasa, République Démocratique du Congo',
                'Congo-Afrique : Revue Scientifique Panafricaine',
                '10.5281/zenodo.1234567',
                '1234-5678',
                'Université de Kinshasa',
                'Kinshasa',
                'République Démocratique du Congo',
                10,
                'pdf,doc,docx',
                1920,
                1080
            )
        ");

        $stmt->execute();
        echo "<div style='color: green; padding: 20px; background: #e8f5e8; border: 1px solid #4caf50; margin: 20px; border-radius: 8px;'>";
        echo "<h3>✅ Initialisation réussie</h3>";
        echo "<p>La table 'settings' a été créée et les données par défaut ont été insérées.</p>";
        echo "</div>";
    } else {
        echo "<div style='color: blue; padding: 20px; background: #e3f2fd; border: 1px solid #2196f3; margin: 20px; border-radius: 8px;'>";
        echo "<h3>ℹ️ Table déjà initialisée</h3>";
        echo "<p>La table 'settings' existe déjà avec des données.</p>";
        echo "</div>";
    }

    // Afficher les données actuelles
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "<div style='padding: 20px; background: #f5f5f5; border: 1px solid #ddd; margin: 20px; border-radius: 8px;'>";
    echo "<h3>📋 Données actuelles des paramètres</h3>";
    echo "<table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>";
    echo "<tr style='background: #007bff; color: white;'><th style='padding: 10px; border: 1px solid #ddd;'>Paramètre</th><th style='padding: 10px; border: 1px solid #ddd;'>Valeur</th></tr>";

    foreach ($settings as $key => $value) {
        if ($key !== 'created_at' && $key !== 'updated_at') {
            $label = ucfirst(str_replace('_', ' ', $key));
            echo "<tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>{$label}</td><td style='padding: 8px; border: 1px solid #ddd;'>{$value}</td></tr>";
        }
    }

    echo "</table>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='color: red; padding: 20px; background: #ffebee; border: 1px solid #f44336; margin: 20px; border-radius: 8px;'>";
    echo "<h3>❌ Erreur d'initialisation</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>
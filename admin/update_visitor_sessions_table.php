<?php
/**
 * Script pour mettre à jour la table visitor_sessions avec les nouvelles colonnes
 */

require_once __DIR__ . '/../config/database.php';

try {
    echo "🔄 Mise à jour de la table visitor_sessions...\n";

    // Vérifier si les colonnes existent déjà
    $stmt = $pdo->query("DESCRIBE visitor_sessions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Ajouter les nouvelles colonnes si elles n'existent pas
    $newColumns = [
        'city' => "VARCHAR(100) DEFAULT 'Inconnue'",
        'country' => "VARCHAR(100) DEFAULT 'Inconnu'",
        'country_code' => "VARCHAR(10) DEFAULT 'XX'",
        'device_type' => "VARCHAR(20) DEFAULT 'desktop'",
        'device_brand' => "VARCHAR(50) DEFAULT 'Unknown'",
        'device_model' => "VARCHAR(50) DEFAULT 'Unknown'",
        'browser' => "VARCHAR(50) DEFAULT 'Unknown'",
        'browser_version' => "VARCHAR(20) DEFAULT 'Unknown'",
        'os' => "VARCHAR(50) DEFAULT 'Unknown'",
        'os_version' => "VARCHAR(20) DEFAULT 'Unknown'",
        'architecture' => "VARCHAR(20) DEFAULT 'Unknown'",
        'engine' => "VARCHAR(20) DEFAULT 'Unknown'",
        'is_mobile' => "BOOLEAN DEFAULT FALSE"
    ];

    foreach ($newColumns as $columnName => $columnDefinition) {
        if (!in_array($columnName, $columns)) {
            try {
                $pdo->exec("ALTER TABLE visitor_sessions ADD COLUMN $columnName $columnDefinition");
                echo "✅ Colonne '$columnName' ajoutée avec succès\n";
            } catch (PDOException $e) {
                echo "⚠️ Erreur lors de l'ajout de la colonne '$columnName' : " . $e->getMessage() . "\n";
            }
        } else {
            echo "ℹ️ Colonne '$columnName' existe déjà\n";
        }
    }

    echo "✅ Mise à jour terminée !\n";

} catch (PDOException $e) {
    echo "❌ Erreur lors de la mise à jour : " . $e->getMessage() . "\n";
}
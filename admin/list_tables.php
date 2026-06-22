<?php
require_once __DIR__ . '/../config/database.php';

echo "Tables existantes dans la base de données:\n";
echo "==========================================\n";

try {
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        echo "- $table\n";
    }
    
    echo "\nTotal: " . count($tables) . " tables\n";
    
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
?>


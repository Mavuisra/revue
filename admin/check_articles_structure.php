<?php
/**
 * Script pour vérifier la structure de la table articles
 */

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'administrateur est connecté
if (!isset($_SESSION['admin'])) {
    header('Location: /admin/connexion');
    exit();
}

try {
    echo "<h2>🔍 Vérification de la structure de la table articles</h2>";
    
    // Vérifier si la table articles existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'articles'");
    if ($stmt->rowCount() === 0) {
        echo "<p style='color: red;'>❌ La table 'articles' n'existe pas !</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ La table 'articles' existe</p>";
    
    // Afficher la structure de la table
    echo "<h3>📋 Structure de la table articles :</h3>";
    $stmt = $pdo->query("DESCRIBE articles");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr style='background: #f8f9fa;'>";
    echo "<th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Défaut</th><th>Extra</th>";
    echo "</tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>" . $column['Field'] . "</strong></td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Vérifier les colonnes nécessaires pour le dashboard
    $requiredColumns = ['id', 'titre', 'annee', 'mois', 'jour'];
    $missingColumns = [];
    
    $existingColumns = array_column($columns, 'Field');
    
    foreach ($requiredColumns as $required) {
        if (!in_array($required, $existingColumns)) {
            $missingColumns[] = $required;
        }
    }
    
    if (!empty($missingColumns)) {
        echo "<p style='color: red;'>❌ Colonnes manquantes : " . implode(', ', $missingColumns) . "</p>";
    } else {
        echo "<p style='color: green;'>✅ Toutes les colonnes nécessaires sont présentes</p>";
    }
    
    // Afficher quelques exemples de données
    echo "<h3>📊 Exemples de données :</h3>";
    $stmt = $pdo->query("SELECT * FROM articles LIMIT 5");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($articles)) {
        echo "<p>Aucun article trouvé dans la table</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background: #f8f9fa;'>";
        foreach (array_keys($articles[0]) as $header) {
            echo "<th>" . $header . "</th>";
        }
        echo "</tr>";
        
        foreach ($articles as $article) {
            echo "<tr>";
            foreach ($article as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Compter le nombre total d'articles
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM articles");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Nombre total d'articles :</strong> " . $count['total'] . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}
?> 
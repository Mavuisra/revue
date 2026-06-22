<?php
// includes/db.php - Connexion à la base MySQL (XAMPP)
$host = 'localhost';
$dbname = 'congo2568371';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Alias pour compatibilité avec l'ancien code
    $db = $pdo;
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
} ?>

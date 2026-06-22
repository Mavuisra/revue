<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier la session actuelle
echo "<h2>État de la session actuelle :</h2>";
echo "<pre>";
var_dump($_SESSION);
echo "</pre>";

// Vérifier la fonction isAdmin
echo "<h2>Résultat de isAdmin() :</h2>";
echo "<p>isAdmin() retourne : " . (isAdmin() ? 'TRUE' : 'FALSE') . "</p>";

// Vérifier les administrateurs dans la base de données
echo "<h2>Administrateurs dans la base de données :</h2>";
try {
    $stmt = $pdo->query("SELECT id, username, email, is_active, last_login FROM admins");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($admins)) {
        echo "<p style='color: red;'>Aucun administrateur trouvé dans la base de données !</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Actif</th><th>Dernière connexion</th></tr>";
        foreach ($admins as $admin) {
            echo "<tr>";
            echo "<td>{$admin['id']}</td>";
            echo "<td>{$admin['username']}</td>";
            echo "<td>{$admin['email']}</td>";
            echo "<td>" . ($admin['is_active'] ? 'Oui' : 'Non') . "</td>";
            echo "<td>{$admin['last_login']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Erreur de base de données : " . $e->getMessage() . "</p>";
}

// Test de connexion rapide avec le premier admin trouvé
if (!empty($admins)) {
    $testAdmin = $admins[0];
    echo "<h2>Test de connexion avec {$testAdmin['username']} :</h2>";

    // Simuler la création de session comme dans login.php
    $_SESSION['admin'] = [
        'id' => $testAdmin['id'],
        'username' => $testAdmin['username'],
        'email' => $testAdmin['email'],
        'name' => $testAdmin['username'],
        'is_active' => $testAdmin['is_active']
    ];

    echo "<p>Session admin créée. isAdmin() retourne maintenant : " . (isAdmin() ? 'TRUE' : 'FALSE') . "</p>";
    echo "<p><a href='tableau-de-bord'>Aller au tableau de bord</a></p>";
}
?>
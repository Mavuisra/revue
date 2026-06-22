<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Créer la table admins si elle n'existe pas
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_login DATETIME DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Vérifier si l'admin existe déjà
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute(['admin@congo-afrique.com']);
    
    if ($stmt->rowCount() == 0) {
        // Créer l'administrateur
        $hashedPassword = password_hash('CA2025', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([
            'Administrateur',
            'admin@congo-afrique.com',
            $hashedPassword
        ]);
        
        echo "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); background-color: #fff;'>";
        echo "<h2 style='color: #28a745; text-align: center;'>Compte administrateur créé avec succès!</h2>";
        echo "<div style='background-color: #f8f9fa; padding: 20px; border-radius: 4px; margin: 20px 0;'>";
        echo "<p><strong>Email:</strong> admin@congo-afrique.com</p>";
        echo "<p><strong>Mot de passe:</strong> CA2025</p>";
        echo "</div>";
        echo "<div style='text-align: center;'>";
        echo "<a href='/admin/connexion' style='display: inline-block; background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Aller à la page de connexion</a>";
        echo "</div>";
        echo "</div>";
    } else {
        echo "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); background-color: #fff;'>";
        echo "<h2 style='color: #dc3545; text-align: center;'>Un compte administrateur existe déjà.</h2>";
        echo "<div style='text-align: center; margin-top: 20px;'>";
        echo "<a href='/admin/connexion' style='display: inline-block; background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Aller à la page de connexion</a>";
        echo "</div>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); background-color: #fff;'>";
    echo "<h2 style='color: #dc3545; text-align: center;'>Erreur</h2>";
    echo "<p style='text-align: center;'>Erreur lors de la création du compte administrateur : " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?> 
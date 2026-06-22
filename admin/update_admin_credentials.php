<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Mise à jour de la table users
    $stmt = $pdo->prepare("UPDATE users SET email = ?, password = ? WHERE role = 'admin' LIMIT 1");
    $hashedPassword = password_hash('CAadmin1@2025', PASSWORD_DEFAULT);
    $stmt->execute(['admin@congoafrique.cd', $hashedPassword]);
    
    // Mise à jour de la table admins
    $stmt = $pdo->prepare("UPDATE admins SET email = ?, password = ? WHERE 1 LIMIT 1");
    $stmt->execute(['admin@congoafrique.cd', $hashedPassword]);
    
    echo "Les informations de connexion de l'administrateur ont été mises à jour avec succès.";
    echo "<br>Email: admin@congoafrique.cd";
    echo "<br>Mot de passe: CAadmin1@2025";
    
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour : " . $e->getMessage();
}
?> 
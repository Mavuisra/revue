<?php
require_once 'database.php';

try {
    // Vérifier si la colonne expires existe
    $result = $pdo->query("SHOW COLUMNS FROM password_resets LIKE 'expires'");
    if ($result->rowCount() > 0) {
        // Renommer la colonne expires en expires_at
        $pdo->exec("ALTER TABLE password_resets CHANGE expires expires_at DATETIME NOT NULL");
        error_log("Colonne 'expires' renommée en 'expires_at'");
    }

    // Vérifier si la colonne expires_at existe
    $result = $pdo->query("SHOW COLUMNS FROM password_resets LIKE 'expires_at'");
    if ($result->rowCount() == 0) {
        // Ajouter la colonne expires_at si elle n'existe pas
        $pdo->exec("ALTER TABLE password_resets ADD COLUMN expires_at DATETIME NOT NULL AFTER token");
        error_log("Colonne 'expires_at' ajoutée");
    }

    // Modifier la contrainte de clé étrangère dans la table messages
    $pdo->exec("ALTER TABLE messages DROP FOREIGN KEY messages_ibfk_1");
    $pdo->exec("ALTER TABLE messages ADD CONSTRAINT messages_ibfk_1 FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE");
    echo "Contrainte de clé étrangère modifiée dans la table messages\n";

    error_log("Structure de la table password_resets mise à jour avec succès");
} catch(PDOException $e) {
    error_log("Erreur lors de la mise à jour de la table password_resets : " . $e->getMessage());
} 
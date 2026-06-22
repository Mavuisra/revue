<?php
require_once __DIR__ . '/../config/database.php';

try {
    // Ajouter les colonnes manquantes si elles n'existent pas
    $pdo->exec("
        ALTER TABLE users
        ADD COLUMN IF NOT EXISTS full_name VARCHAR(100) AFTER username,
        ADD COLUMN IF NOT EXISTS bio TEXT AFTER email,
        ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER bio,
        ADD COLUMN IF NOT EXISTS address TEXT AFTER phone
    ");

    echo "Les colonnes ont été ajoutées avec succès à la table users.";
} catch (PDOException $e) {
    echo "Erreur lors de la mise à jour de la table : " . $e->getMessage();
} 
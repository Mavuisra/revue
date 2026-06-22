<?php
/**
 * Fichier de test pour vérifier l'accès au script d'installation
 */

echo "<h1>Test d'accès</h1>";

// Vérifier si le fichier existe
$installFile = __DIR__ . '/install_security_system.php';
if (file_exists($installFile)) {
    echo "<p style='color: green;'>✅ Fichier install_security_system.php trouvé</p>";
    echo "<p>Chemin: " . realpath($installFile) . "</p>";
} else {
    echo "<p style='color: red;'>❌ Fichier install_security_system.php NON trouvé</p>";
    echo "<p>Chemin recherché: " . $installFile . "</p>";
}

// Vérifier les permissions
if (file_exists($installFile)) {
    echo "<h2>Permissions</h2>";
    echo "<p>Lisible: " . (is_readable($installFile) ? "✅ Oui" : "❌ Non") . "</p>";
    echo "<p>Exécutable: " . (is_executable($installFile) ? "✅ Oui" : "❌ Non") . "</p>";
}

// Vérifier la session
echo "<h2>Session</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "<p>Session démarrée: " . (session_status() === PHP_SESSION_ACTIVE ? "✅ Oui" : "❌ Non") . "</p>";
echo "<p>User ID: " . ($_SESSION['user_id'] ?? 'Non défini') . "</p>";
echo "<p>Role: " . ($_SESSION['role'] ?? 'Non défini') . "</p>";

// Vérifier les fichiers requis
echo "<h2>Fichiers requis</h2>";
$requiredFiles = [
    '../config/database.php',
    '../config/security_config.php',
    '../includes/security_helpers.php'
];

foreach ($requiredFiles as $file) {
    $fullPath = __DIR__ . '/' . $file;
    if (file_exists($fullPath)) {
        echo "<p style='color: green;'>✅ " . $file . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ " . $file . " (non trouvé mais peut être créé)</p>";
    }
}

echo "<hr>";
echo "<p><a href='install_security_system.php'>Essayer d'accéder au script d'installation</a></p>";
?>








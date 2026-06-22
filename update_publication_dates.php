<?php
/**
 * Script de mise à jour des dates de publication des articles
 * Met à jour tous les articles pour que leur jour de publication soit choisi aléatoirement
 * entre les derniers jours du mois (28, 29, 30, 31) selon le nombre de jours du mois
 * 
 * @author Assistant IA
 * @version 1.1
 */

// Configuration de la base de données
require_once 'config/config.php';

// Fonction pour se connecter à la base de données
function connectToDatabase() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    }
}

// Fonction pour déterminer les jours possibles selon le mois
function getPossibleDays($month, $year) {
    // Nombre de jours dans chaque mois (année non bissextile)
    $daysInMonth = [
        1 => 31, 2 => 28, 3 => 31, 4 => 30, 5 => 31, 6 => 30,
        7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31
    ];
    
    // Vérifier si c'est une année bissextile pour février
    if ($month == 2 && date('L', mktime(0, 0, 0, 1, 1, $year))) {
        $daysInMonth[2] = 29;
    }
    
    $maxDays = $daysInMonth[$month];
    
    // Définir les jours possibles (28, 29, 30, 31) selon le mois
    $possibleDays = [];
    
    if ($maxDays >= 28) $possibleDays[] = 28;
    if ($maxDays >= 29) $possibleDays[] = 29;
    if ($maxDays >= 30) $possibleDays[] = 30;
    if ($maxDays >= 31) $possibleDays[] = 31;
    
    return $possibleDays;
}

// Fonction pour choisir un jour aléatoire
function getRandomDay($month, $year) {
    $possibleDays = getPossibleDays($month, $year);
    return $possibleDays[array_rand($possibleDays)];
}

// Fonction pour mettre à jour les dates de publication
function updatePublicationDates($pdo) {
    echo "<h2>🔄 Mise à jour des dates de publication</h2>\n";
    
    try {
        // Vérifier si la table articles existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'articles'");
        if ($stmt->rowCount() === 0) {
            echo "<p style='color: red;'>❌ La table 'articles' n'existe pas dans la base de données.</p>\n";
            return false;
        }
        
        // Vérifier la structure de la table
        $stmt = $pdo->query("DESCRIBE articles");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Vérifier si les colonnes nécessaires existent
        $requiredColumns = ['annee', 'mois', 'jour'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (!empty($missingColumns)) {
            echo "<p style='color: red;'>❌ Colonnes manquantes dans la table 'articles' : " . implode(', ', $missingColumns) . "</p>\n";
            return false;
        }
        
        echo "<p style='color: green;'>✅ Structure de la table vérifiée</p>\n";
        
        // Compter le nombre total d'articles
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM articles");
        $totalArticles = $stmt->fetch()['total'];
        
        echo "<p>📊 Nombre total d'articles à traiter : <strong>{$totalArticles}</strong></p>\n";
        
        if ($totalArticles === 0) {
            echo "<p style='color: orange;'>⚠️ Aucun article trouvé dans la base de données.</p>\n";
            return true;
        }
        
        // Récupérer tous les articles avec leurs dates actuelles
        $stmt = $pdo->query("SELECT id, titre, annee, mois, jour FROM articles ORDER BY id");
        $articles = $stmt->fetchAll();
        
        $updatedCount = 0;
        $skippedCount = 0;
        
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>\n";
        echo "<h3>📝 Détail des mises à jour :</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>\n";
        echo "<tr style='background: #e9ecef;'>\n";
        echo "<th>ID</th>\n";
        echo "<th>Titre</th>\n";
        echo "<th>Date actuelle</th>\n";
        echo "<th>Jours possibles</th>\n";
        echo "<th>Nouvelle date</th>\n";
        echo "<th>Statut</th>\n";
        echo "</tr>\n";
        
        foreach ($articles as $article) {
            $currentDay = $article['jour'];
            $month = $article['mois'];
            $year = $article['annee'];
            
            // Obtenir les jours possibles pour ce mois
            $possibleDays = getPossibleDays($month, $year);
            $newDay = getRandomDay($month, $year);
            
            // Vérifier si la mise à jour est nécessaire
            if (in_array($currentDay, $possibleDays)) {
                $status = "⏭️ Déjà dans la plage valide";
                $skippedCount++;
            } else {
                // Mettre à jour la date
                $stmt = $pdo->prepare("UPDATE articles SET jour = ? WHERE id = ?");
                $stmt->execute([$newDay, $article['id']]);
                
                if ($stmt->rowCount() > 0) {
                    $status = "✅ Mis à jour";
                    $updatedCount++;
                } else {
                    $status = "❌ Erreur";
                }
            }
            
            // Afficher les détails
            $currentDate = sprintf("%04d-%02d-%02d", $year, $month, $currentDay);
            $newDate = sprintf("%04d-%02d-%02d", $year, $month, $newDay);
            $possibleDaysStr = implode(', ', $possibleDays);
            
            echo "<tr>\n";
            echo "<td>{$article['id']}</td>\n";
            echo "<td>" . htmlspecialchars(substr($article['titre'], 0, 40)) . (strlen($article['titre']) > 40 ? '...' : '') . "</td>\n";
            echo "<td>{$currentDate}</td>\n";
            echo "<td>{$possibleDaysStr}</td>\n";
            echo "<td>{$newDate}</td>\n";
            echo "<td>{$status}</td>\n";
            echo "</tr>\n";
        }
        
        echo "</table>\n";
        echo "</div>\n";
        
        // Résumé final
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>\n";
        echo "<h3>📊 Résumé de l'opération :</h3>\n";
        echo "<ul>\n";
        echo "<li><strong>Total d'articles traités :</strong> {$totalArticles}</li>\n";
        echo "<li><strong>Articles mis à jour :</strong> {$updatedCount}</li>\n";
        echo "<li><strong>Articles déjà dans la plage valide :</strong> {$skippedCount}</li>\n";
        echo "</ul>\n";
        echo "</div>\n";
        
        if ($updatedCount > 0) {
            echo "<p style='color: green; font-weight: bold;'>🎉 Mise à jour terminée avec succès !</p>\n";
        } else {
            echo "<p style='color: blue; font-weight: bold;'>ℹ️ Aucune mise à jour nécessaire.</p>\n";
        }
        
        return true;
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Erreur lors de la mise à jour : " . htmlspecialchars($e->getMessage()) . "</p>\n";
        return false;
    }
}

// Fonction pour afficher les statistiques après mise à jour
function displayStatistics($pdo) {
    echo "<h2>📈 Statistiques après mise à jour</h2>\n";
    
    try {
        // Compter les articles par mois
        $stmt = $pdo->query("
            SELECT 
                mois,
                COUNT(*) as nombre_articles,
                GROUP_CONCAT(DISTINCT annee ORDER BY annee) as annees
            FROM articles 
            GROUP BY mois 
            ORDER BY mois
        ");
        $stats = $stmt->fetchAll();
        
        echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>\n";
        echo "<h3>📅 Répartition par mois :</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr style='background: #bbdefb;'>\n";
        echo "<th>Mois</th>\n";
        echo "<th>Nombre d'articles</th>\n";
        echo "<th>Années</th>\n";
        echo "<th>Jours possibles</th>\n";
        echo "</tr>\n";
        
        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];
        
        foreach ($stats as $stat) {
            $moisNom = $moisNoms[$stat['mois']] ?? "Mois {$stat['mois']}";
            $possibleDays = getPossibleDays($stat['mois'], 2024); // Année exemple
            $possibleDaysStr = implode(', ', $possibleDays);
            
            echo "<tr>\n";
            echo "<td>{$moisNom}</td>\n";
            echo "<td>{$stat['nombre_articles']}</td>\n";
            echo "<td>{$stat['annees']}</td>\n";
            echo "<td>{$possibleDaysStr}</td>\n";
            echo "</tr>\n";
        }
        
        echo "</table>\n";
        echo "</div>\n";
        
        // Vérifier que tous les articles ont des jours valides
        $stmt = $pdo->query("
            SELECT COUNT(*) as total 
            FROM articles 
            WHERE jour NOT IN (28, 29, 30, 31)
        ");
        $nonConformes = $stmt->fetch()['total'];
        
        if ($nonConformes == 0) {
            echo "<p style='color: green;'>✅ Tous les articles ont maintenant des jours valides (28-31).</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Attention : {$nonConformes} articles n'ont pas des jours valides.</p>\n";
        }
        
        // Afficher la répartition des jours utilisés
        $stmt = $pdo->query("
            SELECT jour, COUNT(*) as nombre_articles
            FROM articles 
            GROUP BY jour 
            ORDER BY jour
        ");
        $jourStats = $stmt->fetchAll();
        
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>\n";
        echo "<h3>📊 Répartition des jours utilisés :</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr style='background: #ffeaa7;'>\n";
        echo "<th>Jour</th>\n";
        echo "<th>Nombre d'articles</th>\n";
        echo "<th>Pourcentage</th>\n";
        echo "</tr>\n";
        
        $totalArticles = array_sum(array_column($jourStats, 'nombre_articles'));
        
        foreach ($jourStats as $jourStat) {
            $pourcentage = $totalArticles > 0 ? round(($jourStat['nombre_articles'] / $totalArticles) * 100, 1) : 0;
            echo "<tr>\n";
            echo "<td>{$jourStat['jour']}</td>\n";
            echo "<td>{$jourStat['nombre_articles']}</td>\n";
            echo "<td>{$pourcentage}%</td>\n";
            echo "</tr>\n";
        }
        
        echo "</table>\n";
        echo "</div>\n";
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Erreur lors de l'affichage des statistiques : " . htmlspecialchars($e->getMessage()) . "</p>\n";
    }
}

// Fonction principale
function main() {
    echo "<!DOCTYPE html>\n";
    echo "<html lang='fr'>\n";
    echo "<head>\n";
    echo "<meta charset='UTF-8'>\n";
    echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
    echo "<title>Mise à jour des dates de publication</title>\n";
    echo "<style>\n";
    echo "body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }\n";
    echo "h1, h2, h3 { color: #333; }\n";
    echo "table { border-collapse: collapse; margin: 10px 0; }\n";
    echo "th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }\n";
    echo "th { background-color: #f2f2f2; }\n";
    echo ".success { color: green; }\n";
    echo ".error { color: red; }\n";
    echo ".warning { color: orange; }\n";
    echo ".info { color: blue; }\n";
    echo "</style>\n";
    echo "</head>\n";
    echo "<body>\n";
    
    echo "<h1>📅 Script de mise à jour des dates de publication</h1>\n";
    echo "<p><strong>Objectif :</strong> Mettre à jour tous les articles pour que leur jour de publication soit choisi aléatoirement entre les derniers jours du mois (28, 29, 30, 31) selon le nombre de jours du mois.</p>\n";
    
    // Se connecter à la base de données
    $pdo = connectToDatabase();
    echo "<p style='color: green;'>✅ Connexion à la base de données établie</p>\n";
    
    // Effectuer la mise à jour
    $success = updatePublicationDates($pdo);
    
    if ($success) {
        // Afficher les statistiques
        displayStatistics($pdo);
    }
    
    echo "<hr>\n";
    echo "<p><em>Script exécuté le " . date('d/m/Y à H:i:s') . "</em></p>\n";
    echo "</body>\n";
    echo "</html>\n";
}

// Exécuter le script
main();
?> 
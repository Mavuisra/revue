<?php
/**
 * Script CLI de mise à jour des dates de publication des articles
 * Met à jour tous les articles pour que leur jour de publication soit choisi aléatoirement
 * entre les derniers jours du mois (28, 29, 30, 31) selon le nombre de jours du mois
 * 
 * Usage: php update_publication_dates_cli.php [--dry-run] [--verbose]
 * 
 * @author Assistant IA
 * @version 1.1
 */

// Configuration de la base de données
require_once 'config/config.php';

// Gestion des arguments en ligne de commande
$options = getopt('', ['dry-run', 'verbose', 'help']);

if (isset($options['help'])) {
    echo "Script de mise à jour des dates de publication des articles\n\n";
    echo "Usage: php update_publication_dates_cli.php [options]\n\n";
    echo "Options:\n";
    echo "  --dry-run    Affiche ce qui serait fait sans effectuer les modifications\n";
    echo "  --verbose    Affiche des informations détaillées\n";
    echo "  --help       Affiche cette aide\n\n";
    echo "Exemples:\n";
    echo "  php update_publication_dates_cli.php                    # Exécution normale\n";
    echo "  php update_publication_dates_cli.php --dry-run          # Simulation\n";
    echo "  php update_publication_dates_cli.php --verbose          # Mode détaillé\n";
    exit(0);
}

$dryRun = isset($options['dry-run']);
$verbose = isset($options['verbose']);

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
        die("Erreur de connexion à la base de données : " . $e->getMessage() . "\n");
    }
}

// Fonction pour afficher les messages
function logMessage($message, $type = 'info') {
    global $verbose;
    
    $prefix = '';
    switch ($type) {
        case 'success':
            $prefix = '✅ ';
            break;
        case 'error':
            $prefix = '❌ ';
            break;
        case 'warning':
            $prefix = '⚠️ ';
            break;
        case 'info':
            $prefix = 'ℹ️ ';
            break;
        case 'debug':
            if (!$verbose) return;
            $prefix = '🔍 ';
            break;
    }
    
    echo $prefix . $message . "\n";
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
function updatePublicationDates($pdo, $dryRun = false, $verbose = false) {
    logMessage("Début de la mise à jour des dates de publication", 'info');
    
    if ($dryRun) {
        logMessage("Mode simulation activé - aucune modification ne sera effectuée", 'warning');
    }
    
    try {
        // Vérifier si la table articles existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'articles'");
        if ($stmt->rowCount() === 0) {
            logMessage("La table 'articles' n'existe pas dans la base de données", 'error');
            return false;
        }
        
        // Vérifier la structure de la table
        $stmt = $pdo->query("DESCRIBE articles");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Vérifier si les colonnes nécessaires existent
        $requiredColumns = ['annee', 'mois', 'jour'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (!empty($missingColumns)) {
            logMessage("Colonnes manquantes dans la table 'articles' : " . implode(', ', $missingColumns), 'error');
            return false;
        }
        
        logMessage("Structure de la table vérifiée", 'success');
        
        // Compter le nombre total d'articles
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM articles");
        $totalArticles = $stmt->fetch()['total'];
        
        logMessage("Nombre total d'articles à traiter : {$totalArticles}", 'info');
        
        if ($totalArticles === 0) {
            logMessage("Aucun article trouvé dans la base de données", 'warning');
            return true;
        }
        
        // Récupérer tous les articles avec leurs dates actuelles
        $stmt = $pdo->query("SELECT id, titre, annee, mois, jour FROM articles ORDER BY id");
        $articles = $stmt->fetchAll();
        
        $updatedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        
        if ($verbose) {
            echo "\nDétail des mises à jour :\n";
            echo str_repeat('-', 90) . "\n";
            printf("%-5s %-35s %-12s %-15s %-12s %s\n", "ID", "Titre", "Date actuelle", "Jours possibles", "Nouvelle date", "Statut");
            echo str_repeat('-', 90) . "\n";
        }
        
        foreach ($articles as $article) {
            $currentDay = $article['jour'];
            $month = $article['mois'];
            $year = $article['annee'];
            
            // Obtenir les jours possibles pour ce mois
            $possibleDays = getPossibleDays($month, $year);
            $newDay = getRandomDay($month, $year);
            
            // Vérifier si la mise à jour est nécessaire
            if (in_array($currentDay, $possibleDays)) {
                $status = "Déjà dans la plage valide";
                $skippedCount++;
            } else {
                if (!$dryRun) {
                    // Mettre à jour la date
                    $stmt = $pdo->prepare("UPDATE articles SET jour = ? WHERE id = ?");
                    $stmt->execute([$newDay, $article['id']]);
                    
                    if ($stmt->rowCount() > 0) {
                        $status = "Mis à jour";
                        $updatedCount++;
                    } else {
                        $status = "Erreur";
                        $errorCount++;
                    }
                } else {
                    $status = "Sera mis à jour";
                    $updatedCount++;
                }
            }
            
            if ($verbose) {
                $currentDate = sprintf("%04d-%02d-%02d", $year, $month, $currentDay);
                $newDate = sprintf("%04d-%02d-%02d", $year, $month, $newDay);
                $possibleDaysStr = implode(',', $possibleDays);
                $titre = substr($article['titre'], 0, 32) . (strlen($article['titre']) > 32 ? '...' : '');
                
                printf("%-5s %-35s %-12s %-15s %-12s %s\n", 
                    $article['id'], 
                    $titre, 
                    $currentDate, 
                    $possibleDaysStr, 
                    $newDate, 
                    $status
                );
            }
        }
        
        if ($verbose) {
            echo str_repeat('-', 90) . "\n";
        }
        
        // Résumé final
        echo "\nRésumé de l'opération :\n";
        echo str_repeat('-', 40) . "\n";
        echo "Total d'articles traités : {$totalArticles}\n";
        echo "Articles mis à jour : {$updatedCount}\n";
        echo "Articles déjà dans la plage valide : {$skippedCount}\n";
        if ($errorCount > 0) {
            echo "Erreurs : {$errorCount}\n";
        }
        
        if ($updatedCount > 0 && !$dryRun) {
            logMessage("Mise à jour terminée avec succès !", 'success');
        } elseif ($updatedCount > 0 && $dryRun) {
            logMessage("Simulation terminée - {$updatedCount} articles seraient mis à jour", 'info');
        } else {
            logMessage("Aucune mise à jour nécessaire", 'info');
        }
        
        return true;
        
    } catch (PDOException $e) {
        logMessage("Erreur lors de la mise à jour : " . $e->getMessage(), 'error');
        return false;
    }
}

// Fonction pour afficher les statistiques après mise à jour
function displayStatistics($pdo, $verbose = false) {
    logMessage("Affichage des statistiques", 'info');
    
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
        
        if ($verbose) {
            echo "\nRépartition par mois :\n";
            echo str_repeat('-', 60) . "\n";
            printf("%-12s %-20s %-15s %s\n", "Mois", "Nombre d'articles", "Années", "Jours possibles");
            echo str_repeat('-', 60) . "\n";
            
            $moisNoms = [
                1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
            ];
            
            foreach ($stats as $stat) {
                $moisNom = $moisNoms[$stat['mois']] ?? "Mois {$stat['mois']}";
                $possibleDays = getPossibleDays($stat['mois'], 2024); // Année exemple
                $possibleDaysStr = implode(',', $possibleDays);
                
                printf("%-12s %-20s %-15s %s\n", $moisNom, $stat['nombre_articles'], $stat['annees'], $possibleDaysStr);
            }
            echo str_repeat('-', 60) . "\n";
        }
        
        // Vérifier que tous les articles ont des jours valides
        $stmt = $pdo->query("
            SELECT COUNT(*) as total 
            FROM articles 
            WHERE jour NOT IN (28, 29, 30, 31)
        ");
        $nonConformes = $stmt->fetch()['total'];
        
        if ($nonConformes == 0) {
            logMessage("Tous les articles ont maintenant des jours valides (28-31)", 'success');
        } else {
            logMessage("Attention : {$nonConformes} articles n'ont pas des jours valides", 'warning');
        }
        
        // Afficher la répartition des jours utilisés
        $stmt = $pdo->query("
            SELECT jour, COUNT(*) as nombre_articles
            FROM articles 
            GROUP BY jour 
            ORDER BY jour
        ");
        $jourStats = $stmt->fetchAll();
        
        if ($verbose) {
            echo "\nRépartition des jours utilisés :\n";
            echo str_repeat('-', 40) . "\n";
            printf("%-8s %-20s %s\n", "Jour", "Nombre d'articles", "Pourcentage");
            echo str_repeat('-', 40) . "\n";
            
            $totalArticles = array_sum(array_column($jourStats, 'nombre_articles'));
            
            foreach ($jourStats as $jourStat) {
                $pourcentage = $totalArticles > 0 ? round(($jourStat['nombre_articles'] / $totalArticles) * 100, 1) : 0;
                printf("%-8s %-20s %s%%\n", $jourStat['jour'], $jourStat['nombre_articles'], $pourcentage);
            }
            echo str_repeat('-', 40) . "\n";
        }
        
    } catch (PDOException $e) {
        logMessage("Erreur lors de l'affichage des statistiques : " . $e->getMessage(), 'error');
    }
}

// Fonction principale
function main() {
    global $dryRun, $verbose;
    
    echo "📅 Script de mise à jour des dates de publication (CLI)\n";
    echo "Objectif : Mettre à jour tous les articles pour que leur jour de publication soit choisi aléatoirement entre les derniers jours du mois (28, 29, 30, 31) selon le nombre de jours du mois\n\n";
    
    // Se connecter à la base de données
    $pdo = connectToDatabase();
    logMessage("Connexion à la base de données établie", 'success');
    
    // Effectuer la mise à jour
    $success = updatePublicationDates($pdo, $dryRun, $verbose);
    
    if ($success) {
        // Afficher les statistiques
        displayStatistics($pdo, $verbose);
    }
    
    echo "\n" . str_repeat('-', 50) . "\n";
    echo "Script exécuté le " . date('d/m/Y à H:i:s') . "\n";
}

// Exécuter le script
main();
?> 
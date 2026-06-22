<?php
/**
 * Script de ligne de commande pour soumettre les articles existants à Crossref
 * Usage: php batch_submit_crossref.php [options]
 * 
 * Options:
 * --limit=N    Nombre d'articles à traiter (défaut: 50)
 * --offset=N   Décalage pour reprendre où on s'est arrêté (défaut: 0)
 * --dry-run    Mode test sans soumettre réellement
 * --verbose    Affichage détaillé
 * --help       Afficher l'aide
 */

// Vérifier que le script est exécuté en ligne de commande
if (php_sapi_name() !== 'cli') {
    die("Ce script doit être exécuté en ligne de commande.\n");
}

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Inclure les classes nécessaires
require_once __DIR__ . '/../soumission-app/CrossrefXMLGenerator.php';
require_once __DIR__ . '/../soumission-app/includes/crossref_config.php';
require_once __DIR__ . '/../soumission-app/includes/crossref_deposit.php';

// Parser les arguments de ligne de commande
$options = getopt('', ['limit:', 'offset:', 'dry-run', 'verbose', 'help']);

// Afficher l'aide si demandé
if (isset($options['help'])) {
    echo "Script de soumission Crossref pour articles existants\n\n";
    echo "Usage: php batch_submit_crossref.php [options]\n\n";
    echo "Options:\n";
    echo "  --limit=N    Nombre d'articles à traiter (défaut: 50)\n";
    echo "  --offset=N   Décalage pour reprendre où on s'est arrêté (défaut: 0)\n";
    echo "  --dry-run    Mode test sans soumettre réellement\n";
    echo "  --verbose    Affichage détaillé\n";
    echo "  --help       Afficher cette aide\n\n";
    echo "Exemples:\n";
    echo "  php batch_submit_crossref.php --limit=10\n";
    echo "  php batch_submit_crossref.php --offset=50 --limit=20 --dry-run\n";
    echo "  php batch_submit_crossref.php --verbose\n";
    exit(0);
}

// Configuration
$limit = isset($options['limit']) ? (int)$options['limit'] : 50;
$offset = isset($options['offset']) ? (int)$options['offset'] : 0;
$dry_run = isset($options['dry-run']);
$verbose = isset($options['verbose']);

// Fonction de log
function logMessage($message, $type = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    echo "[{$timestamp}] [{$type}] {$message}\n";
}

// Fonction pour soumettre un article à Crossref
function submitArticleToCrossref($article, $pdo, $options = []) {
    $verbose = $options['verbose'] ?? false;
    $dry_run = $options['dry_run'] ?? false;
    
    try {
        if ($verbose) {
            echo "  → Traitement de l'article ID: {$article['id']}\n";
        }
        
        // Générer le DOI s'il n'existe pas
        if (empty($article['doi'])) {
            $year = date('Y', strtotime($article['submitted_at']));
            $volume = $article['citation_volume'] ?? '1';
            $issue = $article['citation_issue'] ?? '1';
            $doi = DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article['id']}";
            
            if (!$dry_run) {
                // Mettre à jour le DOI dans la base de données
                $stmt = $pdo->prepare("UPDATE article_submissions SET doi = ? WHERE id = ?");
                $stmt->execute([$doi, $article['id']]);
            }
            $article['doi'] = $doi;
            
            if ($verbose) {
                echo "  → DOI généré: {$doi}\n";
            }
        }
        
        // Séparer le nom complet en prénom et nom
        $nameParts = explode(' ', $article['author_name'], 2);
        $firstname = $nameParts[0] ?? '';
        $lastname = $nameParts[1] ?? '';
        
        // Préparer les données pour Crossref (format identique à publish_articles.php)
        $crossrefData = [
            'id' => $article['id'],
            'title' => $article['title'],
            'author_firstname' => $firstname,
            'author_lastname' => $lastname,
            'author_email' => $article['email'] ?? '',
            'author_affiliation' => '', // Toujours vide pour Crossref
            'author_orcid' => '',
            'keywords' => $article['citation_keywords'] ?? '',
            'language' => $article['citation_language'] ?? 'fr',
            'article_type' => 'full_text',
            'license' => '',
            'doi' => $article['doi'],
            'url' => 'https://congoafrique.cd/article/' . $article['id'],
            'volume' => $article['citation_volume'] ?? '1',
            'issue' => $article['citation_issue'] ?? '1',
            'date_pub' => $article['citation_publication_date'] ?? date('Y-m-d'),
            'first_page' => $article['citation_firstpage'] ?? '',
            'last_page' => $article['citation_lastpage'] ?? ''
        ];
        
        if ($verbose) {
            echo "  → Génération du XML Crossref...\n";
        }
        
        // Générer le XML Crossref
        $outputPath = __DIR__ . '/../soumission-app/crossref_exports/';
        if (!is_dir($outputPath)) {
            mkdir($outputPath, 0777, true);
        }
        
        $xmlGenerator = new CrossrefXMLGenerator($crossrefData, $outputPath);
        $xmlFile = $xmlGenerator->generate();
        
        if ($dry_run) {
            echo "  → [DRY RUN] XML généré: {$xmlFile}\n";
            return [
                'success' => true,
                'message' => '[DRY RUN] XML généré avec succès',
                'doi' => $article['doi']
            ];
        }
        
        if ($verbose) {
            echo "  → Soumission à Crossref...\n";
        }
        
        // Soumettre à Crossref en utilisant la même méthode que publish_articles.php
        $crossrefLogin = CROSSREF_LOGIN;
        $crossrefDeposit = new CrossrefDeposit(
            $crossrefLogin,
            CROSSREF_PASSWORD,
            CROSSREF_TEST_MODE
        );
        $crossrefResult = $crossrefDeposit->deposit($xmlFile);
        
        // Enregistrer le résultat dans la base de données
        if ($crossrefResult['success']) {
            $stmt = $pdo->prepare("
                INSERT INTO crossref_deposits (article_id, doi, status, http_code, response, created_at)
                VALUES (?, ?, 'success', ?, ?, NOW())
            ");
            $stmt->execute([
                $article['id'],
                $article['doi'],
                $crossrefResult['http_code'],
                substr($crossrefResult['response'], 0, 1000)
            ]);
            
            if ($verbose) {
                echo "  → ✅ Soumission réussie (HTTP {$crossrefResult['http_code']})\n";
            }
            
            return [
                'success' => true,
                'message' => 'Article soumis avec succès à Crossref',
                'doi' => $article['doi']
            ];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO crossref_deposits (article_id, doi, status, http_code, response, error, created_at)
                VALUES (?, ?, 'failed', ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $article['id'],
                $article['doi'],
                $crossrefResult['http_code'],
                substr($crossrefResult['response'], 0, 1000),
                $crossrefResult['error']
            ]);
            
            if ($verbose) {
                echo "  → ❌ Échec de soumission: {$crossrefResult['error']}\n";
            }
            
            return [
                'success' => false,
                'message' => 'Échec de soumission : ' . $crossrefResult['error'],
                'doi' => $article['doi']
            ];
        }
        
    } catch (Exception $e) {
        error_log("Erreur soumission Crossref : " . $e->getMessage());
        
        if ($verbose) {
            echo "  → ❌ Erreur technique: {$e->getMessage()}\n";
        }
        
        return [
            'success' => false,
            'message' => 'Erreur technique : ' . $e->getMessage(),
            'doi' => $article['doi'] ?? ''
        ];
    }
}

// Début du script
logMessage("=== Début du script de soumission Crossref ===");
logMessage("Configuration: limit={$limit}, offset={$offset}, dry-run=" . ($dry_run ? 'oui' : 'non'));

try {
    // Récupérer les articles à traiter
    $stmt = $pdo->prepare("
        SELECT a.* 
        FROM article_submissions a
        LEFT JOIN crossref_deposits c ON a.id = c.article_id AND c.status = 'success'
        WHERE a.status = 'published' 
        AND (a.doi IS NOT NULL AND a.doi != '')
        AND c.article_id IS NULL
        ORDER BY a.citation_publication_date DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($articles)) {
        logMessage("Aucun article à traiter.");
        exit(0);
    }
    
    logMessage("Traitement de " . count($articles) . " articles...");
    
    $success_count = 0;
    $error_count = 0;
    $start_time = microtime(true);
    
    foreach ($articles as $index => $article) {
        $current = $index + 1;
        $total = count($articles);
        
        logMessage("Traitement {$current}/{$total}: Article {$article['id']} - {$article['title']}");
        
        $result = submitArticleToCrossref($article, $pdo, ['verbose' => $verbose, 'dry_run' => $dry_run]);
        
        if ($result['success']) {
            $success_count++;
            logMessage("✓ Succès: {$result['doi']}");
        } else {
            $error_count++;
            logMessage("✗ Échec: {$result['message']}", 'ERROR');
        }
        
        // Pause entre les soumissions pour éviter de surcharger l'API
        if (!$dry_run && $current < $total) {
            sleep(2);
        }
    }
    
    $end_time = microtime(true);
    $duration = round($end_time - $start_time, 2);
    
    logMessage("=== Résumé ===");
    logMessage("Durée totale: {$duration} secondes");
    logMessage("Articles traités: " . count($articles));
    logMessage("Succès: {$success_count}");
    logMessage("Échecs: {$error_count}");
    
    if ($error_count > 0) {
        logMessage("Certains articles ont échoué. Vérifiez les logs pour plus de détails.", 'WARNING');
        exit(1);
    } else {
        logMessage("Tous les articles ont été traités avec succès !");
        exit(0);
    }
    
} catch (Exception $e) {
    logMessage("Erreur fatale: " . $e->getMessage(), 'ERROR');
    exit(1);
} 
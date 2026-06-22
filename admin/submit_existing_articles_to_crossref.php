<?php
/**
 * Script pour soumettre à Crossref les articles existants
 * Ce script récupère tous les articles publiés avec un DOI et les soumet à Crossref
 */

// Démarrer la session
session_start();

// Vérifier l'authentification admin
if (!isset($_SESSION['admin']) || !$_SESSION['admin']) {
    header('Location: /admin/connexion');
    exit();
}

// Définir le chemin de base s'il n'est pas déjà défini
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/constants.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';

// Inclure les classes nécessaires
require_once BASE_PATH . '/soumission-app/CrossrefXMLGenerator.php';

// Utiliser la même classe que publish_articles.php
require_once BASE_PATH . '/soumission-app/includes/crossref_config.php';
require_once BASE_PATH . '/soumission-app/includes/crossref_deposit.php';

// Configuration
if (!defined('DOI_PREFIX')) {
    define('DOI_PREFIX', '10.64065');
}

$batch_size = 50; // Nombre d'articles à traiter par lot
$delay_between_batches = 5; // Délai en secondes entre les lots

// Fonction pour générer un DOI si manquant
function generateDOI($article) {
    $year = date('Y', strtotime($article['citation_publication_date']));
    $volume = $article['citation_volume'];
    $issue = $article['citation_issue'];
    $article_id = $article['id'];
    
    return DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article_id}";
}

// Fonction pour soumettre un article à Crossref
function submitArticleToCrossref($article, $pdo) {
    try {
        // Générer le DOI s'il n'existe pas
        if (empty($article['doi'])) {
            $year = date('Y', strtotime($article['citation_publication_date']));
            $volume = $article['citation_volume'] ?? '1';
            $issue = $article['citation_issue'] ?? '1';
            $doi = DOI_PREFIX . "/congo-afrique.{$year}.{$volume}.{$issue}.{$article['id']}";
            
            // Mettre à jour le DOI dans la base de données
            $stmt = $pdo->prepare("UPDATE article_submissions SET doi = ? WHERE id = ?");
            $stmt->execute([$doi, $article['id']]);
            $article['doi'] = $doi;
        }
        
        // Préparer les données pour Crossref (format identique à publish_articles.php)
        $crossrefData = [
            'id' => $article['id'],
            'title' => $article['title'],
            'author_name' => $article['author_name'], // â CORRECT : Utiliser author_name directement pour gérer plusieurs auteurs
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
            'last_page' => $article['citation_lastpage'] ?? '',
            'institution' => $article['institution'] ?? '' // Ajouter l'institution pour l'affiliation
        ];
        
        // Générer le XML Crossref
        $outputPath = BASE_PATH . '/soumission-app/crossref_exports/';
        if (!is_dir($outputPath)) {
            mkdir($outputPath, 0777, true);
        }
        
        $xmlGenerator = new CrossrefXMLGenerator($crossrefData, $outputPath);
        $xmlFile = $xmlGenerator->generate();
        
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
            
            return [
                'success' => false,
                'message' => 'Échec de soumission : ' . $crossrefResult['error'],
                'doi' => $article['doi']
            ];
        }
        
    } catch (Exception $e) {
        error_log("Erreur soumission Crossref : " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Erreur technique : ' . $e->getMessage(),
            'doi' => $article['doi'] ?? ''
        ];
    }
}

// Fonction pour construire la clause WHERE avec filtres de date
function buildDateFilter($year = null, $month = null) {
    $conditions = [];
    
    if ($year) {
        $conditions[] = "YEAR(citation_publication_date) = " . intval($year);
    }
    
    if ($month) {
        $conditions[] = "MONTH(citation_publication_date) = " . intval($month);
    }
    
    return empty($conditions) ? "" : " AND " . implode(" AND ", $conditions);
}

// Traitement des actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Récupérer les filtres de date
        $filter_year = !empty($_POST['filter_year']) ? $_POST['filter_year'] : null;
        $filter_month = !empty($_POST['filter_month']) ? $_POST['filter_month'] : null;
        $date_filter = buildDateFilter($filter_year, $filter_month);
        
        switch ($_POST['action']) {
            case 'submit_all':
                // Soumettre tous les articles (avec ou sans filtre)
                try {
                    $force_resubmit = !empty($_POST['force_resubmit']);
                    if ($force_resubmit) {
                        // Inclure tous les articles publiés avec DOI
                        $stmt = $pdo->prepare("
                            SELECT * FROM article_submissions
                            WHERE status = 'published' AND (doi IS NOT NULL AND doi != '')
                            $date_filter
                            ORDER BY citation_publication_date DESC
                        ");
                        $stmt->execute();
                    } else {
                        // Seulement ceux jamais soumis avec succès
                        $stmt = $pdo->prepare("
                            SELECT a.* 
                            FROM article_submissions a
                            LEFT JOIN crossref_deposits c ON a.id = c.article_id AND c.status = 'success'
                            WHERE a.status = 'published' 
                            AND (a.doi IS NOT NULL AND a.doi != '')
                            AND c.article_id IS NULL
                            $date_filter
                            ORDER BY a.citation_publication_date DESC
                        ");
                        $stmt->execute();
                    }
                    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($articles)) {
                        $message = "Aucun article à soumettre. Tous les articles avec DOI ont déjà été soumis à Crossref.";
                    } else {
                        $success_count = 0;
                        $error_count = 0;
                        
                        foreach ($articles as $article) {
                            $result = submitArticleToCrossref($article, $pdo);
                            
                            if ($result['success']) {
                                $success_count++;
                            } else {
                                $error_count++;
                            }
                            
                            // Pause entre les soumissions pour éviter de surcharger l'API
                            sleep(2);
                        }
                        
                        $message = "Soumission terminée. {$success_count} articles soumis avec succès, {$error_count} échecs.";
                    }
                } catch (Exception $e) {
                    $error = "Erreur lors de la soumission: " . $e->getMessage();
                }
                break;
                
            case 'submit_batch':
                $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
                try {
                    $force_resubmit = !empty($_POST['force_resubmit']);
                    if ($force_resubmit) {
                        $stmt = $pdo->prepare("
                            SELECT * FROM article_submissions
                            WHERE status = 'published' AND (doi IS NOT NULL AND doi != '')
                            $date_filter
                            ORDER BY citation_publication_date DESC
                            LIMIT ? OFFSET ?
                        ");
                        $stmt->execute([$batch_size, $offset]);
                    } else {
                        $stmt = $pdo->prepare("
                            SELECT a.* 
                            FROM article_submissions a
                            LEFT JOIN crossref_deposits c ON a.id = c.article_id AND c.status = 'success'
                            WHERE a.status = 'published' 
                            AND (a.doi IS NOT NULL AND a.doi != '')
                            AND c.article_id IS NULL
                            $date_filter
                            ORDER BY a.citation_publication_date DESC
                            LIMIT ? OFFSET ?
                        ");
                        $stmt->execute([$batch_size, $offset]);
                    }
                    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($articles)) {
                        $message = "Aucun article à traiter dans ce lot.";
                    } else {
                        $success_count = 0;
                        $error_count = 0;
                        
                        foreach ($articles as $article) {
                            $result = submitArticleToCrossref($article, $pdo);
                            
                            if ($result['success']) {
                                $success_count++;
                            } else {
                                $error_count++;
                            }
                            
                            sleep(2);
                        }
                        
                        $message = "Lot traité. {$success_count} articles soumis avec succès, {$error_count} échecs.";
                    }
                } catch (Exception $e) {
                    $error = "Erreur lors du traitement du lot: " . $e->getMessage();
                }
                break;
                
            case 'resubmit_batch':
                $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
                
                try {
                    // VALIDATION STRICTE : Vérifier que les filtres sont présents
                    $resubmit_year = !empty($_POST['filter_year']) ? intval($_POST['filter_year']) : null;
                    $resubmit_month = !empty($_POST['filter_month']) ? intval($_POST['filter_month']) : null;
                    
                    // DIAGNOSTIC DÉTAILLÉ
                    $debug_post = [
                        'filter_year' => $_POST['filter_year'] ?? 'NON DÉFINI',
                        'filter_month' => $_POST['filter_month'] ?? 'NON DÉFINI',
                        'resubmit_year' => $resubmit_year ?? 'NON DÉFINI',
                        'resubmit_month' => $resubmit_month ?? 'NON DÉFINI',
                        'all_post_keys' => array_keys($_POST),
                        'all_post_data' => $_POST,
                        'request_method' => $_SERVER['REQUEST_METHOD'],
                        'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'N/A'
                    ];
                    
                    // EXIGENCE 3: Appliquer les filtres AVANT toute soumission
                    if (!$resubmit_year) {
                        $error = "ERREUR: Aucune année sélectionnée pour la resoumission. Veuillez sélectionner une année spécifique.\n";
                        $error .= "DIAGNOSTIC: " . json_encode($debug_post, JSON_PRETTY_PRINT);
                        break;
                    }
                    
                    $resubmit_date_filter = buildDateFilter($resubmit_year, $resubmit_month);
                    
                    // Debug: Afficher les filtres utilisés
                    $debug_info = "Filtres de resoumission: Année=" . $resubmit_year . ", Mois=" . ($resubmit_month ?: 'Tous');
                    
                    $stmt = $pdo->prepare("
                        SELECT DISTINCT a.*, 
                               COALESCE(c.status, 'never_submitted') as crossref_status, 
                               c.created_at as last_submission
                        FROM article_submissions a
                        LEFT JOIN (
                            SELECT article_id, 
                                   status, 
                                   created_at,
                                   ROW_NUMBER() OVER (PARTITION BY article_id ORDER BY created_at DESC) as rn
                            FROM crossref_deposits
                        ) c ON a.id = c.article_id AND c.rn = 1
                        WHERE a.status = 'published'
                        $resubmit_date_filter
                        ORDER BY a.citation_publication_date DESC
                        LIMIT ? OFFSET ?
                    ");
                    $stmt->execute([$batch_size, $offset]);
                    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($articles)) {
                        $message = "Aucun article trouvé pour la période sélectionnée ({$debug_info}). Vérifiez que des articles existent pour cette date.";
                    } else {
                        $success_count = 0;
                        $error_count = 0;
                        $ignored_count = 0;
                        
                        // EXIGENCE 4: Retour clair sur les articles traités
                        $total_found = count($articles);
                        $message = "Traitement de {$total_found} article(s) trouvé(s) pour la période {$debug_info}...\n";
                        
                        foreach ($articles as $article) {
                            // Vérification supplémentaire de la date (double sécurité)
                            $article_year = date('Y', strtotime($article['citation_publication_date']));
                            $article_month = date('n', strtotime($article['citation_publication_date']));
                            
                            // EXIGENCE 1: Filtrage strict par date
                            if ($resubmit_year && $article_year != $resubmit_year) {
                                $ignored_count++;
                                continue;
                            }
                            if ($resubmit_month && $article_month != $resubmit_month) {
                                $ignored_count++;
                                continue;
                            }
                            
                            $result = submitArticleToCrossref($article, $pdo);
                            
                            if ($result['success']) {
                                $success_count++;
                            } else {
                                $error_count++;
                            }
                            
                            // Pause entre les soumissions
                            sleep(2);
                        }
                        
                        // EXIGENCE 4: Retour détaillé
                        $message = "Resoumission terminée pour {$debug_info}:\n";
                        $message .= "✅ Articles traités: {$success_count}\n";
                        $message .= "❌ Échecs: {$error_count}\n";
                        $message .= "⏭️ Articles ignorés (hors période): {$ignored_count}\n";
                        $message .= "📊 Total trouvé: {$total_found}\n";
                        $message .= "🔍 Articles uniques traités: " . count(array_unique(array_column($articles, 'id')));
                    }
                } catch (Exception $e) {
                    $error = "Erreur lors de la resoumission par lots: " . $e->getMessage();
                }
                break;
                
            case 'resubmit_all':
                try {
                    // VALIDATION STRICTE : Vérifier que les filtres sont présents
                    $resubmit_year = !empty($_POST['filter_year']) ? intval($_POST['filter_year']) : null;
                    $resubmit_month = !empty($_POST['filter_month']) ? intval($_POST['filter_month']) : null;
                    
                    // EXIGENCE 3: Appliquer les filtres AVANT toute soumission
                    if (!$resubmit_year) {
                        $error = "ERREUR: Aucune année sélectionnée pour la resoumission. Veuillez sélectionner une année spécifique.";
                        break;
                    }
                    
                    $resubmit_date_filter = buildDateFilter($resubmit_year, $resubmit_month);
                    
                    // Debug: Afficher les filtres utilisés
                    $debug_info = "Filtres de resoumission: Année=" . $resubmit_year . ", Mois=" . ($resubmit_month ?: 'Tous');
                    
                    $stmt = $pdo->prepare("
                        SELECT DISTINCT a.*, 
                               COALESCE(c.status, 'never_submitted') as crossref_status, 
                               c.created_at as last_submission
                        FROM article_submissions a
                        LEFT JOIN (
                            SELECT article_id, 
                                   status, 
                                   created_at,
                                   ROW_NUMBER() OVER (PARTITION BY article_id ORDER BY created_at DESC) as rn
                            FROM crossref_deposits
                        ) c ON a.id = c.article_id AND c.rn = 1
                        WHERE a.status = 'published'
                        $resubmit_date_filter
                        ORDER BY a.citation_publication_date DESC
                    ");
                    $stmt->execute();
                    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($articles)) {
                        $message = "Aucun article trouvé pour la période sélectionnée ({$debug_info}). Vérifiez que des articles existent pour cette date.";
                    } else {
                        $success_count = 0;
                        $error_count = 0;
                        $ignored_count = 0;
                        
                        // EXIGENCE 4: Retour clair sur les articles traités
                        $total_found = count($articles);
                        $message = "Traitement de {$total_found} article(s) trouvé(s) pour la période {$debug_info}...\n";
                        
                        foreach ($articles as $article) {
                            // Vérification supplémentaire de la date (double sécurité)
                            $article_year = date('Y', strtotime($article['citation_publication_date']));
                            $article_month = date('n', strtotime($article['citation_publication_date']));
                            
                            // EXIGENCE 1: Filtrage strict par date
                            if ($resubmit_year && $article_year != $resubmit_year) {
                                $ignored_count++;
                                continue;
                            }
                            if ($resubmit_month && $article_month != $resubmit_month) {
                                $ignored_count++;
                                continue;
                            }
                            
                            $result = submitArticleToCrossref($article, $pdo);
                            
                            if ($result['success']) {
                                $success_count++;
                            } else {
                                $error_count++;
                            }
                            
                            // Pause entre les soumissions
                            sleep(2);
                        }
                        
                        // EXIGENCE 4: Retour détaillé
                        $message = "Resoumission complète terminée pour {$debug_info}:\n";
                        $message .= "✅ Articles traités: {$success_count}\n";
                        $message .= "❌ Échecs: {$error_count}\n";
                        $message .= "⏭️ Articles ignorés (hors période): {$ignored_count}\n";
                        $message .= "📊 Total trouvé: {$total_found}\n";
                        $message .= "🔍 Articles uniques traités: " . count(array_unique(array_column($articles, 'id')));
                    }
                } catch (Exception $e) {
                    $error = "Erreur lors de la resoumission complète: " . $e->getMessage();
                }
                break;
                
            case 'generate_missing_dois':
                // Générer les DOI manquants
                try {
                    $stmt = $pdo->prepare("
                        SELECT * FROM article_submissions 
                        WHERE status = 'published' 
                        AND (doi IS NULL OR doi = '')
                        ORDER BY citation_publication_date DESC
                    ");
                    $stmt->execute();
                    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($articles)) {
                        $message = "Aucun article sans DOI trouvé.";
                    } else {
                        $updated_count = 0;
                        
                        foreach ($articles as $article) {
                            $doi = generateDOI($article);
                            
                            $stmt = $pdo->prepare("UPDATE article_submissions SET doi = ? WHERE id = ?");
                            $stmt->execute([$doi, $article['id']]);
                            
                            $updated_count++;
                        }
                        
                        $message = "{$updated_count} DOI générés avec succès.";
                    }
                } catch (Exception $e) {
                    $error = "Erreur lors de la génération des DOI: " . $e->getMessage();
                }
                break;
        }
    }
}

// Vérifier et créer la table crossref_deposits si elle n'existe pas
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'crossref_deposits'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        $sql = "
        CREATE TABLE IF NOT EXISTS crossref_deposits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            article_id INT NOT NULL,
            doi VARCHAR(255) NOT NULL,
            status ENUM('pending', 'success', 'failed') DEFAULT 'pending',
            http_code INT DEFAULT 0,
            response TEXT,
            error TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_article_id (article_id),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $pdo->exec($sql);
    }
} catch (Exception $e) {
    error_log("Erreur lors de la création de la table crossref_deposits : " . $e->getMessage());
}

// Récupérer les statistiques
$stats = [];

// Articles publiés avec DOI
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM article_submissions 
    WHERE status = 'published' AND (doi IS NOT NULL AND doi != '')
");
$stmt->execute();
$stats['with_doi'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Articles soumis avec succès à Crossref
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM crossref_deposits 
    WHERE status = 'success'
");
$stmt->execute();
$stats['submitted'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Articles en attente de soumission
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM article_submissions a
    LEFT JOIN crossref_deposits c ON a.id = c.article_id AND c.status = 'success'
    WHERE a.status = 'published' 
    AND (a.doi IS NOT NULL AND a.doi != '')
    AND c.article_id IS NULL
");
$stmt->execute();
$stats['pending'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Articles sans DOI
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM article_submissions 
    WHERE status = 'published' AND (doi IS NULL OR doi = '')
");
$stmt->execute();
$stats['without_doi'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Articles soumis aujourd'hui
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM crossref_deposits 
    WHERE status = 'success' 
    AND DATE(created_at) = CURDATE()
");
$stmt->execute();
$stats['submitted_today'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Récupérer les années disponibles dans la base de données
$stmt = $pdo->prepare("
    SELECT DISTINCT YEAR(citation_publication_date) as year
    FROM article_submissions 
    WHERE status = 'published' 
    AND citation_publication_date IS NOT NULL
    ORDER BY year DESC
");
$stmt->execute();
$available_years = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les mois disponibles pour une année donnée (si sélectionnée)
$available_months = [];
if (isset($_POST['resubmit_year']) && !empty($_POST['resubmit_year'])) {
    $selected_year = intval($_POST['resubmit_year']);
    $stmt = $pdo->prepare("
        SELECT DISTINCT MONTH(citation_publication_date) as month
        FROM article_submissions 
        WHERE status = 'published' 
        AND YEAR(citation_publication_date) = ?
        AND citation_publication_date IS NOT NULL
        ORDER BY month ASC
    ");
    $stmt->execute([$selected_year]);
    $available_months = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Dernières soumissions
$stmt = $pdo->prepare("
    SELECT c.*, a.title 
    FROM crossref_deposits c
    JOIN article_submissions a ON c.article_id = a.id
    ORDER BY c.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soumission Crossref - Articles Existants | Admin Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .success-card {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        .warning-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        .info-card {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">
                        <i class="bi bi-cloud-upload me-2"></i>
                        Soumission Crossref - Articles Existants
                    </h1>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Retour
                    </a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php 
                // Afficher les filtres actifs
                $active_filters = [];
                if (!empty($_POST['filter_year'])) {
                    $active_filters[] = "Année " . $_POST['filter_year'];
                }
                if (!empty($_POST['filter_month'])) {
                    $months = [
                        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
                    ];
                    $active_filters[] = $months[$_POST['filter_month']];
                }
                if (!empty($active_filters)): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="bi bi-funnel me-2"></i>
                        <strong>Filtres actifs :</strong> <?php echo implode(' - ', $active_filters); ?>
                        <a href="?" class="btn btn-sm btn-outline-info ms-2">
                            <i class="bi bi-x-circle me-1"></i>Effacer les filtres
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card stats-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-file-text fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $stats['with_doi']; ?></h3>
                                <p class="mb-0">Articles avec DOI</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card success-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-check-circle fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $stats['submitted']; ?></h3>
                                <p class="mb-0">Soumis à Crossref</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card warning-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-clock fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $stats['pending']; ?></h3>
                                <p class="mb-0">En attente</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card info-card border-0 shadow">
                            <div class="card-body text-center">
                                <i class="bi bi-exclamation-triangle fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $stats['without_doi']; ?></h3>
                                <p class="mb-0">Sans DOI</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card border-0 shadow" style="background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); color: white;">
                            <div class="card-body text-center">
                                <i class="bi bi-calendar-day fs-1 mb-2"></i>
                                <h3 class="mb-1"><?php echo $stats['submitted_today']; ?></h3>
                                <p class="mb-0">Soumis aujourd'hui</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtres de date -->
             

                <!-- Actions de soumission -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-gear me-2"></i>Actions de soumission
                                </h5>
                            </div>
                            <div class="card-body">
                                <!-- Onglets pour les différents types d'actions -->
                                <ul class="nav nav-tabs mb-4" id="actionTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="new-submission-tab" data-bs-toggle="tab" data-bs-target="#new-submission" type="button" role="tab">
                                            <i class="bi bi-plus-circle me-1"></i>Nouvelles soumissions
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="resubmit-tab" data-bs-toggle="tab" data-bs-target="#resubmit" type="button" role="tab">
                                            <i class="bi bi-arrow-clockwise me-1"></i>Resoumission
                                        </button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="tools-tab" data-bs-toggle="tab" data-bs-target="#tools" type="button" role="tab">
                                            <i class="bi bi-tools me-1"></i>Outils
                                        </button>
                                    </li>
                                </ul>

                                <div class="tab-content" id="actionTabsContent">
                                    <!-- Nouvelles soumissions -->
                                    <div class="tab-pane fade show active" id="new-submission" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <form method="POST" class="d-inline" id="batchForm">
                                                    <input type="hidden" name="action" value="submit_batch">
                                                    <input type="hidden" name="offset" value="0">
                                                    <input type="hidden" name="filter_year" id="batch_filter_year">
                                                    <input type="hidden" name="filter_month" id="batch_filter_month">
                                                    <div class="alert alert-info">
                                                        <i class="bi bi-info-circle me-2"></i>
                                                        <strong>Mode normal :</strong> Soumet uniquement les articles jamais soumis avec succès à Crossref.
                                                    </div>
                                                    <button type="submit" class="btn btn-info w-100 mb-2">
                                                        <i class="bi bi-upload me-2"></i>Soumettre par lots (<?php echo $batch_size; ?>)
                                                    </button>
                                                </form>
                                            </div>
                                            <div class="col-md-6">
                                                <form method="POST" class="d-inline" id="allForm" onsubmit="return confirm('Êtes-vous sûr de vouloir soumettre les articles sélectionnés ? Cela peut prendre du temps.')">
                                                    <input type="hidden" name="action" value="submit_all">
                                                    <input type="hidden" name="filter_year" id="all_filter_year">
                                                    <input type="hidden" name="filter_month" id="all_filter_month">
                                                    <div class="alert alert-success">
                                                        <i class="bi bi-check-circle me-2"></i>
                                                        <strong>Mode complet :</strong> Soumet tous les articles correspondant aux filtres de date.
                                                    </div>
                                                    <button type="submit" class="btn btn-success w-100 mb-2">
                                                        <i class="bi bi-cloud-upload me-2"></i>Soumettre tous
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Resoumission -->
                                    <div class="tab-pane fade" id="resubmit" role="tabpanel">
                                        <div class="alert alert-warning">
                                            <i class="bi bi-exclamation-triangle me-2"></i>
                                            <strong>Attention :</strong> La resoumission va créer de nouveaux enregistrements dans Crossref. Utilisez cette fonctionnalité avec précaution.
                                        </div>
                                        
                                        <!-- Filtres simples pour la resoumission -->
                                        <div class="alert alert-info mb-3">
                                            <i class="bi bi-info-circle me-2"></i>
                                            <strong>Filtrage :</strong> Sélectionnez l'année et le mois pour voir les articles publiés correspondants.
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-3">
                                                <label for="resubmit_year" class="form-label">Année de publication</label>
                                                <select class="form-select" name="resubmit_year" id="resubmit_year">
                                                    <option value="">Sélectionner une année</option>
                                                    <?php
                                                    if (!empty($available_years)) {
                                                        foreach ($available_years as $year) {
                                                            $selected = (isset($_POST['resubmit_year']) && $_POST['resubmit_year'] == $year) ? 'selected' : '';
                                                            echo "<option value='$year' $selected>$year</option>";
                                                        }
                                                    } else {
                                                        echo "<option value='' disabled>Aucune année disponible</option>";
                                                    }
                                                    ?>
                                                </select>
                                                <small class="text-muted">
                                                    <?php echo count($available_years); ?> année(s) disponible(s) dans la base de données
                                                </small>
                                            </div>
                                            <div class="col-md-3">
                                                <label for="resubmit_month" class="form-label">Mois de publication</label>
                                                <select class="form-select" name="resubmit_month" id="resubmit_month">
                                                    <option value="">Tous les mois</option>
                                                    <?php
                                                    $months = [
                                                        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                                                        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                                                        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
                                                    ];
                                                    
                                                    if (!empty($available_months)) {
                                                        // Afficher seulement les mois disponibles pour l'année sélectionnée
                                                        foreach ($available_months as $month_num) {
                                                            $selected = (isset($_POST['resubmit_month']) && $_POST['resubmit_month'] == $month_num) ? 'selected' : '';
                                                            $month_name = $months[$month_num] ?? "Mois $month_num";
                                                            echo "<option value='$month_num' $selected>$month_name</option>";
                                                        }
                                                    } else {
                                                        // Afficher tous les mois si aucune année n'est sélectionnée
                                                        foreach ($months as $num => $name) {
                                                            echo "<option value='$num'>$name</option>";
                                                        }
                                                    }
                                                    ?>
                                                </select>
                                                <small class="text-muted">
                                                    <?php 
                                                    if (!empty($available_months)) {
                                                        echo count($available_months) . ' mois disponible(s) pour cette année';
                                                    } else {
                                                        echo 'Sélectionnez d\'abord une année';
                                                    }
                                                    ?>
                                                </small>
                                            </div>
                                            <div class="col-md-3 d-flex align-items-end">
                                                <button type="button" class="btn btn-primary w-100" onclick="loadResubmitArticles()">
                                                    <i class="bi bi-search me-1"></i>Charger les articles
                                                </button>
                                            </div>
                                            <div class="col-md-2 d-flex align-items-end">
                                                <button type="button" class="btn btn-info w-100" onclick="testSynchronization()">
                                                    <i class="bi bi-bug me-1"></i>Test Sync
                                                </button>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-warning w-100" onclick="testFormSubmission()">
                                                    <i class="bi bi-send me-1"></i>Test Form
                                                </button>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-danger w-100" onclick="simulateSubmission()">
                                                    <i class="bi bi-play me-1"></i>Simuler
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Liste des articles à resoumettre -->
                                        <div id="resubmit-articles-list" class="mb-3" style="display: none;">
                                            <div class="card">
                                                <div class="card-header">
                                                    <h6 class="mb-0">Articles sélectionnés pour resoumission</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div id="articles-list-content">
                                                        <!-- Contenu chargé dynamiquement -->
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <form method="POST" class="d-inline" id="resubmitBatchForm">
                                                    <input type="hidden" name="action" value="resubmit_batch">
                                                    <input type="hidden" name="offset" value="0">
                                                    <input type="hidden" name="filter_year" id="resubmit_batch_filter_year">
                                                    <input type="hidden" name="filter_month" id="resubmit_batch_filter_month">
                                                    <div class="form-check mb-2">
                                                        <input class="form-check-input" type="checkbox" name="force_resubmit" id="force_resubmit_resubmit_batch" checked>
                                                        <label class="form-check-label" for="force_resubmit_resubmit_batch">
                                                            <strong>Forcer la resoumission</strong>
                                                        </label>
                                                    </div>
                                                    <button type="submit" class="btn btn-warning w-100 mb-2" disabled>
                                                        <i class="bi bi-arrow-clockwise me-2"></i>Resoumettre par lots (0)
                                                    </button>
                                                </form>
                                            </div>
                                            <div class="col-md-6">
                                                <form method="POST" class="d-inline" id="resubmitAllForm" onsubmit="return confirm('Êtes-vous sûr de vouloir resoumettre tous les articles sélectionnés ? Cette action peut prendre du temps.')">
                                                    <input type="hidden" name="action" value="resubmit_all">
                                                    <input type="hidden" name="filter_year" id="resubmit_all_filter_year">
                                                    <input type="hidden" name="filter_month" id="resubmit_all_filter_month">
                                                    <div class="form-check mb-2">
                                                        <input class="form-check-input" type="checkbox" name="force_resubmit" id="force_resubmit_resubmit_all" checked>
                                                        <label class="form-check-label" for="force_resubmit_resubmit_all">
                                                            <strong>Forcer la resoumission</strong>
                                                        </label>
                                                    </div>
                                                    <button type="submit" class="btn btn-danger w-100 mb-2" disabled>
                                                        <i class="bi bi-arrow-repeat me-2"></i>Resoumettre tous (0)
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Outils -->
                                    <div class="tab-pane fade" id="tools" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="generate_missing_dois">
                                                    <div class="alert alert-warning">
                                                        <i class="bi bi-magic me-2"></i>
                                                        <strong>Génération de DOI :</strong> Crée automatiquement les DOI manquants pour les articles publiés.
                                                    </div>
                                                    <button type="submit" class="btn btn-warning w-100 mb-2">
                                                        <i class="bi bi-magic me-2"></i>Générer les DOI manquants
                                                    </button>
                                                </form>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="alert alert-info">
                                                    <i class="bi bi-info-circle me-2"></i>
                                                    <strong>Outils supplémentaires :</strong> D'autres outils seront ajoutés ici selon les besoins.
                                                </div>
                                                <button type="button" class="btn btn-outline-info w-100 mb-2" disabled>
                                                    <i class="bi bi-tools me-2"></i>Outils avancés (bientôt)
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dernières soumissions -->
                <div class="row">
                    <div class="col-12">
                        <div class="card border-0 shadow">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0">
                                    <i class="bi bi-clock-history me-2"></i>Dernières soumissions
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_submissions)): ?>
                                    <p class="text-muted text-center">Aucune soumission récente</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Article</th>
                                                    <th>DOI</th>
                                                    <th>Statut</th>
                                                    <th>Code HTTP</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recent_submissions as $submission): ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($submission['title']); ?></strong>
                                                        </td>
                                                        <td>
                                                            <code><?php echo htmlspecialchars($submission['doi']); ?></code>
                                                        </td>
                                                        <td>
                                                            <?php if ($submission['status'] === 'success'): ?>
                                                                <span class="badge bg-success">Succès</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-danger">Échec</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-secondary"><?php echo $submission['http_code']; ?></span>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted">
                                                                <?php echo date('d/m/Y H:i', strtotime($submission['created_at'])); ?>
                                                            </small>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Synchroniser les filtres de date avec les formulaires de soumission
        function syncFilters() {
            const year = document.getElementById('filter_year').value;
            const month = document.getElementById('filter_month').value;
            
            // Filtres pour les nouvelles soumissions
            document.getElementById('batch_filter_year').value = year;
            document.getElementById('batch_filter_month').value = month;
            document.getElementById('all_filter_year').value = year;
            document.getElementById('all_filter_month').value = month;
            
            // Filtres pour la resoumission
            document.getElementById('resubmit_batch_filter_year').value = year;
            document.getElementById('resubmit_batch_filter_month').value = month;
            document.getElementById('resubmit_all_filter_year').value = year;
            document.getElementById('resubmit_all_filter_month').value = month;
        }
        
        // Synchroniser les filtres de resoumission
        function syncResubmitFilters() {
            console.log('=== DÉBUT SYNCHRONISATION RESOUMISSION ===');
            
            // Vérifier que les éléments existent
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            
            console.log('Recherche des sélecteurs:', {
                yearSelect: !!yearSelect,
                monthSelect: !!monthSelect,
                yearSelectElement: yearSelect,
                monthSelectElement: monthSelect
            });
            
            if (!yearSelect || !monthSelect) {
                console.error('ERREUR: Éléments resubmit_year ou resubmit_month non trouvés');
                console.log('Tous les éléments avec "resubmit":', document.querySelectorAll('[id*="resubmit"]'));
                return false;
            }
            
            const year = yearSelect.value;
            const month = monthSelect.value;
            
            console.log('Valeurs des sélecteurs:', {year, month});
            console.log('Options de l\'année:', Array.from(yearSelect.options).map(opt => ({value: opt.value, text: opt.text, selected: opt.selected})));
            
            // Mettre à jour les champs cachés des formulaires
            const batchYearField = document.getElementById('resubmit_batch_filter_year');
            const batchMonthField = document.getElementById('resubmit_batch_filter_month');
            const allYearField = document.getElementById('resubmit_all_filter_year');
            const allMonthField = document.getElementById('resubmit_all_filter_month');
            
            console.log('Champs cachés trouvés:', {
                batchYearField: !!batchYearField,
                batchMonthField: !!batchMonthField,
                allYearField: !!allYearField,
                allMonthField: !!allMonthField,
                batchYearElement: batchYearField,
                batchMonthElement: batchMonthField,
                allYearElement: allYearField,
                allMonthElement: allMonthField
            });
            
            // FORCER LA SYNCHRONISATION AVEC VÉRIFICATION
            if (batchYearField) {
                const oldValue = batchYearField.value;
                batchYearField.value = year;
                console.log(`Batch Year: ${oldValue} → ${batchYearField.value}`);
            } else {
                console.error('ERREUR: resubmit_batch_filter_year non trouvé');
            }
            
            if (batchMonthField) {
                const oldValue = batchMonthField.value;
                batchMonthField.value = month;
                console.log(`Batch Month: ${oldValue} → ${batchMonthField.value}`);
            } else {
                console.error('ERREUR: resubmit_batch_filter_month non trouvé');
            }
            
            if (allYearField) {
                const oldValue = allYearField.value;
                allYearField.value = year;
                console.log(`All Year: ${oldValue} → ${allYearField.value}`);
            } else {
                console.error('ERREUR: resubmit_all_filter_year non trouvé');
            }
            
            if (allMonthField) {
                const oldValue = allMonthField.value;
                allMonthField.value = month;
                console.log(`All Month: ${oldValue} → ${allMonthField.value}`);
            } else {
                console.error('ERREUR: resubmit_all_filter_month non trouvé');
            }
            
            // Vérification finale
            const finalValues = {
                batchYear: batchYearField ? batchYearField.value : 'N/A',
                batchMonth: batchMonthField ? batchMonthField.value : 'N/A',
                allYear: allYearField ? allYearField.value : 'N/A',
                allMonth: allMonthField ? allMonthField.value : 'N/A'
            };
            
            console.log('Valeurs finales après synchronisation:', finalValues);
            
            // Validation côté client
            if (!year) {
                console.warn('ATTENTION: Aucune année sélectionnée pour la resoumission');
                return false;
            }
            
            console.log('=== FIN SYNCHRONISATION RESOUMISSION ===');
            return true;
        }
        
        // Fonction de test de synchronisation
        function testSynchronization() {
            console.log('=== TEST DE SYNCHRONISATION ===');
            
            // Test 1: Vérifier les éléments
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            
            console.log('Test 1 - Éléments sélecteurs:', {
                yearSelect: !!yearSelect,
                monthSelect: !!monthSelect,
                yearValue: yearSelect ? yearSelect.value : 'N/A',
                monthValue: monthSelect ? monthSelect.value : 'N/A'
            });
            
            // Test 2: Vérifier les champs cachés
            const batchYearField = document.getElementById('resubmit_batch_filter_year');
            const batchMonthField = document.getElementById('resubmit_batch_filter_month');
            const allYearField = document.getElementById('resubmit_all_filter_year');
            const allMonthField = document.getElementById('resubmit_all_filter_month');
            
            console.log('Test 2 - Champs cachés:', {
                batchYearField: !!batchYearField,
                batchMonthField: !!batchMonthField,
                allYearField: !!allYearField,
                allMonthField: !!allMonthField
            });
            
            // Test 3: Synchronisation manuelle
            if (yearSelect && monthSelect) {
                const year = yearSelect.value;
                const month = monthSelect.value;
                
                console.log('Test 3 - Valeurs à synchroniser:', {year, month});
            
            if (batchYearField) batchYearField.value = year;
            if (batchMonthField) batchMonthField.value = month;
            if (allYearField) allYearField.value = year;
            if (allMonthField) allMonthField.value = month;
            
                console.log('Test 3 - Après synchronisation:', {
                    batchYear: batchYearField ? batchYearField.value : 'N/A',
                    batchMonth: batchMonthField ? batchMonthField.value : 'N/A',
                    allYear: allYearField ? allYearField.value : 'N/A',
                    allMonth: allMonthField ? allMonthField.value : 'N/A'
                });
            }
            
            // Test 4: Appel de la fonction de synchronisation
            console.log('Test 4 - Appel syncResubmitFilters()');
            const syncResult = syncResubmitFilters();
            console.log('Test 4 - Résultat:', syncResult);
            
            // Test 5: Vérification finale
            console.log('Test 5 - Vérification finale:', {
                batchYear: batchYearField ? batchYearField.value : 'N/A',
                batchMonth: batchMonthField ? batchMonthField.value : 'N/A',
                allYear: allYearField ? allYearField.value : 'N/A',
                allMonth: allMonthField ? allMonthField.value : 'N/A'
            });
            
            alert('Test de synchronisation terminé. Vérifiez la console pour les détails.');
        }
        
        // Fonction de test de soumission de formulaire
        function testFormSubmission() {
            console.log('=== TEST DE SOUMISSION DE FORMULAIRE ===');
            
            // Synchroniser d'abord
            syncResubmitFilters();
            
            // Récupérer les valeurs
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            const year = yearSelect ? yearSelect.value : '';
            const month = monthSelect ? monthSelect.value : '';
            
            console.log('Valeurs des sélecteurs:', {year, month});
            
            // Récupérer les champs cachés
            const batchYearField = document.getElementById('resubmit_batch_filter_year');
            const batchMonthField = document.getElementById('resubmit_batch_filter_month');
            
            console.log('Valeurs des champs cachés:', {
                batchYear: batchYearField ? batchYearField.value : 'N/A',
                batchMonth: batchMonthField ? batchMonthField.value : 'N/A'
            });
            
            // Créer un formulaire de test
            const testForm = document.createElement('form');
            testForm.method = 'POST';
            testForm.action = '';
            testForm.style.display = 'none';
            
            // Ajouter les champs
            const actionField = document.createElement('input');
            actionField.type = 'hidden';
            actionField.name = 'action';
            actionField.value = 'resubmit_batch';
            testForm.appendChild(actionField);
            
            const offsetField = document.createElement('input');
            offsetField.type = 'hidden';
            offsetField.name = 'offset';
            offsetField.value = '0';
            testForm.appendChild(offsetField);
            
            const yearField = document.createElement('input');
            yearField.type = 'hidden';
            yearField.name = 'filter_year';
            yearField.value = year;
            testForm.appendChild(yearField);
            
            const monthField = document.createElement('input');
            monthField.type = 'hidden';
            monthField.name = 'filter_month';
            monthField.value = month;
            testForm.appendChild(monthField);
            
            const forceField = document.createElement('input');
            forceField.type = 'hidden';
            forceField.name = 'force_resubmit';
            forceField.value = 'on';
            testForm.appendChild(forceField);
            
            // Ajouter au DOM temporairement
            document.body.appendChild(testForm);
            
            // Afficher les données qui seront envoyées
            const formData = new FormData(testForm);
            const data = {};
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }
            
            console.log('Données qui seront envoyées:', data);
            
            // Nettoyer
            document.body.removeChild(testForm);
            
            alert(`Test de formulaire terminé.\nAnnée: ${year}\nMois: ${month}\nVérifiez la console pour les détails.`);
        }
        
        // Fonction de simulation de soumission
        function simulateSubmission() {
            console.log('=== SIMULATION DE SOUMISSION ===');
            
            // Sélectionner automatiquement une année pour le test
            const yearSelect = document.getElementById('resubmit_year');
            if (yearSelect && yearSelect.options.length > 1) {
                yearSelect.selectedIndex = 1; // Sélectionner la première année disponible
                yearSelect.dispatchEvent(new Event('change'));
                console.log('Année sélectionnée automatiquement:', yearSelect.value);
            }
            
            // Attendre un peu puis forcer la synchronisation
            setTimeout(function() {
                console.log('=== SYNCHRONISATION FORCÉE POUR SIMULATION ===');
                forceSyncResubmitFilters();
                
                // Vérifier les valeurs
                const year = yearSelect ? yearSelect.value : '';
                const monthSelect = document.getElementById('resubmit_month');
                const month = monthSelect ? monthSelect.value : '';
                
                console.log('Valeurs après simulation:', {year, month});
                
                // Vérifier les champs cachés
                const batchYearField = document.getElementById('resubmit_batch_filter_year');
                const batchMonthField = document.getElementById('resubmit_batch_filter_month');
                
                console.log('Champs cachés après simulation:', {
                    batchYear: batchYearField ? batchYearField.value : 'N/A',
                    batchMonth: batchMonthField ? batchMonthField.value : 'N/A'
                });
                
                if (year && batchYearField && batchYearField.value === year) {
                    console.log('✅ SIMULATION RÉUSSIE - Les valeurs sont synchronisées');
                    alert('✅ SIMULATION RÉUSSIE\nLes valeurs sont correctement synchronisées.\nVous pouvez maintenant essayer la soumission réelle.');
                } else {
                    console.log('❌ SIMULATION ÉCHOUÉE - Problème de synchronisation');
                    alert('❌ SIMULATION ÉCHOUÉE\nProblème de synchronisation détecté.\nVérifiez la console pour les détails.');
                }
            }, 1000);
        }
        
        // Charger les mois disponibles pour une année donnée
        function loadAvailableMonths(year) {
            console.log('Chargement des mois pour l\'année:', year);
            
            fetch(`ajax_load_available_months.php?year=${year}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateMonthSelector(data.months);
                        console.log('Mois chargés:', data.months);
                    } else {
                        console.error('Erreur lors du chargement des mois:', data.error);
                        resetMonthSelector();
                    }
                })
                .catch(error => {
                    console.error('Erreur de chargement des mois:', error);
                    resetMonthSelector();
                });
        }
        
        // Mettre à jour le sélecteur de mois
        function updateMonthSelector(months) {
            const monthSelect = document.getElementById('resubmit_month');
            const monthsNames = {
                1: 'Janvier', 2: 'Février', 3: 'Mars', 4: 'Avril',
                5: 'Mai', 6: 'Juin', 7: 'Juillet', 8: 'Août',
                9: 'Septembre', 10: 'Octobre', 11: 'Novembre', 12: 'Décembre'
            };
            
            // Vider le sélecteur
            monthSelect.innerHTML = '<option value="">Tous les mois</option>';
            
            // Ajouter les mois disponibles
            months.forEach(monthNum => {
                const option = document.createElement('option');
                option.value = monthNum;
                option.textContent = monthsNames[monthNum] || `Mois ${monthNum}`;
                monthSelect.appendChild(option);
            });
            
            // Mettre à jour le texte d'aide
            const helpText = monthSelect.parentNode.querySelector('.text-muted');
            if (helpText) {
                helpText.textContent = `${months.length} mois disponible(s) pour cette année`;
            }
        }
        
        // Réinitialiser le sélecteur de mois
        function resetMonthSelector() {
            const monthSelect = document.getElementById('resubmit_month');
            const monthsNames = {
                1: 'Janvier', 2: 'Février', 3: 'Mars', 4: 'Avril',
                5: 'Mai', 6: 'Juin', 7: 'Juillet', 8: 'Août',
                9: 'Septembre', 10: 'Octobre', 11: 'Novembre', 12: 'Décembre'
            };
            
            // Vider et réinitialiser
            monthSelect.innerHTML = '<option value="">Tous les mois</option>';
            
            // Ajouter tous les mois
            Object.entries(monthsNames).forEach(([num, name]) => {
                const option = document.createElement('option');
                option.value = num;
                option.textContent = name;
                monthSelect.appendChild(option);
            });
            
            // Mettre à jour le texte d'aide
            const helpText = monthSelect.parentNode.querySelector('.text-muted');
            if (helpText) {
                helpText.textContent = 'Sélectionnez d\'abord une année';
            }
        }
        
        // Charger les articles pour resoumission
        function loadResubmitArticles() {
            const year = document.getElementById('resubmit_year').value;
            const month = document.getElementById('resubmit_month').value;
            
            // Afficher un indicateur de chargement
            const listContainer = document.getElementById('resubmit-articles-list');
            const contentContainer = document.getElementById('articles-list-content');
            
            contentContainer.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Chargement...</span></div><p class="mt-2">Chargement des articles...</p></div>';
            listContainer.style.display = 'block';
            
            // Faire l'appel AJAX
            const params = new URLSearchParams({
                year: year,
                month: month
            });
            
            fetch(`ajax_load_resubmit_articles.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayArticles(data.articles, data.total, data.filters);
                        // Mettre à jour les boutons avec le nombre d'articles
                        updateResubmitButtons(data.total);
                    } else {
                        contentContainer.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Erreur :</strong> ${data.error}
                            </div>
                        `;
                        // Réinitialiser les boutons
                        updateResubmitButtons(0);
                    }
                })
                .catch(error => {
                    contentContainer.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Erreur de chargement :</strong> ${error.message}
                        </div>
                    `;
                    // Réinitialiser les boutons
                    updateResubmitButtons(0);
                });
        }
        
        // Mettre à jour les boutons de resoumission avec le nombre d'articles
        function updateResubmitButtons(totalArticles) {
            const batchButton = document.querySelector('#resubmitBatchForm button[type="submit"]');
            const allButton = document.querySelector('#resubmitAllForm button[type="submit"]');
            
            console.log('Mise à jour des boutons:', {
                totalArticles,
                batchButton: !!batchButton,
                allButton: !!allButton
            });
            
            if (totalArticles > 0) {
                const batchSize = Math.min(50, totalArticles); // Limiter à 50 par lot
                batchButton.innerHTML = `<i class="bi bi-arrow-clockwise me-2"></i>Resoumettre par lots (${batchSize})`;
                allButton.innerHTML = `<i class="bi bi-arrow-repeat me-2"></i>Resoumettre tous (${totalArticles})`;
                
                // Activer les boutons
                batchButton.disabled = false;
                allButton.disabled = false;
                
                console.log('Boutons activés avec', totalArticles, 'articles');
            } else {
                batchButton.innerHTML = `<i class="bi bi-arrow-clockwise me-2"></i>Resoumettre par lots (0)`;
                allButton.innerHTML = `<i class="bi bi-arrow-repeat me-2"></i>Resoumettre tous (0)`;
                
                // Désactiver les boutons
                batchButton.disabled = true;
                allButton.disabled = true;
                
                console.log('Boutons désactivés');
            }
        }
        
        // Afficher les articles dans la liste
        function displayArticles(articles, total, filters) {
            const contentContainer = document.getElementById('articles-list-content');
            
            if (articles.length === 0) {
                contentContainer.innerHTML = `
                    <div class="alert alert-warning">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Aucun article trouvé</strong> avec les critères sélectionnés.
                    </div>
                `;
                return;
            }
            
            let html = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">
                        <i class="bi bi-list-ul me-2"></i>
                        ${total} article(s) trouvé(s) - Affichage des ${articles.length} premiers
                    </h6>
                    <small class="text-muted">
                        Publication: ${filters.year || 'Toutes'} ${filters.month ? `- ${filters.month}` : ''}
                    </small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="35%">Titre</th>
                                <th width="20%">Auteur</th>
                                <th width="15%">DOI</th>
                                <th width="10%">Statut</th>
                                <th width="15%">Dernière soumission</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            articles.forEach((article, index) => {
                let statusClass, statusText;
                
                if (article.crossref_status === null) {
                    statusClass = 'secondary';
                    statusText = 'Non soumis';
                } else {
                    statusClass = article.crossref_status === 'success' ? 'success' : 
                                  article.crossref_status === 'failed' ? 'danger' : 'warning';
                    statusText = article.crossref_status === 'success' ? 'Succès' :
                                 article.crossref_status === 'failed' ? 'Échec' : 'En attente';
                }
                
                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td>
                            <strong>${article.title}</strong>
                            <br><small class="text-muted">Publié: ${new Date(article.citation_publication_date).toLocaleDateString('fr-FR')}</small>
                        </td>
                        <td>${article.author_name}</td>
                        <td><code class="small">${article.doi}</code></td>
                        <td>
                            <span class="badge bg-${statusClass}">${statusText}</span>
                            ${article.http_code ? `<br><small class="text-muted">HTTP: ${article.http_code}</small>` : ''}
                        </td>
                        <td>
                            ${article.last_submission ? 
                                `<small class="text-muted">
                                    ${new Date(article.last_submission).toLocaleDateString('fr-FR')}
                                    <br>${new Date(article.last_submission).toLocaleTimeString('fr-FR')}
                                </small>` : 
                                '<small class="text-muted">Jamais soumis</small>'
                            }
                        </td>
                    </tr>
                `;
            });
            
            html += `
                        </tbody>
                    </table>
                </div>
            `;
            
            contentContainer.innerHTML = html;
        }
        
        // Écouter les changements dans les filtres
        document.getElementById('filter_year').addEventListener('change', syncFilters);
        document.getElementById('filter_month').addEventListener('change', syncFilters);
        
        // Fonction de synchronisation immédiate et forcée
        function forceSyncResubmitFilters() {
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            
            if (!yearSelect || !monthSelect) {
                console.error('ERREUR: Sélecteurs non trouvés');
                return false;
            }
            
            const year = yearSelect.value;
            const month = monthSelect.value;
            
            console.log('=== SYNCHRONISATION FORCÉE ===');
            console.log('Valeurs à synchroniser:', {year, month});
            
            // Synchroniser TOUS les champs cachés
            const fields = [
                'resubmit_batch_filter_year',
                'resubmit_batch_filter_month', 
                'resubmit_all_filter_year',
                'resubmit_all_filter_month'
            ];
            
            fields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                if (field) {
                    if (fieldId.includes('year')) {
                        field.value = year;
                        console.log(`${fieldId}: ${field.value}`);
                    } else if (fieldId.includes('month')) {
                        field.value = month;
                        console.log(`${fieldId}: ${field.value}`);
                    }
                } else {
                    console.error(`Champ non trouvé: ${fieldId}`);
                }
            });
            
            return true;
        }
        
        // Écouter les changements dans les filtres de resoumission
        document.getElementById('resubmit_year').addEventListener('change', function() {
            const selectedYear = this.value;
            console.log('Année sélectionnée:', selectedYear);
            
            // Synchronisation forcée immédiate
            forceSyncResubmitFilters();
            
            // Charger les mois disponibles pour cette année
            if (selectedYear) {
                loadAvailableMonths(selectedYear);
                loadResubmitArticles();
            } else {
                // Réinitialiser si aucune année
                resetMonthSelector();
                updateResubmitButtons(0);
                document.getElementById('resubmit-articles-list').style.display = 'none';
            }
        });
        
        document.getElementById('resubmit_month').addEventListener('change', function() {
            // Synchronisation forcée immédiate
            forceSyncResubmitFilters();
            
            // Charger automatiquement les articles si une année est sélectionnée
            const year = document.getElementById('resubmit_year').value;
            if (year) {
                loadResubmitArticles();
            } else {
                // Réinitialiser si aucune année
                updateResubmitButtons(0);
                document.getElementById('resubmit-articles-list').style.display = 'none';
            }
        });
        
        // Synchroniser au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page chargée, initialisation des filtres...');
            
            // Test des éléments
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            console.log('Éléments de sélection:', {
                yearSelect: !!yearSelect,
                monthSelect: !!monthSelect
            });
            
            syncFilters();
            syncResubmitFilters();
            
            // Test de synchronisation
            console.log('Test de synchronisation initiale...');
            const testYear = document.getElementById('resubmit_batch_filter_year');
            const testMonth = document.getElementById('resubmit_batch_filter_month');
            const testAllYear = document.getElementById('resubmit_all_filter_year');
            const testAllMonth = document.getElementById('resubmit_all_filter_month');
            
            console.log('Champs cachés:', {
                batchYear: !!testYear,
                batchMonth: !!testMonth,
                allYear: !!testAllYear,
                allMonth: !!testAllMonth,
                yearValue: testYear ? testYear.value : 'N/A',
                monthValue: testMonth ? testMonth.value : 'N/A'
            });
            
            // Vérifier que tous les champs existent
            if (!testYear || !testMonth || !testAllYear || !testAllMonth) {
                console.error('ERREUR: Champs cachés manquants!', {
                    resubmit_batch_filter_year: !!testYear,
                    resubmit_batch_filter_month: !!testMonth,
                    resubmit_all_filter_year: !!testAllYear,
                    resubmit_all_filter_month: !!testAllMonth
                });
            }
            
            // FORCER LA SYNCHRONISATION INITIALE
            console.log('=== SYNCHRONISATION INITIALE FORCÉE ===');
            if (yearSelect && monthSelect) {
                const initialYear = yearSelect.value;
                const initialMonth = monthSelect.value;
                console.log('Valeurs initiales:', {initialYear, initialMonth});
                
                if (testYear) testYear.value = initialYear;
                if (testMonth) testMonth.value = initialMonth;
                if (testAllYear) testAllYear.value = initialYear;
                if (testAllMonth) testAllMonth.value = initialMonth;
                
                console.log('Synchronisation initiale effectuée:', {
                    batchYear: testYear ? testYear.value : 'N/A',
                    batchMonth: testMonth ? testMonth.value : 'N/A',
                    allYear: testAllYear ? testAllYear.value : 'N/A',
                    allMonth: testAllMonth ? testAllMonth.value : 'N/A'
                });
            }
            
            // SYNCHRONISATION AUTOMATIQUE PERMANENTE
            setInterval(function() {
                forceSyncResubmitFilters();
            }, 1000); // Synchronisation toutes les secondes
            
            // SYNCHRONISATION INITIALE FORCÉE
            setTimeout(function() {
                console.log('=== SYNCHRONISATION INITIALE RETARDÉE ===');
                forceSyncResubmitFilters();
            }, 500); // Attendre 500ms après le chargement
        });
        
        // Synchroniser avant soumission
        document.getElementById('batchForm').addEventListener('submit', syncFilters);
        document.getElementById('allForm').addEventListener('submit', syncFilters);
        document.getElementById('resubmitBatchForm').addEventListener('submit', function(e) {
            console.log('=== SOUMISSION RESUBMIT BATCH ===');
            
            // SYNCHRONISATION FORCÉE AVANT TOUTE VALIDATION
            const syncResult = forceSyncResubmitFilters();
            if (!syncResult) {
                e.preventDefault();
                alert('ERREUR: Impossible de synchroniser les filtres. Veuillez recharger la page.');
                return false;
            }
            
            // Récupérer les valeurs après synchronisation
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            const year = yearSelect ? yearSelect.value : '';
            const month = monthSelect ? monthSelect.value : '';
            
            console.log('Valeurs après synchronisation forcée:', {year, month});
            
            // Validation stricte
            if (!year) {
                e.preventDefault();
                alert('ERREUR: Aucune année sélectionnée. Veuillez sélectionner une année spécifique.');
                return false;
            }
            
            // Vérification finale des champs cachés
            const batchYearField = document.getElementById('resubmit_batch_filter_year');
            const batchMonthField = document.getElementById('resubmit_batch_filter_month');
            
            console.log('Vérification finale des champs cachés:', {
                batchYear: batchYearField ? batchYearField.value : 'N/A',
                batchMonth: batchMonthField ? batchMonthField.value : 'N/A'
            });
            
            // Confirmation avec les filtres
            const monthText = month ? ` et mois ${month}` : '';
            if (!confirm(`Confirmer la resoumission des articles de l'année ${year}${monthText} ?`)) {
                e.preventDefault();
                return false;
            }
            
            console.log('Soumission autorisée avec les valeurs:', {year, month});
        });
        
        document.getElementById('resubmitAllForm').addEventListener('submit', function(e) {
            console.log('=== SOUMISSION RESUBMIT ALL ===');
            
            // SYNCHRONISATION FORCÉE AVANT TOUTE VALIDATION
            const syncResult = forceSyncResubmitFilters();
            if (!syncResult) {
                e.preventDefault();
                alert('ERREUR: Impossible de synchroniser les filtres. Veuillez recharger la page.');
                return false;
            }
            
            // Récupérer les valeurs après synchronisation
            const yearSelect = document.getElementById('resubmit_year');
            const monthSelect = document.getElementById('resubmit_month');
            const year = yearSelect ? yearSelect.value : '';
            const month = monthSelect ? monthSelect.value : '';
            
            console.log('Valeurs après synchronisation forcée:', {year, month});
            
            // Validation stricte
            if (!year) {
                e.preventDefault();
                alert('ERREUR: Aucune année sélectionnée. Veuillez sélectionner une année spécifique.');
                return false;
            }
            
            // Vérification finale des champs cachés
            const allYearField = document.getElementById('resubmit_all_filter_year');
            const allMonthField = document.getElementById('resubmit_all_filter_month');
            
            console.log('Vérification finale des champs cachés:', {
                allYear: allYearField ? allYearField.value : 'N/A',
                allMonth: allMonthField ? allMonthField.value : 'N/A'
            });
            
            // Confirmation avec les filtres
            const monthText = month ? ` et mois ${month}` : '';
            if (!confirm(`Confirmer la resoumission de TOUS les articles de l'année ${year}${monthText} ?`)) {
                e.preventDefault();
                return false;
            }
            
            console.log('Soumission autorisée avec les valeurs:', {year, month});
        });
        
        // Gestion des onglets
        document.querySelectorAll('#actionTabs button[data-bs-toggle="tab"]').forEach(function(tab) {
            tab.addEventListener('shown.bs.tab', function(event) {
                // Synchroniser les filtres quand on change d'onglet
                if (event.target.id === 'resubmit-tab') {
                    syncResubmitFilters();
                } else {
                    syncFilters();
                }
            });
        });
    </script>
</body>
</html> 
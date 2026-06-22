<?php
/**
 * Script pour convertir tous les auteurs en utilisateurs
 * Permet aux auteurs de recevoir des emails lors de campagnes
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../includes/author_user_conversion_helper.php';

// Vérifier que l'utilisateur est administrateur
if (!isAdmin()) {
    die("Accès refusé. Vous devez être administrateur pour exécuter ce script.");
}

// Vérifier et ajouter la colonne author_email si elle n'existe pas
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE article_submissions ADD COLUMN author_email VARCHAR(255) NULL AFTER author_name");
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la vérification/ajout de la colonne author_email : " . $e->getMessage());
}

$sendEmailOnConvert = !isset($_POST['send_email']) || $_POST['send_email'] === '1';
$customEmailMessage = trim($_POST['custom_email_message'] ?? '');

// Traitement du formulaire
$results = [];
$errors = [];
$successCount = 0;
$skippedCount = 0;
$errorCount = 0;
$duplicatesMerged = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['convert_authors'])) {
    set_time_limit(0); // Pas de limite de temps
    
    try {
        // Vérifier si la colonne author_email existe
        $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'");
        $hasAuthorEmail = $stmt->rowCount() > 0;
        
        // Récupérer tous les auteurs distincts avec leur email et photo
        if ($hasAuthorEmail) {
            $sql = "
                SELECT DISTINCT 
                    author_name,
                    (SELECT author_email FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND author_email IS NOT NULL 
                     AND author_email != '' 
                     LIMIT 1) as author_email,
                    (SELECT author_photo FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND author_photo IS NOT NULL 
                     AND author_photo != '' 
                     ORDER BY citation_publication_date DESC 
                     LIMIT 1) as author_photo
                FROM article_submissions a
                WHERE author_name IS NOT NULL 
                AND author_name != ''
                ORDER BY author_name
            ";
        } else {
            $sql = "
                SELECT DISTINCT 
                    author_name,
                    NULL as author_email,
                    (SELECT author_photo FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND author_photo IS NOT NULL 
                     AND author_photo != '' 
                     ORDER BY citation_publication_date DESC 
                     LIMIT 1) as author_photo
                FROM article_submissions a
                WHERE author_name IS NOT NULL 
                AND author_name != ''
                ORDER BY author_name
            ";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $allAuthors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Regrouper les auteurs en double (variations de noms)
        // Étape 1: Identifier les groupes de doublons
        $duplicateGroups = [];
        $processed = [];
        
        foreach ($allAuthors as $i => $author1) {
            if (in_array($i, $processed)) continue;
            
            $authorName1 = trim($author1['author_name']);
            $group = [$i => $authorName1];
            
            foreach ($allAuthors as $j => $author2) {
                if ($i === $j || in_array($j, $processed)) continue;
                
                $authorName2 = trim($author2['author_name']);
                $similarity = calculateNameSimilarity($authorName1, $authorName2);
                
                if ($similarity > 85) {
                    $group[$j] = $authorName2;
                    $processed[] = $j;
                }
            }
            
            if (count($group) > 1) {
                $duplicateGroups[] = $group;
            }
            $processed[] = $i;
        }
        
        // Étape 2: Regrouper les doublons (utiliser le nom le plus complet)
        foreach ($duplicateGroups as $group) {
            $names = array_values($group);
            // Trouver le nom le plus long/complet comme nom canonique
            $canonicalName = '';
            $maxLength = 0;
            foreach ($names as $name) {
                if (strlen($name) > $maxLength) {
                    $maxLength = strlen($name);
                    $canonicalName = $name;
                }
            }
            
            // Mettre à jour tous les articles avec les noms dupliqués vers le nom canonique
            foreach ($names as $name) {
                if ($name !== $canonicalName) {
                    $stmt = $pdo->prepare("UPDATE article_submissions SET author_name = ? WHERE author_name = ?");
                    $stmt->execute([$canonicalName, $name]);
                    $duplicatesMerged++;
                }
            }
        }
        
        // Étape 3: Récupérer les auteurs uniques après regroupement
        $stmt = $pdo->prepare("
            SELECT DISTINCT 
                author_name,
                " . ($hasAuthorEmail ? "
                (SELECT author_email FROM article_submissions 
                 WHERE author_name = a.author_name 
                 AND author_email IS NOT NULL 
                 AND author_email != '' 
                 LIMIT 1) as author_email,
                " : "NULL as author_email, ") . "
                (SELECT author_photo FROM article_submissions 
                 WHERE author_name = a.author_name 
                 AND author_photo IS NOT NULL 
                 AND author_photo != '' 
                 ORDER BY citation_publication_date DESC 
                 LIMIT 1) as author_photo
            FROM article_submissions a
            WHERE author_name IS NOT NULL 
            AND author_name != ''
            ORDER BY author_name
        ");
        $stmt->execute();
        $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($authors as $author) {
            $authorName = trim($author['author_name']);
            $authorEmail = !empty($author['author_email']) ? trim($author['author_email']) : generateEmailFromName($authorName);
            $authorPhoto = $author['author_photo'] ?? null;
            
            // Valider l'email
            if (!filter_var($authorEmail, FILTER_VALIDATE_EMAIL)) {
                $authorEmail = generateEmailFromName($authorName);
            }
            
            $result = createOrLinkUserFromAuthor($pdo, $authorName, $authorEmail, $authorPhoto, $sendEmailOnConvert, $customEmailMessage);
            
            if ($result['success']) {
                if (isset($result['linked']) && $result['linked']) {
                    $skippedCount++;
                    $results[] = [
                        'author' => $authorName,
                        'username' => $result['username'] ?? '',
                        'email' => $result['email'] ?? $authorEmail,
                        'password' => $result['password'] ?? null,
                        'email_sent' => !empty($result['email_sent']),
                        'user_id' => $result['user_id'] ?? null,
                        'status' => 'linked',
                        'message' => $result['message'],
                        'method' => $result['method'] ?? 'unknown',
                    ];
                } else {
                    $successCount++;
                    $results[] = [
                        'author' => $authorName,
                        'username' => $result['username'] ?? '',
                        'email' => $result['email'] ?? $authorEmail,
                        'password' => $result['password'] ?? null,
                        'email_sent' => !empty($result['email_sent']),
                        'user_id' => $result['user_id'] ?? null,
                        'status' => 'success',
                        'message' => $result['message'],
                    ];
                }
            } else {
                $errorCount++;
                $results[] = [
                    'author' => $authorName,
                    'username' => '',
                    'email' => $authorEmail,
                    'password' => null,
                    'email_sent' => false,
                    'status' => 'error',
                    'message' => $result['message'],
                ];
            }
        }
    } catch (Exception $e) {
        $errors[] = "Erreur générale : " . $e->getMessage();
        error_log("Erreur lors de la conversion des auteurs : " . $e->getMessage());
    }
}

// Récupérer le nombre total d'auteurs
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT author_name) as total 
    FROM article_submissions 
    WHERE author_name IS NOT NULL AND author_name != ''
");
$stmt->execute();
$totalAuthors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Récupérer le nombre d'auteurs déjà convertis (ayant un email correspondant dans users)
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT a.author_name) as converted
    FROM article_submissions a
    INNER JOIN users u ON u.email = (
        SELECT author_email FROM article_submissions 
        WHERE author_name = a.author_name 
        AND author_email IS NOT NULL 
        AND author_email != '' 
        LIMIT 1
    )
    WHERE a.author_name IS NOT NULL AND a.author_name != ''
");
$stmt->execute();
$convertedCount = $stmt->fetch(PDO::FETCH_ASSOC)['converted'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convertir les auteurs en utilisateurs - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .stats-card {
            border-left: 4px solid #009d3d;
            margin-bottom: 20px;
        }
        .result-item {
            padding: 10px;
            margin-bottom: 5px;
            border-radius: 5px;
        }
        .result-success {
            background-color: #d4edda;
            border-left: 4px solid #28a745;
        }
                .result-skipped {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        .result-linked {
            background-color: #d1ecf1;
            border-left: 4px solid #17a2b8;
        }
        .result-error {
            background-color: #f8d7da;
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4">
                    <i class="bi bi-people-fill"></i> Convertir les auteurs en utilisateurs
                </h1>
                
                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <h5 class="card-title">Total d'auteurs</h5>
                                <h2 class="text-primary"><?php echo $totalAuthors; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <h5 class="card-title">Déjà convertis</h5>
                                <h2 class="text-warning"><?php echo $convertedCount; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stats-card">
                            <div class="card-body">
                                <h5 class="card-title">À convertir</h5>
                                <h2 class="text-info"><?php echo max(0, $totalAuthors - $convertedCount); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Formulaire -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-gear-fill"></i> Conversion</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['convert_authors'])): ?>
                            <div class="alert alert-info">
                                <h5>Résultats de la conversion :</h5>
                                <ul class="mb-0">
                                    <li><strong>Nouveaux comptes créés :</strong> <?php echo $successCount; ?></li>
                                    <li><strong>Associés à des comptes existants :</strong> <?php echo $skippedCount; ?></li>
                                    <?php if ($duplicatesMerged > 0): ?>
                                        <li><strong>Doublons d'auteurs regroupés :</strong> <?php echo $duplicatesMerged; ?></li>
                                    <?php endif; ?>
                                    <li><strong>Erreurs :</strong> <?php echo $errorCount; ?></li>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir convertir tous les auteurs en utilisateurs ? Cette action peut prendre du temps.');">
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> 
                                <strong>Attention :</strong> Cette action va :
                                <ul class="mb-0 mt-2">
                                    <li>Créer un compte avec <strong>nom d'utilisateur</strong> et <strong>mot de passe</strong></li>
                                    <li>Générer un email si l'auteur n'en a pas</li>
                                    <li>Afficher les identifiants dans le tableau de résultats</li>
                                    <li>Envoyer un e-mail d'information compte (optionnel)</li>
                                </ul>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="send_email" id="send_email" value="1" checked>
                                <label class="form-check-label" for="send_email">Envoyer un e-mail à chaque auteur</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small" for="custom_email_message">Message optionnel dans l'e-mail</label>
                                <textarea class="form-control form-control-sm" name="custom_email_message" id="custom_email_message" rows="2"></textarea>
                            </div>
                            
                            <button type="submit" name="convert_authors" class="btn btn-primary btn-lg">
                                <i class="bi bi-arrow-repeat"></i> Convertir tous les auteurs
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Résultats détaillés -->
                <?php if (!empty($results)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Résultats détaillés</h5>
                        </div>
                        <div class="card-body p-0" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Auteur</th>
                                        <th>Nom d'utilisateur</th>
                                        <th>Email</th>
                                        <th>Mot de passe</th>
                                        <th>E-mail</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                            <?php foreach ($results as $result): ?>
                                    <tr class="table-<?php echo $result['status'] === 'success' ? 'success' : ($result['status'] === 'linked' ? 'info' : 'danger'); ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($result['author']); ?></strong>
                                            <br><small><?php echo htmlspecialchars($result['message']); ?></small>
                                        </td>
                                        <td><code>@<?php echo htmlspecialchars($result['username'] ?? '—'); ?></code></td>
                                        <td><?php echo htmlspecialchars($result['email']); ?></td>
                                        <td><?php if (!empty($result['password'])): ?><code><?php echo htmlspecialchars($result['password']); ?></code><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                                        <td><?php echo !empty($result['email_sent']) ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-secondary">Non</span>'; ?></td>
                                        <td>
                                            <?php if ($result['status'] === 'success'): ?>
                                                <span class="badge bg-success">Créé</span>
                                            <?php elseif ($result['status'] === 'linked'): ?>
                                                <span class="badge bg-info">Associé</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Erreur</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                            <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="mt-4">
                    <a href="/admin/utilisateurs" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour à la gestion des utilisateurs
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


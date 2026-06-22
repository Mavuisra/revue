<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/email_notifications.php';
require_once __DIR__ . '/../includes/author_user_conversion_helper.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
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

// Générer un mot de passe pour un auteur converti (sans envoyer l'e-mail)
if (isset($_POST['action']) && $_POST['action'] === 'generate_author_account_password') {
    header('Content-Type: application/json; charset=utf-8');
    $userId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur invalide']);
        exit;
    }
    echo json_encode(generateAuthorAccountPasswordForUser($pdo, $userId));
    exit;
}

// Informer un auteur converti (message prérempli ; option mot de passe généré)
if (isset($_POST['action']) && $_POST['action'] === 'send_author_account_info') {
    header('Content-Type: application/json; charset=utf-8');
    $userId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $plainMessage = trim($_POST['message'] ?? '');
    $withPassword = !empty($_POST['with_password']);
    $passwordIfSet = trim($_POST['password'] ?? '');
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur invalide']);
        exit;
    }
    $result = sendAuthorAccountInfoToUser($pdo, $userId, $plainMessage, $withPassword, $passwordIfSet);
    echo json_encode($result);
    exit;
}

// Renvoyer les identifiants par e-mail (nouveau mot de passe)
if (isset($_POST['action']) && $_POST['action'] === 'send_author_credentials') {
    header('Content-Type: application/json; charset=utf-8');
    $userId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $customMessage = trim($_POST['custom_message'] ?? '');
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur invalide']);
        exit;
    }
    $result = resetAuthorUserPasswordAndNotify($pdo, $userId, $customMessage);
    echo json_encode($result);
    exit;
}

// Traitement AJAX pour la conversion des auteurs par lots
if (isset($_POST['action']) && $_POST['action'] === 'convert_authors_batch') {
    header('Content-Type: application/json');
    set_time_limit(120);
    
    $batchSize = 10; // Traiter 10 auteurs à la fois
    $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
    $sendEmail = !isset($_POST['send_email']) || $_POST['send_email'] === '1' || $_POST['send_email'] === 'true';
    $customEmailMessage = trim($_POST['custom_email_message'] ?? '');
    $convertResults = [];
    $convertErrors = [];
    $convertSuccessCount = 0;
    $convertSkippedCount = 0;
    $convertErrorCount = 0;
    
    try {
        // Vérifier quels champs email existent dans la table
        $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'");
        $hasAuthorEmail = $stmt->rowCount() > 0;
        
        $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'email'");
        $hasEmail = $stmt->rowCount() > 0;
        
        // Récupérer seulement les auteurs non convertis, limités par batch
        if ($hasAuthorEmail && $hasEmail) {
            // Les deux champs existent, utiliser author_email en priorité, sinon email
            $sql = "SELECT DISTINCT a.author_name, 
                    COALESCE(
                        (SELECT author_email FROM article_submissions 
                         WHERE author_name = a.author_name 
                         AND author_email IS NOT NULL 
                         AND author_email != '' 
                         LIMIT 1),
                        (SELECT email FROM article_submissions 
                         WHERE author_name = a.author_name 
                         AND email IS NOT NULL 
                         AND email != '' 
                         LIMIT 1)
                    ) as author_email,
                    (SELECT author_photo FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND author_photo IS NOT NULL 
                     AND author_photo != '' 
                     ORDER BY citation_publication_date DESC 
                     LIMIT 1) as author_photo
                    FROM article_submissions a
                    WHERE a.author_name IS NOT NULL 
                    AND a.author_name != ''
                    AND NOT EXISTS (
                        SELECT 1 FROM users u 
                        WHERE u.email = COALESCE(
                            (SELECT author_email FROM article_submissions 
                             WHERE author_name = a.author_name 
                             AND author_email IS NOT NULL 
                             AND author_email != '' 
                             LIMIT 1),
                            (SELECT email FROM article_submissions 
                             WHERE author_name = a.author_name 
                             AND email IS NOT NULL 
                             AND email != '' 
                             LIMIT 1)
                        )
                    )
                    ORDER BY a.author_name
                    LIMIT ? OFFSET ?";
        } elseif ($hasAuthorEmail) {
            // Seulement author_email existe
            $sql = "SELECT DISTINCT a.author_name, 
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
                    WHERE a.author_name IS NOT NULL 
                    AND a.author_name != ''
                    AND NOT EXISTS (
                        SELECT 1 FROM users u 
                        WHERE u.email = (
                            SELECT author_email FROM article_submissions 
                            WHERE author_name = a.author_name 
                            AND author_email IS NOT NULL 
                            AND author_email != '' 
                            LIMIT 1
                        )
                    )
                    ORDER BY a.author_name
                    LIMIT ? OFFSET ?";
        } elseif ($hasEmail) {
            // Seulement email existe
            $sql = "SELECT DISTINCT a.author_name, 
                    (SELECT email FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND email IS NOT NULL 
                     AND email != '' 
                     LIMIT 1) as author_email,
                    (SELECT author_photo FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND author_photo IS NOT NULL 
                     AND author_photo != '' 
                     ORDER BY citation_publication_date DESC 
                     LIMIT 1) as author_photo
                    FROM article_submissions a
                    WHERE a.author_name IS NOT NULL 
                    AND a.author_name != ''
                    AND NOT EXISTS (
                        SELECT 1 FROM users u 
                        WHERE u.email = (
                            SELECT email FROM article_submissions 
                            WHERE author_name = a.author_name 
                            AND email IS NOT NULL 
                            AND email != '' 
                            LIMIT 1
                        )
                    )
                    ORDER BY a.author_name
                    LIMIT ? OFFSET ?";
        } else {
            // Aucun champ email n'existe
            $sql = "SELECT DISTINCT a.author_name, 
                    NULL as author_email,
                    (SELECT author_photo FROM article_submissions 
                     WHERE author_name = a.author_name 
                     AND author_photo IS NOT NULL 
                     AND author_photo != '' 
                     ORDER BY citation_publication_date DESC 
                     LIMIT 1) as author_photo
                    FROM article_submissions a
                    WHERE a.author_name IS NOT NULL 
                    AND a.author_name != ''
                    ORDER BY a.author_name
                    LIMIT ? OFFSET ?";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$batchSize, $offset]);
        $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($authors as $author) {
            $authorName = trim($author['author_name']);
            $authorPhoto = $author['author_photo'] ?? null;
            
            // Utiliser l'email existant de l'auteur s'il existe et est valide
            $authorEmail = null;
            if (!empty($author['author_email'])) {
                $authorEmail = trim($author['author_email']);
                // Vérifier que l'email est valide
                if (!filter_var($authorEmail, FILTER_VALIDATE_EMAIL)) {
                    // Email invalide, on ne l'utilise pas
                    $authorEmail = null;
                }
            }
            
            // Si l'auteur n'a pas d'email valide, vérifier s'il existe déjà un utilisateur avec un nom similaire
            // Si oui, on associe sans créer de compte
            // Si non, on génère un email @congoafrique.cd SEULEMENT si vraiment nécessaire
            if (empty($authorEmail)) {
                // D'abord, chercher si un utilisateur existe déjà avec ce nom
                $existingUserResult = findExistingUser($pdo, $authorName, null);
                if ($existingUserResult['found']) {
                    // Utiliser l'email de l'utilisateur existant
                    $authorEmail = $existingUserResult['user']['email'];
                } else {
                    // Aucun utilisateur existant et pas d'email : générer un email @congoafrique.cd
                    $authorEmail = generateEmailFromName($authorName);
                }
            }
            
            $result = createOrLinkUserFromAuthor($pdo, $authorName, $authorEmail, $authorPhoto, $sendEmail, $customEmailMessage);
            
            if ($result['success']) {
                $row = [
                    'author' => $authorName,
                    'email' => $result['email'] ?? $authorEmail,
                    'username' => $result['username'] ?? '',
                    'password' => $result['password'] ?? null,
                    'email_sent' => !empty($result['email_sent']),
                    'user_id' => $result['user_id'] ?? null,
                    'message' => $result['message'],
                    'method' => $result['method'] ?? null,
                ];
                if (isset($result['linked']) && $result['linked']) {
                    $convertSkippedCount++;
                    $row['status'] = 'linked';
                    $convertResults[] = $row;
                } else {
                    $convertSuccessCount++;
                    $row['status'] = 'success';
                    $convertResults[] = $row;
                }
            } else {
                $convertErrorCount++;
                $convertResults[] = [
                    'author' => $authorName,
                    'email' => $authorEmail,
                    'username' => '',
                    'password' => null,
                    'email_sent' => false,
                    'user_id' => null,
                    'status' => 'error',
                    'message' => $result['message'],
                ];
            }
        }
        
        // Vérifier s'il reste des auteurs à traiter
        $nextOffset = $offset + count($authors);
        $hasMore = count($authors) === $batchSize;
        
        echo json_encode([
            'success' => true,
            'processed' => count($authors),
            'successCount' => $convertSuccessCount,
            'skippedCount' => $convertSkippedCount,
            'errorCount' => $convertErrorCount,
            'results' => $convertResults,
            'errors' => $convertErrors,
            'hasMore' => $hasMore,
            'nextOffset' => $nextOffset,
            'message' => count($authors) . ' auteur(s) traité(s)'
        ]);
        exit();
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage(),
            'errors' => [$e->getMessage()]
        ]);
        exit();
    }
}

// Traitement AJAX pour la déconversion des auteurs par lots
if (isset($_POST['action']) && $_POST['action'] === 'revert_conversion_batch') {
    header('Content-Type: application/json');
    set_time_limit(120);
    
    $batchSize = 10; // Traiter 10 utilisateurs à la fois
    $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
    $revertResults = [];
    $revertSuccessCount = 0;
    $revertSkippedCount = 0;
    $revertErrorCount = 0;
    
    // Utilisateurs à exclure de la déconversion
    $excludedUsers = ['isramavu', 'josueluyeye', 'admin'];
    
    try {
        // Trouver les utilisateurs créés à partir d'auteurs
        // Ce sont les utilisateurs dont le full_name correspond à un author_name dans article_submissions
        $placeholders = implode(',', array_fill(0, count($excludedUsers), '?'));
        
        $sql = "SELECT DISTINCT u.id, u.username, u.email, u.full_name, u.created_at
                FROM users u
                INNER JOIN article_submissions a ON a.user_id = u.id
                WHERE u.full_name = a.author_name
                AND u.username NOT IN ($placeholders)
                AND u.email NOT LIKE '%isramavu%'
                AND u.email NOT LIKE '%josueluyeye%'
                AND u.email NOT LIKE '%admin%'
                ORDER BY u.id
                LIMIT ? OFFSET ?";
        
        $params = array_merge($excludedUsers, [$batchSize, $offset]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $usersToRevert = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($usersToRevert as $user) {
            try {
                // Supprimer les associations dans article_submissions
                $stmt = $pdo->prepare("UPDATE article_submissions SET user_id = NULL WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $affectedRows = $stmt->rowCount();
                
                // Supprimer l'utilisateur
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                $revertSuccessCount++;
                $revertResults[] = [
                    'user' => $user['full_name'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'status' => 'success',
                    'message' => "Utilisateur supprimé et associations retirées ($affectedRows article(s) mis à jour)"
                ];
            } catch (Exception $e) {
                $revertErrorCount++;
                $revertResults[] = [
                    'user' => $user['full_name'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'status' => 'error',
                    'message' => "Erreur : " . $e->getMessage()
                ];
            }
        }
        
        // Vérifier s'il reste des utilisateurs à traiter
        $nextOffset = $offset + count($usersToRevert);
        $hasMore = count($usersToRevert) === $batchSize;
        
        echo json_encode([
            'success' => true,
            'processed' => count($usersToRevert),
            'successCount' => $revertSuccessCount,
            'skippedCount' => $revertSkippedCount,
            'errorCount' => $revertErrorCount,
            'results' => $revertResults,
            'hasMore' => $hasMore,
            'nextOffset' => $nextOffset,
            'message' => count($usersToRevert) . ' utilisateur(s) traité(s)'
        ]);
        exit();
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage(),
            'errors' => [$e->getMessage()]
        ]);
        exit();
    }
}

// Traitement AJAX pour mettre à jour les emails @congoafrique.cd avec les vraies adresses
if (isset($_POST['action']) && $_POST['action'] === 'update_emails_batch') {
    header('Content-Type: application/json');
    set_time_limit(120);
    
    $batchSize = 10; // Traiter 10 utilisateurs à la fois
    $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
    $updateResults = [];
    $updateSuccessCount = 0;
    $updateSkippedCount = 0;
    $updateErrorCount = 0;
    
    // Utilisateurs à exclure
    $excludedUsers = ['isramavu', 'josueluyeye', 'admin'];
    $placeholders = implode(',', array_fill(0, count($excludedUsers), '?'));
    
    try {
        // Trouver les utilisateurs avec des emails @congoafrique.cd qui correspondent à des auteurs
        $sql = "SELECT DISTINCT u.id, u.username, u.email, u.full_name
                FROM users u
                WHERE u.email LIKE '%@congoafrique.cd'
                AND u.username NOT IN ($placeholders)
                AND u.email NOT LIKE '%isramavu%'
                AND u.email NOT LIKE '%josueluyeye%'
                AND u.email NOT LIKE '%admin%'
                AND u.full_name IS NOT NULL
                AND u.full_name != ''
                ORDER BY u.id
                LIMIT ? OFFSET ?";
        
        $params = array_merge($excludedUsers, [$batchSize, $offset]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $usersToUpdate = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($usersToUpdate as $user) {
            try {
                $authorName = trim($user['full_name']);
                
                // Vérifier quels champs email existent
                $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'");
                $hasAuthorEmail = $stmt->rowCount() > 0;
                $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'email'");
                $hasEmail = $stmt->rowCount() > 0;
                
                // Chercher l'email réel de l'auteur dans article_submissions
                $realEmail = null;
                if ($hasAuthorEmail && $hasEmail) {
                    // Les deux champs existent, chercher dans les deux
                    $stmt = $pdo->prepare("
                        SELECT DISTINCT COALESCE(
                            NULLIF(author_email, ''),
                            NULLIF(email, '')
                        ) as author_email 
                        FROM article_submissions 
                        WHERE author_name = ? 
                        AND (
                            (author_email IS NOT NULL AND author_email != '' AND author_email NOT LIKE '%@congoafrique.cd%' AND author_email LIKE '%@%')
                            OR
                            (email IS NOT NULL AND email != '' AND email NOT LIKE '%@congoafrique.cd%' AND email LIKE '%@%')
                        )
                        LIMIT 1
                    ");
                } elseif ($hasAuthorEmail) {
                    $stmt = $pdo->prepare("
                        SELECT DISTINCT author_email 
                        FROM article_submissions 
                        WHERE author_name = ? 
                        AND author_email IS NOT NULL 
                        AND author_email != '' 
                        AND author_email NOT LIKE '%@congoafrique.cd%'
                        AND author_email LIKE '%@%'
                        LIMIT 1
                    ");
                } elseif ($hasEmail) {
                    $stmt = $pdo->prepare("
                        SELECT DISTINCT email as author_email 
                        FROM article_submissions 
                        WHERE author_name = ? 
                        AND email IS NOT NULL 
                        AND email != '' 
                        AND email NOT LIKE '%@congoafrique.cd%'
                        AND email LIKE '%@%'
                        LIMIT 1
                    ");
                } else {
                    $stmt = null;
                }
                
                if ($stmt) {
                    $stmt->execute([$authorName]);
                    $authorEmailRow = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($authorEmailRow && !empty($authorEmailRow['author_email'])) {
                        $realEmail = trim($authorEmailRow['author_email']);
                    }
                }
                
                if ($realEmail) {
                    // Vérifier que l'email est valide
                    if (filter_var($realEmail, FILTER_VALIDATE_EMAIL)) {
                        // Vérifier que cet email n'est pas déjà utilisé par un autre utilisateur
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                        $stmt->execute([$realEmail, $user['id']]);
                        
                        if ($stmt->rowCount() == 0) {
                            // Mettre à jour l'email de l'utilisateur
                            $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                            $stmt->execute([$realEmail, $user['id']]);
                            
                            // Mettre à jour aussi dans article_submissions pour cet auteur
                            if ($hasAuthorEmail) {
                                $stmt = $pdo->prepare("UPDATE article_submissions SET author_email = ? WHERE author_name = ? AND (author_email IS NULL OR author_email = '' OR author_email LIKE '%@congoafrique.cd%')");
                                $stmt->execute([$realEmail, $authorName]);
                            }
                            if ($hasEmail) {
                                $stmt = $pdo->prepare("UPDATE article_submissions SET email = ? WHERE author_name = ? AND (email IS NULL OR email = '' OR email LIKE '%@congoafrique.cd%')");
                                $stmt->execute([$realEmail, $authorName]);
                            }
                            
                            $updateSuccessCount++;
                            $updateResults[] = [
                                'user' => $user['full_name'],
                                'old_email' => $user['email'],
                                'new_email' => $realEmail,
                                'status' => 'success',
                                'message' => "Email mis à jour avec succès"
                            ];
                        } else {
                            $updateSkippedCount++;
                            $updateResults[] = [
                                'user' => $user['full_name'],
                                'old_email' => $user['email'],
                                'new_email' => $realEmail,
                                'status' => 'skipped',
                                'message' => "Email déjà utilisé par un autre utilisateur"
                            ];
                        }
                    } else {
                        $updateSkippedCount++;
                        $updateResults[] = [
                            'user' => $user['full_name'],
                            'old_email' => $user['email'],
                            'new_email' => $realEmail,
                            'status' => 'skipped',
                            'message' => "Email trouvé mais invalide"
                        ];
                    }
                } else {
                    $updateSkippedCount++;
                    $updateResults[] = [
                        'user' => $user['full_name'],
                        'old_email' => $user['email'],
                        'new_email' => null,
                        'status' => 'skipped',
                        'message' => "Aucun email réel trouvé pour cet auteur"
                    ];
                }
            } catch (Exception $e) {
                $updateErrorCount++;
                $updateResults[] = [
                    'user' => $user['full_name'],
                    'old_email' => $user['email'],
                    'new_email' => null,
                    'status' => 'error',
                    'message' => "Erreur : " . $e->getMessage()
                ];
            }
        }
        
        // Vérifier s'il reste des utilisateurs à traiter
        $nextOffset = $offset + count($usersToUpdate);
        $hasMore = count($usersToUpdate) === $batchSize;
        
        echo json_encode([
            'success' => true,
            'processed' => count($usersToUpdate),
            'successCount' => $updateSuccessCount,
            'skippedCount' => $updateSkippedCount,
            'errorCount' => $updateErrorCount,
            'results' => $updateResults,
            'hasMore' => $hasMore,
            'nextOffset' => $nextOffset,
            'message' => count($usersToUpdate) . ' utilisateur(s) traité(s)'
        ]);
        exit();
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage(),
            'errors' => [$e->getMessage()]
        ]);
        exit();
    }
}

// Traitement de la conversion des auteurs (ancien code pour compatibilité)
$convertResults = [];
$convertErrors = [];
$convertSuccessCount = 0;
$convertSkippedCount = 0;
$convertErrorCount = 0;

// Récupérer les statistiques des auteurs
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT author_name) as total FROM article_submissions WHERE author_name IS NOT NULL AND author_name != ''");
$stmt->execute();
$totalAuthors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Vérifier quels champs email existent pour compter les convertis
$stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'");
$hasAuthorEmail = $stmt->rowCount() > 0;
$stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'email'");
$hasEmail = $stmt->rowCount() > 0;

if ($hasAuthorEmail && $hasEmail) {
    // Les deux champs existent
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT a.author_name) as converted FROM article_submissions a INNER JOIN users u ON u.email = COALESCE((SELECT author_email FROM article_submissions WHERE author_name = a.author_name AND author_email IS NOT NULL AND author_email != '' LIMIT 1), (SELECT email FROM article_submissions WHERE author_name = a.author_name AND email IS NOT NULL AND email != '' LIMIT 1)) WHERE a.author_name IS NOT NULL AND a.author_name != ''");
} elseif ($hasAuthorEmail) {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT a.author_name) as converted FROM article_submissions a INNER JOIN users u ON u.email = (SELECT author_email FROM article_submissions WHERE author_name = a.author_name AND author_email IS NOT NULL AND author_email != '' LIMIT 1) WHERE a.author_name IS NOT NULL AND a.author_name != ''");
} elseif ($hasEmail) {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT a.author_name) as converted FROM article_submissions a INNER JOIN users u ON u.email = (SELECT email FROM article_submissions WHERE author_name = a.author_name AND email IS NOT NULL AND email != '' LIMIT 1) WHERE a.author_name IS NOT NULL AND a.author_name != ''");
} else {
    // Aucun champ email, donc aucun converti
    $convertedCount = 0;
    $stmt = null;
}

if ($stmt) {
    $stmt->execute();
    $convertedCount = $stmt->fetch(PDO::FETCH_ASSOC)['converted'];
} else {
    $convertedCount = 0;
}

// Compter les utilisateurs avec des emails @congoafrique.cd (excluant isramavu, josueluyeye, admin)
$excludedUsers = ['isramavu', 'josueluyeye', 'admin'];
$placeholders = implode(',', array_fill(0, count($excludedUsers), '?'));
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE email LIKE '%@congoafrique.cd' AND username NOT IN ($placeholders) AND email NOT LIKE '%isramavu%' AND email NOT LIKE '%josueluyeye%' AND email NOT LIKE '%admin%' AND full_name IS NOT NULL AND full_name != ''");
$stmt->execute($excludedUsers);
$usersWithCongoafriqueEmail = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Traitement de la modification d'un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $user_id = (int)$_POST['user_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $status = $_POST['status'];
    $user_type = $_POST['user_type'];
    
    try {
        // Vérifier si l'email existe déjà pour un autre utilisateur
        $stmt = $pdo->prepare("
            SELECT id FROM users WHERE email = ? AND id != ? 
            UNION 
            SELECT id FROM admins WHERE email = ? AND id != ?
        ");
        $stmt->execute([$email, $user_id, $email, $user_id]);
        if ($stmt->fetch()) {
            throw new Exception("Cet email est déjà utilisé par un autre utilisateur.");
        }
        
        // Déterminer la table à utiliser
        $table = $user_type === 'admin' ? 'admins' : 'users';
        
        // Mise à jour de l'utilisateur
        if ($user_type === 'admin') {
            $sql = "UPDATE admins SET username = ?, email = ?";
            $params = [$name, $email];
        } else {
            $sql = "UPDATE users SET name = ?, email = ?, status = ?";
            $params = [$name, $email, $status];
        }
        
        // Gestion du mot de passe si fourni
        if (!empty($_POST['password'])) {
            if (strlen($_POST['password']) < 6) {
                throw new Exception("Le mot de passe doit contenir au moins 6 caractères.");
            }
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql .= ", password = ?";
            $params[] = $password_hash;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $user_id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['success_message'] = "L'utilisateur a été modifié avec succès.";
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        error_log("Erreur de modification : " . $e->getMessage());
    }
    
    header('Location: /admin/utilisateurs');
    exit();
}

// Traitement de la suppression d'un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = (int)$_POST['user_id'];
    $user_type = $_POST['user_type'];
    
    try {
        // Commencer une transaction
        $pdo->beginTransaction();
        
        // Supprimer d'abord les achats d'articles de l'utilisateur
        $stmt = $pdo->prepare("DELETE FROM article_purchases WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Supprimer les messages envoyés et reçus par l'utilisateur
        $stmt = $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?");
        $stmt->execute([$user_id, $user_id]);
        
        // Supprimer l'utilisateur
        $table = $user_type === 'admin' ? 'admins' : 'users';
        $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
        $stmt->execute([$user_id]);
        
        // Valider la transaction
        $pdo->commit();
        
        $_SESSION['success_message'] = "L'utilisateur, ses achats et ses messages ont été supprimés avec succès.";
    } catch (Exception $e) {
        // En cas d'erreur, annuler la transaction
        $pdo->rollBack();
        $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
        error_log("Erreur de suppression : " . $e->getMessage());
    }
    
    header('Location: /admin/utilisateurs');
    exit();
}

// Traitement de l'ajout d'un nouvel utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $status = $_POST['status'] ?? 'active';
    $user_type = $_POST['user_type'];
    
    try {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("
            SELECT id FROM users WHERE email = ? 
            UNION 
            SELECT id FROM admins WHERE email = ?
        ");
        $stmt->execute([$email, $email]);
        if ($stmt->fetch()) {
            throw new Exception("Cet email est déjà utilisé par un autre utilisateur.");
        }
        
        if (strlen($password) < 6) {
            throw new Exception("Le mot de passe doit contenir au moins 6 caractères.");
        }
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Déterminer la table à utiliser et construire la requête SQL
        if ($user_type === 'admin') {
            $sql = "INSERT INTO admins (username, email, password, created_at) VALUES (?, ?, ?, NOW())";
            $params = [$name, $email, $password_hash];
        } else {
            $sql = "INSERT INTO users (name, email, password, status, created_at) VALUES (?, ?, ?, ?, NOW())";
            $params = [$name, $email, $password_hash, $status];
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['success_message'] = "L'utilisateur a été ajouté avec succès.";
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        error_log("Erreur d'ajout : " . $e->getMessage());
    }
    
    header('Location: /admin/utilisateurs');
    exit();
}

// Récupérer tous les utilisateurs et administrateurs avec des informations détaillées
try {
    // Vérifier si la table article_purchases existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'article_purchases'");
    $purchasesTableExists = $stmt->rowCount() > 0;
    
    // Vérifier si la table messages existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'messages'");
    $messagesTableExists = $stmt->rowCount() > 0;
    
    // Construire la requête pour les utilisateurs en fonction des tables disponibles
    $userQuery = "
        SELECT u.*, 
               COUNT(DISTINCT a.id) as article_count,
               MAX(a.submitted_at) as last_article_date,
               " . ($purchasesTableExists ? "
               COUNT(DISTINCT ap.id) as purchase_count,
               COALESCE(SUM(ap.amount), 0) as total_spent,
               COUNT(DISTINCT CASE WHEN ap.status = 'pending' THEN ap.id END) as pending_purchases,
               " : "
               0 as purchase_count,
               0 as total_spent,
               0 as pending_purchases,
               ") . "
               " . ($messagesTableExists ? "
               COUNT(DISTINCT m_sent.id) as messages_sent,
               COUNT(DISTINCT m_received.id) as messages_received,
               " : "
               0 as messages_sent,
               0 as messages_received,
               ") . "
               'user' as user_type
        FROM users u
        LEFT JOIN article_submissions a ON u.id = a.user_id
        " . ($purchasesTableExists ? "LEFT JOIN article_purchases ap ON u.id = ap.user_id" : "") . "
        " . ($messagesTableExists ? "
        LEFT JOIN messages m_sent ON u.id = m_sent.sender_id
        LEFT JOIN messages m_received ON u.id = m_received.receiver_id" : "") . "
        GROUP BY u.id
    ";
    
    $stmt = $pdo->query($userQuery);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $convertedAuthorUserIds = getConvertedAuthorUserIdMap($pdo);
    foreach ($users as &$u) {
        $u['display_name'] = userAccountDisplayName($u);
        $u['is_converted_author'] = isset($convertedAuthorUserIds[(int) $u['id']]);
    }
    unset($u);

    // Construire la requête pour les administrateurs
    $adminQuery = "
        SELECT a.id, a.username as name, a.email, a.created_at, a.last_login,
               COUNT(DISTINCT art.id) as article_count,
               MAX(art.submitted_at) as last_article_date,
               " . ($purchasesTableExists ? "
               COUNT(DISTINCT ap.id) as purchase_count,
               COALESCE(SUM(ap.amount), 0) as total_spent,
               COUNT(DISTINCT CASE WHEN ap.status = 'pending' THEN ap.id END) as pending_purchases,
               " : "
               0 as purchase_count,
               0 as total_spent,
               0 as pending_purchases,
               ") . "
               " . ($messagesTableExists ? "
               COUNT(DISTINCT m_sent.id) as messages_sent,
               COUNT(DISTINCT m_received.id) as messages_received,
               " : "
               0 as messages_sent,
               0 as messages_received,
               ") . "
               'admin' as user_type,
               'active' as status
        FROM admins a
        LEFT JOIN article_submissions art ON a.id = art.user_id
        " . ($purchasesTableExists ? "LEFT JOIN article_purchases ap ON a.id = ap.user_id" : "") . "
        " . ($messagesTableExists ? "
        LEFT JOIN messages m_sent ON a.id = m_sent.sender_id
        LEFT JOIN messages m_received ON a.id = m_received.receiver_id" : "") . "
        GROUP BY a.id
    ";
    
    $stmt = $pdo->query($adminQuery);
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($admins as &$a) {
        $a['display_name'] = userAccountDisplayName($a);
    }
    unset($a);

    // Combiner les résultats
    $all_users = array_merge($users, $admins);
    
    // Trier par date de création décroissante
    usort($all_users, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Récupérer les utilisateurs ayant payé des articles (achats complétés uniquement)
    $purchasedUsersQuery = "
        SELECT 
            u.id,
            u.name,
            u.full_name,
            u.username,
            u.email,
            u.created_at,
            u.status,
            'user' as user_type,
            ap.id as purchase_id,
            ap.article_id,
            ap.amount,
            ap.created_at as purchase_date,
            ap.order_number,
            ap.status as purchase_status,
            a.title as article_title,
            a.author_name as article_author
        FROM article_purchases ap
        INNER JOIN users u ON ap.user_id = u.id
        LEFT JOIN article_submissions a ON ap.article_id = a.id
        WHERE ap.status = 'completed'
        ORDER BY ap.created_at DESC
    ";
    
    $stmt = $pdo->query($purchasedUsersQuery);
    $purchasedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer le total généré par utilisateur
    $usersWithPurchases = [];
    foreach ($purchasedUsers as $purchase) {
        $userId = $purchase['id'];
        if (!isset($usersWithPurchases[$userId])) {
            $usersWithPurchases[$userId] = [
                'id' => $purchase['id'],
                'name' => $purchase['name'],
                'full_name' => $purchase['full_name'] ?? '',
                'username' => $purchase['username'] ?? '',
                'email' => $purchase['email'],
                'created_at' => $purchase['created_at'],
                'status' => $purchase['status'],
                'user_type' => $purchase['user_type'],
                'total_amount' => 0,
                'purchase_count' => 0,
                'first_purchase_date' => $purchase['purchase_date'],
                'last_purchase_date' => $purchase['purchase_date'],
                'purchases' => []
            ];
        }
        $usersWithPurchases[$userId]['total_amount'] += floatval($purchase['amount']);
        $usersWithPurchases[$userId]['purchase_count']++;
        if (strtotime($purchase['purchase_date']) < strtotime($usersWithPurchases[$userId]['first_purchase_date'])) {
            $usersWithPurchases[$userId]['first_purchase_date'] = $purchase['purchase_date'];
        }
        if (strtotime($purchase['purchase_date']) > strtotime($usersWithPurchases[$userId]['last_purchase_date'])) {
            $usersWithPurchases[$userId]['last_purchase_date'] = $purchase['purchase_date'];
        }
        $usersWithPurchases[$userId]['purchases'][] = $purchase;
    }
    
    foreach ($usersWithPurchases as &$purchasedUser) {
        $purchasedUser['display_name'] = userAccountDisplayName($purchasedUser);
    }
    unset($purchasedUser);

    // Trier par montant total décroissant
    usort($usersWithPurchases, function($a, $b) {
        return $b['total_amount'] <=> $a['total_amount'];
    });
    
    // Récupérer toutes les transactions pour le tableau simplifié
    $allTransactionsQuery = "
        SELECT 
            ap.id,
            ap.order_number,
            ap.amount,
            ap.status,
            ap.created_at,
            u.id as user_id,
            u.name as user_name,
            u.email as user_email,
            a.id as article_id,
            a.title as article_title
        FROM article_purchases ap
        LEFT JOIN users u ON ap.user_id = u.id
        LEFT JOIN article_submissions a ON ap.article_id = a.id
        ORDER BY ap.created_at DESC
        LIMIT 500
    ";
    
    $stmt = $pdo->query($allTransactionsQuery);
    $allTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiques des transactions
    $statsTransactions = [
        'total' => count($allTransactions),
        'completed' => count(array_filter($allTransactions, function($t) { return $t['status'] === 'completed'; })),
        'pending' => count(array_filter($allTransactions, function($t) { return $t['status'] === 'pending'; })),
        'failed' => count(array_filter($allTransactions, function($t) { return in_array($t['status'], ['failed', 'cancelled']); })),
        'unique_users_paid' => count(array_unique(array_column(array_filter($allTransactions, function($t) { return $t['status'] === 'completed'; }), 'user_id'))),
        'total_revenue' => array_sum(array_column(array_filter($allTransactions, function($t) { return $t['status'] === 'completed'; }), 'amount'))
    ];

    // Annuaire des auteurs : agrégation depuis article_submissions (+ compte membre si lié)
    $authorsDirectory = [];
    $authorsDirectoryColumns = [];
    try {
        $tblCheck = $pdo->query("SHOW TABLES LIKE 'article_submissions'");
        if ($tblCheck && $tblCheck->rowCount() > 0) {
            $subCols = $pdo->query("SHOW COLUMNS FROM article_submissions")->fetchAll(PDO::FETCH_COLUMN);
            $authorsDirectoryColumns = is_array($subCols) ? $subCols : [];
            $hasCol = static function (array $cols, string $name): bool {
                return in_array($name, $cols, true);
            };
            $c = $authorsDirectoryColumns;

            $select = [
                'TRIM(s.author_name) AS author_name',
                'COUNT(*) AS total_publications',
            ];
            if ($hasCol($c, 'status')) {
                $select[] = "SUM(CASE WHEN s.status = 'published' THEN 1 ELSE 0 END) AS nb_published";
                $select[] = "SUM(CASE WHEN s.status = 'pending' THEN 1 ELSE 0 END) AS nb_pending";
                $select[] = "SUM(CASE WHEN s.status = 'accepted' THEN 1 ELSE 0 END) AS nb_accepted";
                $select[] = "SUM(CASE WHEN s.status = 'rejected' THEN 1 ELSE 0 END) AS nb_rejected";
            }
            if ($hasCol($c, 'author_email') && $hasCol($c, 'email')) {
                $select[] = "MAX(COALESCE(NULLIF(TRIM(s.author_email), ''), NULLIF(TRIM(s.email), ''))) AS contact_email";
            } elseif ($hasCol($c, 'author_email')) {
                $select[] = "MAX(NULLIF(TRIM(s.author_email), '')) AS contact_email";
            } elseif ($hasCol($c, 'email')) {
                $select[] = "MAX(NULLIF(TRIM(s.email), '')) AS contact_email";
            }
            foreach (['author_photo', 'institution', 'department', 'affiliation', 'organization', 'institution_city', 'institution_country', 'author_title', 'author_orcid'] as $col) {
                if ($hasCol($c, $col)) {
                    $select[] = 'MAX(s.' . $col . ') AS `' . $col . '`';
                }
            }
            if ($hasCol($c, 'category')) {
                $select[] = "GROUP_CONCAT(DISTINCT NULLIF(TRIM(s.category), '') ORDER BY s.category SEPARATOR ', ') AS categories_list";
            }
            if ($hasCol($c, 'submitted_at')) {
                $select[] = 'MIN(s.submitted_at) AS first_submission_at';
                $select[] = 'MAX(s.submitted_at) AS last_submission_at';
            }
            if ($hasCol($c, 'title')) {
                $orderTitles = $hasCol($c, 'submitted_at') ? 's.submitted_at DESC' : 's.id DESC';
                $select[] = "GROUP_CONCAT(DISTINCT NULLIF(TRIM(s.title), '') ORDER BY $orderTitles SEPARATOR ' | ') AS titles_sample";
            }
            if ($hasCol($c, 'user_id')) {
                $select[] = 'MAX(s.user_id) AS linked_user_id';
            }

            $joinUsers = '';
            if ($hasCol($c, 'user_id')) {
                $joinUsers = ' LEFT JOIN users u ON u.id = s.user_id AND s.user_id IS NOT NULL AND s.user_id > 0 ';
                $userCols = [];
                try {
                    $ucStmt = $pdo->query("SHOW COLUMNS FROM users");
                    $userCols = $ucStmt ? $ucStmt->fetchAll(PDO::FETCH_COLUMN) : [];
                } catch (Throwable $e) {
                    $userCols = [];
                }
                foreach (['name', 'full_name', 'username', 'email', 'status', 'created_at', 'last_login'] as $uc) {
                    if (is_array($userCols) && in_array($uc, $userCols, true)) {
                        $select[] = 'MAX(u.' . $uc . ') AS member_' . $uc;
                    }
                }
            }

            $sqlAuthors = 'SELECT ' . implode(",\n                ", $select) . '
                FROM article_submissions s
                ' . $joinUsers . '
                WHERE s.author_name IS NOT NULL AND TRIM(s.author_name) != \'\'
                GROUP BY TRIM(s.author_name)
                ORDER BY total_publications DESC, author_name ASC';

            $stmtAuthors = $pdo->query($sqlAuthors);
            $authorsDirectory = $stmtAuthors ? $stmtAuthors->fetchAll(PDO::FETCH_ASSOC) : [];
        }
    } catch (Throwable $e) {
        error_log('Annuaire auteurs (manage_users): ' . $e->getMessage());
        $authorsDirectory = [];
    }
    
    // Analyser les réponses FlexPay pour détecter les paiements réussis non marqués
    $flexpaySuccessful = [];
    $flexpayAnalysis = [
        'total_analyzed' => 0,
        'successful_in_flexpay' => 0,
        'missing_in_db' => 0
    ];
    
    foreach ($allTransactions as $transaction) {
        if (empty($transaction['flexpay_response']) && empty($transaction['payment_response'])) {
            continue;
        }
        
        $flexpayAnalysis['total_analyzed']++;
        $flexpayData = null;
        
        if (!empty($transaction['flexpay_response'])) {
            $flexpayData = json_decode($transaction['flexpay_response'], true);
        } elseif (!empty($transaction['payment_response'])) {
            $flexpayData = json_decode($transaction['payment_response'], true);
        }
        
        if ($flexpayData) {
            $flexpayStatus = null;
            $statusText = '';
            
            // Chercher le statut dans différentes structures possibles
            if (isset($flexpayData['transaction']['status'])) {
                $flexpayStatus = $flexpayData['transaction']['status'];
            } elseif (isset($flexpayData['status'])) {
                $flexpayStatus = $flexpayData['status'];
            } elseif (isset($flexpayData['data']['transaction']['status'])) {
                $flexpayStatus = $flexpayData['data']['transaction']['status'];
            }
            
            // Vérifier si le paiement est réussi selon FlexPay
            $isSuccessful = false;
            if ($flexpayStatus === '0' || $flexpayStatus === 0) {
                $isSuccessful = true;
                $statusText = 'clos (status=0)';
            } elseif (isset($flexpayData['transaction']['statusText'])) {
                $statusText = strtolower($flexpayData['transaction']['statusText']);
                if (strpos($statusText, 'clos') !== false || 
                    strpos($statusText, 'capturé') !== false ||
                    strpos($statusText, 'success') !== false ||
                    strpos($statusText, 'paiement capturé') !== false) {
                    $isSuccessful = true;
                }
            }
            
            if ($isSuccessful) {
                $flexpayAnalysis['successful_in_flexpay']++;
                $flexpaySuccessful[] = $transaction;
                
                // Si le paiement est réussi selon FlexPay mais pas marqué comme completed dans la DB
                if ($transaction['status'] !== 'completed') {
                    $flexpayAnalysis['missing_in_db']++;
                }
            }
        }
    }
    
    // Statistiques du fournisseur (selon les données fournies)
    $providerStats = [
        'total_transactions' => 121,
        'successful_payments' => 22,
        'failed_payments' => 99,
        'total_revenue' => 44.00,
        'success_rate' => 18.2
    ];
    
} catch (PDOException $e) {
    error_log("Erreur de récupération des utilisateurs : " . $e->getMessage());
    $all_users = [];
    $usersWithPurchases = [];
    $allTransactions = [];
    $statsTransactions = [
        'total' => 0,
        'completed' => 0,
        'pending' => 0,
        'failed' => 0,
        'unique_users_paid' => 0,
        'total_revenue' => 0
    ];
    $flexpayAnalysis = [
        'total_analyzed' => 0,
        'successful_in_flexpay' => 0,
        'missing_in_db' => 0
    ];
    $providerStats = [
        'total_transactions' => 121,
        'successful_payments' => 22,
        'failed_payments' => 99,
        'total_revenue' => 44.00,
        'success_rate' => 18.2
    ];
    $authorsDirectory = [];
    $authorsDirectoryColumns = [];
}

// Traitement AJAX pour récupérer les détails des articles en attente
if (isset($_GET['action']) && $_GET['action'] === 'get_pending_articles' && isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    $user_type = $_GET['user_type'] ?? 'user';
    
    try {
        // Vérifier d'abord si la table article_purchases existe
        $stmt = $pdo->query("SHOW TABLES LIKE 'article_purchases'");
        $tableExists = $stmt->rowCount() > 0;
        
        if (!$tableExists) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Table article_purchases non trouvée']);
            exit();
        }
        
        // Vérifier la structure de la table
        $stmt = $pdo->query("DESCRIBE article_purchases");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Récupérer les articles en attente pour cet utilisateur
        // Utiliser les colonnes disponibles dans la table
        $stmt = $pdo->prepare("
            SELECT ap.*, 
                   COALESCE(a.title, 'Article non trouvé') as title,
                   COALESCE(a.author_name, 'Auteur non spécifié') as author_name,
                   ap.created_at as purchase_date
            FROM article_purchases ap
            LEFT JOIN article_submissions a ON ap.article_id = a.id
            WHERE ap.user_id = ? AND ap.status = 'pending'
            ORDER BY ap.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $pending_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($pending_articles);
        exit();
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des articles en attente : " . $e->getMessage());
        error_log("Requête SQL qui a échoué : " . $stmt->queryString ?? 'N/A');
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Erreur lors de la récupération des données: ' . $e->getMessage()]);
        exit();
    }
}

// Inclure le header après toutes les redirections possibles
require_once 'includes/header.php';
require_once 'includes/functions.php';
require_once 'includes/modals.php';
?>

<div class="container-fluid py-4">
    <!-- Statistiques générales -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0"><?php echo count($all_users); ?></h4>
                            <p class="mb-0">Total Utilisateurs</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-people fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0"><?php echo count(array_filter($all_users, function($u) { return $u['user_type'] === 'admin'; })); ?></h4>
                            <p class="mb-0">Administrateurs</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-shield-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0"><?php echo array_sum(array_column($all_users, 'article_count')); ?></h4>
                            <p class="mb-0">Articles Soumis</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-file-text fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0"><?php echo array_sum(array_column($all_users, 'purchase_count')); ?></h4>
                            <p class="mb-0">Achats Total</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-cart-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-people me-2"></i>Gestion des utilisateurs
                        <small class="text-muted">(<?php echo count($all_users); ?> utilisateurs)</small>
                    </h5>
                    <div>
                        <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addUserModal" data-user-type="admin">
                            <i class="bi bi-person-plus me-2"></i>Ajouter un administrateur
                        </button>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal" data-user-type="user">
                            <i class="bi bi-plus-circle me-2"></i>Ajouter un utilisateur
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Onglets -->
                    <ul class="nav nav-tabs mb-3" id="usersTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="all-users-tab" data-bs-toggle="tab" data-bs-target="#all-users" type="button" role="tab" aria-controls="all-users" aria-selected="true">
                                <i class="bi bi-people me-2"></i>Tous les utilisateurs
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="purchased-users-tab" data-bs-toggle="tab" data-bs-target="#purchased-users" type="button" role="tab" aria-controls="purchased-users" aria-selected="false">
                                <i class="bi bi-cart-check me-2"></i>Utilisateurs ayant payé
                                <span class="badge bg-success ms-2"><?php echo count($usersWithPurchases ?? []); ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="transactions-tab" data-bs-toggle="tab" data-bs-target="#transactions" type="button" role="tab" aria-controls="transactions" aria-selected="false">
                                <i class="bi bi-receipt me-2"></i>Toutes les transactions
                                <span class="badge bg-info ms-2"><?php echo $statsTransactions['total'] ?? 0; ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="convert-authors-tab" data-bs-toggle="tab" data-bs-target="#convert-authors" type="button" role="tab" aria-controls="convert-authors" aria-selected="false">
                                <i class="bi bi-people-fill me-2"></i>Conversion des auteurs
                                <span class="badge bg-warning ms-2"><?php echo max(0, $totalAuthors - $convertedCount); ?></span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="authors-directory-tab" data-bs-toggle="tab" data-bs-target="#authors-directory" type="button" role="tab" aria-controls="authors-directory" aria-selected="false">
                                <i class="bi bi-journal-richtext me-2"></i>Annuaire des auteurs
                                <span class="badge bg-secondary ms-2"><?php echo count($authorsDirectory ?? []); ?></span>
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="usersTabContent">
                        <!-- Onglet: Tous les utilisateurs -->
                        <div class="tab-pane fade show active" id="all-users" role="tabpanel" aria-labelledby="all-users-tab">
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php 
                            echo $_SESSION['success_message'];
                            unset($_SESSION['success_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php 
                            echo $_SESSION['error_message'];
                            unset($_SESSION['error_message']);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-primary d-flex align-items-center mb-3" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <div>
                            <strong>Recherche & pagination actives</strong> : utilisez le bouton <strong>Rechercher</strong> et la navigation en bas du tableau.
                        </div>
                    </div>

                    <!-- Filtres et recherche -->
                    <div class="row mb-3">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="searchUsers" placeholder="Rechercher par nom ou email...">
                            </div>
                            <div id="searchUsersSuggestions" class="list-group mt-1 shadow-sm" style="display: none; max-height: 260px; overflow-y: auto;"></div>
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-success w-100 fw-bold" id="searchUsersBtn">
                                <i class="bi bi-search me-1"></i>Lancer la recherche
                            </button>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="filterRole">
                                <option value="">Tous les rôles</option>
                                <option value="admin">Administrateurs</option>
                                <option value="user">Utilisateurs</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="filterStatus">
                                <option value="">Tous les statuts</option>
                                <option value="active">Actifs</option>
                                <option value="inactive">Inactifs</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover" id="usersTable">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Informations</th>
                                    <th>Rôle & Statut</th>
                                    <th>Activité</th>
                                    <th>Financier</th>
                                    <th>Achats en attente</th>
                                    <th>Messages</th>
                                    <th>Dernière connexion</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_users as $user):
                                    $displayName = $user['display_name'] ?? userAccountDisplayName($user);
                                    $usernameLabel = trim((string) ($user['username'] ?? ''));
                                    ?>
                                    <tr data-user-name="<?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>" data-user-email="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <td>
                                            <span class="badge bg-secondary">#<?php echo $user['id']; ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle me-3">
                                                    <i class="bi bi-person-fill"></i>
                                                </div>
                                                <div>
                                                    <strong class="d-block"><?php echo htmlspecialchars($displayName); ?></strong>
                                                    <?php if ($usernameLabel !== '' && strcasecmp($usernameLabel, $displayName) !== 0): ?>
                                                        <small class="text-muted d-block">@<?php echo htmlspecialchars($usernameLabel); ?></small>
                                                    <?php endif; ?>
                                                    <small class="text-muted d-block"><?php echo htmlspecialchars($user['email']); ?></small>
                                                    <small class="text-muted d-block">
                                                        <i class="bi bi-calendar-event me-1"></i>
                                                        Inscrit le <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['user_type'] === 'admin' ? 'danger' : 'primary'; ?> mb-1 d-block">
                                                <?php echo $user['user_type'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?>
                                            </span>
                                            <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-center">
                                                <strong><?php echo $user['article_count']; ?></strong><br>
                                                <small class="text-muted">Articles</small><br>
                                                <?php if ($user['last_article_date']): ?>
                                                    <small class="text-muted">
                                                        <i class="bi bi-clock me-1"></i>
                                                        <?php echo date('d/m/Y', strtotime($user['last_article_date'])); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">Aucun article</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-center">
                                                <strong><?php echo $user['purchase_count']; ?></strong><br>
                                                <small class="text-muted">Achats</small><br>
                                                <?php if ($user['total_spent']): ?>
                                                    <small class="text-success">
                                                        <i class="bi bi-currency-dollar me-1"></i>
                                                        $<?php echo number_format($user['total_spent'], 2, '.', ','); ?>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-muted">$0.00</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-center">
                                                <?php if ($user['pending_purchases'] > 0): ?>
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="bi bi-clock me-1"></i>
                                                        <?php echo $user['pending_purchases']; ?>
                                                    </span><br>
                                                    <small class="text-muted">En attente</small>
                                                <?php else: ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>
                                                        0
                                                    </span><br>
                                                    <small class="text-muted">Aucun</small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-center">
                                                <div class="row">
                                                    <div class="col-6">
                                                        <strong><?php echo $user['messages_sent']; ?></strong><br>
                                                        <small class="text-muted">Envoyés</small>
                                                    </div>
                                                    <div class="col-6">
                                                        <strong><?php echo $user['messages_received']; ?></strong><br>
                                                        <small class="text-muted">Reçus</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (isset($user['last_login']) && $user['last_login']): ?>
                                                <small class="text-muted">
                                                    <i class="bi bi-clock me-1"></i>
                                                    <?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?>
                                                </small>
                                            <?php else: ?>
                                                <small class="text-muted">Jamais connecté</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group flex-wrap" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editUserModal"
                                                    data-user='<?php echo json_encode($user); ?>'
                                                        data-user-type='<?php echo $user['user_type']; ?>'
                                                        title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                                <button type="button" class="btn btn-sm btn-outline-info" 
                                                        onclick="viewUserDetails(<?php echo htmlspecialchars(json_encode($user)); ?>)"
                                                        title="Détails">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <?php if (!empty($user['is_converted_author'])): ?>
                                                <button type="button" class="btn btn-sm btn-outline-success btn-author-account-info"
                                                        data-user-id="<?php echo (int) $user['id']; ?>"
                                                        data-display-name="<?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>"
                                                        data-username="<?php echo htmlspecialchars($usernameLabel, ENT_QUOTES, 'UTF-8'); ?>"
                                                        data-email="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        title="Informer — compte auteur">
                                                    <i class="bi bi-envelope-paper"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#deleteUserModal"
                                                    data-user-id="<?php echo $user['id']; ?>"
                                                    data-user-name="<?php echo htmlspecialchars($displayName); ?>"
                                                        data-user-type='<?php echo $user['user_type']; ?>'
                                                        title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3" id="usersPaginationContainer">
                        <small class="text-muted" id="usersPaginationInfo"></small>
                        <nav aria-label="Pagination utilisateurs">
                            <ul class="pagination pagination-sm mb-0" id="usersPaginationControls"></ul>
                        </nav>
                    </div>
                        </div>
                        
                        <!-- Onglet: Utilisateurs ayant payé -->
                        <div class="tab-pane fade" id="purchased-users" role="tabpanel" aria-labelledby="purchased-users-tab">
                            <div class="mb-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card bg-success text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Total généré</h6>
                                                <h4 class="mb-0">$<?php echo number_format(array_sum(array_column($usersWithPurchases ?? [], 'total_amount')), 2, '.', ','); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-info text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Utilisateurs ayant payé</h6>
                                                <h4 class="mb-0"><?php echo count($usersWithPurchases ?? []); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-primary text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Achats total</h6>
                                                <h4 class="mb-0"><?php echo array_sum(array_column($usersWithPurchases ?? [], 'purchase_count')); ?></h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover" id="purchasedUsersTable">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Utilisateur</th>
                                            <th>Email</th>
                                            <th>Nombre d'achats</th>
                                            <th>Montant total</th>
                                            <th>Premier achat</th>
                                            <th>Dernier achat</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($usersWithPurchases)): ?>
                                            <?php foreach ($usersWithPurchases as $user): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-secondary">#<?php echo $user['id']; ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="avatar-circle me-3">
                                                                <i class="bi bi-person-fill"></i>
                                                            </div>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($user['display_name'] ?? userAccountDisplayName($user)); ?></strong><br>
                                                                <small class="text-muted">
                                                                    <i class="bi bi-calendar-event me-1"></i>
                                                                    Inscrit le <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <small><?php echo htmlspecialchars($user['email']); ?></small>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge bg-primary"><?php echo $user['purchase_count']; ?></span>
                                                    </td>
                                                    <td class="text-center">
                                                        <strong class="text-success">$<?php echo number_format($user['total_amount'], 2, '.', ','); ?></strong>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <i class="bi bi-calendar me-1"></i>
                                                            <?php echo date('d/m/Y H:i', strtotime($user['first_purchase_date'])); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <i class="bi bi-calendar me-1"></i>
                                                            <?php echo date('d/m/Y H:i', strtotime($user['last_purchase_date'])); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                                onclick="viewUserPurchases(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                                                title="Voir les détails des achats">
                                                            <i class="bi bi-eye"></i> Détails
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">
                                                    <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
                                                    Aucun utilisateur n'a encore effectué d'achat
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Onglet: Toutes les transactions -->
                        <div class="tab-pane fade" id="transactions" role="tabpanel" aria-labelledby="transactions-tab">
                            <div class="mb-3">
                                <div class="alert alert-warning d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>Attention:</strong> Comparaison avec les données du fournisseur FlexPay. 
                                        <a href="diagnostic_payments.php" class="alert-link">Vérifier les paiements manqués</a>
                                    </div>
                                    <a href="diagnostic_payments.php" class="btn btn-sm btn-warning">
                                        <i class="bi bi-search me-1"></i>Diagnostic Complet
                                    </a>
                                </div>
                            </div>
                            
                            <!-- Comparaison avec le fournisseur -->
                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <h6 class="mb-0">
                                                <i class="bi bi-graph-up me-2"></i>Comparaison avec les données FlexPay
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6 class="text-primary">ð Statistiques FlexPay (Fournisseur)</h6>
                                                    <table class="table table-sm">
                                                        <tr>
                                                            <td><strong>Total transactions:</strong></td>
                                                            <td><?php echo $providerStats['total_transactions']; ?></td>
                                                        </tr>
                                                        <tr class="table-success">
                                                            <td><strong>â Paiements réussis:</strong></td>
                                                            <td><?php echo $providerStats['successful_payments']; ?> (<?php echo $providerStats['success_rate']; ?>%)</td>
                                                        </tr>
                                                        <tr class="table-danger">
                                                            <td><strong>â Paiements échoués:</strong></td>
                                                            <td><?php echo $providerStats['failed_payments']; ?> (<?php echo 100 - $providerStats['success_rate']; ?>%)</td>
                                                        </tr>
                                                        <tr class="table-info">
                                                            <td><strong>ð° Total encaissé:</strong></td>
                                                            <td><strong>$<?php echo number_format($providerStats['total_revenue'], 2, '.', ','); ?></strong></td>
                                                        </tr>
                                                    </table>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6 class="text-success">ð¾ Statistiques Base de Données</h6>
                                                    <table class="table table-sm">
                                                        <tr>
                                                            <td><strong>Total transactions:</strong></td>
                                                            <td><?php echo $statsTransactions['total']; ?></td>
                                                        </tr>
                                                        <tr class="table-success">
                                                            <td><strong>â Paiements complétés:</strong></td>
                                                            <td><?php echo $statsTransactions['completed']; ?> 
                                                            (<?php echo $statsTransactions['total'] > 0 ? number_format(($statsTransactions['completed'] / $statsTransactions['total']) * 100, 1) : 0; ?>%)</td>
                                                        </tr>
                                                        <tr class="table-warning">
                                                            <td><strong>â³ En attente:</strong></td>
                                                            <td><?php echo $statsTransactions['pending']; ?></td>
                                                        </tr>
                                                        <tr class="table-danger">
                                                            <td><strong>â Échouées:</strong></td>
                                                            <td><?php echo $statsTransactions['failed']; ?></td>
                                                        </tr>
                                                        <tr class="table-info">
                                                            <td><strong>ð° Total généré:</strong></td>
                                                            <td><strong>$<?php echo number_format($statsTransactions['total_revenue'], 2, '.', ','); ?></strong></td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                            
                                            <?php 
                                            $difference = $providerStats['successful_payments'] - $statsTransactions['completed'];
                                            $revenueDifference = $providerStats['total_revenue'] - $statsTransactions['total_revenue'];
                                            ?>
                                            
                                            <?php if ($difference > 0 || $revenueDifference > 0): ?>
                                                <div class="alert alert-warning mt-3">
                                                    <h6><i class="bi bi-exclamation-triangle me-2"></i>Incohérence détectée</h6>
                                                    <p class="mb-1">
                                                        <strong>Paiements manquants:</strong> <?php echo $difference; ?> paiement(s) réussi(s) selon FlexPay mais non marqué(s) comme "completed" dans la base.
                                                    </p>
                                                    <p class="mb-1">
                                                        <strong>Revenu manquant estimé:</strong> $<?php echo number_format($revenueDifference, 2, '.', ','); ?>
                                                    </p>
                                                    <p class="mb-0">
                                                        <a href="diagnostic_payments.php" class="btn btn-sm btn-warning">
                                                            <i class="bi bi-search me-1"></i>Vérifier et corriger les paiements manqués
                                                        </a>
                                                    </p>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-success mt-3">
                                                    <i class="bi bi-check-circle me-2"></i>
                                                    Les statistiques correspondent entre FlexPay et la base de données.
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($flexpayAnalysis['missing_in_db'] > 0): ?>
                                                <div class="alert alert-info mt-2">
                                                    <i class="bi bi-info-circle me-2"></i>
                                                    <strong>Analyse FlexPay:</strong> <?php echo $flexpayAnalysis['missing_in_db']; ?> paiement(s) détecté(s) comme réussis dans les réponses FlexPay mais non marqués comme "completed".
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="card bg-success text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Utilisateurs ayant payé</h6>
                                                <h4 class="mb-0"><?php echo $statsTransactions['unique_users_paid']; ?></h4>
                                                <small>Utilisateurs uniques avec paiements complétés</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-primary text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Total généré</h6>
                                                <h4 class="mb-0">$<?php echo number_format($statsTransactions['total_revenue'], 2, '.', ','); ?></h4>
                                                <small>Revenu total (paiements complétés)</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card bg-info text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Complétées</h6>
                                                <h4 class="mb-0"><?php echo $statsTransactions['completed']; ?></h4>
                                                <small><?php echo $statsTransactions['total'] > 0 ? number_format(($statsTransactions['completed'] / $statsTransactions['total']) * 100, 1) : 0; ?>%</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card bg-warning text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">En attente</h6>
                                                <h4 class="mb-0"><?php echo $statsTransactions['pending']; ?></h4>
                                                <small><?php echo $statsTransactions['total'] > 0 ? number_format(($statsTransactions['pending'] / $statsTransactions['total']) * 100, 1) : 0; ?>%</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="card bg-danger text-white">
                                            <div class="card-body">
                                                <h6 class="mb-0">Échouées</h6>
                                                <h4 class="mb-0"><?php echo $statsTransactions['failed']; ?></h4>
                                                <small><?php echo $statsTransactions['total'] > 0 ? number_format(($statsTransactions['failed'] / $statsTransactions['total']) * 100, 1) : 0; ?>%</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="filterTransactions('all')">Toutes</button>
                                    <button type="button" class="btn btn-sm btn-outline-success" onclick="filterTransactions('completed')">Complétées</button>
                                    <button type="button" class="btn btn-sm btn-outline-warning" onclick="filterTransactions('pending')">En attente</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="filterTransactions('failed')">Échouées</button>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover table-sm" id="transactionsTable">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Date</th>
                                            <th>Utilisateur</th>
                                            <th>Article</th>
                                            <th>Montant</th>
                                            <th>Référence</th>
                                            <th>Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($allTransactions)): ?>
                                            <?php foreach ($allTransactions as $transaction): ?>
                                                <?php
                                                $statusClass = 'secondary';
                                                $statusText = 'Inconnu';
                                                if ($transaction['status'] === 'completed') {
                                                    $statusClass = 'success';
                                                    $statusText = 'Complété';
                                                } elseif ($transaction['status'] === 'pending') {
                                                    $statusClass = 'warning';
                                                    $statusText = 'En attente';
                                                } elseif (in_array($transaction['status'], ['failed', 'cancelled'])) {
                                                    $statusClass = 'danger';
                                                    $statusText = 'Échoué';
                                                }
                                                ?>
                                                <tr data-status="<?php echo $transaction['status']; ?>">
                                                    <td>
                                                        <small><?php echo date('d/m/Y H:i', strtotime($transaction['created_at'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php if ($transaction['user_name']): ?>
                                                            <strong><?php echo htmlspecialchars($transaction['user_name']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($transaction['user_email']); ?></small>
                                                        <?php else: ?>
                                                            <small class="text-muted">Utilisateur supprimé</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($transaction['article_title']): ?>
                                                            <small><?php echo htmlspecialchars(substr($transaction['article_title'], 0, 50)); ?><?php echo strlen($transaction['article_title']) > 50 ? '...' : ''; ?></small>
                                                        <?php else: ?>
                                                            <small class="text-muted">Article #<?php echo $transaction['article_id']; ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <strong class="text-success">$<?php echo number_format($transaction['amount'], 2, '.', ','); ?></strong>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted font-monospace"><?php echo htmlspecialchars(substr($transaction['order_number'], 0, 20)); ?><?php echo strlen($transaction['order_number']) > 20 ? '...' : ''; ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">
                                                    <i class="bi bi-receipt-cutoff fs-1 d-block mb-2"></i>
                                                    Aucune transaction trouvée
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Onglet: Conversion des auteurs -->
                        <div class="tab-pane fade" id="convert-authors" role="tabpanel" aria-labelledby="convert-authors-tab">
                            <div class="card border-info">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-people-fill me-2"></i>Convertir les auteurs en utilisateurs
                                    </h5>
                    </div>
                                <div class="card-body">
                                    <!-- Statistiques -->
                                    <div class="row mb-4">
                                        <div class="col-md-4">
                                            <div class="card border-primary">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">Total d'auteurs</h5>
                                                    <h2 class="text-primary"><?php echo $totalAuthors; ?></h2>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card border-warning">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">Déjà convertis</h5>
                                                    <h2 class="text-warning"><?php echo $convertedCount; ?></h2>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card border-info">
                                                <div class="card-body text-center">
                                                    <h5 class="card-title">À convertir</h5>
                                                    <h2 class="text-info"><?php echo max(0, $totalAuthors - $convertedCount); ?></h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($convertErrors)): ?>
                                        <div class="alert alert-danger">
                                            <ul class="mb-0">
                                                <?php foreach ($convertErrors as $error): ?>
                                                    <li><?php echo htmlspecialchars($error); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle"></i> 
                                        <strong>Attention :</strong> Cette action va traiter les auteurs par lots de 10 pour éviter les timeouts :
                                        <ul class="mb-0 mt-2">
                                            <li>Associer les auteurs qui ont déjà un compte utilisateur</li>
                                            <li>Créer un compte avec <strong>nom d'utilisateur</strong> et <strong>mot de passe</strong> pour chaque nouvel auteur</li>
                                            <li>Générer un email si l'auteur n'en a pas</li>
                                            <li>Afficher les identifiants dans le tableau de résultats</li>
                                            <li>Envoyer un e-mail d'information compte (identifiants ou rappel de compte existant)</li>
                                        </ul>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="convertSendEmail" checked>
                                            <label class="form-check-label" for="convertSendEmail">
                                                Envoyer un e-mail d'information à chaque auteur (identifiants ou compte existant)
                                            </label>
                                        </div>
                                        <label class="form-label small text-muted" for="convertCustomEmailMessage">Message optionnel dans l'e-mail</label>
                                        <textarea class="form-control form-control-sm" id="convertCustomEmailMessage" rows="2" placeholder="Ex. : Votre profil auteur est maintenant relié à l'espace membre Congo-Afrique."></textarea>
                                    </div>
                                    
                                    <div id="convertProgress" style="display: none;">
                                        <div class="alert alert-info">
                                            <div class="d-flex align-items-center">
                                                <div class="spinner-border spinner-border-sm me-3" role="status">
                                                    <span class="visually-hidden">Traitement...</span>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <strong>Traitement en cours...</strong>
                                                    <div class="progress mt-2" style="height: 25px;">
                                                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="convertProgressBar" role="progressbar" style="width: 0%">
                                                            <span id="convertProgressText">0%</span>
                                                        </div>
                                                    </div>
                                                    <small id="convertStatusText" class="text-muted">Préparation...</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div id="convertResultsSummary" style="display: none;" class="alert alert-success">
                                        <h5>Résultats de la conversion :</h5>
                                        <ul class="mb-0" id="convertSummaryList">
                                        </ul>
                                    </div>
                                    
                                    <button type="button" id="convertAuthorsBtn" class="btn btn-primary btn-lg" <?php echo (max(0, $totalAuthors - $convertedCount) === 0) ? 'disabled' : ''; ?>>
                                        <i class="bi bi-arrow-repeat me-2"></i>Convertir tous les auteurs (par lots de 10)
                                    </button>
                                    
                                    <!-- Résultats détaillés -->
                                    <div id="convertResultsTable" class="mt-4" style="display: none;">
                                        <h6>Résultats détaillés</h6>
                                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                            <table class="table table-sm table-hover" id="convertResultsTableBody">
                                                <thead class="table-light sticky-top">
                                                    <tr>
                                                        <th>Auteur</th>
                                                        <th>Nom d'utilisateur</th>
                                                        <th>Email</th>
                                                        <th>Mot de passe</th>
                                                        <th>E-mail envoyé</th>
                                                        <th>Statut</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="convertResultsTbody">
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <!-- Séparateur -->
                                    <hr class="my-5">
                                    
                                    <!-- Section de déconversion -->
                                    <div class="card border-danger">
                                        <div class="card-header bg-danger text-white">
                                            <h5 class="mb-0">
                                                <i class="bi bi-arrow-counterclockwise me-2"></i>Déconversion des auteurs
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="alert alert-danger">
                                                <i class="bi bi-exclamation-triangle"></i> 
                                                <strong>Attention :</strong> Cette action va annuler les conversions déjà effectuées :
                                                <ul class="mb-0 mt-2">
                                                    <li>Supprimer les associations entre auteurs et utilisateurs</li>
                                                    <li>Supprimer les comptes utilisateurs créés lors de la conversion</li>
                                                    <li><strong>Les utilisateurs suivants seront exclus :</strong> isramavu, josueluyeye, admin</li>
                                                    <li>Cette action est irréversible !</li>
                                                </ul>
                                            </div>
                                            
                                            <div id="revertProgress" style="display: none;">
                                                <div class="alert alert-info">
                                                    <div class="d-flex align-items-center">
                                                        <div class="spinner-border spinner-border-sm me-3" role="status">
                                                            <span class="visually-hidden">Traitement...</span>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <strong>Déconversion en cours...</strong>
                                                            <div class="progress mt-2" style="height: 25px;">
                                                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" id="revertProgressBar" role="progressbar" style="width: 0%">
                                                                    <span id="revertProgressText">0%</span>
                                                                </div>
                                                            </div>
                                                            <small id="revertStatusText" class="text-muted">Préparation...</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div id="revertResultsSummary" style="display: none;" class="alert alert-success">
                                                <h5>Résultats de la déconversion :</h5>
                                                <ul class="mb-0" id="revertSummaryList">
                                                </ul>
                                            </div>
                                            
                                            <button type="button" id="revertConversionBtn" class="btn btn-danger btn-lg">
                                                <i class="bi bi-arrow-counterclockwise me-2"></i>Déconvertir les auteurs convertis (par lots de 10)
                                            </button>
                                            
                                            <!-- Résultats détaillés de la déconversion -->
                                            <div id="revertResultsTable" class="mt-4" style="display: none;">
                                                <h6>Résultats détaillés</h6>
                                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                                    <table class="table table-sm table-hover">
                                                        <thead class="table-light sticky-top">
                                                            <tr>
                                                                <th>Utilisateur</th>
                                                                <th>Email</th>
                                                                <th>Username</th>
                                                                <th>Statut</th>
                                                                <th>Message</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="revertResultsTbody">
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Séparateur -->
                                    <hr class="my-5">
                                    
                                    <!-- Section de mise à jour des emails -->
                                    <div class="card border-success">
                                        <div class="card-header bg-success text-white">
                                            <h5 class="mb-0">
                                                <i class="bi bi-envelope-check me-2"></i>Mettre à jour les emails @congoafrique.cd
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <!-- Statistique -->
                                            <div class="row mb-4">
                                                <div class="col-md-12">
                                                    <div class="card border-warning">
                                                        <div class="card-body text-center">
                                                            <h5 class="card-title">Utilisateurs avec email @congoafrique.cd</h5>
                                                            <h2 class="text-warning"><?php echo $usersWithCongoafriqueEmail; ?></h2>
                                                            <small class="text-muted">Ces utilisateurs peuvent être mis à jour avec leurs vraies adresses email</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="alert alert-info">
                                                <i class="bi bi-info-circle"></i> 
                                                <strong>Information :</strong> Cette fonctionnalité permet de remplacer les emails @congoafrique.cd par les vraies adresses email des auteurs :
                                                <ul class="mb-0 mt-2">
                                                    <li>Recherche les utilisateurs avec des emails @congoafrique.cd</li>
                                                    <li>Vérifie si l'auteur a une vraie adresse email dans les articles</li>
                                                    <li>Met à jour l'email de l'utilisateur avec la vraie adresse</li>
                                                    <li>Met à jour aussi les emails dans article_submissions</li>
                                                    <li><strong>Les utilisateurs suivants seront exclus :</strong> isramavu, josueluyeye, admin</li>
                                                </ul>
                                            </div>
                                            
                                            <div id="updateEmailsProgress" style="display: none;">
                                                <div class="alert alert-info">
                                                    <div class="d-flex align-items-center">
                                                        <div class="spinner-border spinner-border-sm me-3" role="status">
                                                            <span class="visually-hidden">Traitement...</span>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <strong>Mise à jour en cours...</strong>
                                                            <div class="progress mt-2" style="height: 25px;">
                                                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" id="updateEmailsProgressBar" role="progressbar" style="width: 0%">
                                                                    <span id="updateEmailsProgressText">0%</span>
                                                                </div>
                                                            </div>
                                                            <small id="updateEmailsStatusText" class="text-muted">Préparation...</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div id="updateEmailsResultsSummary" style="display: none;" class="alert alert-success">
                                                <h5>Résultats de la mise à jour :</h5>
                                                <ul class="mb-0" id="updateEmailsSummaryList">
                                                </ul>
                                            </div>
                                            
                                            <button type="button" id="updateEmailsBtn" class="btn btn-success btn-lg">
                                                <i class="bi bi-envelope-check me-2"></i>Mettre à jour les emails (par lots de 10)
                                            </button>
                                            
                                            <!-- Résultats détaillés de la mise à jour -->
                                            <div id="updateEmailsResultsTable" class="mt-4" style="display: none;">
                                                <h6>Résultats détaillés</h6>
                                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                                    <table class="table table-sm table-hover">
                                                        <thead class="table-light sticky-top">
                                                            <tr>
                                                                <th>Utilisateur</th>
                                                                <th>Ancien email</th>
                                                                <th>Nouvel email</th>
                                                                <th>Statut</th>
                                                                <th>Message</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="updateEmailsResultsTbody">
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Onglet: Annuaire des auteurs — hub moderne + recherche + fiche modale -->
                        <div class="tab-pane fade" id="authors-directory" role="tabpanel" aria-labelledby="authors-directory-tab">
                            <div class="authors-hub rounded-4 overflow-hidden shadow-lg">
                                <div class="authors-hub-hero text-white px-4 py-4 position-relative">
                                    <div class="position-relative z-1">
                                        <p class="authors-hub-kicker mb-1 text-uppercase fw-bold small">Studio éditorial</p>
                                        <h3 class="fw-bold mb-2 d-flex align-items-center gap-2 flex-wrap">
                                            <i class="bi bi-stars"></i> Annuaire des auteurs
                                        </h3>
                                        <p class="mb-0 authors-hub-lead opacity-90">
                                            Trouvez un auteur en un clin d’œil — recherche sur le nom, l’email et les catégories. Cliquez une ligne ou une suggestion pour ouvrir la <strong>page fiche détaillée</strong>.
                                        </p>
                                    </div>
                                </div>
                                <div class="authors-hub-body p-4 bg-white">
                                    <?php if (empty($authorsDirectory)): ?>
                                        <div class="authors-hub-empty text-center py-5 rounded-4">
                                            <i class="bi bi-inboxes fs-1 d-block mb-3 text-info"></i>
                                            <h5 class="fw-bold text-dark">Aucun auteur pour l’instant</h5>
                                            <p class="text-muted mb-0">La table <code>article_submissions</code> est absente, vide ou la requête a échoué. Consultez les journaux serveur.</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="position-relative mb-4">
                                            <label for="authorsDirectoryHeroSearch" class="form-label fw-bold authors-hub-label mb-2">
                                                <i class="bi bi-lightning-charge-fill text-warning me-1"></i> Moteur de recherche
                                            </label>
                                            <div class="input-group input-group-lg authors-hub-search-wrap shadow-sm rounded-3 overflow-hidden">
                                                <span class="input-group-text border-0 authors-hub-search-icon"><i class="bi bi-search-heart fs-5"></i></span>
                                                <input type="search" class="form-control border-0 authors-hub-search-input" id="authorsDirectoryHeroSearch" autocomplete="off" placeholder="Tapez un nom, un email, une institution, une catégorie…" aria-describedby="authorsDirectorySearchHint">
                                                <button type="button" class="btn authors-hub-clear-btn border-0 px-3" id="authorsDirectorySearchClear" title="Effacer" style="display:none;">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                                                <small id="authorsDirectorySearchHint" class="text-muted">Le tableau se filtre en direct ; les suggestions et les lignes ouvrent la fiche sur une page dédiée.</small>
                                                <span class="badge authors-hub-count-badge rounded-pill px-3 py-2"><?php echo count($authorsDirectory); ?> auteur<?php echo count($authorsDirectory) > 1 ? 's' : ''; ?></span>
                                            </div>
                                            <div id="authorsDirectorySuggestions" class="authors-hub-suggestions list-group shadow-lg rounded-3 mt-2" style="display:none;" role="listbox"></div>
                                        </div>
                                        <div class="table-responsive rounded-3 border authors-hub-table-wrap">
                                            <table class="table table-hover align-middle mb-0 authors-hub-table" id="authorsDirectoryTable">
                                                <thead>
                                                    <tr>
                                                        <th class="ps-4">Auteur</th>
                                                        <th class="text-center">Soumissions</th>
                                                        <th>Statuts</th>
                                                        <th>Contact</th>
                                                        <th class="text-end pe-4">Fiche</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($authorsDirectory as $row): ?>
                                                        <?php
                                                        $fmt = static function ($v) {
                                                            if ($v === null || $v === '') {
                                                                return '—';
                                                            }
                                                            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
                                                        };
                                                        $num = static function ($v) {
                                                            return isset($v) && $v !== '' ? (int) $v : 0;
                                                        };
                                                        $name = (string) ($row['author_name'] ?? '');
                                                        $tname = trim($name);
                                                        if ($tname === '') {
                                                            $initial = '?';
                                                        } elseif (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
                                                            $initial = mb_strtoupper(mb_substr($tname, 0, 1, 'UTF-8'), 'UTF-8');
                                                        } else {
                                                            $initial = strtoupper(substr($tname, 0, 1));
                                                        }
                                                        $aff = [];
                                                        foreach (['institution', 'affiliation', 'organization', 'department'] as $ak) {
                                                            if (!empty($row[$ak])) {
                                                                $aff[] = $row[$ak];
                                                            }
                                                        }
                                                        $affStr = $aff ? implode(' · ', array_map('strval', $aff)) : '';
                                                        $email = (string) ($row['contact_email'] ?? '');
                                                        $total = $num($row['total_publications'] ?? 0);
                                                        $detailUrl = '/admin/author_detail.php?author=' . rawurlencode($tname);
                                                        ?>
                                                        <tr class="author-hub-row" tabindex="0" role="link" aria-label="Ouvrir la fiche de <?php echo $fmt($name); ?>" data-detail-url="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                                            <td class="ps-4">
                                                                <div class="d-flex align-items-center gap-3">
                                                                    <div class="authors-hub-avatar" aria-hidden="true"><?php echo $fmt($initial); ?></div>
                                                                    <div>
                                                                        <div class="fw-bold authors-hub-name"><?php echo $fmt($name); ?></div>
                                                                        <?php if ($affStr !== ''): ?>
                                                                            <small class="authors-hub-aff text-muted"><?php echo $fmt($affStr); ?></small>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td class="text-center">
                                                                <span class="authors-hub-total-pill"><?php echo $total; ?></span>
                                                            </td>
                                                            <td>
                                                                <div class="d-flex flex-wrap gap-1 authors-hub-badges">
                                                                    <span class="badge rounded-pill authors-hub-badge-pub"><?php echo $num($row['nb_published'] ?? 0); ?> publiées</span>
                                                                    <span class="badge rounded-pill authors-hub-badge-pen"><?php echo $num($row['nb_pending'] ?? 0); ?> attente</span>
                                                                    <span class="badge rounded-pill authors-hub-badge-acc"><?php echo $num($row['nb_accepted'] ?? 0); ?> acceptées</span>
                                                                    <span class="badge rounded-pill authors-hub-badge-rej"><?php echo $num($row['nb_rejected'] ?? 0); ?> rejetées</span>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <small class="authors-hub-email d-block"><?php echo $email !== '' ? $fmt($email) : '<span class="text-muted">—</span>'; ?></small>
                                                                <?php if (!empty($row['linked_user_id'])): ?>
                                                                    <span class="badge authors-hub-linked mt-1 rounded-pill">Membre #<?php echo $num($row['linked_user_id']); ?></span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td class="text-end pe-4">
                                                                <a href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-sm authors-hub-open-btn rounded-pill px-3">
                                                                    <i class="bi bi-box-arrow-up-right me-1"></i> Fiche
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php
                                        $authorsNavJson = [];
                                        foreach ($authorsDirectory as $navRow) {
                                            $nm = trim((string) ($navRow['author_name'] ?? ''));
                                            if ($nm === '') {
                                                continue;
                                            }
                                            $authorsNavJson[] = [
                                                'n' => $nm,
                                                'u' => '/admin/author_detail.php?author=' . rawurlencode($nm),
                                                'e' => (string) ($navRow['contact_email'] ?? ''),
                                                'c' => (string) ($navRow['categories_list'] ?? ''),
                                                'q' => strtolower($nm . ' ' . ($navRow['contact_email'] ?? '') . ' ' . ($navRow['categories_list'] ?? '') . ' ' . implode(' ', array_filter([
                                                    (string) ($navRow['institution'] ?? ''),
                                                    (string) ($navRow['affiliation'] ?? ''),
                                                    (string) ($navRow['department'] ?? ''),
                                                ]))),
                                            ];
                                        }
                                        ?>
                                        <script type="application/json" id="authors-directory-nav-json"><?php echo json_encode($authorsNavJson, JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?></script>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<!-- Modal : informer un auteur converti -->
<div class="modal fade" id="authorAccountInfoModal" tabindex="-1" aria-labelledby="authorAccountInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="authorAccountInfoModalLabel">
                    <i class="bi bi-envelope-paper me-2"></i>Informer l'auteur — compte membre
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border mb-3">
                    <strong id="authorAccountInfoRecipient">—</strong><br>
                    <small class="text-muted">
                        <span id="authorAccountInfoEmail">—</span>
                        · @<span id="authorAccountInfoUsername">—</span>
                    </small>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="authorAccountInfoWithPassword" checked>
                    <label class="form-check-label" for="authorAccountInfoWithPassword">
                        Générer un mot de passe et l'inclure dans l'e-mail
                    </label>
                </div>
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-8">
                        <label class="form-label small text-muted mb-1" for="authorAccountInfoPassword">Mot de passe (généré)</label>
                        <input type="text" class="form-control font-monospace" id="authorAccountInfoPassword" readonly placeholder="Cliquez sur « Générer le mot de passe »">
                    </div>
                    <div class="col-md-4">
                        <button type="button" class="btn btn-warning w-100" id="authorAccountInfoGeneratePwdBtn">
                            <i class="bi bi-key me-1"></i>Générer le mot de passe
                        </button>
                    </div>
                </div>
                <p class="text-muted small mb-2">Message prérempli (modifiable avant envoi) :</p>
                <textarea class="form-control" id="authorAccountInfoMessage" rows="12" style="font-size: 0.95rem; line-height: 1.5;"></textarea>
                <p class="text-muted small mt-2 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Connexion : <a href="<?php echo htmlspecialchars(authorConversionLoginUrl(), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars(authorConversionLoginUrl(), ENT_QUOTES, 'UTF-8'); ?></a>
                </p>
            </div>
            <div class="modal-footer flex-wrap">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-outline-primary" id="authorAccountInfoCopyBtn">
                    <i class="bi bi-clipboard me-1"></i>Copier le texte
                </button>
                <button type="button" class="btn btn-success" id="authorAccountInfoSendBtn">
                    <i class="bi bi-send me-1"></i>Envoyer par e-mail
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour afficher les détails d'un utilisateur -->
<div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userDetailsModalLabel">
                    <i class="bi bi-person-circle me-2"></i>Détails de l'utilisateur
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="userDetailsContent">
                <!-- Le contenu sera rempli dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour afficher les détails des achats d'un utilisateur -->
<div class="modal fade" id="userPurchasesModal" tabindex="-1" aria-labelledby="userPurchasesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userPurchasesModalLabel">
                    <i class="bi bi-cart-check me-2"></i>Détails des achats
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="userPurchasesContent">
                <!-- Le contenu sera rempli dynamiquement -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #6c757d;
}

.table th {
    font-weight: 600;
    font-size: 0.9rem;
}

.badge {
    font-size: 0.75rem;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.btn-group .btn {
    border-radius: 0.375rem;
    margin-right: 2px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

/* ——— Hub annuaire auteurs (couleurs vives, moderne) ——— */
.authors-hub {
    border: 1px solid rgba(99, 102, 241, 0.25);
    background: linear-gradient(145deg, #fafbff 0%, #fff 40%, #f8f4ff 100%);
}
.authors-hub-hero {
    background: linear-gradient(115deg, #6366f1 0%, #a855f7 45%, #ec4899 78%, #f97316 100%);
    background-size: 160% 160%;
    animation: authors-hub-shift 12s ease-in-out infinite alternate;
}
@keyframes authors-hub-shift {
    0% { background-position: 0% 40%; }
    100% { background-position: 100% 60%; }
}
.authors-hub-hero::after {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 20% 120%, rgba(255,255,255,0.35), transparent 45%),
                radial-gradient(circle at 90% -20%, rgba(255,255,255,0.2), transparent 40%);
    pointer-events: none;
}
.authors-hub-kicker { letter-spacing: 0.12em; opacity: 0.95; }
.authors-hub-lead { max-width: 52rem; line-height: 1.55; }
.authors-hub-label { color: #4338ca; }
.authors-hub-search-wrap {
    border: 2px solid rgba(99, 102, 241, 0.35);
    background: #fff;
}
.authors-hub-search-icon {
    background: linear-gradient(135deg, #eef2ff, #faf5ff) !important;
    color: #6366f1 !important;
}
.authors-hub-search-input {
    font-size: 1.05rem;
    box-shadow: none !important;
}
.authors-hub-search-input:focus {
    box-shadow: none !important;
}
.authors-hub-clear-btn {
    background: linear-gradient(135deg, #ffe4e6, #fff7ed);
    color: #be123c !important;
}
.authors-hub-count-badge {
    background: linear-gradient(90deg, #6366f1, #c026d3);
    color: #fff;
    font-weight: 600;
    border: none;
}
.authors-hub-suggestions {
    position: absolute;
    left: 0;
    right: 0;
    z-index: 1080;
    max-height: 320px;
    overflow-y: auto;
    border: 1px solid rgba(99, 102, 241, 0.2);
}
.authors-hub-suggestions .list-group-item {
    border-left: 4px solid transparent;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
}
.authors-hub-suggestions .list-group-item:hover,
.authors-hub-suggestions .list-group-item.active {
    background: linear-gradient(90deg, #eef2ff, #fdf4ff);
    border-left-color: #a855f7;
}
.authors-hub-empty {
    background: linear-gradient(180deg, #f0f9ff, #fdf4ff);
    border: 2px dashed rgba(99, 102, 241, 0.35);
}
.authors-hub-table-wrap {
    border-color: rgba(99, 102, 241, 0.2) !important;
}
.authors-hub-table thead th {
    background: linear-gradient(180deg, #312e81, #4c1d95);
    color: #fff;
    font-weight: 600;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    border: none;
    padding-top: 1rem;
    padding-bottom: 1rem;
}
.authors-hub-table tbody td {
    vertical-align: middle;
    border-color: rgba(99, 102, 241, 0.08);
}
.author-hub-row {
    cursor: pointer;
    transition: background 0.12s ease, transform 0.12s ease;
}
.author-hub-row:hover,
.author-hub-row:focus {
    background: linear-gradient(90deg, rgba(238, 242, 255, 0.9), rgba(253, 244, 255, 0.85)) !important;
    outline: none;
}
.author-hub-row:active {
    transform: scale(0.998);
}
.authors-hub-avatar {
    width: 44px;
    height: 44px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 1.1rem;
    color: #fff;
    background: linear-gradient(135deg, #6366f1, #ec4899);
    box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
    flex-shrink: 0;
}
.authors-hub-name { color: #1e1b4b; }
.authors-hub-aff { display: block; max-width: 280px; }
.authors-hub-total-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.5rem;
    padding: 0.35rem 0.65rem;
    border-radius: 999px;
    font-weight: 800;
    font-size: 1rem;
    color: #fff;
    background: linear-gradient(135deg, #0ea5e9, #6366f1);
    box-shadow: 0 4px 12px rgba(14, 165, 233, 0.35);
}
.authors-hub-badge-pub { background: #059669 !important; color: #fff !important; }
.authors-hub-badge-pen { background: #f59e0b !important; color: #1c1917 !important; }
.authors-hub-badge-acc { background: #2563eb !important; color: #fff !important; }
.authors-hub-badge-rej { background: #e11d48 !important; color: #fff !important; }
.authors-hub-email { color: #4338ca; font-weight: 500; word-break: break-word; }
.authors-hub-linked {
    background: linear-gradient(90deg, #7c3aed, #db2777) !important;
    color: #fff !important;
    font-weight: 600;
}
.authors-hub-open-btn {
    background: linear-gradient(135deg, #6366f1, #a855f7);
    color: #fff !important;
    border: none;
    font-weight: 600;
    box-shadow: 0 4px 14px rgba(168, 85, 247, 0.35);
}
.authors-hub-open-btn:hover {
    filter: brightness(1.08);
    color: #fff !important;
}
#authors-directory-tab.nav-link {
    color: #4c1d95;
    font-weight: 600;
}
#authors-directory-tab.nav-link.active {
    background: linear-gradient(90deg, rgba(99, 102, 241, 0.15), rgba(236, 72, 153, 0.12));
    color: #5b21b6 !important;
    border-bottom: 3px solid #a855f7;
}
.dataTables_wrapper .dataTables_paginate .paginate_button.current {
    background: linear-gradient(135deg, #6366f1, #a855f7) !important;
    border-color: transparent !important;
    color: #fff !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    try {
        const params = new URLSearchParams(window.location.search);
        if (params.get('authors_tab') === '1') {
            const tabTrigger = document.querySelector('#authors-directory-tab');
            if (tabTrigger && window.bootstrap && bootstrap.Tab) {
                bootstrap.Tab.getOrCreateInstance(tabTrigger).show();
            }
        }
    } catch (e) { /* ignore */ }
    // Gestion du type d'utilisateur dans le formulaire d'ajout
    const addUserModal = document.getElementById('addUserModal');
    const addUserButtons = document.querySelectorAll('[data-bs-target="#addUserModal"]');
    
    addUserButtons.forEach(button => {
        button.addEventListener('click', function() {
            const userType = this.getAttribute('data-user-type');
            const modalTitle = addUserModal.querySelector('.modal-title');
            const userTypeInput = addUserModal.querySelector('input[name="user_type"]');
            
            // Mettre à jour le titre de la modale
            modalTitle.textContent = userType === 'admin' ? 
                'Ajouter un administrateur' : 
                'Ajouter un utilisateur';
            
            // Mettre à jour le type d'utilisateur dans le formulaire
            userTypeInput.value = userType;
            
            // Mettre à jour le texte du bouton de soumission
            const submitButton = addUserModal.querySelector('button[type="submit"]');
            submitButton.textContent = userType === 'admin' ? 
                'Ajouter l\'administrateur' : 
                'Ajouter l\'utilisateur';
        });
    });

    // Initialiser DataTables pour le tableau des utilisateurs ayant payé si disponible
    if (typeof $.fn.DataTable !== 'undefined' && document.getElementById('purchasedUsersTable')) {
        $('#purchasedUsersTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json'
            },
            order: [[4, 'desc']], // Trier par montant total décroissant
            pageLength: 25
        });
    }
    
    // Initialiser DataTables pour le tableau des transactions si disponible
    if (typeof $.fn.DataTable !== 'undefined' && document.getElementById('transactionsTable')) {
        $('#transactionsTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json'
            },
            order: [[0, 'desc']], // Trier par date décroissante
            pageLength: 50,
            columnDefs: [
                { orderable: false, targets: [] }
            ]
        });
    }

    let authorsDirectoryTableApi = null;
    if (typeof $.fn.DataTable !== 'undefined' && document.getElementById('authorsDirectoryTable')) {
        authorsDirectoryTableApi = $('#authorsDirectoryTable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json'
            },
            order: [[1, 'desc']],
            pageLength: 15,
            lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, 'Tous']],
            dom: 'rtip',
            columnDefs: [
                { orderable: false, targets: [2, 4] }
            ]
        });
    }

    (function initAuthorsDirectoryHub() {
        const navJsonEl = document.getElementById('authors-directory-nav-json');
        const root = document.getElementById('authors-directory');
        const searchInput = document.getElementById('authorsDirectoryHeroSearch');
        const sug = document.getElementById('authorsDirectorySuggestions');
        const clearBtn = document.getElementById('authorsDirectorySearchClear');
        if (!root || !searchInput || !sug) {
            return;
        }

        function escHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        function goAuthorDetail(url) {
            if (url) {
                window.location.href = url;
            }
        }

        let navItems = [];
        if (navJsonEl) {
            try {
                navItems = JSON.parse(navJsonEl.textContent || '[]');
            } catch (e) {
                navItems = [];
            }
        }
        if (!Array.isArray(navItems)) {
            navItems = [];
        }

        let debounceT = null;
        searchInput.addEventListener('input', function () {
            const q = this.value.trim();
            if (clearBtn) {
                clearBtn.style.display = q ? 'block' : 'none';
            }
            clearTimeout(debounceT);
            debounceT = setTimeout(function () {
                if (authorsDirectoryTableApi) {
                    authorsDirectoryTableApi.search(q).draw();
                }
                if (q.length < 1) {
                    sug.style.display = 'none';
                    sug.innerHTML = '';
                    return;
                }
                const ql = q.toLowerCase();
                const hits = navItems.filter(function (item) {
                    return (item.q || '').indexOf(ql) !== -1;
                }).slice(0, 10);
                sug.innerHTML = '';
                if (!hits.length) {
                    sug.style.display = 'none';
                    return;
                }
                hits.forEach(function (item) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action py-3 authors-hub-suggestion-item';
                    btn.setAttribute('role', 'option');
                    const line2 = [item.e, item.c].filter(Boolean).join(' · ') || '—';
                    btn.innerHTML = '<div class="fw-bold text-dark">' + escHtml(item.n || 'Sans nom') + '</div>' +
                        '<div class="small text-muted text-truncate">' + escHtml(line2) + '</div>' +
                        '<div class="mt-2"><span class="badge rounded-pill" style="background:linear-gradient(135deg,#6366f1,#a855f7);color:#fff;">Ouvrir la fiche</span></div>';
                    btn.addEventListener('mousedown', function (e) {
                        e.preventDefault();
                        goAuthorDetail(item.u);
                    });
                    sug.appendChild(btn);
                });
                sug.style.display = 'block';
            }, 170);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                clearBtn.style.display = 'none';
                if (authorsDirectoryTableApi) {
                    authorsDirectoryTableApi.search('').draw();
                }
                sug.style.display = 'none';
                sug.innerHTML = '';
                searchInput.focus();
            });
        }

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                const first = sug.querySelector('.authors-hub-suggestion-item');
                if (first) {
                    e.preventDefault();
                    first.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, cancelable: true }));
                }
            }
            if (e.key === 'Escape') {
                sug.style.display = 'none';
            }
        });

        document.addEventListener('click', function (e) {
            if (!sug.contains(e.target) && e.target !== searchInput) {
                sug.style.display = 'none';
            }
        });

        root.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                return;
            }
            const tr = e.target.closest('tr.author-hub-row');
            if (tr) {
                goAuthorDetail(tr.getAttribute('data-detail-url'));
            }
        });

        root.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') {
                return;
            }
            const tr = e.target.closest('tr.author-hub-row');
            if (!tr || e.target.closest('a')) {
                return;
            }
            e.preventDefault();
            goAuthorDetail(tr.getAttribute('data-detail-url'));
        });
    })();
    
    // Fonction pour filtrer les transactions
    window.filterTransactions = function(status) {
        const table = document.getElementById('transactionsTable');
        if (!table) return;
        
        const rows = table.querySelectorAll('tbody tr');
        const statusMap = {
            'completed': 'Complété',
            'pending': 'En attente',
            'failed': 'Échoué'
        };
        
        rows.forEach(row => {
            if (status === 'all') {
                row.style.display = '';
            } else {
                const statusText = row.querySelector('td:last-child .badge')?.textContent.trim();
                const expectedStatus = statusMap[status];
                if (statusText === expectedStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
        
        // Mettre à jour les boutons actifs
        document.querySelectorAll('[onclick^="filterTransactions"]').forEach(btn => {
            btn.classList.remove('active');
        });
        if (event && event.target) {
            event.target.classList.add('active');
        }
        
        // Si DataTables est disponible, utiliser son API
        if (typeof $.fn.DataTable !== 'undefined' && $.fn.DataTable.isDataTable('#transactionsTable')) {
            const dataTable = $('#transactionsTable').DataTable();
            if (status === 'all') {
                dataTable.column(5).search('').draw();
            } else {
                dataTable.column(5).search(statusMap[status] || '').draw();
            }
        }
    };
    
    // Fonctionnalité de recherche
    const searchInput = document.getElementById('searchUsers');
    const searchUsersBtn = document.getElementById('searchUsersBtn');
    const filterRole = document.getElementById('filterRole');
    const filterStatus = document.getElementById('filterStatus');
    const table = document.getElementById('usersTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    const searchUsersSuggestions = document.getElementById('searchUsersSuggestions');
    const usersPaginationInfo = document.getElementById('usersPaginationInfo');
    const usersPaginationControls = document.getElementById('usersPaginationControls');
    const usersPerPage = 10;
    let currentUsersPage = 1;
    let searchUsersTimeout = null;

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value || '';
        return div.innerHTML;
    }

    function hideUserSuggestions() {
        searchUsersSuggestions.style.display = 'none';
        searchUsersSuggestions.innerHTML = '';
    }

    function showUserSuggestions(users) {
        if (!Array.isArray(users) || users.length === 0) {
            searchUsersSuggestions.innerHTML = '<div class="list-group-item text-muted">Aucun utilisateur trouve</div>';
            searchUsersSuggestions.style.display = 'block';
            return;
        }

        const html = users.map((user) => {
            const displayName = user.display_name || user.username || '';
            const email = user.email || 'sans email';
            return `
                <button type="button" class="list-group-item list-group-item-action user-suggestion-item" data-name="${escapeHtml(displayName)}">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>${escapeHtml(displayName)}</strong>
                        <small class="text-muted">${escapeHtml(email)}</small>
                    </div>
                    <small class="text-muted">@${escapeHtml(user.username || '')}</small>
                </button>
            `;
        }).join('');

        searchUsersSuggestions.innerHTML = html;
        searchUsersSuggestions.style.display = 'block';

        searchUsersSuggestions.querySelectorAll('.user-suggestion-item').forEach((item) => {
            item.addEventListener('click', function() {
                searchInput.value = this.dataset.name || '';
                hideUserSuggestions();
                filterTable();
            });
        });
    }

    function getLocalSuggestions(query) {
        const needle = query.toLowerCase();
        const map = new Map();

        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const name = (row.dataset.userName || '').trim();
            const email = (row.dataset.userEmail || '').trim();
            const haystack = `${name} ${email}`.toLowerCase();

            if (!haystack.includes(needle)) continue;

            const key = `${name}|${email}`;
            if (!map.has(key)) {
                map.set(key, {
                    display_name: name || email,
                    username: name || '',
                    email: email || 'sans email'
                });
            }

            if (map.size >= 8) break;
        }

        return Array.from(map.values());
    }

    function getFilteredRows() {
        const searchTerm = searchInput.value.toLowerCase();
        const roleFilter = filterRole.value;
        const statusFilter = filterStatus.value;
        const filteredRows = [];

        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const nameCell = (row.dataset.userName || '').toLowerCase();
            const emailCell = (row.dataset.userEmail || '').toLowerCase();
            const roleCell = row.cells[2].textContent.toLowerCase();
            const statusCell = row.cells[2].textContent.toLowerCase();

            const matchesSearch = nameCell.includes(searchTerm) || emailCell.includes(searchTerm);
            const matchesRole = !roleFilter || roleCell.includes(roleFilter);
            const matchesStatus = !statusFilter || statusCell.includes(statusFilter);

            if (matchesSearch && matchesRole && matchesStatus) {
                filteredRows.push(row);
            }
        }

        return filteredRows;
    }

    function renderUsersPagination(totalRows, totalPages) {
        usersPaginationControls.innerHTML = '';

        const prevDisabled = currentUsersPage === 1 ? ' disabled' : '';
        usersPaginationControls.insertAdjacentHTML(
            'beforeend',
            `<li class="page-item${prevDisabled}"><button type="button" class="page-link" data-page="${currentUsersPage - 1}">Precedent</button></li>`
        );

        for (let page = 1; page <= totalPages; page++) {
            const activeClass = page === currentUsersPage ? ' active' : '';
            usersPaginationControls.insertAdjacentHTML(
                'beforeend',
                `<li class="page-item${activeClass}"><button type="button" class="page-link" data-page="${page}">${page}</button></li>`
            );
        }

        const nextDisabled = currentUsersPage === totalPages ? ' disabled' : '';
        usersPaginationControls.insertAdjacentHTML(
            'beforeend',
            `<li class="page-item${nextDisabled}"><button type="button" class="page-link" data-page="${currentUsersPage + 1}">Suivant</button></li>`
        );

        if (totalRows === 0) {
            usersPaginationControls.innerHTML = '';
        }
    }

    function updateUsersPagination(resetPage = false) {
        if (resetPage) {
            currentUsersPage = 1;
        }

        const filteredRows = getFilteredRows();
        const totalRows = filteredRows.length;
        const totalPages = Math.max(1, Math.ceil(totalRows / usersPerPage));

        if (currentUsersPage > totalPages) {
            currentUsersPage = totalPages;
        }

        for (let i = 0; i < rows.length; i++) {
            rows[i].style.display = 'none';
        }

        const startIndex = (currentUsersPage - 1) * usersPerPage;
        const endIndex = startIndex + usersPerPage;
        const paginatedRows = filteredRows.slice(startIndex, endIndex);
        paginatedRows.forEach(row => {
            row.style.display = '';
        });

        const from = totalRows === 0 ? 0 : startIndex + 1;
        const to = totalRows === 0 ? 0 : Math.min(endIndex, totalRows);
        usersPaginationInfo.textContent = `Affichage ${from}-${to} sur ${totalRows} utilisateur(s)`;

        renderUsersPagination(totalRows, totalPages);
    }

    function filterTable() {
        updateUsersPagination(true);
    }

    searchInput.addEventListener('input', filterTable);
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(searchUsersTimeout);

        if (query.length < 2) {
            hideUserSuggestions();
            return;
        }

        searchUsersTimeout = setTimeout(() => {
            const suggestions = getLocalSuggestions(query);
            showUserSuggestions(suggestions);
        }, 120);
    });
    searchUsersBtn.addEventListener('click', filterTable);
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            hideUserSuggestions();
            filterTable();
        }
    });
    filterRole.addEventListener('change', filterTable);
    filterStatus.addEventListener('change', filterTable);
    usersPaginationControls.addEventListener('click', function(e) {
        const pageButton = e.target.closest('button[data-page]');
        if (!pageButton) return;

        const targetPage = parseInt(pageButton.dataset.page, 10);
        const totalPages = Math.max(1, Math.ceil(getFilteredRows().length / usersPerPage));

        if (Number.isNaN(targetPage) || targetPage < 1 || targetPage > totalPages) {
            return;
        }

        currentUsersPage = targetPage;
        updateUsersPagination(false);
    });

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !searchUsersSuggestions.contains(e.target)) {
            hideUserSuggestions();
        }
    });

    updateUsersPagination(true);
});

// Fonction pour afficher les détails d'un utilisateur
function viewUserDetails(user) {
    const modal = new bootstrap.Modal(document.getElementById('userDetailsModal'));
    const content = document.getElementById('userDetailsContent');
    
    const userType = user.user_type === 'admin' ? 'Administrateur' : 'Utilisateur';
    const statusClass = user.status === 'active' ? 'success' : 'warning';
    const lastLogin = user.last_login ? new Date(user.last_login).toLocaleString('fr-FR') : 'Jamais connecté';
    const lastArticle = user.last_article_date ? new Date(user.last_article_date).toLocaleDateString('fr-FR') : 'Aucun article';
    const totalSpent = user.total_spent ? '$' + parseFloat(user.total_spent).toFixed(2) : '$0.00';
    const pendingPurchases = user.pending_purchases || 0;
    
    // Afficher le contenu de base
    content.innerHTML = `
        <div class="row">
            <div class="col-md-4">
                <div class="text-center mb-3">
                    <div class="avatar-circle mx-auto" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <h5 class="mt-2">${user.name}</h5>
                    <span class="badge bg-${user.user_type === 'admin' ? 'danger' : 'primary'}">${userType}</span>
                    <span class="badge bg-${statusClass} ms-1">${user.status}</span>
                </div>
            </div>
            <div class="col-md-8">
                <div class="row">
                    <div class="col-6">
                        <h6><i class="bi bi-envelope me-2"></i>Email</h6>
                        <p class="text-muted">${user.email}</p>
                    </div>
                    <div class="col-6">
                        <h6><i class="bi bi-calendar-event me-2"></i>Inscription</h6>
                        <p class="text-muted">${new Date(user.created_at).toLocaleDateString('fr-FR')}</p>
                    </div>
                    <div class="col-6">
                        <h6><i class="bi bi-clock me-2"></i>Dernière connexion</h6>
                        <p class="text-muted">${lastLogin}</p>
                    </div>
                    <div class="col-6">
                        <h6><i class="bi bi-file-text me-2"></i>Dernier article</h6>
                        <p class="text-muted">${lastArticle}</p>
                    </div>
                </div>
            </div>
        </div>
        
        <hr>
        
        <div class="row">
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h4 class="text-primary">${user.article_count}</h4>
                    <small class="text-muted">Articles soumis</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h4 class="text-success">${user.purchase_count}</h4>
                    <small class="text-muted">Achats</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h4 class="text-warning">${pendingPurchases}</h4>
                    <small class="text-muted">En attente</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <h4 class="text-info">${totalSpent}</h4>
                    <small class="text-muted">Total dépensé</small>
                </div>
            </div>
        </div>
        
        <div id="pendingArticlesSection"></div>
        
        <hr>
        
        <div class="row">
            <div class="col-md-6">
                <div class="text-center p-3 bg-light rounded">
                    <h4 class="text-info">${user.messages_sent}</h4>
                    <small class="text-muted">Messages envoyés</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="text-center p-3 bg-light rounded">
                    <h4 class="text-secondary">${user.messages_received}</h4>
                    <small class="text-muted">Messages reçus</small>
                </div>
            </div>
        </div>
    `;
    
    // Charger les détails des articles en attente si nécessaire
    if (pendingPurchases > 0) {
        loadPendingArticles(user.id, user.user_type);
    }
    
    modal.show();
}

// Fonction pour charger les articles en attente via AJAX
function loadPendingArticles(userId, userType) {
    const pendingSection = document.getElementById('pendingArticlesSection');
    
    // Afficher un indicateur de chargement
    pendingSection.innerHTML = `
        <hr>
        <div class="row">
            <div class="col-12">
                <h6><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Articles achetés en attente</h6>
                <div class="text-center">
                    <div class="spinner-border text-warning" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <p class="text-muted mt-2">Chargement des détails...</p>
                </div>
            </div>
        </div>
    `;
    
    // Faire la requête AJAX
    fetch(`?action=get_pending_articles&user_id=${userId}&user_type=${userType}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                pendingSection.innerHTML = `
                    <hr>
                    <div class="row">
                        <div class="col-12">
                            <h6><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Articles achetés en attente</h6>
                            <div class="alert alert-danger">
                                <p class="mb-0"><strong>Erreur :</strong> ${data.error}</p>
                                <small class="text-muted">
                                    Si cette erreur persiste, vérifiez que la table 'article_purchases' existe dans la base de données.
                                </small>
                            </div>
                        </div>
                    </div>
                `;
                return;
            }
            
            if (data.length === 0) {
                pendingSection.innerHTML = `
                    <hr>
                    <div class="row">
                        <div class="col-12">
                            <h6><i class="bi bi-check-circle me-2 text-success"></i>Articles achetés en attente</h6>
                            <div class="alert alert-success">
                                <p class="mb-0">Aucun article en attente pour cet utilisateur.</p>
                            </div>
                        </div>
                    </div>
                `;
                return;
            }
            
            // Afficher les articles en attente
            let articlesHtml = `
                <hr>
                <div class="row">
                    <div class="col-12">
                        <h6><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Articles achetés en attente (${data.length})</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-warning">
                                    <tr>
                                        <th>Article</th>
                                        <th>Auteur</th>
                                        <th>Montant</th>
                                        <th>Date d'achat</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;
            
            data.forEach(article => {
                const purchaseDate = new Date(article.purchase_date).toLocaleDateString('fr-FR');
                const amount = '$' + parseFloat(article.amount).toFixed(2);
                
                articlesHtml += `
                    <tr>
                        <td>
                            <strong>${article.title || 'Titre non disponible'}</strong>
                        </td>
                        <td>${article.author_name || 'Auteur non spécifié'}</td>
                        <td><span class="badge bg-success">${amount}</span></td>
                        <td>${purchaseDate}</td>
                        <td><span class="badge bg-warning text-dark">En attente</span></td>
                    </tr>
                `;
            });
            
            articlesHtml += `
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-warning mt-2">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Ces articles nécessitent une validation ou un traitement manuel.
                            </small>
                        </div>
                    </div>
                </div>
            `;
            
            pendingSection.innerHTML = articlesHtml;
        })
        .catch(error => {
            console.error('Erreur lors du chargement des articles en attente:', error);
            pendingSection.innerHTML = `
                <hr>
                <div class="row">
                    <div class="col-12">
                        <h6><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Articles achetés en attente</h6>
                        <div class="alert alert-danger">
                            <p class="mb-0">Erreur lors du chargement des données. Veuillez réessayer.</p>
                        </div>
                    </div>
                </div>
            `;
        });
}

// Fonction pour afficher les détails des achats d'un utilisateur
function viewUserPurchases(user) {
    const modal = new bootstrap.Modal(document.getElementById('userPurchasesModal'));
    const content = document.getElementById('userPurchasesContent');
    
    if (!user.purchases || user.purchases.length === 0) {
        content.innerHTML = `
            <div class="text-center py-4">
                <i class="bi bi-cart-x fs-1 text-muted d-block mb-3"></i>
                <p class="text-muted">Aucun achat trouvé pour cet utilisateur.</p>
            </div>
        `;
        modal.show();
        return;
    }
    
    let purchasesHtml = `
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="mb-0">Total généré</h6>
                        <h4 class="mb-0">$${parseFloat(user.total_amount).toFixed(2)}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6 class="mb-0">Nombre d'achats</h6>
                        <h4 class="mb-0">${user.purchase_count}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6 class="mb-0">Utilisateur</h6>
                        <h5 class="mb-0">${user.name}</h5>
                        <small>${user.email}</small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Date d'achat</th>
                        <th>Article</th>
                        <th>Auteur</th>
                        <th>Montant</th>
                        <th>Numéro de commande</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    user.purchases.forEach(purchase => {
        const purchaseDate = new Date(purchase.purchase_date).toLocaleString('fr-FR');
        const amount = '$' + parseFloat(purchase.amount).toFixed(2);
        const statusClass = purchase.purchase_status === 'completed' ? 'success' : 
                           purchase.purchase_status === 'pending' ? 'warning' : 'danger';
        const statusText = purchase.purchase_status === 'completed' ? 'Complété' : 
                          purchase.purchase_status === 'pending' ? 'En attente' : 'Échoué';
        
        purchasesHtml += `
            <tr>
                <td>
                    <i class="bi bi-calendar me-1"></i>
                    ${purchaseDate}
                </td>
                <td>
                    <strong>${purchase.article_title || 'Article non trouvé'}</strong>
                </td>
                <td>${purchase.article_author || 'N/A'}</td>
                <td>
                    <span class="badge bg-success">${amount}</span>
                </td>
                <td>
                    <small class="text-muted">${purchase.order_number || 'N/A'}</small>
                </td>
                <td>
                    <span class="badge bg-${statusClass}">${statusText}</span>
                </td>
            </tr>
        `;
    });
    
    purchasesHtml += `
                </tbody>
            </table>
        </div>
    `;
    
    content.innerHTML = purchasesHtml;
    modal.show();
}

const authorAccountInfoLoginUrl = <?php echo json_encode(authorConversionLoginUrl(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const authorAccountSignaturePlain = <?php echo json_encode(congoAfriqueEmailSignaturePlain(authorAccountEmailLegalNote()), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

const authorAccountInformIntroText = <?php echo json_encode(authorAccountInformIntroText(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function buildAuthorAccountInfoMessage(displayName, username, email, password) {
    const user = username || '';
    const pwd = (password || '').trim();
    const lines = [
        'Bonjour ' + displayName + ',',
        '',
        authorAccountInformIntroText,
        '',
        'Voici vos identifiants de connexion :',
        '• Nom d\'utilisateur : ' + (user || '(voir votre e-mail)'),
        '• Adresse e-mail : ' + email,
        '• Page de connexion : ' + authorAccountInfoLoginUrl
    ];
    if (pwd) {
        lines.push('• Mot de passe : ' + pwd);
    } else {
        lines.push('• Mot de passe : (sera créé et communiqué dans cet e-mail)');
    }
    lines.push(
        '',
        'Cordialement,',
        'L\'équipe Congo-Afrique'
    );
    if (authorAccountSignaturePlain) {
        lines.push(authorAccountSignaturePlain);
    }
    return lines.join('\n');
}

function refreshAuthorAccountInfoMessageFromForm() {
    const displayName = document.getElementById('authorAccountInfoRecipient')?.textContent || '';
    const email = document.getElementById('authorAccountInfoEmail')?.textContent || '';
    const username = document.getElementById('authorAccountInfoUsername')?.textContent || '';
    const password = document.getElementById('authorAccountInfoPassword')?.value || '';
    const ta = document.getElementById('authorAccountInfoMessage');
    if (ta) {
        ta.value = buildAuthorAccountInfoMessage(displayName, username === '—' ? '' : username, email, password);
    }
}

let authorAccountInfoModalInstance = null;
let authorAccountInfoCurrentUserId = 0;

function openAuthorAccountInfoModal(btn) {
    const userId = parseInt(btn.dataset.userId, 10) || 0;
    const displayName = btn.dataset.displayName || '';
    const username = btn.dataset.username || '';
    const email = btn.dataset.email || '';
    if (!userId || !email) {
        alert('Données utilisateur incomplètes.');
        return;
    }
    authorAccountInfoCurrentUserId = userId;
    document.getElementById('authorAccountInfoRecipient').textContent = displayName;
    document.getElementById('authorAccountInfoEmail').textContent = email;
    document.getElementById('authorAccountInfoUsername').textContent = username || '—';
    document.getElementById('authorAccountInfoPassword').value = '';
    const withPwd = document.getElementById('authorAccountInfoWithPassword');
    if (withPwd) withPwd.checked = true;
    document.getElementById('authorAccountInfoMessage').value = buildAuthorAccountInfoMessage(displayName, username, email, '');
    const el = document.getElementById('authorAccountInfoModal');
    if (!authorAccountInfoModalInstance) {
        authorAccountInfoModalInstance = new bootstrap.Modal(el);
    }
    authorAccountInfoModalInstance.show();
}

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-author-account-info');
    if (btn) {
        e.preventDefault();
        openAuthorAccountInfoModal(btn);
    }
});

document.getElementById('authorAccountInfoCopyBtn')?.addEventListener('click', function() {
    const ta = document.getElementById('authorAccountInfoMessage');
    if (!ta) return;
    ta.select();
    navigator.clipboard.writeText(ta.value).then(() => {
        alert('Message copié dans le presse-papiers.');
    }).catch(() => {
        document.execCommand('copy');
        alert('Message copié.');
    });
});

document.getElementById('authorAccountInfoGeneratePwdBtn')?.addEventListener('click', function() {
    if (!authorAccountInfoCurrentUserId) return;
    const btn = this;
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i>';
    const formData = new FormData();
    formData.append('action', 'generate_author_account_password');
    formData.append('user_id', authorAccountInfoCurrentUserId);
    fetch('manage_users.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (!data.success) {
                alert(data.message || 'Échec de la génération');
                return;
            }
            document.getElementById('authorAccountInfoPassword').value = data.password || '';
            if (data.plain_message) {
                document.getElementById('authorAccountInfoMessage').value = data.plain_message;
            } else {
                refreshAuthorAccountInfoMessageFromForm();
            }
            alert('Mot de passe généré et enregistré pour ce compte.\n\nMot de passe : ' + (data.password || ''));
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert('Erreur : ' + err.message);
        });
});

document.getElementById('authorAccountInfoWithPassword')?.addEventListener('change', refreshAuthorAccountInfoMessageFromForm);

document.getElementById('authorAccountInfoSendBtn')?.addEventListener('click', function() {
    if (!authorAccountInfoCurrentUserId) return;
    const message = document.getElementById('authorAccountInfoMessage')?.value || '';
    const email = document.getElementById('authorAccountInfoEmail')?.textContent || '';
    const withPassword = document.getElementById('authorAccountInfoWithPassword')?.checked;
    const password = document.getElementById('authorAccountInfoPassword')?.value || '';
    let confirmMsg = 'Envoyer ce message par e-mail à ' + email + ' ?';
    if (withPassword) {
        confirmMsg += '\n\nUn mot de passe sera inclus' + (password ? ' (celui affiché).' : ' (nouveau, généré automatiquement).');
    }
    if (!confirm(confirmMsg)) {
        return;
    }
    const sendBtn = this;
    const originalHtml = sendBtn.innerHTML;
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Envoi…';
    const formData = new FormData();
    formData.append('action', 'send_author_account_info');
    formData.append('user_id', authorAccountInfoCurrentUserId);
    formData.append('message', message);
    if (withPassword) {
        formData.append('with_password', '1');
        if (password) formData.append('password', password);
    }
    fetch('manage_users.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            sendBtn.disabled = false;
            sendBtn.innerHTML = originalHtml;
            let msg = data.message || (data.success ? 'E-mail envoyé.' : 'Échec de l\'envoi');
            if (data.success && data.password) {
                msg += '\n\nMot de passe envoyé : ' + data.password;
            }
            alert(msg);
            if (data.success && authorAccountInfoModalInstance) {
                authorAccountInfoModalInstance.hide();
            }
        })
        .catch(err => {
            sendBtn.disabled = false;
            sendBtn.innerHTML = originalHtml;
            alert('Erreur : ' + err.message);
        });
});

function resendAuthorCredentials(userId, btn) {
    const customMsg = document.getElementById('convertCustomEmailMessage')?.value || '';
    if (!confirm('Générer un nouveau mot de passe et envoyer les identifiants par e-mail à cet utilisateur ?')) {
        return;
    }
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i>';
    const formData = new FormData();
    formData.append('action', 'send_author_credentials');
    formData.append('user_id', userId);
    formData.append('custom_message', customMsg);
    fetch('manage_users.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (data.success) {
                let msg = data.message || 'E-mail envoyé.';
                if (data.password) {
                    msg += '\nMot de passe : ' + data.password;
                }
                alert(msg);
            } else {
                alert(data.message || 'Échec de l\'envoi');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert('Erreur : ' + err.message);
        });
}

// Fonction pour convertir les auteurs par lots
let convertOffset = 0;
let totalProcessed = 0;
let totalSuccess = 0;
let totalSkipped = 0;
let totalErrors = 0;
let allResults = [];

function convertAuthorsBatch() {
    const btn = document.getElementById('convertAuthorsBtn');
    const progressDiv = document.getElementById('convertProgress');
    const progressBar = document.getElementById('convertProgressBar');
    const progressText = document.getElementById('convertProgressText');
    const statusText = document.getElementById('convertStatusText');
    const resultsTable = document.getElementById('convertResultsTable');
    const resultsTbody = document.getElementById('convertResultsTbody');
    const summaryDiv = document.getElementById('convertResultsSummary');
    const summaryList = document.getElementById('convertSummaryList');
    
    if (!confirm('Êtes-vous sûr de vouloir convertir tous les auteurs en utilisateurs ? Cette action traitera 10 auteurs à la fois.')) {
        return;
    }
    
    // Réinitialiser les compteurs
    convertOffset = 0;
    totalProcessed = 0;
    totalSuccess = 0;
    totalSkipped = 0;
    totalErrors = 0;
    allResults = [];
    
    // Afficher la progression
    progressDiv.style.display = 'block';
    resultsTable.style.display = 'none';
    summaryDiv.style.display = 'none';
        btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Traitement en cours...';
    
    // Fonction récursive pour traiter les lots
    function processBatch() {
        const formData = new FormData();
        formData.append('action', 'convert_authors_batch');
        formData.append('offset', convertOffset);
        formData.append('send_email', document.getElementById('convertSendEmail').checked ? '1' : '0');
        formData.append('custom_email_message', document.getElementById('convertCustomEmailMessage').value || '');
        
        fetch('manage_users.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                totalProcessed += data.processed;
                totalSuccess += data.successCount;
                totalSkipped += data.skippedCount;
                totalErrors += data.errorCount;
                allResults = allResults.concat(data.results || []);
                
                // Mettre à jour la barre de progression
                const totalToConvert = <?php echo max(0, $totalAuthors - $convertedCount); ?>;
                const progress = totalToConvert > 0 ? Math.min(100, (totalProcessed / totalToConvert) * 100) : 100;
                progressBar.style.width = progress + '%';
                progressText.textContent = Math.round(progress) + '%';
                statusText.textContent = `${totalProcessed} auteur(s) traité(s) - ${data.message}`;
                
                // Ajouter les résultats au tableau
                if (data.results && data.results.length > 0) {
                    data.results.forEach(result => {
                        const row = document.createElement('tr');
                        const statusClass = result.status === 'success' ? 'table-success' : 
                                          (result.status === 'linked' ? 'table-info' : 
                                          (result.status === 'error' ? 'table-danger' : 'table-warning'));
                        row.className = statusClass;
                        
                        const statusBadge = result.status === 'success' ? '<span class="badge bg-success">Créé</span>' :
                                          (result.status === 'linked' ? '<span class="badge bg-info">Associé</span>' :
                                          '<span class="badge bg-danger">Erreur</span>');
                        
                        const duplicateInfo = result.method === 'name_similarity' ? 
                            '<br><small class="text-muted"><i class="bi bi-info-circle"></i> Détecté comme doublon</small>' : '';
                        const pwdCell = result.password
                            ? `<code class="user-select-all">${escapeHtml(result.password)}</code>`
                            : '<span class="text-muted">—</span>';
                        const emailSentBadge = result.email_sent
                            ? '<span class="badge bg-success">Oui</span>'
                            : '<span class="badge bg-secondary">Non</span>';
                        const resendBtn = result.user_id
                            ? `<button type="button" class="btn btn-sm btn-outline-primary" onclick="resendAuthorCredentials(${result.user_id}, this)" title="Nouveau mot de passe + e-mail"><i class="bi bi-envelope"></i></button>`
                            : '';
                        
                        row.innerHTML = `
                            <td><strong>${escapeHtml(result.author)}</strong><br><small class="text-muted">${escapeHtml(result.message)}</small>${duplicateInfo}</td>
                            <td><code>@${escapeHtml(result.username || '—')}</code></td>
                            <td>${escapeHtml(result.email)}</td>
                            <td>${pwdCell}</td>
                            <td>${emailSentBadge}</td>
                            <td>${statusBadge}</td>
                            <td>${resendBtn}</td>
                        `;
                        resultsTbody.appendChild(row);
                    });
                    resultsTable.style.display = 'block';
                }
                
                // Continuer si il y a encore des auteurs à traiter
                if (data.hasMore) {
                    convertOffset = data.nextOffset;
                    // Petite pause avant le prochain lot
                    setTimeout(processBatch, 500);
                } else {
                    // Terminé
                    progressBar.style.width = '100%';
                    progressText.textContent = '100%';
                    statusText.textContent = `Terminé ! ${totalProcessed} auteur(s) traité(s) au total.`;
                    
                    // Afficher le résumé
                    summaryList.innerHTML = `
                        <li><strong>Nouveaux comptes créés :</strong> ${totalSuccess}</li>
                        <li><strong>Associés à des comptes existants :</strong> ${totalSkipped}</li>
                        <li><strong>Erreurs :</strong> ${totalErrors}</li>
                    `;
                    summaryDiv.style.display = 'block';
                    
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-arrow-repeat me-2"></i>Convertir tous les auteurs (par lots de 10)';
                    
                    // Recharger la page après 3 secondes pour mettre à jour les statistiques
                    setTimeout(() => {
                        window.location.reload();
                    }, 3000);
                }
            } else {
                alert('Erreur lors de la conversion : ' + data.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-repeat me-2"></i>Convertir tous les auteurs (par lots de 10)';
                progressDiv.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur lors de la conversion : ' + error.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-repeat me-2"></i>Convertir tous les auteurs (par lots de 10)';
            progressDiv.style.display = 'none';
        });
    }
    
    // Démarrer le traitement
    processBatch();
}

// Fonction pour déconvertir les auteurs par lots
let revertOffset = 0;
let revertTotalProcessed = 0;
let revertTotalSuccess = 0;
let revertTotalSkipped = 0;
let revertTotalErrors = 0;
let revertAllResults = [];

function revertConversionBatch() {
    const btn = document.getElementById('revertConversionBtn');
    const progressDiv = document.getElementById('revertProgress');
    const progressBar = document.getElementById('revertProgressBar');
    const progressText = document.getElementById('revertProgressText');
    const statusText = document.getElementById('revertStatusText');
    const resultsTable = document.getElementById('revertResultsTable');
    const resultsTbody = document.getElementById('revertResultsTbody');
    const summaryDiv = document.getElementById('revertResultsSummary');
    const summaryList = document.getElementById('revertSummaryList');
    
    if (!confirm('⚠️ ATTENTION : Cette action va supprimer les comptes utilisateurs créés lors de la conversion et retirer toutes les associations.\n\nLes utilisateurs suivants seront EXCLUS : isramavu, josueluyeye, admin\n\nCette action est IRRÉVERSIBLE !\n\nÊtes-vous sûr de vouloir continuer ?')) {
        return;
    }
    
    // Réinitialiser les compteurs
    revertOffset = 0;
    revertTotalProcessed = 0;
    revertTotalSuccess = 0;
    revertTotalSkipped = 0;
    revertTotalErrors = 0;
    revertAllResults = [];
    
    // Afficher la progression
    progressDiv.style.display = 'block';
    resultsTable.style.display = 'none';
    summaryDiv.style.display = 'none';
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Déconversion en cours...';
    
    // Fonction récursive pour traiter les lots
    function processRevertBatch() {
    const formData = new FormData();
        formData.append('action', 'revert_conversion_batch');
        formData.append('offset', revertOffset);
    
    fetch('manage_users.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
                revertTotalProcessed += data.processed;
                revertTotalSuccess += data.successCount;
                revertTotalSkipped += data.skippedCount;
                revertTotalErrors += data.errorCount;
                
                // Mettre à jour la barre de progression
                const progress = Math.min(100, (revertTotalProcessed / Math.max(1, revertTotalProcessed + (data.hasMore ? 10 : 0))) * 100);
                progressBar.style.width = progress + '%';
                progressText.textContent = Math.round(progress) + '%';
                
                // Ajouter les résultats au tableau
                if (data.results && data.results.length > 0) {
                    resultsTable.style.display = 'block';
                    data.results.forEach(result => {
                        const row = resultsTbody.insertRow();
                        row.classList.add(
                            result.status === 'success' ? 'table-success' :
                            result.status === 'error' ? 'table-danger' : 'table-warning'
                        );
                        row.innerHTML = `
                            <td><strong>${escapeHtml(result.user)}</strong></td>
                            <td>${escapeHtml(result.email)}</td>
                            <td>${escapeHtml(result.username)}</td>
                            <td><span class="badge bg-${result.status === 'success' ? 'success' : 'danger'}">${result.status === 'success' ? 'Supprimé' : 'Erreur'}</span></td>
                            <td><small>${escapeHtml(result.message)}</small></td>
                        `;
                    });
                }
                
                statusText.textContent = `Traités: ${revertTotalProcessed} | Supprimés: ${revertTotalSuccess} | Erreurs: ${revertTotalErrors}`;
                
                if (data.hasMore) {
                    revertOffset = data.nextOffset;
                    setTimeout(processRevertBatch, 500); // Pause de 500ms entre les lots
                } else {
            progressBar.style.width = '100%';
                    progressText.textContent = '100%';
                    statusText.textContent = `Terminé ! ${revertTotalProcessed} utilisateur(s) traité(s) au total.`;
                    
                    // Afficher le résumé
                    summaryList.innerHTML = `
                        <li><strong>Utilisateurs supprimés :</strong> ${revertTotalSuccess}</li>
                        <li><strong>Erreurs :</strong> ${revertTotalErrors}</li>
                    `;
                    summaryDiv.style.display = 'block';
                    
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-2"></i>Déconvertir les auteurs convertis (par lots de 10)';
                    
                    // Recharger la page après 3 secondes pour mettre à jour les statistiques
                    setTimeout(() => {
                        window.location.reload();
                    }, 3000);
                }
            } else {
                alert('Erreur lors de la déconversion : ' + data.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-2"></i>Déconvertir les auteurs convertis (par lots de 10)';
                progressDiv.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur lors de la déconversion : ' + error.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-2"></i>Déconvertir les auteurs convertis (par lots de 10)';
            progressDiv.style.display = 'none';
        });
    }
    
    // Démarrer le traitement
    processRevertBatch();
}

// Fonction pour mettre à jour les emails @congoafrique.cd par lots
let updateEmailsOffset = 0;
let updateEmailsTotalProcessed = 0;
let updateEmailsTotalSuccess = 0;
let updateEmailsTotalSkipped = 0;
let updateEmailsTotalErrors = 0;
let updateEmailsAllResults = [];

function updateEmailsBatch() {
    const btn = document.getElementById('updateEmailsBtn');
    const progressDiv = document.getElementById('updateEmailsProgress');
    const progressBar = document.getElementById('updateEmailsProgressBar');
    const progressText = document.getElementById('updateEmailsProgressText');
    const statusText = document.getElementById('updateEmailsStatusText');
    const resultsTable = document.getElementById('updateEmailsResultsTable');
    const resultsTbody = document.getElementById('updateEmailsResultsTbody');
    const summaryDiv = document.getElementById('updateEmailsResultsSummary');
    const summaryList = document.getElementById('updateEmailsSummaryList');
    
    if (!confirm('Cette action va mettre à jour les emails @congoafrique.cd avec les vraies adresses email des auteurs.\n\nLes utilisateurs suivants seront EXCLUS : isramavu, josueluyeye, admin\n\nVoulez-vous continuer ?')) {
        return;
    }
    
    // Réinitialiser les compteurs
    updateEmailsOffset = 0;
    updateEmailsTotalProcessed = 0;
    updateEmailsTotalSuccess = 0;
    updateEmailsTotalSkipped = 0;
    updateEmailsTotalErrors = 0;
    updateEmailsAllResults = [];
    
    // Afficher la progression
    progressDiv.style.display = 'block';
    resultsTable.style.display = 'none';
    summaryDiv.style.display = 'none';
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Mise à jour en cours...';
    
    // Fonction récursive pour traiter les lots
    function processUpdateEmailsBatch() {
        const formData = new FormData();
        formData.append('action', 'update_emails_batch');
        formData.append('offset', updateEmailsOffset);
        
        fetch('manage_users.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateEmailsTotalProcessed += data.processed;
                updateEmailsTotalSuccess += data.successCount;
                updateEmailsTotalSkipped += data.skippedCount;
                updateEmailsTotalErrors += data.errorCount;
                
                // Mettre à jour la barre de progression
                const progress = Math.min(100, (updateEmailsTotalProcessed / Math.max(1, updateEmailsTotalProcessed + (data.hasMore ? 10 : 0))) * 100);
                progressBar.style.width = progress + '%';
                progressText.textContent = Math.round(progress) + '%';
                
                // Ajouter les résultats au tableau
                if (data.results && data.results.length > 0) {
                    resultsTable.style.display = 'block';
                    data.results.forEach(result => {
                        const row = resultsTbody.insertRow();
                        row.classList.add(
                            result.status === 'success' ? 'table-success' :
                            result.status === 'skipped' ? 'table-warning' :
                            result.status === 'error' ? 'table-danger' : ''
                        );
                        row.innerHTML = `
                            <td><strong>${escapeHtml(result.user)}</strong></td>
                            <td><small class="text-muted">${escapeHtml(result.old_email)}</small></td>
                            <td>${result.new_email ? escapeHtml(result.new_email) : '<span class="text-muted">-</span>'}</td>
                            <td><span class="badge bg-${result.status === 'success' ? 'success' : (result.status === 'skipped' ? 'warning' : 'danger')}">${result.status === 'success' ? 'Mis à jour' : (result.status === 'skipped' ? 'Ignoré' : 'Erreur')}</span></td>
                            <td><small>${escapeHtml(result.message)}</small></td>
                        `;
                });
                }
                
                statusText.textContent = `Traités: ${updateEmailsTotalProcessed} | Mis à jour: ${updateEmailsTotalSuccess} | Ignorés: ${updateEmailsTotalSkipped} | Erreurs: ${updateEmailsTotalErrors}`;
                
                if (data.hasMore) {
                    updateEmailsOffset = data.nextOffset;
                    setTimeout(processUpdateEmailsBatch, 500); // Pause de 500ms entre les lots
                } else {
                    progressBar.style.width = '100%';
                    progressText.textContent = '100%';
                    statusText.textContent = `Terminé ! ${updateEmailsTotalProcessed} utilisateur(s) traité(s) au total.`;
                    
                    // Afficher le résumé
                    summaryList.innerHTML = `
                        <li><strong>Emails mis à jour :</strong> ${updateEmailsTotalSuccess}</li>
                        <li><strong>Ignorés (pas d'email réel trouvé) :</strong> ${updateEmailsTotalSkipped}</li>
                        <li><strong>Erreurs :</strong> ${updateEmailsTotalErrors}</li>
                    `;
                    summaryDiv.style.display = 'block';
                    
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-envelope-check me-2"></i>Mettre à jour les emails (par lots de 10)';
            
                    // Recharger la page après 3 secondes pour mettre à jour les statistiques
            setTimeout(() => {
                window.location.reload();
            }, 3000);
                }
        } else {
                alert('Erreur lors de la mise à jour : ' + data.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-envelope-check me-2"></i>Mettre à jour les emails (par lots de 10)';
                progressDiv.style.display = 'none';
        }
    })
    .catch(error => {
        console.error('Error:', error);
            alert('Erreur lors de la mise à jour : ' + error.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-envelope-check me-2"></i>Mettre à jour les emails (par lots de 10)';
            progressDiv.style.display = 'none';
        });
    }
    
    // Démarrer le traitement
    processUpdateEmailsBatch();
}

// Fonction pour échapper le HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Attacher les événements aux boutons
document.addEventListener('DOMContentLoaded', function() {
    const convertBtn = document.getElementById('convertAuthorsBtn');
    if (convertBtn) {
        convertBtn.addEventListener('click', convertAuthorsBatch);
    }
    
    const revertBtn = document.getElementById('revertConversionBtn');
    if (revertBtn) {
        revertBtn.addEventListener('click', revertConversionBatch);
    }
    
    const updateEmailsBtn = document.getElementById('updateEmailsBtn');
    if (updateEmailsBtn) {
        updateEmailsBtn.addEventListener('click', updateEmailsBatch);
    }
});
</script> 
<script>
// Recherche JS autonome pour l'onglet "Tous les utilisateurs"
(function () {
    function initUsersLiveSearch() {
        const input = document.getElementById('searchUsers');
        const role = document.getElementById('filterRole');
        const status = document.getElementById('filterStatus');
        const table = document.getElementById('usersTable');
        const button = document.getElementById('searchUsersBtn');
        if (!input || !role || !status || !table) return;

        let suggestions = document.getElementById('searchUsersSuggestions');
        if (!suggestions) {
            suggestions = document.createElement('div');
            suggestions.id = 'searchUsersSuggestions';
            suggestions.className = 'list-group mt-1 shadow-sm';
            suggestions.style.display = 'none';
            suggestions.style.maxHeight = '260px';
            suggestions.style.overflowY = 'auto';
            input.parentElement.insertAdjacentElement('afterend', suggestions);
        }

        const body = table.tBodies[0];
        if (!body) return;
        const rows = Array.from(body.rows);

        function applyFilters() {
            const q = input.value.trim().toLowerCase();
            const r = role.value.toLowerCase();
            const s = status.value.toLowerCase();

            rows.forEach((row) => {
                const info = (row.cells[1]?.textContent || '').toLowerCase();
                const roleStatus = (row.cells[2]?.textContent || '').toLowerCase();
                const okQ = !q || info.includes(q);
                const okR = !r || roleStatus.includes(r);
                const okS = !s || roleStatus.includes(s);
                row.style.display = (okQ && okR && okS) ? '' : 'none';
            });
        }

        function renderSuggestions() {
            const q = input.value.trim().toLowerCase();
            if (q.length < 2) {
                suggestions.style.display = 'none';
                suggestions.innerHTML = '';
                return;
            }

            const found = [];
            for (const row of rows) {
                const info = row.cells[1]?.textContent || '';
                if (!info.toLowerCase().includes(q)) continue;

                const name = (row.dataset.userName || '').trim() || info.split('\n')[0].trim();
                const email = (row.dataset.userEmail || '').trim() || '';
                found.push({ name, email });
                if (found.length >= 8) break;
            }

            if (found.length === 0) {
                suggestions.innerHTML = '<div class="list-group-item text-muted">Aucun utilisateur trouve</div>';
                suggestions.style.display = 'block';
                return;
            }

            suggestions.innerHTML = found.map((u) => (
                '<button type="button" class="list-group-item list-group-item-action">' +
                '<div class="d-flex justify-content-between"><strong>' + (u.name || 'Utilisateur') + '</strong><small class="text-muted">' + (u.email || '') + '</small></div>' +
                '</button>'
            )).join('');
            suggestions.style.display = 'block';

            Array.from(suggestions.querySelectorAll('button')).forEach((btn, idx) => {
                btn.addEventListener('click', function () {
                    input.value = found[idx].name || found[idx].email || '';
                    suggestions.style.display = 'none';
                    applyFilters();
                });
            });
        }

        input.addEventListener('input', function () {
            applyFilters();
            renderSuggestions();
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                suggestions.style.display = 'none';
                applyFilters();
            }
        });

        if (button) {
            button.addEventListener('click', function () {
                suggestions.style.display = 'none';
                applyFilters();
            });
        }

        role.addEventListener('change', applyFilters);
        status.addEventListener('change', applyFilters);

        document.addEventListener('click', function (e) {
            if (!suggestions.contains(e.target) && e.target !== input) {
                suggestions.style.display = 'none';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initUsersLiveSearch);
    } else {
        initUsersLiveSearch();
    }
})();
</script>
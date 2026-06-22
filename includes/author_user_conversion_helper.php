<?php
/**
 * Conversion auteurs → utilisateurs (compte, identifiants, e-mails).
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/congo_afrique_email_signature.php';

if (!function_exists('normalizeName')) {
    function normalizeName($name)
    {
        $name = trim($name);
        $name = preg_replace('/\s+/', ' ', $name);
        $name = mb_strtolower($name, 'UTF-8');
        $name = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        if ($name === false) {
            $name = mb_strtolower(trim($name), 'UTF-8');
        }
        $name = preg_replace('/[^a-z0-9 ]/', '', $name);
        $words = array_filter(explode(' ', $name));
        sort($words);
        return trim(implode(' ', $words));
    }
}

if (!function_exists('calculateNameSimilarity')) {
    function calculateNameSimilarity($name1, $name2)
    {
        $normalized1 = normalizeName($name1);
        $normalized2 = normalizeName($name2);
        if ($normalized1 === $normalized2) {
            return 100;
        }
        similar_text($normalized1, $normalized2, $percent);
        return $percent;
    }
}

if (!function_exists('findExistingUser')) {
    function findExistingUser($pdo, $authorName, $authorEmail)
    {
        if (!empty($authorEmail)) {
            $stmt = $pdo->prepare('SELECT id, email, username, full_name FROM users WHERE email = ?');
            $stmt->execute([$authorEmail]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                return ['found' => true, 'user' => $user, 'method' => 'email_exact'];
            }
        }

        $stmt = $pdo->prepare('SELECT id, email, username, full_name FROM users WHERE full_name IS NOT NULL AND full_name != \'\'');
        $stmt->execute();
        $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $bestMatch = null;
        $bestSimilarity = 0;

        foreach ($allUsers as $user) {
            if (empty($user['full_name'])) {
                continue;
            }
            $similarity = calculateNameSimilarity($authorName, $user['full_name']);
            if ($similarity > 85 && $similarity > $bestSimilarity) {
                $bestSimilarity = $similarity;
                $bestMatch = $user;
            }
        }

        if ($bestMatch) {
            return [
                'found' => true,
                'user' => $bestMatch,
                'method' => 'name_similarity',
                'similarity' => $bestSimilarity,
            ];
        }

        return ['found' => false];
    }
}

if (!function_exists('generateEmailFromName')) {
    function generateEmailFromName($name)
    {
        $name = trim($name);
        $name = preg_replace('/\s+/', ' ', $name);
        $email = strtolower($name);
        $email = str_replace(' ', '.', $email);
        $email = preg_replace('/[^a-z0-9.]/', '', $email);
        return $email . '@congoafrique.cd';
    }
}

if (!function_exists('generateUniqueUsernameForAuthor')) {
    function generateUniqueUsernameForAuthor($pdo, $authorName)
    {
        $username = strtolower(preg_replace('/[^a-z0-9]/', '', str_replace(' ', '', $authorName)));
        if ($username === '') {
            $username = 'auteur_' . substr(md5($authorName), 0, 8);
        }
        $username = substr($username, 0, 30);
        $originalUsername = $username;
        $counter = 1;
        while (true) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->rowCount() === 0) {
                break;
            }
            $suffix = (string) $counter;
            $maxLength = 30 - strlen($suffix);
            $username = substr($originalUsername, 0, max(1, $maxLength)) . $suffix;
            $counter++;
            if ($counter > 10000) {
                $username = 'auteur_' . time() . '_' . random_int(1000, 9999);
                break;
            }
        }
        return $username;
    }
}

if (!function_exists('authorConversionLoginUrl')) {
    function authorConversionLoginUrl()
    {
        $url = getenv('APP_URL') ?: 'https://congoafrique.cd';
        return rtrim($url, '/') . '/membre/connexion';
    }
}

if (!function_exists('authorAccountInformIntroText')) {
    /** Texte d'introduction commun (popup admin + e-mails HTML). */
    function authorAccountInformIntroText()
    {
        return 'Nous avons le plaisir de vous informer que vous êtes désormais utilisateur(trice) de Congo-Afrique, '
            . 'en votre qualité d\'auteur ou d\'auteure d\'un ou de plusieurs articles publiés dans notre revue. '
            . 'Sentez-vous à l\'aise de vous connecter avec les identifiants ci-dessous pour accéder à votre espace membre, '
            . 'consulter vos contributions et recevoir nos communications.';
    }
}

if (!function_exists('buildAuthorAccountEmailHtml')) {
    /**
     * @param bool $isNewAccount true = compte créé avec mot de passe ; false = compte existant
     */
    function buildAuthorAccountEmailHtml($authorName, $username, $email, $password = '', $isNewAccount = true, $customMessage = '')
    {
        $loginUrl = authorConversionLoginUrl();
        $safeName = htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8');
        $safeUser = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $safePass = htmlspecialchars($password, ENT_QUOTES, 'UTF-8');
        $extra = $customMessage !== '' ? '<p>' . nl2br(htmlspecialchars($customMessage, ENT_QUOTES, 'UTF-8')) . '</p>' : '';

        if ($isNewAccount && $password !== '') {
            $credentials = "
                <div class='credentials'>
                    <h3>Vos identifiants de connexion</h3>
                    <p><strong>Nom d'utilisateur :</strong> {$safeUser}</p>
                    <p><strong>Email :</strong> {$safeEmail}</p>
                    <p><strong>Mot de passe :</strong> {$safePass}</p>
                </div>";
            $intro = '<p>' . authorAccountInformIntroText() . '</p>';
        } else {
            $credentials = "
                <div class='credentials'>
                    <h3>Vos identifiants de connexion</h3>
                    <p><strong>Nom d'utilisateur :</strong> {$safeUser}</p>
                    <p><strong>Email :</strong> {$safeEmail}</p>
                    <p>Utilisez votre mot de passe habituel. Si vous l'avez oublié, la réinitialisation est disponible sur la page de connexion.</p>
                </div>";
            $intro = '<p>' . authorAccountInformIntroText() . '</p>';
        }

        return "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'>
            <style>
                body{font-family:Arial,sans-serif;line-height:1.6;color:#333}
                .container{max-width:600px;margin:0 auto;padding:20px}
                .header{background:#009d3d;color:#fff;padding:20px;text-align:center}
                .content{background:#f9f9f9;padding:20px}
                .credentials{background:#fff;border:2px solid #009d3d;padding:15px;margin:20px 0}
                .footer{text-align:center;padding:20px;color:#666;font-size:12px}
                .btn{display:inline-block;background:#009d3d;color:#fff!important;padding:10px 20px;text-decoration:none;border-radius:5px}
            </style></head><body><div class='container'>
            <div class='header'><h1>Congo-Afrique</h1></div>
            <div class='content'>
            <h2>Bonjour {$safeName},</h2>
            {$intro}{$extra}{$credentials}
            <p><a class='btn' href='" . htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') . "'>Accéder à mon espace</a></p>
            </div>
            " . congoAfriqueEmailSignatureHtml(authorAccountEmailLegalNote()) . '
            </div></body></html>';
    }
}

if (!function_exists('buildAuthorAccountInfoPlainMessage')) {
    /**
     * Message prérempli pour informer un auteur converti (popup admin).
     *
     * @param array<string, mixed> $user
     */
    function buildAuthorAccountInfoPlainMessage(array $user, $password = null)
    {
        $displayName = userAccountDisplayName($user);
        $username = trim((string) ($user['username'] ?? ''));
        $email = trim((string) ($user['email'] ?? ''));
        $loginUrl = authorConversionLoginUrl();
        $password = $password !== null ? trim((string) $password) : '';

        $lines = [
            'Bonjour ' . $displayName . ',',
            '',
            authorAccountInformIntroText(),
            '',
            'Voici vos identifiants de connexion :',
            '• Nom d\'utilisateur : ' . ($username !== '' ? $username : '(voir votre e-mail)'),
            '• Adresse e-mail : ' . $email,
            '• Page de connexion : ' . $loginUrl,
        ];

        if ($password !== '') {
            $lines[] = '• Mot de passe : ' . $password;
        } else {
            $lines[] = '• Mot de passe : (sera créé et communiqué dans cet e-mail)';
        }

        $lines[] = '';
        $lines[] = 'Cordialement,';
        $lines[] = 'L\'équipe Congo-Afrique';
        $lines[] = congoAfriqueEmailSignaturePlain(authorAccountEmailLegalNote());

        return implode("\n", $lines);
    }
}

if (!function_exists('setUserPasswordPlain')) {
    function setUserPasswordPlain($pdo, $userId, $plainPassword)
    {
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($plainPassword, PASSWORD_DEFAULT), $userId]);
    }
}

if (!function_exists('generateAuthorAccountPasswordForUser')) {
    /**
     * Génère un mot de passe, l'enregistre et retourne le message prérempli complet.
     */
    function generateAuthorAccountPasswordForUser($pdo, $userId)
    {
        if (!userIsConvertedAuthor($pdo, $userId)) {
            return ['success' => false, 'message' => 'Cet utilisateur n\'est pas identifié comme auteur converti.'];
        }

        $stmt = $pdo->prepare('SELECT id, username, email, full_name, name FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return ['success' => false, 'message' => 'Utilisateur introuvable'];
        }

        $password = generateRandomPassword();
        setUserPasswordPlain($pdo, $userId, $password);

        return [
            'success' => true,
            'message' => 'Mot de passe généré et enregistré.',
            'password' => $password,
            'plain_message' => buildAuthorAccountInfoPlainMessage($user, $password),
            'username' => $user['username'],
            'email' => $user['email'],
        ];
    }
}

if (!function_exists('buildAuthorAccountInfoEmailHtml')) {
    function buildAuthorAccountInfoEmailHtml($displayName, $plainMessage)
    {
        $loginUrl = authorConversionLoginUrl();
        $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $body = nl2br(htmlspecialchars($plainMessage, ENT_QUOTES, 'UTF-8'));

        return "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'>
            <style>
                body{font-family:Arial,sans-serif;line-height:1.6;color:#333}
                .container{max-width:600px;margin:0 auto;padding:20px}
                .header{background:#009d3d;color:#fff;padding:20px;text-align:center}
                .content{background:#f9f9f9;padding:20px}
                .footer{text-align:center;padding:20px;color:#666;font-size:12px}
                .btn{display:inline-block;background:#009d3d;color:#fff!important;padding:10px 20px;text-decoration:none;border-radius:5px;margin-top:16px}
            </style></head><body><div class='container'>
            <div class='header'><h1>Congo-Afrique</h1></div>
            <div class='content'>
            <p style='white-space:pre-line'>{$body}</p>
            <p><a class='btn' href='" . htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') . "'>Accéder à mon espace membre</a></p>
            </div>
            " . congoAfriqueEmailSignatureHtml(authorAccountEmailLegalNote()) . '
            </div></body></html>';
    }
}

if (!function_exists('sendAuthorAccountInfoToUser')) {
    /**
     * Envoie le message informatif. Si $withPassword, génère (ou applique) un mot de passe et l'inclut.
     *
     * @param string $passwordIfSet Mot de passe déjà généré côté admin (optionnel)
     */
    function sendAuthorAccountInfoToUser($pdo, $userId, $plainMessage = '', $withPassword = false, $passwordIfSet = '')
    {
        if (!userIsConvertedAuthor($pdo, $userId)) {
            return [
                'success' => false,
                'message' => 'Cet utilisateur n\'est pas identifié comme auteur converti (aucune trace auteur en base).',
            ];
        }

        $stmt = $pdo->prepare('SELECT id, username, email, full_name, name FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return ['success' => false, 'message' => 'Utilisateur introuvable'];
        }
        if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Adresse e-mail invalide'];
        }

        $displayName = userAccountDisplayName($user);
        $passwordPlain = trim((string) $passwordIfSet);

        if ($withPassword) {
            if ($passwordPlain === '') {
                $passwordPlain = generateRandomPassword();
            }
            setUserPasswordPlain($pdo, $userId, $passwordPlain);
            if ($plainMessage === '' || stripos($plainMessage, 'Mot de passe :') === false) {
                $plainMessage = buildAuthorAccountInfoPlainMessage($user, $passwordPlain);
            }
        } elseif ($plainMessage === '') {
            $plainMessage = buildAuthorAccountInfoPlainMessage($user);
        }

        if ($withPassword && $passwordPlain !== '') {
            $html = buildAuthorAccountEmailHtml(
                $displayName,
                $user['username'],
                $user['email'],
                $passwordPlain,
                true,
                ''
            );
            $subject = 'Congo-Afrique — Vos identifiants de connexion';
        } else {
            $html = buildAuthorAccountInfoEmailHtml($displayName, $plainMessage);
            $subject = 'Congo-Afrique — Votre compte membre auteur';
        }

        $sent = sendAuthorAccountEmail($user['email'], $subject, $html);

        $msg = $sent
            ? 'Message envoyé à ' . $user['email']
            : 'Échec de l\'envoi (vérifiez la configuration SMTP)';
        if ($sent && $withPassword && $passwordPlain !== '') {
            $msg .= ' (mot de passe inclus)';
        }

        return [
            'success' => $sent,
            'message' => $msg,
            'email' => $user['email'],
            'display_name' => $displayName,
            'password' => $withPassword ? $passwordPlain : null,
        ];
    }
}

if (!function_exists('sendAuthorAccountEmail')) {
    function sendAuthorAccountEmail($recipientEmail, $subject, $htmlBody)
    {
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        try {
            require_once __DIR__ . '/email_notifications.php';
            $notifications = EmailNotifications::getInstance();
            return (bool) $notifications->sendAutoReply($recipientEmail, $subject, $htmlBody);
        } catch (Exception $e) {
            error_log('Erreur envoi email compte auteur à ' . $recipientEmail . ' : ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('userAccountDisplayName')) {
    /**
     * Nom lisible pour l'admin / newsletter (full_name > name > username > email).
     *
     * @param array<string, mixed> $user
     */
    function userAccountDisplayName(array $user)
    {
        if (($user['user_type'] ?? '') === 'admin') {
            $adminName = trim((string) ($user['name'] ?? $user['username'] ?? ''));
            if ($adminName !== '') {
                return $adminName;
            }
        }

        $fullName = trim((string) ($user['full_name'] ?? ''));
        if ($fullName !== '') {
            return $fullName;
        }
        $name = trim((string) ($user['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }
        $username = trim((string) ($user['username'] ?? ''));
        if ($username !== '') {
            return $username;
        }
        $email = trim((string) ($user['email'] ?? ''));
        if ($email !== '' && strpos($email, '@') !== false) {
            return strstr($email, '@', true) ?: $email;
        }

        return 'Utilisateur #' . (int) ($user['id'] ?? 0);
    }
}

if (!function_exists('articleSubmissionEmailColumns')) {
    /** @return array{author_email: bool, email: bool} */
    function articleSubmissionEmailColumns($pdo)
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = ['author_email' => false, 'email' => false];
        try {
            $cache['author_email'] = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'")->rowCount() > 0;
            $cache['email'] = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'email'")->rowCount() > 0;
        } catch (Throwable $e) {
            // ignore
        }
        return $cache;
    }
}

if (!function_exists('getConvertedAuthorUserIdMap')) {
    /**
     * IDs des comptes users issus de la conversion auteur → membre.
     * Critères (traces en base) : e-mail auteur, nom = author_name, ou articles liés par user_id.
     *
     * @return array<int, true>
     */
    function getConvertedAuthorUserIdMap($pdo)
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }

        $map = [];
        $cols = articleSubmissionEmailColumns($pdo);
        $excludeAccount = "u.username NOT IN ('system_admin', 'admin')";

        $emailMatch = [];
        if ($cols['author_email']) {
            $emailMatch[] = "(s.author_email IS NOT NULL AND TRIM(s.author_email) != '' AND LOWER(TRIM(u.email)) = LOWER(TRIM(s.author_email)))";
        }
        if ($cols['email']) {
            $emailMatch[] = "(s.email IS NOT NULL AND TRIM(s.email) != '' AND LOWER(TRIM(u.email)) = LOWER(TRIM(s.email)))";
        }
        if ($emailMatch !== []) {
            $sql = 'SELECT DISTINCT u.id FROM users u
                INNER JOIN article_submissions s ON (' . implode(' OR ', $emailMatch) . ")
                WHERE s.author_name IS NOT NULL AND TRIM(s.author_name) != ''
                AND {$excludeAccount}";
            foreach ($pdo->query($sql) as $row) {
                $map[(int) $row['id']] = true;
            }
        }

        $nameQueries = [
            'SELECT DISTINCT u.id FROM users u
                INNER JOIN article_submissions s ON TRIM(u.full_name) = TRIM(s.author_name)
                WHERE u.full_name IS NOT NULL AND TRIM(u.full_name) != \'\'
                AND s.author_name IS NOT NULL AND TRIM(s.author_name) != \'\'
                AND ' . $excludeAccount,
            'SELECT DISTINCT u.id FROM users u
                INNER JOIN article_submissions s ON TRIM(u.name) = TRIM(s.author_name)
                WHERE u.name IS NOT NULL AND TRIM(u.name) != \'\'
                AND s.author_name IS NOT NULL AND TRIM(s.author_name) != \'\'
                AND ' . $excludeAccount,
        ];

        foreach ($nameQueries as $sql) {
            try {
                foreach ($pdo->query($sql) as $row) {
                    $map[(int) $row['id']] = true;
                }
            } catch (Throwable $e) {
                // colonne name absente sur certaines installs
            }
        }

        $linkedMatch = [];
        if ($cols['author_email']) {
            $linkedMatch[] = "(s.author_email IS NOT NULL AND TRIM(s.author_email) != '' AND LOWER(TRIM(u.email)) = LOWER(TRIM(s.author_email)))";
        }
        if ($cols['email']) {
            $linkedMatch[] = "(s.email IS NOT NULL AND TRIM(s.email) != '' AND LOWER(TRIM(u.email)) = LOWER(TRIM(s.email)))";
        }
        $linkedMatch[] = '(u.full_name IS NOT NULL AND TRIM(u.full_name) != \'\' AND TRIM(u.full_name) = TRIM(s.author_name))';
        $linkedMatch[] = '(u.name IS NOT NULL AND TRIM(u.name) != \'\' AND TRIM(u.name) = TRIM(s.author_name))';

        $sqlLinked = 'SELECT DISTINCT u.id FROM users u
            INNER JOIN article_submissions s ON s.user_id = u.id
            WHERE (' . implode(' OR ', $linkedMatch) . ")
            AND s.author_name IS NOT NULL AND TRIM(s.author_name) != ''
            AND {$excludeAccount}";
        try {
            foreach ($pdo->query($sqlLinked) as $row) {
                $map[(int) $row['id']] = true;
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $map;
    }
}

if (!function_exists('userIsConvertedAuthor')) {
    function userIsConvertedAuthor($pdo, $userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return false;
        }
        $map = getConvertedAuthorUserIdMap($pdo);

        return isset($map[$userId]);
    }
}

if (!function_exists('getSystemAdminUserId')) {
    function getSystemAdminUserId($pdo)
    {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'system_admin' LIMIT 1");
        $stmt->execute();
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }
}

if (!function_exists('resolveUserIdForArticleAuthor')) {
    /**
     * Trouve le compte membre correspondant à un auteur (email prioritaire).
     */
    function resolveUserIdForArticleAuthor($pdo, $authorName, $authorEmail = null)
    {
        $authorEmail = trim((string) $authorEmail);
        if ($authorEmail !== '' && filter_var($authorEmail, FILTER_VALIDATE_EMAIL)) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(TRIM(email)) = LOWER(?) LIMIT 1');
            $stmt->execute([$authorEmail]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int) $id;
            }
        }

        $authorName = trim((string) $authorName);
        if ($authorName === '') {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE full_name IS NOT NULL AND TRIM(full_name) != '' AND LOWER(TRIM(full_name)) = LOWER(?) LIMIT 2"
        );
        $stmt->execute([$authorName]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($rows) === 1) {
            return (int) $rows[0];
        }

        return null;
    }
}

if (!function_exists('repairArticlesLinkedToSystemAdmin')) {
    /**
     * Réattribue les articles rattachés au compte technique system_admin.
     *
     * @return array{total:int,fixed_by_email:int,set_null:int,still_on_system_admin:int,sample_unmatched:array}
     */
    function repairArticlesLinkedToSystemAdmin($pdo, $dryRun = true)
    {
        $systemId = getSystemAdminUserId($pdo);
        if ($systemId === null) {
            return ['error' => 'Compte system_admin introuvable'];
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM article_submissions WHERE user_id = ?');
        $countStmt->execute([$systemId]);
        $total = (int) $countStmt->fetchColumn();

        $stats = [
            'system_admin_id' => $systemId,
            'total' => $total,
            'fixed_by_email' => 0,
            'set_null' => 0,
            'still_on_system_admin' => $total,
            'sample_unmatched' => [],
            'dry_run' => $dryRun,
        ];

        if ($total === 0) {
            return $stats;
        }

        if (!$dryRun) {
            $pdo->beginTransaction();
            try {
                $updateEmail = $pdo->prepare("
                    UPDATE article_submissions s
                    INNER JOIN users u ON LOWER(TRIM(u.email)) = LOWER(TRIM(
                        CASE
                            WHEN s.author_email IS NOT NULL AND TRIM(s.author_email) != '' THEN s.author_email
                            WHEN s.email IS NOT NULL AND TRIM(s.email) != '' THEN s.email
                            ELSE ''
                        END
                    ))
                    SET s.user_id = u.id
                    WHERE s.user_id = ?
                      AND u.email IS NOT NULL
                      AND TRIM(u.email) != ''
                      AND (
                          (s.author_email IS NOT NULL AND TRIM(s.author_email) != '')
                          OR (s.email IS NOT NULL AND TRIM(s.email) != '')
                      )
                ");
                $updateEmail->execute([$systemId]);
                $stats['fixed_by_email'] = $updateEmail->rowCount();

                $clearStmt = $pdo->prepare('
                    UPDATE article_submissions
                    SET user_id = NULL
                    WHERE user_id = ?
                ');
                $clearStmt->execute([$systemId]);
                $stats['set_null'] = $clearStmt->rowCount();

                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        } else {
            $preview = $pdo->prepare("
                SELECT COUNT(*) FROM article_submissions s
                INNER JOIN users u ON LOWER(TRIM(u.email)) = LOWER(TRIM(
                    CASE
                        WHEN s.author_email IS NOT NULL AND TRIM(s.author_email) != '' THEN s.author_email
                        WHEN s.email IS NOT NULL AND TRIM(s.email) != '' THEN s.email
                        ELSE ''
                    END
                ))
                WHERE s.user_id = ?
                  AND u.email IS NOT NULL AND TRIM(u.email) != ''
                  AND (
                      (s.author_email IS NOT NULL AND TRIM(s.author_email) != '')
                      OR (s.email IS NOT NULL AND TRIM(s.email) != '')
                  )
            ");
            $preview->execute([$systemId]);
            $stats['fixed_by_email'] = (int) $preview->fetchColumn();
            $stats['set_null'] = $total - $stats['fixed_by_email'];
        }

        $stats['still_on_system_admin'] = $dryRun
            ? ($total - $stats['fixed_by_email'])
            : 0;

        $sample = $pdo->prepare("
            SELECT id, author_name,
                   COALESCE(NULLIF(TRIM(author_email), ''), NULLIF(TRIM(email), '')) AS author_email,
                   title
            FROM article_submissions
            WHERE user_id = ?
            ORDER BY author_name
            LIMIT 15
        ");
        $sample->execute([$systemId]);
        $stats['sample_unmatched'] = $sample->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }
}

if (!function_exists('linkAuthorArticlesToUser')) {
    function linkAuthorArticlesToUser($pdo, $userId, $authorName, $authorEmail = null)
    {
        $systemId = getSystemAdminUserId($pdo);
        $sql = 'UPDATE article_submissions SET user_id = ? WHERE author_name = ? AND (user_id IS NULL OR user_id = 0';
        $params = [$userId, $authorName];
        if ($systemId !== null) {
            $sql .= ' OR user_id = ?';
            $params[] = $systemId;
        }
        $sql .= ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($authorEmail !== null && $authorEmail !== '') {
            $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'author_email'");
            if ($stmt->rowCount() > 0) {
                $upd = $pdo->prepare("UPDATE article_submissions SET author_email = CASE WHEN author_email IS NULL OR author_email = '' THEN ? ELSE author_email END WHERE author_name = ?");
                $upd->execute([$authorEmail, $authorName]);
            }
            $stmt = $pdo->query("SHOW COLUMNS FROM article_submissions LIKE 'email'");
            if ($stmt->rowCount() > 0) {
                $upd = $pdo->prepare("UPDATE article_submissions SET email = CASE WHEN email IS NULL OR email = '' THEN ? ELSE email END WHERE author_name = ?");
                $upd->execute([$authorEmail, $authorName]);
            }
        }
    }
}

if (!function_exists('createOrLinkUserFromAuthor')) {
    /**
     * @param bool $sendEmail Envoyer l'e-mail d'information compte
     * @param string $customEmailMessage Message optionnel dans l'e-mail
     */
    function createOrLinkUserFromAuthor($pdo, $authorName, $authorEmail, $authorPhoto = null, $sendEmail = true, $customEmailMessage = '')
    {
        try {
            if (!empty($authorEmail)) {
                $stmt = $pdo->prepare('SELECT id, email, username, full_name FROM users WHERE email = ?');
                $stmt->execute([$authorEmail]);
                $existingUserByEmail = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existingUserByEmail) {
                    linkAuthorArticlesToUser($pdo, $existingUserByEmail['id'], $authorName, $authorEmail);
                    $emailSent = false;
                    if ($sendEmail) {
                        $html = buildAuthorAccountEmailHtml(
                            $authorName,
                            $existingUserByEmail['username'],
                            $existingUserByEmail['email'],
                            '',
                            false,
                            $customEmailMessage
                        );
                        $emailSent = sendAuthorAccountEmail(
                            $existingUserByEmail['email'],
                            'Congo-Afrique — Votre compte membre',
                            $html
                        );
                    }
                    return [
                        'success' => true,
                        'message' => 'Auteur associé au compte existant (email: ' . $existingUserByEmail['email'] . ')',
                        'user_id' => $existingUserByEmail['id'],
                        'username' => $existingUserByEmail['username'],
                        'email' => $existingUserByEmail['email'],
                        'password' => null,
                        'linked' => true,
                        'method' => 'email_exact',
                        'email_sent' => $emailSent,
                    ];
                }
            }

            $existingUserResult = findExistingUser($pdo, $authorName, $authorEmail);

            if ($existingUserResult['found']) {
                $existingUser = $existingUserResult['user'];
                $method = $existingUserResult['method'];
                linkAuthorArticlesToUser($pdo, $existingUser['id'], $authorName, $authorEmail);

                $emailSent = false;
                if ($sendEmail) {
                    $html = buildAuthorAccountEmailHtml(
                        $authorName,
                        $existingUser['username'],
                        $existingUser['email'],
                        '',
                        false,
                        $customEmailMessage
                    );
                    $emailSent = sendAuthorAccountEmail(
                        $existingUser['email'],
                        'Congo-Afrique — Votre compte membre',
                        $html
                    );
                }

                $msg = $method === 'email_exact'
                    ? 'Auteur associé au compte existant (email: ' . $existingUser['email'] . ')'
                    : 'Auteur associé au compte existant (nom similaire: ' . $existingUser['full_name'] . ', similarité: ' . round($existingUserResult['similarity'], 1) . '%)';

                return [
                    'success' => true,
                    'message' => $msg,
                    'user_id' => $existingUser['id'],
                    'username' => $existingUser['username'],
                    'email' => $existingUser['email'],
                    'password' => null,
                    'linked' => true,
                    'method' => $method,
                    'email_sent' => $emailSent,
                ];
            }

            if (empty($authorEmail) || !filter_var($authorEmail, FILTER_VALIDATE_EMAIL)) {
                $authorEmail = generateEmailFromName($authorName);
            }

            $password = generateRandomPassword();
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $username = generateUniqueUsernameForAuthor($pdo, $authorName);

            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, status, created_at, full_name) VALUES (?, ?, ?, 'active', NOW(), ?)");
            $stmt->execute([$username, $authorEmail, $hashedPassword, $authorName]);
            $userId = (int) $pdo->lastInsertId();

            linkAuthorArticlesToUser($pdo, $userId, $authorName, $authorEmail);

            if ($authorPhoto && file_exists(__DIR__ . '/../uploads/authors/' . $authorPhoto)) {
                $extension = pathinfo($authorPhoto, PATHINFO_EXTENSION);
                $newPhotoName = 'profile_' . $userId . '_' . time() . '.' . $extension;
                $destination = __DIR__ . '/../uploads/profiles/' . $newPhotoName;
                if (!is_dir(__DIR__ . '/../uploads/profiles/')) {
                    mkdir(__DIR__ . '/../uploads/profiles/', 0755, true);
                }
                if (copy(__DIR__ . '/../uploads/authors/' . $authorPhoto, $destination)) {
                    $stmt = $pdo->prepare('UPDATE users SET profile_image = ? WHERE id = ?');
                    $stmt->execute([$newPhotoName, $userId]);
                }
            }

            $emailSent = false;
            if ($sendEmail) {
                $html = buildAuthorAccountEmailHtml($authorName, $username, $authorEmail, $password, true, $customEmailMessage);
                $emailSent = sendAuthorAccountEmail(
                    $authorEmail,
                    'Bienvenue sur Congo-Afrique — Votre compte a été créé',
                    $html
                );
            }

            return [
                'success' => true,
                'message' => 'Nouvel utilisateur créé avec succès',
                'user_id' => $userId,
                'username' => $username,
                'email' => $authorEmail,
                'password' => $password,
                'linked' => false,
                'email_sent' => $emailSent,
            ];
        } catch (PDOException $e) {
            error_log('Erreur création utilisateur auteur : ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erreur : ' . $e->getMessage(),
            ];
        }
    }
}

if (!function_exists('resetAuthorUserPasswordAndNotify')) {
    /** Réinitialise le mot de passe et envoie les identifiants par e-mail */
    function resetAuthorUserPasswordAndNotify($pdo, $userId, $customMessage = '')
    {
        $stmt = $pdo->prepare('SELECT id, username, email, full_name FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return ['success' => false, 'message' => 'Utilisateur introuvable'];
        }

        $password = generateRandomPassword();
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);

        $name = $user['full_name'] ?: $user['username'];
        $html = buildAuthorAccountEmailHtml($name, $user['username'], $user['email'], $password, true, $customMessage);
        $emailSent = sendAuthorAccountEmail(
            $user['email'],
            'Congo-Afrique — Vos identifiants de connexion',
            $html
        );

        return [
            'success' => true,
            'message' => $emailSent ? 'Identifiants envoyés par e-mail' : 'Mot de passe mis à jour, échec envoi e-mail',
            'username' => $user['username'],
            'email' => $user['email'],
            'password' => $password,
            'email_sent' => $emailSent,
        ];
    }
}

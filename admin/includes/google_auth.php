<?php
// Définir BASE_PATH s'il n'est pas déjà défini
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once BASE_PATH . '/vendor/autoload.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/google_config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/google_oauth_helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

use Google\Service\Oauth2;
use Google\Client;

class GoogleAuth {
    private $client;
    private $pdo;
    /** @var array<string, bool>|null */
    private $userColumns = null;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->ensureOAuthSchema();

        $this->client = new Client();
        $this->client->setClientId(GOOGLE_CLIENT_ID);
        $this->client->setClientSecret(GOOGLE_CLIENT_SECRET);
        $this->client->setRedirectUri(GOOGLE_REDIRECT_URI);

        foreach (GOOGLE_SCOPES as $scope) {
            $this->client->addScope($scope);
        }

        $this->client->setAccessType('offline');
        $this->client->setPrompt('select_account');
    }

    public function getAuthUrl() {
        google_oauth_begin_state($this->client);

        return $this->client->createAuthUrl();
    }

    public function handleCallback($authCode) {
        try {
            $token = $this->client->fetchAccessTokenWithAuthCode($authCode);

            if (isset($token['error'])) {
                $message = $token['error_description'] ?? $token['error'];
                error_log('Google OAuth token error: ' . $message);
                return ['success' => false, 'error' => $message];
            }

            $this->client->setAccessToken($token);

            $google_oauth = new Oauth2($this->client);
            $google_account_info = $google_oauth->userinfo->get();

            $email = $google_account_info->email ?? '';
            $name = trim((string) ($google_account_info->name ?? ''));
            $googleId = (string) ($google_account_info->id ?? '');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'error' => 'Adresse e-mail Google invalide.'];
            }

            if (property_exists($google_account_info, 'verifiedEmail') && $google_account_info->verifiedEmail === false) {
                return ['success' => false, 'error' => 'Votre adresse e-mail Google n\'est pas vérifiée.'];
            }

            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                if (isset($user['status']) && $user['status'] !== 'active') {
                    return ['success' => false, 'error' => 'Ce compte est désactivé. Contactez l\'administration.'];
                }

                $this->updateExistingGoogleUser($user, $googleId, $name);

                $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $stmt->execute([$user['id']]);
                $user = $stmt->fetch();

                $this->establishUserSession($user);

                return ['success' => true, 'user_id' => (int) $user['id'], 'new_user' => false];
            }

            $userId = $this->createGoogleUser($email, $name, $googleId);
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            $this->establishUserSession($user);

            return ['success' => true, 'user_id' => $userId, 'new_user' => true];
        } catch (Exception $e) {
            error_log('Google OAuth callback error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /** @deprecated Utiliser google_oauth_establish_user_session() */
    private function establishUserSession(array $user) {
        google_oauth_establish_user_session($user);
    }

    private function ensureOAuthSchema() {
        try {
            $this->pdo->exec(
                "ALTER TABLE users
                ADD COLUMN IF NOT EXISTS google_id VARCHAR(255) NULL AFTER email"
            );
        } catch (PDOException $e) {
            error_log('Google OAuth schema ensure failed: ' . $e->getMessage());
        }
    }

    private function hasColumn($column) {
        if ($this->userColumns === null) {
            $this->userColumns = [];
            $stmt = $this->pdo->query('SHOW COLUMNS FROM users');
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $this->userColumns[$row['Field']] = true;
            }
        }

        return isset($this->userColumns[$column]);
    }

    private function updateExistingGoogleUser(array $user, $googleId, $name) {
        $updates = ['last_login = NOW()'];
        $params = [];

        if ($this->hasColumn('google_id') && $googleId !== '') {
            $updates[] = 'google_id = COALESCE(google_id, ?)';
            $params[] = $googleId;
        }

        if ($this->hasColumn('full_name') && $name !== '' && empty($user['full_name'])) {
            $updates[] = 'full_name = ?';
            $params[] = $name;
        } elseif ($this->hasColumn('name') && $name !== '' && empty($user['name'])) {
            $updates[] = 'name = ?';
            $params[] = $name;
        }

        $params[] = $user['id'];
        $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    private function createGoogleUser($email, $name, $googleId) {
        $username = $this->generateUniqueUsername($name !== '' ? $name : $email);
        $tempPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

        $columns = ['username', 'email', 'password', 'status', 'created_at', 'last_login'];
        $placeholders = ['?', '?', '?', "'active'", 'NOW()', 'NOW()'];
        $params = [$username, $email, $tempPassword];

        if ($this->hasColumn('role')) {
            $columns[] = 'role';
            $placeholders[] = '?';
            $params[] = 'user';
        }

        if ($this->hasColumn('full_name') && $name !== '') {
            $columns[] = 'full_name';
            $placeholders[] = '?';
            $params[] = $name;
        } elseif ($this->hasColumn('name') && $name !== '') {
            $columns[] = 'name';
            $placeholders[] = '?';
            $params[] = $name;
        }

        if ($this->hasColumn('google_id') && $googleId !== '') {
            $columns[] = 'google_id';
            $placeholders[] = '?';
            $params[] = $googleId;
        }

        $sql = sprintf(
            'INSERT INTO users (%s) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $this->pdo->lastInsertId();
    }

    private function generateUniqueUsername($name) {
        $baseUsername = strtolower((string) preg_replace('/[^a-z0-9]/', '', $name));
        if ($baseUsername === '') {
            $baseUsername = 'user';
        }

        $username = $baseUsername;
        $counter = 1;

        while (true) {
            $stmt = $this->pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if (!$stmt->fetch()) {
                break;
            }
            $username = $baseUsername . $counter;
            $counter++;
        }

        return $username;
    }
}

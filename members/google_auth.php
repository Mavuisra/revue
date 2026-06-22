<?php
// Définir BASE_PATH s'il n'est pas déjà défini
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2)); // remonte jusqu'à la racine du projet
}

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/vendor/autoload.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/google_config.php';

// Importer les classes Google
use Google\Service\Oauth2;
use Google\Client;

class GoogleAuth {
    private $client;
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->client = new Client(); // âï¸ï nom correct
        $this->client->setClientId(GOOGLE_CLIENT_ID);
        $this->client->setClientSecret(GOOGLE_CLIENT_SECRET);
        $this->client->setRedirectUri(GOOGLE_REDIRECT_URI);
        $this->client->addScope('email');
        $this->client->addScope('profile');
    }
    
    public function getAuthUrl() {
        return $this->client->createAuthUrl();
    }
    
    public function handleCallback($authCode) {
        try {
            // Échanger le code d'autorisation contre un jeton d'accès
            $token = $this->client->fetchAccessTokenWithAuthCode($authCode);
            $this->client->setAccessToken($token);
            
            // Obtenir les informations du profil
            $google_oauth = new Oauth2($this->client);
            $google_account_info = $google_oauth->userinfo->get();
            
            // Informations utilisateur
            $email = $google_account_info->email;
            $name = $google_account_info->name;
            $picture = $google_account_info->picture;
            
            // Vérifier si l'utilisateur existe déjà
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Mettre à jour les infos utilisateur si nécessaire
                $stmt = $this->pdo->prepare("
                    UPDATE users 
                    SET last_login = NOW(), 
                        profile_image = COALESCE(profile_image, ?),
                        google_id = COALESCE(google_id, ?)
                    WHERE id = ?
                ");
                $stmt->execute([$picture, $google_account_info->id, $user['id']]);
                
                // Connexion réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                return ['success' => true, 'user_id' => $user['id'], 'new_user' => false];
            } else {
                // Créer un nouvel utilisateur
                $username = $this->generateUniqueUsername($name);
                
                $stmt = $this->pdo->prepare("
                    INSERT INTO users 
                    (username, name, email, profile_image, google_id, role, status, created_at, last_login) 
                    VALUES (?, ?, ?, ?, ?, 'member', 'active', NOW(), NOW())
                ");
                $stmt->execute([$username, $name, $email, $picture, $google_account_info->id]);
                
                $user_id = $this->pdo->lastInsertId();
                
                // Connexion réussie
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'member';
                
                return ['success' => true, 'user_id' => $user_id, 'new_user' => true];
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function generateUniqueUsername($name) {
        // Générer un nom d'utilisateur unique basé sur le nom
        $baseUsername = strtolower(str_replace(' ', '', $name));
        $username = $baseUsername;
        $counter = 1;
        
        // Vérifier l'unicité
        while (true) {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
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

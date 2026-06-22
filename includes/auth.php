<?php
// Configuration de la session avant de la démarrer
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    session_start();
}

// Inclure PHPMailer et la configuration SMTP
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/smtp.php';

// Configuration des constantes si elles ne sont pas déjà définies
if (!defined('MAX_LOGIN_ATTEMPTS')) {
    define('MAX_LOGIN_ATTEMPTS', 5);
}
if (!defined('LOGIN_TIMEOUT')) {
    define('LOGIN_TIMEOUT', 900); // 15 minutes en secondes
}

// Vérifier si la fonction generateToken existe déjà

if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(dirname(__DIR__))); // Plus robuste, utilise le chemin absolu
}

// Fonction pour valider le mot de passe
function validatePassword($password) {
    // Au moins 8 caractères, une majuscule, une minuscule, un chiffre
    return strlen($password) >= 8 
        && preg_match('/[A-Z]/', $password) 
        && preg_match('/[a-z]/', $password) 
        && preg_match('/[0-9]/', $password);
}

// Fonction pour vérifier les tentatives de connexion
function checkLoginAttempts($email) {
    if (!isset($_SESSION['login_attempts'][$email])) {
        $_SESSION['login_attempts'][$email] = [
            'count' => 0,
            'last_attempt' => time()
        ];
        return true;
    }

    $attempts = &$_SESSION['login_attempts'][$email];
    
    // Réinitialiser si le timeout est dépassé
    if (time() - $attempts['last_attempt'] > LOGIN_TIMEOUT) {
        $attempts['count'] = 0;
        $attempts['last_attempt'] = time();
        return true;
    }

    // Vérifier le nombre de tentatives
    if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
        return false;
    }

    return true;
}

// Fonction pour enregistrer une tentative de connexion
function recordLoginAttempt($email, $success) {
    if (!isset($_SESSION['login_attempts'][$email])) {
        $_SESSION['login_attempts'][$email] = [
            'count' => 0,
            'last_attempt' => time()
        ];
    }

    if (!$success) {
        $_SESSION['login_attempts'][$email]['count']++;
        $_SESSION['login_attempts'][$email]['last_attempt'] = time();
    } else {
        unset($_SESSION['login_attempts'][$email]);
    }
}

// Fonction pour la connexion
function login($email, $password) {
    global $pdo;
    
    // Vérifier les tentatives de connexion
    if (!checkLoginAttempts($email)) {
        return [
            'success' => false,
            'message' => 'Trop de tentatives de connexion. Veuillez réessayer plus tard.'
        ];
    }
    
    try {
        // Récupérer l'utilisateur
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            recordLoginAttempt($email, false);
            return [
                'success' => false,
                'message' => 'Email ou mot de passe incorrect.'
            ];
        }
        
        // Vérifier le mot de passe
        if (!password_verify($password, $user['password'])) {
            recordLoginAttempt($email, false);
            return [
                'success' => false,
                'message' => 'Email ou mot de passe incorrect.'
            ];
        }
        
        // Mettre à jour la dernière connexion
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Enregistrer la tentative réussie
        recordLoginAttempt($email, true);
        
        // Créer la session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['username'];
        
        return [
            'success' => true,
            'message' => 'Connexion réussie.',
            'redirect' => '/membre/tableau-de-bord'
        ];
    } catch (PDOException $e) {
        error_log("Erreur de connexion : " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Une erreur est survenue lors de la connexion.'
        ];
    }
}

// Fonction pour la connexion admin
function loginAdmin($email, $password) {
    global $pdo;
    
    try {
        // Récupérer l'administrateur
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        
        if (!$admin) {
            return [
                'success' => false,
                'message' => 'Email ou mot de passe incorrect.'
            ];
        }
        
        // Vérifier le mot de passe
        if (!password_verify($password, $admin['password'])) {
            return [
                'success' => false,
                'message' => 'Email ou mot de passe incorrect.'
            ];
        }
        
        // Mettre à jour la dernière connexion
        $stmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$admin['id']]);
        
        // Créer la session
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_name'] = $admin['name'];
        
        return [
            'success' => true,
            'message' => 'Connexion réussie.',
            'redirect' => '/admin/dashboard'
        ];
    } catch (PDOException $e) {
        error_log("Erreur de connexion admin : " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Une erreur est survenue lors de la connexion.'
        ];
    }
}

// Fonction pour l'inscription
function register($username, $email, $password) {
    global $pdo;
    
    try {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            return [
                'success' => false,
                'message' => 'Cet email est déjà utilisé.'
            ];
        }
        
        // Vérifier la force du mot de passe
        if (!validatePassword($password)) {
            return [
                'success' => false,
                'message' => 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre.'
            ];
        }
        
        // Hasher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insérer l'utilisateur avec le statut actif directement
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, status) VALUES (?, ?, ?, 'active')");
        $stmt->execute([$username, $email, $hashedPassword]);
        
        return [
            'success' => true,
            'message' => 'Inscription réussie. Vous pouvez maintenant vous connecter.',
            'redirect' => '/membre/connexion'
        ];
    } catch (PDOException $e) {
        error_log("Erreur d'inscription : " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Une erreur est survenue lors de l\'inscription.'
        ];
    }
}

// Fonction pour vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fonction pour vérifier si l'utilisateur est un administrateur
function isAdmin() {
    return isset($_SESSION['admin']) && !empty($_SESSION['admin']);
}

// Fonction pour rediriger avec un message
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}

// Fonction pour vérifier les permissions
function checkPermission($requiredRole) {
    if (!isLoggedIn()) {
        redirectWithMessage('/membre/connexion', 'Veuillez vous connecter pour accéder à cette page.', 'warning');
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user['role'] !== $requiredRole) {
            redirectWithMessage('/membre/tableau-de-bord', 'Vous n\'avez pas les permissions nécessaires.', 'danger');
        }
    } catch (PDOException $e) {
        error_log("Erreur de vérification des permissions : " . $e->getMessage());
        redirectWithMessage('/membre/tableau-de-bord', 'Une erreur est survenue lors de la vérification des permissions.', 'danger');
    }
}

// Fonction pour déconnecter l'utilisateur
function logout() {
    session_unset();
    session_destroy();
    redirectWithMessage('/membre/connexion', 'Vous avez été déconnecté avec succès.', 'success');
}

/**
 * Crée un code de réinitialisation de mot de passe
 * @param string $email L'email de l'utilisateur
 * @return string Le code généré
 */
function createPasswordResetCode($email) {
    global $pdo;
    
    try {
        // Vérifier si l'utilisateur existe
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            error_log("Tentative de réinitialisation de mot de passe pour un email inexistant : " . $email);
            throw new Exception("Aucun compte n'est associé à cet email.");
        }

        // Générer un code à 6 chiffres
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        
        // Supprimer les anciens codes pour cet email
        try {
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $stmt->execute([$email]);
        } catch(PDOException $e) {
            error_log("Erreur lors de la suppression des anciens codes : " . $e->getMessage());
        }
        
        // Insérer le nouveau code
        try {
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            if (!$stmt->execute([$email, $code, $expires])) {
                error_log("Échec de l'insertion du code pour l'email : " . $email);
                throw new Exception("Erreur lors de l'enregistrement du code.");
            }
            
            error_log("Code créé avec succès pour l'email : " . $email);
            return $code;
            
        } catch(PDOException $e) {
            error_log("Erreur PDO lors de l'insertion du code : " . $e->getMessage());
            throw new Exception("Erreur lors de l'enregistrement du code dans la base de données.");
        }
    } catch(PDOException $e) {
        error_log("Erreur PDO dans createPasswordResetCode : " . $e->getMessage());
        throw new Exception("Une erreur est survenue lors de la création du code. Veuillez réessayer plus tard.");
    } catch(Exception $e) {
        error_log("Erreur dans createPasswordResetCode : " . $e->getMessage());
        throw $e;
    }
}

/**
 * Envoie l'email avec le code de réinitialisation
 * @param string $email L'email de l'utilisateur
 * @param string $code Le code de réinitialisation
 * @return bool True si l'envoi a réussi, false sinon
 */
function sendPasswordResetEmail($email, $code) {
    try {
        // Charger la configuration SMTP (fichier config/smtp.php retourne un tableau)
        $smtpConfig = require __DIR__ . '/../config/smtp.php';
        if (!is_array($smtpConfig)) {
            throw new Exception("Configuration SMTP invalide.");
        }

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        // Configuration du serveur
        $mail->isSMTP();
        $mail->Host = $smtpConfig['smtp_host'] ?? '';
        $mail->SMTPAuth = true;
        $mail->Username = $smtpConfig['smtp_username'] ?? '';
        $mail->Password = $smtpConfig['smtp_password'] ?? '';
        $mail->SMTPSecure = $smtpConfig['smtp_encryption'] ?? 'ssl';
        $mail->Port = (int)($smtpConfig['smtp_port'] ?? 465);
        $mail->CharSet = 'UTF-8';
        
        // Expéditeur et destinataire
        $mail->setFrom(
            $smtpConfig['from_email'] ?? 'contact@congoafrique.cd',
            $smtpConfig['from_name'] ?? 'Congo-Afrique'
        );
        $mail->addAddress($email);

        // Contenu
        $mail->isHTML(true);
        $mail->Subject = "Code de réinitialisation de mot de passe";
        
        $message = "
        <html>
        <head>
            <title>Code de réinitialisation de mot de passe</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
                .content { padding: 20px; }
                .code { font-size: 24px; font-weight: bold; text-align: center; padding: 20px; background-color: #f8f9fa; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Réinitialisation de votre mot de passe</h2>
                </div>
                <div class='content'>
                    <p>Vous avez demandé à réinitialiser votre mot de passe. Voici votre code de réinitialisation :</p>
                    <div class='code'>{$code}</div>
                    <p>Ce code expirera dans 15 minutes.</p>
                    <p>Si vous n'avez pas demandé cette réinitialisation, vous pouvez ignorer cet email.</p>
                </div>
                <div class='footer'>
                    <p>Cordialement,<br>L'équipe de Congo-Afrique</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->Body = $message;
        $mail->AltBody = "Votre code de réinitialisation est : {$code}. Ce code expirera dans 15 minutes.";

        // Envoyer l'email
        if (!$mail->send()) {
            error_log("Erreur d'envoi d'email : " . $mail->ErrorInfo);
            throw new Exception("L'envoi de l'email a échoué : " . $mail->ErrorInfo);
        }
        
        return true;
    } catch(Exception $e) {
        error_log("Erreur lors de l'envoi de l'email : " . $e->getMessage());
        throw new Exception("Une erreur est survenue lors de l'envoi de l'email. Veuillez réessayer plus tard.");
    }
}

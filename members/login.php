<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once dirname(__DIR__) . '/config/links.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/admin/includes/google_auth.php';

// Si l'utilisateur est déjà connecté, rediriger vers le tableau de bord
if (isLoggedIn()) {
    redirectWithMessage('/membre/tableau-de-bord', 'Vous êtes déjà connecté.', 'info');
    exit();
}

$errors = [];
$success_message = null;

// Messages OAuth / redirections
if (!empty($_SESSION['error'])) {
    $errors[] = $_SESSION['error'];
    unset($_SESSION['error']);
}
if (!empty($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;

    $errors = [];

    // Validation
    if (empty($email)) {
        $errors[] = "L'email est requis";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide";
    }

    if (empty($password)) {
        $errors[] = "Le mot de passe est requis";
    }

    if (empty($errors)) {
        // Utiliser la fonction login()
        $result = login($email, $password, $remember);
        
        if ($result['success']) {
            // Envoi de l'email de notification de connexion réussie
            require_once dirname(__DIR__) . '/includes/email_notifications.php';
            $emailNotifications = EmailNotifications::getInstance();
            $emailNotifications->sendLoginSuccessNotification(
                $_SESSION['user_email'] ?? $email,
                $_SESSION['user_name'] ?? $email,
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            );
            
            // Rediriger vers le tableau de bord avec un message de succès
            redirectWithMessage('/membre/tableau-de-bord', 'Connexion réussie !', 'success');
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Initialiser l'authentification Google
$googleAuth = new GoogleAuth($pdo);
$googleAuthUrl = $googleAuth->getAuthUrl();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #f0f2f5 0%, #e4e6eb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 1200px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 60px;
        }

        .login-left {
            flex: 1;
            max-width: 500px;
        }

        .login-left h1 {
            color: #009c3d;
            font-size: 3rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 15px;
        }

        .login-left p {
            font-size: 1.5rem;
            color: #1c1e21;
            line-height: 1.5;
        }

        .login-right {
            flex: 1;
            max-width: 400px;
        }

        .login-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1), 0 8px 16px rgba(0, 0, 0, 0.1);
            padding: 20px;
            width: 100%;
        }

        .login-card .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .login-card .logo img {
            max-width: 200px;
            height: auto;
        }

        .login-card h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 5px;
            text-align: center;
        }

        .login-card .subtitle {
            text-align: center;
            color: #606770;
            font-size: 0.9375rem;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            font-size: 17px;
            border: 1px solid #dddfe2;
            border-radius: 6px;
            background-color: #fff;
            color: #1c1e21;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: #009c3d;
            box-shadow: 0 0 0 2px rgba(0, 156, 61, 0.1);
        }

        .form-control::placeholder {
            color: #8a8d91;
        }

        .btn-login {
            width: 100%;
            background-color: #009c3d;
            border: none;
            border-radius: 6px;
            font-size: 20px;
            line-height: 48px;
            padding: 0 16px;
            font-weight: 600;
            color: #fff;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-top: 6px;
        }

        .btn-login:hover {
            background-color: #008534;
        }

        .btn-login:active {
            background-color: #00702a;
        }

        .forgot-password {
            text-align: center;
            margin-top: 16px;
            margin-bottom: 20px;
        }

        .forgot-password a {
            color: #009c3d;
            font-size: 14px;
            text-decoration: none;
            font-weight: 500;
        }

        .forgot-password a:hover {
            text-decoration: underline;
        }

        .divider {
            align-items: center;
            border-bottom: 1px solid #dadde1;
            display: flex;
            margin: 20px 16px;
            text-align: center;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #dadde1;
        }

        .divider span {
            padding: 0 16px;
            color: #8a8d91;
            font-size: 12px;
        }

        .btn-google {
            width: 100%;
            background-color: #fff;
            border: 1px solid #dadde1;
            border-radius: 6px;
            font-size: 17px;
            line-height: 48px;
            padding: 0 16px;
            font-weight: 600;
            color: #1c1e21;
            cursor: pointer;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-google:hover {
            background-color: #f2f2f2;
            text-decoration: none;
            color: #1c1e21;
        }

        .btn-google .google-icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        .create-account {
            text-align: center;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #dadde1;
        }

        .create-account p {
            font-size: 14px;
            color: #1c1e21;
            margin-bottom: 0;
        }

        .create-account a {
            color: #009c3d;
            text-decoration: none;
            font-weight: 600;
        }

        .create-account a:hover {
            text-decoration: underline;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        .alert-danger {
            background-color: #fce8e6;
            border: 1px solid #fcc2c7;
            color: #c33;
        }

        .remember-me {
            display: flex;
            align-items: center;
            margin-top: 12px;
        }

        .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            margin-right: 8px;
            cursor: pointer;
        }

        .remember-me label {
            font-size: 14px;
            color: #1c1e21;
            cursor: pointer;
            margin: 0;
        }

        @media (max-width: 900px) {
            .login-container {
                flex-direction: column;
                gap: 40px;
            }

            .login-left {
                text-align: center;
                max-width: 100%;
            }

            .login-left h1 {
                font-size: 2rem;
            }

            .login-left p {
                font-size: 1.25rem;
            }

            .login-right {
                max-width: 100%;
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }

            .login-card {
                padding: 16px;
            }

            .login-left h1 {
                font-size: 1.75rem;
            }

            .login-left p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-left">
            <h1>Congo-Afrique</h1>
            <p>Connectez-vous pour accéder à votre espace scientifique et découvrir nos publications de recherche.</p>
        </div>

        <div class="login-right">
            <div class="login-card">
                <div class="logo">
                    <a href="/">
                        <img src="../images/Logo-officiel.png" alt="Congo-Afrique">
                    </a>
                </div>
                <h2>Connexion</h2>
                <p class="subtitle">Accédez à votre compte</p>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" id="loginForm">
                    <div class="form-group">
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="Adresse e-mail ou numéro de téléphone"
                            required
                            autocomplete="email"
                        >
                    </div>
                    
                    <div class="form-group">
                        <input 
                            type="password" 
                            class="form-control" 
                            id="password" 
                            name="password" 
                            placeholder="Mot de passe"
                            required
                            autocomplete="current-password"
                        >
                    </div>
                    
                    <button type="submit" class="btn-login">
                        Se connecter
                    </button>
                    
                    <div class="forgot-password">
                        <a href="/membre/mot-de-passe-oublie">Mot de passe oublié ?</a>
                    </div>
                    
                    <div class="divider">
                        <span>ou</span>
                    </div>
                    
                    <a href="<?php echo htmlspecialchars($googleAuthUrl); ?>" class="btn-google">
                        <svg class="google-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                        </svg>
                        Se connecter avec Google
                    </a>
                    
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Se souvenir de moi</label>
                    </div>
                </form>

                <div class="create-account">
                    <p>
                        Vous n'avez pas de compte ? 
                        <a href="/membre/inscription">Créer un compte</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility (optionnel - peut être ajouté plus tard)
        // Form validation
        (function () {
            'use strict'
            var form = document.getElementById('loginForm');
            if (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            }
        })();
    </script>
</body>
</html> 
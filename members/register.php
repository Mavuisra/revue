<?php
// Définir le chemin de base du projet
define('BASE_PATH', dirname(dirname(__FILE__)));

// Inclure les fichiers nécessaires
require_once BASE_PATH . '/config/links.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/email_notifications.php';
require_once BASE_PATH . '/admin/includes/google_auth.php';

$emailNotifications = new EmailNotifications();
$googleAuth = new GoogleAuth($pdo);
$googleAuthUrl = $googleAuth->getAuthUrl();

$errors = [];
$nameValue = '';
$emailValue = '';
$termsAccepted = false;

// Rediriger si déjà connecté
if (isLoggedIn()) {
    redirectWithMessage('/membre/tableau-de-bord', 'Vous êtes déjà connecté.', 'info');
    exit();
}

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nameValue = trim((string) ($_POST['name'] ?? ''));
    $emailValue = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $termsAccepted = isset($_POST['terms']);

    if ($nameValue === '') {
        $errors[] = "Le nom est requis";
    }

    if ($emailValue === '') {
        $errors[] = "L'email est requis";
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide";
    }

    if ($password === '') {
        $errors[] = "Le mot de passe est requis";
    } elseif (!validatePassword($password)) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule et un chiffre";
    }

    if ($password !== $confirmPassword) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }

    if (!$termsAccepted) {
        $errors[] = "Vous devez accepter les conditions d'utilisation.";
    }

    if (empty($errors)) {
        $result = register($nameValue, $emailValue, $password);

        if ($result['success']) {
            $emailNotifications->sendWelcomeEmail($emailValue, $nameValue);
            $loginResult = login($emailValue, $password);

            if ($loginResult['success']) {
                $_SESSION['success'] = "Bienvenue ! Votre inscription a été réalisée avec succès.";
                header("Location: /membre/tableau-de-bord");
                exit();
            }

            $_SESSION['success'] = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
            header("Location: /membre/connexion");
            exit();
        }

        $errors[] = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Congo-Afrique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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

        .register-container {
            width: 100%;
            max-width: 1200px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 60px;
        }

        .register-left {
            flex: 1;
            max-width: 500px;
        }

        .register-left h1 {
            color: #009c3d;
            font-size: 3rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 15px;
        }

        .register-left p {
            font-size: 1.5rem;
            color: #1c1e21;
            line-height: 1.5;
        }

        .register-right {
            flex: 1;
            max-width: 420px;
        }

        .register-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1), 0 8px 16px rgba(0, 0, 0, 0.1);
            padding: 20px;
            width: 100%;
        }

        .register-card .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .register-card .logo img {
            max-width: 200px;
            height: auto;
        }

        .register-card h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 5px;
            text-align: center;
        }

        .register-card .subtitle {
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

        .password-group {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #606770;
            font-size: 14px;
            cursor: pointer;
            padding: 2px 6px;
        }

        .toggle-password:hover {
            color: #1c1e21;
        }

        .password-hint {
            margin-top: 6px;
            font-size: 12px;
            color: #606770;
        }

        .terms {
            margin-top: 10px;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            color: #1c1e21;
            font-size: 14px;
        }

        .terms input {
            margin-top: 3px;
        }

        .terms a {
            color: #009c3d;
            text-decoration: none;
        }

        .terms a:hover {
            text-decoration: underline;
        }

        .btn-register {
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

        .btn-register:hover {
            background-color: #008534;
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

        .to-login {
            text-align: center;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #dadde1;
        }

        .to-login p {
            font-size: 14px;
            color: #1c1e21;
            margin-bottom: 0;
        }

        .to-login a {
            color: #009c3d;
            text-decoration: none;
            font-weight: 600;
        }

        .to-login a:hover {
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

        @media (max-width: 900px) {
            .register-container {
                flex-direction: column;
                gap: 40px;
            }

            .register-left {
                text-align: center;
                max-width: 100%;
            }

            .register-left h1 {
                font-size: 2rem;
            }

            .register-left p {
                font-size: 1.25rem;
            }

            .register-right {
                max-width: 100%;
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }

            .register-card {
                padding: 16px;
            }

            .register-left h1 {
                font-size: 1.75rem;
            }

            .register-left p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-left">
            <h1>Congo-Afrique</h1>
            <p>Créez votre compte pour accéder à votre espace scientifique et découvrir nos publications de recherche.</p>
        </div>

        <div class="register-right">
            <div class="register-card">
                <div class="logo">
                    <a href="/">
                        <img src="../images/Logo-officiel.png" alt="Congo-Afrique">
                    </a>
                </div>
                <h2>Inscription</h2>
                <p class="subtitle">Créez votre compte</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" id="registerForm" novalidate>
                    <div class="form-group">
                        <input
                            type="text"
                            class="form-control"
                            id="name"
                            name="name"
                            placeholder="Nom complet"
                            value="<?php echo htmlspecialchars($nameValue); ?>"
                            required
                            autocomplete="name"
                        >
                    </div>

                    <div class="form-group">
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            placeholder="Adresse e-mail"
                            value="<?php echo htmlspecialchars($emailValue); ?>"
                            required
                            autocomplete="email"
                        >
                    </div>

                    <div class="form-group password-group">
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            placeholder="Mot de passe"
                            required
                            autocomplete="new-password"
                        >
                        <button type="button" class="toggle-password" data-target="password">Afficher</button>
                        <div class="password-hint">
                            8 caractères minimum, avec majuscule, minuscule et chiffre.
                        </div>
                    </div>

                    <div class="form-group password-group">
                        <input
                            type="password"
                            class="form-control"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirmer le mot de passe"
                            required
                            autocomplete="new-password"
                        >
                        <button type="button" class="toggle-password" data-target="confirm_password">Afficher</button>
                    </div>

                    <label class="terms" for="terms">
                        <input type="checkbox" id="terms" name="terms" <?php echo $termsAccepted ? 'checked' : ''; ?>>
                        <span>
                            J'accepte les <a href="/cgu">conditions d'utilisation</a> et la
                            <a href="/politique-confidentialite">politique de confidentialité</a>.
                        </span>
                    </label>

                    <button type="submit" class="btn-register">
                        Créer mon compte
                    </button>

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
                        S'inscrire avec Google
                    </a>
                </form>

                <div class="to-login">
                    <p>
                        Vous avez déjà un compte ?
                        <a href="/membre/connexion">Se connecter</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            'use strict';

            var form = document.getElementById('registerForm');
            if (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            }

            var toggles = document.querySelectorAll('.toggle-password');
            toggles.forEach(function (button) {
                button.addEventListener('click', function () {
                    var targetId = button.getAttribute('data-target');
                    var input = document.getElementById(targetId);
                    if (!input) {
                        return;
                    }
                    var isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    button.textContent = isPassword ? 'Masquer' : 'Afficher';
                });
            });
        })();
    </script>
</body>
</html>
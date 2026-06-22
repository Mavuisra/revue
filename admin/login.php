<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/email_notifications.php';

// Instancier la classe EmailNotifications
$emailNotifications = new EmailNotifications();

// Si l'administrateur est déjà connecté, rediriger vers le tableau de bord
if (isAdmin()) {
    header('Location: /admin/tableau-de-bord');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? OR username = ?");
        $stmt->execute([$email, $email]);
        $admin = $stmt->fetch();
        
        if ($admin) {
            if (password_verify($password, $admin['password'])) {
                if (!$admin['is_active']) {
                    $error = "Votre compte est désactivé. Veuillez contacter l'administrateur.";
                } else {
                    // Mise à jour de la dernière connexion
                    $updateStmt = $pdo->prepare("UPDATE admins SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
                    $updateStmt->execute([$admin['id']]);
                    
                    $_SESSION['admin'] = $admin;

                    // Récupérer tous les administrateurs actifs
                    $adminStmt = $pdo->prepare("SELECT email, name FROM admins WHERE is_active = 1 AND id != ?");
                    $adminStmt->execute([$admin['id']]);
                    $otherAdmins = $adminStmt->fetchAll();

                    // Envoyer une notification à tous les autres administrateurs
                    foreach ($otherAdmins as $otherAdmin) {
                        $emailNotifications->sendAdminLoginNotification(
                            $otherAdmin['email'],
                            $otherAdmin['name'],
                            $admin['name'],
                            $_SERVER['REMOTE_ADDR'],
                            $_SERVER['HTTP_USER_AGENT']
                        );
                    }
                    
                    header('Location: /admin/tableau-de-bord');
                    exit();
                }
            } else {
                $error = "Mot de passe incorrect.";
            }
        } else {
            $error = "Email ou nom d'utilisateur non trouvé.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="auth-card card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <img src="../images/Logo-officiel.png" alt="Logo Congo-Afrique" class="auth-logo img-fluid mb-4">
                            <h2 class="fw-bold text-primary">Connexion Administration</h2>
                            <p class="text-muted">Accédez à votre espace administrateur</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="needs-validation" novalidate>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                           placeholder="admin@exemple.com">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">Mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="bi bi-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="password" name="password" required
                                           placeholder="••••••••">
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Se souvenir de moi</label>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                                </button>
                            </div>
                        </form>

                        <div class="login-links">
                            <p>
                                <a href="/membre/connexion" class="text-decoration-none">
                                    <i class="bi bi-arrow-left me-2"></i>Retour à l'espace membre
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });

        // Form validation
        (function () {
            'use strict'
            const forms = document.querySelectorAll('.needs-validation')
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html> 
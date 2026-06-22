<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/email_notifications.php';
require_once __DIR__ . '/includes/newsletter_email_helpers.php';

if (ob_get_level() === 0) {
    ob_start();
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);
    exit;
}

$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
$name = trim((string) filter_input(INPUT_POST, 'name', FILTER_UNSAFE_RAW));
$name = $name !== '' ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : '';

if (!$email) {
    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode([
        'success' => false,
        'message' => 'Adresse email invalide.'
    ]);
    exit;
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        name VARCHAR(100) DEFAULT NULL,
        status ENUM('active', 'unsubscribed') DEFAULT 'active',
        confirmation_token VARCHAR(64) DEFAULT NULL,
        confirmed BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $stmt = $pdo->prepare('SELECT * FROM newsletter_subscribers WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $subscriber = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($subscriber) {
        if (($subscriber['status'] ?? '') === 'unsubscribed') {
            $updateStmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = 'active', name = ?, updated_at = NOW() WHERE email = ?");
            $updateStmt->execute([$name, $email]);

            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode([
                'success' => true,
                'message' => 'Vous avez été réabonné à notre newsletter avec succès.'
            ]);
            exit;
        }

        if (!empty($subscriber['confirmed'])) {
            if (ob_get_length()) {
                ob_clean();
            }
            echo json_encode([
                'success' => false,
                'message' => 'Cette adresse email est déjà abonnée à notre newsletter.'
            ]);
            exit;
        }

        $confirmationToken = $subscriber['confirmation_token'] ?: bin2hex(random_bytes(32));
        if (empty($subscriber['confirmation_token'])) {
            $updateStmt = $pdo->prepare('UPDATE newsletter_subscribers SET confirmation_token = ?, updated_at = NOW() WHERE id = ?');
            $updateStmt->execute([$confirmationToken, $subscriber['id']]);
        }
    } else {
        $confirmationToken = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare('INSERT INTO newsletter_subscribers (email, name, confirmation_token) VALUES (?, ?, ?)');
        $stmt->execute([$email, $name, $confirmationToken]);
    }

    $emailSent = false;
    try {
        $notifications = EmailNotifications::getInstance();
        $confirmationLink = newsletter_confirm_url($confirmationToken);
        $emailSent = (bool) $notifications->getMailer()->sendEmail(
            $email,
            'Confirmation d\'abonnement à la newsletter Congo-Afrique',
            'newsletter_confirmation',
            [
                'name' => $name,
                'confirmationLink' => $confirmationLink
            ],
            $name !== '' ? $name : 'Lecteur'
        );
    } catch (Throwable $mailError) {
        error_log('Newsletter confirmation email error: ' . $mailError->getMessage());
    }

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode([
        'success' => true,
        'email_sent' => $emailSent,
        'message' => $emailSent
            ? 'Merci de votre abonnement ! Veuillez vérifier votre boîte email pour confirmer votre inscription.'
            : 'Merci ! Votre inscription est enregistrée. L\'email de confirmation n\'a pas pu être envoyé immédiatement — vérifiez vos spams ou réessayez plus tard.'
    ]);
} catch (PDOException $e) {
    error_log('Newsletter subscribe DB error: ' . $e->getMessage());
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue. Veuillez réessayer plus tard.'
    ]);
} catch (Exception $e) {
    error_log('Newsletter subscribe error: ' . $e->getMessage());
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue. Veuillez réessayer plus tard.'
    ]);
}

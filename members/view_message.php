<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit();
}

// Vérifier si l'ID du message est fourni
if (!isset($_GET['id'])) {
    header('Location: /membre/messages');
    exit();
}

$message_id = (int)$_GET['id'];

try {
    // Récupérer le message
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u1.username as sender_name,
               u2.username as receiver_name
        FROM messages m
        JOIN users u1 ON m.sender_id = u1.id
        JOIN users u2 ON m.receiver_id = u2.id
        WHERE m.id = ? AND (m.sender_id = ? OR m.receiver_id = ?)
    ");
    $stmt->execute([$message_id, $_SESSION['user_id'], $_SESSION['user_id']]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$message) {
        $_SESSION['error_message'] = "Message non trouvé ou accès non autorisé.";
        header('Location: /membre/messages');
        exit();
    }

    // Marquer le message comme lu si le destinataire est l'utilisateur connecté
    if ($message['receiver_id'] == $_SESSION['user_id'] && !$message['is_read']) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = TRUE WHERE id = ?");
        $stmt->execute([$message_id]);
    }

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération du message : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors de la récupération du message.";
    header('Location: /membre/messages');
    exit();
}

// Définir le titre de la page
$pageTitle = "Voir le message";

// Définir le chemin de base pour les ressources
$GLOBALS['base_path'] = '../../';

// Inclure le header
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="card-title"><?php echo htmlspecialchars($message['subject']); ?></h1>
                        <a href="/membre/messages" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left me-2"></i> Retour
                        </a>
                    </div>

                    <div class="message-meta">
                        <p class="mb-2">
                            <i class="bi bi-person"></i>
                            <strong>De :</strong> <?php echo htmlspecialchars($message['sender_name']); ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-person"></i>
                            <strong>À :</strong> <?php echo htmlspecialchars($message['receiver_name']); ?>
                        </p>
                        <p class="mb-0">
                            <i class="bi bi-clock"></i>
                            <strong>Date :</strong> <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                        </p>
                    </div>

                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($message['content'])); ?>
                    </div>

                    <?php if (!empty($attachments)): ?>
                        <div class="attachments-section">
                            <h6><i class="bi bi-paperclip"></i> Pièces jointes</h6>
                            <div class="list-group">
                                <?php foreach ($attachments as $attachment): ?>
                                    <a href="<?php echo htmlspecialchars($attachment['file_path']); ?>" 
                                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                       target="_blank">
                                        <div>
                                            <i class="bi bi-file-earmark"></i>
                                            <?php echo htmlspecialchars($attachment['file_name']); ?>
                                            <small class="text-muted ms-2">
                                                (<?php echo formatFileSize($attachment['file_size']); ?>)
                                            </small>
                                        </div>
                                        <i class="bi bi-download"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="message-actions">
                        <?php if ($message['receiver_id'] == $_SESSION['user_id']): ?>
                            <a href="/membre/repondre-message?id=<?php echo $message['id']; ?>" class="btn btn-primary">
                                <i class="bi bi-reply me-1"></i>Répondre
                            </a>
                        <?php endif; ?>
                        <a href="/membre/messages" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Retour à la liste
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<style>
    /* Styles pour la section message */
    .message-content {
        background-color: #f8f9fa;
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        line-height: 1.6;
        font-size: 1.1rem;
    }

    .card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        max-width: 800px;
        margin: 0 auto;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    }

    .card-body {
        padding: 2rem;
    }

    .card-title {
        color: #009d3d;
        font-weight: 600;
        margin-bottom: 1.5rem;
        font-size: 1.5rem;
    }

    .message-meta {
        background-color: rgba(0, 157, 61, 0.05);
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }

    .message-meta p {
        margin-bottom: 0.5rem;
        color: #495057;
    }

    .message-meta i {
        color: #009d3d;
        margin-right: 0.5rem;
    }

    .btn {
        border-radius: 8px;
        padding: 0.75rem 1.5rem;
        font-weight: 500;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-size: 0.9rem;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .btn-primary {
        background-color: #009d3d;
        border-color: #009d3d;
    }

    .btn-primary:hover {
        background-color: #008533;
        border-color: #008533;
    }

    .text-muted {
        color: #6c757d !important;
    }

    .attachments-section {
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid rgba(0, 0, 0, 0.1);
    }

    .attachments-section h6 {
        color: #009d3d;
        font-weight: 600;
        margin-bottom: 1rem;
    }

    .list-group-item {
        border: none;
        border-radius: 8px;
        margin-bottom: 0.5rem;
        transition: all 0.3s ease;
        padding: 1rem;
        background-color: #f8f9fa;
    }

    .list-group-item:hover {
        background-color: rgba(0, 157, 61, 0.05);
        transform: translateX(5px);
    }

    .list-group-item i {
        color: #009d3d;
        margin-right: 0.5rem;
    }

    .message-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }

    @media (max-width: 768px) {
        .card {
            margin: 0 1rem;
        }

        .card-body {
            padding: 1.5rem;
        }

        .message-content {
            padding: 1.5rem;
        }

        .message-actions {
            flex-direction: column;
        }

        .btn {
            width: 100%;
            margin-bottom: 0.5rem;
        }
    }

    /* Animation pour le chargement du message */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .card {
        animation: fadeIn 0.5s ease-out;
    }
</style>

<?php
// La fonction formatFileSize est déjà définie dans includes/functions.php
?> 
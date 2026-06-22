<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once 'includes/header.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Vérifier si l'ID du message est fourni
if (!isset($_GET['id'])) {
    header('Location: /admin/messages');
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
        WHERE m.id = ?
    ");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$message) {
        $_SESSION['error_message'] = "Message non trouvé.";
        header('Location: /admin/messages');
        exit();
    }

    // Récupérer les pièces jointes
    $stmt = $pdo->prepare("
        SELECT * FROM message_attachments 
        WHERE message_id = ?
    ");
    $stmt->execute([$message_id]);
    $attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Marquer le message comme lu
    $stmt = $pdo->prepare("UPDATE messages SET is_read = TRUE WHERE id = ?");
    $stmt->execute([$message_id]);

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération du message : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors de la récupération du message.";
    header('Location: /admin/messages');
    exit();
}
?>

<main class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Message</h1>
                <a href="/admin/messages" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Retour
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="mb-4">
                        <h5 class="card-title"><?php echo htmlspecialchars($message['subject']); ?></h5>
                        <div class="text-muted">
                            <p class="mb-1">De : <?php echo htmlspecialchars($message['sender_name']); ?></p>
                            <p class="mb-1">À : <?php echo htmlspecialchars($message['receiver_name']); ?></p>
                            <p class="mb-0">Date : <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></p>
                        </div>
                    </div>

                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($message['content'])); ?>
                    </div>

                    <?php if (!empty($attachments)): ?>
                        <div class="attachments-section mt-4">
                            <h6 class="mb-3">Pièces jointes</h6>
                            <div class="list-group">
                                <?php foreach ($attachments as $attachment): ?>
                                    <a href="/admin/telecharger-piece-jointe/<?php echo $attachment['id']; ?>" 
                                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        <div>
                                            <?php
                                            // Déterminer l'icône en fonction du type de fichier
                                            $icon = 'bi-file-earmark';
                                            $file_type = strtolower(pathinfo($attachment['file_name'], PATHINFO_EXTENSION));
                                            switch($file_type) {
                                                case 'pdf':
                                                    $icon = 'bi-file-pdf';
                                                    break;
                                                case 'doc':
                                                case 'docx':
                                                    $icon = 'bi-file-word';
                                                    break;
                                                case 'xls':
                                                case 'xlsx':
                                                    $icon = 'bi-file-excel';
                                                    break;
                                                case 'jpg':
                                                case 'jpeg':
                                                case 'png':
                                                case 'gif':
                                                    $icon = 'bi-file-image';
                                                    break;
                                                case 'zip':
                                                case 'rar':
                                                    $icon = 'bi-file-zip';
                                                    break;
                                            }
                                            ?>
                                            <i class="bi <?php echo $icon; ?> me-2"></i>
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

                    <div class="mt-4">
                        <a href="/admin/repondre-message/<?php echo $message['id']; ?>" class="btn btn-primary">
                            <i class="bi bi-reply me-1"></i>Répondre
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?> 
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
    // Récupérer le message original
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
    $original_message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$original_message) {
        $_SESSION['error_message'] = "Message non trouvé ou accès non autorisé.";
        header('Location: /membre/messages');
        exit();
    }

    // Traitement de la réponse
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
        try {
            // Vérifier si le token est valide
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                throw new Exception("Token de sécurité invalide.");
            }

            $pdo->beginTransaction();

            $subject = trim($_POST['subject']);
            $content = trim($_POST['content']);
            
            // Insérer le message
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, content) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $original_message['sender_id'], $subject, $content]);
            $message_id = $pdo->lastInsertId();

            // Traiter les pièces jointes
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                $upload_dir = __DIR__ . '/../uploads/messages/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
                    $file_name = $_FILES['attachments']['name'][$key];
                    $file_size = $_FILES['attachments']['size'][$key];
                    $file_type = $_FILES['attachments']['type'][$key];
                    
                    // Générer un nom de fichier unique
                    $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                    $new_file_name = uniqid() . '.' . $file_extension;
                    $file_path = $upload_dir . $new_file_name;

                    if (move_uploaded_file($tmp_name, $file_path)) {
                        $stmt = $pdo->prepare("
                            INSERT INTO message_attachments (message_id, file_name, file_path, file_type, file_size)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $message_id,
                            $file_name,
                            'uploads/messages/' . $new_file_name,
                            $file_type,
                            $file_size
                        ]);
                    }
                }
            }

            $pdo->commit();
            $_SESSION['success_message'] = "Réponse envoyée avec succès.";
            header('Location: /membre/messages');
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Erreur lors de l'envoi de la réponse : " . $e->getMessage());
            $_SESSION['error_message'] = "Une erreur est survenue lors de l'envoi de la réponse.";
        }
    }

    // Générer un nouveau token CSRF
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

} catch (PDOException $e) {
    error_log("Erreur lors de la récupération du message : " . $e->getMessage());
    $_SESSION['error_message'] = "Une erreur est survenue lors de la récupération du message.";
    header('Location: /membre/messages');
    exit();
}

// Définir le titre de la page
$pageTitle = "Répondre au message";

// Définir le chemin de base pour les ressources
$GLOBALS['base_path'] = '../../';

// Inclure le header
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 fw-bold text-primary">Répondre au message</h1>
                <a href="/membre/messages" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Retour
                </a>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="card-title text-primary mb-3">Message original</h5>
                    <div class="message-meta bg-light p-3 rounded">
                        <p class="mb-2">
                            <i class="bi bi-person"></i>
                            <strong>De :</strong> <?php echo htmlspecialchars($original_message['sender_name']); ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-person"></i>
                            <strong>À :</strong> <?php echo htmlspecialchars($original_message['receiver_name']); ?>
                        </p>
                        <p class="mb-2">
                            <i class="bi bi-clock"></i>
                            <strong>Date :</strong> <?php echo date('d/m/Y H:i', strtotime($original_message['created_at'])); ?>
                        </p>
                        <p class="mb-0">
                            <i class="bi bi-chat-left-text"></i>
                            <strong>Sujet :</strong> <?php echo htmlspecialchars($original_message['subject']); ?>
                        </p>
                    </div>
                    <div class="message-content mt-3 p-3 bg-white border rounded">
                        <?php echo nl2br(htmlspecialchars($original_message['content'])); ?>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="mb-3">
                            <label for="subject" class="form-label">Sujet</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0">
                                    <i class="bi bi-chat-left-text text-primary"></i>
                                </span>
                                <input type="text" class="form-control rounded-end" id="subject" name="subject" 
                                       value="Re: <?php echo htmlspecialchars($original_message['subject']); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="content" class="form-label">Message</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0 align-self-start" style="height: 39px;">
                                    <i class="bi bi-chat-text text-primary"></i>
                                </span>
                                <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pièces jointes</label>
                            <div class="input-group">
                                <input type="file" class="form-control" id="attachments" name="attachments[]" multiple>
                                <button type="button" class="btn btn-outline-secondary" id="clearAttachments">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                            <small class="text-muted">Vous pouvez joindre plusieurs fichiers (max 5MB par fichier)</small>
                            <div id="attachmentsList" class="mt-2"></div>
                        </div>
                        <div class="text-end">
                            <button type="submit" name="send_reply" class="btn btn-primary">
                                <i class="bi bi-send me-1"></i>Envoyer la réponse
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
/* Styles pour la page de réponse */
.message-content {
    line-height: 1.6;
    font-size: 1rem;
    max-width: 100%;
}

.card {
    border-radius: 8px;
    border: 1px solid rgba(0, 0, 0, 0.1);
    max-width: 100%;
    margin: 0 auto;
}

.card-body {
    padding: 1.5rem;
}

.card-title {
    color: #009d3d;
    font-weight: 600;
    margin-bottom: 1rem;
    font-size: 1.25rem;
}

.message-meta {
    background-color: rgba(0, 157, 61, 0.05);
    border-radius: 6px;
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
    border-radius: 6px;
    padding: 0.5rem 1rem;
    font-weight: 500;
}

.btn-primary {
    background-color: #009d3d;
    border-color: #009d3d;
}

.btn-primary:hover {
    background-color: #008533;
    border-color: #008533;
}

.form-control:focus {
    border-color: #009d3d;
    box-shadow: 0 0 0 0.25rem rgba(0, 157, 61, 0.25);
}

@media (max-width: 768px) {
    .container {
        padding-left: 1rem;
        padding-right: 1rem;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    .message-content {
        padding: 1rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const emojiButton = document.getElementById('emojiButton');
    const emojiPicker = document.getElementById('emojiPicker');
    const content = document.getElementById('content');
    const attachments = document.getElementById('attachments');
    const attachmentsList = document.getElementById('attachmentsList');
    const clearAttachments = document.getElementById('clearAttachments');

    // Gestion des emojis
    const emojis = ['😀', '😃', '😄', '😁', '😅', '😂', '🤣', '😊', '😇', '🙂', '🙃', '😉', '😌', '😍', '🥰', '😘', '😗', '😙', '😚', '😋', '😛', '😝', '😜', '🤪', '🤨', '🧐', '🤓', '😎', '🤩', '🥳', '😏', '😒', '😞', '😔', '😟', '😕', '🙁', '☹️', '😣', '😖', '😫', '😩', '🥺', '😢', '😭', '😤', '😠', '😡', '🤬', '🤯', '😳', '🥵', '🥶', '😱', '😨', '😰', '😥', '😓', '🤗', '🤔', '🤭', '🤫', '🤥', '😶', '😐', '😑', '😬', '🙄', '😯', '😦', '😧', '😮', '😲', '🥱', '😴', '🤤', '😪', '😵', '🤐', '🥴', '🤢', '🤮', '🤧', '😷', '🤒', '🤕', '🤑', '🤠', '😈', '👿', '👹', '👺', '🤡', '💩', '👻', '💀', '☠️', '👽', '👾', '🤖', '🎃', '😺', '😸', '😹', '😻', '😼', '😽', '🙀', '😿', '😾', '🤲', '👐', '🙌', '👏', '🤝', '👍', '👎', '👊', '✊', '🤛', '🤜', '🤞', '✌️', '🤟', '🤘', '👌', '🤌', '🤏', '👈', '👉', '👆', '🖕', '👇', '☝️', '👍', '👎', '👊', '✊', '🤛', '🤜', '🤞', '✌️', '🤟', '🤘', '👌', '🤌', '🤏', '👈', '👉', '👆', '🖕', '👇', '☝️'];

    emojiButton.addEventListener('click', function() {
        if (emojiPicker.style.display === 'none') {
            emojiPicker.innerHTML = '';
            emojis.forEach(emoji => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-link p-1';
                button.textContent = emoji;
                button.addEventListener('click', function() {
                    const start = content.selectionStart;
                    const end = content.selectionEnd;
                    content.value = content.value.substring(0, start) + emoji + content.value.substring(end);
                    content.selectionStart = content.selectionEnd = start + emoji.length;
                    emojiPicker.style.display = 'none';
                });
                emojiPicker.appendChild(button);
            });
            emojiPicker.style.display = 'block';
        } else {
            emojiPicker.style.display = 'none';
        }
    });

    // Fermer le sélecteur d'emojis lors du clic en dehors
    document.addEventListener('click', function(e) {
        if (!emojiButton.contains(e.target) && !emojiPicker.contains(e.target)) {
            emojiPicker.style.display = 'none';
        }
    });

    // Gestion des pièces jointes
    attachments.addEventListener('change', function() {
        attachmentsList.innerHTML = '';
        Array.from(this.files).forEach(file => {
            const div = document.createElement('div');
            div.className = 'alert alert-info d-flex justify-content-between align-items-center';
            div.innerHTML = `
                <span>
                    <i class="bi bi-file-earmark"></i>
                    ${file.name}
                    <small class="text-muted">(${formatFileSize(file.size)})</small>
                </span>
                <button type="button" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-x"></i>
                </button>
            `;
            div.querySelector('button').addEventListener('click', function() {
                div.remove();
                const dt = new DataTransfer();
                Array.from(attachments.files).filter(f => f !== file).forEach(f => dt.items.add(f));
                attachments.files = dt.files;
            });
            attachmentsList.appendChild(div);
        });
    });

    clearAttachments.addEventListener('click', function() {
        attachments.value = '';
        attachmentsList.innerHTML = '';
    });

    // Fonction utilitaire pour formater la taille des fichiers
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?> 
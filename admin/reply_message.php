<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once 'includes/functions.php';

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
    // Récupérer le message original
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
    $original_message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$original_message) {
        $_SESSION['error_message'] = "Message non trouvé.";
        header('Location: /admin/messages');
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
            header('Location: /admin/messages');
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
    header('Location: /admin/messages');
    exit();
}

// Inclure le header après tous les appels de redirection possibles
require_once 'includes/header.php';
?>

<main class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Répondre au message</h1>
                <a href="/admin/messages" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Retour
                </a>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Message original</h5>
                    <div class="text-muted">
                        <p class="mb-1">De : <?php echo htmlspecialchars($original_message['sender_name']); ?></p>
                        <p class="mb-1">À : <?php echo htmlspecialchars($original_message['receiver_name']); ?></p>
                        <p class="mb-1">Date : <?php echo date('d/m/Y H:i', strtotime($original_message['created_at'])); ?></p>
                        <p class="mb-1">Sujet : <?php echo htmlspecialchars($original_message['subject']); ?></p>
                    </div>
                    <div class="message-content mt-3">
                        <?php echo nl2br(htmlspecialchars($original_message['content'])); ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <div class="mb-3">
                            <label for="subject" class="form-label">Sujet</label>
                            <input type="text" class="form-control" id="subject" name="subject" 
                                   value="Re: <?php echo htmlspecialchars($original_message['subject']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="content" class="form-label">Message</label>
                            <div class="input-group">
                                <button type="button" class="btn btn-outline-secondary" id="emojiButton">
                                    <i class="bi bi-emoji-smile"></i>
                                </button>
                                <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                            </div>
                            <div id="emojiPicker" class="position-absolute bg-white border rounded shadow-sm p-2" style="display: none; z-index: 1000;">
                                <!-- Les emojis seront ajoutés ici dynamiquement -->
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

<?php require_once 'includes/footer.php'; ?> 
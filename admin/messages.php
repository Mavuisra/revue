<?php
ob_start(); // Démarre le buffer de sortie
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Traitement de l'envoi d'un nouveau message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    try {
        $pdo->beginTransaction();

        $receiver_id = (int)$_POST['receiver_id'];
        $subject = trim($_POST['subject']);
        $content = trim($_POST['content']);
        
        // Insérer le message
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $receiver_id, $subject, $content]);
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
        $_SESSION['success_message'] = "Message envoyé avec succès.";
        
        // Rediriger vers la page des messages avec un paramètre pour éviter le double envoi
        header('Location: /admin/messages?sent=1');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur lors de l'envoi du message : " . $e->getMessage());
        $_SESSION['error_message'] = "Une erreur est survenue lors de l'envoi du message.";
        header('Location: /admin/messages');
        exit();
    }
}

// Traitement de la suppression d'un message
if (isset($_POST['delete_message'])) {
    try {
        $message_id = (int)$_POST['message_id'];
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $_SESSION['success_message'] = "Message supprimé avec succès.";
    } catch (PDOException $e) {
        error_log("Erreur lors de la suppression du message : " . $e->getMessage());
        $_SESSION['error_message'] = "Une erreur est survenue lors de la suppression du message.";
    }
    header('Location: /admin/messages?deleted=1');
    exit();
}

// Traitement du marquage comme lu/non lu
if (isset($_POST['toggle_read'])) {
    try {
        $message_id = (int)$_POST['message_id'];
        $stmt = $pdo->prepare("UPDATE messages SET is_read = NOT is_read WHERE id = ?");
        $stmt->execute([$message_id]);
    } catch (PDOException $e) {
        error_log("Erreur lors du changement de statut de lecture : " . $e->getMessage());
    }
    header('Location: /admin/messages?toggled=1');
    exit();
}

// Traitement de la suppression multiple
if (isset($_POST['delete_selected'])) {
    try {
        $message_ids = isset($_POST['message_ids']) ? $_POST['message_ids'] : [];
        if (!empty($message_ids)) {
            $placeholders = str_repeat('?,', count($message_ids) - 1) . '?';
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id IN ($placeholders)");
            $stmt->execute($message_ids);
            $_SESSION['success_message'] = "Messages supprimés avec succès.";
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la suppression multiple : " . $e->getMessage());
        $_SESSION['error_message'] = "Une erreur est survenue lors de la suppression des messages.";
    }
    header('Location: /admin/messages?deleted_multiple=1');
    exit();
}

// Récupérer tous les messages
try {
    $stmt = $pdo->query("
        SELECT m.*, 
               u1.username as sender_name,
               u2.username as receiver_name
        FROM messages m
        JOIN users u1 ON m.sender_id = u1.id
        JOIN users u2 ON m.receiver_id = u2.id
        ORDER BY m.created_at DESC
    ");
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer la liste des utilisateurs pour le formulaire d'envoi
    $stmt = $pdo->query("SELECT id, username FROM users WHERE id != " . $_SESSION['user_id']);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des messages : " . $e->getMessage());
    $messages = [];
    $users = [];
}

require_once 'includes/header.php';
require_once 'includes/functions.php';

?>

<main class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Gestion des messages</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                    <i class="bi bi-plus-lg me-1"></i>Nouveau message
                </button>
            </div>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php 
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php 
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Liste des messages -->
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="" id="messagesForm">
                        <div class="mb-3">
                            <button type="submit" name="delete_selected" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer les messages sélectionnés ?');">
                                <i class="bi bi-trash"></i> Supprimer la sélection
                            </button>
                        </div>
                        <?php if (!empty($messages)): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>
                                                <input type="checkbox" class="form-check-input" id="selectAll">
                                            </th>
                                            <th>De</th>
                                            <th>À</th>
                                            <th>Sujet</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($messages as $message): ?>
                                            <tr class="<?php echo $message['is_read'] ? '' : 'table-warning'; ?>">
                                                <td>
                                                    <input type="checkbox" name="message_ids[]" value="<?php echo $message['id']; ?>" class="form-check-input message-checkbox">
                                                </td>
                                                <td><?php echo htmlspecialchars($message['sender_name']); ?></td>
                                                <td><?php echo htmlspecialchars($message['receiver_name']); ?></td>
                                                <td><?php echo htmlspecialchars($message['subject']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($message['is_read']): ?>
                                                        <span class="badge bg-success">Lu</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning">Non lu</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="/admin/voir-message/<?php echo $message['id']; ?>" class="btn btn-sm btn-info" title="Voir">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="/admin/repondre-message/<?php echo $message['id']; ?>" class="btn btn-sm btn-primary" title="Répondre">
                                                            <i class="bi bi-reply"></i>
                                                        </a>
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce message ?');">
                                                            <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                            <button type="submit" name="delete_message" class="btn btn-sm btn-danger" title="Supprimer">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                            <button type="submit" name="toggle_read" class="btn btn-sm btn-secondary" title="<?php echo $message['is_read'] ? 'Marquer comme non lu' : 'Marquer comme lu'; ?>">
                                                                <i class="bi bi-<?php echo $message['is_read'] ? 'envelope' : 'envelope-fill'; ?>"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">Aucun message</p>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Nouveau message -->
<div class="modal fade" id="newMessageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nouveau message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="receiver_search" class="form-label">Destinataire</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="receiver_search" placeholder="Rechercher un destinataire...">
                            <button type="button" class="btn btn-outline-primary" id="searchReceiverBtn">
                                <i class="bi bi-search me-1"></i>Rechercher
                            </button>
                        </div>
                        <input type="hidden" id="receiver_id" name="receiver_id" required>
                        <div id="search_results" class="list-group mt-2" style="display: none;"></div>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">Sujet</label>
                        <input type="text" class="form-control" id="subject" name="subject" required>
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="send_message" class="btn btn-primary">Envoyer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const receiverSearch = document.getElementById('receiver_search');
    const searchReceiverBtn = document.getElementById('searchReceiverBtn');
    const receiverId = document.getElementById('receiver_id');
    const searchResults = document.getElementById('search_results');
    const emojiButton = document.getElementById('emojiButton');
    const emojiPicker = document.getElementById('emojiPicker');
    const content = document.getElementById('content');
    const attachments = document.getElementById('attachments');
    const attachmentsList = document.getElementById('attachmentsList');
    const clearAttachments = document.getElementById('clearAttachments');
    let searchTimeout;

    // Gestion des emojis
    const emojis = ['😀', '😃', '😄', '😁', '😅', '😂', '🤣', '😊', '😇', '🙂', '🙃', '😉', '😌', '😍', '🥰', '😘', '😗', '😙', '😚', '😋', '😛', '😝', '😜', '🤪', '🤨', '🧐', '🤓', '😎', '🤩', '🥳', '😏', '😒', '😞', '😔', '😟', '😕', '🙁', '☹️', '😣', '😖', '😫', '😩', '🥺', '😢', '😭', '😤', '😠', '😡', '🤬', '🤯', '😳', '🥵', '🥶', '😱', '😨', '😰', '😥', '😓', '🤗', '🤔', '🤭', '🤫', '🤥', '😶', '😐', '😑', '😬', '🙄', '😯', '😦', '😧', '😮', '😲', '🥱', '😴', '🤤', '😪', '😵', '🤐', '🥴', '🤢', '🤮', '🤧', '😷', '🤒', '🤕', '🤑', '🤠', '😈', '👿', '👹', '👺', '🤡', '💩', '👻', '💀', '☠️', '👽', '👾', '🤖', '🎃', '😺', '😸', '😹', '😻', '😼', '😽', '🙀', '😿', '😾', '🤲', '👐', '🙌', '👏', '🤝', '👍', '👎', '👊', '✊', '🤛', '🤜', '🤞', '✌️', '🤟', '🤘', '👌', '🤌', '🤏', '👈', '👉', '👆', '🖕', '👇', '☝️'];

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

    function searchRecipients(query) {
        fetch(`search_users.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(users => {
                searchResults.innerHTML = '';
                if (users.length > 0) {
                    users.forEach(user => {
                        const item = document.createElement('a');
                        item.href = '#';
                        item.className = 'list-group-item list-group-item-action';
                        const email = user.email ? user.email : 'sans email';
                        item.textContent = `${user.username} (${email})`;
                        item.addEventListener('click', function(e) {
                            e.preventDefault();
                            receiverSearch.value = user.username;
                            receiverId.value = user.id;
                            searchResults.style.display = 'none';
                        });
                        searchResults.appendChild(item);
                    });
                    searchResults.style.display = 'block';
                } else {
                    searchResults.style.display = 'none';
                }
            })
            .catch(error => {
                console.error('Erreur lors de la recherche:', error);
                searchResults.style.display = 'none';
            });
    }

    // Recherche de destinataires (saisie)
    receiverSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();

        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(() => {
            searchRecipients(query);
        }, 300);
    });

    // Recherche au clic sur le bouton
    searchReceiverBtn.addEventListener('click', function() {
        clearTimeout(searchTimeout);
        const query = receiverSearch.value.trim();
        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }
        searchRecipients(query);
    });

    // Recherche à la touche Entrée
    receiverSearch.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchReceiverBtn.click();
        }
    });

    // Fermer les résultats de recherche lors du clic en dehors
    document.addEventListener('click', function(e) {
        if (!receiverSearch.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });

    // Gestion de la sélection multiple
    const selectAll = document.getElementById('selectAll');
    const messageCheckboxes = document.querySelectorAll('.message-checkbox');

    selectAll.addEventListener('change', function() {
        messageCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });

    // Mise à jour de la case à cocher "Tout sélectionner"
    messageCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            selectAll.checked = Array.from(messageCheckboxes).every(cb => cb.checked);
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 
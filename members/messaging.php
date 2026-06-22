<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    header('Location: /membre/connexion');
    exit();
}

// Récupérer les conversations de l'utilisateur
try {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               u.username, 
               u.avatar,
               u.is_online,
               m.content as last_message,
               m.created_at as last_message_date,
               (SELECT COUNT(*) FROM messages 
                WHERE conversation_id = c.id 
                AND receiver_id = ? 
                AND is_read = 0) as unread_count
        FROM conversations c
        JOIN users u ON (c.user1_id = u.id OR c.user2_id = u.id) AND u.id != ?
        JOIN messages m ON m.id = (
            SELECT id FROM messages 
            WHERE conversation_id = c.id 
            ORDER BY created_at DESC 
            LIMIT 1
        )
        WHERE c.user1_id = ? OR c.user2_id = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des conversations : " . $e->getMessage());
    $conversations = [];
}

// Récupérer les messages de la conversation actuelle
$current_conversation = isset($_GET['conversation']) ? (int)$_GET['conversation'] : null;
$messages = [];
$current_contact = null;

if ($current_conversation) {
    try {
        // Vérifier si l'utilisateur a accès à cette conversation
        $stmt = $pdo->prepare("
            SELECT * FROM conversations 
            WHERE id = ? AND (user1_id = ? OR user2_id = ?)
        ");
        $stmt->execute([$current_conversation, $_SESSION['user_id'], $_SESSION['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            // Récupérer les messages
            $stmt = $pdo->prepare("
                SELECT m.*, 
                       u.username,
                       u.avatar,
                       CASE WHEN m.sender_id = ? THEN 1 ELSE 0 END as is_sender
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE m.conversation_id = ?
                ORDER BY m.created_at ASC
            ");
            $stmt->execute([$_SESSION['user_id'], $current_conversation]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les informations du contact
            $stmt = $pdo->prepare("
                SELECT u.*, 
                       CASE WHEN ou.last_activity >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) 
                            THEN 1 ELSE 0 END as is_online
                FROM conversations c
                JOIN users u ON (c.user1_id = u.id OR c.user2_id = u.id) AND u.id != ?
                LEFT JOIN online_users ou ON u.id = ou.user_id
                WHERE c.id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $current_conversation]);
            $current_contact = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Marquer les messages comme lus
            $stmt = $pdo->prepare("
                UPDATE messages 
                SET is_read = 1 
                WHERE conversation_id = ? 
                AND receiver_id = ? 
                AND is_read = 0
            ");
            $stmt->execute([$current_conversation, $_SESSION['user_id']]);
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des messages : " . $e->getMessage());
    }
}

// Fonction pour formater la date
function formatDate($date) {
    $now = new DateTime();
    $messageDate = new DateTime($date);
    $diff = $now->diff($messageDate);
    
    if ($diff->days == 0) {
        return $messageDate->format('H:i');
    } elseif ($diff->days == 1) {
        return 'Hier';
    } elseif ($diff->days < 7) {
        return $messageDate->format('l');
    } else {
        return $messageDate->format('d/m/Y');
    }
}

// Fonction pour formater l'heure
function formatTime($date) {
    return (new DateTime($date))->format('H:i');
}

// Inclure le header
require_once '../includes/header.php';
?>

<!-- Ajout des fonctionnalités de messagerie avancées -->
<div class="container py-4">
    <div class="row">
        <!-- Liste des conversations -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Conversations</h5>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                        <i class="bi bi-plus-lg"></i> Nouveau
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($conversations as $conv): ?>
                            <a href="?conversation=<?php echo $conv['id']; ?>" 
                               class="list-group-item list-group-item-action <?php echo $conv['id'] == $current_conversation ? 'active' : ''; ?>">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $conv['avatar'] ?? 'assets/images/default-avatar.png'; ?>" 
                                         class="rounded-circle me-2" 
                                         width="40" 
                                         height="40" 
                                         alt="<?php echo htmlspecialchars($conv['username']); ?>">
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($conv['username']); ?></h6>
                                            <small class="text-muted"><?php echo formatDate($conv['last_message_date']); ?></small>
                                        </div>
                                        <p class="mb-0 text-truncate" style="max-width: 200px;">
                                            <?php echo htmlspecialchars($conv['last_message']); ?>
                                        </p>
                                    </div>
                                    <?php if ($conv['unread_count'] > 0): ?>
                                        <span class="badge bg-primary rounded-pill ms-2">
                                            <?php echo $conv['unread_count']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Zone de conversation -->
        <div class="col-md-8">
            <?php if ($current_conversation): ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <img src="<?php echo $current_contact['avatar'] ?? 'assets/images/default-avatar.png'; ?>" 
                                 class="rounded-circle me-2" 
                                 width="40" 
                                 height="40" 
                                 alt="<?php echo htmlspecialchars($current_contact['username']); ?>">
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($current_contact['username']); ?></h6>
                                <small class="text-muted">
                                    <?php echo $current_contact['is_online'] ? 'En ligne' : 'Hors ligne'; ?>
                                </small>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-link text-muted" data-bs-toggle="dropdown">
                                <i class="bi bi-three-dots-vertical"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#profileModal">
                                    <i class="bi bi-person me-2"></i>Voir le profil
                                </a></li>
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#blockModal">
                                    <i class="bi bi-slash-circle me-2"></i>Bloquer
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="bi bi-trash me-2"></i>Supprimer la conversation
                                </a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body chat-messages" style="height: 400px; overflow-y: auto;">
                        <?php foreach ($messages as $message): ?>
                            <div class="message <?php echo $message['is_sender'] ? 'sent' : 'received'; ?> mb-3">
                                <div class="message-content p-3 rounded-3 <?php echo $message['is_sender'] ? 'bg-primary text-white' : 'bg-light'; ?>">
                                    <?php echo nl2br(htmlspecialchars($message['content'])); ?>
                                    <div class="message-time small mt-1 <?php echo $message['is_sender'] ? 'text-white-50' : 'text-muted'; ?>">
                                        <?php echo formatTime($message['created_at']); ?>
                                        <?php if ($message['is_sender']): ?>
                                            <i class="bi bi-check2-all ms-1 <?php echo $message['is_read'] ? 'text-white' : 'text-white-50'; ?>"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <form id="messageForm" class="d-flex align-items-center">
                            <div class="flex-grow-1 me-2">
                                <textarea class="form-control" 
                                          id="messageInput" 
                                          rows="1" 
                                          placeholder="Tapez votre message..." 
                                          style="resize: none;"></textarea>
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-light" data-bs-toggle="tooltip" title="Joindre un fichier">
                                    <i class="bi bi-paperclip"></i>
                                </button>
                                <button type="button" class="btn btn-light" data-bs-toggle="tooltip" title="Envoyer un emoji">
                                    <i class="bi bi-emoji-smile"></i>
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-chat-dots display-1 text-muted"></i>
                    <h4 class="mt-3">Sélectionnez une conversation</h4>
                    <p class="text-muted">ou commencez une nouvelle discussion</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Nouveau message -->
<div class="modal fade" id="newMessageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nouveau message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="newMessageForm">
                    <div class="mb-3">
                        <label class="form-label">Destinataire</label>
                        <input type="text" class="form-control" id="recipientSearch" placeholder="Rechercher un utilisateur...">
                        <div id="searchResults" class="list-group mt-2" style="display: none;"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" id="newMessageContent" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="sendNewMessage">Envoyer</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Styles pour la messagerie */
.chat-messages {
    scroll-behavior: smooth;
}

.message {
    display: flex;
    margin-bottom: 1rem;
}

.message.sent {
    justify-content: flex-end;
}

.message.received {
    justify-content: flex-start;
}

.message-content {
    max-width: 70%;
    position: relative;
}

.message.sent .message-content {
    background-color: #007bff;
    color: white;
    border-radius: 1rem 1rem 0 1rem;
}

.message.received .message-content {
    background-color: #f8f9fa;
    border-radius: 1rem 1rem 1rem 0;
}

.message-time {
    font-size: 0.75rem;
    margin-top: 0.25rem;
}

/* Animation pour les nouveaux messages */
@keyframes slideIn {
    from {
        transform: translateY(20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.new-message {
    animation: slideIn 0.3s ease-out;
}

/* Style pour la zone de texte */
#messageInput {
    border-radius: 1.5rem;
    padding: 0.5rem 1rem;
    border: 1px solid #dee2e6;
}

#messageInput:focus {
    box-shadow: none;
    border-color: #80bdff;
}

/* Style pour les boutons */
.btn-group .btn {
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Style pour la liste des conversations */
.list-group-item {
    border-left: none;
    border-right: none;
    padding: 1rem;
}

.list-group-item:hover {
    background-color: #f8f9fa;
}

.list-group-item.active {
    background-color: #e9ecef;
    border-color: #dee2e6;
}

/* Style pour les badges de notification */
.badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Auto-resize du textarea
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    }

    // Gestion de la recherche de destinataires
    const recipientSearch = document.getElementById('recipientSearch');
    const searchResults = document.getElementById('searchResults');
    
    if (recipientSearch) {
        recipientSearch.addEventListener('input', function() {
            const query = this.value.trim();
            if (query.length < 2) {
                searchResults.style.display = 'none';
                return;
            }

            // Simuler une requête AJAX
            fetch(`/membre/recherche-utilisateurs?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(users => {
                    searchResults.innerHTML = '';
                    users.forEach(user => {
                        const item = document.createElement('a');
                        item.href = '#';
                        item.className = 'list-group-item list-group-item-action';
                        item.innerHTML = `
                            <div class="d-flex align-items-center">
                                <img src="${user.avatar || 'assets/images/default-avatar.png'}" 
                                     class="rounded-circle me-2" 
                                     width="32" 
                                     height="32">
                                <div>
                                    <h6 class="mb-0">${user.username}</h6>
                                    <small class="text-muted">${user.email}</small>
                                </div>
                            </div>
                        `;
                        item.addEventListener('click', function(e) {
                            e.preventDefault();
                            recipientSearch.value = user.username;
                            searchResults.style.display = 'none';
                        });
                        searchResults.appendChild(item);
                    });
                    searchResults.style.display = 'block';
                });
        });
    }

    // Gestion de l'envoi de messages
    const messageForm = document.getElementById('messageForm');
    if (messageForm) {
        messageForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (message) {
                // Simuler l'envoi du message
                const chatMessages = document.querySelector('.chat-messages');
                const newMessage = document.createElement('div');
                newMessage.className = 'message sent mb-3 new-message';
                newMessage.innerHTML = `
                    <div class="message-content p-3 rounded-3 bg-primary text-white">
                        ${message}
                        <div class="message-time small mt-1 text-white-50">
                            ${new Date().toLocaleTimeString()}
                            <i class="bi bi-check2-all ms-1"></i>
                        </div>
                    </div>
                `;
                chatMessages.appendChild(newMessage);
                chatMessages.scrollTop = chatMessages.scrollHeight;
                messageInput.value = '';
                messageInput.style.height = 'auto';
            }
        });
    }

    // Mise à jour automatique des messages
    function updateMessages() {
        if (window.location.search.includes('conversation=')) {
            fetch('/membre/obtenir-messages' + window.location.search)
                .then(response => response.json())
                .then(messages => {
                    // Mettre à jour l'affichage des messages
                });
        }
    }

    // Vérifier les nouveaux messages toutes les 5 secondes
    setInterval(updateMessages, 5000);

    // Marquer les messages comme lus lors du défilement
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.addEventListener('scroll', function() {
            if (this.scrollTop + this.clientHeight >= this.scrollHeight - 100) {
                // Marquer les messages comme lus
                fetch('/membre/marquer-messages-lus' + window.location.search, {
                    method: 'POST'
                });
            }
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?> 
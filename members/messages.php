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

// Traitement de l'envoi d'un nouveau message
if (isset($_POST['send_message'])) {
    try {
        $pdo->beginTransaction();

        // Insérer le message
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, subject, content)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $_POST['receiver_id'],
            $_POST['subject'],
            $_POST['content']
        ]);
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
        $_SESSION['success'] = "Message envoyé avec succès.";
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erreur lors de l'envoi du message : " . $e->getMessage());
        $_SESSION['error'] = "Une erreur est survenue lors de l'envoi du message.";
    }
}

// Mettre à jour le statut en ligne de l'utilisateur
try {
    $stmt = $pdo->prepare("
        INSERT INTO online_users (user_id, last_activity, ip_address)
        VALUES (?, NOW(), ?)
        ON DUPLICATE KEY UPDATE last_activity = NOW(), ip_address = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'], $_SERVER['REMOTE_ADDR']]);
} catch (PDOException $e) {
    error_log("Erreur lors de la mise à jour du statut en ligne : " . $e->getMessage());
}

// Récupérer les utilisateurs en ligne (activité dans les 5 dernières minutes)
try {
    $stmt = $pdo->prepare("
        SELECT u.username, u.profile_image, ou.last_activity
        FROM online_users ou
        JOIN users u ON ou.user_id = u.id
        WHERE ou.last_activity >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        AND ou.user_id != ?
        ORDER BY ou.last_activity DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $online_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des utilisateurs en ligne : " . $e->getMessage());
    $online_users = [];
}

// Traitement de la suppression d'un message
if (isset($_POST['delete_message'])) {
    try {
        $message_id = (int)$_POST['message_id'];
        $stmt = $pdo->prepare("
            DELETE FROM messages 
            WHERE id = ? AND (sender_id = ? OR receiver_id = ?)
        ");
        $stmt->execute([$message_id, $_SESSION['user_id'], $_SESSION['user_id']]);
        $_SESSION['success'] = "Message supprimé avec succès.";
    } catch (PDOException $e) {
        error_log("Erreur lors de la suppression du message : " . $e->getMessage());
        $_SESSION['error'] = "Une erreur est survenue lors de la suppression du message.";
    }
    header('Location: /membre/messages');
    exit();
}

// Traitement du marquage comme lu/non lu
if (isset($_POST['toggle_read'])) {
    try {
        $message_id = (int)$_POST['message_id'];
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = NOT is_read 
            WHERE id = ? AND receiver_id = ?
        ");
        $stmt->execute([$message_id, $_SESSION['user_id']]);
    } catch (PDOException $e) {
        error_log("Erreur lors du changement de statut de lecture : " . $e->getMessage());
    }
    header('Location: /membre/messages');
    exit();
}

// Récupérer les messages reçus et envoyés
try {
    // Messages reçus
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.username as sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.receiver_id = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $received_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Messages envoyés
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.username as receiver_name
        FROM messages m
        JOIN users u ON m.receiver_id = u.id
        WHERE m.sender_id = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $sent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer la liste des administrateurs pour le formulaire d'envoi
    $stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des messages : " . $e->getMessage());
    $received_messages = [];
    $sent_messages = [];
    $admins = [];
}

// Récupérer les messages liés à un article spécifique si demandé
$article_id = isset($_GET['article_id']) ? (int)$_GET['article_id'] : null;
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;

if ($article_id) {
    try {
        // Récupérer les informations de l'article
        $stmt = $pdo->prepare("
            SELECT title, admin_comment, status 
            FROM article_submissions 
            WHERE id = ?
        ");
        $stmt->execute([$article_id]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($article) {
            // Récupérer les messages liés à l'article
            $stmt = $pdo->prepare("
                SELECT m.*, 
                       u.username as sender_name,
                       u.profile_image as sender_image
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE m.article_id = ?
                ORDER BY m.created_at ASC
            ");
            $stmt->execute([$article_id]);
            $article_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la récupération des messages de l'article : " . $e->getMessage());
    }
}

// Définir le titre de la page
$pageTitle = "Messages";

// Définir le chemin de base pour les ressources
$base_path = '../../';

// Inclure le header
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Section Hero -->
<section class="hero py-5 position-relative overflow-hidden mt-5">
    <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10"></div>
    
    <div class="position-absolute rounded-circle bg-success opacity-10 animate-pulse" style="width: 300px; height: 300px; top: -100px; right: -100px; z-index: 1;"></div>
    <div class="position-absolute rounded-circle bg-primary opacity-10 animate-float" style="width: 200px; height: 200px; bottom: -50px; left: -50px; z-index: 1;"></div>
    
    <div class="container position-relative" style="z-index: 5;">
        <div class="row align-items-center">
            <div class="col-lg-7" data-aos="fade-right" data-aos-duration="800">
                <div class="hero-content p-4 p-md-5 bg-white bg-opacity-75 rounded-4 shadow-sm backdrop-blur">
                    <span class="badge bg-primary px-3 py-2 mb-3">Espace Communication</span>
                    <h1 class="display-4 fw-bold mb-3">
                        <span class="text-dark">Mes </span><span class="text-primary">Messages</span>
                    </h1>
                    <p class="lead text-muted mb-4">
                        Bienvenue dans l'espace de communication du Centre d'Études Pour l'Action Sociale (CEPAS). 
                        Cet espace est dédié à l'échange constructif sur les enjeux sociaux, économiques et politiques 
                        du Congo et de l'Afrique.
                    </p>
                    
                    <div class="alert alert-info mb-0">
                        <div class="d-flex">
                            <div class="me-3">
                                <i class="bi bi-info-circle-fill fs-4"></i>
                            </div>
                            <div>
                                <strong>Rappel :</strong> Dans le respect de notre mission de recherche et d'analyse sociale, 
                                les échanges doivent contribuer à une meilleure compréhension des dynamiques de développement 
                                en Afrique centrale.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-5 d-none d-lg-block" data-aos="fade-left" data-aos-delay="300">
                <div class="hero-image-container p-3 rounded-4 border border-2 border-primary border-opacity-25 position-relative animate-tilt">
                    <div class="position-absolute top-0 start-0 w-100 h-100 rounded-4" style="background: radial-gradient(circle at 30% 30%, rgba(0, 157, 61, 0.08) 0%, rgba(255, 255, 255, 0) 70%); z-index: -1;"></div>
                    <img src="../assets/images/message.png" class="img-fluid rounded-4 shadow-sm" alt="Message Congo-Afrique" style="max-height: 450px;">
                    <div class="position-absolute border border-2 border-dashed border-primary border-opacity-50 rounded-4 top-0 start-0 w-100 h-100" style="transform: translate(8px, 8px); z-index: -1;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Styles pour le hero et les animations -->
<style>
    /* Styles pour la section hero */
    .hero {
        min-height: 60vh;
        display: flex;
        align-items: center;
    }
    
    .backdrop-blur {
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
    }
    
    .hero-content {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        z-index: 10;
    }
    
    .hero-content:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
    }
    
    /* Animation pour l'image */
    .animate-tilt {
        transition: transform 0.5s ease;
    }
    
    .animate-tilt:hover {
        transform: perspective(1000px) rotateY(2deg) rotateX(1deg);
    }
    
    .hero-image-container img {
        transition: transform 0.3s ease;
    }
    
    .hero-image-container:hover img {
        transform: scale(1.02);
    }
    
    /* Animations des cercles décoratifs */
    .animate-pulse {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% {
            transform: scale(1);
            opacity: 0.1;
        }
        50% {
            transform: scale(1.05);
            opacity: 0.15;
        }
        100% {
            transform: scale(1);
            opacity: 0.1;
        }
    }
    
    .animate-float {
        animation: float 6s ease-in-out infinite;
    }
    
    @keyframes float {
        0% {
            transform: translateY(0px);
        }
        50% {
            transform: translateY(-20px);
        }
        100% {
            transform: translateY(0px);
        }
    }
    
    /* Styles pour les cartes */
    .card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    }
    
    .card-header {
        background-color: white;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        padding: 1.25rem 1.5rem;
    }
    
    .card-title {
        color: #009d3d;
        font-weight: 600;
        margin-bottom: 0;
    }
    
    .card-body {
        padding: 1.5rem;
    }
    
    /* Styles pour les tableaux */
    .table {
        border-collapse: separate;
        border-spacing: 0;
    }
    
    .table th {
        font-weight: 600;
        color: #495057;
        border-top: none;
        background-color: #f8f9fa;
        padding: 0.75rem 1rem;
    }
    
    .table td {
        padding: 1rem;
        vertical-align: middle;
        border-top: 1px solid rgba(0, 0, 0, 0.05);
    }
    
    .table tr:hover {
        background-color: rgba(0, 157, 61, 0.03);
    }
    
    /* Styles pour les badges */
    .badge {
        padding: 0.5em 0.75em;
        font-weight: 500;
        border-radius: 30px;
    }
    
    /* Styles pour les boutons */
    .btn {
        border-radius: 8px;
        padding: 0.5rem 1rem;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
        border-radius: 6px;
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
    
    /* Styles pour les alertes */
    .alert {
        border-radius: 12px;
        border: none;
        padding: 1rem 1.25rem;
    }
    
    /* Styles pour les utilisateurs en ligne */
    .list-group-item {
        border: none;
        border-radius: 8px;
        margin-bottom: 0.5rem;
        transition: all 0.3s ease;
    }
    
    .list-group-item:hover {
        background-color: rgba(0, 157, 61, 0.05);
        transform: translateX(5px);
    }
</style>

<!-- Ajouter la section des utilisateurs en ligne après la section hero -->
<div class="container mb-4">
    <div class="row">
        <div class="col-md-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Utilisateurs en ligne</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($online_users)): ?>
                        <div class="list-group">
                            <?php foreach ($online_users as $user): ?>
                                <div class="list-group-item d-flex align-items-center">
                                    <img src="<?php echo !empty($user['profile_image']) ? htmlspecialchars($user['profile_image']) : '/assets/images/default-avatar.png'; ?>" 
                                         class="rounded-circle me-2" 
                                         width="32" 
                                         height="32" 
                                         alt="<?php echo htmlspecialchars($user['username']); ?>">
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></div>
                                        <small class="text-muted">En ligne</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">Aucun utilisateur en ligne</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-9">
            <main class="container py-4">
                <div class="row">
                    <div class="col-md-12">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h1>Mes messages</h1>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                <i class="bi bi-plus-lg me-1"></i>Nouveau message
                            </button>
                        </div>
                        
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php 
                                echo $_SESSION['success'];
                                unset($_SESSION['success']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <?php 
                                echo $_SESSION['error'];
                                unset($_SESSION['error']);
                                ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Messages reçus -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Messages reçus</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($received_messages)): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>De</th>
                                                    <th>Sujet</th>
                                                    <th>Date</th>
                                                    <th>Statut</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($received_messages as $message): ?>
                                                    <tr class="<?php echo $message['is_read'] ? '' : 'table-warning'; ?>">
                                                        <td><?php echo htmlspecialchars($message['sender_name']); ?></td>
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
                                                            <a href="/membre/message/<?php echo $message['id']; ?>" class="btn btn-sm btn-info">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                            <a href="/membre/repondre/<?php echo $message['id']; ?>" class="btn btn-sm btn-primary">
                                                                <i class="bi bi-reply"></i>
                                                            </a>
                                                            <form method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce message ?');">
                                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                                <button type="submit" name="delete_message" class="btn btn-sm btn-danger">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                                <button type="submit" name="toggle_read" class="btn btn-sm btn-secondary">
                                                                    <i class="bi bi-<?php echo $message['is_read'] ? 'envelope' : 'envelope-fill'; ?>"></i>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted mb-0">Aucun message reçu</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Messages envoyés -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Messages envoyés</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($sent_messages)): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>À</th>
                                                    <th>Sujet</th>
                                                    <th>Date</th>
                                                    <th>Statut</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($sent_messages as $message): ?>
                                                    <tr>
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
                                                            <a href="/membre/message/<?php echo $message['id']; ?>" class="btn btn-sm btn-info">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted mb-0">Aucun message envoyé</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Section des messages liés à l'article -->
                        <?php if (isset($article)): ?>
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        Messages concernant l'article : "<?php echo htmlspecialchars($article['title']); ?>"
                                        <span class="badge bg-<?php 
                                            echo [
                                                'pending' => 'warning',
                                                'accepted' => 'success',
                                                'rejected' => 'danger',
                                                'published' => 'info'
                                            ][$article['status']] ?? 'secondary';
                                        ?>">
                                            <?php
                                            echo [
                                                'pending' => 'En attente',
                                                'accepted' => 'Accepté',
                                                'rejected' => 'Rejeté',
                                                'published' => 'Publié'
                                            ][$article['status']] ?? $article['status'];
                                            ?>
                                        </span>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($article['admin_comment'])): ?>
                                        <div class="admin-comment p-3 bg-light rounded mb-3">
                                            <h6 class="mb-2">Commentaire de l'administrateur :</h6>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($article['admin_comment'])); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($article_messages)): ?>
                                        <div class="messages-list">
                                            <?php foreach ($article_messages as $message): ?>
                                                <div class="message-item p-3 border-bottom <?php echo $message['sender_id'] === $_SESSION['user_id'] ? 'bg-light' : ''; ?>">
                                                    <div class="d-flex align-items-start">
                                                        <img src="<?php echo !empty($message['sender_image']) ? htmlspecialchars($message['sender_image']) : '/assets/images/default-avatar.png'; ?>" 
                                                             class="rounded-circle me-2" 
                                                             width="40" 
                                                             height="40" 
                                                             alt="<?php echo htmlspecialchars($message['sender_name']); ?>">
                                                        <div class="flex-grow-1">
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($message['sender_name']); ?></h6>
                                                                <small class="text-muted">
                                                                    <?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                                                                </small>
                                                            </div>
                                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['content'])); ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">Aucun message pour cet article.</p>
                                    <?php endif; ?>

                                    <!-- Formulaire pour répondre -->
                                    <form method="POST" action="" class="mt-3">
                                        <input type="hidden" name="article_id" value="<?php echo $article_id; ?>">
                                        <div class="mb-3">
                                            <label for="message_content" class="form-label">Votre réponse</label>
                                            <textarea class="form-control" id="message_content" name="content" rows="3" required></textarea>
                                        </div>
                                        <button type="submit" name="send_message" class="btn btn-primary">
                                            <i class="bi bi-send"></i> Envoyer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>

<!-- Modal Nouveau message -->
<div class="modal fade" id="newMessageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 bg-light">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-envelope-plus text-primary me-2"></i>
                    Nouveau message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="mb-4">
                        <label for="receiver_search" class="form-label">Destinataire</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0">
                                <i class="bi bi-person text-primary"></i>
                            </span>
                            <input type="text" class="form-control rounded-end" id="receiver_search" placeholder="Rechercher un utilisateur...">
                        </div>
                        <input type="hidden" id="receiver_id" name="receiver_id" required>
                        <div id="search_results" class="list-group mt-2 shadow-sm rounded-3" style="display: none;"></div>
                    </div>
                    <div class="mb-4">
                        <label for="subject" class="form-label">Sujet</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0">
                                <i class="bi bi-chat-left-text text-primary"></i>
                            </span>
                            <input type="text" class="form-control rounded-end" id="subject" name="subject" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="content" class="form-label">Message</label>
                        <div class="input-group">
                            <button type="button" class="btn btn-light border-0" id="emojiButton">
                                <i class="bi bi-emoji-smile text-primary"></i>
                            </button>
                            <textarea class="form-control" id="content" name="content" rows="5" required style="border-top-left-radius: 0; border-bottom-left-radius: 0;"></textarea>
                        </div>
                        <div id="emojiPicker" class="position-absolute bg-white border rounded-3 shadow-sm p-2" style="display: none; z-index: 1000; max-width: 300px; max-height: 200px; overflow-y: auto;">
                            <!-- Les emojis seront ajoutés ici dynamiquement -->
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Pièces jointes</label>
                        <div class="input-group">
                            <input type="file" class="form-control border-end-0" id="attachments" name="attachments[]" multiple>
                            <button type="button" class="btn btn-light border" id="clearAttachments">
                                <i class="bi bi-trash text-danger"></i>
                            </button>
                        </div>
                        <div id="attachmentsList" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light rounded-bottom">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i>
                        Annuler
                    </button>
                    <button type="submit" name="send_message" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i>
                        Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Réponse -->
<div class="modal fade" id="replyMessageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 bg-light">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-reply text-primary me-2"></i>
                    Répondre au message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/membre/repondre-message" enctype="multipart/form-data">
                <input type="hidden" name="message_id" id="reply_message_id">
                <div class="modal-body p-4">
                    <div class="mb-4">
                        <label class="form-label small fw-medium">Message original</label>
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted" id="original_sender"></small>
                                    <small class="text-muted" id="original_date"></small>
                                </div>
                                <p class="mb-0" id="original_content"></p>
                            </div>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="reply_content" class="form-label small fw-medium">Votre réponse</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0 align-self-start" style="height: 39px;">
                                <i class="bi bi-chat-text text-primary"></i>
                            </span>
                            <textarea class="form-control" id="reply_content" name="content" rows="5" required style="min-height: 120px;"></textarea>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-medium">Pièces jointes</label>
                        <div class="input-group">
                            <input type="file" class="form-control" name="attachments[]" multiple>
                            <button type="button" class="btn btn-outline-secondary" onclick="clearAttachments()">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                        <small class="text-muted">Vous pouvez joindre plusieurs fichiers (max 5MB par fichier)</small>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x me-1"></i> Annuler
                    </button>
                    <button type="submit" name="send_reply" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-send me-1"></i> Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const receiverSearch = document.getElementById('receiver_search');
    const receiverId = document.getElementById('receiver_id');
    const searchResults = document.getElementById('search_results');
    const emojiButton = document.getElementById('emojiButton');
    const emojiPicker = document.getElementById('emojiPicker');
    const content = document.getElementById('content');
    const attachments = document.getElementById('attachments');
    const attachmentsList = document.getElementById('attachmentsList');
    const clearAttachments = document.getElementById('clearAttachments');
    let searchTimeout;

    // Initialisation AOS pour les animations au scroll
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            once: false,
            offset: 100,
            easing: 'ease-in-out-cubic',
            mirror: true
        });
    }
    
    // Animation des cercles décoratifs
    const circles = document.querySelectorAll('.position-absolute.rounded-circle');
    circles.forEach((circle, index) => {
        if (index === 0) {
            circle.classList.add('animate-pulse');
        } else {
            circle.classList.add('animate-float');
        }
    });

    // Gestion de la recherche des utilisateurs
    receiverSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();

        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(() => {
            fetch(`/membre/recherche-utilisateurs?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(users => {
                    searchResults.innerHTML = '';
                    if (users.length > 0) {
                        users.forEach(user => {
                            const item = document.createElement('a');
                            item.href = '#';
                            item.className = 'list-group-item list-group-item-action';
                            const roleBadge = user.role === 'admin' ? 
                                '<span class="badge bg-primary ms-2">Admin</span>' : 
                                '<span class="badge bg-secondary ms-2">Membre</span>';
                            item.innerHTML = `${user.username}${roleBadge}`;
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
        }, 300);
    });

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

// Fonction pour mettre à jour la liste des utilisateurs en ligne
function updateOnlineUsers() {
    fetch('/membre/utilisateurs-en-ligne')
        .then(response => response.json())
        .then(data => {
            const onlineUsersList = document.querySelector('.list-group');
            if (data.length > 0) {
                onlineUsersList.innerHTML = data.map(user => `
                    <div class="list-group-item d-flex align-items-center">
                        <img src="${user.profile_image || '/assets/images/default-avatar.png'}" 
                             class="rounded-circle me-2" 
                             width="32" 
                             height="32" 
                             alt="${user.username}">
                        <div>
                            <div class="fw-bold">${user.username}</div>
                            <small class="text-muted">En ligne</small>
                        </div>
                    </div>
                `).join('');
            } else {
                onlineUsersList.innerHTML = '<p class="text-muted mb-0">Aucun utilisateur en ligne</p>';
            }
        })
        .catch(error => console.error('Erreur lors de la mise à jour des utilisateurs en ligne:', error));
}

// Mettre à jour la liste toutes les 30 secondes
setInterval(updateOnlineUsers, 30000);

// Animation pour l'image du hero
const heroImage = document.querySelector('.hero-image-container');
if (heroImage) {
    heroImage.addEventListener('mousemove', function(e) {
        const x = (window.innerWidth / 2 - e.pageX) / 50;
        const y = (window.innerHeight / 2 - e.pageY) / 50;
        
        const img = this.querySelector('img');
        if (img) {
            img.style.transform = `translateX(${x}px) translateY(${y}px)`;
        }
    });
    
    heroImage.addEventListener('mouseleave', function() {
        const img = this.querySelector('img');
        if (img) {
            img.style.transform = 'translateX(0) translateY(0)';
        }
    });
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

// Fonction pour ouvrir le modal de réponse
function openReplyModal(messageId, sender, date, content) {
    document.getElementById('reply_message_id').value = messageId;
    document.getElementById('original_sender').textContent = 'De : ' + sender;
    document.getElementById('original_date').textContent = date;
    document.getElementById('original_content').textContent = content;
    
    const replyModal = new bootstrap.Modal(document.getElementById('replyMessageModal'));
    replyModal.show();
}

// Fonction pour effacer les pièces jointes
function clearAttachments() {
    const fileInput = document.querySelector('input[type="file"]');
    fileInput.value = '';
}

// Ajouter les gestionnaires d'événements aux boutons de réponse
document.addEventListener('DOMContentLoaded', function() {
    const replyButtons = document.querySelectorAll('a[href^="/membre/repondre/"]');
    replyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const messageId = this.getAttribute('href').split('/').pop();
            const row = this.closest('tr');
            const sender = row.querySelector('td:first-child').textContent;
            const date = row.querySelector('td:nth-child(3)').textContent;
            const content = row.querySelector('td:nth-child(2)').textContent;
            
            openReplyModal(messageId, sender, date, content);
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?> 
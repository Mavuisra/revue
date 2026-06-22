<?php
// Configuration des notifications
define('NOTIFICATION_TYPES', [
    'success' => 'alert-success',
    'error' => 'alert-danger',
    'warning' => 'alert-warning',
    'info' => 'alert-info'
]);

// Fonction pour créer une notification
function createNotification($userId, $type, $message, $link = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, message, link, created_at, is_read)
        VALUES (?, ?, ?, ?, NOW(), 0)
    ");
    
    return $stmt->execute([$userId, $type, $message, $link]);
}

// Fonction pour marquer une notification comme lue
function markNotificationAsRead($notificationId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW()
        WHERE id = ?
    ");
    
    return $stmt->execute([$notificationId]);
}

// Fonction pour marquer toutes les notifications comme lues
function markAllNotificationsAsRead($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1, read_at = NOW()
        WHERE user_id = ? AND is_read = 0
    ");
    
    return $stmt->execute([$userId]);
}

// Fonction pour obtenir les notifications non lues
function getUnreadNotifications($userId, $limit = 5) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND is_read = 0
        ORDER BY created_at DESC
        LIMIT ?
    ");
    
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

// Fonction pour obtenir toutes les notifications
function getAllNotifications($userId, $limit = 20, $offset = 0) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $stmt->execute([$userId, $limit, $offset]);
    return $stmt->fetchAll();
}

// Fonction pour obtenir le nombre de notifications non lues
function getUnreadNotificationsCount($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0
    ");
    
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['count'];
}

// Fonction pour supprimer une notification
function deleteNotification($notificationId) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
    return $stmt->execute([$notificationId]);
}

// Fonction pour supprimer toutes les notifications d'un utilisateur
function deleteAllNotifications($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
    return $stmt->execute([$userId]);
}

// Fonction pour formater une notification pour l'affichage
function formatNotification($notification) {
    $type = NOTIFICATION_TYPES[$notification['type']] ?? 'alert-info';
    $icon = getNotificationIcon($notification['type']);
    
    return [
        'id' => $notification['id'],
        'type' => $type,
        'message' => $notification['message'],
        'link' => $notification['link'],
        'created_at' => formatDate($notification['created_at']),
        'is_read' => $notification['is_read'],
        'icon' => $icon
    ];
}

// Fonction pour obtenir l'icône correspondant au type de notification
function getNotificationIcon($type) {
    switch ($type) {
        case 'success':
            return 'bi-check-circle-fill';
        case 'error':
            return 'bi-x-circle-fill';
        case 'warning':
            return 'bi-exclamation-triangle-fill';
        case 'info':
            return 'bi-info-circle-fill';
        default:
            return 'bi-bell-fill';
    }
}

// Fonction pour envoyer une notification par email
function sendNotificationEmail($userId, $type, $message, $link = null) {
    global $pdo;
    
    // Récupérer l'email de l'utilisateur
    $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return false;
    }
    
    // Créer la notification dans la base de données
    createNotification($userId, $type, $message, $link);
    
    // Envoyer l'email
    $subject = "Nouvelle notification - " . SITE_NAME;
    $emailMessage = "
        <h2>Nouvelle notification</h2>
        <p>$message</p>
        " . ($link ? "<p><a href='$link'>Cliquez ici pour voir plus de détails</a></p>" : "") . "
        <p>Cordialement,<br>L'équipe " . SITE_NAME . "</p>
    ";
    
    return sendEmail($user['email'], $subject, $emailMessage);
}

// Fonction pour envoyer une notification en temps réel (WebSocket)
function sendRealtimeNotification($userId, $type, $message, $link = null) {
    // Implémenter la logique de notification en temps réel ici
    // Par exemple, utiliser Pusher ou Socket.io
    return true;
}

// Fonction pour nettoyer les anciennes notifications
function cleanOldNotifications($days = 30) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        DELETE FROM notifications 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    
    return $stmt->execute([$days]);
}

// Fonction pour obtenir les statistiques des notifications
function getNotificationStats($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
            SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as read
        FROM notifications 
        WHERE user_id = ?
    ");
    
    $stmt->execute([$userId]);
    return $stmt->fetch();
} 
<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Non autorisé']));
}

// Vérifier si les données sont reçues
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['call_id']) || !isset($data['offer'])) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Données manquantes']));
}

try {
    // Vérifier si l'appel existe et si l'utilisateur est l'appelant
    $stmt = $pdo->prepare("
        SELECT * FROM video_calls 
        WHERE id = ? AND caller_id = ? AND status = 'pending'
    ");
    $stmt->execute([$data['call_id'], $_SESSION['user_id']]);
    $call = $stmt->fetch();

    if (!$call) {
        throw new Exception('Appel non trouvé ou non autorisé');
    }

    // Sauvegarder l'offre dans la base de données
    $stmt = $pdo->prepare("
        INSERT INTO call_signals (call_id, sender_id, receiver_id, signal_type, signal_data, created_at)
        VALUES (?, ?, ?, 'offer', ?, NOW())
    ");
    $stmt->execute([
        $data['call_id'],
        $_SESSION['user_id'],
        $call['receiver_id'],
        json_encode($data['offer'])
    ]);

    // Envoyer l'offre au destinataire via WebSocket
    try {
        $ws = new WebSocket\Client("ws://localhost:8080");
        $ws->send(json_encode([
            'type' => 'offer',
            'call_id' => $data['call_id'],
            'from' => $_SESSION['user_id'],
            'to' => $call['receiver_id'],
            'offer' => $data['offer']
        ]));
        $ws->close();
    } catch (Exception $wsError) {
        error_log("Erreur WebSocket : " . $wsError->getMessage());
        // Ne pas échouer si le WebSocket n'est pas disponible, l'offre est déjà sauvegardée
    }

    echo json_encode([
        'success' => true,
        'message' => 'Offre envoyée avec succès'
    ]);

} catch (Exception $e) {
    error_log("Erreur lors de l'envoi de l'offre : " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 
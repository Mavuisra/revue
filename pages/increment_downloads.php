<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['article_id'])) {
    $article_id = (int)$_POST['article_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE article_submissions SET downloads = downloads + 1 WHERE id = ?");
        $stmt->execute([$article_id]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log("Erreur lors de l'incrémentation des téléchargements : " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Requête invalide']);
} 
<?php
require 'config.php';

if (!is_logged_in() || !isset($_POST['post_id']) || empty(trim($_POST['text']))) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO comments (user_id, post_id, text) VALUES (?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        $_POST['post_id'],
        trim($_POST['text'])
    ]);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}
?>
<?php
require 'config.php';

if (!is_logged_in() || !isset($_POST['post_id'], $_POST['reaction'])) {
    http_response_code(403);
    exit;
}

$post_id = (int)$_POST['post_id'];
$reaction = $_POST['reaction'] === 'like' ? 'like' : 'dislike';

$stmt = $pdo->prepare("SELECT id FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
if (!$stmt->fetch()) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare("
    DELETE FROM post_reactions 
    WHERE post_id = ? AND user_id = ? AND reaction = ?
");
$stmt->execute([$post_id, $_SESSION['user_id'], $reaction]);

if ($stmt->rowCount() === 0) {
    $stmt = $pdo->prepare("
        INSERT INTO post_reactions (post_id, user_id, reaction)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)
    ");
    $stmt->execute([$post_id, $_SESSION['user_id'], $reaction]);
}

$likes = $pdo->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ? AND reaction = 'like'");
$likes->execute([$post_id]);
$likes_count = $likes->fetchColumn();

$dislikes = $pdo->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ? AND reaction = 'dislike'");
$dislikes->execute([$post_id]);
$dislikes_count = $dislikes->fetchColumn();

header('Content-Type: application/json');
echo json_encode([
    'likes' => $likes_count,
    'dislikes' => $dislikes_count
]);
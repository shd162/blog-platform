<?php
require 'config.php';

if (!is_logged_in() || !isset($_POST['id'])) {
    header('Location: index.php');
    exit;
}

$post_id = (int)$_POST['id'];
$stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post || ($post['user_id'] != $_SESSION['user_id'] && !is_admin())) {
    header('Location: index.php');
    exit;
}

try {
    $images = $pdo->prepare("SELECT image_path FROM post_images WHERE post_id = ?");
    $images->execute([$post_id]);
    foreach ($images->fetchAll() as $image) {
        if (file_exists($image['image_path'])) {
             unlink($image['image_path']);
        }
    }
    $pdo->prepare("DELETE FROM post_images WHERE post_id = ?")->execute([$post_id]);
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM post_reactions WHERE post_id = ?")->execute([$post_id]);
    $pdo->prepare("DELETE FROM comments WHERE post_id = ?")->execute([$post_id]);
    $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$post_id]);
    $pdo->commit();
    header('Location: index.php?deleted=1');
    exit;
} catch (PDOException $e) {
    $pdo->rollBack();
    header('Location: index.php?error=delete_failed');
    exit;
}
?>
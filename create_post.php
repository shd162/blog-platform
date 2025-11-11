<?php
require 'config.php';

if (!is_logged_in()) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    if (empty($title) || empty($content)) {
        echo json_encode(['error' => 'Title and content are required']);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        $postStmt = $pdo->prepare("INSERT INTO posts (user_id, title, content) VALUES (?, ?, ?)");
        $postStmt->execute([$_SESSION['user_id'], $title, $content]);
        $post_id = $pdo->lastInsertId();    
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = 'uploads/posts/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $imageStmt = $pdo->prepare("INSERT INTO post_images (post_id, image_path) VALUES (?, ?)");
            
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_name = basename($_FILES['images']['name'][$key]);
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $new_file_name = uniqid() . '.' . $file_ext;
                    $upload_path = $upload_dir . $new_file_name;
                    
                    if (move_uploaded_file($tmp_name, $upload_path)) {
                        $imageStmt->execute([$post_id, $upload_path]);
                    }
                }
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'post_id' => $post_id]);
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}
?>
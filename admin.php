<?php
require 'config.php';

if (!is_admin()) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
 
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Недействительный CSRF-токен');
    }
    $user_id = (int)$_POST['delete_user'];
    if ($user_id != $_SESSION['user_id']) { 
        $user_stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $user_stmt->execute([$user_id]);
        $user = $user_stmt->fetch();
        if ($user && !empty($user['avatar']) && file_exists($user['avatar'])) {
            unlink($user['avatar']);
        }
        $posts_stmt = $pdo->prepare("SELECT id FROM posts WHERE user_id = ?");
        $posts_stmt->execute([$user_id]);
        $user_posts = $posts_stmt->fetchAll();
        
        foreach ($user_posts as $post) {
            $images_stmt = $pdo->prepare("SELECT image_path FROM post_images WHERE post_id = ?");
            $images_stmt->execute([$post['id']]);
            $post_images = $images_stmt->fetchAll();
            
            foreach ($post_images as $image) {
                if (file_exists($image['image_path'])) {
                    unlink($image['image_path']);
                }
            }
        }
        
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
    }
    header('Location: admin.php');
    exit;
}

$users = $pdo->query("SELECT * FROM users WHERE id != {$_SESSION['user_id']}")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Админ-панель</title>
    <link rel="stylesheet" href="style.css"> 
    <link rel="stylesheet" href="admin.css"> 
</head>
<body>
    <div class="navbar">
        <a href="index.php" class="nav-link">На главную</a>
        <a href="backup.php" class="nav-link">Резервное копирование</a>
        <a href="restore.php" class="nav-link">Восстановление</a>
        <a href="logout.php" class="nav-link">Выйти</a>
    </div>
    <div class="form-container">
        <h1>Админ-панель</h1>
        <div class="admin-panel">
            <h2>Пользователи</h2>
            <ul class="user-list">
                <?php foreach ($users as $user): ?>
                    <li>
                        <div class="user-info">
                            <?= htmlspecialchars($user['username']) ?> (<?= $user['role'] ?>)
                        </div>
                        <form method="POST" class="delete-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="delete_user" value="<?= $user['id'] ?>">
                            <button type="submit" class="delete-btn" onclick="return confirm('Удалить пользователя?')">
                                Удалить
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</body>
</html>

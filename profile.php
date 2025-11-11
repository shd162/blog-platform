<?php
require 'config.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_posts = get_user_posts($user_id);

if (isset($_GET['user_id']) && is_admin()) {
    $user_id = (int)$_GET['user_id'];
    $user_posts = get_user_posts($user_id);
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Мой профиль</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <a href="index.php" class="nav-link">На главную</a>
        <a href="logout.php" class="nav-link">Выйти</a>
    </div>

    <div class="profile-container">
        <h1 class="section-title"><?php echo isset($user) ? "Профиль: ".htmlspecialchars($user['username']) : "Мой профиль"; ?></h1>
        
        <div class="user-info">
            <h2>Мои данные</h2>
                <?php if (!empty($_SESSION['avatar'])): ?>
                    <div style="margin-bottom: 15px;">
                        <img src="<?= $_SESSION['avatar'] ?>" alt="Аватар" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover;">
                    </div>
                <?php endif; ?>
            <p><strong>Имя пользователя:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
            <p><strong>Роль:</strong> <?php echo htmlspecialchars($_SESSION['role']); ?></p>
        </div>
        <div class="user-info">
            <h2>Друзья</h2>
            <?php
                $friends_count = $pdo->prepare("
                SELECT COUNT(*) 
                FROM friends 
                WHERE (user_id = ? OR friend_id = ?) AND status = 'accepted'
                ");
                $friends_count->execute([$user_id, $user_id]);
                $friends_num = $friends_count->fetchColumn();
            ?>
            <p>Количество друзей: <?php echo $friends_num; ?></p>
            <a href="friends.php" class="button">Управление друзьями</a>
        </div>
        
        <div class="user-posts">
            <h2 class="section-title">Мои посты (<?php echo count($user_posts); ?>)</h2>
            
            <?php if (empty($user_posts)): ?>
                <p style="text-align: center; color: #6c757d; font-style: italic;">У вас пока нет постов</p>
            <?php else: ?>
                <?php foreach ($user_posts as $post): 
                    $images = $pdo->prepare("SELECT * FROM post_images WHERE post_id = ?");
                    $images->execute([$post['id']]);
                    $post_images = $images->fetchAll();
                    $likes = $pdo->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ? AND reaction = 'like'");
                    $likes->execute([$post['id']]);
                    $likes_count = $likes->fetchColumn();
                    $dislikes = $pdo->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ? AND reaction = 'dislike'");
                    $dislikes->execute([$post['id']]);
                    $dislikes_count = $dislikes->fetchColumn();
                    $comments_count = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                    $comments_count->execute([$post['id']]);
                    $comments_count = $comments_count->fetchColumn();
                ?>
                    <div class="post">
                        <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                        <p><?php echo htmlspecialchars($post['content']); ?></p>
                        
                        <?php if (!empty($post_images)): ?>
                            <div class="post-images">
                                <?php foreach ($post_images as $image): ?>
                                    <div class="post-image">
                                        <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Изображение поста"  class="post-image">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="post-stats">
                            <div class="stat-item likes">
                                <span>👍</span>
                                <span><?php echo $likes_count; ?> лайков</span>
                            </div>
                            <div class="stat-item dislikes">
                                <span>👎</span>
                                <span><?php echo $dislikes_count; ?> дизлайков</span>
                            </div>
                            <div class="stat-item comments">
                                <span>💬</span>
                                <span><?php echo $comments_count; ?> комментариев</span>
                            </div>
                        </div>
                        
                        <div class="post-actions">
                            <form method="POST" action="delete_post.php" class="delete-form">
                                <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="btn btn-secondary" onclick="return confirm('Удалить пост?')">Удалить</button>
                            </form>
                            <a href="index.php#post-<?php echo $post['id']; ?>" class="btn btn-secondary" style="text-decoration: none;">Перейти к посту</a>
                            <a href="edit_post.php?id=<?php echo $post['id']; ?>" class="btn btn-secondary" style="text-decoration: none;">Редактировать</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
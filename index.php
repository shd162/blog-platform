<?php
require 'config.php';
$sort = $_GET['sort'] ?? 'newest'; 
$query = "SELECT posts.*, users.username, 
          COUNT(DISTINCT likes.id) as likes_count
          FROM posts 
          JOIN users ON posts.user_id = users.id
          LEFT JOIN post_reactions as likes ON posts.id = likes.post_id AND likes.reaction = 'like'";
switch($sort) {
    case 'popular':
        $query .= " GROUP BY posts.id ORDER BY likes_count DESC";
        break;
    case 'oldest':
        $query .= " GROUP BY posts.id ORDER BY created_at ASC";
        break;
    default: 
        $query .= " GROUP BY posts.id ORDER BY created_at DESC";
}

$posts = $pdo->query($query)->fetchAll();
?>


<!DOCTYPE html>
<html>
<head>
    <title>Блог-платформа</title>
    <script src="main.js" defer></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <span class="logo-icon">📝</span>
                <span>БлогПлатформа</span>
            </div>
            <div class="nav-links">
                <?php if (is_logged_in()) { ?>
                    <?php if (is_admin()) { ?>
                        <a href="admin.php" class="nav-link">Админ-панель</a>
                    <?php } ?>
                    <button id="create-post-btn" class="nav-btn">Создать пост</button>
                    <a href="profile.php" class="profile-icon">
                        <?php if (!empty($_SESSION['avatar'])): ?>
                            <img src="<?= $_SESSION['avatar'] ?>" alt="Аватар" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            👤
                        <?php endif; ?>
                    </a>
                    <a href="logout.php" class="nav-link">Выйти</a>
                    <a href="friends.php" class="nav-link">Друзья</a>
                <?php } else { ?>
                    <a href="login.php" class="nav-link">Войти</a>
                    <a href="register.php" class="nav-link">Регистрация</a>
                <?php } ?>
            </div>
        </div>
    </nav>
    <header class="container page-header">
        <h1 class="page-title">Последние посты</h1>
        <p class="page-subtitle">Читайте, обсуждайте и делитесь своими мыслями</p>
    </header>
    <main class="container">
        <div class="posts-grid" id="posts">
            <?php 
            $posts = $pdo->query("
                SELECT posts.*, users.username,
                (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comments_count
                FROM posts 
                JOIN users ON posts.user_id = users.id
                ORDER BY posts.id DESC
            ")->fetchAll();
            
            foreach ($posts as $post) { 
                $images = $pdo->prepare("SELECT * FROM post_images WHERE post_id = ?");
                $images->execute([$post['id']]);
                $post_images = $images->fetchAll();
                $comments = $pdo->prepare("
                    SELECT comments.*, users.username 
                    FROM comments 
                    JOIN users ON comments.user_id = users.id
                    WHERE post_id = ?
                    ORDER BY created_at DESC
                ");
                $comments->execute([$post['id']]);
                $post_comments = $comments->fetchAll();
                $likes = $pdo->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ? AND reaction = 'like'");
                $likes->execute([$post['id']]);
                $likes_count = $likes->fetchColumn();

                $dislikes = $pdo->prepare("SELECT COUNT(*) FROM post_reactions WHERE post_id = ? AND reaction = 'dislike'");
                $dislikes->execute([$post['id']]);
                $dislikes_count = $dislikes->fetchColumn();

                if (is_logged_in()) {
                    $user_reaction = $pdo->prepare("SELECT reaction FROM post_reactions WHERE post_id = ? AND user_id = ?");
                    $user_reaction->execute([$post['id'], $_SESSION['user_id']]);
                    $reaction = $user_reaction->fetchColumn();
                }
            ?>
                <article class="post-card" data-post-id="<?php echo $post['id']; ?>">
                    <div class="post-header">
                        <h2 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h2>
                        <div class="post-author">
                            <span>Автор: <?php echo $post['username']; ?></span>
                        </div>
                    </div>
                    
                    <div class="post-content">
                        <p><?php echo htmlspecialchars($post['content']); ?></p>
                        
                        <?php if (!empty($post_images)): ?>
                            <div class="post-images">
                                <?php foreach ($post_images as $image): ?>
                                    <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Изображение поста" class="post-image">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="post-actions">
                        <div class="reactions">
                            <?php if (is_logged_in()) { ?>
                                <button class="reaction-btn like-btn <?= ($reaction === 'like') ? 'active like' : '' ?>" 
                                        data-post-id="<?= $post['id'] ?>">
                                    <span>👍</span>
                                    <span class="likes-count"><?= $likes_count ?></span>
                                </button>
                                <button class="reaction-btn dislike-btn <?= ($reaction === 'dislike') ? 'active dislike' : '' ?>" 
                                        data-post-id="<?= $post['id'] ?>">
                                    <span>👎</span>
                                    <span class="dislikes-count"><?= $dislikes_count ?></span>
                                </button>
                            <?php } else { ?>
                                <span class="reaction-btn">👍 <?= $likes_count ?></span>
                                <span class="reaction-btn">👎 <?= $dislikes_count ?></span>
                            <?php } ?>
                        </div>
                        
                        <?php if (is_logged_in()) { ?>
                            <button class="comment-btn add-comment-btn" data-post-id="<?= $post['id'] ?>">
                                <span>💬</span>
                                <span>Комментировать</span>
                            </button>
                        <?php } ?>
                        
                    </div>
                    
                    <div class="comments-section">
                        <button class="view-comments-btn" data-post-id="<?php echo $post['id']; ?>">
                            Комментарии (<?= $post['comments_count'] ?>)
                        </button>
                    </div>
                    <div id="comments-modal-<?php echo $post['id']; ?>" class="comments-modal">
                        <div class="modal-content">
                            <span class="close-comments-modal">&times;</span>
                            <h3>Комментарии к посту</h3>
                            <div class="comments-list" id="comments-list-<?php echo $post['id']; ?>">
                                <?php 
                                $comments->execute([$post['id']]);
                                foreach ($comments->fetchAll() as $comment) { ?>
                                    <div class="comment">
                                        <strong><?php echo htmlspecialchars($comment['username']); ?>:</strong>
                                        <p><?php echo htmlspecialchars($comment['text']); ?></p>
                                        <small><?php echo date('H:i d.m.Y', strtotime($comment['created_at'])); ?></small>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (is_logged_in() && ($_SESSION['user_id'] == $post['user_id'] || is_admin())) { ?>
                        <div class="post-actions">
                            <form method="POST" action="delete_post.php" class="delete-form">
                                <input type="hidden" name="id" value="<?= $post['id'] ?>">
                            </form>
                        </div>
                    <?php } ?>
                </article>
                <div class="modal" id="comment-modal-<?= $post['id'] ?>">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Добавить комментарий</h3>
                            <button class="close-btn">&times;</button>
                        </div>
                        <div class="modal-body">
                            <form class="comment-form" method="POST" action="add_comment.php">
                                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                <div class="form-group">
                                    <textarea name="text" class="form-textarea" placeholder="Ваш комментарий" required></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary close-comment">Отмена</button>
                                    <button type="submit" class="btn btn-primary">Отправить</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </main>
    <div class="modal" id="post-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Создать новый пост</h3>
                <button class="close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <form id="create-post-form" method="POST" action="create_post.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <input type="text" name="title" class="form-input" placeholder="Заголовок" required>
                    </div>
                    <div class="form-group">
                        <textarea name="content" class="form-textarea" placeholder="Текст поста" required></textarea>
                    </div>
                    
                    <div class="image-upload">
                        <label class="upload-label">
                            <span class="upload-icon">📷</span>
                            <span class="upload-text">Добавить изображения</span>
                            <input type="file" name="images[]" class="image-upload-input" multiple accept="image/*" style="display: none;">
                        </label>
                        <div class="image-preview-container"></div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary close-modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Опубликовать</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
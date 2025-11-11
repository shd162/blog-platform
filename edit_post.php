<?php
require 'config.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $post_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$post_id, $_SESSION['user_id']]);
    $post = $stmt->fetch();

    if (!$post) {
        header('Location: index.php');
        exit;
    }
    
    $images = $pdo->prepare("SELECT * FROM post_images WHERE post_id = ?");
    $images->execute([$post_id]);
    $post_images = $images->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['title'], $_POST['content'])) {
    $post_id = (int)$_POST['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$post_id, $_SESSION['user_id']]);
    $post = $stmt->fetch();

    if (!$post) {
        header('Location: index.php');
        exit;
    }
    
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    if (empty($title) || empty($content)) {
        echo json_encode(['error' => 'Title and content are required']);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        $updateStmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ?");
        $updateStmt->execute([$title, $content, $post_id]);
        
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
        
        if (!empty($_POST['delete_images'])) {
            $deleteStmt = $pdo->prepare("DELETE FROM post_images WHERE id = ? AND post_id = ?");
            foreach ($_POST['delete_images'] as $image_id) {
                $image_id = (int)$image_id;
                $imgStmt = $pdo->prepare("SELECT image_path FROM post_images WHERE id = ? AND post_id = ?");
                $imgStmt->execute([$image_id, $post_id]);
                $image = $imgStmt->fetch();
                
                if ($image && file_exists($image['image_path'])) {
                    unlink($image['image_path']);
                }
                
                $deleteStmt->execute([$image_id, $post_id]);
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true]);
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

if (!isset($post)) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Редактировать пост</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <span class="logo-icon">📝</span>
                <span>БлогПлатформа</span>
            </div>
            <div class="nav-links">
                <a href="index.php" class="nav-link">На главную</a>
                <a href="profile.php" class="nav-link">Мой профиль</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="form-container">
            <h1>Редактировать пост</h1>
            
            <form id="edit-post-form" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $post['id'] ?>">
                
                <div class="form-group">
                    <label for="title" class="form-label">Заголовок:</label>
                    <input type="text" id="title" name="title" class="form-input" 
                           value="<?= htmlspecialchars($post['title']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="content" class="form-label">Текст поста:</label>
                    <textarea id="content" name="content" class="form-textarea" rows="10" required><?= htmlspecialchars($post['content']) ?></textarea>
                </div>
                
                <?php if (!empty($post_images)): ?>
                <div class="form-group">
                    <label class="form-label">Текущие изображения:</label>
                    <div class="current-images">
                        <?php foreach ($post_images as $image): ?>
                        <div class="image-item">
                            <img src="<?= htmlspecialchars($image['image_path']) ?>" alt="Изображение" style="max-width: 200px; max-height: 150px;">
                            <label>
                                <input type="checkbox" name="delete_images[]" value="<?= $image['id'] ?>">
                                Удалить
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label class="form-label">Добавить новые изображения:</label>
                    <input type="file" name="images[]" multiple accept="image/*" class="form-input">
                    <small style="color: #666;">Можно выбрать несколько файлов</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    <a href="index.php" class="btn btn-secondary">Отмена</a>
                    <a href="delete_post.php?id=<?= $post['id'] ?>" class="btn btn-danger" 
                       onclick="return confirm('Вы уверены, что хотите удалить этот пост?')">Удалить пост</a>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.getElementById('edit-post-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        
        submitBtn.disabled = true;
        submitBtn.textContent = 'Сохранение...';
        
        fetch('edit_post.php', {
            method: 'POST',
            body: new FormData(this)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'index.php?edited=1';
            } else {
                alert(data.error || 'Ошибка при сохранении');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Произошла ошибка при отправке формы');
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    });
    </script>
</body>
</html>
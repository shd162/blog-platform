<?php
require 'config.php';


if (empty($_SESSION['captcha_register'])) {
    $_SESSION['captcha_register'] = generate_captcha();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = ($username === 'admin') ? 'admin' : 'user'; 
    $avatar_path = null;
    
 
    if (!isset($_POST['captcha']) || $_POST['captcha'] != $_SESSION['captcha_answer']) {
        $error = 'Неверный ответ на вопрос безопасности';
        $_SESSION['captcha_register'] = generate_captcha(); 
    } else {
        
        if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/avatars/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = basename($_FILES['avatar']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_file_name = uniqid() . '.' . $file_ext;
                $upload_path = $upload_dir . $new_file_name;
                
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
                    $avatar_path = $upload_path;
                }
            }
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, avatar) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $password, $role, $avatar_path]);
            
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
            $_SESSION['avatar'] = $avatar_path;
            
           
            unset($_SESSION['captcha_register']);
            unset($_SESSION['captcha_answer']);
            
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Имя пользователя уже занято';
            $_SESSION['captcha_register'] = generate_captcha();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h1>Регистрация</h1>
        <?php if (isset($error)): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        
        <form method="post" enctype="multipart/form-data">
            <input type="text" name="username" placeholder="Имя пользователя" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>" required>
            
            <input type="password" name="password" placeholder="Пароль" required>
            
            <input type="password" name="confirm_password" placeholder="Подтвердите пароль" required>
            
            <div style="margin: 15px 0;">
                <label>Аватарка (необязательно):</label>
                <input type="file" name="avatar" accept="image/*">
            </div>
            
         
            <div class="captcha-section" style="margin: 15px 0; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500;">
                    Вопрос безопасности:
                </label>
                <div style="font-size: 1.2rem; font-weight: bold; text-align: center; margin: 10px 0; padding: 10px; background: white; border-radius: 4px;">
                    Сколько будет <?= $_SESSION['captcha_register'] ?>?
                </div>
                <input type="number" name="captcha" placeholder="Введите ответ" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                <button type="button" onclick="refreshCaptcha()" style="margin-top: 8px; padding: 5px 10px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    🔄 Новый вопрос
                </button>
            </div>
            
            <button type="submit">Зарегистрироваться</button>
        </form>
        
        <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
    </div>

    <script>
    function refreshCaptcha() {
        fetch('refresh_captcha.php?type=register')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
    }
    </script>
</body>
</html>
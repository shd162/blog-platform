<?php
require 'config.php';


if (empty($_SESSION['captcha_login'])) {
    $_SESSION['captcha_login'] = generate_captcha();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    
    if (!isset($_POST['captcha']) || $_POST['captcha'] != $_SESSION['captcha_answer']) {
        $error = 'Неверный ответ на вопрос безопасности';
        $_SESSION['captcha_login'] = generate_captcha(); 
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; 
            $_SESSION['avatar'] = $user['avatar'];
            
            
            unset($_SESSION['captcha_login']);
            unset($_SESSION['captcha_answer']);
            
            header('Location: index.php');
            exit;
        }
        
        $error = 'Неверное имя пользователя или пароль';
        $_SESSION['captcha_login'] = generate_captcha(); 
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Вход</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-container">
        <h1>Вход</h1>
        <?php if (isset($error)): ?>
            <div class="error-message"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="post" class="auth-form">
            <div class="form-group">
                <label for="username">Имя пользователя</label>
                <input type="text" id="username" name="username" placeholder="Имя пользователя" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" placeholder="Пароль" required>
            </div>
            
            
            <div class="captcha-section" style="margin: 15px 0; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500;">
                    Вопрос безопасности:
                </label>
                <div style="font-size: 1.2rem; font-weight: bold; text-align: center; margin: 10px 0; padding: 10px; background: white; border-radius: 4px;">
                    Сколько будет <?= $_SESSION['captcha_login'] ?>?
                </div>
                <input type="number" name="captcha" placeholder="Введите ответ" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                <button type="button" onclick="refreshCaptcha()" style="margin-top: 8px; padding: 5px 10px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    🔄 Новый вопрос
                </button>
            </div>
            
            <button type="submit" class="auth-btn">Войти</button>
        </form>
        
        <div class="auth-link">
            Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
        </div>
    </div>

    <script>
    function refreshCaptcha() {
        fetch('refresh_captcha.php?type=login')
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
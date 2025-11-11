<?php
require 'config.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_friend'])) {
        $friend_id = (int)$_POST['add_friend'];
        
        $stmt = $pdo->prepare("SELECT id FROM friends WHERE user_id = ? AND friend_id = ?");
        $stmt->execute([$user_id, $friend_id]);
        
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$user_id, $friend_id]);
        }
        
        header('Location: friends.php');
        exit;
    }
    
    if (isset($_POST['accept_friend'])) {
        $friend_id = (int)$_POST['accept_friend'];
        
        $stmt = $pdo->prepare("UPDATE friends SET status = 'accepted' WHERE user_id = ? AND friend_id = ?");
        $stmt->execute([$friend_id, $user_id]);
        
        header('Location: friends.php');
        exit;
    }
    
    if (isset($_POST['reject_friend'])) {
        $friend_id = (int)$_POST['reject_friend'];
        
        $stmt = $pdo->prepare("DELETE FROM friends WHERE user_id = ? AND friend_id = ?");
        $stmt->execute([$friend_id, $user_id]);
        
        header('Location: friends.php');
        exit;
    }
    
    if (isset($_POST['remove_friend'])) {
        $friend_id = (int)$_POST['remove_friend'];
        
        $stmt = $pdo->prepare("DELETE FROM friends WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
        $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
        
        header('Location: friends.php');
        exit;
    }
}

$all_users = $pdo->query("SELECT id, username FROM users WHERE id != $user_id")->fetchAll();

$friends = $pdo->prepare("
    SELECT u.id, u.username 
    FROM users u 
    INNER JOIN friends f ON (f.user_id = u.id OR f.friend_id = u.id)
    WHERE (f.user_id = ? OR f.friend_id = ?) 
    AND f.status = 'accepted' 
    AND u.id != ?
");
$friends->execute([$user_id, $user_id, $user_id]);
$friends_list = $friends->fetchAll();

$incoming_requests = $pdo->prepare("
    SELECT u.id, u.username 
    FROM users u 
    INNER JOIN friends f ON f.user_id = u.id 
    WHERE f.friend_id = ? AND f.status = 'pending'
");
$incoming_requests->execute([$user_id]);
$incoming_list = $incoming_requests->fetchAll();

$outgoing_requests = $pdo->prepare("
    SELECT u.id, u.username 
    FROM users u 
    INNER JOIN friends f ON f.friend_id = u.id 
    WHERE f.user_id = ? AND f.status = 'pending'
");
$outgoing_requests->execute([$user_id]);
$outgoing_list = $outgoing_requests->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Друзья</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .friends-section {
            margin: 20px 0;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        
        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-radius: 4px;
        }
        
        .friend-actions {
            display: flex;
            gap: 5px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <a href="index.php" class = "nav-link">На главную</a>
        <a href="profile.php" class = "nav-link" >Мой профиль</a> 
        <a href="logout.php" class = "nav-link" >Выйти</a>
    </div>

    <div class="profile-container">
        <h1>Друзья</h1>
        
        <div class="friends-section">
            <h2>Мои друзья (<?php echo count($friends_list); ?>)</h2>
            <?php if (empty($friends_list)): ?>
                <p>У вас пока нет друзей</p>
            <?php else: ?>
                <?php foreach ($friends_list as $friend): ?>
                    <div class="user-item">
                        <span><?php echo htmlspecialchars($friend['username']); ?></span>
                        <div class="friend-actions">
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="remove_friend" value="<?php echo $friend['id']; ?>">
                                <button type="submit" class="btn" onclick="return confirm('Удалить из друзей?')">Удалить</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="friends-section">
            <h2>Запросы в друзья (<?php echo count($incoming_list); ?>)</h2>
            <?php if (empty($incoming_list)): ?>
                <p>Нет входящих запросов</p>
            <?php else: ?>
                <?php foreach ($incoming_list as $request): ?>
                    <div class="user-item">
                        <span><?php echo htmlspecialchars($request['username']); ?></span>
                        <div class="friend-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="accept_friend" value="<?php echo $request['id']; ?>">
                                <button type="submit" class="btn">Принять</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="reject_friend" value="<?php echo $request['id']; ?>">
                                <button type="submit" class="btn">Отклонить</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="friends-section">
            <h2>Исходящие запросы (<?php echo count($outgoing_list); ?>)</h2>
            <?php if (empty($outgoing_list)): ?>
                <p>Нет исходящих запросов</p>
            <?php else: ?>
                <?php foreach ($outgoing_list as $request): ?>
                    <div class="user-item">
                        <span><?php echo htmlspecialchars($request['username']); ?></span>
                        <span style="color: #666;">Ожидание ответа...</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="friends-section">
            <h2>Найти друзей</h2>
            <?php if (empty($all_users)): ?>
                <p>Нет пользователей для добавления в друзья</p>
            <?php else: ?>
                <?php foreach ($all_users as $user): 
                    $stmt = $pdo->prepare("
                        SELECT status, user_id FROM friends 
                        WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
                    ");
                    $stmt->execute([$user_id, $user['id'], $user['id'], $user_id]);
                    $relationship = $stmt->fetch();
                    $can_add = true;
                    $status_text = '';
                    if ($relationship) {
                        if ($relationship['status'] === 'accepted') {
                            $can_add = false;
                            $status_text = 'Уже в друзьях';
                        } elseif ($relationship['status'] === 'pending') {
                        if ($relationship['user_id'] == $user_id) {
                        $can_add = false;
                        $status_text = 'Запрос отправлен';
                        } else {
                        $can_add = false;
                        $status_text = 'Запрос получен';
                        }
                    }
                }
            ?>
            <div class="user-item">
                <span><?php echo htmlspecialchars($user['username']); ?></span>
                    <div class="friend-actions">
                        
                        <?php if ($can_add): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="add_friend" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn">Добавить в друзья</button>
                            </form>
                            <?php else: ?>
                                <span style="color: #666;"><?php echo $status_text; ?></span>
                            <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
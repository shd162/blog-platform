<?php
require 'config.php';

if (!is_admin()) {
    die('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['backup_file'])) {
    if ($_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['backup_file']['tmp_name'];
        $backupContent = file_get_contents($tmpName);
        
        try {

            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            $queries = explode(';', $backupContent);
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($queries as $query) {
                $query = trim($query);
                
                if (empty($query) || strpos($query, '--') === 0) {
                    continue;
                }
                
                try {
                    $pdo->exec($query);
                    $successCount++;
                } catch (PDOException $e) {
                    if (strpos($e->getMessage(), 'Duplicate entry') === false && 
                        strpos($e->getMessage(), 'already exists') === false) {
                        error_log("SQL Error: " . $e->getMessage() . " in query: " . $query);
                        $errorCount++;
                    } else {
                        $successCount++; 
                    }
                }
            }
            
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            $message = "Восстановление завершено. Успешных операций: $successCount";
            if ($errorCount > 0) {
                $message .= ", ошибок: $errorCount";
            }
            $messageType = "success";
            
        } catch (Exception $e) {
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            $message = "Ошибка при восстановлении: " . $e->getMessage();
            $messageType = "error";
        }
    } else {
        $message = "Ошибка загрузки файла";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Restore Database</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <a href="index.php" class="nav-link">На главную</a>
        <a href="admin.php" class="nav-link">Админ-панель</a>
        <a href="backup.php" class="nav-link">Бэкап</a>
    </div>
    
    <div class="form-container">
        <h1>Восстановление базы данных</h1>
        
        <?php if (isset($message)): ?>
            <div class="<?= $messageType === 'success' ? 'success-message' : 'error-message' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>
        
        <h2>Восстановить из бэкапа</h2>
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Выберите файл резервной копии (.sql):</label>
                <input type="file" name="backup_file" accept=".sql" required>
            </div>
            
            <div style="margin: 15px 0; padding: 10px; background: #ffeaa7; border-radius: 5px;">
                <strong>Внимание:</strong> Этот процесс заменит все текущие данные данными из бэкапа.
                Рекомендуется сделать резервную копию перед восстановлением.
            </div>
            
            <button type="submit" class="btn btn-danger" 
                    onclick="return confirm('ВНИМАНИЕ: Все текущие данные будут заменены данными из бэкапа! Продолжить?')">
                Восстановить базу данных
            </button>
        </form>
        
        <h2>Текущее состояние базы данных</h2>
        <?php
        try {
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            echo "<p>Таблиц в базе: " . count($tables) . "</p>";
            if (count($tables) > 0) {
                echo "<ul>";
                foreach ($tables as $table) {
                    $count = $pdo->query("SELECT COUNT(*) as cnt FROM `$table`")->fetch(PDO::FETCH_ASSOC);
                    echo "<li>$table: {$count['cnt']} записей</li>";
                }
                echo "</ul>";
            } else {
                echo "<p style='color: red;'>В базе данных нет таблиц!</p>";
            }
        } catch (Exception $e) {
            echo "<p>Ошибка получения информации: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>
</body>
</html>
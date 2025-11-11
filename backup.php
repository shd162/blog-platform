<?php
require 'config.php';

if (!is_admin()) {
    die('Access denied');
}

function createBackup($pdo, $backupPath) {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        $backupContent = "-- MySQL Backup\n";
        $backupContent .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        $backupContent .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
        
        foreach ($tables as $table) {

            $backupContent .= "--\n-- Table structure for table `$table`\n--\n";
            $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
            $backupContent .= "DROP TABLE IF EXISTS `$table`;\n";
            $backupContent .= $createTable['Create Table'] . ";\n\n";
            

            $backupContent .= "--\n-- Data for table `$table`\n--\n";
            
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($rows) > 0) {
                $columns = array_keys($rows[0]);
                
                foreach ($rows as $row) {
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } elseif (is_numeric($value)) {
                            $values[] = $value;
                        } else {
                            $values[] = $pdo->quote($value);
                        }
                    }
                    
                    $backupContent .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
                }
                $backupContent .= "\n";
            } else {
                $backupContent .= "-- No data for table `$table`\n\n";
            }
        }
        
        $backupContent .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        
        if (file_put_contents($backupPath, $backupContent) === false) {
            return false;
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Backup error: " . $e->getMessage());
        return false;
    }
}

function createSimpleBackup($pdo, $backupPath) {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        $backupContent = "-- Simple MySQL Backup\n";
        $backupContent .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        foreach ($tables as $table) {
            $backupContent .= "-- Table: $table\n";
            
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($rows) > 0) {
                foreach ($rows as $row) {
                    $columns = array_keys($row);
                    $values = [];
                    
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } elseif (is_numeric($value)) {
                            $values[] = $value;
                        } else {
                            $values[] = $pdo->quote($value);
                        }
                    }
                    
                    $backupContent .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $values) . ");\n";
                }
                $backupContent .= "\n";
            }
        }
        
        return file_put_contents($backupPath, $backupContent) !== false;
        
    } catch (Exception $e) {
        error_log("Backup error: " . $e->getMessage());
        return false;
    }
}

if (isset($_GET['action'])) {
    $backupDir = 'backups/';
    if (!file_exists($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    if ($_GET['action'] === 'backup') {
        $backupFile = $backupDir . 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        if (createBackup($pdo, $backupFile)) {
            $fileContent = file_get_contents($backupFile);
            $fileSize = filesize($backupFile);
            
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($backupFile) . '"');
            header('Content-Length: ' . $fileSize);
            readfile($backupFile);
            exit;
        } else {
            echo "Ошибка создания бэкапа";
        }
    } elseif ($_GET['action'] === 'backup_simple') {
        $backupFile = $backupDir . 'backup_simple_' . date('Y-m-d_H-i-s') . '.sql';
        
        if (createSimpleBackup($pdo, $backupFile)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($backupFile) . '"');
            readfile($backupFile);
            exit;
        } else {
            echo "Ошибка создания бэкапа";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Backup Database</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <a href="index.php" class="nav-link">На главную</a>
        <a href="admin.php" class="nav-link">Админ-панель</a>
    </div>
    
    <div class="form-container">
        <h1>Резервное копирование базы данных</h1>
        
        <div style="text-align: center; margin: 20px 0;">
            <a href="backup.php?action=backup" class="btn btn-secondary" style="margin: 10px;">
               бэкап 
            </a>
        </div>
        
        <h2>Информация о базе данных</h2>
        <?php
        try {
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            echo "<p>Таблиц в базе: " . count($tables) . "</p>";
            echo "<ul>";
            foreach ($tables as $table) {
                $count = $pdo->query("SELECT COUNT(*) as cnt FROM `$table`")->fetch(PDO::FETCH_ASSOC);
                echo "<li>$table: {$count['cnt']} записей</li>";
            }
            echo "</ul>";
            

            
        } catch (Exception $e) {
            echo "<p>Ошибка получения информации: " . $e->getMessage() . "</p>";
        }
        ?>
        
        <h2>Проверка существующих бэкапов</h2>
        <?php
        $backupDir = 'backups/';
        if (file_exists($backupDir)) {
            $backups = glob($backupDir . '*.sql');
            if (count($backups) > 0) {
                echo '<ul>';
                foreach ($backups as $backup) {
                    $fileSize = round(filesize($backup) / 1024, 2);
                    $fileName = basename($backup);
                    $fileDate = date('Y-m-d H:i:s', filemtime($backup));
                    
                    echo "<li style='margin: 10px 0; padding: 10px; background: #f8f9fa; border-radius: 5px;'>
                            <strong>$fileName</strong><br>
                            Размер: {$fileSize} KB<br>
                            Создан: $fileDate<br>
                            <a href='$backup' download class='btn' style='margin-top: 5px; margin-right: 5px;'>Скачать</a>
                            <a href='$backup' target='_blank' class='btn' style='margin-top: 5px;'>Просмотреть</a>
                          </li>";
                }
                echo '</ul>';
            } else {
                echo '<p>Резервные копии не найдены</p>';
            }
        } else {
            echo '<p>Директория backups не существует</p>';
        }
        ?>
    </div>
</body>
</html>
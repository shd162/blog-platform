<?php
require 'config.php';

header('Content-Type: application/json');

if (isset($_GET['type'])) {
    if ($_GET['type'] === 'register') {
        $_SESSION['captcha_register'] = generate_captcha();
    } elseif ($_GET['type'] === 'login') {
        $_SESSION['captcha_login'] = generate_captcha();
    }
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>
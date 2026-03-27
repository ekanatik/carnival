<?php
session_start();
session_destroy();
header("Location: index.php");
exit;

session_start();


    if (empty($_SESSION['token'])) {
        if (function_exists('mcrypt_create_iv')) {
            $_SESSION['token'] = bin2hex(mcrypt_create_iv(32, MCRYPT_DEV_URANDOM));
        } else {
        $_SESSION['token'] = bin2hex(openssl_random_pseudo_bytes(32));
        }
    }

    session_start();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die("Ошибка безопасности: неверный CSRF-токен");
        }
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

?>

<?php
session_start();

if ($_POST['login'] === 'admin' && $_POST['password'] === '12345') {
    $_SESSION['auth'] = true;
    $_SESSION['username'] = 'Администратор';
    header("Location: index.php");
} else {
    echo "Неверный логин или пароль!";
}
?>
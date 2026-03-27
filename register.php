<?php
session_start();
require 'db_connect.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if (empty($username)) {
        $errors['username'] = 'Введите имя пользователя';
    } elseif (strlen($username) < 3) {
        $errors['username'] = 'Имя должно быть не менее 3 символов';
    }

    if (empty($email)) {
        $errors['email'] = 'Введите email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Неверный формат email';
    }

    if (empty($password)) {
        $errors['password'] = 'Введите пароль';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Пароль должен быть не менее 6 символов';
    }

    if ($password !== $password_confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        if ($stmt->rowCount() > 0) {
            $errors['email'] = 'Email или имя пользователя уже заняты';
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$username, $email, $hashed_password]);

        $_SESSION['success'] = 'Регистрация прошла успешно! Теперь вы можете войти.';
        header('Location: login.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <div class="registration-form">
            <h2>Регистрация</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="error-message" style="color: red; margin-bottom: 15px;">
                    Пожалуйста, исправьте ошибки в форме
                </div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <div class="form-group">
                    <label for="username">Имя пользователя:</label>
                    <input type="text" id="username" name="username" 
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                    <?php if (isset($errors['username'])): ?>
                        <div class="error"><?= $errors['username'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    <?php if (isset($errors['email'])): ?>
                        <div class="error"><?= $errors['email'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password">Пароль:</label>
                    <input type="password" id="password" name="password">
                    <?php if (isset($errors['password'])): ?>
                        <div class="error"><?= $errors['password'] ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Подтвердите пароль:</label>
                    <input type="password" id="password_confirm" name="password_confirm">
                    <?php if (isset($errors['password_confirm'])): ?>
                        <div class="error"><?= $errors['password_confirm'] ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-submit">Зарегистрироваться</button>
            </form>

            <div style="margin-top: 15px; text-align: center;">
                Уже есть аккаунт? <a href="login.php">Войдите</a>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
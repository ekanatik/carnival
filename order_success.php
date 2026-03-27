<?php
session_start();
if (empty($_SESSION['order_success'])) {
    header("Location: cart.php");
    exit;
}

$message = $_SESSION['order_success'];
unset($_SESSION['order_success']);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заказ оформлен</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <main style="max-width: 800px; margin: 50px auto; text-align: center;">
        <h1>Спасибо за ваш заказ!</h1>
        <p style="font-size: 1.2em; margin: 20px 0;"><?= htmlspecialchars($message) ?></p>
        <a href="index.php" class="btn">Вернуться в магазин</a>
    </main>
    
    <?php include 'footer.php'; ?>
</body>
</html>
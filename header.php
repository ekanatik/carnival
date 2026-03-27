<?php 
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Карнавальные костюмы</title>
    <link rel="stylesheet" href="style.css">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png">
    <link rel="manifest" href="site.webmanifest">
</head>
<body>
    <?php if (isset($_SESSION['user'])): ?>
        <div class="user-info">
            <span>Вы вошли как: <?= htmlspecialchars($_SESSION['user']['username']) ?></span>
            <a href="logout.php">Выйти</a>
        </div>
    <?php else: ?>
        <div class="user-info">
            <a href="login.php">Войти</a>
            <span>|</span>
            <a href="register.php">Регистрация</a>
        </div>
    <?php endif; ?>
    <header>
        <div class="shop-logo">
            <img src="images/logo.png" alt="Иконка магазина" class="shop-icon">
            <span class="shop-caption">Европейские карнавальные костюмы</span>
        </div>
        <h1></h1>
        <div class="search-bar">
            <form action="search.php" method="get">
                <input type="text" name="query" placeholder="Поиск на Bambolo" 
                      value="<?= isset($_GET['query']) ? htmlspecialchars($_GET['query']) : '' ?>">
                <button type="submit" aria-label="Найти">🔍</button>
            </form>
        </div>
        <a href="cart.php" class="cart_in_head">Корзина</a>
    </header>
    <div class="catalog-links">
                <a href="index.php" class="catalog-link">ГЛАВНАЯ</a>
                <a href="catalog.php" class="catalog-link">КОСТЮМЫ</a>
            </div>
    <main></main>
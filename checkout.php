<?php
session_start();
require 'db_connect.php';

if (empty($_SESSION['cart'])) {
    $_SESSION['checkout_message'] = 'Ваша корзина пуста!';
    header("Location: cart.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $comment = trim($_POST['comment'] ?? '');
    
    $errors = [];
    if (empty($name)) $errors[] = 'Укажите ваше имя';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Укажите корректный email';
    if (empty($phone)) $errors[] = 'Укажите ваш телефон';
    if (empty($address)) $errors[] = 'Укажите адрес доставки';
    
    if (empty($errors)) {
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO orders (customer_name, email, phone, address, comment, total_amount, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'new', NOW())
            ");
            $stmt->execute([$name, $email, $phone, $address, $comment, $total]);
            $order_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, price, quantity, size_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($_SESSION['cart'] as $item) {
                $stmt->execute([
                    $order_id,
                    $item['id'],
                    $item['name'],
                    $item['price'],
                    $item['quantity'],
                    $item['size_id']
                ]);
            }
            $stmt = $pdo->prepare("
            UPDATE product_sizes SET quantity = quantity - ? WHERE product_id = ? and size_id = ?
        ");
        foreach ($_SESSION['cart'] as $item) {
            $stmt->execute([
                $item['quantity'],
                $item['id'],
                $item['size_id']
            ]);
        }
        $pdo->commit();

            unset($_SESSION['cart']);
            
            $_SESSION['order_success'] = "Заказ #$order_id успешно оформлен!";
            header("Location: order_success.php");

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Ошибка при оформлении заказа: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформление заказа</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    <main class="checkout-container">
        <div class="checkout-form">
            <h1>Оформление заказа</h1>
            
            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <div class="form-group">
                    <label for="name">ФИО*</label>
                    <input type="text" id="name" name="name" required 
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email*</label>
                    <input type="email" id="email" name="email" required 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="phone">Телефон*</label>
                    <input type="tel" id="phone" name="phone" required 
                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="address">Адрес доставки*</label>
                    <input type="text" id="address" name="address" required 
                           value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="comment">Комментарий к заказу</label>
                    <textarea id="comment" name="comment"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Подтвердить заказ</button>
            </form>
        </div>
        
        <div class="checkout-summary">
            <h2>Ваш заказ</h2>
            
            <?php foreach ($_SESSION['cart'] as $item): ?>
                <div class="cart-item">
                    <div>
                        <h3><?= htmlspecialchars($item['name']) ?></h3>
                        <div><?= $item['quantity'] ?> × <?= number_format($item['price'], 2) ?> руб.</div>
                    </div>
                    <div><?= number_format($item['price'] * $item['quantity'], 2) ?> руб.</div>
                </div>
            <?php endforeach; ?>
            
            <div class="cart-total">
                Итого: <?= number_format(array_reduce($_SESSION['cart'], fn($sum, $item) => $sum + ($item['price'] * $item['quantity']), 0), 2) ?> руб.
            </div>
        </div>
    </main>
    
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$total = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (isset($item['price']) && isset($item['quantity'])) {
            $total += (float)$item['price'] * (int)$item['quantity'];
        }
    }
}

if (isset($_POST['ajax_update'])) {
    $cart_key = $_POST['cart_key'];
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity > 0 && isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['quantity'] = $quantity;
        
        $subtotal = $_SESSION['cart'][$cart_key]['price'] * $quantity;
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += (float)$item['price'] * (int)$item['quantity'];
        }
        
        echo json_encode([
            'success' => true,
            'subtotal' => number_format($subtotal, 2),
            'total' => number_format($total, 2)
        ]);
        exit;
    }
    
    echo json_encode(['success' => false]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    
    <main class="cart-container">
        <h1>Ваша корзина</h1>
        
        <?php if (isset($_SESSION['cart_message'])): ?>
            <div class="alert"><?= $_SESSION['cart_message'] ?></div>
            <?php unset($_SESSION['cart_message']); ?>
        <?php endif; ?>
        
        <?php if (empty($_SESSION['cart'])): ?>
            <p>Ваша корзина пуста</p>
            <a href="index.php" class="btn">Продолжить покупки</a>
        <?php else: ?>
            <form id="cart-form" method="post" action="cart.php">
                <?php foreach ($_SESSION['cart'] as $cart_key => $item): ?>
                <div class="cart-item" data-cart-key="<?= $cart_key ?>">
                    <img src="<?= htmlspecialchars($item['image'] ?? 'images/no-image.jpg') ?>" 
                         alt="<?= htmlspecialchars($item['name']) ?>">
                    <div class="cart-item-info">
                        <h3><?= htmlspecialchars($item['name']) ?></h3>
                        <div class="price"><?= number_format($item['price'], 2) ?> руб. за шт.</div>
                        <a href="cart.php?remove=<?= $cart_key ?>">Удалить</a>
                    </div>
                    <div class="cart-item-size">
                        Размер: <?= htmlspecialchars($item['size_name'] ?? 'Не указан') ?>
                    </div>
                    <div class="cart-item-quantity">
                        <input type="number" class="quantity-input" 
                               name="quantity[<?= $cart_key ?>]" 
                               value="<?= $item['quantity'] ?>" min="1">
                    </div>
                    <div class="cart-item-subtotal" id="subtotal-<?= $cart_key ?>">
                        <?= number_format($item['price'] * $item['quantity'], 2) ?> руб.
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="cart-total" id="cart-total">
    Итого: <?= isset($total) ? number_format($total, 2) : '0.00' ?> руб.
</div>
                
                <div class="cart-actions">
                    <a href="cart.php?clear=1" class="btn">Очистить корзину</a>
                    <a href="checkout.php" class="btn btn-primary">Оформить заказ</a>
                </div>
            </form>
        <?php endif; ?>
    </main>
    
    <?php include 'footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const quantityInputs = document.querySelectorAll('.quantity-input');
            
            quantityInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const cartItem = this.closest('.cart-item');
                    const cartKey = cartItem.dataset.cartKey;
                    const quantity = this.value;
                    
                    const subtotalElement = document.getElementById(`subtotal-${cartKey}`);
                    subtotalElement.innerHTML = 'Обновление...';
                    
                    fetch('cart.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `ajax_update=1&cart_key=${encodeURIComponent(cartKey)}&quantity=${encodeURIComponent(quantity)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            subtotalElement.innerHTML = `${data.subtotal} руб.`;
                            document.getElementById('cart-total').innerHTML = `Итого: ${data.total} руб.`;
                            
                            // Показываем уведомление об успешном обновлении
                            showNotification('Количество обновлено');
                        } else {
                            subtotalElement.innerHTML = 'Ошибка';
                            showNotification('Ошибка обновления', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        subtotalElement.innerHTML = 'Ошибка';
                        showNotification('Ошибка соединения', 'error');
                    });
                });
            });
            
            function showNotification(message, type = 'success') {
                const notification = document.createElement('div');
                notification.className = `notification ${type}`;
                notification.textContent = message;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.remove();
                }, 3000);
            }
        });
    </script>

    <style>
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 4px;
            color: white;
            animation: slideIn 0.5s forwards;
            z-index: 1000;
        }
        
        .notification.success {
            background-color: #4CAF50;
        }
        
        .notification.error {
            background-color: #f44336;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</body>
</html>
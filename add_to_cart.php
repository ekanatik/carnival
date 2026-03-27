<?php
session_start();
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $size_id = isset($_POST['size_id']) ? (int)$_POST['size_id'] : null;
    
    if (!$size_id) {
        $_SESSION['cart_message'] = 'Пожалуйста, выберите размер!';
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT p.*, ps.size_id, s.name as size_name, ps.quantity as size_quantity
        FROM products p
        JOIN product_sizes ps ON p.id = ps.product_id
        JOIN sizes s ON ps.size_id = s.id
        WHERE p.id = ? AND ps.size_id = ?
    ");
    $stmt->execute([$product_id, $size_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $cart_key = $product_id . '_' . $size_id;
        
        if (isset($_SESSION['cart'][$cart_key])) {
            $_SESSION['cart'][$cart_key]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$cart_key] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'size_id' => $product['size_id'],
                'size_name' => $product['size_name'],
                'price' => $product['price'],
                'image' => $product['image_path'],
                'quantity' => 1
            ];
        }
        
        $_SESSION['cart_message'] = 'Товар добавлен в корзину!';
    } else {
        $_SESSION['cart_message'] = 'Товар или выбранный размер не найдены!';
    }
}

header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;
?>
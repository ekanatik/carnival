<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user']['is_admin']) || !$_SESSION['user']['is_admin']) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name']) && !isset($_POST['product_id'])) {
    $name = $_POST['name'];
    $category_id = (int)$_POST['category_id'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_path = $target_path;
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO products (name, category_id, price, description, image_path) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $category_id, $price, $description, $image_path]);
    
    $_SESSION['message'] = "Товар успешно добавлен!";
    header("Location: admin.php");
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product_sizes'])) {
    $product_id = (int)$_POST['product_id'];
    $selected_sizes = $_POST['sizes'] ?? [];
    
    try {

        $stmt = $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?");
        $stmt->execute([$product_id]);
        
        foreach ($selected_sizes as $size_id) {
            $quantity = (int)($_POST['quantity_' . $size_id] ?? 0);
            $stmt = $pdo->prepare("INSERT INTO product_sizes (product_id, size_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$product_id, $size_id, $quantity]);
        }
        
        $_SESSION['message'] = "Размеры товара успешно обновлены!";
    } catch (PDOException $e) {
        $_SESSION['message'] = "Ошибка при обновлении размеров товара: " . $e->getMessage();
    }
    header("Location: admin.php?tab=sizes");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category']) ) {
    $category_name = trim($_POST['category_name']);
    $category_display_name = trim($_POST['category_display_name']);
    
    if (!empty($category_name) && !empty($category_display_name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name, display_name) VALUES (?, ?)");
            $stmt->execute([$category_name, $category_display_name]);
            $_SESSION['message'] = "Категория успешно добавлена!";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Ошибка при добавлении категории: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "Оба названия категории должны быть заполнены!";
    }
    header("Location: admin.php?tab=categories");
    exit;
}

if (isset($_POST['save_edited_category'])) {
    $categoryId = $_POST['edit_category_id'];
    $newName = trim($_POST['edit_category_name']);
    $newDisplayName = trim($_POST['edit_category_display_name']);
    
    if (!empty($newName) && !empty($newDisplayName)) {
        // Обновление в базе данных
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, display_name = ? WHERE id = ?");
        $stmt->execute([$newName, $newDisplayName, $categoryId]);
        
        header("Location: admin.php?tab=categories");
        exit;
    }
}

if (isset($_GET['delete_category'])) {
    $category_id = (int)$_GET['delete_category'];
    
    try {

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $products_count = $stmt->fetchColumn();
        
        if ($products_count > 0) {
            $_SESSION['message'] = "Нельзя удалить категорию, в которой есть товары!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            $_SESSION['message'] = "Категория успешно удалена!";
        }
    } catch (PDOException $e) {
        $_SESSION['message'] = "Ошибка при удалении категории: " . $e->getMessage();
    }
    header("Location: admin.php?tab=categories");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    $name = $_POST['name'];
    $category_id = (int)$_POST['category_id'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        $file_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {

            $stmt = $pdo->prepare("SELECT image_path FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $old_image = $stmt->fetchColumn();
            
            if ($old_image && file_exists($old_image)) {
                unlink($old_image);
            }
            
            $image_path = $target_path;
            $stmt = $pdo->prepare("UPDATE products SET image_path = ? WHERE id = ?");
            $stmt->execute([$image_path, $product_id]);
        }
    }
    
    $stmt = $pdo->prepare("UPDATE products SET name = ?, category_id = ?, price = ?, description = ? WHERE id = ?");
    $stmt->execute([$name, $category_id, $price, $description, $product_id]);
    
    $_SESSION['message'] = "Товар успешно обновлен!";
    header("Location: admin.php");
    exit;
}

if (isset($_GET['delete_product'])) {
    $product_id = (int)$_GET['delete_product'];
    

    $stmt = $pdo->prepare("SELECT image_path FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $image_path = $stmt->fetchColumn();
    
    if ($image_path && file_exists($image_path)) {
        unlink($image_path);
    }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    
    $_SESSION['message'] = "Товар успешно удален!";
    header("Location: admin.php");
    exit;
}

if (isset($_GET['delete_product_reviews'])) {
    $product_id = (int)$_GET['delete_product_reviews'];
    
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE product_id = ?");
    $stmt->execute([$product_id]);
    
    $_SESSION['message'] = "Все отзывы к товару #$product_id удалены!";
    header("Location: admin.php?tab=reviews");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);
    
    $_SESSION['message'] = "Статус заказа #$order_id обновлен!";
    header("Location: admin.php?tab=orders");
    exit;
}

$edit_product = null;
if (isset($_GET['edit_product'])) {
    $product_id = (int)$_GET['edit_product'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $edit_product = $stmt->fetch();
}
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
$orders = $pdo->query("
    SELECT o.*, COUNT(oi.id) as items_count 
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
")->fetchAll();

$order_details = [];
if (isset($_GET['order_id'])) {
    $order_id = (int)$_GET['order_id'];
    $order_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $order_stmt->execute([$order_id]);
    $order_details = $order_stmt->fetch();
    
    if ($order_details) {
        $items_stmt = $pdo->prepare("
            SELECT oi.*, p.image_path, s.name as size_name 
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            LEFT JOIN sizes s ON oi.size_id = s.id

            WHERE oi.order_id = ?
        ");
        $items_stmt->execute([$order_id]);
        $order_details['items'] = $items_stmt->fetchAll();
    }
}
$reviews = $pdo->query("
    SELECT r.*, p.name as product_name, u.username as user_name 
    FROM reviews r
    LEFT JOIN products p ON r.product_id = p.id
    LEFT JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'])) {
    $review_id = $_POST['review_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE reviews SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $review_id]);
    
    $_SESSION['message'] = "Статус отзыва #$review_id обновлен!";
    header("Location: admin.php?tab=reviews");
    exit;
}

if (isset($_GET['delete_review'])) {
    $review_id = (int)$_GET['delete_review'];
    
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$review_id]);
    
    $_SESSION['message'] = "Отзыв успешно удален!";
    header("Location: admin.php?tab=reviews");
    exit;
}

$stmt = $pdo->query("SELECT * FROM sizes ORDER BY name");
$sizes = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_size'])) {
    $name = trim($_POST['size_name']);
    $description = trim($_POST['size_description'] ?? '');

    try {
        $stmt = $pdo->prepare("INSERT INTO sizes (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description]);
        $_SESSION['message'] = "Размер успешно добавлен!";
    } catch (PDOException $e) {
        $_SESSION['message'] = "Ошибка при добавлении размера: " . $e->getMessage();
    }
    header("Location: admin.php?tab=sizes");
    exit;
}

if (isset($_GET['delete_size'])) {
    $size_id = (int)$_GET['delete_size'];
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM product_sizes WHERE size_id = ?");
        $stmt->execute([$size_id]);
        $usage_count = $stmt->fetchColumn();
        if ($usage_count > 0) {
            $_SESSION['message'] = "Нельзя удалить размер, который используется в товарах!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM sizes WHERE id = ?");
            $stmt->execute([$size_id]);
            $_SESSION['message'] = "Размер успешно удален!";
        }
    } catch (PDOException $e) {
        $_SESSION['message'] = "Ошибка при удалении размера: " . $e->getMessage();
    }
    header("Location: admin.php?tab=sizes");
    exit;
}

$active_tab = $_GET['tab'] ?? 'products';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: 1px solid transparent;
            background-color: #f1f1f1;
            margin-right: 5px;
        }
        .tab:hover {
            background-color: #ddd;
        }
        .tab.active {
            background-color: #fff;
            border-color: #ddd #ddd #fff;
            border-bottom: 1px solid #fff;
            margin-bottom: -1px;
        }
        .tab-content {
            display: none;
            padding: 20px 0;
        }
        .tab-content.active {
            display: block;
        }
        .product-form {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #ddd;
            background-color: #f9f9f9;
        }
        .product-form div {
            margin-bottom: 15px;
        }
        .product-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .product-form input[type="text"],
        .product-form input[type="number"],
        .product-form select,
        .product-form textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .product-form textarea {
            height: 100px;
        }
        button, .btn {
            padding: 8px 15px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        button:hover, .btn:hover {
            background-color: #45a049;
        }
        .btn-cancel {
            background-color: #ccc;
            color: #333;
        }
        .btn-cancel:hover {
            background-color: #bbb;
        }
        .btn-delete {
            background-color: #f44336;
        }
        .btn-delete:hover {
            background-color: #d32f2f;
        }
        .product-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .product-card {
            border: 1px solid #ddd;
            padding: 15px;
            background-color: #fff;
            position: relative;
        }
        .product-img {
            max-width: 100%;
            height: auto;
            display: block;
            margin-bottom: 10px;
        }
        .product-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .current-image {
            margin-top: 10px;
        }
        .current-image img {
            max-width: 200px;
            max-height: 200px;
        }
        .alert {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .orders-list {
            margin-top: 20px;
        }
        .order-card {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #fff;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .order-id {
            font-weight: bold;
            font-size: 1.1em;
        }
        .order-status {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.9em;
        }
        .status-new {
            background-color: #d4edda;
            color: #155724;
        }
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        .status-shipped {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-delivered {
            background-color: #e2e3e5;
            color: #383d41;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .order-details {
            margin-top: 20px;
        }
        .customer-info, .order-items {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border: 1px solid #eee;
        }
        .order-items table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .order-items th, .order-items td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .order-items th {
            background-color: #f2f2f2;
        }
        .status-form {
            margin-top: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border: 1px solid #eee;
        }
        .review-card {
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #fff;
        }
        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .review-product {
            font-weight: bold;
            color: #4CAF50;
        }
        .review-user {
            color: #666;
        }
        .review-text {
            margin: 10px 0;
            padding: 10px;
            background-color: #f9f9f9;
            border-radius: 4px;
        }
        .review-rating {
            color: #FFA500;
            font-weight: bold;
        }
        .review-date {
            color: #999;
            font-size: 0.9em;
        }
        .review-status {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 0.9em;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Админ-панель</h1>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['message'] ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab <?= $active_tab === 'products' ? 'active' : '' ?>" onclick="location.href='admin.php?tab=products'">Товары</div>
            <div class="tab <?= $active_tab === 'orders' ? 'active' : '' ?>" onclick="location.href='admin.php?tab=orders'">Заказы</div>
            <div class="tab <?= $active_tab === 'categories' ? 'active' : '' ?>" onclick="location.href='admin.php?tab=categories'">Категории</div>
            <div class="tab <?= $active_tab === 'reviews' ? 'active' : '' ?>" onclick="location.href='admin.php?tab=reviews'">Отзывы</div>
            <div class="tab <?= $active_tab === 'sizes' ? 'active' : '' ?>" onclick="location.href='admin.php?tab=sizes'">Размеры</div>

        </div>
<div class="tab-content <?= $active_tab === 'products' ? 'active' : '' ?>">
    <h2><?= $edit_product ? 'Редактирование товара' : 'Добавление товара' ?></h2>
    
    <form class="product-form" method="post" enctype="multipart/form-data">
        <?php if ($edit_product): ?>
            <input type="hidden" name="product_id" value="<?= $edit_product['id'] ?>">
        <?php endif; ?>
        
        <div>
            <label>Название:</label>
            <input type="text" name="name" value="<?= $edit_product ? htmlspecialchars($edit_product['name']) : '' ?>" required>
        </div>
        
        <div>
            <label>Категория:</label>
            <select name="category_id" required>
                <option value="">-- Выберите категорию --</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>" 
                        <?= $edit_product && $edit_product['category_id'] == $category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['display_name']) ?> (<?= htmlspecialchars($category['name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Цена (руб):</label>
            <input type="number" name="price" step="0.01" min="0" value="<?= $edit_product ? htmlspecialchars($edit_product['price']) : '' ?>" required>
        </div>
        <div>
            <label>Описание:</label>
            <textarea name="description" rows="4"><?= $edit_product ? htmlspecialchars($edit_product['description']) : '' ?></textarea>
        </div>
        <div>
            <label>Изображение:</label>
            <input type="file" name="image" accept="image/*">
            <?php if ($edit_product && $edit_product['image_path']): ?>
                <div class="current-image">
                    <p>Текущее изображение:</p>
                    <img src="<?= $edit_product['image_path'] ?>">
                </div>
            <?php endif; ?>
        </div>
        <button type="submit"><?= $edit_product ? 'Обновить товар' : 'Добавить товар' ?></button>
        <?php if ($edit_product): ?>
            <a href="admin.php" class="btn btn-cancel">Отменить</a>
        <?php endif; ?>
    </form>
    <h2>Список товаров</h2>
    <div class="product-list">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <?php if ($product['image_path']): ?>
                    <img src="<?= $product['image_path'] ?>" alt="<?= $product['name'] ?>" class="product-img">
                <?php endif; ?>
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p>Категория: 
                    <?php 
                    $category_name = 'Неизвестная категория';
                    foreach ($categories as $cat) {
                        if ($cat['id'] == $product['category_id']) {
                            $category_name = htmlspecialchars($cat['display_name']);
                            break;
                        }
                    }
                    echo $category_name;
                    ?>
                </p>
                <p>Цена: <?= number_format($product['price'], 2) ?> руб.</p>
                <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                
                <div class="product-actions">
                    <a href="admin.php?tab=products&edit_product=<?= $product['id'] ?>" class="btn">Редактировать</a>
                    <a href="admin.php?tab=products&delete_product=<?= $product['id'] ?>" class="btn btn-delete" onclick="return confirm('Вы уверены, что хотите удалить этот товар?')">Удалить</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
        <div class="tab-content <?= $active_tab === 'orders' ? 'active' : '' ?>">
            <?php if (isset($_GET['order_id']) && $order_details): ?>
                <h2>Детали заказа #<?= $order_details['id'] ?></h2>
                <div class="order-details">
                    <div class="customer-info">
                        <h3>Информация о клиенте</h3>
                        <p><strong>Имя:</strong> <?= htmlspecialchars($order_details['customer_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($order_details['email']) ?></p>
                        <p><strong>Телефон:</strong> <?= htmlspecialchars($order_details['phone']) ?></p>
                        <p><strong>Адрес:</strong> <?= htmlspecialchars($order_details['address']) ?></p>
                        <?php if ($order_details['comment']): ?>
                            <p><strong>Комментарий:</strong> <?= htmlspecialchars($order_details['comment']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="order-items">
                        <h3>Товары в заказе</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Товар</th>
                                    <th>Изображение</th>
                                    <th>Цена</th>
                                    <th>Количество</th>
                                    <th>Сумма</th>
                                    <th>Размер</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_details['items'] as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                                        <td>
                                            <?php if ($item['image_path']): ?>
                                                <img src="<?= $item['image_path'] ?>" style="max-width: 50px;">
                                            <?php endif; ?>
                                        </td>
                                        <td><?= number_format($item['price'], 2) ?> руб.</td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td><?= number_format($item['price'] * $item['quantity'], 2) ?> руб.</td>
                                        <td><?= htmlspecialchars($item['size_name']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr>
                                    <td colspan="5" style="text-align: right;"><strong>Итого:</strong></td>
                                    <td><strong><?= number_format($order_details['total_amount'], 2) ?> руб.</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="status-form">
                        <h3>Изменить статус заказа</h3>
                        <form method="post">
                            <input type="hidden" name="order_id" value="<?= $order_details['id'] ?>">
                            <select name="status">
                                <option value="new" <?= $order_details['status'] === 'new' ? 'selected' : '' ?>>Новый</option>
                                <option value="processing" <?= $order_details['status'] === 'processing' ? 'selected' : '' ?>>В обработке</option>
                                <option value="shipped" <?= $order_details['status'] === 'shipped' ? 'selected' : '' ?>>Отправлен</option>
                                <option value="delivered" <?= $order_details['status'] === 'delivered' ? 'selected' : '' ?>>Доставлен</option>
                                <option value="cancelled" <?= $order_details['status'] === 'cancelled' ? 'selected' : '' ?>>Отменен</option>
                            </select>
                            <button type="submit">Обновить статус</button>
                        </form>
                    </div>
                    <div style="margin-top: 20px;">
                        <a href="admin.php?tab=orders" class="btn">← Вернуться к списку заказов</a>
                    </div>
                </div>
            <?php else: ?>
                <h2>Список заказов</h2>
                <div class="orders-list">
                    <?php if (empty($orders)): ?>
                        <p>Заказов пока нет.</p>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <span class="order-id">Заказ #<?= $order['id'] ?></span>
                                    <span class="order-status status-<?= $order['status'] ?>">
                                        <?php 
                                            $statuses = [
                                                'new' => 'Новый',
                                                'processing' => 'В обработке',
                                                'shipped' => 'Отправлен',
                                                'delivered' => 'Доставлен',
                                                'cancelled' => 'Отменен'
                                            ];
                                            echo $statuses[$order['status']];
                                        ?>
                                    </span>
                                </div>
                                <p><strong>Клиент:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
                                <p><strong>Дата:</strong> <?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></p>
                                <p><strong>Товаров:</strong> <?= $order['items_count'] ?></p>
                                <p><strong>Сумма:</strong> <?= number_format($order['total_amount'], 2) ?> руб.</p>
                                <div style="margin-top: 10px;">
                                    <a href="admin.php?tab=orders&order_id=<?= $order['id'] ?>" class="btn">Просмотреть детали</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
<div class="tab-content <?= $active_tab === 'sizes' ? 'active' : '' ?>">
    <h2>Управление размерами</h2>
    <form class="product-form" method="post">
        <h3>Добавить новый размер</h3>
        <div>
            <label>Обозначение размера (например, S, M, L):</label>
            <input type="text" name="size_name" maxlength="10" required>
        </div>
        <div>
            <label>Описание размера:</label>
            <input type="text" name="size_description">
        </div>
        <button type="submit" name="add_size">Добавить размер</button>
    </form>
    <h3>Доступные размеры</h3>
    <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th style="padding: 10px; border: 1px solid #ddd;">ID</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Размер</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Описание</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($sizes)): ?>
                <tr>
                    <td colspan="4" style="padding: 10px; text-align: center;">Размеров пока нет</td>
                </tr>
            <?php else: ?>
                <?php foreach ($sizes as $size): ?>
                    <tr>
                        <td style="padding: 10px; border: 1px solid #ddd;"><?= $size['id'] ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd;"><?= htmlspecialchars($size['name']) ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd;"><?= htmlspecialchars($size['description']) ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd;">
                            <a href="admin.php?tab=sizes&delete_size=<?= $size['id'] ?>" 
                               class="btn btn-delete" 
                               onclick="return confirm('Вы уверены, что хотите удалить этот размер?')">
                                Удалить
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <h3>Размеры товаров</h3>
    <form class="product-form" method="post">
        <div>
            <label>Выберите товар:</label>
            <select name="product_id" required>
                <option value="">-- Выберите товар --</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="size-selection">
            <label>Доступные размеры:</label>
            <?php foreach ($sizes as $size): ?>
                <div>
                    <input type="checkbox" name="sizes[]" value="<?= $size['id'] ?>" id="size_<?= $size['id'] ?>">
                    <label for="size_<?= $size['id'] ?>">
                        <?= htmlspecialchars($size['name']) ?> - <?= htmlspecialchars($size['description']) ?>
                    </label>
                    <input type="number" name="quantity_<?= $size['id'] ?>" min="0" placeholder="Количество" style="width: 80px; margin-left: 10px;">
                </div>
            <?php endforeach; ?>
        </div>
        
        <button type="submit" name="update_product_sizes">Обновить размеры товара</button>
    </form>
</div>
<div class="tab-content <?= $active_tab === 'categories' ? 'active' : '' ?>">
    <h2>Управление категориями</h2>
    
    <form class="product-form" method="post">
        <h3>Добавить новую категорию</h3>
        <div>
            <label>Системное название (англ., без пробелов):</label>
            <input type="text" name="category_name" required>
            <small>Используется в URL и для внутренних ссылок (например: "smartphones")</small>
        </div>
        <div>
            <label>Человекочитаемое название:</label>
            <input type="text" name="category_display_name" required>
            <small>Отображается пользователям (например: "Смартфоны и гаджеты")</small>
        </div>
        <button type="submit" name="add_category">Добавить категорию</button>
    </form>
    
    <h3>Список категорий</h3>
    <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th style="padding: 10px; border: 1px solid #ddd;">ID</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Системное название</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Отображаемое название</th>
                <th style="padding: 10px; border: 1px solid #ddd;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($categories)): ?>
                <tr>
                    <td colspan="4" style="padding: 10px; text-align: center;">Категорий пока нет</td>
                </tr>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td style="padding: 10px; border: 1px solid #ddd;"><?= $category['id'] ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd;"><?= htmlspecialchars($category['name']) ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd;"><?= htmlspecialchars($category['display_name'] ?? '—') ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd; white-space: nowrap;">
                            <button class="btn btn-edit" 
                                    onclick="openEditModal(
                                        '<?= $category['id'] ?>', 
                                        '<?= htmlspecialchars($category['name']) ?>', 
                                        '<?= htmlspecialchars($category['display_name'] ?? '') ?>'
                                    )">
                                Редактировать
                            </button>
                            <a href="admin.php?tab=categories&delete_category=<?= $category['id'] ?>"
                               class="btn btn-delete" 
                               onclick="return confirm('Вы уверены, что хотите удалить эту категорию?')">
                                Удалить
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div id="editCategoryModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3>Редактировать категорию</h3>
            <form method="post">
                <input type="hidden" id="edit_category_id" name="edit_category_id">
                <div>
                    <label>Системное название:</label>
                    <input type="text" id="edit_category_name" name="edit_category_name" required>
                </div>
                <div>
                    <label>Отображаемое название:</label>
                    <input type="text" id="edit_category_display_name" name="edit_category_display_name" required>
                </div>
                <button type="submit" name="save_edited_category" class="btn">Сохранить</button>
            </form>
        </div>
    </div>
</div>

<style>
    .btn {
        padding: 5px 10px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        font-size: 14px;
    }
    
    .btn-edit {
        background-color: #4CAF50;
        color: white;
    }
    
    .btn-delete {
        background-color: #f44336;
        color: white;
    }
    
    .modal {
        position: fixed;
        z-index: 1;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.4);
    }
    
    .modal-content {
        background-color: #fefefe;
        margin: 15% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 50%;
        max-width: 500px;
    }
    
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }
    
    .close:hover {
        color: black;
    }
</style>

<script>
    function openEditModal(id, name, displayName) {
        document.getElementById('edit_category_id').value = id;
        document.getElementById('edit_category_name').value = name;
        document.getElementById('edit_category_display_name').value = displayName;
        document.getElementById('editCategoryModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('editCategoryModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('editCategoryModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
</script>

         <div class="tab-content <?= $active_tab === 'reviews' ? 'active' : '' ?>">
            <h2>Управление отзывами</h2>
            
            <div class="reviews-list">
                <?php if (empty($reviews)): ?>
                    <p>Отзывов пока нет.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div>
                                    <span class="review-product"><?= htmlspecialchars($review['product_name']) ?></span>
                                    <span class="review-user"> от <?= htmlspecialchars($review['user_name']) ?></span>
                                </div>
                                <div>
                                    <span class="review-rating">Оценка: <?= $review['rating'] ?>/5</span>
                                    <span class="review-status status-<?= $review['status'] ?>">
                                        <?php 
                                            $statuses = [
                                                'pending' => 'На модерации',
                                                'approved' => 'Одобрен',
                                                'rejected' => 'Отклонен'
                                            ];
                                            echo $statuses[$review['status']];
                                        ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="review-text">
                                <?= nl2br(htmlspecialchars($review['text'])) ?>
                            </div>
                            
                            <div class="review-date">
                                Оставлен: <?= date('d.m.Y H:i', strtotime($review['created_at'])) ?>
                                <?php if ($review['updated_at'] !== $review['created_at']): ?>
                                    (изменен: <?= date('d.m.Y H:i', strtotime($review['updated_at'])) ?>)
                                <?php endif; ?>
                            </div>
                            
                            <div class="review-actions" style="margin-top: 15px; display: flex; gap: 10px; align-items: center;">
    <form method="post" style="display: inline-block;">
        <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
        <select name="status">
            <option value="pending" <?= $review['status'] === 'pending' ? 'selected' : '' ?>>На модерации</option>
            <option value="approved" <?= $review['status'] === 'approved' ? 'selected' : '' ?>>Одобрить</option>
            <option value="rejected" <?= $review['status'] === 'rejected' ? 'selected' : '' ?>>Отклонить</option>
        </select>
        <button type="submit" class="btn" style="padding: 5px 10px;">Обновить</button>
    </form>
    
    <a href="admin.php?tab=reviews&delete_review=<?= $review['id'] ?>" 
       class="btn btn-delete" 
       style="padding: 5px 10px;"
       onclick="return confirm('Удалить этот отзыв?')">
        Удалить
    </a>
    
    <a href="admin.php?tab=reviews&delete_product_reviews=<?= $review['product_id'] ?>" 
       class="btn btn-delete" 
       style="padding: 5px 10px; background-color: #dc3545;"
       onclick="return confirm('Вы уверены, что хотите удалить ВСЕ отзывы к этому товару?')">
        Удалить все к товару
    </a>
</div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
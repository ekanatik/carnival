<?php
session_start();
require 'db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int)$_GET['id'];

try {

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        $_SESSION['product_error'] = "Товар не найден";
        header("Location: index.php");
        exit;
    }

    $similar_stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE category = ? AND id != ?
        ORDER BY RAND() 
        LIMIT 4
    ");
    $similar_stmt->execute([$product['category'], $product_id]);
    $similar_products = $similar_stmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['product_error'] = "Ошибка загрузки товара";
    error_log("Product load error: " . $e->getMessage());
    header("Location: index.php");
    exit;
}

$size_stmt = $pdo->prepare("SELECT s.id, s.name, s.description, ps.quantity 
                           FROM product_sizes ps
                           JOIN sizes s ON ps.size_id = s.id
                               WHERE ps.product_id = ?");
$size_stmt->execute([$product['id']]);
$product['sizes'] = $size_stmt->fetchAll();

require 'header.php';
?>

<main class="product-page">

    <section class="product-details">
        <div class="product-gallery">
            <div class="main-image">
                <img src="<?= htmlspecialchars($product['image_path'] ?? 'images/no-image.jpg') ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>">
            </div>
        </div>

        <div class="product-info">
    <h1><?= htmlspecialchars($product['name']) ?></h1>

    <span>Артикул: <?= number_format($product['id']) ?></span>
    <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
    <td>Состав костюма: <?= htmlspecialchars(ucfirst($product['fabric'])) ?></td>
    
    <div class="product-meta">
        <span class="price">Цена: <?= number_format($product['price'], 2) ?> руб.</span>
    </div>
    
    <?php if (!empty($product['sizes'])): ?>
        <div class="product-sizes">
            <div class="size-badges">
            <strong>Доступные размеры:</strong>
                <?php foreach ($product['sizes'] as $size): ?>
                    <span class="size-badge" title="<?= htmlspecialchars($size['description']) ?>">
                        <?= htmlspecialchars($size['name']) ?>
                        <?php if ($size['quantity'] > 0): ?>
                            <span class="size-quantity">(<?= $size['quantity'] ?>)</span>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
   <?php endif; ?>

    <form method="post" action="add_to_cart.php">
        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
        
        <select name="size_id" required class="size-select">
            <option value="">Выберите размер</option>
            <?php foreach ($product['sizes'] as $size): ?>
                <?php if ($size['quantity'] > 0): ?>
                    <option value="<?= $size['id'] ?>">
                        <?= htmlspecialchars($size['name']) ?> 
                        (<?= $size['quantity'] ?> шт.)
                    </option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        
        <button type="submit" name="add_to_cart" class="details-btn">
            ДОБАВИТЬ В КОРЗИНУ
        </button>
    </form>
</div>                  
    </section>
    <h2>Отзывы</h2>
    <?php

    try {
        $reviews_stmt = $pdo->prepare("
            SELECT r.*, u.username 
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.product_id = ? AND r.status = 'approved'
            ORDER BY r.created_at DESC
        ");
        $reviews_stmt->execute([$product_id]);
        $reviews = $reviews_stmt->fetchAll();
        
        if (empty($reviews)) {
            echo '<p>Пока нет отзывов о этом товаре.</p>';
        } else {
            foreach ($reviews as $review) {
                echo '
                <div class="review-item">
                    <div class="review-header">
                        <span class="review-author">'.htmlspecialchars($review['username'] ?? 'Аноним').'</span>
                        <div class="review-rating">';
                
                for ($i = 1; $i <= 5; $i++) {
                    echo $i <= $review['rating'] ? '★' : '☆';
                }
                
                echo '</div>
                        <span class="review-date">'.date('d.m.Y', strtotime($review['created_at'])).'</span>
                    </div>
                    <div class="review-text">'.nl2br(htmlspecialchars($review['text'])).'</div>
                </div>';
            }
        }
    } catch (PDOException $e) {
        echo '<p class="error">Ошибка загрузки отзывов.</p>';
        error_log("Reviews load error: " . $e->getMessage());
    }
    ?>
    
    <div class="review-form">
        <h3>Оставить отзыв</h3>
        <form method="post" action="add_review.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <textarea name="review_text" placeholder="Ваш отзыв..." required></textarea>
            <div class="rating">
                <span>Оценка:</span>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>">
                    <label for="star<?= $i ?>"><?= $i ?> звезд</label>
                <?php endfor; ?>
            </div>
            <button type="submit">Отправить</button>
        </form>
    </div>
</div>
        
    </section>

    <?php if (!empty($similar_products)): ?>
    <section class="similar-products">
        <h2>Похожие товары</h2>
        <div class="products-grid">
            <?php foreach ($similar_products as $item): ?>
            <div class="product-card">
                <a href="product.php?id=<?= $item['id'] ?>">
                    <img src="<?= htmlspecialchars($item['image_path'] ?? 'images/no-image.jpg') ?>" 
                         alt="<?= htmlspecialchars($item['name']) ?>">
                </a>
                <h3><a href="product.php?id=<?= $item['id'] ?>"><?= htmlspecialchars($item['name']) ?></a></h3>
                <div class="price"><?= number_format($item['price'], 2) ?> руб.</div>
                
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php require 'footer.php'; ?>

<script>
document.querySelectorAll('.tab-link').forEach(link => {
    link.addEventListener('click', function() {
        document.querySelectorAll('.tab-link, .tab-content').forEach(el => {
            el.classList.remove('active');
        });
        
        this.classList.add('active');
        document.getElementById(this.dataset.tab).classList.add('active');
    });
});
</script>
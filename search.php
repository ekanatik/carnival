<?php
session_start();
require 'db_connect.php';

$search_query = '';
$results = [];
if (isset($_GET['query']) && !empty($_GET['query'])) {
    $search_query = trim($_GET['query']);
    try {
        $results= $pdo->query("SELECT * FROM products 
                              WHERE name LIKE '%$search_query%'");

        } catch (PDOException $e) {
        $_SESSION['search_error'] = "Ошибка поиска: " . $e->getMessage();
        error_log("Search error: " . $e->getMessage());
    }
}

require 'header.php';
?>

<main class="search-results">
    <h1>Результаты поиска</h1>
    <div class="search-form-container">
        <form action="search.php" method="get" class="search-form">
            <input type="text" name="query" 
                   value="<?= htmlspecialchars($search_query) ?>" 
                   placeholder="Введите название товара..." required>
            <button type="submit">Искать</button>
        </form>
    </div>

    <?php if (isset($_SESSION['search_error'])): ?>
        <div class="error-message"><?= $_SESSION['search_error'] ?></div>
        <?php unset($_SESSION['search_error']); ?>
    <?php endif; ?>

    <?php if (!empty($results)): ?>
        <div class="products-grid">
            <?php foreach ($results as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?= htmlspecialchars($product['image_path'] ?? 'images/no-image.jpg') ?>" 
                             alt="<?= htmlspecialchars($product['name']) ?>">
                    </div>
                    <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                    <div class="product-price"><?= number_format($product['price'], 2) ?> руб.</div>
                    <p><?= mb_substr(htmlspecialchars($product['description']), 0, 100) ?>...</p>
                    <a href="product.php?id=<?= $product['id'] ?>" class="details-btn-link">Подробнее</a>
                </div>
            <?php endforeach; ?>
            
        </div>
    <?php elseif (!empty($search_query)): ?>
        <p class="no-results">По запросу "<?= htmlspecialchars($search_query) ?>" ничего не найдено.</p>
    <?php else: ?>
        <p class="no-results">Введите поисковый запрос в поле выше.</p>
    <?php endif; ?>
</main>

<?php require 'footer.php'; ?>
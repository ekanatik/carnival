<?php
require 'db_connect.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY display_name")->fetchAll();

$sizes = $pdo->query("SELECT * FROM sizes ORDER BY name")->fetchAll();

$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : null;
$selected_sizes = isset($_GET['sizes']) ? $_GET['sizes'] : [];
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

$per_page = 6;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

$sql = "SELECT p.*, c.display_name as category_display_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 1=1";

$params = [];
$types = [];

if ($selected_category) {
    $sql .= " AND p.category_id = ?";
    $params[] = $selected_category;
    $types[] = PDO::PARAM_INT;
}

if ($search_query) {
    $sql .= " AND p.name LIKE ?";
    $params[] = "%$search_query%";
    $types[] = PDO::PARAM_STR;
}

$count_sql = "SELECT COUNT(*) FROM ($sql) AS total";
$count_stmt = $pdo->prepare($count_sql);
foreach ($params as $i => $param) {
    $count_stmt->bindValue($i+1, $param, $types[$i]);
}
$count_stmt->execute();
$total_products = $count_stmt->fetchColumn();

$sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$types[] = PDO::PARAM_INT;
$params[] = $offset;
$types[] = PDO::PARAM_INT;

$stmt = $pdo->prepare($sql);
foreach ($params as $i => $param) {
    $stmt->bindValue($i+1, $param, $types[$i]);
}
$stmt->execute();
$products = $stmt->fetchAll();

foreach ($products as &$product) {
    $size_stmt = $pdo->prepare("SELECT s.id, s.name, s.description, ps.quantity 
                               FROM product_sizes ps
                               JOIN sizes s ON ps.size_id = s.id
                               WHERE ps.product_id = ?");
    $size_stmt->execute([$product['id']]);
    $product['sizes'] = $size_stmt->fetchAll();
}
unset($product);

require 'header.php';
?>

<main>
    <section class="catalog-filters">
        <h2>Фильтры</h2>
        <form method="get" class="filter-form">
            <div class="filter-group">
                <h3>Категории</h3>
                <select name="category" class="filter-select">
                    <option value="">Все категории</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" 
                            <?= $selected_category == $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['display_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            
            <div class="filter-group">
                <h3>Поиск</h3>
                <input type="text" name="search" placeholder="Название товара..." 
                       value="<?= htmlspecialchars($search_query) ?>" class="filter-search">
            </div>
            
            <button type="submit" class="filter-submit">Применить фильтры</button>
            <a href="catalog.php" class="filter-reset">Сбросить все</a>
        </form>
    </section>
    
    <section class="products-section">
        <h2>Каталог товаров</h2>
        <?php if ($selected_category || !empty($selected_sizes) || $search_query): ?>
            <p class="active-filters">
                Активные фильтры: 
                <?php 
                $filters = [];
                if ($selected_category) {
                    foreach ($categories as $cat) {
                        if ($cat['id'] == $selected_category) {
                            $filters[] = "Категория: " . htmlspecialchars($cat['display_name']);
                            break;
                        }
                    }
                }
                if (!empty($selected_sizes)) {
                    $size_names = [];
                    foreach ($sizes as $size) {
                        if (in_array($size['id'], $selected_sizes)) {
                            $size_names[] = htmlspecialchars($size['name']);
                        }
                    }
                    $filters[] = "Размеры: " . implode(', ', $size_names);
                }
                if ($search_query) {
                    $filters[] = "Поиск: " . htmlspecialchars($search_query);
                }
                echo implode('; ', $filters);
                ?>
            </p>
        <?php endif; ?>
        
        <?php if (empty($products)): ?>
            <p class="no-products">Товары по выбранным критериям не найдены.</p>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if ($product['image_path']): ?>
                            <img src="<?= htmlspecialchars($product['image_path']) ?>" 
                                 alt="<?= htmlspecialchars($product['name']) ?>" 
                                 class="product-img">
                        <?php else: ?>
                            <img src="images/no-image.jpg" alt="Нет изображения" class="product-img">
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                        <div class="product-category"><?= htmlspecialchars($product['category_display_name']) ?></div>
                        <div class="product-price"><?= number_format($product['price'], 2) ?> руб.</div>
                        
                        <?php if (!empty($product['sizes'])): ?>
                            <div class="product-sizes">
                                <strong>Доступные размеры:</strong>
                                <div class="size-badges">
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
                        
                        <p class="product-description"><?= mb_substr(htmlspecialchars($product['description']), 0, 100) ?>...</p>
                    </div>
                    
                    <div class="product-actions">
                        <form method="post" action="add_to_cart.php" class="add-to-cart-form">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <?php if (!empty($product['sizes'])): ?>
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
                            <?php endif; ?>
                            <button type="submit" name="add_to_cart" class="details-btn">
                                В корзину
                            </button>
                        </form>
                        <a href="product.php?id=<?= $product['id'] ?>" class="details-btn-link">Подробнее</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="pagination">
                <?php
                $total_pages = ceil($total_products / $per_page);
                $query_string = '';
                if ($selected_category) $query_string .= '&category='.$selected_category;
                foreach ($selected_sizes as $size) $query_string .= '&sizes[]='.$size;
                if ($search_query) $query_string .= '&search='.urlencode($search_query);
                
                if ($page > 1): ?>
                    <a href="catalog.php?page=<?= $page - 1 ?><?= $query_string ?>" class="page-link">&laquo; Назад</a>
                <?php endif;
                
                for ($i = 1; $i <= $total_pages; $i++):
                    if ($i == $page): ?>
                        <span class="current-page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="catalog.php?page=<?= $i ?><?= $query_string ?>" class="page-link"><?= $i ?></a>
                    <?php endif;
                endfor;
                
                if ($page < $total_pages): ?>
                    <a href="catalog.php?page=<?= $page + 1 ?><?= $query_string ?>" class="page-link">Вперёд &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php
require 'footer.php';
?>
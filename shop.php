<?php
require_once 'includes/connection.php';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$selected_cat = isset($_GET['category']) && is_numeric($_GET['category']) ? (int)$_GET['category'] : 0;
$search = trim($_GET['search'] ?? '');

$sql = "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($selected_cat > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $selected_cat;
}

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop - MyShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <div class="row g-4">
        <!-- Sidebar Filters -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm p-3 mb-4">
                <h5 class="fw-bold mb-3">Search</h5>
                <form method="GET" action="shop.php">
                    <?php if ($selected_cat > 0): ?>
                        <input type="hidden" name="category" value="<?= $selected_cat ?>">
                    <?php endif; ?>
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Search items..." value="<?= e($search) ?>">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>
            </div>

            <div class="card border-0 shadow-sm p-3">
                <h5 class="fw-bold mb-3">Categories</h5>
                <div class="list-group list-group-flush">
                    <a href="shop.php" class="list-group-item list-group-item-action <?= $selected_cat === 0 ? 'active' : '' ?>">
                        All Categories
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="shop.php?category=<?= $cat['id'] ?>" 
                           class="list-group-item list-group-item-action <?= $selected_cat === (int)$cat['id'] ? 'active' : '' ?>">
                            <?= e($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h4 fw-bold mb-0">Catalog (<?= count($products) ?> items)</h2>
                <?php if ($selected_cat > 0 || $search !== ''): ?>
                    <a href="shop.php" class="btn btn-sm btn-outline-secondary">Reset Filters</a>
                <?php endif; ?>
            </div>

            <?php if (empty($products)): ?>
                <div class="alert alert-info">No products matched your filter criteria.</div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($products as $product): ?>
                        <div class="col-sm-6 col-md-4">
                            <div class="card h-100 product-card shadow-sm">
                                <img src="images/<?= e($product['image']) ?>" 
                                     onerror="this.src='https://placehold.co/400x300?text=Product'" 
                                     class="card-img-top product-img" 
                                     alt="<?= e($product['name']) ?>">
                                <div class="card-body d-flex flex-column">
                                    <span class="badge bg-secondary-subtle text-secondary align-self-start mb-2">
                                        <?= e($product['category_name']) ?>
                                    </span>
                                    <h5 class="card-title h6 fw-bold"><?= e($product['name']) ?></h5>
                                    <p class="card-text text-muted small flex-grow-1"><?= e($product['description']) ?></p>
                                    <div class="small text-muted mb-2">Stock: <?= (int)$product['stock'] ?></div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-primary fs-5">$<?= number_format($product['price'], 2) ?></span>
                                        <?php if ($product['stock'] > 0): ?>
                                            <form action="add_to_cart.php" method="POST">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <button type="submit" class="btn btn-dark btn-sm">
                                                    <i class="bi bi-cart-plus"></i> Add to Cart
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Out of Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="bg-dark text-light py-4 text-center">
    <div class="container">
        <p class="mb-0 small">&copy; <?= date('Y') ?> MyShop E-Commerce Project.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

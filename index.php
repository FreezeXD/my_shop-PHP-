<?php
require_once 'includes/connection.php';

$stmt = $pdo->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC 
    LIMIT 8
");
$featured_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyShop - Online Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<section class="hero-banner text-center">
    <div class="container">
        <h1 class="display-5 fw-bold mb-3">Quality Gear, Everyday Prices</h1>
        <p class="lead text-secondary mb-4">Explore electronics, apparel, and accessories delivered straight to your door.</p>
        <a href="shop.php" class="btn btn-primary btn-lg px-4">Browse All Products</a>
    </div>
</section>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h4 fw-bold mb-0">Latest Arrivals</h2>
        <a href="shop.php" class="text-decoration-none">View All <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="row g-4">
        <?php foreach ($featured_products as $product): ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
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
                        <p class="card-text text-muted small flex-grow-1">
                            <?= e(substr($product['description'], 0, 70)) ?>...
                        </p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="fw-bold text-primary fs-5">$<?= number_format($product['price'], 2) ?></span>
                            <?php if ($product['stock'] > 0): ?>
                                <form action="add_to_cart.php" method="POST">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" class="btn btn-dark btn-sm">
                                        <i class="bi bi-cart-plus"></i> Add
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
</div>

<footer class="bg-dark text-light py-4 text-center">
    <div class="container">
        <p class="mb-0 small">&copy; <?= date('Y') ?> MyShop E-Commerce Project. Built with PHP, PDO & Bootstrap 5.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/script.js"></script>
</body>
</html>

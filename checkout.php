<?php
require_once 'includes/connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    header("Location: shop.php");
    exit;
}

$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$products = $stmt->fetchAll();

$total = 0;
foreach ($products as $p) {
    $total += $p['price'] * $_SESSION['cart'][$p['id']];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['shipping_address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($address === '' || $phone === '') {
        $error = 'Please enter both shipping address and phone number.';
    } else {
        try {
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, phone) VALUES (?, ?, ?, ?)");
            $orderStmt->execute([$_SESSION['user_id'], $total, $address, $phone]);
            $order_id = $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)");
            $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

            foreach ($products as $p) {
                $qty = $_SESSION['cart'][$p['id']];
                $itemStmt->execute([$order_id, $p['id'], $qty, $p['price']]);
                $stockStmt->execute([$qty, $p['id'], $qty]);
                if ($stockStmt->rowCount() === 0) {
                    throw new Exception("Insufficient stock for " . $p['name']);
                }
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            $order_success = $order_id;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Order failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - MyShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <?php if (isset($order_success)): ?>
        <div class="card border-0 shadow-sm p-5 text-center mx-auto" style="max-width: 550px;">
            <i class="bi bi-check-circle-fill text-success display-1 mb-3"></i>
            <h2 class="fw-bold">Order Placed Successfully!</h2>
            <p class="text-muted">Your Order ID is <strong>#<?= (int)$order_success ?></strong>. Thank you for shopping with us.</p>
            <a href="shop.php" class="btn btn-primary mt-3">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm p-4">
                    <h4 class="fw-bold mb-3">Shipping Details</h4>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?= e($_SESSION['user_name']) ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" required placeholder="09-xxxxxxxxx">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Shipping Address</label>
                            <textarea name="shipping_address" rows="3" class="form-control" required placeholder="Street, Township, City"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100">Confirm Order ($<?= number_format($total, 2) ?>)</button>
                    </form>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm p-4">
                    <h5 class="fw-bold mb-3">Order Summary</h5>
                    <ul class="list-group list-group-flush mb-3">
                        <?php foreach ($products as $p): $qty = $_SESSION['cart'][$p['id']]; ?>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span><?= e($p['name']) ?> <small class="text-muted">x<?= $qty ?></small></span>
                                <span>$<?= number_format($p['price'] * $qty, 2) ?></span>
                            </li>
                        <?php endforeach; ?>
                        <li class="list-group-item d-flex justify-content-between px-0 fw-bold fs-5">
                            <span>Total</span>
                            <span class="text-primary">$<?= number_format($total, 2) ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

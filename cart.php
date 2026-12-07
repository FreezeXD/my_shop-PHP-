<?php
require_once 'includes/connection.php';

// Handle quantity update or removal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart']) && isset($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid] = $qty;
            }
        }
    } elseif (isset($_POST['remove_id'])) {
        $remove_id = (int)$_POST['remove_id'];
        unset($_SESSION['cart'][$remove_id]);
    }
    header("Location: cart.php");
    exit;
}

$cart_items = [];
$grand_total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = min($p['stock'], $_SESSION['cart'][$p['id']]);
        $_SESSION['cart'][$p['id']] = $qty;
        $subtotal = $p['price'] * $qty;
        $grand_total += $subtotal;
        $cart_items[] = [
            'product' => $p,
            'qty' => $qty,
            'subtotal' => $subtotal
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - MyShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <h2 class="h4 fw-bold mb-4">Your Shopping Cart</h2>

    <?php if (empty($cart_items)): ?>
        <div class="card border-0 shadow-sm p-5 text-center">
            <p class="text-muted mb-3">Your cart is currently empty.</p>
            <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
        </div>
    <?php else: ?>
        <form method="POST" action="cart.php">
            <div class="card border-0 shadow-sm mb-4">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th style="width: 130px;">Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): $p = $item['product']; ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="images/<?= e($p['image']) ?>" 
                                                 onerror="this.src='https://placehold.co/60x60?text=Img'" 
                                                 width="55" height="55" class="rounded object-fit-cover me-3">
                                            <div>
                                                <div class="fw-bold"><?= e($p['name']) ?></div>
                                                <small class="text-muted">Available: <?= (int)$p['stock'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>$<?= number_format($p['price'], 2) ?></td>
                                    <td>
                                        <input type="number" name="quantities[<?= $p['id'] ?>]" 
                                               value="<?= $item['qty'] ?>" min="1" max="<?= $p['stock'] ?>" 
                                               class="form-control form-control-sm">
                                    </td>
                                    <td class="fw-bold">$<?= number_format($item['subtotal'], 2) ?></td>
                                    <td>
                                        <button type="submit" name="remove_id" value="<?= $p['id'] ?>" class="btn btn-outline-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <button type="submit" name="update_cart" class="btn btn-outline-dark">
                    <i class="bi bi-arrow-clockwise"></i> Update Quantities
                </button>
                <div class="text-end">
                    <div class="fs-5 mb-2">Total: <span class="fw-bold text-primary">$<?= number_format($grand_total, 2) ?></span></div>
                    <a href="checkout.php" class="btn btn-success btn-lg">Proceed to Checkout</a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

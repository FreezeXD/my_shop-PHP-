<?php
require_once 'includes/connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if ($product && $product['stock'] > 0) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $current_qty = $_SESSION['cart'][$product_id] ?? 0;
        $new_qty = min($product['stock'], $current_qty + $quantity);
        $_SESSION['cart'][$product_id] = $new_qty;
    }
}

$redirect = $_SERVER['HTTP_REFERER'] ?? 'shop.php';
header("Location: $redirect");
exit;

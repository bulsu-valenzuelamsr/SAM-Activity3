<?php
session_start();

// Handle clear cart
if (isset($_GET['clear']) && $_GET['clear'] == 1) {
    $_SESSION['cart'] = [];
    header('Location: cart.php');
    exit;
}

$product_id = $_GET['product_id'] ?? null;
if (!$product_id) {
    header('Location: cart.php');
    exit;
}

// Handle remove item
if (isset($_GET['remove']) && $_GET['remove'] == 1) {
    unset($_SESSION['cart'][$product_id]);
    header('Location: cart.php');
    exit;
}

// Handle quantity change
$change = isset($_GET['change']) ? intval($_GET['change']) : 0;
if ($change != 0) {
    if (!isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] = 0;
    }
    
    $_SESSION['cart'][$product_id] += $change;
    
    // Remove item if quantity becomes 0 or negative
    if ($_SESSION['cart'][$product_id] <= 0) {
        unset($_SESSION['cart'][$product_id]);
    }
}

header('Location: cart.php');
exit; 
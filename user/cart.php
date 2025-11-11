<?php
session_start();
$cart = $_SESSION['cart'] ?? [];
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
$products = [];
foreach ($products_xml->product as $product) {
    $products[(string)$product['id']] = $product;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="cart-card p-4 mb-4">
                <h2 class="mb-4 brand">Your Cart</h2>
                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="text-center py-5">
                        <img src="https://img.icons8.com/ios-filled/100/6f4e37/coffee-to-go.png" alt="Empty Cart" class="empty-cart-illustration">
                        <h4 class="mb-3" style="color:#6f4e37;">Your cart is empty</h4>
                        <a href="product_list.php" class="btn btn-coffee btn-lg">Shop Now</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive mb-4">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th class="text-center">Image</th>
                                    <th>Product</th>
                                    <th class="text-center">Price</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-center">Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total = 0;
                                foreach ($_SESSION['cart'] as $product_id => $quantity): 
                                    $product = $products_xml->xpath("//product[@id='$product_id']")[0];
                                    $price = (float)$product->price;
                                    $subtotal = $price * $quantity;
                                    $total += $subtotal;
                                ?>
                                <tr style="height:120px;">
                                    <td class="text-center align-middle">
                                        <img src="/store/assets/images/<?= htmlspecialchars($product->image) ?>" 
                                             alt="<?= htmlspecialchars($product->name) ?>" 
                                             class="cart-img">
                                    </td>
                                    <td class="align-middle">
                                        <div class="fw-bold mb-1" style="font-size:1.15rem; color:#6f4e37;">
                                            <?= htmlspecialchars($product->name) ?>
                                        </div>
                                        <div class="text-muted small">₱<?= number_format($price, 2) ?> / <?= htmlspecialchars($product->unit) ?></div>
                                    </td>
                                    <td class="text-center align-middle">₱<?= number_format($price, 2) ?></td>
                                    <td class="text-center align-middle">
                                        <div class="input-group justify-content-center" style="width: 160px; margin:auto;">
                                            <button class="btn btn-outline-secondary btn-pill" onclick="updateQuantity(<?= $product_id ?>, -1)" <?= $quantity <= 1 ? 'disabled' : '' ?>>-</button>
                                            <input type="number" class="form-control text-center" value="<?= $quantity ?>" min="1" readonly>
                                            <button class="btn btn-outline-secondary btn-pill" onclick="updateQuantity(<?= $product_id ?>, 1)">+</button>
                                        </div>
                                    </td>
                                    <td class="text-center align-middle">
                                        <button class="btn btn-outline-danger btn-sm" style="font-size:1.2rem;" onclick="removeItem(<?= $product_id ?>)" title="Remove">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-trash" viewBox="0 0 16 16">
                                              <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5zm2.5.5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0V6zm3 .5a.5.5 0 0 1 .5-.5.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6z"/>
                                              <path fill-rule="evenodd" d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1 0-2h3.086a1 1 0 0 1 .707.293l.707.707h2.586l.707-.707A1 1 0 0 1 10.414 2H13.5a1 1 0 0 1 1 1zm-11 1v9a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4h-8z"/>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="row align-items-end g-4">
                        <div class="col-md-7">
                            <div class="cart-actions">
                                <a href="product_list.php" class="btn btn-secondary btn-lg" style="border-radius:24px; min-width:180px;">Continue Shopping</a>
                                <button class="btn btn-danger btn-lg" style="border-radius:24px; min-width:140px;" onclick="clearCart()">Clear Cart</button>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="summary-card ms-md-auto">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-semibold">Subtotal:</span>
                                    <span>₱<?= number_format($total, 2) ?></span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="total-label">Total:</span>
                                    <span class="total-value">₱<?= number_format($total, 2) ?></span>
                                </div>
                                <a href="checkout.php" class="btn btn-coffee w-100 btn-lg py-3" style="font-size:1.2rem;">Proceed to Checkout</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
function updateQuantity(productId, change) {
    window.location.href = `update_cart.php?product_id=${productId}&change=${change}`;
}

function removeItem(productId) {
    if (confirm('Are you sure you want to remove this item?')) {
        window.location.href = `update_cart.php?product_id=${productId}&remove=1`;
    }
}

function clearCart() {
    if (confirm('Are you sure you want to clear your cart?')) {
        window.location.href = 'update_cart.php?clear=1';
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

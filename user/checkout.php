<?php
session_start();
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}
$products_xml_path = __DIR__.'/../xml/products.xml';
$products_xml = simplexml_load_file($products_xml_path);
$products = [];
foreach ($products_xml->product as $product) {
    $products[(string)$product['id']] = $product;
}
$total = 0;
$items = [];
foreach ($cart as $id => $qty) {
    if (isset($products[$id])) {
        $product = $products[$id];
        $price = (float)$product->price;
        $subtotal = $qty * $price;
        $total += $subtotal;
        $items[] = [
            'id' => $id,
            'name' => (string)$product->name,
            'qty' => $qty,
            'price' => $price,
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
    <title>Checkout - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
    <script src="https://www.paypal.com/sdk/js?client-id=sb&currency=PHP"></script>
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center" style="background: none;">
    <div class="col-md-7 col-lg-6">
        <div class="card coffee-card p-4">
            <div class="text-center mb-3">
                <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img mb-2">
                <div class="brand mb-2">Cafe Joy</div>
                <h3 class="mb-3">Checkout</h3>
            </div>
            <h5 class="mb-3">Order Summary</h5>
            <ul class="list-group mb-3">
                <?php foreach ($items as $item): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?= htmlspecialchars($item['name']) ?> <span class="text-muted small">x <?= $item['qty'] ?></span></span>
                        <span>₱<?= number_format($item['subtotal'], 2) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex justify-content-between mb-2">
                <span class="fw-semibold">Subtotal:</span>
                <span>₱<?= number_format($total, 2) ?></span>
            </div>
            <hr>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="total-label">Total:</span>
                <span class="total-value">₱<?= number_format($total, 2) ?></span>
            </div>
            <div id="paypal-button-container" class="mb-3"></div>
            <a href="cart.php" class="btn btn-coffee btn-lg w-100 mt-3 d-flex align-items-center justify-content-center" style="border-radius: 24px; font-weight: 600;">
                <span class="me-2">&#8592;</span> Back to Cart
            </a>
            <div id="checkout-success" class="alert alert-success mt-3 d-none">Payment successful! Thank you for your order.</div>
            <div id="loading-overlay" class="position-fixed top-0 start-0 w-100 h-100 d-none" style="background: rgba(0,0,0,0.5); z-index: 9999;">
                <div class="position-absolute top-50 start-50 translate-middle text-center text-white">
                    <div class="spinner-border mb-2" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div>Processing your order...</div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Error Toast for Checkout -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
  <div id="checkoutErrorToast" class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="checkoutErrorToastBody">
        <!-- Error message will be set by JS -->
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>
<script>
function showCheckoutErrorToast(message) {
    var toastBody = document.getElementById('checkoutErrorToastBody');
    toastBody.textContent = message;
    var toast = new bootstrap.Toast(document.getElementById('checkoutErrorToast'), { autohide: true, delay: 3500 });
    toast.show();
}
paypal.Buttons({
    style: {
        color: 'gold',
        shape: 'pill',
        label: 'pay',
        layout: 'vertical'
    },
    createOrder: function(data, actions) {
        return actions.order.create({
            purchase_units: [{
                amount: {
                    value: '<?= number_format($total, 2, '.', '') ?>',
                    currency_code: 'PHP'
                }
            }]
        });
    },
    onApprove: function(data, actions) {
        // Show loading overlay
        document.getElementById('loading-overlay').classList.remove('d-none');
        
        return actions.order.capture().then(function(details) {
            // Send order details to server for transaction logging
            fetch('paypal_success.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    items: <?php echo json_encode($items); ?>,
                    total: '<?= number_format($total, 2, '.', '') ?>',
                    username: <?= json_encode($_SESSION['username'] ?? 'guest') ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'thank_you.php';
                } else {
                    document.getElementById('loading-overlay').classList.add('d-none');
                    showCheckoutErrorToast('Payment succeeded but order logging failed: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                document.getElementById('loading-overlay').classList.add('d-none');
                showCheckoutErrorToast('An error occurred while processing your order. Please contact support.');
                console.error('Error:', error);
            });
        });
    }
}).render('#paypal-button-container');
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

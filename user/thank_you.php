<?php
session_start();
$order = $_SESSION['last_order'] ?? null;
if (!$order) {
    header('Location: product_list.php');
    exit;
}
$items = $order['items'];
$total = $order['total'];
$date = $order['date'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center" style="background: none;">
    <div class="col-md-7 col-lg-6">
        <div class="card coffee-card p-4 text-center">
            <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img mb-2 mx-auto d-block">
            <div class="brand mb-2">Cafe Joy</div>
            <h2 class="mb-3">Thank You!</h2>
            <p class="mb-4">Your order has been received.<br>A receipt has been sent to your email.</p>
            <h5 class="mb-3">Order Summary</h5>
            <ul class="list-group mb-3 text-start">
                <?php foreach ($items as $item): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?= htmlspecialchars($item['name']) ?> <span class="text-muted small">x <?= $item['qty'] ?></span></span>
                        <span>₱<?= number_format($item['subtotal'], 2) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex justify-content-between mb-2">
                <span class="fw-semibold">Total:</span>
                <span class="total-value">₱<?= number_format($total, 2) ?></span>
            </div>
            <?php
            $dt = new DateTime($date);
            $dt->setTimezone(new DateTimeZone('Asia/Manila'));
            ?>
            <div class="mb-3 text-muted" style="font-size:0.95em;">Order Date: <?= $dt->format('M d, Y H:i') ?> (Philippine Time)</div>
            <a href="product_list.php" class="btn btn-coffee btn-lg w-100" style="border-radius: 24px; font-weight: 600;">Back to Menu</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
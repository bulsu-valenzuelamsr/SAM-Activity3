<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}
$admin_name = $_SESSION['username'] ?? 'Admin';
// Quick stats (dummy for now)
$total_users = 0;
$total_products = 0;
$total_sales = 0;
// Load users
$users_xml = simplexml_load_file(__DIR__.'/../xml/users.xml');
foreach ($users_xml->user as $user) {
    // Exclude admin users from the total user count
    if ((string)$user->role !== 'admin') {
        $total_users++;
    }
}
// Load products
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
foreach ($products_xml->product as $product) {
    $total_products++;
}
// Load payments and sum only successful ones
$payments_xml_path = __DIR__.'/../xml/payments.xml';
if (file_exists($payments_xml_path)) {
    $payments_xml = simplexml_load_file($payments_xml_path);
    foreach ($payments_xml->payment as $payment) {
        if (strtolower((string)$payment->status) === 'success') {
            $total_sales += (float)$payment->amount;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: #f7f6f2; }
        .dashboard-content {
            padding: 32px 24px;
        }
        .stat-card {
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 24px;
            text-align: center;
        }
        .stat-label { color: #6f4e37; font-weight: 600; }
        .stat-value { font-size: 2.2rem; font-weight: bold; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <h2 class="mb-4">Welcome, <?= htmlspecialchars($admin_name) ?>!</h2>
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-label">Total Users</div>
                        <div class="stat-value"><?= $total_users ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-label">Total Products</div>
                        <div class="stat-value"><?= $total_products ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-label">Total Sales</div>
                        <div class="stat-value">₱<?= number_format($total_sales, 2) ?></div>
                    </div>
                </div>
            </div>
            <div class="alert alert-info mt-4">Use the sidebar to manage products, categories, users, and view reports.</div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/../config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}
// Sales summary
$payments_xml = simplexml_load_file(__DIR__.'/../xml/payments.xml');
$total_sales = 0;
$total_transactions = 0;
$sales_by_date = [];
$recent_transactions = [];
foreach ($payments_xml->payment as $payment) {
    if ((string)$payment->status === 'success') {
        $total_sales += (float)$payment->amount;
        $total_transactions++;
        $date = date('Y-m-d', strtotime((string)$payment->date));
        if (!isset($sales_by_date[$date])) $sales_by_date[$date] = 0;
        $sales_by_date[$date] += (float)$payment->amount;
        $recent_transactions[] = [
            'date' => $date,
            'user' => (string)$payment->username,
            'amount' => (float)$payment->amount,
            'txn' => (string)$payment->transaction_id
        ];
    }
}
// Sort sales by date
ksort($sales_by_date);
// Show only last 7 transactions
$recent_transactions = array_slice(array_reverse($recent_transactions), 0, 7);
// Inventory summary
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
$total_products = 0;
$low_stock = 0;
$out_stock = 0;
foreach ($products_xml->product as $product) {
    $total_products++;
    $stock = (int)$product->stock;
    if ($stock == 0) $out_stock++;
    elseif ($stock > 0 && $stock <= 10) $low_stock++;
}
// User summary
$users_xml = simplexml_load_file(__DIR__.'/../xml/users.xml');
$total_users = 0;
$new_users = 0;
$this_month = date('Y-m');
$users_by_month = [];
foreach ($users_xml->user as $user) {
    $total_users++;
    $created = (string)$user->created_at;
    $month = substr($created, 0, 7);
    if (!isset($users_by_month[$month])) $users_by_month[$month] = 0;
    $users_by_month[$month]++;
    if (strpos($created, $this_month) === 0) {
        $new_users++;
    }
}
ksort($users_by_month);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .report-icon {
            font-size: 2.2rem;
            margin-bottom: 0.7rem;
            color: #a67c52;
        }
        .report-card {
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            padding: 2rem 2rem 1.5rem 2rem;
            margin-bottom: 2rem;
            transition: box-shadow 0.2s, transform 0.2s;
        }
        .report-card:hover {
            box-shadow: 0 6px 24px rgba(111,78,55,0.13);
            transform: translateY(-2px) scale(1.01);
        }
        .report-title {
            color: #6f4e37;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
        }
        .report-stat {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }
        .report-btn {
            margin-top: 1.2rem;
            font-size: 1.08rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .chart-container {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .table-responsive {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 1.2rem;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <h2 class="mb-4">Reports</h2>
            <!-- Summary Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="report-card text-center">
                        <div class="report-icon"><i class="fa-solid fa-coins"></i></div>
                        <div class="report-title">Sales</div>
                        <div class="report-stat">Total Sales: <span class="fw-bold text-success">₱<?= number_format($total_sales, 2) ?></span></div>
                        <div class="report-stat">Transactions: <span class="fw-bold text-primary"><?= $total_transactions ?></span></div>
                        <?php if (PDF_EXPORT_ENABLED): ?>
                        <a href="report_sales_pdf.php" class="btn btn-coffee report-btn w-100" target="_blank"><i class="fa-solid fa-file-pdf me-2"></i>Download as PDF</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="report-card text-center">
                        <div class="report-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                        <div class="report-title">Inventory</div>
                        <div class="report-stat">Total Products: <span class="fw-bold text-primary"><?= $total_products ?></span></div>
                        <div class="report-stat">Low Stock (&le;10): <span class="fw-bold text-warning"><?= $low_stock ?></span></div>
                        <div class="report-stat">Out of Stock: <span class="fw-bold text-danger"><?= $out_stock ?></span></div>
                        <?php if (PDF_EXPORT_ENABLED): ?>
                        <a href="report_inventory_pdf.php" class="btn btn-coffee report-btn w-100" target="_blank"><i class="fa-solid fa-file-pdf me-2"></i>Download as PDF</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="report-card text-center">
                        <div class="report-icon"><i class="fa-solid fa-users"></i></div>
                        <div class="report-title">Users</div>
                        <div class="report-stat">Total Users: <span class="fw-bold text-primary"><?= $total_users ?></span></div>
                        <div class="report-stat">New Users This Month: <span class="fw-bold text-success"><?= $new_users ?></span></div>
                        <?php if (PDF_EXPORT_ENABLED): ?>
                        <a href="report_users_pdf.php" class="btn btn-coffee report-btn w-100" target="_blank"><i class="fa-solid fa-file-pdf me-2"></i>Download as PDF</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- Sales Trend Chart -->
            <div class="chart-container mb-4">
                <h5 class="mb-3">Sales Trend (Last 30 Days)</h5>
                <canvas id="salesChart" height="80"></canvas>
            </div>
            <!-- Recent Transactions Table -->
            <div class="table-responsive mb-4">
                <h5 class="mb-3">Recent Transactions</h5>
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Transaction ID</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent_transactions as $txn): ?>
                        <tr>
                            <td><?= htmlspecialchars($txn['date']) ?></td>
                            <td><?= htmlspecialchars($txn['user']) ?></td>
                            <td>₱<?= number_format($txn['amount'], 2) ?></td>
                            <td><?= htmlspecialchars($txn['txn']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Sales Trend Chart
const salesLabels = <?= json_encode(array_keys($sales_by_date)) ?>;
const salesData = <?= json_encode(array_values($sales_by_date)) ?>;
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: salesLabels,
        datasets: [{
            label: 'Sales (₱)',
            data: salesData,
            borderColor: '#6f4e37',
            backgroundColor: 'rgba(111, 78, 55, 0.08)',
            tension: 0.3,
            fill: true,
            pointRadius: 3,
            pointBackgroundColor: '#a67c52',
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
        },
        scales: {
            x: { title: { display: true, text: 'Date' } },
            y: { title: { display: true, text: 'Sales (₱)' }, beginAtZero: true }
        }
    }
});
</script>
</body>
</html>

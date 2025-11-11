<?php
date_default_timezone_set('Asia/Manila');
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}

$payments_xml = simplexml_load_file(__DIR__.'/../xml/payments.xml');
$payments = [];
$total_success = 0;
foreach ($payments_xml->payment as $payment) {
    $payments[] = $payment;
    if ((string)$payment->status === 'success') {
        $total_success += (float)$payment->amount;
    }
}
// Sort payments by date (newest first)
usort($payments, function($a, $b) {
    return strtotime((string)$b->date) - strtotime((string)$a->date);
});

// Filter by transaction ID if provided
$search_txn = isset($_GET['search_txn']) ? trim($_GET['search_txn']) : '';
if ($search_txn !== '') {
    $payments = array_filter($payments, function($p) use ($search_txn) {
        return stripos((string)$p->transaction_id, $search_txn) !== false;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Logs - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { color: #222; }
        .table thead th { background: #fff; color: #6f4e37; font-weight: 800; font-size: 1.08rem; padding-top: 0.85rem; padding-bottom: 0.85rem; border-bottom: 3px solid #d2b48c; letter-spacing: 0.5px; }
        .table-responsive { background: #fff; border-radius: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); padding: 0.5rem 1.2rem 1.2rem 1.2rem; }
        .payment-items { font-size: 0.97rem; color: #444; }
        .payment-items ul { margin-bottom: 0; }
        .status-success { color: #2e7d32; font-weight: 600; }
        .status-failed { color: #c62828; font-weight: 600; }
        .status-pending { color: #ef6c00; font-weight: 600; }
        .filter-row { display: flex; align-items: end; gap: 1rem; margin-bottom: 1.5rem; }
        .filter-row form { margin-bottom: 0; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Payment Logs</h2>
            </div>
            <div class="mb-4">
                <h5>Total Successful Payments: <span class="fw-bold" style="color:#2e7d32;">₱<?= number_format($total_success, 2) ?></span></h5>
            </div>
            <div class="filter-row mb-3">
                <form method="get" class="d-flex align-items-end gap-2">
                    <div>
                        <label for="search_txn" class="form-label mb-1">Search Transaction ID</label>
                        <input type="text" name="search_txn" id="search_txn" class="form-control" value="<?= htmlspecialchars($search_txn) ?>" placeholder="Enter transaction ID...">
                    </div>
                    <button type="submit" class="btn btn-coffee mb-1">Search</button>
                    <?php if ($search_txn !== ''): ?>
                        <a href="payment_logs.php" class="btn btn-secondary mb-1">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Transaction ID</th>
                            <th>Items</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?= htmlspecialchars($payment->id) ?></td>
                            <td><?= htmlspecialchars($payment->username) ?> (ID: <?= htmlspecialchars($payment->user_id) ?>)</td>
                            <td>₱<?= number_format((float)$payment->amount, 2) ?></td>
                            <td><?= date('M d, Y h:i A', strtotime((string)$payment->date)) ?></td>
                            <td><?= htmlspecialchars($payment->method) ?></td>
                            <td class="status-<?= htmlspecialchars($payment->status) ?>">
                                <?= ucfirst(htmlspecialchars($payment->status)) ?>
                            </td>
                            <td><?= htmlspecialchars($payment->transaction_id) ?></td>
                            <td class="payment-items">
                                <ul>
                                <?php if (isset($payment->items->item)): foreach ($payment->items->item as $item): ?>
                                    <li>
                                        <?= htmlspecialchars($item->name) ?> (x<?= htmlspecialchars($item->quantity) ?>) - ₱<?= number_format((float)$item->price, 2) ?>
                                    </li>
                                <?php endforeach; endif; ?>
                                </ul>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
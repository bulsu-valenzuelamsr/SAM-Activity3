<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
$categories_xml = simplexml_load_file(__DIR__.'/../xml/categories.xml');
$products = [];
$categories = [];
foreach ($products_xml->product as $product) {
    $products[] = $product;
}
foreach ($categories_xml->category as $cat) {
    $categories[] = (string)$cat;
}
// Category filter
$selected_category = isset($_GET['category']) ? $_GET['category'] : '';
if ($selected_category) {
    $filtered_products = array_filter($products, function($p) use ($selected_category) {
        return (string)$p->category === $selected_category;
    });
} else {
    $filtered_products = $products;
}
// Pagination setup
$items_per_page = 20;
$total_products = count($filtered_products);
$total_pages = ceil($total_products / $items_per_page);
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$start = ($current_page - 1) * $items_per_page;
$products_to_show = array_slice(array_values($filtered_products), $start, $items_per_page);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-size: 16px;
            color: #222;
        }
        table, th, td, .btn, .form-label, .form-control, .form-select {
            font-size: inherit !important;
        }
        .product-img-thumb {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            background: #fff;
        }
        .table thead th {
            background: #fff;
            color: #6f4e37;
            font-weight: 800;
            font-size: 1.08rem;
            padding-top: 0.85rem;
            padding-bottom: 0.85rem;
            border-bottom: 3px solid #d2b48c;
            letter-spacing: 0.5px;
        }
        .btn-coffee {
            background-color: #7c4f1d;
            border: none;
            color: #fff;
            border-radius: 8px;
            padding: 0.25rem 0.8rem;
            font-size: 0.95rem;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-coffee:hover, .btn-coffee:focus {
            background-color: #5a3612;
            color: #fff;
        }
        .btn-edit { background: #a67c52; color: #fff; border-radius: 8px; padding: 0.25rem 0.8rem; font-size: 0.95rem; font-weight: 600; }
        .btn-edit:hover { background: #6f4e37; color: #fff; }
        .btn-delete { background: #e57373; color: #fff; border-radius: 8px; padding: 0.25rem 0.8rem; font-size: 0.95rem; font-weight: 600; }
        .btn-delete:hover { background: #c62828; color: #fff; }
        .controls-row {
            display: flex;
            justify-content: space-between;
            align-items: end;
            margin-bottom: 1.5rem;
        }
        .controls-row form {
            max-width: 300px;
            margin-bottom: 0;
        }
        .table-responsive {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 0.5rem 1.2rem 1.2rem 1.2rem;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Products</h2>
            </div>
            <!-- Toasts for Admin Product Actions -->
            <?php if (isset($_GET['added'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminProductSuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Product added successfully!</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif (isset($_GET['deleted'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminProductSuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Product deleted successfully!</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif (isset($_GET['notfound'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminProductErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Product not found or already deleted.</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif (isset($_GET['xmlerror'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminProductErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Error: Could not save changes to products.xml. Please check file permissions.</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <div class="controls-row">
                <form method="get">
                    <label for="category" class="form-label">Filter by Category</label>
                    <select name="category" id="category" class="form-select" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= $selected_category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <a href="add_product.php" class="btn btn-coffee">+ Add Product</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products_to_show as $product): ?>
                        <tr>
                            <td><img src="../assets/images/<?= htmlspecialchars($product->image) ?>" class="product-img-thumb" alt="<?= htmlspecialchars($product->name) ?>"></td>
                            <td><?= htmlspecialchars($product->name) ?></td>
                            <td><?= htmlspecialchars($product->category) ?></td>
                            <td>₱<?= number_format((float)$product->price, 2) ?></td>
                            <td><?= htmlspecialchars($product->stock) ?></td>
                            <td>
                                <a href="edit_product.php?id=<?= urlencode($product['id']) ?>&page=<?= $current_page ?>&category=<?= urlencode($selected_category) ?>" class="btn btn-sm btn-edit">Edit</a>
                                <a href="delete_product.php?id=<?= urlencode($product['id']) ?>&page=<?= $current_page ?>&category=<?= urlencode($selected_category) ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- Pagination controls -->
            <nav>
              <ul class="pagination justify-content-center mt-4">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                  <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
                    <a class="page-link" href="?category=<?= urlencode($selected_category) ?>&page=<?= $i ?>"><?= $i ?></a>
                  </li>
                <?php endfor; ?>
              </ul>
            </nav>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var successToast = document.getElementById('adminProductSuccessToast');
    if (successToast) {
        var toast = new bootstrap.Toast(successToast, { autohide: true, delay: 3000 });
        toast.show();
    }
    var errorToast = document.getElementById('adminProductErrorToast');
    if (errorToast) {
        var toast = new bootstrap.Toast(errorToast, { autohide: true, delay: 3500 });
        toast.show();
    }
});
</script>
</body>
</html>

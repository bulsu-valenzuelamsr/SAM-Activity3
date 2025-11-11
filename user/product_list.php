<?php
session_start();
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
$categories_xml = simplexml_load_file(__DIR__.'/../xml/categories.xml');
$products = [];
foreach ($products_xml->product as $product) {
    $products[] = $product;
}

// Get categories from categories.xml
$categories = [];
foreach ($categories_xml->category as $cat) {
    $categories[] = (string)$cat;
}

// Category filter
$selected_category = isset($_GET['category']) ? $_GET['category'] : '';
if ($selected_category) {
    $filtered_products = array_filter($products, function($p) use ($selected_category) {
        return strtolower(trim((string)$p->category)) === strtolower(trim($selected_category));
    });
} else {
    $filtered_products = $products;
}

// Search filter
$search_term = isset($_GET['search']) ? $_GET['search'] : '';
if ($search_term) {
    $filtered_products = array_filter($filtered_products, function($p) use ($search_term) {
        return stripos((string)$p->tags, $search_term) !== false;
    });
}

// Sort filtered products by category order and then by <order> value
usort($filtered_products, function($a, $b) use ($categories) {
    $cat_a = (string)$a->category;
    $cat_b = (string)$b->category;
    $pos_a = array_search($cat_a, $categories);
    $pos_b = array_search($cat_b, $categories);
    if ($pos_a === false) $pos_a = 999;
    if ($pos_b === false) $pos_b = 999;

    if ($pos_a === $pos_b) {
        // If same category, sort by <order> value
        return ((int)$a->order) - ((int)$b->order);
    }
    return $pos_a - $pos_b;
});

// Pagination setup
$items_per_page = 6;
$total_products = count($filtered_products);
$total_pages = ceil($total_products / $items_per_page);
$current_page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$added = isset($_GET['added']) ? '&added=1' : '';
$start = ($current_page - 1) * $items_per_page;
$products_to_show = array_slice(array_values($filtered_products), $start, $items_per_page);

function getProductImage($image) {
    $default = 'default_product.png';
    $imagePath = __DIR__ . '/../assets/images/' . $image;
    if (!$image || !file_exists($imagePath)) {
        return '../assets/images/' . $default;
    }
    if ($image === $default) {
        return '../assets/images/' . $default;
    }
    return '../watermark.php?img=' . urlencode($image);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-coffee sticky-top mb-4">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img me-2">
      <span class="brand">Cafe Joy</span>
    </a>
    <div class="d-flex align-items-center ms-auto">
      <a href="cart.php" class="btn btn-coffee me-2">View Cart</a>
      <a href="/store/logout.php" class="btn btn-outline-secondary">Logout</a>
    </div>
  </div>
</nav>
<div class="container py-4">
    <div class="hero-section mb-4 card coffee-card p-4 d-flex flex-column flex-md-row align-items-center gap-4" style="background: #fffdfa;">
        <div>
            <div class="hero-title brand mb-1">Welcome to Cafe Joy</div>
            <div class="hero-desc" style="word-break:break-word; white-space:normal;">
                Discover our delicious drinks and food. Use the filters to find your favorites, or search by tags like
                <span class="d-inline-flex flex-wrap gap-1 align-items-center ms-1">
                    <span class="badge badge-tag" style="background:#f7e9d7; color:#6f4e37; font-size:0.95em;">sweet</span>
                    <span class="badge badge-tag" style="background:#f7e9d7; color:#6f4e37; font-size:0.95em;">coffee</span>
                    <span class="badge badge-tag" style="background:#f7e9d7; color:#6f4e37; font-size:0.95em;">popular</span>
                </span>!
            </div>
        </div>
    </div>
    <div class="row g-4">
        <!-- Sidebar Filters -->
        <div class="col-lg-3">
            <div class="user-sidebar card coffee-card p-4 mb-4">
                <form method="get">
                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select name="category" id="category" class="form-select" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= $selected_category === $cat ? 'selected' : '' ?>><?= htmlspecialchars(ucwords($cat)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="search" class="form-label">Search by Tags</label>
                        <input type="text" name="search" id="search" class="form-control" value="<?= htmlspecialchars($search_term) ?>" placeholder="e.g. sweet, coffee">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-coffee flex-fill">Apply</button>
                        <a href="product_list.php" class="btn btn-outline-secondary flex-fill">Clear</a>
                    </div>
                </form>
            </div>
        </div>
        <!-- Product Grid -->
        <div class="col-lg-9">
            <div class="row g-4">
            <?php if (count($products_to_show) === 0): ?>
                <div class="empty-state">
                    <img src="https://img.icons8.com/ios-filled/100/6f4e37/coffee-to-go.png" class="empty-img" alt="No products">
                    <h4>No products found</h4>
                    <p>Try adjusting your filters or search terms.</p>
                </div>
            <?php else: ?>
                <?php foreach ($products_to_show as $product): ?>
                    <div class="col-md-6 col-xl-4 d-flex">
                        <div class="card coffee-card flex-fill d-flex flex-column h-100" style="transition: box-shadow 0.2s, transform 0.2s;">
                            <div style="height: 180px; overflow: hidden; border-radius: 18px 18px 0 0;">
                                <img src="<?= getProductImage($product->image) ?>" class="card-img-top product-img w-100" alt="<?= htmlspecialchars($product->name) ?>" style="height: 100%; width: 100%; object-fit: cover; border-radius: 18px 18px 0 0;">
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title mb-1 brand" style="font-size:1.2rem; color:#6f4e37;"> <?= htmlspecialchars($product->name) ?> </h5>
                                <div class="mb-2">
                                    <?php if (!empty($product->tags)): foreach (explode(',', (string)$product->tags) as $tag): ?>
                                        <span class="badge badge-tag" style="background:#f7e9d7; color:#6f4e37; font-size:0.85em; margin-right:0.25em;">#<?= trim(htmlspecialchars($tag)) ?></span>
                                    <?php endforeach; endif; ?>
                                </div>
                                <p class="card-text mb-1" style="min-height:40px; color:#3d2c1e;"> <?= htmlspecialchars($product->description) ?> </p>
                                <div class="mb-2">
                                    <span class="fw-bold" style="font-size:1.1rem; color:#6f4e37;">₱<?= number_format((float)$product->price, 2) ?></span> <span class="text-muted">/ <?= htmlspecialchars($product->unit) ?></span>
                                </div>
                                <div class="mb-2">
                                    <?php $stock = (int)$product->stock; ?>
                                    <?php if ($stock > 10): ?>
                                        <span class="stock-status stock-in">In Stock</span>
                                    <?php elseif ($stock > 0): ?>
                                        <span class="stock-status stock-low">Low Stock (<?= $stock ?> left)</span>
                                    <?php else: ?>
                                        <span class="stock-status stock-out">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-auto d-flex flex-column gap-2">
                                    <button type="button" class="btn btn-outline-secondary w-100" data-bs-toggle="modal" data-bs-target="#detailsModal<?= $product['id'] ?>">View Details</button>
                                    <button type="button" class="btn btn-coffee w-100 fw-bold py-2 add-to-cart" 
                                            data-product-id="<?= htmlspecialchars($product['id']) ?>"
                                            <?= $stock < 1 ? 'disabled' : '' ?>>Add to Cart</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Product Details Modal -->
                    <div class="modal fade" id="detailsModal<?= $product['id'] ?>" tabindex="-1" aria-labelledby="detailsModalLabel<?= $product['id'] ?>" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title" id="detailsModalLabel<?= $product['id'] ?>"><?= htmlspecialchars($product->name) ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                          </div>
                          <div class="modal-body p-0">
                            <div style="max-height: 500px; overflow: hidden; border-radius: 18px 18px 0 0;">
                                <img src="<?= getProductImage($product->image) ?>" class="w-100" alt="<?= htmlspecialchars($product->name) ?>" style="height: 100%; width: 100%; object-fit: contain; border-radius: 18px 18px 0 0;">
                            </div>
                            <div class="p-3">
                                <p><?= htmlspecialchars($product->description) ?></p>
                                <div class="mb-2">
                                    <?php if (!empty($product->tags)): foreach (explode(',', (string)$product->tags) as $tag): ?>
                                        <span class="badge badge-tag" style="background:#f7e9d7; color:#6f4e37; font-size:0.85em; margin-right:0.25em;">#<?= trim(htmlspecialchars($tag)) ?></span>
                                    <?php endforeach; endif; ?>
                                </div>
                                <div class="mb-2">
                                    <span class="fw-bold">₱<?= number_format((float)$product->price, 2) ?></span> <span class="text-muted">/ <?= htmlspecialchars($product->unit) ?></span>
                                </div>
                                <div>
                                    <?php $stock = (int)$product->stock; ?>
                                    <?php if ($stock > 10): ?>
                                        <span class="stock-status stock-in">In Stock</span>
                                    <?php elseif ($stock > 0): ?>
                                        <span class="stock-status stock-low">Low Stock (<?= $stock ?> left)</span>
                                    <?php else: ?>
                                        <span class="stock-status stock-out">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            </div>
            <!-- Pagination controls -->
            <nav>
              <ul class="pagination justify-content-center mt-4">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                  <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
                    <a class="page-link" href="?category=<?= urlencode($selected_category) ?>&search=<?= urlencode($search_term) ?>&page=<?= $i ?><?= $added ?>"><?= $i ?></a>
                  </li>
                <?php endfor; ?>
              </ul>
            </nav>
        </div>
    </div>
</div>
<!-- Toast for Add to Cart (Success) -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
  <div id="cartToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body">
        Added to cart!
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>
<!-- Toast for Add to Cart (Error) -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
  <div id="cartErrorToast" class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body">
        Sorry, this product is out of stock.
      </div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>
<!-- Loading Spinner Overlay -->
<div id="loadingSpinner" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(255,255,255,0.7); z-index:2000; align-items:center; justify-content:center;">
  <div class="spinner-border text-coffee" style="width:3rem; height:3rem;" role="status">
    <span class="visually-hidden">Loading...</span>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Hide spinner when page is fully loaded
    document.getElementById('loadingSpinner').style.display = 'none';

    // Show spinner on form submit or category change
    var filterForm = document.querySelector('.user-sidebar form');
    if (filterForm) {
        filterForm.addEventListener('submit', function() {
            document.getElementById('loadingSpinner').style.display = 'flex';
        });
        var categorySelect = document.getElementById('category');
        if (categorySelect) {
            categorySelect.addEventListener('change', function() {
                document.getElementById('loadingSpinner').style.display = 'flex';
            });
        }
    }

    // Show spinner on initial page load
    document.getElementById('loadingSpinner').style.display = 'flex';
    window.addEventListener('load', function() {
        document.getElementById('loadingSpinner').style.display = 'none';
    });

    // Toasts for Add to Cart
    const toast = new bootstrap.Toast(document.getElementById('cartToast'), {
        autohide: true,
        delay: 1000
    });
    const errorToast = new bootstrap.Toast(document.getElementById('cartErrorToast'), {
        autohide: true,
        delay: 2000
    });

    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            if (this.hasAttribute('disabled')) {
                errorToast.show();
                e.preventDefault();
                return;
            }
            const productId = this.dataset.productId;
            fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    toast.show();
                }
            })
            .catch(error => console.error('Error:', error));
        });
    });
});
</script>
</body>
</html>

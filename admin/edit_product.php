<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}
$products_xml = simplexml_load_file(__DIR__.'/../xml/products.xml');
$categories_xml = simplexml_load_file(__DIR__.'/../xml/categories.xml');
$categories = [];
foreach ($categories_xml->category as $cat) {
    $categories[] = (string)$cat;
}
$id = isset($_GET['id']) ? $_GET['id'] : '';
if (!$id) {
    header('Location: manage_products.php');
    exit;
}
// Find product
$edit_product = null;
foreach ($products_xml->product as $product) {
    if ((string)$product['id'] === $id) {
        $edit_product = $product;
        break;
    }
}
if (!$edit_product) {
    header('Location: manage_products.php');
    exit;
}
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $unit = trim($_POST['unit'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $order = intval($_POST['order'] ?? 0);
    // Handle image upload (optional)
    $image_name = (string)$edit_product->image;
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    $default_image = 'default_product.png';
    $max_width = 600;
    $max_height = 600;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $file_size = $_FILES['image']['size'];
        if (in_array($ext, $allowed_types) && $file_size <= $max_size) {
            $image_name = uniqid('prod_', true) . '.jpg'; // Always save as jpg
            $target_dir = __DIR__ . '/../assets/images/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $target_path = $target_dir . $image_name;
            // Resize and compress
            list($orig_width, $orig_height, $type) = getimagesize($_FILES['image']['tmp_name']);
            $ratio = min($max_width / $orig_width, $max_height / $orig_height, 1);
            $new_width = (int)($orig_width * $ratio);
            $new_height = (int)($orig_height * $ratio);
            $dst_image = imagecreatetruecolor($new_width, $new_height);
            // Load source image
            switch ($ext) {
                case 'jpg':
                case 'jpeg':
                    $src_image = imagecreatefromjpeg($_FILES['image']['tmp_name']);
                    break;
                case 'png':
                    $src_image = imagecreatefrompng($_FILES['image']['tmp_name']);
                    break;
                case 'gif':
                    $src_image = imagecreatefromgif($_FILES['image']['tmp_name']);
                    break;
                default:
                    $src_image = null;
            }
            if ($src_image) {
                imagecopyresampled($dst_image, $src_image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);
                imagejpeg($dst_image, $target_path, 80); // 80% quality
                imagedestroy($src_image);
                imagedestroy($dst_image);
                // Delete old image if not default or empty
                $old_image = (string)$edit_product->image;
                $old_image_path = __DIR__ . '/../assets/images/' . $old_image;
                if ($old_image && $old_image !== $default_image && file_exists($old_image_path)) {
                    @unlink($old_image_path);
                }
            } else {
                $error = 'Image processing failed.';
                $image_name = $default_image;
            }
        } else {
            $error = 'Invalid image type or file too large (max 2MB, jpg/jpeg/png/gif only).';
        }
    }
    if ($name && $category && $price && $stock && $unit && $description) {
        $edit_product->name = htmlspecialchars($name);
        $edit_product->category = htmlspecialchars($category);
        $edit_product->price = $price;
        $edit_product->stock = $stock;
        $edit_product->unit = htmlspecialchars($unit);
        $edit_product->description = htmlspecialchars($description);
        $edit_product->image = $image_name;
        $edit_product->tags = htmlspecialchars($tags);
        $edit_product->order = $order;
        $products_xml->asXML(__DIR__.'/../xml/products.xml');
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $category = isset($_GET['category']) ? urlencode($_GET['category']) : '';
        $redirect = "manage_products.php?page=$page";
        if ($category !== '') $redirect .= "&category=$category";
        header("Location: $redirect&updated=1");
        exit;
    } else if (!$error) {
        $error = 'Please fill in all required fields.';
    }
}
// Image preview logic for form
$image_file = '../assets/images/' . htmlspecialchars($edit_product->image);
if (!file_exists($image_file) || !$edit_product->image) {
    $image_file = '../assets/images/default_product.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <h2 class="mb-4">Edit Product</h2>
            <?php if ($success): ?>
                <div class="alert alert-success"> <?= $success ?> </div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger"> <?= $error ?> </div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="card p-4" style="max-width:600px;">
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_product->name) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= $edit_product->category == $cat ? 'selected' : '' ?>><?= htmlspecialchars(ucwords($cat)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Price</label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0" required value="<?= htmlspecialchars($edit_product->price) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Stock</label>
                    <input type="number" name="stock" class="form-control" min="0" required value="<?= htmlspecialchars($edit_product->stock) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Unit</label>
                    <input type="text" name="unit" class="form-control" required placeholder="e.g. cup, piece, serving" value="<?= htmlspecialchars($edit_product->unit) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" required><?= htmlspecialchars($edit_product->description) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tags</label>
                    <input type="text" name="tags" class="form-control" placeholder="e.g. sweet, coffee, popular" value="<?= htmlspecialchars($edit_product->tags) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Image</label><br>
                    <img src="<?= $image_file ?>" alt="Current Image" style="width:80px; height:80px; object-fit:cover; border-radius:8px; border:1px solid #eee; margin-bottom:8px;">
                    <input type="file" name="image" class="form-control mt-2" accept="image/*">
                    <small class="text-muted">Leave blank to keep current image.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Order (optional)</label>
                    <input type="number" name="order" class="form-control" min="0" value="<?= htmlspecialchars($edit_product->order) ?>">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-coffee flex-fill btn-rounded">Save Changes</button>
                    <a href="manage_products.php" class="btn btn-outline-secondary flex-fill btn-rounded">Cancel</a>
                </div>
            </form>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
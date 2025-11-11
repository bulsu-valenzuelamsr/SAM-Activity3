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
    // Handle image upload
    $image_name = '';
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
            } else {
                $error = 'Image processing failed.';
                $image_name = $default_image;
            }
        } else {
            $error = 'Invalid image type or file too large (max 2MB, jpg/jpeg/png/gif only).';
            $image_name = $default_image;
        }
    } else {
        // No image uploaded, use default
        $image_name = $default_image;
    }
    if ($name && $category && $price && $stock && $unit && $description && $image_name) {
        $new_id = 1;
        foreach ($products_xml->product as $p) {
            $pid = intval($p['id']);
            if ($pid >= $new_id) $new_id = $pid + 1;
        }
        $new = $products_xml->addChild('product');
        $new->addAttribute('id', $new_id);
        $new->addChild('name', htmlspecialchars($name));
        $new->addChild('category', htmlspecialchars($category));
        $new->addChild('price', $price);
        $new->addChild('stock', $stock);
        $new->addChild('unit', htmlspecialchars($unit));
        $new->addChild('description', htmlspecialchars($description));
        $new->addChild('image', $image_name);
        $new->addChild('tags', htmlspecialchars($tags));
        $new->addChild('order', $order);
        $products_xml->asXML(__DIR__.'/../xml/products.xml');
        header('Location: manage_products.php?added=1');
        exit;
    } else if (!$error) {
        $error = 'Please fill in all required fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <h2 class="mb-4">Add Product</h2>
            <?php if ($success): ?>
                <div class="alert alert-success"> <?= $success ?> </div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger"> <?= $error ?> </div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="card p-4" style="max-width:600px;">
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars(ucwords($cat)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Price</label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Stock</label>
                    <input type="number" name="stock" class="form-control" min="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Unit</label>
                    <input type="text" name="unit" class="form-control" required placeholder="e.g. cup, piece, serving">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" required></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tags</label>
                    <input type="text" name="tags" class="form-control" placeholder="e.g. sweet, coffee, popular">
                </div>
                <div class="mb-3">
                    <label class="form-label">Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Order (optional)</label>
                    <input type="number" name="order" class="form-control" min="0">
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-coffee flex-fill btn-rounded">Add Product</button>
                    <a href="manage_products.php" class="btn btn-outline-secondary flex-fill btn-rounded">Cancel</a>
                </div>
            </form>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
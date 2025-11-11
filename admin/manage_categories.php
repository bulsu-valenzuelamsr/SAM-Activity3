<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}
$xml_path = __DIR__.'/../xml/categories.xml';
$categories_xml = simplexml_load_file($xml_path);
$success = '';
$error = '';
$edit_id = isset($_GET['edit']) ? $_GET['edit'] : '';
// Add category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['category_name'] ?? '');
    if ($name) {
        $new_id = 1;
        foreach ($categories_xml->category as $cat) {
            $cid = intval($cat['id']);
            if ($cid >= $new_id) $new_id = $cid + 1;
        }
        $new = $categories_xml->addChild('category', htmlspecialchars($name));
        $new->addAttribute('id', $new_id);
        $categories_xml->asXML($xml_path);
        header('Location: manage_categories.php?added=1');
        exit;
    } else {
        $error = 'Category name is required.';
    }
}
// Delete category
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $dom = new DOMDocument;
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->load($xml_path);
    $xpath = new DOMXPath($dom);
    $found = false;
    foreach ($xpath->query("/categories/category[@id='$delete_id']") as $node) {
        $node->parentNode->removeChild($node);
        $found = true;
    }
    if ($found) {
        if ($dom->save($xml_path)) {
            header('Location: manage_categories.php?deleted=1');
            exit;
        } else {
            $error = 'Error: Could not save changes to categories.xml. Please check file permissions.';
        }
    } else {
        $error = 'Category not found.';
    }
}
// Edit category
if (isset($_POST['edit_category'])) {
    $edit_id = $_POST['edit_id'];
    $edit_name = trim($_POST['edit_name']);
    foreach ($categories_xml->category as $cat) {
        if ((string)$cat['id'] === $edit_id) {
            $cat[0] = htmlspecialchars($edit_name);
            $categories_xml->asXML($xml_path);
            header('Location: manage_categories.php?updated=1');
            exit;
        }
    }
    $error = 'Category not found.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-size: 16px;
            color: #222;
        }
        table, th, td, .btn, .form-label, .form-control, .form-select {
            font-size: inherit !important;
        }
        .category-name-cell {
            font-weight: 400;
            font-size: inherit;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 320px;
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
        .btn-delete {
            background-color: #e57373;
            border: none;
            color: #fff;
            border-radius: 8px;
            padding: 0.25rem 0.8rem;
            font-size: 0.95rem;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-delete:hover, .btn-delete:focus {
            background-color: #c62828;
            color: #fff;
        }
        .btn-cancel {
            background: none;
            border: 2px solid #bbb;
            color: #444;
            border-radius: 8px;
            padding: 0.25rem 0.8rem;
            font-size: 0.95rem;
            font-weight: 600;
            transition: background 0.2s, border 0.2s;
        }
        .btn-cancel:hover, .btn-cancel:focus {
            background: #f5f5f5;
            border-color: #7c4f1d;
            color: #7c4f1d;
        }
        .edit-form {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        .edit-form input {
            max-width: 220px;
        }
        .add-category-form {
            display: flex;
            gap: 0.5rem;
            align-items: end;
            margin-bottom: 1.5rem;
            max-width: 400px;
        }
        .add-category-form input {
            flex: 1;
        }
        .dashboard-content {
            background: transparent;
            min-height: 100vh;
            padding: 2rem 2.5rem;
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
        .table tbody tr {
            vertical-align: middle;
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
                <h2>Manage Categories</h2>
            </div>
            <!-- Toasts for Admin Category Actions -->
            <?php if (isset($_GET['added'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminCategorySuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Category added successfully!</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif (isset($_GET['deleted'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminCategorySuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Category deleted successfully!</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif (isset($_GET['updated'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminCategorySuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">Category updated successfully!</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif ($error): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminCategoryErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body"><?= htmlspecialchars($error) ?></div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <form method="post" class="add-category-form">
                <div class="flex-fill">
                    <label class="form-label mb-1">Add New Category</label>
                    <input type="text" name="category_name" class="form-control" required placeholder="Category name">
                </div>
                <button type="submit" name="add_category" class="btn btn-coffee">Add</button>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th style="min-width: 300px;">Name</th>
                            <th style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories_xml->category as $cat): ?>
                        <tr>
                            <td><?= htmlspecialchars($cat['id']) ?></td>
                            <td class="category-name-cell">
                                <?php if ($edit_id == $cat['id']): ?>
                                    <form method="post" class="edit-form">
                                        <input type="hidden" name="edit_id" value="<?= htmlspecialchars($cat['id']) ?>">
                                        <input type="text" name="edit_name" value="<?= htmlspecialchars($cat) ?>" class="form-control form-control-sm" required>
                                        <button type="submit" name="edit_category" class="btn btn-coffee">Save</button>
                                        <a href="manage_categories.php" class="btn btn-cancel">Cancel</a>
                                    </form>
                                <?php else: ?>
                                    <?= htmlspecialchars($cat) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($edit_id == $cat['id']): ?>
                                    <!-- Edit mode: actions are in the form above -->
                                <?php else: ?>
                                    <div class="d-flex gap-2">
                                        <a href="manage_categories.php?edit=<?= urlencode($cat['id']) ?>" class="btn btn-coffee">Edit</a>
                                        <a href="manage_categories.php?delete=<?= urlencode($cat['id']) ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this category?');">Delete</a>
                                    </div>
                                <?php endif; ?>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    var successToast = document.getElementById('adminCategorySuccessToast');
    if (successToast) {
        var toast = new bootstrap.Toast(successToast, { autohide: true, delay: 3000 });
        toast.show();
    }
    var errorToast = document.getElementById('adminCategoryErrorToast');
    if (errorToast) {
        var toast = new bootstrap.Toast(errorToast, { autohide: true, delay: 3500 });
        toast.show();
    }
});
</script>
</body>
</html>

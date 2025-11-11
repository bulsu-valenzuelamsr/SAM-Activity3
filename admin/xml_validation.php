<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}

require_once '../includes/xml_functions.php';

$validation_results = [];
$errors = [];
$warnings = [];

// Run validation if requested
if (isset($_POST['validate'])) {
    try {
        // Validate Users XML
        $users_xml = UserXML::getAll();
        $user_issues = [];
        
        foreach ($users_xml->user as $user) {
            $user_data = [
                'username' => (string)$user->username,
                'email' => (string)$user->email,
                'password_hash' => (string)$user->password_hash,
                'status' => (string)$user->status
            ];
            
            $user_errors = XMLValidator::validateUser($user_data);
            if (!empty($user_errors)) {
                $user_issues[] = [
                    'id' => (string)$user->id,
                    'username' => (string)$user->username,
                    'errors' => $user_errors
                ];
            }
        }
        
        if (!empty($user_issues)) {
            $validation_results['users'] = [
                'status' => 'error',
                'count' => count($user_issues),
                'issues' => $user_issues
            ];
        } else {
            $validation_results['users'] = [
                'status' => 'success',
                'count' => count($users_xml->user),
                'message' => 'All users are valid'
            ];
        }
        
        // Validate Products XML
        $products_xml = ProductXML::getAll();
        $product_issues = [];
        
        foreach ($products_xml->product as $product) {
            $product_data = [
                'name' => (string)$product->name,
                'price' => (string)$product->price,
                'stock' => (string)$product->stock
            ];
            
            $product_errors = XMLValidator::validateProduct($product_data);
            if (!empty($product_errors)) {
                $product_issues[] = [
                    'id' => (string)$product['id'],
                    'name' => (string)$product->name,
                    'errors' => $product_errors
                ];
            }
        }
        
        if (!empty($product_issues)) {
            $validation_results['products'] = [
                'status' => 'error',
                'count' => count($product_issues),
                'issues' => $product_issues
            ];
        } else {
            $validation_results['products'] = [
                'status' => 'success',
                'count' => count($products_xml->product),
                'message' => 'All products are valid'
            ];
        }
        
        // Check for orphaned references
        $orphaned_issues = [];
        
        // Check if all product categories exist
        $categories_xml = CategoryXML::getAll();
        $valid_categories = [];
        foreach ($categories_xml->category as $cat) {
            $valid_categories[] = (string)$cat;
        }
        
        foreach ($products_xml->product as $product) {
            $category = (string)$product->category;
            if (!in_array($category, $valid_categories)) {
                $orphaned_issues[] = [
                    'type' => 'product_category',
                    'id' => (string)$product['id'],
                    'name' => (string)$product->name,
                    'issue' => "Product references non-existent category: $category"
                ];
            }
        }
        
        // Check for duplicate IDs
        $duplicate_issues = [];
        $user_ids = [];
        $product_ids = [];
        
        foreach ($users_xml->user as $user) {
            $id = (string)$user->id;
            if (in_array($id, $user_ids)) {
                $duplicate_issues[] = [
                    'type' => 'duplicate_user_id',
                    'id' => $id,
                    'issue' => "Duplicate user ID: $id"
                ];
            }
            $user_ids[] = $id;
        }
        
        foreach ($products_xml->product as $product) {
            $id = (string)$product['id'];
            if (in_array($id, $product_ids)) {
                $duplicate_issues[] = [
                    'type' => 'duplicate_product_id',
                    'id' => $id,
                    'issue' => "Duplicate product ID: $id"
                ];
            }
            $product_ids[] = $id;
        }
        
        if (!empty($orphaned_issues) || !empty($duplicate_issues)) {
            $validation_results['integrity'] = [
                'status' => 'warning',
                'orphaned' => $orphaned_issues,
                'duplicates' => $duplicate_issues
            ];
        } else {
            $validation_results['integrity'] = [
                'status' => 'success',
                'message' => 'No integrity issues found'
            ];
        }
        
        // Check file permissions
        $permission_issues = [];
        $xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
        
        foreach ($xml_files as $file) {
            $filepath = __DIR__ . '/../xml/' . $file;
            if (file_exists($filepath)) {
                if (!is_readable($filepath)) {
                    $permission_issues[] = "Cannot read $file";
                }
                if (!is_writable($filepath)) {
                    $permission_issues[] = "Cannot write to $file";
                }
            }
        }
        
        if (!empty($permission_issues)) {
            $validation_results['permissions'] = [
                'status' => 'error',
                'issues' => $permission_issues
            ];
        } else {
            $validation_results['permissions'] = [
                'status' => 'success',
                'message' => 'All XML files have proper permissions'
            ];
        }
        
    } catch (Exception $e) {
        $errors[] = 'Validation failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XML Validation - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .validation-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        .status-success {
            color: #28a745;
            font-weight: bold;
        }
        .status-error {
            color: #dc3545;
            font-weight: bold;
        }
        .status-warning {
            color: #ffc107;
            font-weight: bold;
        }
        .issue-item {
            background: #f8f9fa;
            border-left: 4px solid #dc3545;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            border-radius: 0 4px 4px 0;
        }
        .issue-item.warning {
            border-left-color: #ffc107;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>XML Data Validation</h2>
            </div>

            <!-- Validation Form -->
            <div class="validation-card p-4 mb-4">
                <h4 class="mb-3">Run Validation</h4>
                <p class="text-muted">Validate XML data integrity, check for errors, and identify potential issues.</p>
                <form method="post">
                    <button type="submit" name="validate" class="btn btn-primary">
                        <i class="fas fa-check-circle"></i> Run Full Validation
                    </button>
                </form>
            </div>

            <!-- Validation Results -->
            <?php if (!empty($validation_results)): ?>
                <?php foreach ($validation_results as $section => $result): ?>
                <div class="validation-card p-4 mb-4">
                    <h4 class="mb-3">
                        <?= ucfirst($section) ?> 
                        <span class="status-<?= $result['status'] ?>">
                            <?= strtoupper($result['status']) ?>
                        </span>
                    </h4>
                    
                    <?php if ($result['status'] === 'success'): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?= htmlspecialchars($result['message']) ?>
                            <?php if (isset($result['count'])): ?>
                                (<?= $result['count'] ?> items)
                            <?php endif; ?>
                        </div>
                    <?php elseif ($result['status'] === 'error'): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            Found <?= $result['count'] ?? count($result['issues']) ?> issues
                        </div>
                        
                        <?php if (isset($result['issues'])): ?>
                            <?php foreach ($result['issues'] as $issue): ?>
                            <div class="issue-item">
                                <strong><?= htmlspecialchars($issue['id'] ?? $issue['type'] ?? 'Unknown') ?></strong>
                                <?php if (isset($issue['username'])): ?>
                                    (<?= htmlspecialchars($issue['username']) ?>)
                                <?php elseif (isset($issue['name'])): ?>
                                    (<?= htmlspecialchars($issue['name']) ?>)
                                <?php endif; ?>
                                <br>
                                <?php if (isset($issue['errors'])): ?>
                                    <?php foreach ($issue['errors'] as $error): ?>
                                        <span class="text-danger">• <?= htmlspecialchars($error) ?></span><br>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-danger"><?= htmlspecialchars($issue['issue']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                    <?php elseif ($result['status'] === 'warning'): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Found potential issues
                        </div>
                        
                        <?php if (isset($result['orphaned'])): ?>
                            <h6>Orphaned References:</h6>
                            <?php foreach ($result['orphaned'] as $issue): ?>
                            <div class="issue-item warning">
                                <strong><?= htmlspecialchars($issue['id']) ?></strong>
                                (<?= htmlspecialchars($issue['name']) ?>)
                                <br>
                                <span class="text-warning"><?= htmlspecialchars($issue['issue']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <?php if (isset($result['duplicates'])): ?>
                            <h6>Duplicate IDs:</h6>
                            <?php foreach ($result['duplicates'] as $issue): ?>
                            <div class="issue-item warning">
                                <strong><?= htmlspecialchars($issue['id']) ?></strong>
                                <br>
                                <span class="text-warning"><?= htmlspecialchars($issue['issue']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- General XML Health Check -->
            <div class="validation-card p-4">
                <h4 class="mb-3">XML Health Check</h4>
                <div class="row">
                    <div class="col-md-6">
                        <h6>File Status</h6>
                        <?php
                        $xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
                        foreach ($xml_files as $file):
                            $filepath = __DIR__ . '/../xml/' . $file;
                            $exists = file_exists($filepath);
                            $readable = $exists ? is_readable($filepath) : false;
                            $writable = $exists ? is_writable($filepath) : false;
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?= $file ?></span>
                            <div>
                                <?php if ($exists): ?>
                                    <span class="badge bg-success">Exists</span>
                                    <?php if ($readable): ?>
                                        <span class="badge bg-info">Readable</span>
                                    <?php endif; ?>
                                    <?php if ($writable): ?>
                                        <span class="badge bg-warning">Writable</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-danger">Missing</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-md-6">
                        <h6>Quick Stats</h6>
                        <?php
                        try {
                            $users_count = count(UserXML::getAll()->user);
                            $products_count = count(ProductXML::getAll()->product);
                            $categories_count = count(CategoryXML::getAll()->category);
                            $transactions_count = count(TransactionXML::getAll()->transaction);
                            $payments_count = count(PaymentXML::getAll()->payment);
                        } catch (Exception $e) {
                            $users_count = $products_count = $categories_count = $transactions_count = $payments_count = 'Error';
                        }
                        ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Users:</span>
                            <strong><?= $users_count ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Products:</span>
                            <strong><?= $products_count ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Categories:</span>
                            <strong><?= $categories_count ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Transactions:</span>
                            <strong><?= $transactions_count ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Payments:</span>
                            <strong><?= $payments_count ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>




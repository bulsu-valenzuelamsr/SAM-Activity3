<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}

require_once '../includes/xml_functions.php';

$message = '';
$error = '';

// Handle backup creation
if (isset($_POST['create_backup'])) {
    try {
        if (XMLBackup::createBackup()) {
            $message = 'Full backup created successfully!';
        } else {
            $error = 'Failed to create backup.';
        }
    } catch (Exception $e) {
        $error = 'Error creating backup: ' . $e->getMessage();
    }
}

// Handle single file backup
if (isset($_POST['backup_file'])) {
    $filename = $_POST['backup_file'];
    try {
        if (XMLBackup::createBackup($filename)) {
            $message = "Backup of $filename created successfully!";
        } else {
            $error = "Failed to create backup of $filename.";
        }
    } catch (Exception $e) {
        $error = 'Error creating backup: ' . $e->getMessage();
    }
}

// Handle restore
if (isset($_POST['restore_backup'])) {
    $backup_file = $_POST['restore_backup'];
    try {
        if (XMLBackup::restoreBackup($backup_file)) {
            $message = "Backup restored successfully from $backup_file!";
        } else {
            $error = "Failed to restore backup from $backup_file.";
        }
    } catch (Exception $e) {
        $error = 'Error restoring backup: ' . $e->getMessage();
    }
}

// Get list of backups
$backups = XMLBackup::listBackups();

// Get XML files info
$xml_files = [
    'users.xml' => 'User accounts and authentication data',
    'products.xml' => 'Product catalog and inventory',
    'categories.xml' => 'Product categories',
    'transactions.xml' => 'Order transactions and history',
    'payments.xml' => 'Payment records and receipts'
];

$xml_info = [];
foreach ($xml_files as $file => $description) {
    $filepath = __DIR__ . '/../xml/' . $file;
    if (file_exists($filepath)) {
        $xml_info[$file] = [
            'description' => $description,
            'size' => filesize($filepath),
            'modified' => date('Y-m-d H:i:s', filemtime($filepath)),
            'exists' => true
        ];
    } else {
        $xml_info[$file] = [
            'description' => $description,
            'size' => 0,
            'modified' => 'Never',
            'exists' => false
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XML Backup & Restore - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .backup-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        .file-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .backup-item {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }
        .btn-backup {
            background: #28a745;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1rem;
        }
        .btn-restore {
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1rem;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1rem;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>XML Backup & Restore</h2>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- XML Files Status -->
            <div class="backup-card p-4 mb-4">
                <h4 class="mb-3">XML Files Status</h4>
                <div class="row">
                    <?php foreach ($xml_info as $file => $info): ?>
                    <div class="col-md-6 mb-3">
                        <div class="file-info">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1"><?= htmlspecialchars($file) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($info['description']) ?></small>
                                </div>
                                <div class="text-end">
                                    <?php if ($info['exists']): ?>
                                        <span class="badge bg-success">Active</span>
                                        <br><small class="text-muted">
                                            <?= number_format($info['size'] / 1024, 1) ?> KB<br>
                                            Modified: <?= $info['modified'] ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Missing</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($info['exists']): ?>
                            <div class="mt-2">
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="backup_file" value="<?= htmlspecialchars($file) ?>">
                                    <button type="submit" class="btn btn-sm btn-backup">Backup This File</button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Create Full Backup -->
            <div class="backup-card p-4 mb-4">
                <h4 class="mb-3">Create Full Backup</h4>
                <p class="text-muted">Create a complete backup of all XML files as a ZIP archive.</p>
                <form method="post">
                    <button type="submit" name="create_backup" class="btn btn-backup">
                        <i class="fas fa-download"></i> Create Full Backup
                    </button>
                </form>
            </div>

            <!-- Existing Backups -->
            <div class="backup-card p-4">
                <h4 class="mb-3">Existing Backups</h4>
                <?php if (empty($backups)): ?>
                    <p class="text-muted">No backups found.</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($backups as $backup): ?>
                        <div class="col-md-6 mb-3">
                            <div class="backup-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($backup['filename']) ?></h6>
                                        <small class="text-muted">
                                            Size: <?= number_format($backup['size'] / 1024, 1) ?> KB<br>
                                            Created: <?= $backup['date'] ?>
                                        </small>
                                    </div>
                                    <div>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="restore_backup" value="<?= htmlspecialchars($backup['filename']) ?>">
                                            <button type="submit" class="btn btn-sm btn-restore" 
                                                    onclick="return confirm('Are you sure you want to restore this backup? This will overwrite current data.')">
                                                Restore
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- XML Storage Statistics -->
            <div class="backup-card p-4 mt-4">
                <h4 class="mb-3">Storage Statistics</h4>
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-primary"><?= count($xml_info) ?></h5>
                            <small class="text-muted">XML Files</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-success"><?= count($backups) ?></h5>
                            <small class="text-muted">Backups</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-info">
                                <?= number_format(array_sum(array_column($xml_info, 'size')) / 1024, 1) ?> KB
                            </h5>
                            <small class="text-muted">Total Size</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h5 class="text-warning">
                                <?= count(array_filter($xml_info, function($info) { return $info['exists']; })) ?>
                            </h5>
                            <small class="text-muted">Active Files</small>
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




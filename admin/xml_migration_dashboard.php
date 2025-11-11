<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}

require_once '../includes/xml_functions.php';
require_once '../includes/xml_optimizer.php';
require_once '../includes/xml_migration.php';

$message = '';
$error = '';
$migration_results = null;

// Handle migration actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            case 'run_migration':
                $migration_results = XMLMigration::runCompleteMigration();
                $message = 'Migration completed successfully!';
                break;
                
            case 'optimize_xml':
                $optimized = XMLMigration::optimizeXMLFiles();
                $message = 'Optimized ' . count($optimized) . ' XML files: ' . implode(', ', $optimized);
                break;
                
            case 'create_indexes':
                $indexed = XMLMigration::createAllIndexes();
                $message = 'Created indexes for ' . count($indexed) . ' XML files: ' . implode(', ', $indexed);
                break;
                
            case 'validate_xml':
                $validation_results = XMLMigration::validateAllXML();
                $valid_count = count(array_filter($validation_results, function($result) {
                    return $result['status'] === 'valid';
                }));
                $message = "Validation completed: $valid_count files valid out of " . count($validation_results);
                break;
                
            case 'create_backup':
                $backup_path = XMLMigration::createFullBackup();
                if ($backup_path) {
                    $message = 'Backup created successfully: ' . basename($backup_path);
                } else {
                    $error = 'Failed to create backup';
                }
                break;
        }
    } catch (Exception $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}

// Get current system status
$xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
$system_status = [];

foreach ($xml_files as $file) {
    $filepath = __DIR__ . '/../xml/' . $file;
    if (file_exists($filepath)) {
        $system_status[$file] = [
            'exists' => true,
            'size' => filesize($filepath),
            'modified' => date('Y-m-d H:i:s', filemtime($filepath)),
            'readable' => is_readable($filepath),
            'writable' => is_writable($filepath)
        ];
    } else {
        $system_status[$file] = [
            'exists' => false,
            'size' => 0,
            'modified' => 'Never',
            'readable' => false,
            'writable' => false
        ];
    }
}

// Check for existing indexes
$index_files = [];
foreach ($xml_files as $file) {
    $index_file = str_replace('.xml', '_index.json', $file);
    $index_path = __DIR__ . '/../xml/' . $index_file;
    $index_files[$file] = file_exists($index_path);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XML Migration Dashboard - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .migration-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        .status-ok { background-color: #28a745; }
        .status-warning { background-color: #ffc107; }
        .status-error { background-color: #dc3545; }
        .migration-step {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #007bff;
        }
        .migration-step.completed {
            border-left-color: #28a745;
            background: #d4edda;
        }
        .migration-step.error {
            border-left-color: #dc3545;
            background: #f8d7da;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>XML Migration Dashboard</h2>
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

            <!-- System Status -->
            <div class="migration-card p-4 mb-4">
                <h4 class="mb-3">System Status</h4>
                <div class="row">
                    <?php foreach ($system_status as $file => $status): ?>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="status-indicator status-<?= $status['exists'] && $status['readable'] && $status['writable'] ? 'ok' : ($status['exists'] ? 'warning' : 'error') ?>"></span>
                                <strong><?= htmlspecialchars($file) ?></strong>
                            </div>
                            <div class="text-end">
                                <?php if ($status['exists']): ?>
                                    <small class="text-muted">
                                        <?= number_format($status['size'] / 1024, 1) ?> KB<br>
                                        <?= $status['modified'] ?>
                                    </small>
                                <?php else: ?>
                                    <span class="badge bg-danger">Missing</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-1">
                            <?php if ($status['exists']): ?>
                                <span class="badge bg-<?= $status['readable'] ? 'success' : 'danger' ?>">Readable</span>
                                <span class="badge bg-<?= $status['writable'] ? 'success' : 'danger' ?>">Writable</span>
                                <span class="badge bg-<?= $index_files[$file] ? 'info' : 'secondary' ?>">Indexed</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Migration Actions -->
            <div class="migration-card p-4 mb-4">
                <h4 class="mb-3">Migration Actions</h4>
                <div class="row">
                    <div class="col-md-6">
                        <h6>Quick Actions</h6>
                        <div class="d-grid gap-2">
                            <form method="post" class="d-inline">
                                <input type="hidden" name="action" value="create_backup">
                                <button type="submit" class="btn btn-warning w-100">Create Backup</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="action" value="optimize_xml">
                                <button type="submit" class="btn btn-info w-100">Optimize XML Files</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="action" value="create_indexes">
                                <button type="submit" class="btn btn-primary w-100">Create Indexes</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="action" value="validate_xml">
                                <button type="submit" class="btn btn-secondary w-100">Validate XML</button>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6>Complete Migration</h6>
                        <p class="text-muted">Run the complete migration process including backup, optimization, and indexing.</p>
                        <form method="post">
                            <input type="hidden" name="action" value="run_migration">
                            <button type="submit" class="btn btn-success w-100" 
                                    onclick="return confirm('This will run the complete migration process. Continue?')">
                                Run Complete Migration
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Migration Results -->
            <?php if ($migration_results): ?>
            <div class="migration-card p-4">
                <h4 class="mb-3">Migration Results</h4>
                
                <div class="migration-step <?= $migration_results['backup_created'] ? 'completed' : 'error' ?>">
                    <h6>Backup Creation</h6>
                    <?php if ($migration_results['backup_created']): ?>
                        <span class="text-success">✓ Backup created successfully</span>
                    <?php else: ?>
                        <span class="text-danger">✗ Failed to create backup</span>
                    <?php endif; ?>
                </div>
                
                <div class="migration-step <?= !empty($migration_results['files_migrated']) ? 'completed' : '' ?>">
                    <h6>File Migration</h6>
                    <?php if (!empty($migration_results['files_migrated'])): ?>
                        <span class="text-success">✓ Migrated <?= count($migration_results['files_migrated']) ?> files</span>
                        <ul class="list-unstyled mt-2">
                            <?php foreach ($migration_results['files_migrated'] as $file): ?>
                                <li><small>• <?= htmlspecialchars($file) ?></small></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <span class="text-muted">No files needed migration</span>
                    <?php endif; ?>
                </div>
                
                <div class="migration-step <?= !empty($migration_results['xml_optimized']) ? 'completed' : '' ?>">
                    <h6>XML Optimization</h6>
                    <?php if (!empty($migration_results['xml_optimized'])): ?>
                        <span class="text-success">✓ Optimized <?= count($migration_results['xml_optimized']) ?> files</span>
                        <ul class="list-unstyled mt-2">
                            <?php foreach ($migration_results['xml_optimized'] as $file): ?>
                                <li><small>• <?= htmlspecialchars($file) ?></small></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <span class="text-muted">No files optimized</span>
                    <?php endif; ?>
                </div>
                
                <div class="migration-step <?= !empty($migration_results['indexes_created']) ? 'completed' : '' ?>">
                    <h6>Index Creation</h6>
                    <?php if (!empty($migration_results['indexes_created'])): ?>
                        <span class="text-success">✓ Created indexes for <?= count($migration_results['indexes_created']) ?> files</span>
                        <ul class="list-unstyled mt-2">
                            <?php foreach ($migration_results['indexes_created'] as $file): ?>
                                <li><small>• <?= htmlspecialchars($file) ?></small></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <span class="text-muted">No indexes created</span>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($migration_results['errors'])): ?>
                <div class="migration-step error">
                    <h6>Errors</h6>
                    <ul class="list-unstyled">
                        <?php foreach ($migration_results['errors'] as $error): ?>
                            <li><span class="text-danger">• <?= htmlspecialchars($error) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Migration Benefits -->
            <div class="migration-card p-4 mt-4">
                <h4 class="mb-3">Migration Benefits</h4>
                <div class="row">
                    <div class="col-md-4">
                        <h6>Performance</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> Faster XML operations</li>
                            <li><i class="fas fa-check text-success"></i> Caching for better performance</li>
                            <li><i class="fas fa-check text-success"></i> Indexed searches</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6>Reliability</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> Automatic backups</li>
                            <li><i class="fas fa-check text-success"></i> Data validation</li>
                            <li><i class="fas fa-check text-success"></i> Error handling</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6>Maintenance</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> Centralized XML functions</li>
                            <li><i class="fas fa-check text-success"></i> Easy monitoring</li>
                            <li><i class="fas fa-check text-success"></i> Optimization tools</li>
                        </ul>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>




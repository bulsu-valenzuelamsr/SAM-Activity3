<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}

require_once '../includes/xml_functions.php';
require_once '../includes/xml_optimizer.php';

$message = '';
$error = '';

// Handle optimization actions
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    $filename = $_POST['filename'] ?? '';
    
    try {
        switch ($action) {
            case 'optimize':
                XMLOptimizer::optimizeXML($filename);
                $message = "Optimized $filename successfully!";
                break;
                
            case 'defragment':
                XMLOptimizer::defragment($filename);
                $message = "Defragmented $filename successfully!";
                break;
                
            case 'create_indexes':
                XMLOptimizer::createIndexes($filename);
                $message = "Created indexes for $filename successfully!";
                break;
                
            case 'clear_cache':
                XMLOptimizer::clearCache($filename);
                $message = "Cleared cache for $filename successfully!";
                break;
                
            case 'create_compressed_backup':
                $backup_file = XMLOptimizer::createCompressedBackup($filename);
                $message = "Created compressed backup: " . basename($backup_file);
                break;
        }
    } catch (Exception $e) {
        $error = "Error performing action: " . $e->getMessage();
    }
}

// Get XML files and their statistics
$xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
$file_stats = [];

foreach ($xml_files as $file) {
    try {
        $stats = XMLOptimizer::getStats($file);
        $file_stats[$file] = $stats;
    } catch (Exception $e) {
        $file_stats[$file] = [
            'file_size' => 0,
            'element_count' => 0,
            'last_modified' => 'Error',
            'cache_status' => 'error',
            'error' => $e->getMessage()
        ];
    }
}

// Get system performance metrics
$performance_metrics = [
    'memory_usage' => memory_get_usage(true),
    'peak_memory' => memory_get_peak_usage(true),
    'cache_size' => count(XMLOptimizer::$cache ?? []),
    'xml_files_count' => count(array_filter($xml_files, function($file) {
        return file_exists(__DIR__ . '/../xml/' . $file);
    }))
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XML Performance - Cafe Joy Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .performance-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        .metric-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #007bff;
        }
        .metric-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .file-stats {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .btn-action {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>XML Performance Monitor</h2>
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

            <!-- System Performance Metrics -->
            <div class="performance-card p-4 mb-4">
                <h4 class="mb-3">System Performance</h4>
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <div class="metric-value"><?= number_format($performance_metrics['memory_usage'] / 1024 / 1024, 1) ?> MB</div>
                            <div class="metric-label">Memory Usage</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <div class="metric-value"><?= number_format($performance_metrics['peak_memory'] / 1024 / 1024, 1) ?> MB</div>
                            <div class="metric-label">Peak Memory</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <div class="metric-value"><?= $performance_metrics['cache_size'] ?></div>
                            <div class="metric-label">Cached Files</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <div class="metric-value"><?= $performance_metrics['xml_files_count'] ?></div>
                            <div class="metric-label">XML Files</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- XML Files Performance -->
            <div class="performance-card p-4 mb-4">
                <h4 class="mb-3">XML Files Performance</h4>
                <div class="row">
                    <?php foreach ($file_stats as $file => $stats): ?>
                    <div class="col-md-6 mb-3">
                        <div class="file-stats">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="mb-0"><?= htmlspecialchars($file) ?></h6>
                                <span class="badge bg-<?= $stats['cache_status'] === 'cached' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($stats['cache_status']) ?>
                                </span>
                            </div>
                            
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="metric-value" style="font-size: 1rem;">
                                        <?= number_format($stats['file_size'] / 1024, 1) ?> KB
                                    </div>
                                    <div class="metric-label">Size</div>
                                </div>
                                <div class="col-4">
                                    <div class="metric-value" style="font-size: 1rem;">
                                        <?= $stats['element_count'] ?>
                                    </div>
                                    <div class="metric-label">Elements</div>
                                </div>
                                <div class="col-4">
                                    <div class="metric-value" style="font-size: 1rem;">
                                        <?= $stats['last_modified'] ?>
                                    </div>
                                    <div class="metric-label">Modified</div>
                                </div>
                            </div>
                            
                            <?php if (isset($stats['error'])): ?>
                                <div class="alert alert-danger mt-2 mb-0">
                                    <small>Error: <?= htmlspecialchars($stats['error']) ?></small>
                                </div>
                            <?php else: ?>
                                <div class="action-buttons mt-2">
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="optimize">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($file) ?>">
                                        <button type="submit" class="btn btn-sm btn-primary btn-action">Optimize</button>
                                    </form>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="defragment">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($file) ?>">
                                        <button type="submit" class="btn btn-sm btn-warning btn-action">Defragment</button>
                                    </form>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="create_indexes">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($file) ?>">
                                        <button type="submit" class="btn btn-sm btn-info btn-action">Create Indexes</button>
                                    </form>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="clear_cache">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($file) ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary btn-action">Clear Cache</button>
                                    </form>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="create_compressed_backup">
                                        <input type="hidden" name="filename" value="<?= htmlspecialchars($file) ?>">
                                        <button type="submit" class="btn btn-sm btn-success btn-action">Backup</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Performance Tips -->
            <div class="performance-card p-4">
                <h4 class="mb-3">Performance Tips</h4>
                <div class="row">
                    <div class="col-md-6">
                        <h6>Optimization</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> Use indexes for frequently searched fields</li>
                            <li><i class="fas fa-check text-success"></i> Defragment XML files regularly</li>
                            <li><i class="fas fa-check text-success"></i> Clear cache when data changes</li>
                            <li><i class="fas fa-check text-success"></i> Use batch operations for multiple updates</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Monitoring</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-info text-info"></i> Monitor memory usage during operations</li>
                            <li><i class="fas fa-info text-info"></i> Check file sizes and element counts</li>
                            <li><i class="fas fa-info text-info"></i> Verify cache status for performance</li>
                            <li><i class="fas fa-info text-info"></i> Create regular backups</li>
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




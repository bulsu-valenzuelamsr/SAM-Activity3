<nav class="col-md-2 d-none d-md-block sidebar py-4">
    <div class="text-center mb-4">
        <div class="sidebar-logo-badge">
            <img src="../assets/images/logo.png" alt="Cafe Joy Logo">
        </div>
        <div class="fw-bold mt-2" style="font-size:1.2em;">Cafe Joy Admin</div>
    </div>
    <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="manage_products.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_products.php' ? 'active' : '' ?>">Manage Products</a>
    <a href="manage_categories.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_categories.php' ? 'active' : '' ?>">Manage Categories</a>
    <a href="manage_users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : '' ?>">Manage Users</a>
    <a href="payment_logs.php" class="<?= basename($_SERVER['PHP_SELF']) == 'payment_logs.php' ? 'active' : '' ?>">Payment Logs</a>
    <a href="reports.php" class="<?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : '' ?>">Reports</a>
    <hr style="border-color: rgba(255,255,255,0.2); margin: 1rem 0;">
    <a href="xml_migration_dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'xml_migration_dashboard.php' ? 'active' : '' ?>">XML Migration</a>
    <a href="xml_backup.php" class="<?= basename($_SERVER['PHP_SELF']) == 'xml_backup.php' ? 'active' : '' ?>">XML Backup</a>
    <a href="xml_validation.php" class="<?= basename($_SERVER['PHP_SELF']) == 'xml_validation.php' ? 'active' : '' ?>">XML Validation</a>
    <a href="xml_performance.php" class="<?= basename($_SERVER['PHP_SELF']) == 'xml_performance.php' ? 'active' : '' ?>">XML Performance</a>
    <div style="flex:1 1 auto;"></div>
    <a href="../logout.php" style="position:absolute; bottom:32px; left:0; width:100%; text-align:center; color:#fff; font-weight:600;">Logout</a>
</nav> 
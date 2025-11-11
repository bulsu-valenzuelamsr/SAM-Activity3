<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}

$users_xml = simplexml_load_file(__DIR__.'/../xml/users.xml');
$users = [];
foreach ($users_xml->user as $user) {
    // Only include non-admin users
    if ((string)$user->role !== 'admin') {
        $users[] = $user;
    }
}

// Sort users by creation date (newest first)
usort($users, function($a, $b) {
    return strtotime((string)$b->created_at) - strtotime((string)$a->created_at);
});

// Handle user deletion
if (isset($_POST['delete_user']) && isset($_POST['user_id']) && isset($_POST['admin_password'])) {
    $delete_id = $_POST['user_id'];
    $admin_password = $_POST['admin_password'];
    
    // Find admin user to verify password
    $admin_user = null;
    foreach ($users_xml->user as $user) {
        if ((string)$user->role === 'admin') {
            $admin_user = $user;
            break;
        }
    }
    
    if ($admin_user && password_verify($admin_password, (string)$admin_user->password_hash)) {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->load(__DIR__.'/../xml/users.xml');
        $xpath = new DOMXPath($dom);
        $found = false;
        
        foreach ($xpath->query("/users/user[id='$delete_id']") as $node) {
            // Don't allow deleting admin users
            if ((string)$node->getElementsByTagName('role')->item(0)->nodeValue === 'admin') {
                header('Location: manage_users.php?error=admin');
                exit;
            }
            $node->parentNode->removeChild($node);
            $found = true;
        }
        
        if ($found) {
            if ($dom->save(__DIR__.'/../xml/users.xml')) {
                header('Location: manage_users.php?deleted=1');
                exit;
            } else {
                header('Location: manage_users.php?error=save');
                exit;
            }
        } else {
            header('Location: manage_users.php?error=notfound');
            exit;
        }
    } else {
        header('Location: manage_users.php?error=password');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Cafe Joy Admin</title>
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
        .btn-delete { 
            background: #e57373; 
            color: #fff; 
            border-radius: 8px; 
            padding: 0.25rem 0.8rem; 
            font-size: 0.95rem; 
            font-weight: 600; 
        }
        .btn-delete:hover { 
            background: #c62828; 
            color: #fff; 
        }
        .table-responsive {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            padding: 0.5rem 1.2rem 1.2rem 1.2rem;
        }
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-verified {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-unverified {
            background: #fff3e0;
            color: #ef6c00;
        }
        .role-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .role-admin {
            background: #e3f2fd;
            color: #1565c0;
        }
        .role-user {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        .modal-content {
            border-radius: 14px;
            border: none;
        }
        .modal-header {
            border-bottom: 2px solid #d2b48c;
            background: #fff;
            border-radius: 14px 14px 0 0;
        }
        .modal-footer {
            border-top: 2px solid #d2b48c;
            background: #fff;
            border-radius: 0 0 14px 14px;
        }
        .modal-title {
            color: #6f4e37;
            font-weight: 700;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto dashboard-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Users</h2>
            </div>
            <!-- Toasts for Admin User Actions -->
            <?php if (isset($_GET['deleted'])): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="adminUserSuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">User deleted successfully!</div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php elseif (isset($_GET['error'])): ?>
              <?php if ($_GET['error'] === 'admin'): ?>
                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
                  <div id="adminUserErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                      <div class="toast-body">Cannot delete admin users.</div>
                      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                  </div>
                </div>
              <?php elseif ($_GET['error'] === 'save'): ?>
                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
                  <div id="adminUserErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                      <div class="toast-body">Error: Could not save changes to users.xml.</div>
                      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                  </div>
                </div>
              <?php elseif ($_GET['error'] === 'notfound'): ?>
                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
                  <div id="adminUserErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                      <div class="toast-body">User not found or already deleted.</div>
                      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                  </div>
                </div>
              <?php elseif ($_GET['error'] === 'password'): ?>
                <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
                  <div id="adminUserErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                      <div class="toast-body">Incorrect admin password.</div>
                      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var successToast = document.getElementById('adminUserSuccessToast');
                if (successToast) {
                    var toast = new bootstrap.Toast(successToast, { autohide: true, delay: 3000 });
                    toast.show();
                }
                var errorToast = document.getElementById('adminUserErrorToast');
                if (errorToast) {
                    var toast = new bootstrap.Toast(errorToast, { autohide: true, delay: 3500 });
                    toast.show();
                }
            });
            </script>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Role</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user->id) ?></td>
                            <td><?= htmlspecialchars($user->username) ?></td>
                            <td><?= htmlspecialchars($user->email) ?></td>
                            <td>
                                <span class="status-badge status-<?= (string)$user->status ?>">
                                    <?= ucfirst((string)$user->status) ?>
                                </span>
                            </td>
                            <td>
                                <span class="role-badge role-<?= (string)$user->role ?>">
                                    <?= ucfirst((string)$user->role) ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y h:i A', strtotime((string)$user->created_at)) ?></td>
                            <td>
                                <?php if ((string)$user->role !== 'admin'): ?>
                                    <button type="button" class="btn btn-sm btn-delete" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#deleteModal<?= $user->id ?>">
                                        Delete
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <!-- Delete Confirmation Modal -->
                        <?php if ((string)$user->role !== 'admin'): ?>
                        <div class="modal fade" id="deleteModal<?= $user->id ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Confirm User Deletion</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="post">
                                        <div class="modal-body">
                                            <p>Are you sure you want to delete user <strong><?= htmlspecialchars($user->username) ?></strong>?</p>
                                            <p class="text-danger mb-3">This action cannot be undone.</p>
                                            <div class="mb-3">
                                                <label for="admin_password<?= $user->id ?>" class="form-label">Enter Admin Password</label>
                                                <input type="password" class="form-control" id="admin_password<?= $user->id ?>" 
                                                       name="admin_password" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <input type="hidden" name="user_id" value="<?= $user->id ?>">
                                            <button type="submit" name="delete_user" class="btn btn-delete">Delete User</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
</body>
</html>

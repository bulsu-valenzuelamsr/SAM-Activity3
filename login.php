<?php
require_once __DIR__ . '/config.php';
session_start();
$error = '';

// --- Remember Me: Auto-login if cookie exists and session not set ---
if (!isset($_SESSION['user_id']) && isset($_COOKIE['rememberme'])) {
    $remember_token = $_COOKIE['rememberme'];
    $users_xml = simplexml_load_file(__DIR__.'/xml/users.xml');
    foreach ($users_xml->user as $user) {
        if ((string)$user->remember_token === $remember_token && (string)$user->status === 'verified') {
            // Restore session
            $_SESSION['username'] = (string)$user->username;
            $_SESSION['email'] = (string)$user->email;
            $_SESSION['role'] = (string)$user->role;
            $_SESSION['user_id'] = (string)$user->id;
            // Redirect based on role
            if ($_SESSION['role'] === 'admin') {
                header('Location: admin/dashboard.php');
                exit;
            } else {
                header('Location: user/product_list.php');
                exit;
            }
        }
    }
}
// --- End Remember Me auto-login ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $users_xml = simplexml_load_file(__DIR__.'/xml/users.xml');
        $found = false;
        foreach ($users_xml->user as $user) {
            if ((string)$user->email === $email && (string)$user->status === 'verified') {
                if (password_verify($password, (string)$user->password_hash)) {
                    // Set session variables
                    $_SESSION['username'] = (string)$user->username;
                    $_SESSION['email'] = (string)$user->email;
                    $_SESSION['role'] = (string)$user->role;
                    $_SESSION['user_id'] = (string)$user->id;
                    $found = true;
                    // --- Remember Me: Set token and cookie ---
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $user->remember_token = $token;
                        setcookie('rememberme', $token, time() + (86400 * 7), "/", "", false, true); // 7 days, HTTP only
                        $users_xml->asXML(__DIR__.'/xml/users.xml');
                    } else {
                        // Remove token if not checked
                        if (isset($user->remember_token)) unset($user->remember_token);
                        setcookie('rememberme', '', time() - 3600, "/");
                        $users_xml->asXML(__DIR__.'/xml/users.xml');
                    }
                    // Redirect based on role
                    if ($_SESSION['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                        exit;
                    } else {
                        header('Location: user/product_list.php');
                        exit;
                    }
                } else {
                    $error = 'Incorrect password.';
                }
            }
        }
        if (!$found && !$error) {
            $error = 'Account not found or not verified.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center" style="background: none;">
    <div class="col-md-6 col-lg-5">
        <div class="card coffee-card p-4">
            <div class="text-center mb-3">
                <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img mb-2">
                <div class="brand mb-2">Cafe Joy</div>
                <h3 class="mb-3">Login</h3>
            </div>
            <!-- Error Toast -->
            <?php if (!empty($error)): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="loginErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">
                    <?= htmlspecialchars($error) ?>
                  </div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label" for="remember">Remember Me</label>
                </div>
                <button type="submit" class="btn btn-coffee w-100">Login</button>
                <div class="text-center mt-3">
                    <a href="/store/forgot_password.php" class="text-decoration-none" style="color:#6f4e37;">Forgot Password?</a>
                </div>
                <div class="text-center mt-2">
                    Don't have an account? <a href="/store/signup.php" class="text-decoration-none" style="color:#6f4e37;">Sign Up</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var errorToast = document.getElementById('loginErrorToast');
    if (errorToast) {
        var toast = new bootstrap.Toast(errorToast, { autohide: true, delay: 3000 });
        toast.show();
    }
});
</script>
</body>
</html> 
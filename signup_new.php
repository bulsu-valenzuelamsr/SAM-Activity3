<?php
session_start();
// Disable caching for debugging
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

echo "<!-- DEBUG: NEW FILE - NO RECAPTCHA VERSION -->";
require_once __DIR__ . '/config.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate fields
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Load users.xml
        $users_xml = simplexml_load_file(__DIR__.'/xml/users.xml');
        $user_exists = false;
        foreach ($users_xml->user as $user) {
            if ((string)$user->email === $email || (string)$user->username === $username) {
                $user_exists = true;
                break;
            }
        }
        if ($user_exists) {
            $error = 'Username or email already exists.';
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            // Generate verification token
            $token = bin2hex(random_bytes(16));
            // Prepare verification link
            $verification_link = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/verify.php?email=' . urlencode($email) . '&token=' . $token;
            require_once __DIR__ . '/includes/email_helper.php';
            $email_sent = sendVerificationEmail($email, $username, $verification_link);

            $new_user = $users_xml->addChild('user');
            $new_user->addChild('id', count($users_xml->user) + 1);
            $new_user->addChild('username', htmlspecialchars($username));
            $new_user->addChild('email', htmlspecialchars($email));
            $new_user->addChild('password_hash', $password_hash);

            if (!REQUIRE_EMAIL_VERIFICATION) {
                $new_user->addChild('status', 'verified');
                $new_user->addChild('verification_token', '');
            } else {
                $new_user->addChild('status', 'unverified');
                $new_user->addChild('verification_token', $token);
            }

            $new_user->addChild('created_at', date('c'));
            $new_user->addChild('role', 'user');
            $users_xml->asXML(__DIR__.'/xml/users.xml');

            if (!REQUIRE_EMAIL_VERIFICATION) {
                $success = 'Registration successful! You can now login.';
            } else {
                $success = 'Registration successful! Please check your email to verify your account.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up NEW - Cafe Joy (<?= date('H:i:s') ?>)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center" style="background: none;">
    <div class="col-md-6 col-lg-5">
        <div class="card coffee-card p-4">
            <div class="text-center mb-3">
                <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img mb-2">
                <div class="brand mb-2">Cafe Joy</div>
                <h3 class="mb-3" style="color:#6f4e37;">Sign Up NEW</h3>
                <div class="alert alert-success" style="font-size: 0.8em;">
                    <strong>SUCCESS:</strong> This is the NEW version without reCAPTCHA!
                </div>
            </div>
            <!-- Error Toast -->
            <?php if (!empty($error)): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="signupErrorToast" class="toast align-items-center text-bg-danger border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">
                    <?= htmlspecialchars($error) ?>
                  </div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <!-- Success Toast -->
            <?php if (!empty($success)): ?>
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100;">
              <div id="signupSuccessToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                  <div class="toast-body">
                    <?= htmlspecialchars($success) ?>
                  </div>
                  <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
              </div>
            </div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="mb-3 position-relative">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control password-field" id="password" name="password" required>
                    <span class="toggle-password" onclick="togglePassword(this)">
                        <img src="https://img.icons8.com/ios-glyphs/24/6f4e37/visible--v1.png" class="toggleIcon" alt="Show/Hide">
                    </span>
                </div>
                <div class="mb-3 position-relative">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control password-field" id="confirm_password" name="confirm_password" required>
                    <span class="toggle-password" onclick="togglePassword(this)">
                        <img src="https://img.icons8.com/ios-glyphs/24/6f4e37/visible--v1.png" class="toggleIcon" alt="Show/Hide">
                    </span>
                </div>
                <button type="submit" class="btn btn-coffee w-100 mb-2">Sign Up</button>
                <div class="text-center">
                    Already have an account? <a href="/store/login.php" class="text-decoration-none" style="color:#6f4e37;">Login here</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function togglePassword(el) {
    var pwd = el.parentElement.querySelector('.password-field');
    var icon = el.querySelector('.toggleIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.src = 'https://img.icons8.com/ios-glyphs/24/6f4e37/closed-eye.png';
    } else {
        pwd.type = 'password';
        icon.src = 'https://img.icons8.com/ios-glyphs/24/6f4e37/visible--v1.png';
    }
}
document.addEventListener('DOMContentLoaded', function() {
    var errorToast = document.getElementById('signupErrorToast');
    if (errorToast) {
        var toast = new bootstrap.Toast(errorToast, { autohide: true, delay: 3000 });
        toast.show();
    }
    var successToast = document.getElementById('signupSuccessToast');
    if (successToast) {
        var toast = new bootstrap.Toast(successToast, { autohide: true, delay: 3500 });
        toast.show();
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

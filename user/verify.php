<?php
// verify.php
$error = '';
$success = '';

if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = $_GET['email'];
    $token = $_GET['token'];
    $users_xml = simplexml_load_file(__DIR__.'/../xml/users.xml');
    $found = false;
    foreach ($users_xml->user as $user) {
        if ((string)$user->email === $email && (string)$user->verification_token === $token) {
            if ((string)$user->status === 'verified') {
                $error = 'Your account is already verified.';
            } else {
                $user->status = 'verified';
                $user->verification_token = '';
                $users_xml->asXML(__DIR__.'/../xml/users.xml');
                $success = 'Your account has been verified! You can now <a href="/store/login.php">login</a>.';
            }
            $found = true;
            break;
        }
    }
    if (!$found) {
        $error = 'Invalid verification link or user not found.';
    }
} else {
    $error = 'Invalid verification request.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center" style="background: none;">
    <div class="col-md-6 col-lg-5">
        <div class="card coffee-card p-4">
            <div class="text-center mb-3">
                <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img mb-2">
                <div class="brand mb-2">Cafe Joy</div>
                <h3 class="mb-3" style="color:#6f4e37;">Email Verification</h3>
            </div>
            <?php if (!empty($error)) { echo '<div class="alert alert-danger">'.$error.'</div>'; } ?>
            <?php if (!empty($success)) { echo '<div class="alert alert-success">'.$success.'</div>'; } ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
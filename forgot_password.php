<?php
session_start();
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Cafe Joy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/store/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card coffee-card p-4">
            <div class="text-center mb-3">
                <img src="/store/assets/images/logo.png" alt="Cafe Joy Logo" class="logo-img mb-2">
                <div class="brand mb-2">Cafe Joy</div>
                <h3 class="mb-3" style="color:#6f4e37;">Password Reset</h3>
            </div>
            <div class="alert alert-info">
                <h5>Feature Disabled in Demo Mode</h5>
                <p>Password reset functionality requires email services and is currently disabled in this demo environment.</p>
                <p class="mb-0">Please contact the administrator for password assistance.</p>
            </div>
            <a href="/store/login.php" class="btn btn-coffee w-100">Back to Login</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

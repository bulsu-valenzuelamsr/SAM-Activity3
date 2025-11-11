<?php
require_once __DIR__ . '/config.php';

echo "<h1>Create Test User</h1>";

// Test user data
$test_username = "testuser" . time();
$test_email = "test" . time() . "@example.com";
$test_password = "testpass123";

echo "<p>Creating user:</p>";
echo "<p>Username: $test_username</p>";
echo "<p>Email: $test_email</p>";
echo "<p>Password: $test_password</p>";

// Load XML
$users_xml = simplexml_load_file(__DIR__.'/xml/users.xml');
if ($users_xml === false) {
    echo "<p style='color:red'>ERROR: Cannot load XML</p>";
    exit;
}

// Check if user exists
$user_exists = false;
foreach ($users_xml->user as $user) {
    if ((string)$user->email === $test_email || (string)$user->username === $test_username) {
        $user_exists = true;
        break;
    }
}

if ($user_exists) {
    echo "<p style='color:orange'>User already exists</p>";
} else {
    // Create new user
    $password_hash = password_hash($test_password, PASSWORD_DEFAULT);
    
    $new_user = $users_xml->addChild('user');
    $new_user->addChild('id', count($users_xml->user) + 1);
    $new_user->addChild('username', htmlspecialchars($test_username));
    $new_user->addChild('email', htmlspecialchars($test_email));
    $new_user->addChild('password_hash', $password_hash);
    $new_user->addChild('status', 'verified');
    $new_user->addChild('verification_token', '');
    $new_user->addChild('created_at', date('c'));
    $new_user->addChild('role', 'user');
    
    // Save XML
    $save_result = $users_xml->asXML(__DIR__.'/xml/users.xml');
    
    if ($save_result) {
        echo "<p style='color:green'>SUCCESS: User created!</p>";
        echo "<p><a href='/store/login.php'>Try logging in</a></p>";
        echo "<p><a href='/store/debug_xml.php'>Check XML data</a></p>";
    } else {
        echo "<p style='color:red'>ERROR: Failed to save XML</p>";
    }
}
?>


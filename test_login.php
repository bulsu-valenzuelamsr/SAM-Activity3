<?php
require_once __DIR__ . '/config.php';

echo "<h1>Login Test</h1>";

// Test XML file access
$users_xml = simplexml_load_file(__DIR__.'/xml/users.xml');
if ($users_xml === false) {
    echo "<p style='color:red'>ERROR: Cannot load users.xml</p>";
} else {
    echo "<p style='color:green'>SUCCESS: users.xml loaded</p>";
    echo "<p>Number of users: " . count($users_xml->user) . "</p>";
    
    foreach ($users_xml->user as $user) {
        echo "<p>User: " . (string)$user->username . " (" . (string)$user->email . ") - Status: " . (string)$user->status . "</p>";
    }
}

// Test password verification
$test_password = "password123"; // Change this to your actual password
$test_email = "stevien.valenzuela@gmail.com"; // Change this to your actual email

foreach ($users_xml->user as $user) {
    if ((string)$user->email === $test_email) {
        $stored_hash = (string)$user->password_hash;
        $is_valid = password_verify($test_password, $stored_hash);
        echo "<p>Password verification for $test_email: " . ($is_valid ? "VALID" : "INVALID") . "</p>";
        echo "<p>Stored hash: $stored_hash</p>";
        break;
    }
}
?>

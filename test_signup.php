<?php
require_once __DIR__ . '/config.php';

echo "<h1>Signup Test</h1>";

// Test XML file access
$xml_path = __DIR__ . '/xml/users.xml';
echo "<p>XML Path: $xml_path</p>";
echo "<p>File exists: " . (file_exists($xml_path) ? "YES" : "NO") . "</p>";
echo "<p>File writable: " . (is_writable($xml_path) ? "YES" : "NO") . "</p>";

// Test loading XML
$users_xml = simplexml_load_file($xml_path);
if ($users_xml === false) {
    echo "<p style='color:red'>ERROR: Cannot load XML file</p>";
} else {
    echo "<p style='color:green'>SUCCESS: XML loaded</p>";
    echo "<p>Number of users: " . count($users_xml->user) . "</p>";
    
    // Test adding a new user
    $test_username = "testuser" . time();
    $test_email = "test" . time() . "@example.com";
    $test_password = "testpass123";
    
    echo "<h2>Testing User Creation</h2>";
    echo "<p>Test Username: $test_username</p>";
    echo "<p>Test Email: $test_email</p>";
    
    // Check if user already exists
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
        echo "<p style='color:green'>User does not exist, can create</p>";
        
        // Test password hashing
        $password_hash = password_hash($test_password, PASSWORD_DEFAULT);
        echo "<p>Password hash created: " . (strlen($password_hash) > 0 ? "YES" : "NO") . "</p>";
        
        // Test XML modification
        $new_user = $users_xml->addChild('user');
        $new_user->addChild('id', count($users_xml->user) + 1);
        $new_user->addChild('username', htmlspecialchars($test_username));
        $new_user->addChild('email', htmlspecialchars($test_email));
        $new_user->addChild('password_hash', $password_hash);
        $new_user->addChild('status', 'verified');
        $new_user->addChild('verification_token', '');
        $new_user->addChild('created_at', date('c'));
        $new_user->addChild('role', 'user');
        
        // Try to save
        $save_result = $users_xml->asXML($xml_path);
        if ($save_result) {
            echo "<p style='color:green'>SUCCESS: User added to XML</p>";
        } else {
            echo "<p style='color:red'>ERROR: Failed to save XML</p>";
        }
    }
}

// Test config constants
echo "<h2>Config Test</h2>";
echo "<p>EMAIL_ENABLED: " . (EMAIL_ENABLED ? "TRUE" : "FALSE") . "</p>";
echo "<p>REQUIRE_EMAIL_VERIFICATION: " . (REQUIRE_EMAIL_VERIFICATION ? "TRUE" : "FALSE") . "</p>";
?>


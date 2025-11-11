<?php
echo "<h1>XML Debug Test</h1>";

// Test if XML file exists and is readable
$xml_path = __DIR__ . '/xml/users.xml';
echo "<p>XML Path: $xml_path</p>";
echo "<p>File exists: " . (file_exists($xml_path) ? "YES" : "NO") . "</p>";
echo "<p>File readable: " . (is_readable($xml_path) ? "YES" : "NO") . "</p>";

// Test loading XML
$users_xml = simplexml_load_file($xml_path);
if ($users_xml === false) {
    echo "<p style='color:red'>ERROR: Cannot load XML file</p>";
} else {
    echo "<p style='color:green'>SUCCESS: XML loaded</p>";
    echo "<p>Number of users: " . count($users_xml->user) . "</p>";
    
    foreach ($users_xml->user as $user) {
        echo "<div style='border:1px solid #ccc; margin:10px; padding:10px;'>";
        echo "<p><strong>Username:</strong> " . (string)$user->username . "</p>";
        echo "<p><strong>Email:</strong> " . (string)$user->email . "</p>";
        echo "<p><strong>Status:</strong> " . (string)$user->status . "</p>";
        echo "<p><strong>Role:</strong> " . (string)$user->role . "</p>";
        echo "<p><strong>Password Hash:</strong> " . (string)$user->password_hash . "</p>";
        echo "</div>";
    }
}
?>

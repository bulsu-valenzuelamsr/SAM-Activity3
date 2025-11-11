<?php
// Test for PHP errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>PHP Error Test</h1>";

try {
    require_once __DIR__ . '/config.php';
    echo "<p>✅ config.php loaded successfully</p>";
    
    echo "<p>EMAIL_ENABLED: " . (EMAIL_ENABLED ? 'true' : 'false') . "</p>";
    echo "<p>REQUIRE_EMAIL_VERIFICATION: " . (REQUIRE_EMAIL_VERIFICATION ? 'true' : 'false') . "</p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

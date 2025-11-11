<?php
// Test file to check if changes are being applied
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

echo "<h1>Cache Test - " . date('Y-m-d H:i:s') . "</h1>";
echo "<p>If you see this timestamp updating, the server is serving fresh content.</p>";
echo "<p>Current time: " . date('Y-m-d H:i:s') . "</p>";
?>

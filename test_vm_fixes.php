<?php
// Test script to verify VM fixes
echo "<h1>Cafe Joy VM Test</h1>";

// Test 1: Check if config loads without errors
echo "<h2>1. Configuration Test</h2>";
try {
    require_once 'config_clean.php';
    echo "✅ Config loaded successfully<br>";
    echo "Base URL: " . BASE_URL . "<br>";
    echo "Email Enabled: " . (EMAIL_ENABLED ? 'Yes' : 'No') . "<br>";
    echo "PDF Export: " . (PDF_EXPORT_ENABLED ? 'Yes' : 'No') . "<br>";
} catch (Exception $e) {
    echo "❌ Config error: " . $e->getMessage() . "<br>";
}

// Test 2: Check XML file permissions
echo "<h2>2. XML File Permissions Test</h2>";
$xml_files = [
    'Users' => USERS_XML,
    'Products' => PRODUCTS_XML,
    'Categories' => CATEGORIES_XML,
    'Payments' => PAYMENTS_XML
];

foreach ($xml_files as $name => $path) {
    if (file_exists($path)) {
        if (is_readable($path)) {
            echo "✅ $name: Readable<br>";
        } else {
            echo "❌ $name: Not readable<br>";
        }
        
        if (is_writable($path)) {
            echo "✅ $name: Writable<br>";
        } else {
            echo "❌ $name: Not writable<br>";
        }
    } else {
        echo "❌ $name: File not found<br>";
    }
}

// Test 3: Test session start
echo "<h2>3. Session Test</h2>";
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        echo "✅ Session started successfully<br>";
    } else {
        echo "✅ Session already active<br>";
    }
} catch (Exception $e) {
    echo "❌ Session error: " . $e->getMessage() . "<br>";
}

// Test 4: Test XML loading
echo "<h2>4. XML Loading Test</h2>";
try {
    $users_xml = simplexml_load_file(USERS_XML);
    if ($users_xml) {
        $user_count = count($users_xml->user);
        echo "✅ Users XML loaded: $user_count users found<br>";
    } else {
        echo "❌ Users XML failed to load<br>";
    }
} catch (Exception $e) {
    echo "❌ XML loading error: " . $e->getMessage() . "<br>";
}

// Test 5: Test write permissions
echo "<h2>5. Write Permission Test</h2>";
$test_file = XML_PATH . 'test_write.xml';
try {
    $test_xml = new SimpleXMLElement('<test></test>');
    if ($test_xml->asXML($test_file)) {
        echo "✅ Write test successful<br>";
        // Clean up test file
        if (file_exists($test_file)) {
            unlink($test_file);
        }
    } else {
        echo "❌ Write test failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Write test error: " . $e->getMessage() . "<br>";
}

echo "<h2>Test Complete</h2>";
echo "<p>If all tests show ✅, your application should work properly.</p>";
echo "<p><a href='login.php'>Test Login Page</a></p>";
?>

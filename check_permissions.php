<?php
// Function to check and set permissions
function checkAndSetPermissions($directory) {
    $files = scandir($directory);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $path = $directory . '/' . $file;
        
        if (is_dir($path)) {
            checkAndSetPermissions($path);
        } else {
            $perms = fileperms($path);
            $perms = substr(sprintf('%o', $perms), -4);
            
            echo "File: $path\n";
            echo "Current permissions: $perms\n";
            
            // Set proper permissions
            if (strpos($path, '.xml') !== false) {
                chmod($path, 0644); // rw-r--r--
                echo "Set permissions to 644 for XML file\n";
            } else {
                chmod($path, 0644); // rw-r--r--
                echo "Set permissions to 644 for regular file\n";
            }
            
            echo "-------------------\n";
        }
    }
}

// Check XML directory
echo "Checking XML directory permissions...\n";
checkAndSetPermissions('xml');

// Check other directories
$directories = ['admin', 'user', 'assets'];
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        echo "\nChecking $dir directory permissions...\n";
        checkAndSetPermissions($dir);
    }
}
?> 
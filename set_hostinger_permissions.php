<?php
// Function to set permissions recursively
function setPermissions($path) {
    if (is_dir($path)) {
        // Set directory permissions to 755 (rwxr-xr-x)
        chmod($path, 0755);
        echo "Set directory permissions to 755: $path\n";
        
        // Get all files and directories
        $items = scandir($path);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            
            $itemPath = $path . '/' . $item;
            setPermissions($itemPath);
        }
    } else {
        // Set file permissions to 644 (rw-r--r--)
        chmod($path, 0644);
        echo "Set file permissions to 644: $path\n";
    }
}

// Directories to process
$directories = [
    'xml',
    'admin',
    'user',
    'assets',
    'includes'
];

// Set permissions for each directory
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        echo "\nProcessing directory: $dir\n";
        setPermissions($dir);
    }
}

// Set permissions for root files
$rootFiles = [
    'index.php',
    'config.php',
    '.htaccess'
];

foreach ($rootFiles as $file) {
    if (file_exists($file)) {
        chmod($file, 0644);
        echo "Set file permissions to 644: $file\n";
    }
}

echo "\nPermission setting complete!\n";
?> 
<?php
/**
 * XML Migration Script
 * Helps migrate existing code to use the new XML helper functions
 */

class XMLMigration {
    
    /**
     * Migrate existing XML operations to use helper functions
     */
    public static function migrateFile($filepath) {
        if (!file_exists($filepath)) {
            return false;
        }
        
        $content = file_get_contents($filepath);
        $original_content = $content;
        
        // Replace common patterns
        $replacements = [
            // Replace simplexml_load_file with XMLStorage::loadXML
            '/simplexml_load_file\(__DIR__\.\'\/\.\.\/xml\/([^\']+)\.xml\'\)/' => 'XMLStorage::loadXML(\'$1.xml\')',
            '/simplexml_load_file\(__DIR__\.\'\/xml\/([^\']+)\.xml\'\)/' => 'XMLStorage::loadXML(\'$1.xml\')',
            
            // Replace asXML with XMLStorage::saveXML
            '/\$([a-zA-Z_][a-zA-Z0-9_]*)->asXML\(__DIR__\.\'\/\.\.\/xml\/([^\']+)\.xml\'\)/' => 'XMLStorage::saveXML($$1, \'$2.xml\')',
            '/\$([a-zA-Z_][a-zA-Z0-9_]*)->asXML\(__DIR__\.\'\/xml\/([^\']+)\.xml\'\)/' => 'XMLStorage::saveXML($$1, \'$2.xml\')',
            
            // Replace user operations
            '/foreach \(\$users_xml->user as \$user\)/' => 'foreach (UserXML::getAll()->user as $user)',
            '/\$users_xml = simplexml_load_file\(__DIR__\.\'\/\.\.\/xml\/users\.xml\'\)/' => '$users_xml = UserXML::getAll()',
            
            // Replace product operations
            '/foreach \(\$products_xml->product as \$product\)/' => 'foreach (ProductXML::getAll()->product as $product)',
            '/\$products_xml = simplexml_load_file\(__DIR__\.\'\/\.\.\/xml\/products\.xml\'\)/' => '$products_xml = ProductXML::getAll()',
            
            // Replace category operations
            '/foreach \(\$categories_xml->category as \$cat\)/' => 'foreach (CategoryXML::getAll()->category as $cat)',
            '/\$categories_xml = simplexml_load_file\(__DIR__\.\'\/\.\.\/xml\/categories\.xml\'\)/' => '$categories_xml = CategoryXML::getAll()',
        ];
        
        foreach ($replacements as $pattern => $replacement) {
            $content = preg_replace($pattern, $replacement, $content);
        }
        
        // Add require_once if not present
        if (strpos($content, 'require_once') === false || strpos($content, 'xml_functions.php') === false) {
            $content = "<?php\nrequire_once __DIR__ . '/xml_functions.php';\n" . substr($content, 5);
        }
        
        // Only write if content changed
        if ($content !== $original_content) {
            file_put_contents($filepath, $content);
            return true;
        }
        
        return false;
    }
    
    /**
     * Migrate all PHP files in a directory
     */
    public static function migrateDirectory($directory) {
        $migrated_files = [];
        $php_files = glob($directory . '/*.php');
        
        foreach ($php_files as $file) {
            if (self::migrateFile($file)) {
                $migrated_files[] = basename($file);
            }
        }
        
        return $migrated_files;
    }
    
    /**
     * Create optimized XML files
     */
    public static function optimizeXMLFiles() {
        $xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
        $optimized = [];
        
        foreach ($xml_files as $file) {
            try {
                XMLOptimizer::optimizeXML($file);
                XMLOptimizer::defragment($file);
                $optimized[] = $file;
            } catch (Exception $e) {
                error_log("Failed to optimize $file: " . $e->getMessage());
            }
        }
        
        return $optimized;
    }
    
    /**
     * Create indexes for all XML files
     */
    public static function createAllIndexes() {
        $xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
        $indexed = [];
        
        foreach ($xml_files as $file) {
            try {
                XMLOptimizer::createIndexes($file);
                $indexed[] = $file;
            } catch (Exception $e) {
                error_log("Failed to create indexes for $file: " . $e->getMessage());
            }
        }
        
        return $indexed;
    }
    
    /**
     * Validate all XML files
     */
    public static function validateAllXML() {
        $xml_files = ['users.xml', 'products.xml', 'categories.xml', 'transactions.xml', 'payments.xml'];
        $validation_results = [];
        
        foreach ($xml_files as $file) {
            try {
                $xml = XMLStorage::loadXML($file);
                $validation_results[$file] = [
                    'status' => 'valid',
                    'element_count' => count($xml->children()),
                    'file_size' => filesize(__DIR__ . '/../xml/' . $file)
                ];
            } catch (Exception $e) {
                $validation_results[$file] = [
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $validation_results;
    }
    
    /**
     * Create comprehensive backup
     */
    public static function createFullBackup() {
        $backup_dir = __DIR__ . '/../xml/backups/';
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backup_name = "full_migration_backup_{$timestamp}.zip";
        $backup_path = $backup_dir . $backup_name;
        
        $zip = new ZipArchive();
        if ($zip->open($backup_path, ZipArchive::CREATE) === TRUE) {
            $xml_files = glob(__DIR__ . '/../xml/*.xml');
            foreach ($xml_files as $file) {
                $zip->addFile($file, basename($file));
            }
            $zip->close();
            return $backup_path;
        }
        
        return false;
    }
    
    /**
     * Run complete migration
     */
    public static function runCompleteMigration() {
        $results = [
            'backup_created' => false,
            'files_migrated' => [],
            'xml_optimized' => [],
            'indexes_created' => [],
            'validation_results' => [],
            'errors' => []
        ];
        
        try {
            // Create backup first
            $backup_path = self::createFullBackup();
            if ($backup_path) {
                $results['backup_created'] = true;
            }
            
            // Migrate PHP files
            $admin_files = self::migrateDirectory(__DIR__ . '/../admin');
            $user_files = self::migrateDirectory(__DIR__ . '/../user');
            $results['files_migrated'] = array_merge($admin_files, $user_files);
            
            // Optimize XML files
            $results['xml_optimized'] = self::optimizeXMLFiles();
            
            // Create indexes
            $results['indexes_created'] = self::createAllIndexes();
            
            // Validate all XML
            $results['validation_results'] = self::validateAllXML();
            
        } catch (Exception $e) {
            $results['errors'][] = $e->getMessage();
        }
        
        return $results;
    }
}

// Initialize XML storage
XMLStorage::init();
?>




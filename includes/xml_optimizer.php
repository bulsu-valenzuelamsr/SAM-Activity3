<?php
/**
 * XML Performance Optimizer
 * Provides caching and optimization for XML operations
 */

class XMLOptimizer {
    private static $cache = [];
    private static $cache_time = 300; // 5 minutes
    
    /**
     * Get cached XML data or load and cache it
     */
    public static function getCachedXML($filename) {
        $cache_key = $filename;
        
        // Check if we have valid cached data
        if (isset(self::$cache[$cache_key]) && 
            (time() - self::$cache[$cache_key]['timestamp']) < self::$cache_time) {
            return self::$cache[$cache_key]['data'];
        }
        
        // Load and cache the XML
        $xml = XMLStorage::loadXML($filename);
        self::$cache[$cache_key] = [
            'data' => $xml,
            'timestamp' => time()
        ];
        
        return $xml;
    }
    
    /**
     * Clear cache for a specific file or all files
     */
    public static function clearCache($filename = null) {
        if ($filename) {
            unset(self::$cache[$filename]);
        } else {
            self::$cache = [];
        }
    }
    
    /**
     * Optimize XML file by removing empty elements and formatting
     */
    public static function optimizeXML($filename) {
        $xml = XMLStorage::loadXML($filename);
        
        // Remove empty elements
        $dom = dom_import_simplexml($xml);
        $xpath = new DOMXPath($dom->ownerDocument);
        
        // Find and remove empty text nodes
        $empty_nodes = $xpath->query('//text()[normalize-space(.)=""]');
        foreach ($empty_nodes as $node) {
            $node->parentNode->removeChild($node);
        }
        
        // Format the XML
        $dom->ownerDocument->formatOutput = true;
        $dom->ownerDocument->preserveWhiteSpace = false;
        
        // Save optimized XML
        XMLStorage::saveXML(simplexml_load_string($dom->ownerDocument->saveXML()), $filename);
        
        // Clear cache
        self::clearCache($filename);
    }
    
    /**
     * Create indexes for faster searching
     */
    public static function createIndexes($filename) {
        $xml = XMLStorage::loadXML($filename);
        $indexes = [];
        
        if ($filename === 'products.xml') {
            // Create category index
            foreach ($xml->product as $product) {
                $category = (string)$product->category;
                if (!isset($indexes['categories'][$category])) {
                    $indexes['categories'][$category] = [];
                }
                $indexes['categories'][$category][] = (string)$product['id'];
            }
            
            // Create price range index
            foreach ($xml->product as $product) {
                $price = (float)$product->price;
                $range = floor($price / 50) * 50; // Group by 50 peso ranges
                if (!isset($indexes['price_ranges'][$range])) {
                    $indexes['price_ranges'][$range] = [];
                }
                $indexes['price_ranges'][$range][] = (string)$product['id'];
            }
        }
        
        if ($filename === 'users.xml') {
            // Create email index
            foreach ($xml->user as $user) {
                $email = (string)$user->email;
                $indexes['emails'][$email] = (string)$user->id;
            }
            
            // Create username index
            foreach ($xml->user as $user) {
                $username = (string)$user->username;
                $indexes['usernames'][$username] = (string)$user->id;
            }
        }
        
        // Save indexes
        $index_file = __DIR__ . '/../xml/' . str_replace('.xml', '_index.json', $filename);
        file_put_contents($index_file, json_encode($indexes));
        
        return $indexes;
    }
    
    /**
     * Load indexes for faster searching
     */
    public static function loadIndexes($filename) {
        $index_file = __DIR__ . '/../xml/' . str_replace('.xml', '_index.json', $filename);
        
        if (file_exists($index_file)) {
            return json_decode(file_get_contents($index_file), true);
        }
        
        return null;
    }
    
    /**
     * Search using indexes for better performance
     */
    public static function searchWithIndex($filename, $field, $value) {
        $indexes = self::loadIndexes($filename);
        
        if (!$indexes || !isset($indexes[$field][$value])) {
            return null;
        }
        
        $xml = self::getCachedXML($filename);
        $results = [];
        
        foreach ($indexes[$field][$value] as $id) {
            $element = XMLStorage::findById($xml, $id);
            if ($element) {
                $results[] = $element;
            }
        }
        
        return $results;
    }
    
    /**
     * Batch operations for better performance
     */
    public static function batchUpdate($filename, $updates) {
        $xml = XMLStorage::loadXML($filename);
        $updated = 0;
        
        foreach ($updates as $id => $data) {
            $element = XMLStorage::findById($xml, $id);
            if ($element) {
                foreach ($data as $field => $value) {
                    if (isset($element->$field)) {
                        $element->$field = htmlspecialchars($value);
                    }
                }
                $updated++;
            }
        }
        
        if ($updated > 0) {
            XMLStorage::saveXML($xml, $filename);
            self::clearCache($filename);
        }
        
        return $updated;
    }
    
    /**
     * Get XML file statistics
     */
    public static function getStats($filename) {
        $xml = self::getCachedXML($filename);
        $stats = [
            'file_size' => filesize(__DIR__ . '/../xml/' . $filename),
            'element_count' => count($xml->children()),
            'last_modified' => date('Y-m-d H:i:s', filemtime(__DIR__ . '/../xml/' . $filename)),
            'cache_status' => isset(self::$cache[$filename]) ? 'cached' : 'not_cached'
        ];
        
        return $stats;
    }
    
    /**
     * Defragment XML file (remove empty lines, optimize structure)
     */
    public static function defragment($filename) {
        $filepath = __DIR__ . '/../xml/' . $filename;
        
        // Read file content
        $content = file_get_contents($filepath);
        
        // Remove empty lines and normalize whitespace
        $content = preg_replace('/^\s*\n/m', '', $content);
        $content = preg_replace('/\n\s*\n/', "\n", $content);
        
        // Write back
        file_put_contents($filepath, $content);
        
        // Clear cache
        self::clearCache($filename);
    }
    
    /**
     * Create XML file backup with compression
     */
    public static function createCompressedBackup($filename) {
        $source = __DIR__ . '/../xml/' . $filename;
        $backup_dir = __DIR__ . '/../xml/backups/';
        
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backup_file = $backup_dir . $filename . '_' . $timestamp . '.gz';
        
        // Create compressed backup
        $fp_out = gzopen($backup_file, 'wb9');
        $fp_in = fopen($source, 'rb');
        
        while (!feof($fp_in)) {
            gzwrite($fp_out, fread($fp_in, 1024));
        }
        
        fclose($fp_in);
        gzclose($fp_out);
        
        return $backup_file;
    }
    
    /**
     * Restore from compressed backup
     */
    public static function restoreFromCompressedBackup($backup_file, $target_filename) {
        $source = __DIR__ . '/../xml/backups/' . $backup_file;
        $target = __DIR__ . '/../xml/' . $target_filename;
        
        if (!file_exists($source)) {
            return false;
        }
        
        // Restore from compressed backup
        $fp_out = fopen($target, 'wb');
        $fp_in = gzopen($source, 'rb');
        
        while (!gzeof($fp_in)) {
            fwrite($fp_out, gzread($fp_in, 1024));
        }
        
        gzclose($fp_in);
        fclose($fp_out);
        
        // Clear cache
        self::clearCache($target_filename);
        
        return true;
    }
}

// Initialize XML storage
XMLStorage::init();
?>




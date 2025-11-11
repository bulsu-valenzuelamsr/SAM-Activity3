<?php
/**
 * XML Storage Helper Functions for Cafe Joy
 * Provides comprehensive CRUD operations for XML-based data storage
 */

class XMLStorage {
    public static $xml_path;
    
    public static function init($path = null) {
        self::$xml_path = $path ?: __DIR__ . '/../xml/';
    }
    
    /**
     * Load XML file with error handling
     */
    public static function loadXML($filename) {
        $filepath = self::$xml_path . $filename;
        
        if (!file_exists($filepath)) {
            throw new Exception("XML file not found: $filename");
        }
        
        $xml = simplexml_load_file($filepath);
        if ($xml === false) {
            throw new Exception("Failed to parse XML file: $filename");
        }
        
        return $xml;
    }
    
    /**
     * Save XML file with error handling
     */
    public static function saveXML($xml, $filename) {
        $filepath = self::$xml_path . $filename;
        
        // Create backup before saving
        if (file_exists($filepath)) {
            copy($filepath, $filepath . '.backup');
        }
        
        $result = $xml->asXML($filepath);
        if ($result === false) {
            throw new Exception("Failed to save XML file: $filename");
        }
        
        return true;
    }
    
    /**
     * Get next available ID for a collection
     */
    public static function getNextId($xml, $element_name = 'id') {
        $max_id = 0;
        foreach ($xml->children() as $child) {
            if (isset($child->$element_name)) {
                $id = (int)$child->$element_name;
                if ($id > $max_id) {
                    $max_id = $id;
                }
            } elseif (isset($child[$element_name])) {
                $id = (int)$child[$element_name];
                if ($id > $max_id) {
                    $max_id = $id;
                }
            }
        }
        return $max_id + 1;
    }
    
    /**
     * Find element by ID
     */
    public static function findById($xml, $id, $id_attribute = 'id') {
        foreach ($xml->children() as $child) {
            if ((string)$child[$id_attribute] === (string)$id) {
                return $child;
            }
        }
        return null;
    }
    
    /**
     * Find elements by field value
     */
    public static function findByField($xml, $field, $value) {
        $results = [];
        foreach ($xml->children() as $child) {
            if (isset($child->$field) && (string)$child->$field === (string)$value) {
                $results[] = $child;
            }
        }
        return $results;
    }
    
    /**
     * Delete element by ID
     */
    public static function deleteById($xml, $id, $id_attribute = 'id') {
        $dom = dom_import_simplexml($xml);
        $xpath = new DOMXPath($dom->ownerDocument);
        $nodes = $xpath->query("//*[@$id_attribute='$id']");
        
        if ($nodes->length > 0) {
            $node = $nodes->item(0);
            $node->parentNode->removeChild($node);
            return true;
        }
        return false;
    }
}

/**
 * User Management Functions
 */
class UserXML {
    public static function getAll() {
        return XMLStorage::loadXML('users.xml');
    }
    
    public static function getById($id) {
        $xml = self::getAll();
        return XMLStorage::findById($xml, $id);
    }
    
    public static function getByEmail($email) {
        $xml = self::getAll();
        $users = XMLStorage::findByField($xml, 'email', $email);
        return !empty($users) ? $users[0] : null;
    }
    
    public static function getByUsername($username) {
        $xml = self::getAll();
        $users = XMLStorage::findByField($xml, 'username', $username);
        return !empty($users) ? $users[0] : null;
    }
    
    public static function create($data) {
        $xml = self::getAll();
        $new_user = $xml->addChild('user');
        $new_user->addChild('id', XMLStorage::getNextId($xml));
        $new_user->addChild('username', htmlspecialchars($data['username']));
        $new_user->addChild('email', htmlspecialchars($data['email']));
        $new_user->addChild('password_hash', $data['password_hash']);
        $new_user->addChild('status', $data['status'] ?? 'unverified');
        $new_user->addChild('verification_token', $data['verification_token'] ?? '');
        $new_user->addChild('created_at', $data['created_at'] ?? date('c'));
        $new_user->addChild('role', $data['role'] ?? 'user');
        
        XMLStorage::saveXML($xml, 'users.xml');
        return $new_user;
    }
    
    public static function update($id, $data) {
        $xml = self::getAll();
        $user = XMLStorage::findById($xml, $id);
        
        if (!$user) {
            return false;
        }
        
        foreach ($data as $field => $value) {
            if (isset($user->$field)) {
                $user->$field = htmlspecialchars($value);
            }
        }
        
        XMLStorage::saveXML($xml, 'users.xml');
        return true;
    }
    
    public static function delete($id) {
        $xml = self::getAll();
        $result = XMLStorage::deleteById($xml, $id);
        if ($result) {
            XMLStorage::saveXML($xml, 'users.xml');
        }
        return $result;
    }
    
    public static function verify($email, $token) {
        $user = self::getByEmail($email);
        if ($user && (string)$user->verification_token === $token) {
            $user->status = 'verified';
            $user->verification_token = '';
            $xml = self::getAll();
            XMLStorage::saveXML($xml, 'users.xml');
            return true;
        }
        return false;
    }
}

/**
 * Product Management Functions
 */
class ProductXML {
    public static function getAll() {
        return XMLStorage::loadXML('products.xml');
    }
    
    public static function getById($id) {
        $xml = self::getAll();
        return XMLStorage::findById($xml, $id);
    }
    
    public static function getByCategory($category) {
        $xml = self::getAll();
        return XMLStorage::findByField($xml, 'category', $category);
    }
    
    public static function search($query) {
        $xml = self::getAll();
        $results = [];
        $query = strtolower($query);
        
        foreach ($xml->product as $product) {
            $name = strtolower((string)$product->name);
            $description = strtolower((string)$product->description);
            $tags = strtolower((string)$product->tags);
            
            if (strpos($name, $query) !== false || 
                strpos($description, $query) !== false || 
                strpos($tags, $query) !== false) {
                $results[] = $product;
            }
        }
        
        return $results;
    }
    
    public static function create($data) {
        $xml = self::getAll();
        $new_product = $xml->addChild('product');
        $new_product->addAttribute('id', XMLStorage::getNextId($xml, 'id'));
        $new_product->addChild('name', htmlspecialchars($data['name']));
        $new_product->addChild('category', htmlspecialchars($data['category']));
        $new_product->addChild('price', $data['price']);
        $new_product->addChild('stock', $data['stock']);
        $new_product->addChild('unit', htmlspecialchars($data['unit']));
        $new_product->addChild('description', htmlspecialchars($data['description']));
        $new_product->addChild('image', htmlspecialchars($data['image']));
        $new_product->addChild('tags', htmlspecialchars($data['tags']));
        $new_product->addChild('order', $data['order'] ?? 1);
        
        XMLStorage::saveXML($xml, 'products.xml');
        return $new_product;
    }
    
    public static function update($id, $data) {
        $xml = self::getAll();
        $product = XMLStorage::findById($xml, $id);
        
        if (!$product) {
            return false;
        }
        
        foreach ($data as $field => $value) {
            if (isset($product->$field)) {
                $product->$field = htmlspecialchars($value);
            }
        }
        
        XMLStorage::saveXML($xml, 'products.xml');
        return true;
    }
    
    public static function delete($id) {
        $xml = self::getAll();
        $result = XMLStorage::deleteById($xml, $id);
        if ($result) {
            XMLStorage::saveXML($xml, 'products.xml');
        }
        return $result;
    }
    
    public static function updateStock($id, $quantity) {
        $product = self::getById($id);
        if ($product) {
            $new_stock = max(0, (int)$product->stock + $quantity);
            return self::update($id, ['stock' => $new_stock]);
        }
        return false;
    }
}

/**
 * Category Management Functions
 */
class CategoryXML {
    public static function getAll() {
        return XMLStorage::loadXML('categories.xml');
    }
    
    public static function getById($id) {
        $xml = self::getAll();
        return XMLStorage::findById($xml, $id);
    }
    
    public static function create($name) {
        $xml = self::getAll();
        $new_category = $xml->addChild('category', htmlspecialchars($name));
        $new_category->addAttribute('id', XMLStorage::getNextId($xml, 'id'));
        
        XMLStorage::saveXML($xml, 'categories.xml');
        return $new_category;
    }
    
    public static function delete($id) {
        $xml = self::getAll();
        $result = XMLStorage::deleteById($xml, $id);
        if ($result) {
            XMLStorage::saveXML($xml, 'categories.xml');
        }
        return $result;
    }
}

/**
 * Transaction Management Functions
 */
class TransactionXML {
    public static function getAll() {
        return XMLStorage::loadXML('transactions.xml');
    }
    
    public static function getByUser($username) {
        $xml = self::getAll();
        return XMLStorage::findByField($xml, 'user', $username);
    }
    
    public static function create($data) {
        $xml = self::getAll();
        $transaction = $xml->addChild('transaction');
        $transaction->addChild('user', htmlspecialchars($data['user']));
        $transaction->addChild('date', $data['date'] ?? date('c'));
        $transaction->addChild('total', $data['total']);
        
        $items_xml = $transaction->addChild('items');
        foreach ($data['items'] as $item) {
            $item_xml = $items_xml->addChild('item');
            $item_xml->addChild('id', $item['id']);
            $item_xml->addChild('name', htmlspecialchars($item['name']));
            $item_xml->addChild('qty', $item['qty']);
            $item_xml->addChild('price', $item['price']);
            $item_xml->addChild('subtotal', $item['subtotal']);
        }
        
        XMLStorage::saveXML($xml, 'transactions.xml');
        return $transaction;
    }
}

/**
 * Payment Management Functions
 */
class PaymentXML {
    public static function getAll() {
        return XMLStorage::loadXML('payments.xml');
    }
    
    public static function getByUser($user_id) {
        $xml = self::getAll();
        return XMLStorage::findByField($xml, 'user_id', $user_id);
    }
    
    public static function create($data) {
        $xml = self::getAll();
        $payment = $xml->addChild('payment');
        $payment->addChild('id', XMLStorage::getNextId($xml));
        $payment->addChild('user_id', $data['user_id']);
        $payment->addChild('username', htmlspecialchars($data['username']));
        $payment->addChild('amount', $data['amount']);
        $payment->addChild('date', $data['date'] ?? date('c'));
        $payment->addChild('method', htmlspecialchars($data['method']));
        $payment->addChild('status', htmlspecialchars($data['status']));
        $payment->addChild('transaction_id', htmlspecialchars($data['transaction_id']));
        
        $items_xml = $payment->addChild('items');
        foreach ($data['items'] as $item) {
            $item_xml = $items_xml->addChild('item');
            $item_xml->addChild('product_id', $item['product_id']);
            $item_xml->addChild('name', htmlspecialchars($item['name']));
            $item_xml->addChild('quantity', $item['quantity']);
            $item_xml->addChild('price', $item['price']);
        }
        
        XMLStorage::saveXML($xml, 'payments.xml');
        return $payment;
    }
}

/**
 * XML Backup and Restore Functions
 */
class XMLBackup {
    public static function createBackup($filename = null) {
        $backup_dir = XMLStorage::$xml_path . 'backups/';
        if (!file_exists($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backup_name = $filename ? "{$filename}_{$timestamp}.xml" : "full_backup_{$timestamp}.zip";
        
        if ($filename) {
            $source = XMLStorage::$xml_path . $filename;
            $destination = $backup_dir . $backup_name;
            return copy($source, $destination);
        } else {
            // Create full backup as ZIP
            $zip = new ZipArchive();
            $zip_path = $backup_dir . $backup_name;
            
            if ($zip->open($zip_path, ZipArchive::CREATE) === TRUE) {
                $files = glob(XMLStorage::$xml_path . '*.xml');
                foreach ($files as $file) {
                    $zip->addFile($file, basename($file));
                }
                $zip->close();
                return true;
            }
        }
        
        return false;
    }
    
    public static function restoreBackup($backup_file) {
        $backup_path = XMLStorage::$xml_path . 'backups/' . $backup_file;
        
        if (!file_exists($backup_path)) {
            return false;
        }
        
        if (pathinfo($backup_file, PATHINFO_EXTENSION) === 'zip') {
            // Restore from ZIP
            $zip = new ZipArchive();
            if ($zip->open($backup_path) === TRUE) {
                $zip->extractTo(XMLStorage::$xml_path);
                $zip->close();
                return true;
            }
        } else {
            // Restore single file
            $filename = str_replace('_' . date('Y-m-d_H-i-s'), '', $backup_file);
            return copy($backup_path, XMLStorage::$xml_path . $filename);
        }
        
        return false;
    }
    
    public static function listBackups() {
        $backup_dir = XMLStorage::$xml_path . 'backups/';
        if (!file_exists($backup_dir)) {
            return [];
        }
        
        $files = glob($backup_dir . '*');
        $backups = [];
        
        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'date' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }
        
        return $backups;
    }
}

/**
 * XML Validation Functions
 */
class XMLValidator {
    public static function validateUser($data) {
        $errors = [];
        
        if (empty($data['username'])) {
            $errors[] = 'Username is required';
        }
        
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($data['password_hash'])) {
            $errors[] = 'Password is required';
        }
        
        return $errors;
    }
    
    public static function validateProduct($data) {
        $errors = [];
        
        if (empty($data['name'])) {
            $errors[] = 'Product name is required';
        }
        
        if (empty($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
            $errors[] = 'Valid price is required';
        }
        
        if (empty($data['stock']) || !is_numeric($data['stock']) || $data['stock'] < 0) {
            $errors[] = 'Valid stock quantity is required';
        }
        
        return $errors;
    }
    
    public static function validateTransaction($data) {
        $errors = [];
        
        if (empty($data['user'])) {
            $errors[] = 'User is required';
        }
        
        if (empty($data['total']) || !is_numeric($data['total']) || $data['total'] < 0) {
            $errors[] = 'Valid total amount is required';
        }
        
        if (empty($data['items']) || !is_array($data['items'])) {
            $errors[] = 'Transaction items are required';
        }
        
        return $errors;
    }
}

// Initialize XML storage
XMLStorage::init();
// Fixed undefined property errors in XMLBackup class
?>

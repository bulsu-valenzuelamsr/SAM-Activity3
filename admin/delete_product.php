<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /store/login.php');
    exit;
}
$id = isset($_GET['id']) ? $_GET['id'] : '';
if (!$id) {
    header('Location: manage_products.php');
    exit;
}
$xml_path = __DIR__.'/../xml/products.xml';
if (!is_writable($xml_path)) {
    header('Location: manage_products.php?xmlerror=1');
    exit;
}
$dom = new DOMDocument();
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;
$dom->load($xml_path);
$xpath = new DOMXPath($dom);
$product_nodes = $xpath->query("/products/product[@id='$id']");
$found = false;
$image_to_delete = '';
if ($product_nodes->length > 0) {
    $product_node = $product_nodes->item(0);
    // Get image name before deleting
    foreach ($product_node->childNodes as $child) {
        if ($child->nodeName === 'image') {
            $image_to_delete = $child->nodeValue;
            break;
        }
    }
    $product_node->parentNode->removeChild($product_node);
    $found = true;
}
if ($found) {
    // Check if any other product uses the same image
    $image_still_used = false;
    $all_images = $xpath->query("/products/product/image");
    foreach ($all_images as $img_node) {
        if ($img_node->nodeValue === $image_to_delete) {
            $image_still_used = true;
            break;
        }
    }
    $default_image = 'default_product.png';
    if ($image_to_delete && !$image_still_used && $image_to_delete !== $default_image) {
        $image_path = __DIR__ . '/../assets/images/' . $image_to_delete;
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }
    if ($dom->save($xml_path)) {
        header('Location: manage_products.php?deleted=1');
        exit;
    } else {
        header('Location: manage_products.php?xmlerror=1');
        exit;
    }
} else {
    header('Location: manage_products.php?notfound=1');
    exit;
} 
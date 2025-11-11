<?php
date_default_timezone_set('Asia/Manila');
session_start();
header('Content-Type: application/json');

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['items']) || !isset($data['total'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}
$items = $data['items'];
$total = $data['total'];
$username = isset($data['username']) ? $data['username'] : ($_SESSION['username'] ?? 'guest');

try {
    // Load products
    $products_xml_path = __DIR__.'/../xml/products.xml';
    $products_xml = simplexml_load_file($products_xml_path);
    $products = [];
    foreach ($products_xml->product as $product) {
        $products[(string)$product['id']] = $product;
    }

    // Update stock
    foreach ($items as $item) {
        $id = $item['id'];
        $qty = $item['qty'];
        if (isset($products[$id])) {
            $product = $products[$id];
            $product->stock = max(0, (int)$product->stock - $qty);
        }
    }
    $products_xml->asXML($products_xml_path);

    // Log transaction
    $transactions_xml_path = __DIR__.'/../xml/transactions.xml';
    if (file_exists($transactions_xml_path)) {
        $transactions_xml = simplexml_load_file($transactions_xml_path);
    } else {
        $transactions_xml = new SimpleXMLElement('<transactions></transactions>');
    }
    $transaction = $transactions_xml->addChild('transaction');
    $transaction->addChild('user', htmlspecialchars($username));
    $transaction->addChild('date', date('c'));
    $transaction->addChild('total', $total);
    $items_xml = $transaction->addChild('items');
    foreach ($items as $item) {
        $item_xml = $items_xml->addChild('item');
        $item_xml->addChild('id', $item['id']);
        $item_xml->addChild('name', htmlspecialchars($item['name']));
        $item_xml->addChild('qty', $item['qty']);
        $item_xml->addChild('price', $item['price']);
        $item_xml->addChild('subtotal', $item['subtotal']);
    }
    $transactions_xml->asXML($transactions_xml_path);

    // Log payment to payments.xml for admin logs
    $payments_xml_path = __DIR__.'/../xml/payments.xml';
    if (file_exists($payments_xml_path)) {
        $payments_xml = simplexml_load_file($payments_xml_path);
    } else {
        $payments_xml = new SimpleXMLElement('<payments></payments>');
    }
    $payment = $payments_xml->addChild('payment');
    $payment->addChild('id', count($payments_xml->payment) + 1);
    $payment->addChild('user_id', $_SESSION['user_id'] ?? 0);
    $payment->addChild('username', htmlspecialchars($username));
    $payment->addChild('amount', $total);
    $payment->addChild('date', date('c'));
    $payment->addChild('method', 'Paypal');
    $payment->addChild('status', 'success');
    $payment->addChild('transaction_id', uniqid('PAYID-'));
    $items_xml = $payment->addChild('items');
    foreach ($items as $item) {
        $item_xml = $items_xml->addChild('item');
        $item_xml->addChild('product_id', $item['id']);
        $item_xml->addChild('name', htmlspecialchars($item['name']));
        $item_xml->addChild('quantity', $item['qty']);
        $item_xml->addChild('price', $item['price']);
    }
    $payments_xml->asXML($payments_xml_path);

    // Store order summary in session for thank you page
    $_SESSION['last_order'] = [
        'items' => $items,
        'total' => $total,
        'date' => date('c'),
    ];

    // Clear cart
    unset($_SESSION['cart']);

    // Send email receipt asynchronously
    if (!empty($_SESSION['email'])) {
        // Store email data in a temporary file for background processing
        $email_data = [
            'to' => $_SESSION['email'],
            'username' => $username,
            'subject' => 'Cafe Joy Order Receipt',
            'items' => $items,
            'total' => $total
        ];
        $email_file = __DIR__ . '/../temp/email_' . time() . '_' . uniqid() . '.json';
        file_put_contents($email_file, json_encode($email_data));
        
        // Trigger background email processing
        $script_path = __DIR__ . '/../includes/process_email.php';
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            pclose(popen('start /B php "' . $script_path . '" "' . $email_file . '"', 'r'));
        } else {
            exec('php "' . $script_path . '" "' . $email_file . '" > /dev/null 2>&1 &');
        }
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('Error in paypal_success.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'An error occurred while processing your order']);
} 
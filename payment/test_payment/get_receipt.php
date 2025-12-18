<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/public_html/payment/error.log');

// Database configuration
$host = 'localhost';
$dbname = 'u236791148_sanskritiyam';
$username = 'u236791148_nishanttiwari0';
$password = 'Nishant2000@';

try {
    // Connect to the database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get payment_id from query parameter
    $payment_id = $_GET['payment_id'] ?? '';
    if (empty($payment_id)) {
        throw new Exception('Missing payment_id');
    }

    // Log the received payment_id for debugging
    error_log('Received payment_id: ' . $payment_id);

    // Fetch payment details
    $stmt = $pdo->prepare("
        SELECT payment_id, event_name, name, phone, gotra, address, puja_for, additional_fields, amount, payment_status, payment_date 
        FROM payments 
        WHERE payment_id = ?
    ");
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception('Payment not found for payment_id: ' . $payment_id);
    }
    
    $payment['additional_fields'] = json_decode($payment['additional_fields'], true) ?? [];
    // Fetch cart items
    $stmt = $pdo->prepare("
        SELECT item_name, quantity, price 
        FROM cart_items 
        WHERE payment_id = ?
    ");
    $stmt->execute([$payment_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Combine data
    $payment['cart_items'] = $cart_items;

    // Return success response
    echo json_encode(['success' => true, 'data' => $payment]);
} catch (Exception $e) {
    // Log detailed error
    error_log('Get receipt error: ' . $e->getMessage() . ' in ' . __FILE__ . ' on line ' . __LINE__ . ' | payment_id: ' . ($payment_id ?? 'none'));
    // Return detailed error response
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'error_details' => 'Check server logs for more information']);
    http_response_code(500);
}
?>
  

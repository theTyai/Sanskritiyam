<?php
header('Content-Type: application/json');
require('config.php');
session_start();

// ✅ Hosting DB credentials
$host = 'localhost';
$dbname = 'u236791148_sanskritiyam';
$username = 'u236791148_nishanttiwari0';
$password = 'Nishant2000@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $payment_id = $data['payment_id'] ?? null;
    $order_id = $data['order_id'] ?? null;
    $status = $data['status'] ?? null;
    $payment_date = date('Y-m-d H:i:s');

    if (!$payment_id || !$order_id || !$status) {
        error_log('Missing payment data: ' . print_r($data, true));
        echo json_encode(['success' => false, 'message' => 'Missing required data']);
        exit;
    }

    if (strtolower($status) !== 'complete') {
        error_log("Invalid payment status: $status");
        echo json_encode(['success' => false, 'message' => 'Invalid payment status']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE order_id = ?");
        $stmt->execute([$order_id]);

        if ($stmt->fetchColumn() > 0) {
            $stmt = $pdo->prepare("UPDATE payments SET payment_id = ?, payment_status = ?, payment_date = ? WHERE order_id = ?");
            $stmt->execute([$payment_id, $status, $payment_date, $order_id]);

            $pdo->commit();
            error_log("✅ Payment updated: order_id=$order_id, payment_id=$payment_id");
            echo json_encode(['success' => true, 'message' => 'Payment status updated']);
        } else {
            $pdo->rollBack();
            error_log("❌ Payment record not found: order_id=$order_id");
            echo json_encode(['success' => false, 'message' => 'Payment record not found']);
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('❌ DB update error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database update failed']);
    }
} else {
    error_log("❌ Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>

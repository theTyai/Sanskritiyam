<?php
session_start();

$response = ['success' => false, 'message' => ''];

try {
    // Clear session data
    unset($_SESSION['razorpay_order_id']);
    unset($_SESSION['payment_data']);
    $response['success'] = true;
    $response['message'] = 'Session cleared successfully';
} catch (Exception $e) {
    $response['message'] = 'Error clearing session: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>
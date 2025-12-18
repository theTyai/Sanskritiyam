<?php

require('razorpay-php/Razorpay.php');
require('config.php');

header("HTTP/1.1 200 OK");

$host = 'localhost';
$dbname = 'hindukhr_puja';
$username = 'hindukhr_puja';
$password = 'TB54=unsJyA?';

$post = file_get_contents("php://input");
$data = json_decode($post, true);

const ORDER_PAID = "payment.captured";

$eventArray = [ORDER_PAID];

if ((isset($data['event']) === true) && (empty($data['event']) === false) && in_array($data['event'], $eventArray) === true) {
    
    if (isset($_SERVER['HTTP_X_RAZORPAY_SIGNATURE']) === true) {
        try {
            $api = new Razorpay\Api\Api($keyId, $keySecret);
            $api->utility->verifyWebhookSignature($post, $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'], $webhookSecret);
        }
        catch(\Razorpay\Api\Errors\SignatureVerificationError $error) {
            $log = array("message" => $error->getMessage(), "data" => $data);
            error_log(json_encode($log));
            echo "Unauthorized";
            exit;
        }
        
        switch ($data['event']) {
            case ORDER_PAID:
                $status = $data['payload']['payment']['entity']['status'];
                $payment_id = $data['payload']['payment']['entity']['id'];
                $order_id = $data['payload']['payment']['entity']['order_id'];
                
                if ($status == "captured") {
                    $con = mysqli_connect($host, $username, $password, $dbname);
                    if ($con) {
                        // Use prepared statement to prevent SQL injection
                        $sql = "UPDATE `payments` SET `payment_id` = ?, `payment_status` = 'successful' WHERE `order_id` = ?";
                        $stmt = mysqli_prepare($con, $sql);
                        if ($stmt) {
                            // Bind only two parameters: payment_id and order_id
                            mysqli_stmt_bind_param($stmt, "ss", $payment_id, $order_id);
                            if (mysqli_stmt_execute($stmt)) {
                                echo "Payment updated successfully";
                            } else {
                                error_log("Failed to update payment: " . mysqli_error($con));
                                echo "Failed to update payment";
                            }
                            mysqli_stmt_close($stmt);
                        } else {
                            error_log("Failed to prepare statement: " . mysqli_error($con));
                            echo "Database error";
                        }
                        mysqli_close($con);
                    } else {
                        error_log("Database connection failed: " . mysqli_connect_error());
                        echo "Database connection failed";
                    }
                }
                break;
        }
    } else {
        echo "Signature not provided";
    }
} else {
    echo "Invalid event";
}

?>
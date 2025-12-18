<?php
// webhook/index.php

$webhookSecret = 'sanskritiyam@2025#';

require_once '../db.php'; // your PDO connection file

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

$input = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (!hash_equals(hash_hmac('sha256', $input, $webhookSecret), $signature)) {
    http_response_code(400);
    exit('Invalid signature');
}

$payload = json_decode($input, true);
$event = $payload['event'] ?? '';

if ($event === 'payment.captured') {
    $payment = $payload['payload']['payment']['entity'] ?? [];
    $paymentId = $payment['id'] ?? null;
    $orderId = $payment['order_id'] ?? null;
    $status = 'complete';
    $paymentDate = date('c', $payment['created_at'] ?? time());
    $notes = $payment['notes'] ?? [];
    $tempPaymentId = $notes['tempPaymentId'] ?? null;

    if ($paymentId && ($orderId || $tempPaymentId)) {
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? OR payment_id = ?");
        $stmt->execute([$orderId, $tempPaymentId]);
        $paymentData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($paymentData) {
            // Send confirmation email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'hindumandirpuja@gmail.com';
                $mail->Password = 'dmeo umqj cvbt niho'; // App password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('hindumandirpuja@gmail.com', 'Sanskritiyam');
                $mail->addAddress($paymentData['email'], $paymentData['name']);

                $mail->isHTML(true);
                $mail->Subject = 'Your Pooja Booking is Confirmed';
                $mail->Body = "Dear <b>{$paymentData['name']}</b>,<br><br>Your payment of ₹{$paymentData['amount']} for <b>{$paymentData['event_name']}</b> has been successfully received.<br>Your pooja is now confirmed.<br><br>Jai Shri Ram 🙏";

                $mail->send();
                error_log('Confirmation email sent to ' . $paymentData['email']);
            } catch (Exception $e) {
                error_log('Mail error: ' . $mail->ErrorInfo);
            }

            // Update payment info in DB
            $stmt = $pdo->prepare("UPDATE payments SET payment_id = ?, payment_status = ?, payment_date = ? WHERE order_id = ? OR payment_id = ?");
            $stmt->execute([$paymentId, $status, $paymentDate, $orderId, $tempPaymentId]);

            // ✅ Send data to Make.com webhook
            $makeWebhookUrl = 'https://hook.eu2.make.com/s6wytdka2qzg5ey1whczp1immofqscks';

            $makePayload = [
                'name' => $paymentData['name'],
                'email' => $paymentData['email'],
                'phone' => $paymentData['phone'] ?? '',
                'event' => $paymentData['event_name'],
                'amount' => $paymentData['amount'],
                'payment_id' => $paymentId,
                'payment_date' => $paymentDate,
            ];

            $ch = curl_init($makeWebhookUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($makePayload));
            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            error_log("Make.com webhook sent. Status: $httpcode");
        } else {
            error_log("Payment record not found for order_id=$orderId or temp_id=$tempPaymentId");
        }
    }
}

http_response_code(200);
echo 'Webhook handled successfully';

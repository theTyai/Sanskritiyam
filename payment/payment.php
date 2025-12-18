<?php
require('config.php');
require('razorpay-php/Razorpay.php');
session_start();

// Initialize variables
$errors = [];

// Database configuration
$host = 'localhost';
$dbname = 'u236791148_sanskritiyam';
$username = 'u236791148_nishanttiwari0';
$password = 'Nishant2000@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $errors[] = "Database connection failed: " . $e->getMessage();
    error_log('Database connection error: ' . $e->getMessage());
}

// Handle Razorpay Webhook
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'])) {
    $webhookBody = file_get_contents('php://input');
    $webhookSignature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'];

    // Verify webhook signature
    try {
        $generatedSignature = hash_hmac('sha256', $webhookBody, $webhookSecret);
        if ($generatedSignature !== $webhookSignature) {
            error_log('Invalid webhook signature');
            http_response_code(400);
            exit('Invalid signature');
        }

        // Parse webhook payload
        $payload = json_decode($webhookBody, true);
        $event = $payload['event'] ?? '';
        error_log('Webhook event received: ' . $event);

        if (in_array($event, ['payment.captured', 'payment.failed'])) {
            $payment = $payload['payload']['payment']['entity'] ?? [];
            $paymentId = $payment['id'] ?? null;
            $orderId = $payment['order_id'] ?? null;
            $status = $event === 'payment.captured' ? 'complete' : 'failed';
            $paymentDate = date('c', $payment['created_at'] ?? time());
            $notes = $payment['notes'] ?? [];
            $tempPaymentId = $notes['tempPaymentId'] ?? null;

            if ($paymentId && ($orderId || $tempPaymentId)) {
                // Check if payment record exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE order_id = ? OR payment_id = ?");
                $stmt->execute([$orderId, $tempPaymentId]);
                if ($stmt->fetchColumn() > 0) {
                    // Update payment record
                    $stmt = $pdo->prepare("
                        UPDATE payments 
                        SET payment_id = ?, payment_status = ?, payment_date = ?
                        WHERE order_id = ? OR payment_id = ?
                    ");
                    $stmt->execute([$paymentId, $status, $paymentDate, $orderId, $tempPaymentId]);
                    error_log("Payment updated: payment_id=$paymentId, status=$status, order_id=$orderId, temp_payment_id=$tempPaymentId");
                } else {
                    error_log("Payment record not found for order_id=$orderId, temp_payment_id=$tempPaymentId");
                }
            } else {
                error_log('Missing required webhook data');
            }
        }

        http_response_code(200);
        exit('Webhook processed');
    } catch (Exception $e) {
        error_log('Webhook processing error: ' . $e->getMessage());
        http_response_code(500);
        exit('Webhook error');
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SERVER['HTTP_X_RAZORPAY_SIGNATURE']) && empty($errors)) {
    // Validate form inputs
    $eventName = trim($_POST['eventName'] ?? '');
    $fullName = trim($_POST['userName'] ?? '');
    $phone = trim($_POST['userPhone'] ?? '');
    $pujaFor = trim($_POST['pujaFor'] ?? '');
    $gotra = trim($_POST['gotra'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $amount = trim($_POST['totalAmount'] ?? '');
    $cartItems = json_decode($_POST['cartItems'] ?? '[]', true);

    // Normalize pujaFor to title case
    $pujaFor = ucfirst(strtolower($pujaFor));
    error_log("Submitted pujaFor: $pujaFor");

    // Additional fields based on pujaFor and eventName
    $additionalFields = [];
    
    // Check if this is Santaneshwar Mahadev Rudrabhishek Puja (all products need couple fields)
    if (strpos(strtolower($eventName), 'santaneshwar mahadev rudrabhishek') !== false) {
        $additionalFields['husbandName'] = trim($_POST['husbandName'] ?? '');
        $additionalFields['wifeName'] = trim($_POST['wifeName'] ?? '');
    }
    // Check for other specific pujas
    elseif (strpos(strtolower($eventName), 'hanuman garhi') !== false || 
            strpos(strtolower($eventName), 'satyanarayan katha') !== false || 
            strpos(strtolower($eventName), 'rinamukteshwar mahadev') !== false) {
        
        if ($pujaFor === 'Couple') {
            $additionalFields['husbandName'] = trim($_POST['husbandName'] ?? '');
            $additionalFields['wifeName'] = trim($_POST['wifeName'] ?? '');
        } elseif ($pujaFor === 'Family') {
            $additionalFields['participant1'] = trim($_POST['participant1'] ?? '');
            $additionalFields['participant2'] = trim($_POST['participant2'] ?? '');
            $additionalFields['participant3'] = trim($_POST['participant3'] ?? '');
            $additionalFields['participant4'] = trim($_POST['participant4'] ?? '');
            $additionalFields['participant5'] = trim($_POST['participant5'] ?? '');
            $additionalFields['participant6'] = trim($_POST['participant6'] ?? '');
        }
    }
    // Default behavior for other pujas
    else {
        if ($pujaFor === 'Child') {
            $additionalFields['fatherName'] = trim($_POST['fatherName'] ?? '');
            $additionalFields['motherName'] = trim($_POST['motherName'] ?? '');
            $additionalFields['childName'] = trim($_POST['childName'] ?? '');
        } elseif ($pujaFor === 'Couple') {
            $additionalFields['husbandName'] = trim($_POST['husbandName'] ?? '');
            $additionalFields['wifeName'] = trim($_POST['wifeName'] ?? '');
        } elseif ($pujaFor === 'Family') {
            $additionalFields['participant1'] = trim($_POST['participant1'] ?? '');
            $additionalFields['participant2'] = trim($_POST['participant2'] ?? '');
            $additionalFields['participant3'] = trim($_POST['participant3'] ?? '');
            $additionalFields['participant4'] = trim($_POST['participant4'] ?? '');
            $additionalFields['participant5'] = trim($_POST['participant5'] ?? '');
            $additionalFields['participant6'] = trim($_POST['participant6'] ?? '');
        }
    }

    // Validation
    if (empty($eventName)) $errors[] = "Event Name is required.";
    if (empty($fullName)) $errors[] = "Full Name is required.";
    if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) $errors[] = "Valid 10-digit Phone Number is required.";
    if (!in_array($pujaFor, ['Individual', 'Child', 'Couple', 'Family'])) $errors[] = "Invalid Puja For selection.";
    if (empty($gotra)) $gotra = "Kashyap";
    if (empty($address)) $errors[] = "Address is required.";
    if (empty($amount) || !is_numeric($amount) || $amount <= 0) $errors[] = "Valid Total Amount is required.";

    // Validate additional fields based on specific puja requirements
    if (strpos(strtolower($eventName), 'santaneshwar mahadev rudrabhishek') !== false) {
        if (empty($additionalFields['husbandName']) || empty($additionalFields['wifeName'])) {
            $errors[] = "Husband's Name and Wife's Name are required for Santaneshwar Mahadev Rudrabhishek Puja.";
        }
    } elseif (strpos(strtolower($eventName), 'hanuman garhi') !== false || 
              strpos(strtolower($eventName), 'satyanarayan katha') !== false || 
              strpos(strtolower($eventName), 'rinamukteshwar mahadev') !== false) {
        
        if ($pujaFor === 'Couple') {
            if (empty($additionalFields['husbandName']) || empty($additionalFields['wifeName'])) {
                $errors[] = "Husband's Name and Wife's Name are required for couple bookings.";
            }
        } elseif ($pujaFor === 'Family') {
            if (empty($additionalFields['participant1']) || empty($additionalFields['participant2']) || 
                empty($additionalFields['participant3']) || empty($additionalFields['participant4']) || 
                empty($additionalFields['participant5']) || empty($additionalFields['participant6'])) {
                $errors[] = "All participant fields are required for Family bookings.";
            }
        }
    } else {
        // Default validation for other pujas
        if ($pujaFor === 'Child') {
            if (empty($additionalFields['fatherName']) || empty($additionalFields['motherName']) || empty($additionalFields['childName'])) {
                $errors[] = "All child-related fields are required.";
            }
        } elseif ($pujaFor === 'Couple') {
            if (empty($additionalFields['husbandName']) || empty($additionalFields['wifeName'])) {
                $errors[] = "All couple-related fields are required.";
            }
        } elseif ($pujaFor === 'Family') {
            if (empty($additionalFields['participant1']) || empty($additionalFields['participant2']) || 
                empty($additionalFields['participant3']) || empty($additionalFields['participant4']) || 
                empty($additionalFields['participant5']) || empty($additionalFields['participant6'])) {
                $errors[] = "All participant fields are required for Family.";
            }
        }
    }


    if (empty($errors)) {
        // Generate a temporary payment_id
        $tempPaymentId = 'TEMP_' . uniqid();
    
        // Save payment data to database
        try {
            $pdo->beginTransaction();
    
            // Insert payment record
            $stmt = $pdo->prepare("
                INSERT INTO payments (payment_id, event_name, name, phone, gotra, address, puja_for, additional_fields, amount, payment_status, payment_date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $tempPaymentId,
                $eventName,
                $fullName,
                $phone,
                $gotra,
                $address,
                $pujaFor,
                json_encode($additionalFields),
                (float)$amount,
                'pending',
                date('c')
            ]);
    
            // Create Razorpay order
            $api = new Razorpay\Api\Api($keyId, $keySecret);
            $orderData = [
                'receipt'         => uniqid('puja_'),
                'amount'          => (int)($amount * 100),
                'currency'        => 'INR',
                'payment_capture' => 1
            ];
            $razorpayOrder = @$api->order->create($orderData);
            $razorpayOrderId = $razorpayOrder['id'];
    
            // Update payment record with Razorpay order_id
            $stmt = $pdo->prepare("UPDATE payments SET order_id = ? WHERE payment_id = ?");
            $stmt->execute([$razorpayOrderId, $tempPaymentId]);
    
            // Insert cart items if provided
            if (!empty($cartItems) && is_array($cartItems)) {
                $stmt = $pdo->prepare("
                    INSERT INTO cart_items (payment_id, order_id, item_name, quantity, price)
                    VALUES (?, ?, ?, ?, ?)
                ");
                foreach ($cartItems as $item) {
                    $item_name = $item['item_name'] ?? null;
                    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                    $price = isset($item['price']) ? (float)$item['price'] : 0.00;
    
                    if ($item_name && $quantity > 0) {
                        $stmt->execute([$tempPaymentId, $razorpayOrderId, $item_name, $quantity, $price]);
                    }
                }
            }
    
            $pdo->commit();
    
            // Store in session for payment initiation
            $_SESSION['razorpay_order_id'] = $razorpayOrderId;
            $_SESSION['payment_data'] = [
                'temp_payment_id' => $tempPaymentId,
                'event_name' => $eventName,
                'name' => $fullName,
                'phone' => $phone,
                'gotra' => $gotra,
                'address' => $address,
                'puja_for' => $pujaFor,
                'additional_fields' => $additionalFields,
                'amount' => $amount,
                'cart_items' => $cartItems
            ];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Error processing payment: " . $e->getMessage();
            error_log('Payment processing error: ' . $e->getMessage());
        }
    }

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Page</title>
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  
  <style>
    /* Compact Mobile-First Design */
    * {
      box-sizing: border-box;
    }
    
    body {
      font-family: "Roboto", sans-serif !important;
      background-color: #f8f9fa !important;
      color: #333333 !important;
      margin: 0 !important;
      padding: 10px !important;
      min-height: 100vh !important;
    }

    .payment-container {
      background-color: white !important;
      border-radius: 8px !important;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1) !important;
      width: 100% !important;
      max-width: 400px !important;
      margin: 0 auto !important;
      overflow: hidden !important;
      position: relative !important;
    }

    .payment-header {
      background: linear-gradient(135deg, #a52a2a, #d2691e) !important;
      padding: 12px !important;
      text-align: center !important;
      color: white !important;
      font-weight: 600 !important;
      font-size: 1.1rem !important;
    }

    .payment-subtitle {
      text-align: center !important;
      color: #a52a2a !important;
      margin: 10px 0 !important;
      font-size: 0.95rem !important;
      font-weight: 500 !important;
    }

    .payment-form {
      padding: 15px !important;
      padding-bottom: 80px !important;
    }

    .form-group {
      margin-bottom: 12px !important;
    }

    .form-label {
      display: block !important;
      margin-bottom: 4px !important;
      font-size: 0.85rem !important;
      color: #555 !important;
      font-weight: 500 !important;
    }

    .form-control {
      width: 100% !important;
      padding: 10px !important;
      border: 1px solid #ddd !important;
      border-radius: 6px !important;
      font-size: 0.9rem !important;
      transition: all 0.2s ease !important;
      background-color: #fafafa !important;
    }

    .form-control:focus {
      outline: none !important;
      border-color: #a52a2a !important;
      background-color: white !important;
      box-shadow: 0 0 0 2px rgba(165, 42, 42, 0.1) !important;
    }

    .form-control:disabled {
      background-color: #f0f0f0 !important;
      cursor: not-allowed !important;
    }

    textarea.form-control {
      min-height: 60px !important;
      resize: vertical !important;
    }

    .checkbox-group {
      display: flex !important;
      align-items: center !important;
      margin-top: 4px !important;
      margin-bottom: 8px !important;
    }

    .checkbox-group input[type="checkbox"] {
      margin-right: 6px !important;
      transform: scale(1.1) !important;
    }

    .checkbox-label {
      font-size: 0.8rem !important;
      color: #666 !important;
    }

    .error {
      color: #dc2626 !important;
      font-size: 0.8rem !important;
      margin-top: 3px !important;
      display: block !important;
      background-color: #fef2f2 !important;
      padding: 6px !important;
      border-radius: 4px !important;
      border-left: 3px solid #dc2626 !important;
    }

    #additionalFields {
      transition: all 0.3s ease !important;
      max-height: 0 !important;
      opacity: 0 !important;
      overflow: hidden !important;
    }

    #additionalFields.active {
      max-height: 600px !important;
      opacity: 1 !important;
    }

    .floating-pay-button {
      position: fixed !important;
      bottom: 15px !important;
      left: 50% !important;
      transform: translateX(-50%) !important;
      width: calc(100% - 30px) !important;
      max-width: 380px !important;
      padding: 14px !important;
      background: linear-gradient(135deg, #ff6b35, #f7931e) !important;
      color: white !important;
      border: none !important;
      border-radius: 8px !important;
      font-size: 1rem !important;
      font-weight: 600 !important;
      cursor: pointer !important;
      box-shadow: 0 4px 15px rgba(255, 107, 53, 0.4) !important;
      transition: all 0.2s ease !important;
      z-index: 1000 !important;
      text-transform: uppercase !important;
    }

    .floating-pay-button:hover {
      transform: translateX(-50%) translateY(-2px) !important;
      box-shadow: 0 6px 20px rgba(255, 107, 53, 0.5) !important;
    }

    @media (max-width: 480px) {
      body {
        padding: 5px !important;
      }
      
      .payment-container {
        margin: 0 !important;
        border-radius: 6px !important;
        max-width: 100% !important;
      }

      .payment-header {
        padding: 10px !important;
        font-size: 1rem !important;
      }

      .payment-form {
        padding: 12px !important;
        padding-bottom: 75px !important;
      }

      .form-group {
        margin-bottom: 10px !important;
      }

      .form-control {
        padding: 8px !important;
        font-size: 0.85rem !important;
      }
      
      .floating-pay-button {
        width: calc(100% - 20px) !important;
        font-size: 0.95rem !important;
        padding: 12px !important;
      }

      .form-label {
        font-size: 0.8rem !important;
      }
    }

    .fade-in {
      animation: fadeIn 0.3s ease-in !important;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
  </style>
</head>

<body>
  <div class="payment-container">
      <div class="payment-header">
          Amount to be paid: ₹<span id="displayAmount">0</span>
      </div>
      <div class="payment-subtitle">Enter Your Details</div>

      <?php if (!empty($errors)): ?>
          <div class="px-4 py-2">
              <?php foreach ($errors as $error): ?>
                  <p class="error"><?php echo htmlspecialchars($error); ?></p>
              <?php endforeach; ?>
          </div>
      <?php endif; ?>

      <form id="paymentForm" method="POST" action="payment.php" class="payment-form">
          <input type="text" id="totalAmount" name="totalAmount" hidden>
          <input type="text" id="cartItems" name="cartItems" hidden>
          <input type="hidden" id="pujaFor" name="pujaFor" hidden>
          
          <div class="form-group">
              <label for="eventName" class="form-label">Event Name:</label>
              <input type="text" id="eventName" name="eventName" class="form-control" readonly>
          </div>
          
          <div class="form-group">
              <label for="userName" class="form-label">Name:</label>
              <input type="text" id="userName" placeholder="Enter your full name" name="userName" class="form-control" required>
          </div>
          
          <div class="form-group">
              <label for="userPhone" class="form-label">Phone Number:</label>
              <input type="tel" id="userPhone" placeholder="10-digit mobile number" name="userPhone" class="form-control" required>
          </div>

          <div class="form-group" hidden>
              <label for="pujaForSelect" class="form-label">Puja For:</label>
              <select id="pujaForSelect" name="pujaForSelect" class="form-control" onchange="updatePujaFor()">
                  <option value="">Select Puja For</option>
                  <option value="Personal">Personal</option>
                  <option value="Child">Child</option>
                  <option value="Couple">Couple</option>
                  <option value="Family">Family</option>
              </select>
          </div>
          
          <div id="additionalFields" class="mb-2"></div>
          
          <div class="form-group">
              <label for="gotra" class="form-label">Gotra:</label>
              <input type="text" id="gotra" placeholder="Enter your gotra" name="gotra" class="form-control" required>
              <div class="checkbox-group">
                  <input type="checkbox" id="defaultGotra" onclick="setDefaultGotra()">
                  <label for="defaultGotra" class="checkbox-label">Don't know Gotra? (गोत्र नहीं पता?)</label>
              </div>
          </div>
          
          <div class="form-group">
              <label for="address" class="form-label">Address:</label>
              <textarea id="address" name="address" placeholder="Enter your address" class="form-control" required></textarea>
          </div>
      </form>
      
      <button type="submit" form="paymentForm" class="floating-pay-button">
          💳 Pay Now
      </button>
  </div>

  <script>
      window.dataLayer = window.dataLayer || [];

      function checkoutEvent() {
          const eventName = document.getElementById('eventName')?.value || '';
          const userName = document.getElementById('userName')?.value || '';
          const phone = document.getElementById('userPhone')?.value || '';
          const gotra = document.getElementById('gotra')?.value || '';
          const address = document.getElementById('address')?.value || '';
          const displayAmount = document.getElementById('displayAmount');
          const amount = displayAmount ? displayAmount.innerText : '0';

          dataLayer.push({
              'event': 'AddPaymentInfo',
              'eventName': eventName,
              'amount': amount,
              'currency': 'INR',
              'transactionId': generateTransactionId()
          });
      }

      function generateTransactionId() {
          return 'TXN' + Math.random().toString(36).substr(2, 9);
      }

      function setDefaultGotra() {
          const gotraInput = document.getElementById('gotra');
          if (document.getElementById('defaultGotra').checked) {
              gotraInput.value = 'Kashyap';
              gotraInput.disabled = true;
              localStorage.setItem('gotra', 'Kashyap');
          } else {
              gotraInput.value = '';
              gotraInput.disabled = false;
              localStorage.setItem('gotra', '');
          }
      }

      function togglePujaForFields() {
          const eventName = (localStorage.getItem('eventName') || '').toLowerCase();
          const pujaFor = (localStorage.getItem('for') || '').toLowerCase();
          
          console.log('togglePujaForFields called with:', { eventName, pujaFor });
          
          const additionalFields = document.getElementById('additionalFields');
          additionalFields.innerHTML = '';
          additionalFields.classList.remove('active');

          const normalizedPujaFor = pujaFor ? pujaFor.charAt(0).toUpperCase() + pujaFor.slice(1) : '';
          
          // 1. Santaneshwar Mahadev Rudrabhishek Puja - always show couple fields regardless of pujaFor
          if (eventName.includes('santaneshwar mahadev rudrabhishek')) {
              console.log('Showing fields for Santaneshwar Mahadev Rudrabhishek Puja');
              additionalFields.innerHTML = `
                  <div class="form-group fade-in">
                      <label for="husbandName" class="form-label">Husband's Name:</label>
                      <input type="text" id="husbandName" placeholder="Husband Name" name="husbandName" class="form-control" value="" required>
                  </div>
                  <div class="form-group fade-in">
                      <label for="wifeName" class="form-label">Wife's Name:</label>
                      <input type="text" id="wifeName" placeholder="Wife Name" name="wifeName" class="form-control" value="" required>
                  </div>
              `;
              additionalFields.classList.add('active');
          }
          // 2, 3, 4: Hanuman Garhi, Satyanarayan Katha, or Rinamukteshwar Mahadev
          else if (
              eventName.includes('hanuman garhi') || 
              eventName.includes('satyanarayan katha') || 
              eventName.includes('rinamukteshwar mahadev')
          ) {
              console.log('Checking specific mandir with pujaFor:', pujaFor);
              
              // For "Couple" product (Product 2)
              if (pujaFor === 'couple') {
                  console.log('Showing couple fields for specific mandir');
                  additionalFields.innerHTML = `
                      <div class="form-group fade-in">
                          <label for="husbandName" class="form-label">Husband's Name:</label>
                          <input type="text" id="husbandName" placeholder="Husband Name" name="husbandName" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="wifeName" class="form-label">Wife's Name:</label>
                          <input type="text" id="wifeName" placeholder="Wife Name" name="wifeName" class="form-control" value="" required>
                      </div>
                  `;
                  additionalFields.classList.add('active');
              } 
              // For "Family" product (Product 3)
              else if (pujaFor === 'family') {
                  console.log('Showing family fields for specific mandir');
                  additionalFields.innerHTML = `
                      <div class="form-group fade-in">
                          <label for="participant1" class="form-label">Participant 1:</label>
                          <input type="text" id="participant1" placeholder="Participant 1 Name" name="participant1" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant2" class="form-label">Participant 2:</label>
                          <input type="text" id="participant2" placeholder="Participant 2 Name" name="participant2" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant3" class="form-label">Participant 3:</label>
                          <input type="text" id="participant3" placeholder="Participant 3 Name" name="participant3" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant4" class="form-label">Participant 4:</label>
                          <input type="text" id="participant4" placeholder="Participant 4 Name" name="participant4" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant5" class="form-label">Participant 5:</label>
                          <input type="text" id="participant5" placeholder="Participant 5 Name" name="participant5" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant6" class="form-label">Participant 6:</label>
                          <input type="text" id="participant6" placeholder="Participant 6 Name" name="participant6" class="form-control" value="" required>
                      </div>
                  `;
                  additionalFields.classList.add('active');
              }
              // For "Personal" product (Product 1) - no additional fields needed
              else {
                  console.log('No additional fields for Personal product');
              }
          }
          // Default behavior for other pujas
          else {
              console.log('Using default behavior for other pujas');
              if (pujaFor === 'child') {
                  additionalFields.innerHTML = `
                      <div class="form-group fade-in">
                          <label for="fatherName" class="form-label">Father's Name:</label>
                          <input type="text" id="fatherName" placeholder="Father Name" name="fatherName" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="motherName" class="form-label">Mother's Name:</label>
                          <input type="text" id="motherName" placeholder="Mother Name" name="motherName" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="childName" class="form-label">Child's Name:</label>
                          <input type="text" id="childName" placeholder="Child Name" name="childName" class="form-control" value="" required>
                      </div>
                  `;
                  additionalFields.classList.add('active');
              } else if (pujaFor === 'couple') {
                  additionalFields.innerHTML = `
                      <div class="form-group fade-in">
                          <label for="husbandName" class="form-label">Husband's Name:</label>
                          <input type="text" id="husbandName" placeholder="Husband Name" name="husbandName" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="wifeName" class="form-label">Wife's Name:</label>
                          <input type="text" id="wifeName" placeholder="Wife Name" name="wifeName" class="form-control" value="" required>
                      </div>
                  `;
                  additionalFields.classList.add('active');
              } else if (pujaFor === 'family') {
                  additionalFields.innerHTML = `
                      <div class="form-group fade-in">
                          <label for="participant1" class="form-label">Participant 1:</label>
                          <input type="text" id="participant1" placeholder="Participant 1 Name" name="participant1" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant2" class="form-label">Participant 2:</label>
                          <input type="text" id="participant2" placeholder="Participant 2 Name" name="participant2" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant3" class="form-label">Participant 3:</label>
                          <input type="text" id="participant3" placeholder="Participant 3 Name" name="participant3" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant4" class="form-label">Participant 4:</label>
                          <input type="text" id="participant4" placeholder="Participant 4 Name" name="participant4" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant5" class="form-label">Participant 5:</label>
                          <input type="text" id="participant5" placeholder="Participant 5 Name" name="participant5" class="form-control" value="" required>
                      </div>
                      <div class="form-group fade-in">
                          <label for="participant6" class="form-label">Participant 6:</label>
                          <input type="text" id="participant6" placeholder="Participant 6 Name" name="participant6" class="form-control" value="" required>
                      </div>
                  `;
                  additionalFields.classList.add('active');
              }
          }
          
          const pujaForInput = document.getElementById('pujaFor');
          if (pujaForInput) pujaForInput.value = normalizedPujaFor;
      }

      function saveFormDataToLocalStorage() {
          const form = document.getElementById('paymentForm');
          form.addEventListener('input', function (event) {
              const target = event.target;
              if (target.id === 'eventName') localStorage.setItem('eventName', target.value);
              if (target.id === 'userName') localStorage.setItem('userName', target.value);
              if (target.id === 'userPhone') localStorage.setItem('userPhone', target.value);
              if (target.id === 'gotra') localStorage.setItem('gotra', target.value);
              if (target.id === 'address') localStorage.setItem('address', target.value);
              if (target.id === 'fatherName') localStorage.setItem('fatherName', target.value);
              if (target.id === 'motherName') localStorage.setItem('motherName', target.value);
              if (target.id === 'childName') localStorage.setItem('childName', target.value);
              if (target.id === 'husbandName') localStorage.setItem('husbandName', target.value);
              if (target.id === 'wifeName') localStorage.setItem('wifeName', target.value);
              if (target.id === 'participant1') localStorage.setItem('participant1', target.value);
              if (target.id === 'participant2') localStorage.setItem('participant2', target.value);
              if (target.id === 'participant3') localStorage.setItem('participant3', target.value);
              if (target.id === 'participant4') localStorage.setItem('participant4', target.value);
              if (target.id === 'participant5') localStorage.setItem('participant5', target.value);
              if (target.id === 'participant6') localStorage.setItem('participant6', target.value);
              if (target.id === 'pujaForSelect') localStorage.setItem('for', target.value);
          });
      }

      function clearNonEssentialLocalStorage() {
          const preserved = {
              eventName: localStorage.getItem('eventName'),
              totalAmount: localStorage.getItem('totalAmount'),
              cartItems: localStorage.getItem('cartItems'),
              pujaAmount: localStorage.getItem('pujaAmount'),
              pujaPackageName: localStorage.getItem('pujaPackageName'),
              pujaFor: localStorage.getItem('for')
          };
          localStorage.clear();
          if (preserved.eventName) localStorage.setItem('eventName', preserved.eventName);
          if (preserved.totalAmount) localStorage.setItem('totalAmount', preserved.totalAmount);
          if (preserved.cartItems) localStorage.setItem('cartItems', preserved.cartItems);
          if (preserved.pujaAmount) localStorage.setItem('pujaAmount', preserved.pujaAmount);
          if (preserved.pujaPackageName) localStorage.setItem('pujaPackageName', preserved.pujaPackageName);
          if (preserved.pujaFor) localStorage.setItem('for', preserved.pujaFor);
      }

      document.addEventListener('DOMContentLoaded', function () {
          clearNonEssentialLocalStorage();
          console.log('Initial localStorage values:', {
              eventName: localStorage.getItem('eventName'),
              pujaFor: localStorage.getItem('for'),
              totalAmount: localStorage.getItem('totalAmount')
          });

          const amount = localStorage.getItem('totalAmount') || '1';
          const eventName = localStorage.getItem('eventName') || 'Puja Booking';
          const pujaFor = localStorage.getItem('for') || 'Personal'; // Default to 'Personal' if not set

          const eventNameInput = document.getElementById('eventName');
          if (eventNameInput) eventNameInput.value = eventName;

          const totalAmountInput = document.getElementById('totalAmount');
          if (totalAmountInput) totalAmountInput.value = amount;

          const displayAmount = document.getElementById('displayAmount');
          if (displayAmount) displayAmount.innerText = amount;

          const pujaForInput = document.getElementById('pujaFor');
          const pujaForSelect = document.getElementById('pujaForSelect');
          if (pujaForSelect && pujaForInput) {
              pujaForSelect.value = pujaFor.charAt(0).toUpperCase() + pujaFor.slice(1);
              pujaForInput.value = pujaFor.charAt(0).toUpperCase() + pujaFor.slice(1);
          }

          ['userName', 'userPhone', 'gotra', 'address'].forEach(id => {
              const input = document.getElementById(id);
              if (input) input.value = '';
          });

          togglePujaForFields();

          try {
              let cartItems = JSON.parse(localStorage.getItem('cartItems') || '{}');
              let formattedCartItems = [];
              if (typeof cartItems === 'object' && cartItems !== null) {
                  formattedCartItems = Object.keys(cartItems)
                      .map(key => {
                          const item = cartItems[key];
                          if (!item || typeof item !== 'object') {
                              return null;
                          }
                          return {
                              item_name: key,
                              quantity: item.quantity || 0,
                              price: item.price || 0.00
                          };
                      })
                      .filter(item => item !== null && item.quantity > 0);
              }
              const cartItemsInput = document.getElementById('cartItems');
              if (cartItemsInput) {
                  cartItemsInput.value = JSON.stringify(formattedCartItems || []);
              }
          } catch (e) {
              console.error('Error parsing cartItems from localStorage:', e);
              const cartItemsInput = document.getElementById('cartItems');
              if (cartItemsInput) cartItemsInput.value = JSON.stringify([]);
          }

          saveFormDataToLocalStorage();

          <?php if (empty($errors) && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'])): ?>
              initiatePayment();
          <?php endif; ?>
      });

      function initiatePayment() {
          checkoutEvent();
          const options = {
              key: '<?php echo $keyId; ?>',
              amount: <?php echo isset($_SESSION['payment_data']['amount']) ? (int)($_SESSION['payment_data']['amount'] * 100) : 0; ?>,
              currency: 'INR',
              name: 'Hindu Mandir Puja',
              description: '<?php echo isset($_SESSION['payment_data']['event_name']) ? htmlspecialchars($_SESSION['payment_data']['event_name']) : ''; ?>',
              image: '../assets/img/landing-page/logo hindu.png',
              order_id: '<?php echo isset($_SESSION['razorpay_order_id']) ? $_SESSION['razorpay_order_id'] : ''; ?>',
              handler: function (response) {
                  // Update database with payment details
                  fetch('update_payment.php', {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json'
                      },
                      body: JSON.stringify({
                          payment_id: response.razorpay_payment_id,
                          order_id: response.razorpay_order_id,
                          status: 'complete'
                      })
                  })
                  .then(res => res.json())
                  .then(data => {
                      if (data.success) {
                          console.log('Payment status updated in database');
                          // Clear localStorage and redirect to receipt
                          localStorage.clear();
                          window.location.href = `receipt.html?payment_id=${encodeURIComponent(response.razorpay_payment_id)}`;
                      } else {
                          console.error('Failed to update payment status:', data.message);
                          alert('Payment was successful, but there was an issue updating the database. Please contact support.');
                          localStorage.clear();
                          window.location.href = `receipt.html?payment_id=${encodeURIComponent(response.razorpay_payment_id)}`;
                      }
                  })
                  .catch(error => {
                      console.error('Error updating payment status:', error);
                      alert('Payment was successful, but there was an issue updating the database. Please contact support.');
                      localStorage.clear();
                      window.location.href = `receipt.html?payment_id=${encodeURIComponent(response.razorpay_payment_id)}`;
                  });
              },
              prefill: {
                  name: '<?php echo isset($_SESSION['payment_data']['name']) ? htmlspecialchars($_SESSION['payment_data']['name']) : ''; ?>',
                  contact: '<?php echo isset($_SESSION['payment_data']['phone']) ? htmlspecialchars($_SESSION['payment_data']['phone']) : ''; ?>'
              },
              notes: {
                  eventName: '<?php echo isset($_SESSION['payment_data']['event_name']) ? htmlspecialchars($_SESSION['payment_data']['event_name']) : ''; ?>',
                  gotra: '<?php echo isset($_SESSION['payment_data']['gotra']) ? htmlspecialchars($_SESSION['payment_data']['gotra']) : ''; ?>',
                  address: '<?php echo isset($_SESSION['payment_data']['address']) ? htmlspecialchars($_SESSION['payment_data']['address']) : ''; ?>',
                  pujaFor: '<?php echo isset($_SESSION['payment_data']['puja_for']) ? htmlspecialchars($_SESSION['payment_data']['puja_for']) : ''; ?>',
                  additionalFields: '<?php echo isset($_SESSION['payment_data']['additional_fields']) ? json_encode($_SESSION['payment_data']['additional_fields']) : '{}'; ?>',
                  cartItems: '<?php echo isset($_SESSION['payment_data']['cart_items']) ? json_encode($_SESSION['payment_data']['cart_items']) : '[]'; ?>',
                  tempPaymentId: '<?php echo isset($_SESSION['payment_data']['temp_payment_id']) ? htmlspecialchars($_SESSION['payment_data']['temp_payment_id']) : ''; ?>',
                  transactionId: generateTransactionId()
              },
              theme: {
                  color: '#a52a2a'
              },
              modal: {
                  ondismiss: function() {
                      fetch('clear_session.php', {
                          method: 'POST',
                          headers: { 'Content-Type': 'application/json' }
                      })
                      .then(response => response.json())
                      .then(data => {
                          window.location.href = 'payment.php?sessionCleared=true';
                      })
                      .catch(error => {
                          window.location.href = 'payment.php?sessionCleared=true';
                      });
                  }
              }
          };
          
          const rzp = new Razorpay(options);
          rzp.on('payment.failed', function (response) {
              alert('Payment failed: ' + response.error.description);
              window.location.href = 'payment.php?sessionCleared=true';
          });
          
          rzp.open();
      }

      function updatePujaFor() {
          const pujaForSelect = document.getElementById('pujaForSelect');
          const pujaForInput = document.getElementById('pujaFor');
          if (pujaForSelect && pujaForInput) {
              const selectedValue = pujaForSelect.value;
              pujaForInput.value = selectedValue;
              localStorage.setItem('for', selectedValue);
              togglePujaForFields();
          }
      }
  </script>
</body>
</html>
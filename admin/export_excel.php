<?php
// Start session and check authentication
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

// Set timezone to IST
date_default_timezone_set('Asia/Kolkata');

// Database connection
$host = 'localhost';
$dbname = 'u236791148_sanskritiyam';
$username = 'u236791148_nishanttiwari0';
$password = 'Nishant2000@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Function to convert UTC to IST
function convertToIST($utc_datetime) {
    if (!$utc_datetime) return 'N/A';
    $utc = new DateTime($utc_datetime, new DateTimeZone('UTC'));
    $utc->setTimezone(new DateTimeZone('Asia/Kolkata'));
    return $utc->format('d-m-Y H:i:s');
}

// Build filter conditions (same as in index.php)
$where_conditions = [];
$filter_params = [];

// Add payment_status filter
$where_conditions[] = "payment_status != :payment_status";
$filter_params[':payment_status'] = 'pending';

if (!empty($_GET['search_name'])) {
    $where_conditions[] = "name LIKE :search_name";
    $filter_params[':search_name'] = '%' . $_GET['search_name'] . '%';
}

if (!empty($_GET['event_name'])) {
    $where_conditions[] = "event_name LIKE :event_name";
    $filter_params[':event_name'] = '%' . $_GET['event_name'] . '%';
}

if (!empty($_GET['puja_for'])) {
    $where_conditions[] = "puja_for = :puja_for";
    $filter_params[':puja_for'] = $_GET['puja_for'];
}

if (!empty($_GET['date_from'])) {
    $date_from = DateTime::createFromFormat('d-m-Y', $_GET['date_from']);
    if ($date_from) {
        $where_conditions[] = "DATE(payment_date) >= :date_from";
        $filter_params[':date_from'] = $date_from->format('Y-m-d');
    }
}

if (!empty($_GET['date_to'])) {
    $date_to = DateTime::createFromFormat('d-m-Y', $_GET['date_to']);
    if ($date_to) {
        $where_conditions[] = "DATE(payment_date) <= :date_to";
        $filter_params[':date_to'] = $date_to->format('Y-m-d');
    }
}

if (!empty($_GET['amount_min'])) {
    $where_conditions[] = "amount >= :amount_min";
    $filter_params[':amount_min'] = (float)$_GET['amount_min'];
}

if (!empty($_GET['amount_max'])) {
    $where_conditions[] = "amount <= :amount_max";
    $filter_params[':amount_max'] = (float)$_GET['amount_max'];
}

$where_clause = !empty($where_conditions) ? ' WHERE ' . implode(' AND ', $where_conditions) : '';

// Fetch all matching records (no pagination for export)
try {
    $query = "SELECT payment_id, name, phone, gotra, address, event_name, amount, payment_status, payment_date, puja_for, additional_fields FROM payments" . $where_clause . " ORDER BY payment_date DESC";
    $stmt = $pdo->prepare($query);
    foreach ($filter_params as $key => $value) {
        $stmt->bindValue($key, $value, is_float($value) ? PDO::PARAM_STR : PDO::PARAM_STR);
    }
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching data: " . $e->getMessage());
}

// Fetch cart items for each payment
$cart_items = [];
foreach ($users as &$user) {
    try {
        $stmt = $pdo->prepare("SELECT item_name, quantity, price FROM cart_items WHERE payment_id = ?");
        $stmt->execute([$user['payment_id']]);
        $cart_items[$user['payment_id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $user['additional_fields'] = json_decode($user['additional_fields'], true) ?? [];
    } catch (PDOException $e) {
        $cart_items[$user['payment_id']] = [];
    }
}
unset($user);

// Create CSV content
$filename = 'hindu_mandir_puja_data_' . date('d-m-Y_H-i-s') . '.csv';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// CSV Headers
$headers = [
    'Name',
    'Phone',
    'Gotra',
    'Address',
    'Event Name',
    'Puja For',
    'Additional Details',
    'Amount (₹)',
    'Payment ID',
    'Payment Date (IST)',
    'Cart Items'
];

fputcsv($output, $headers);

// CSV Data
foreach ($users as $user) {
    // Process additional fields
    $additional_details = '';
    if (!empty($user['additional_fields'])) {
        $details = [];
        if (isset($user['additional_fields']['fatherName'])) {
            $details[] = "Father: " . $user['additional_fields']['fatherName'];
        }
        if (isset($user['additional_fields']['motherName'])) {
            $details[] = "Mother: " . $user['additional_fields']['motherName'];
        }
        if (isset($user['additional_fields']['husbandName'])) {
            $details[] = "Husband: " . $user['additional_fields']['husbandName'];
        }
        if (isset($user['additional_fields']['wifeName'])) {
            $details[] = "Wife: " . $user['additional_fields']['wifeName'];
        }
        if (isset($user['additional_fields']['childName'])) {
            $details[] = "Child: " . $user['additional_fields']['childName'];
        }
        $additional_details = implode(", ", $details);
    }

    // Process cart items
    $cart_items_text = '';
    if (!empty($cart_items[$user['payment_id']])) {
        $items = [];
        foreach ($cart_items[$user['payment_id']] as $item) {
            $items[] = $item['item_name'] . " (Qty: " . ($item['quantity'] ?? 0) . ", Price: ₹" . number_format($item['price'] ?? 0, 2) . ")";
        }
        $cart_items_text = implode("; ", $items);
    }

    $row = [
        $user['name'] ?? 'N/A',
        $user['phone'] ?? 'N/A',
        $user['email'] ?? 'N/A',
        $user['gotra'] ?? 'Not provided',
        $user['address'] ?? 'N/A',
        $user['event_name'] ?? 'N/A',
        ucfirst($user['puja_for'] ?? 'N/A'),
        $additional_details ?: 'None',
        number_format($user['amount'] ?? 0, 2),
        $user['payment_id'] ?? 'N/A',
        convertToIST($user['payment_date']),
        $cart_items_text ?: 'No items'
    ];

    fputcsv($output, $row);
}

fclose($output);
exit;
?>
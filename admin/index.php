<?php
// Enable error reporting for debugging
ini_set('display_errors', 0); // Disable display for production; errors go to log
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Start session
session_start();

// Error logging setup
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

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
    error_log("Database connection successful.");
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Database connection failed. Please check server logs.");
}

// Check if admin_users table exists, create if not
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Insert default admin if table is empty
    $count = $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    if ($count == 0) {
        $default_password_hash = password_hash('admin123', PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)")
            ->execute(['admin', $default_password_hash]);
    }
} catch (PDOException $e) {
    error_log("Admin users table creation failed: " . $e->getMessage());
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $input_username = $_POST['username'] ?? '';
    $input_password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admin_users WHERE username = ?");
        $stmt->execute([$input_username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($input_password, $admin['password_hash'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            session_regenerate_id(true);
            error_log("Login successful for user: $input_username");
        } else {
            $error = "Invalid username or password.";
        }
    } catch (PDOException $e) {
        error_log("Login query failed: " . $e->getMessage());
        $error = "Login failed. Please try again.";
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Display login form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Hindu Mandir Puja</title>
        <script src="https://cdn tailwindcss.com"></script>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                background: linear-gradient(135deg, #fef3e7 0%, #f7d9c4 100%);
            }
            .login-container {
                background: white;
                padding: 40px;
                border-radius: 20px;
                box-shadow: 0 15px 30px rgba(165, 42, 42, 0.1);
                width: 100%;
                max-width: 450px;
                text-align: center;
                transition: transform 0.3s ease;
            }
            .login-container:hover {
                transform: translateY(-5px);
            }
            .login-container h1 {
                font-size: 1.75rem;
                font-weight: 700;
                background: linear-gradient(to right, #a52a2a, #cc3333);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }
            .login-container input {
                transition: border-color 0.3s ease;
            }
            .login-container button {
                background: linear-gradient(to right, #a52a2a, #cc3333);
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            .login-container button:hover {
                transform: translateY(-3px);
                box-shadow: 0 5px 15px rgba(165, 42, 42, 0.3);
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h1 class="mb-8">Admin Login</h1>
            <?php if (isset($error)) { ?>
                <p class="text-red-500 mb-6 text-sm font-medium"><?php echo htmlspecialchars($error); ?></p>
            <?php } ?>
            <form method="POST" action="">
                <div class="mb-6">
                    <label for="username" class="block text-[#a52a2a] font-semibold mb-2">Username</label>
                    <input type="text" id="username" name="username" class="w-full p-3 border border-gray-200 rounded-lg focus:outline-none focus:border-[#a52a2a] text-gray-700" required>
                </div>
                <div class="mb-8">
                    <label for="password" class="block text-[#a52a2a] font-semibold mb-2">Password</label>
                    <input type="password" id="password" name="password" class="w-full p-3 border border-gray-200 rounded-lg focus:outline-none focus:border-[#a52a2a] text-gray-700" required>
                </div>
                <button type="submit" name="login" class="text-white px-6 py-3 rounded-lg w-full font-semibold text-lg">
                    Login
                </button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Function to convert UTC to IST
function convertToIST($utc_datetime) {
    if (!$utc_datetime) return 'N/A';
    $utc = new DateTime($utc_datetime, new DateTimeZone('UTC'));
    $utc->setTimezone(new DateTimeZone('Asia/Kolkata'));
    return $utc->format('d-m-Y H:i:s');
}

// Check if required columns exist
try {
    $pdo->query("SELECT payment_id, puja_for, additional_fields FROM payments LIMIT 1");
    error_log("Required columns check passed.");
} catch (PDOException $e) {
    error_log("Required columns check failed: " . $e->getMessage());
    http_response_code(500);
    die("Database schema error: Please ensure payments table has payment_id, puja_for, and additional_fields columns.");
}

// Pagination settings
$records_per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Build filter conditions
$where_conditions = [];
$filter_params = [];

// Name search
if (!empty($_GET['search_name'])) {
    $where_conditions[] = "name LIKE :search_name";
    $filter_params[':search_name'] = '%' . $_GET['search_name'] . '%';
}

// Event name filter
if (!empty($_GET['event_name'])) {
    $where_conditions[] = "event_name LIKE :event_name";
    $filter_params[':event_name'] = '%' . $_GET['event_name'] . '%';
}

// Puja for filter
if (!empty($_GET['puja_for'])) {
    $where_conditions[] = "puja_for = :puja_for";
    $filter_params[':puja_for'] = $_GET['puja_for'];
}

// Date range filters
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

// Amount range filters
if (!empty($_GET['amount_min'])) {
    $where_conditions[] = "amount >= :amount_min";
    $filter_params[':amount_min'] = (float)$_GET['amount_min'];
}

if (!empty($_GET['amount_max'])) {
    $where_conditions[] = "amount <= :amount_max";
    $filter_params[':amount_max'] = (float)$_GET['amount_max'];
}

$where_clause = !empty($where_conditions) ? ' WHERE ' . implode(' AND ', $where_conditions) : '';

// Fetch total records for pagination
try {
    $total_records_query = "SELECT COUNT(*) FROM payments" . $where_clause . (!empty($where_clause) ? " AND" : " WHERE") . " payment_status != 'pending'";
    $stmt = $pdo->prepare($total_records_query);
    $stmt->execute($filter_params);
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $records_per_page);
} catch (PDOException $e) {
    error_log("Total records query failed: " . $e->getMessage());
    $total_records = 0;
    $total_pages = 0;
}

// Fetch dashboard data
try {
    $total_users = $pdo->query("SELECT COUNT(DISTINCT name) FROM payments")->fetchColumn();
} catch (PDOException $e) {
    $total_users = 0;
}

try {
    $total_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE payment_status != 'pending'")->fetchColumn() ?? 0;
} catch (PDOException $e) {
    $total_revenue = 0;
}

try {
    $total_items_sold = $pdo->query("SELECT SUM(quantity) FROM cart_items")->fetchColumn() ?? 0;
} catch (PDOException $e) {
    $total_items_sold = 0;
}

try {
    $recent_payments = $pdo->query("SELECT name, phone FROM payments WHERE payment_status = 'pending' ORDER BY payment_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_payments = [];
}

// Fetch users with pagination and filters
try {
    $query = "SELECT payment_id, name, phone, gotra, address, event_name, amount, payment_status, payment_date, puja_for, additional_fields, order_id FROM payments" . $where_clause . (!empty($where_clause) ? " AND" : " WHERE") . " payment_status != 'pending' ORDER BY payment_date DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($query);
    foreach ($filter_params as $key => $value) {
        $stmt->bindValue($key, $value, is_float($value) ? PDO::PARAM_STR : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $records_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Users query failed: " . $e->getMessage());
    $users = [];
}

// Fetch cart items_overlay
$cart_items = [];
foreach ($users as &$user) {
    try {
        $stmt = $pdo->prepare("SELECT item_name, quantity, price FROM cart_items WHERE order_id = ?");
        $stmt->execute([$user['order_id']]);
        $cart_items[$user['order_id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $user['additional_fields'] = json_decode($user['additional_fields'], true) ?? [];
    } catch (PDOException $e) {
        $cart_items[$user['order_id']] = [];
    }
}
unset($user);

// Get unique event names and puja types for filters
try {
    $event_names = $pdo->query("SELECT DISTINCT event_name FROM payments WHERE event_name IS NOT NULL AND event_name != '' ORDER BY event_name")->fetchAll(PDO::FETCH_COLUMN);
    $puja_types = $pdo->query("SELECT DISTINCT puja_for FROM payments WHERE puja_for IS NOT NULL AND puja_for != '' ORDER BY puja_for")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $event_names = [];
    $puja_types = [];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Hindu Mandir Puja</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #fff5e6 0%, #ffe4cc 100%);
            min-height: 100vh;
            margin: 0;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #ffe4cc;
            box-shadow: 0 10px 20px rgba(255, 147, 71, 0.05);
            margin-bottom: 25px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(255, 147, 71, 0.1);
        }
        .dashboard-card {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .dashboard-card .icon {
            background: linear-gradient(to right, #ff9347, #ff6f61);
            padding: 12px;
            border-radius: 10px;
            color: white;
        }
        .table th {
            background: linear-gradient(to right, #fff5e6, #ffe4cc);
            color: #ff6f61;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
            padding: 15px;
            border-bottom: 2px solid #ffe4cc;
        }
        .table td {
            padding: 15px;
            border-bottom: 1px solid #f5f5f5;
            color: #4a4a4a;
            font-size: 0.95rem;
        }
        .table tr {
            transition: background-color 0.3s ease;
        }
        .table tr:hover {
            background-color: #fff5e6;
        }
        .pagination a {
            padding: 8px 14px;
            margin: 0 4px;
            border: 1px solid #ffe4cc;
            border-radius: 8px;
            color: #ff6f61;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .pagination a:hover {
            background-color: #ff6f61;
            color: white;
            border-color: #ff6f61;
        }
        .pagination a.active {
            background-color: #ff6f61;
            color: white;
            border-color: #ff6f61;
        }
        .filter-form input, .filter-form select {
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .filter-form input:focus, .filter-form select:focus {
            border-color: #ff6f61;
            box-shadow: 0 0 0 3px rgba(255, 111, 97, 0.1);
        }
        .btn-primary {
            background: linear-gradient(to right, #ff9347, #ff6f61);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 111, 97, 0.3);
        }
        .btn-secondary {
            background: linear-gradient(to right, #6b7280, #9ca3af);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(107, 114, 128, 0.3);
        }
        .btn-success {
            background: linear-gradient(to right, #10b981, #34d399);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
        }
        .logout-button {
            background: linear-gradient(to right, #e53e3e, #f56565);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .logout-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(229, 62, 62, 0.3);
        }
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            .table th, .table td {
                font-size: 0.85rem;
                padding: 10px;
            }
            .table-responsive {
                overflow-x: auto;
            }
            .dashboard-grid {
                grid-template-columns: 1fr !important;
            }
            .filter-grid {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="flex justify-between items-center mb-10">
            <h1 class="text-3xl font-bold bg-gradient-to-r from-[#ff9347] to-[#ff6f61] bg-clip-text text-transparent">Admin Panel - Hindu Mandir Puja</h1>
            <div class="flex gap-3">
                <a href="admin_settings.php" class="btn-secondary text-white px-4 py-2 rounded-lg font-semibold text-sm">Settings</a>
                <a href="?logout=true" class="logout-button text-white px-4 py-2 rounded-lg font-semibold text-sm">Logout</a>
            </div>
        </div>

        <!-- Dashboard Summary -->
        <div class="dashboard-grid grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
            <div class="card dashboard-card">
                <div class="icon">
                    <i data-feather="users" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-[#ff6f61] mb-2">Total Users</h2>
                    <p class="text-3xl font-bold text-gray-800"><?php echo htmlspecialchars($total_users); ?></p>
                </div>
            </div>
            <div class="card dashboard-card">
                <div class="icon">
                    <i data-feather="dollar-sign" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-[#ff6f61] mb-2">Total Revenue</h2>
                    <p class="text-3xl font-bold text-gray-800">₹<?php echo number_format($total_revenue, 2); ?></p>
                </div>
            </div>
            <div class="card dashboard-card">
                <div class="icon">
                    <i data-feather="shopping-cart" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-[#ff6f61] mb-2">Total Items Sold</h2>
                    <p class="text-3xl font-bold text-gray-800"><?php echo htmlspecialchars($total_items_sold); ?></p>
                </div>
            </div>
            <div class="card">
                <h2 class="text-lg font-semibold text-[#ff6f61] mb-3">Pending Payments</h2>
                <ul class="list-disc list-inside text-gray-600 text-sm space-y-1">
                    <?php foreach ($recent_payments as $payment) { ?>
                        <li><?php echo htmlspecialchars($payment['name']); ?> - <?php echo htmlspecialchars($payment['phone']); ?></li>
                    <?php } ?>
                </ul>
            </div>
        </div>

        <!-- Advanced Filters -->
        <div class="card mb-10">
            <h3 class="text-xl font-semibold text-[#ff6f61] mb-4">Advanced Filters</h3>
            <form method="GET" action="" class="filter-form">
                <div class="filter-grid grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Devotee Name</label>
                        <input type="text" name="search_name" value="<?php echo htmlspecialchars($_GET['search_name'] ?? ''); ?>" placeholder="Search by name..." class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Event Name</label>
                        <select name="event_name" class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                            <option value="">All Events</option>
                            <?php foreach ($event_names as $event) { ?>
                                <option value="<?php echo htmlspecialchars($event); ?>" <?php echo ($_GET['event_name'] ?? '') === $event ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($event); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Puja For</label>
                        <select name="puja_for" class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                            <option value="">All Types</option>
                            <?php foreach ($puja_types as $type) { ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo ($_GET['puja_for'] ?? '') === $type ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($type)); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date From (DD-MM-YYYY)</label>
                        <input type="text" name="date_from" value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>" placeholder="01-01-2024" class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date To (DD-MM-YYYY)</label>
                        <input type="text" name="date_to" value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>" placeholder="31-12-2024" class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Min Amount (₹)</label>
                        <input type="number" name="amount_min" value="<?php echo htmlspecialchars($_GET['amount_min'] ?? ''); ?>" placeholder="0" class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Max Amount (₹)</label>
                        <input type="number" name="amount_max" value="<?php echo htmlspecialchars($_GET['amount_max'] ?? ''); ?>" placeholder="10000" class="w-full p-2 border border-gray-200 rounded-lg focus:outline-none text-gray-700">
                    </div>
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="btn-primary text-white px-6 py-2 rounded-lg font-semibold">Apply Filters</button>
                    <a href="index.php" class="btn-secondary text-white px-6 py-2 rounded-lg font-semibold">Clear All</a>
                    <a href="export_excel.php?<?php echo http_build_query($_GET); ?>" class="btn-success text-white px-6 py-2 rounded-lg font-semibold">
                        <i data-feather="download" class="w-4 h-4 inline mr-2"></i>Export to Excel
                    </a>
                </div>
            </form>
        </div>

        <!-- Users and Payments Table -->
        <div class="card table-responsive">
            <h2 class="text-2xl font-semibold text-[#ff6f61] mb-6">Users and Payments (<?php echo $total_records; ?> records)</h2>
            <table class="table w-full">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Gotra</th>
                        <th>Address</th>
                        <th>Event Name</th>
                        <th>Puja For</th>
                        <th>Additional Details</th>
                        <th>Amount</th>
                        <th>Payment ID</th>
                        <th>Payment Date (IST)</th>
                        <th>Cart Items</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)) { ?>
                        <tr>
                            <td colspan="12" class="text-center text-gray-500 italic py-4">No records found.</td>
                        </tr>
                    <?php } else { ?>
                        <?php foreach ($users as $user) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($user['gotra'] ?? 'Not provided'); ?></td>
                                <td><?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($user['event_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($user['puja_for'] ?? 'N/A')); ?></td>
                                <td>
                                    <?php
                                    $additional_fields = $user['additional_fields'];
                                    if (!empty($additional_fields)) {
                                        $details = [];
                                        if (isset($additional_fields['fatherName'])) {
                                            $details[] = "Father: " . htmlspecialchars($additional_fields['fatherName']);
                                        }
                                        if (isset($additional_fields['motherName'])) {
                                            $details[] = "Mother: " . htmlspecialchars($additional_fields['motherName']);
                                        }
                                        if (isset($additional_fields['husbandName'])) {
                                            $details[] = "Husband: " . htmlspecialchars($additional_fields['husbandName']);
                                        }
                                        if (isset($additional_fields['wifeName'])) {
                                            $details[] = "Wife: " . htmlspecialchars($additional_fields['wifeName']);
                                        }
                                        if (isset($additional_fields['childName'])) {
                                            $details[] = "Child: " . htmlspecialchars($additional_fields['childName']);
                                        }
                                        echo implode(", ", $details);
                                    } else {
                                        echo '<span class="text-gray-500 italic">None</span>';
                                    }
                                    ?>
                                </td>
                                <td>₹<?php echo number_format($user['amount'] ?? 0, 2); ?></td>
                                <td><?php echo htmlspecialchars($user['payment_id'] ?? 'N/A'); ?></td>
                                <td><?php echo convertToIST($user['payment_date']); ?></td>
                                <td>
                                    <?php if (!empty($cart_items[$user['order_id']])) { ?>
                                        <span class="text-gray-600 text-sm">
                                            <?php
                                            $items = [];
                                            foreach ($cart_items[$user['order_id']] as $item) {
                                                $items[] = htmlspecialchars($item['item_name']) . " (Qty: " . ($item['quantity'] ?? 0) . ", Price: ₹" . number_format($item['price'] ?? 0, 2) . ")";
                                            }
                                            echo implode(", ", $items);
                                            ?>
                                        </span>
                                    <?php } else { ?>
                                        <span class="text-gray-500 italic">No items</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    <?php } ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1) { ?>
                <div class="pagination mt-6 flex justify-center gap-3">
                    <?php if ($page > 1) { ?>
                        <a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query(array_filter($_GET, function($key) { return $key !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>">Previous</a>
                    <?php } ?>
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++) { ?>
                        <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter($_GET, function($key) { return $key !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php } ?>
                    <?php if ($page < $total_pages) { ?>
                        <a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query(array_filter($_GET, function($key) { return $key !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>">Next</a>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
    <script>
        feather.replace();
    </script>
</body>
</html>
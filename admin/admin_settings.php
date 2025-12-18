<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 0 to avoid displaying errors to users
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log'); // Log errors to a file in the same directory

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
    error_log("Database connection failed: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "Invalid request. Please try again.";
    } else {
        if (isset($_POST['update_username'])) {
            // Update username
            $new_username = trim($_POST['new_username']);
            
            if (empty($new_username)) {
                $error_message = "Username cannot be empty.";
            } elseif (strlen($new_username) < 3) {
                $error_message = "Username must be at least 3 characters long.";
            } else {
                try {
                    // Check if username already exists
                    $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ?");
                    $stmt->execute([$new_username, $_SESSION['admin_id']]);
                    
                    if ($stmt->fetch()) {
                        $error_message = "Username already exists.";
                    } else {
                        // Update username
                        $stmt = $pdo->prepare("UPDATE admin_users SET username = ? WHERE id = ?");
                        $stmt->execute([$new_username, $_SESSION['admin_id']]);
                        $_SESSION['admin_username'] = $new_username;
                        $success_message = "Username updated successfully.";
                        
                        // Send email notification
                        $to = "gandivdhanus@gmail.com";
                        $subject = "Admin Username Changed";
                        $message = "The admin username has been changed.\n\nNew Username: $new_username\nDate: " . date('d-m-Y H:i:s') . " (IST)";
                        $headers = "From: no-reply@yourdomain.com\r\n";
                        if (!mail($to, $subject, $message, $headers)) {
                            error_log("Failed to send username change email to $to");
                        }
                    }
                } catch (PDOException $e) {
                    error_log("Error updating username: " . $e->getMessage());
                    $error_message = "Error updating username. Please try again.";
                }
            }
        } elseif (isset($_POST['update_password'])) {
            // Update password
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error_message = "All password fields are required.";
            } elseif ($new_password !== $confirm_password) {
                $error_message = "New passwords do not match.";
            } elseif (strlen($new_password) < 6) {
                $error_message = "New password must be at least 6 characters long.";
            } else {
                try {
                    // Verify current password
                    $stmt = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
                    $stmt->execute([$_SESSION['admin_id']]);
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$admin || !password_verify($current_password, $admin['password_hash'])) {
                        $error_message = "Current password is incorrect.";
                    } else {
                        // Update password
                        $new_password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
                        $stmt->execute([$new_password_hash, $_SESSION['admin_id']]);
                        $success_message = "Password updated successfully.";
                        
                        // Send email notification
                        $to = "gandivdhanus@gmail.com";
                        $subject = "Admin Password Changed";
                        $message = "The admin password has been changed.\n\nNew Password: $new_password\nDate: " . date('d-m-Y H:i:s') . " (IST)";
                        $headers = "From: no-reply@yourdomain.com\r\n";
                        if (!mail($to, $subject, $message, $headers)) {
                            error_log("Failed to send password change email to $to");
                        }
                    }
                } catch (PDOException $e) {
                    error_log("Error updating password: " . $e->getMessage());
                    $error_message = "Error updating password. Please try again.";
                }
            }
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get current admin info
try {
    $stmt = $pdo->prepare("SELECT username FROM admin_users WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $current_admin = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching admin info: " . $e->getMessage());
    $current_admin = ['username' => 'Unknown'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings - Hindu Mandir Puja</title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            border: 1px solid #ffe4cc;
            box-shadow: 0 10px 20px rgba(255, 147, 71, 0.05);
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group input:focus {
            outline: none;
            border-color: #ff6f61;
            box-shadow: 0 0 0 3px rgba(255, 111, 97, 0.1);
        }
        .btn-primary {
            background: linear-gradient(to right, #ff9347, #ff6f61);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 111, 97, 0.3);
        }
        .btn-secondary {
            background: linear-gradient(to right, #6b7280, #9ca3af);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(107, 114, 128, 0.3);
        }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="flex justify-between items-center mb-10">
            <h1 class="text-3xl font-bold bg-gradient-to-r from-[#ff9347] to-[#ff6f61] bg-clip-text text-transparent">Admin Settings</h1>
            <a href="index.php" class="btn-secondary">
                <i data-feather="arrow-left" class="w-4 h-4 inline mr-2"></i>Back to Dashboard
            </a>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success_message) { ?>
            <div class="alert alert-success">
                <i data-feather="check-circle" class="w-5 h-5 inline mr-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php } ?>

        <?php if ($error_message) { ?>
            <div class="alert alert-error">
                <i data-feather="alert-circle" class="w-5 h-5 inline mr-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php } ?>

        <!-- Current Admin Info -->
        <div class="card">
            <h2 class="text-xl font-semibold text-[#ff6f61] mb-4">Current Admin Information</h2>
            <div class="bg-gray-50 p-4 rounded-lg">
                <p><strong>Username:</strong> <?php echo htmlspecialchars($current_admin['username']); ?></p>
                <p><strong>Last Login:</strong> <?php echo date('d-m-Y H:i:s'); ?> (IST)</p>
            </div>
        </div>

        <!-- Update Username -->
        <div class="card">
            <h2 class="text-xl font-semibold text-[#ff6f61] mb-4">Update Username</h2>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label for="new_username">New Username</label>
                    <input type="text" id="new_username" name="new_username" value="<?php echo htmlspecialchars($current_admin['username']); ?>" required minlength="3" maxlength="50">
                    <small class="text-gray-600">Username must be at least 3 characters long.</small>
                </div>
                <button type="submit" name="update_username" class="btn-primary">
                    <i data-feather="user" class="w-4 h-4 inline mr-2"></i>Update Username
                </button>
            </form>
        </div>

        <!-- Update Password -->
        <div class="card">
            <h2 class="text-xl font-semibold text-[#ff6f61] mb-4">Change Password</h2>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                    <small class="text-gray-600">Password must be at least 6 characters long.</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                </div>
                <button type="submit" name="update_password" class="btn-primary">
                    <i data-feather="lock" class="w-4 h-4 inline mr-2"></i>Change Password
                </button>
            </form>
        </div>

        <!-- Security Information -->
        <div class="card">
            <h2 class="text-xl font-semibold text-[#ff6f61] mb-4">Security Information</h2>
            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="font-semibold text-blue-800 mb-2">Security Features:</h3>
                <ul class="text-blue-700 space-y-1">
                    <li>• Passwords are encrypted using bcrypt hashing</li>
                    <li>• CSRF protection is enabled for all forms</li>
                    <li>• Session security with regeneration on login</li>
                    <li>• SQL injection protection with prepared statements</li>
                    <li>• All dates are displayed in Indian Standard Time (IST)</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
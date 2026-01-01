<?php
/**
 * ============================================================================
 * SECURITY WARNING: TEMPORARY ADMIN SEEDING SCRIPT
 * ============================================================================
 * 
 * ⚠️  THIS FILE MUST BE DELETED AFTER FIRST USE ⚠️
 * 
 * This script creates an initial admin user for setup purposes only.
 * 
 * SECURITY REQUIREMENTS:
 * - Delete this file immediately after running it successfully
 * - Do NOT commit this file to version control
 * - Do NOT expose this script in navigation or menus
 * - Change the default password after first login
 * 
 * ============================================================================
 */

require_once '../includes/config.php';

// Admin credentials to create
$adminEmail = 'admin@tmr.com';
$adminPassword = 'admin123';
$adminName = 'Administrator';

$message = '';
$error = '';

try {
    // Check if admin already exists
    $checkStmt = $pdo->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
    $checkStmt->execute([$adminEmail]);
    $existingAdmin = $checkStmt->fetch();
    
    if ($existingAdmin) {
        $error = "Admin user with email '{$adminEmail}' already exists. No action taken.";
    } else {
        // Hash the password using PHP's secure password hashing
        $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
        
        // Insert the admin user
        $insertStmt = $pdo->prepare("
            INSERT INTO admins (name, email, password_hash) 
            VALUES (?, ?, ?)
        ");
        
        $insertStmt->execute([$adminName, $adminEmail, $passwordHash]);
        
        if ($insertStmt->rowCount() > 0) {
            $message = "Admin created successfully. Delete this file.";
        } else {
            $error = "Failed to create admin user.";
        }
    }
} catch (PDOException $e) {
    error_log("Admin creation error: " . $e->getMessage());
    $error = "Database error occurred. Please check your database connection.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin - TMR Admin Setup</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        h1 {
            color: #333;
            margin-top: 0;
            font-size: 28px;
        }
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .warning-box {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .warning-box h2 {
            color: #856404;
            margin-top: 0;
            font-size: 20px;
        }
        .warning-box p {
            color: #856404;
            margin: 10px 0;
            line-height: 1.6;
        }
        .credentials {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        .credentials h3 {
            margin-top: 0;
            color: #333;
            font-size: 18px;
        }
        .credentials p {
            margin: 8px 0;
            color: #555;
            font-family: 'Courier New', monospace;
        }
        .delete-note {
            background-color: #dc3545;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin Setup Script</h1>
        
        <div class="warning-box">
            <h2>⚠️ Security Warning</h2>
            <p><strong>This is a temporary setup script.</strong></p>
            <p>You must delete this file (<code>create-admin.php</code>) immediately after use.</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($message); ?>
            </div>
            
            <div class="credentials">
                <h3>Admin Credentials Created:</h3>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($adminEmail); ?></p>
                <p><strong>Password:</strong> <?php echo htmlspecialchars($adminPassword); ?></p>
            </div>
            
            <div class="delete-note">
                🗑️ DELETE THIS FILE NOW: admin/create-admin.php
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>


<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// This is a database troubleshooting script - REMOVE after use

// Include database connection
require_once 'includes/db_connection.php';

echo "<h1>Database Fix Utility</h1>";

// Check if we need to fix the database
if (isset($_POST['fix_database'])) {
    // Check if the column exists
    $column_check = $conn->query("SHOW COLUMNS FROM users LIKE 'type'");
    $type_exists = $column_check->num_rows > 0;
    
    $column_check = $conn->query("SHOW COLUMNS FROM users LIKE 'user_type'");
    $user_type_exists = $column_check->num_rows > 0;
    
    if ($type_exists && !$user_type_exists) {
        // Rename column from 'type' to 'user_type'
        $conn->query("ALTER TABLE users CHANGE `type` `user_type` VARCHAR(10) NOT NULL DEFAULT 'user'");
        echo "<p>Column renamed from 'type' to 'user_type'.</p>";
    } elseif (!$type_exists && !$user_type_exists) {
        // Add user_type column
        $conn->query("ALTER TABLE users ADD `user_type` VARCHAR(10) NOT NULL DEFAULT 'user'");
        echo "<p>Added new 'user_type' column.</p>";
    } else {
        echo "<p>No changes needed for columns.</p>";
    }
    
    // Create admin user
    $admin_email = "admin@example.com";
    $admin_password = "admin123";
    $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
    
    // First check if the admin user exists
    $admin_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $admin_check->bind_param("s", $admin_email);
    $admin_check->execute();
    $admin_result = $admin_check->get_result();
    
    if ($admin_result->num_rows > 0) {
        // Admin exists, update to be admin
        $admin_row = $admin_result->fetch_assoc();
        $admin_id = $admin_row['id'];
        
        if ($user_type_exists) {
            $update_admin = $conn->prepare("UPDATE users SET user_type = 'admin' WHERE id = ?");
            $update_admin->bind_param("i", $admin_id);
            $update_admin->execute();
        } elseif ($type_exists) {
            $update_admin = $conn->prepare("UPDATE users SET type = 'admin' WHERE id = ?");
            $update_admin->bind_param("i", $admin_id);
            $update_admin->execute();
        }
        
        echo "<p>Updated existing user to admin: {$admin_email}</p>";
    } else {
        // Create new admin user
        if ($user_type_exists) {
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, user_type, dob, mobile_number, area, city, state, country, pin_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        } else {
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, type, dob, mobile_number, area, city, state, country, pin_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        }
        
        $first_name = "Admin";
        $last_name = "User";
        $user_type = "admin";
        $dob = "1990-01-01";
        $mobile_number = "1234567890";
        $area = "Admin Area";
        $city = "Admin City";
        $state = "Admin State";
        $country = "Country";
        $pin_code = "123456";
        $created_at = date('Y-m-d H:i:s');
        
        $stmt->bind_param("sssssssssssss", $first_name, $last_name, $admin_email, $hashed_password, $user_type, $dob, $mobile_number, $area, $city, $state, $country, $pin_code, $created_at);
        
        if ($stmt->execute()) {
            echo "<p>Created new admin user: {$admin_email}</p>";
        } else {
            echo "<p>Error creating admin user: " . $stmt->error . "</p>";
        }
    }
    
    echo "<h2>Fix Applied!</h2>";
    echo "<p>Use these credentials to log in:</p>";
    echo "<p>Email: {$admin_email}</p>";
    echo "<p>Password: {$admin_password}</p>";
    
} else {
    // Show database info
    echo "<h2>Current Database Structure</h2>";
    
    // Check users table structure
    $result = $conn->query("SHOW COLUMNS FROM users");
    if ($result) {
        echo "<h3>Users Table Columns</h3>";
        echo "<ul>";
        while($row = $result->fetch_assoc()) {
            echo "<li>" . $row['Field'] . " (" . $row['Type'] . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>Error retrieving table structure.</p>";
    }
    
    // Check for type field
    $column_check = $conn->query("SHOW COLUMNS FROM users LIKE 'type'");
    $type_exists = $column_check->num_rows > 0;
    
    $column_check = $conn->query("SHOW COLUMNS FROM users LIKE 'user_type'");
    $user_type_exists = $column_check->num_rows > 0;
    
    echo "<h3>Field Check</h3>";
    echo "<p>'type' column exists: " . ($type_exists ? "Yes" : "No") . "</p>";
    echo "<p>'user_type' column exists: " . ($user_type_exists ? "Yes" : "No") . "</p>";
    
    // Show admin users
    if ($type_exists) {
        $admin_query = "SELECT id, first_name, last_name, email FROM users WHERE type = 'admin'";
    } elseif ($user_type_exists) {
        $admin_query = "SELECT id, first_name, last_name, email FROM users WHERE user_type = 'admin'";
    }
    
    if (isset($admin_query)) {
        $admin_result = $conn->query($admin_query);
        
        echo "<h3>Admin Users</h3>";
        
        if ($admin_result && $admin_result->num_rows > 0) {
            echo "<ul>";
            while($admin = $admin_result->fetch_assoc()) {
                echo "<li>" . $admin['first_name'] . " " . $admin['last_name'] . " (" . $admin['email'] . ")</li>";
            }
            echo "</ul>";
        } else {
            echo "<p>No admin users found.</p>";
        }
    }
    
    // Show form to fix the database
    echo "<form method='post' action=''>";
    echo "<p>Click the button below to fix the database and create an admin user:</p>";
    echo "<input type='submit' name='fix_database' value='Fix Database'>";
    echo "</form>";
}

$conn->close();
?>
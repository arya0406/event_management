<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'includes/db_connection.php';

// Set content type to HTML
header('Content-Type: text/html');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Admin Account Manager</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; line-height: 1.6; }
        .container { max-width: 800px; margin: 0 auto; background: #f5f5f5; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-top: 0; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background-color: #dff0d8; border: 1px solid #d6e9c6; color: #3c763d; }
        .alert-danger { background-color: #f2dede; border: 1px solid #ebccd1; color: #a94442; }
        .alert-info { background-color: #d9edf7; border: 1px solid #bce8f1; color: #31708f; }
        pre { background: #333; color: #fff; padding: 15px; border-radius: 4px; overflow-x: auto; }
        .btn { display: inline-block; padding: 8px 16px; margin: 5px 0; background: #337ab7; color: white; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; }
        .btn:hover { background: #286090; }
    </style>
</head>
<body>
    <div class='container'>";

echo "<h1>Admin Account Manager</h1>";

// Function to create a new admin account
function createAdminAccount($conn) {
    // Admin details
    $email = "admin@example.com";
    $password = "admin123"; // Plain text password for login
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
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

    // Create new admin user
    $sql = "INSERT INTO users (first_name, last_name, email, password, user_type, dob, mobile_number, area, city, state, country, pin_code, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssssssss", $first_name, $last_name, $email, $hashed_password, $user_type, $dob, $mobile_number, $area, $city, $state, $country, $pin_code, $created_at);
    
    if ($stmt->execute()) {
        echo "<div class='alert alert-success'>
                <h3>New admin account created successfully!</h3>
                <p><strong>Email:</strong> {$email}</p>
                <p><strong>Password:</strong> {$password}</p>
              </div>";
    } else {
        echo "<div class='alert alert-danger'>
                <h3>Error creating admin account</h3>
                <p>Error: " . $stmt->error . "</p>
              </div>";
    }
    
    $stmt->close();
}

// Check if the database is accessible
try {
    // Check if users table exists
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    $tableExists = $result->num_rows > 0;
    
    if (!$tableExists) {
        echo "<div class='alert alert-danger'>
                <h3>Database Error</h3>
                <p>The 'users' table does not exist in the database.</p>
                <p>Please make sure your database is properly set up by running the database setup script:</p>
                <p><a href='includes/setup_database.php' class='btn'>Run Database Setup</a></p>
              </div>";
    } else {
        // Check if we are creating a new admin
        if (isset($_POST['create_admin'])) {
            createAdminAccount($conn);
        }
        
        // Check if admin account exists
        $check_admin_sql = "SELECT * FROM users WHERE user_type = 'admin'";
        $admin_result = $conn->query($check_admin_sql);
        
        if ($admin_result->num_rows > 0) {
            echo "<div class='alert alert-info'><h3>Found " . $admin_result->num_rows . " admin accounts:</h3><ul>";
            
            while ($admin = $admin_result->fetch_assoc()) {
                echo "<li>
                        <strong>Name:</strong> " . htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']) . "<br>
                        <strong>Email:</strong> " . htmlspecialchars($admin['email']) . "<br>
                      </li>";
            }
            
            echo "</ul></div>";
            
            echo "<p>To login as an admin, use one of the emails listed above.</p>";
            echo "<p>If you don't know the password for these accounts, you can create a new admin account:</p>";
            echo "<form method='post'>
                    <button type='submit' name='create_admin' class='btn'>Create New Admin Account</button>
                  </form>";
            
        } else {
            echo "<div class='alert alert-warning'>
                    <h3>No admin accounts found!</h3>
                    <p>You need to create an admin account to access the admin panel.</p>
                  </div>";
            
            echo "<form method='post'>
                    <button type='submit' name='create_admin' class='btn'>Create Admin Account</button>
                  </form>";
        }
        
        // Database structure check
        echo "<h3>Database Column Check</h3>";
        $columns_result = $conn->query("SHOW COLUMNS FROM users");
        $columns = [];
        echo "<pre>";
        while ($column = $columns_result->fetch_assoc()) {
            $columns[] = $column['Field'];
            echo $column['Field'] . "\n";
        }
        echo "</pre>";
        
        // Check if user_type column exists
        if (!in_array('user_type', $columns)) {
            echo "<div class='alert alert-danger'>
                    <h3>Database Schema Issue</h3>
                    <p>The 'user_type' column is missing from the users table. This is needed for admin authentication.</p>
                    <p>You need to run the database setup or add this column manually.</p>
                  </div>";
        }
    }
    
    // Login form
    echo "<h3>Admin Login</h3>
          <p>You can try logging in using the form below:</p>
          <form action='login.php' method='post'>
            <div style='margin-bottom: 10px;'>
                <label for='email' style='display: block;'>Email:</label>
                <input type='email' id='email' name='email' style='padding: 8px; width: 300px;'>
            </div>
            <div style='margin-bottom: 10px;'>
                <label for='password' style='display: block;'>Password:</label>
                <input type='password' id='password' name='password' style='padding: 8px; width: 300px;'>
            </div>
            <button type='submit' class='btn'>Login</button>
          </form>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>
            <h3>Database Connection Error</h3>
            <p>" . $e->getMessage() . "</p>
          </div>";
}

echo "<p><a href='index.php' class='btn'>Back to Home</a></p>";

echo "</div>
</body>
</html>";

$conn->close();
?>
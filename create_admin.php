<?php
// Include database connection
require_once 'includes/db_connection.php';

// Admin details
$email = "admin@example.com";
$password = "admin123"; // This is the plain text password you'll use to login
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

// Check if admin already exists
$check_sql = "SELECT * FROM users WHERE email = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("s", $email);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    echo "<h3>Admin account already exists!</h3>";
    echo "<p>Email: {$email}</p>";
    echo "<p>Password: {$password}</p>";
    echo "<p><a href='login.php'>Go to login page</a></p>";
} else {
    // Create new admin user
    $sql = "INSERT INTO users (first_name, last_name, email, password, user_type, dob, mobile_number, area, city, state, country, pin_code, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssssssss", $first_name, $last_name, $email, $hashed_password, $user_type, $dob, $mobile_number, $area, $city, $state, $country, $pin_code, $created_at);
    
    if ($stmt->execute()) {
        echo "<h3>Admin account created successfully!</h3>";
        echo "<p>Email: {$email}</p>";
        echo "<p>Password: {$password}</p>";
        echo "<p><a href='login.php'>Go to login page</a></p>";
    } else {
        echo "<h3>Error creating admin account: " . $stmt->error . "</h3>";
    }
    
    $stmt->close();
}

$check_stmt->close();
$conn->close();
?>
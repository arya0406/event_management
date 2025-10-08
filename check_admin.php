<?php
// Include database connection
require_once 'includes/db_connection.php';

// Check admin user
$sql = "SELECT id, first_name, last_name, email, password, user_type FROM users WHERE email='admin@example.com'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "<pre>";
    print_r($user);
    echo "</pre>";
    
    echo "<p>Testing password verification with 'admin123':</p>";
    $verified = password_verify('admin123', $user['password']);
    echo "Password verification result: " . ($verified ? "Success" : "Failed") . "<br>";
    
    if (!$verified) {
        echo "<p>Updating admin password to 'admin123':</p>";
        $new_password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET password = '$new_password_hash' WHERE id = " . $user['id'];
        
        if ($conn->query($update_sql) === TRUE) {
            echo "Password updated successfully!<br>";
        } else {
            echo "Error updating password: " . $conn->error . "<br>";
        }
    }
} else {
    echo "<p>Admin user not found. Creating new admin user:</p>";
    
    $first_name = 'Admin';
    $last_name = 'User';
    $email = 'admin@example.com';
    $mobile_number = '1234567890';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $dob = '1990-01-01';
    $area = 'Admin Area';
    $city = 'Admin City';
    $state = 'Admin State';
    $country = 'Admin Country';
    $pin_code = '123456';
    $user_type = 'admin';
    
    $sql = "INSERT INTO users (first_name, last_name, email, mobile_number, password, dob, area, city, state, country, pin_code, user_type) 
           VALUES ('$first_name', '$last_name', '$email', '$mobile_number', '$password', '$dob', '$area', '$city', '$state', '$country', '$pin_code', '$user_type')";
    
    if ($conn->query($sql) === TRUE) {
        echo "Admin user created successfully!<br>";
    } else {
        echo "Error creating admin user: " . $conn->error . "<br>";
    }
}

echo "<p><a href='login.php'>Return to login page</a></p>";

// Close connection
$conn->close();
?>
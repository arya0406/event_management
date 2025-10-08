<?php
require_once 'db_connection.php';

// SQL to create the database
$sql_create_db = "CREATE DATABASE IF NOT EXISTS event_management";
if ($conn->query($sql_create_db) === TRUE) {
    echo "Database created successfully or already exists<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("event_management");

// SQL to create Users table
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mobile_number VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dob DATE NOT NULL,
    area VARCHAR(100) NOT NULL,
    city VARCHAR(50) NOT NULL,
    state VARCHAR(50) NOT NULL,
    country VARCHAR(50) NOT NULL,
    pin_code VARCHAR(20) NOT NULL,
    user_type ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// SQL to create Events table
$sql_events = "CREATE TABLE IF NOT EXISTS events (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL
)";

// SQL to create Packages table
$sql_packages = "CREATE TABLE IF NOT EXISTS packages (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    event_id INT(11) NOT NULL,
    package_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (event_id) REFERENCES events(id)
)";

// SQL to create Services table
$sql_services = "CREATE TABLE IF NOT EXISTS services (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    package_id INT(11) NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    description TEXT,
    FOREIGN KEY (package_id) REFERENCES packages(id)
)";

// SQL to create Bookings table
$sql_bookings = "CREATE TABLE IF NOT EXISTS bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    event_id INT(11) NOT NULL,
    package_id INT(11) NOT NULL,
    booking_date DATE NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (event_id) REFERENCES events(id),
    FOREIGN KEY (package_id) REFERENCES packages(id)
)";

// Execute the queries
if ($conn->query($sql_users) === TRUE) {
    echo "Users table created successfully<br>";
} else {
    echo "Error creating Users table: " . $conn->error . "<br>";
}

if ($conn->query($sql_events) === TRUE) {
    echo "Events table created successfully<br>";
} else {
    echo "Error creating Events table: " . $conn->error . "<br>";
}

if ($conn->query($sql_packages) === TRUE) {
    echo "Packages table created successfully<br>";
} else {
    echo "Error creating Packages table: " . $conn->error . "<br>";
}

if ($conn->query($sql_services) === TRUE) {
    echo "Services table created successfully<br>";
} else {
    echo "Error creating Services table: " . $conn->error . "<br>";
}

if ($conn->query($sql_bookings) === TRUE) {
    echo "Bookings table created successfully<br>";
} else {
    echo "Error creating Bookings table: " . $conn->error . "<br>";
}

// Insert default event types
$events = [
    ["Wedding", "Make your special day memorable with our premium wedding services.", "wedding.jpg"],
    ["Birthday Party", "Celebrate your birthday with our exciting party arrangements.", "birthday.jpg"],
    ["Corporate Event", "Professional event management for all your business needs.", "corporate.jpg"],
    ["Baby Shower", "Beautiful arrangements for welcoming your little one.", "babyshower.jpg"],
    ["Engagement", "Elegant engagement ceremonies with our expert planners.", "engagement.jpg"],
    ["Anniversary", "Celebrate years of togetherness with our special arrangements.", "anniversary.jpg"]
];

// Prepare and execute insertion
$stmt = $conn->prepare("INSERT INTO events (event_name, description, image) VALUES (?, ?, ?)");

if ($stmt) {
    $stmt->bind_param("sss", $event_name, $description, $image);
    
    foreach ($events as $event) {
        $event_name = $event[0];
        $description = $event[1];
        $image = $event[2];
        
        $stmt->execute();
        echo "Added event: " . $event_name . "<br>";
    }
    
    $stmt->close();
} else {
    echo "Error preparing statement: " . $conn->error . "<br>";
}

// Insert default admin user
$admin_first_name = "Admin";
$admin_last_name = "User";
$admin_email = "admin@example.com";
$admin_mobile = "1234567890";
$admin_password = password_hash("admin123", PASSWORD_DEFAULT); // Hashed password
$admin_dob = "1990-01-01";
$admin_area = "Admin Area";
$admin_city = "Admin City";
$admin_state = "Admin State";
$admin_country = "Admin Country";
$admin_pincode = "123456";
$admin_type = "admin";

$sql_admin = "INSERT INTO users (first_name, last_name, email, mobile_number, password, dob, area, city, state, country, pin_code, user_type) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt_admin = $conn->prepare($sql_admin);

if ($stmt_admin) {
    $stmt_admin->bind_param("ssssssssssss", $admin_first_name, $admin_last_name, $admin_email, $admin_mobile, $admin_password, 
                           $admin_dob, $admin_area, $admin_city, $admin_state, $admin_country, $admin_pincode, $admin_type);
    
    $stmt_admin->execute();
    echo "Admin user created successfully<br>";
    $stmt_admin->close();
} else {
    echo "Error creating admin user: " . $conn->error . "<br>";
}

$conn->close();
echo "Database setup completed!";
?>
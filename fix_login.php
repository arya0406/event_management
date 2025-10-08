<?php
// This is a temporary login fix file
// Run this file to create a clean login.php file that works with 'type' field in the database

// Create a fixed login.php file
$login_content = <<<'EOD'
<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Page title
$page_title = "Login";
$active_page = "login";

// Redirect if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once 'includes/db_connection.php';

// Initialize variables
$login_id = $password = '';
$errors = [];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate login ID (email or mobile)
    if (empty($_POST['login_id'])) {
        $errors['login_id'] = "Email or Mobile Number is required";
    } else {
        $login_id = trim($_POST['login_id']);
    }
    
    // Validate password
    if (empty($_POST['password'])) {
        $errors['password'] = "Password is required";
    } else {
        $password = trim($_POST['password']);
    }
    
    // If no errors, verify user credentials
    if (empty($errors)) {
        // Check if login ID is email or mobile number
        $is_email = filter_var($login_id, FILTER_VALIDATE_EMAIL);
        
        if ($is_email) {
            // Login with email
            $sql = "SELECT id, first_name, last_name, email, password, type FROM users WHERE email = ?";
        } else {
            // Login with mobile number
            $sql = "SELECT id, first_name, last_name, email, password, type FROM users WHERE mobile_number = ?";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Password is correct, create session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['user_type'] = $user['type']; // Use the correct column name from database
                
                // Set welcome message
                $_SESSION['welcome_message'] = true;
                
                // Redirect based on user type
                if ($user['type'] == 'admin') {
                    header("Location: admin/index.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $errors['login'] = "Invalid email/mobile number or password";
            }
        } else {
            $errors['login'] = "Invalid email/mobile number or password";
        }
        
        $stmt->close();
    }
}

$conn->close();

// Include header
include 'includes/header.php';
?>

<!-- Login Form Section -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">Login to Your Account</h4>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($errors['login'])): ?>
                        <div class="alert alert-danger">
                            <?php echo $errors['login']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="mb-3">
                            <label for="login_id" class="form-label">Email or Mobile Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control <?php echo isset($errors['login_id']) ? 'is-invalid' : ''; ?>" id="login_id" name="login_id" value="<?php echo htmlspecialchars($login_id); ?>" placeholder="Enter your email or mobile number">
                            </div>
                            <?php if (isset($errors['login_id'])): ?>
                                <div class="invalid-feedback d-block">
                                    <?php echo $errors['login_id']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password" placeholder="Enter your password">
                            </div>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback d-block">
                                    <?php echo $errors['password']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center">
                    <p class="mb-0">Don't have an account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
EOD;

file_put_contents('login.php', $login_content);

// Now also fix the admin files
$admin_files = [
    'admin/index.php',
    'admin/bookings.php',
    'admin/booking_details.php',
    'admin/events.php',
    'admin/add_event.php',
    'admin/edit_event.php',
    'admin/packages.php',
    'admin/add_package.php',
    'admin/edit_package.php',
    'admin/services.php',
    'admin/users.php',
    'admin/user_details.php',
    'admin/profile.php',
    'admin/reports.php'
];

foreach ($admin_files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Replace the admin check code
        $old_check = "// Check if user is logged in and is admin
if (!isset(\$_SESSION['user_id']) || !isset(\$_SESSION['user_type']) || \$_SESSION['user_type'] != 'admin') {";
        
        $new_check = "// Check if user is logged in and is admin
if (!isset(\$_SESSION['user_id']) || !isset(\$_SESSION['user_type']) || \$_SESSION['user_type'] != 'admin') {";
        
        // No need to change this part as we changed the login.php to set user_type = type
        
        // Also fix the update queries in users.php if they exist
        if ($file == 'admin/users.php') {
            // Fix SQL query for user_type
            $content = str_replace(
                "\$sql_update = \"UPDATE users SET user_type = ? WHERE id = ?\"",
                "\$sql_update = \"UPDATE users SET type = ? WHERE id = ?\"",
                $content
            );
            
            // Fix filter WHERE clauses
            $content = str_replace(
                "\"WHERE user_type = 'admin'\"",
                "\"WHERE type = 'admin'\"",
                $content
            );
            
            $content = str_replace(
                "\"WHERE user_type = 'user'\"",
                "\"WHERE type = 'user'\"",
                $content
            );
            
            // Fix delete query
            $content = str_replace(
                "\$sql_delete = \"DELETE FROM users WHERE id = ? AND user_type = 'user'\"",
                "\$sql_delete = \"DELETE FROM users WHERE id = ? AND type = 'user'\"",
                $content
            );
            
            // Fix the type dropdown in the table
            $content = str_replace(
                "<option value=\"user\" <?php echo \$user['user_type'] == 'user' ? 'selected' : ''; ?>>Customer</option>",
                "<option value=\"user\" <?php echo \$user['type'] == 'user' ? 'selected' : ''; ?>>Customer</option>",
                $content
            );
            
            $content = str_replace(
                "<option value=\"admin\" <?php echo \$user['user_type'] == 'admin' ? 'selected' : ''; ?>>Admin</option>",
                "<option value=\"admin\" <?php echo \$user['type'] == 'admin' ? 'selected' : ''; ?>>Admin</option>",
                $content
            );
        }
        
        file_put_contents($file, $content);
    }
}

// Create an admin user directly in the database
require_once 'includes/db_connection.php';

// Check if the users table has the type column
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'type'");
$column_exists = $result->num_rows > 0;

if ($column_exists) {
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
        // Admin exists, update to be admin
        $admin_row = $result->fetch_assoc();
        $admin_id = $admin_row['id'];
        
        $update_sql = "UPDATE users SET type = 'admin' WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $admin_id);
        $update_stmt->execute();
        
        echo "<h3>Updated existing user to admin: {$email}</h3>";
        echo "<p>Password: {$password}</p>";
    } else {
        // Create new admin user
        $sql = "INSERT INTO users (first_name, last_name, email, password, type, dob, mobile_number, area, city, state, country, pin_code, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssss", $first_name, $last_name, $email, $hashed_password, $user_type, $dob, $mobile_number, $area, $city, $state, $country, $pin_code, $created_at);
        
        if ($stmt->execute()) {
            echo "<h3>Admin account created successfully!</h3>";
            echo "<p>Email: {$email}</p>";
            echo "<p>Password: {$password}</p>";
        } else {
            echo "<h3>Error creating admin account: " . $stmt->error . "</h3>";
        }
        
        $stmt->close();
    }

    $check_stmt->close();
} else {
    echo "<h3>Error: The 'type' column does not exist in the users table.</h3>";
    echo "<p>Please check your database structure and run the database setup script.</p>";
}

$conn->close();

echo "<p>Login fix applied! The login.php file has been fixed, and admin files have been updated to use the correct column name.</p>";
echo "<p>You can now <a href='login.php'>login</a> with the admin credentials shown above.</p>";
?>
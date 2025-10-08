<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once 'includes/db_connection.php';

// Initialize variables
$fixes = [];
$errors = [];
$fixed = false;
$page_title = "Fix Database and Code Issues";

// Function to check if a column exists in a table
function columnExists($conn, $table, $column) {
    $sql = "SHOW COLUMNS FROM $table LIKE '$column'";
    $result = $conn->query($sql);
    return $result->num_rows > 0;
}

// Function to check if a directory exists and is writable
function checkDirectory($path) {
    if (!file_exists($path)) {
        return ["exists" => false, "writable" => false];
    }
    return ["exists" => true, "writable" => is_writable($path)];
}

echo "<!DOCTYPE html>
<html>
<head>
    <title>Event Management System - Fix Script</title>
    <style>
        body { 
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        h1 { 
            color: #333;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .success { 
            color: green;
            background: #e8f5e9;
            padding: 10px;
            border-left: 5px solid green;
            margin: 10px 0;
        }
        .error { 
            color: #721c24;
            background: #f8d7da;
            padding: 10px;
            border-left: 5px solid #dc3545;
            margin: 10px 0;
        }
        .warning {
            color: #856404;
            background: #fff3cd;
            padding: 10px;
            border-left: 5px solid #ffc107;
            margin: 10px 0;
        }
        .info {
            color: #0c5460;
            background: #d1ecf1;
            padding: 10px;
            border-left: 5px solid #17a2b8;
            margin: 10px 0;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 10px 0;
        }
        pre {
            background: #f0f0f0;
            padding: 10px;
            overflow-x: auto;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>Event Management System Fix Script</h1>";

// Initialize errors and fixes counters
$errors_found = 0;
$fixes_applied = 0;

// Include database connection
require_once 'includes/db_connection.php';

if (!$conn) {
    echo "<div class='error'>Database connection failed! Please check your database settings.</div>";
    exit;
}

echo "<div class='info'>Database connection successful</div>";

// Check if the database tables exist
try {
    $tables = ['users', 'events', 'packages', 'services', 'bookings'];
    $missing_tables = [];

    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows == 0) {
            $missing_tables[] = $table;
        }
    }

    if (count($missing_tables) > 0) {
        echo "<div class='error'>Missing tables: " . implode(', ', $missing_tables) . "</div>";
        echo "<div class='info'>Please run the database setup script to create missing tables.</div>";
        $errors_found += count($missing_tables);
    } else {
        echo "<div class='success'>All required tables exist in the database</div>";
    }

    // Check the user_type column in users table
    $check_type_column = $conn->query("SHOW COLUMNS FROM users LIKE 'type'");
    $check_user_type_column = $conn->query("SHOW COLUMNS FROM users LIKE 'user_type'");
    
    $type_exists = $check_type_column->num_rows > 0;
    $user_type_exists = $check_user_type_column->num_rows > 0;
    
    if ($type_exists && !$user_type_exists) {
        echo "<div class='warning'>Found 'type' column in users table instead of 'user_type'.</div>";
        
        // Rename column from 'type' to 'user_type'
        if (isset($_GET['fix']) && $_GET['fix'] == 'columns') {
            try {
                $conn->query("ALTER TABLE users CHANGE `type` `user_type` VARCHAR(50) NOT NULL DEFAULT 'user'");
                echo "<div class='success'>Renamed column from 'type' to 'user_type'.</div>";
                $fixes_applied++;
            } catch (Exception $e) {
                echo "<div class='error'>Error renaming column: " . $e->getMessage() . "</div>";
                $errors_found++;
            }
        } else {
            echo "<div class='info'>Will rename 'type' column to 'user_type' when fix is applied.</div>";
            $errors_found++;
        }
    } else if (!$type_exists && $user_type_exists) {
        echo "<div class='success'>The correct 'user_type' column exists in the users table.</div>";
    } else if ($type_exists && $user_type_exists) {
        echo "<div class='warning'>Both 'type' and 'user_type' columns exist. This may cause confusion.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'columns') {
            try {
                // Copy values from one column to another to ensure data consistency
                $conn->query("UPDATE users SET user_type = type");
                $conn->query("ALTER TABLE users DROP COLUMN `type`");
                echo "<div class='success'>Removed duplicate 'type' column and preserved data in 'user_type'.</div>";
                $fixes_applied++;
            } catch (Exception $e) {
                echo "<div class='error'>Error fixing duplicate columns: " . $e->getMessage() . "</div>";
                $errors_found++;
            }
        } else {
            echo "<div class='info'>Will consolidate columns when fix is applied.</div>";
            $errors_found++;
        }
    } else {
        echo "<div class='error'>Neither 'type' nor 'user_type' column exists in the users table.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'columns') {
            try {
                $conn->query("ALTER TABLE users ADD COLUMN `user_type` VARCHAR(50) NOT NULL DEFAULT 'user'");
                echo "<div class='success'>Added 'user_type' column to users table.</div>";
                $fixes_applied++;
            } catch (Exception $e) {
                echo "<div class='error'>Error adding column: " . $e->getMessage() . "</div>";
                $errors_found++;
            }
        } else {
            echo "<div class='info'>Will add 'user_type' column when fix is applied.</div>";
            $errors_found++;
        }
    }
    
    // Fix login.php file if corrupted
    $login_file = 'login.php';
    $login_content = @file_get_contents($login_file);
    
    // Check if file is corrupted
    if (!$login_content || strpos($login_content, 'session_start();') === false || strpos($login_content, '{id, first_name, last_name, email}') !== false) {
        echo "<div class='error'>The login.php file appears to be corrupted.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'files') {
            // Create a proper login.php file
            $fixed_login_content = '<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Page title
$page_title = "Login";
$active_page = "login";

// Redirect if user is already logged in
if (isset($_SESSION[\'user_id\'])) {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once \'includes/db_connection.php\';

// Initialize variables
$login_id = $password = \'\';
$errors = [];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate login ID (email or mobile)
    if (empty($_POST[\'login_id\'])) {
        $errors[\'login_id\'] = "Email or Mobile Number is required";
    } else {
        $login_id = trim($_POST[\'login_id\']);
    }
    
    // Validate password
    if (empty($_POST[\'password\'])) {
        $errors[\'password\'] = "Password is required";
    } else {
        $password = trim($_POST[\'password\']);
    }
    
    // If no errors, verify user credentials
    if (empty($errors)) {
        // Check if login ID is email or mobile number
        $is_email = filter_var($login_id, FILTER_VALIDATE_EMAIL);
        
        if ($is_email) {
            // Login with email
            $sql = "SELECT id, first_name, last_name, email, password, user_type FROM users WHERE email = ?";
        } else {
            // Login with mobile number
            $sql = "SELECT id, first_name, last_name, email, password, user_type FROM users WHERE mobile_number = ?";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $login_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user[\'password\'])) {
                // Password is correct, create session
                $_SESSION[\'user_id\'] = $user[\'id\'];
                $_SESSION[\'first_name\'] = $user[\'first_name\'];
                $_SESSION[\'last_name\'] = $user[\'last_name\'];
                $_SESSION[\'email\'] = $user[\'email\'];
                $_SESSION[\'user_type\'] = $user[\'user_type\'];
                
                // Set welcome message
                $_SESSION[\'welcome_message\'] = true;
                
                // Redirect based on user type
                if ($user[\'user_type\'] == \'admin\') {
                    header("Location: admin/index.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $errors[\'login\'] = "Invalid email/mobile number or password";
            }
        } else {
            $errors[\'login\'] = "Invalid email/mobile number or password";
        }
        
        $stmt->close();
    }
}

$conn->close();

// Include header
include \'includes/header.php\';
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
                    <?php if (isset($errors[\'login\'])): ?>
                        <div class="alert alert-danger">
                            <?php echo $errors[\'login\']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="mb-3">
                            <label for="login_id" class="form-label">Email or Mobile Number</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control <?php echo isset($errors[\'login_id\']) ? \'is-invalid\' : \'\'; ?>" id="login_id" name="login_id" value="<?php echo htmlspecialchars($login_id); ?>" placeholder="Enter your email or mobile number">
                            </div>
                            <?php if (isset($errors[\'login_id\'])): ?>
                                <div class="invalid-feedback d-block">
                                    <?php echo $errors[\'login_id\']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control <?php echo isset($errors[\'password\']) ? \'is-invalid\' : \'\'; ?>" id="password" name="password" placeholder="Enter your password">
                            </div>
                            <?php if (isset($errors[\'password\'])): ?>
                                <div class="invalid-feedback d-block">
                                    <?php echo $errors[\'password\']; ?>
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
                    <p class="mb-0">Don\'t have an account? <a href="register.php">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include \'includes/footer.php\'; ?>';

            // First backup the original file if it exists
            if (file_exists($login_file)) {
                rename($login_file, $login_file . '.bak');
            }
            
            // Create the new login file
            file_put_contents($login_file, $fixed_login_content);
            echo "<div class='success'>Fixed login.php file. Original file backed up as login.php.bak.</div>";
            $fixes_applied++;
        } else {
            echo "<div class='info'>Will fix login.php file when fix is applied.</div>";
            $errors_found++;
        }
    } else {
        echo "<div class='success'>The login.php file appears to be working correctly.</div>";
    }
    
    // Check for syntax errors in admin/add_package.php
    $add_package_file = 'admin/add_package.php';
    $add_package_content = @file_get_contents($add_package_file);
    
    if ($add_package_content && strpos($add_package_content, "exit\n};") !== false) {
        echo "<div class='error'>The add_package.php file has a syntax error (missing semicolon after exit).</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'files') {
            // Fix the syntax error
            $fixed_add_package_content = str_replace("exit\n};", "exit;\n}", $add_package_content);
            file_put_contents($add_package_file, $fixed_add_package_content);
            echo "<div class='success'>Fixed syntax error in add_package.php file.</div>";
            $fixes_applied++;
        } else {
            echo "<div class='info'>Will fix add_package.php syntax error when fix is applied.</div>";
            $errors_found++;
        }
    } else {
        echo "<div class='success'>No syntax errors found in add_package.php.</div>";
    }
    
    // Check if admin user exists
    $admin_check = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'admin'");
    $admin_count = 0;
    
    if ($admin_check) {
        $admin_row = $admin_check->fetch_assoc();
        $admin_count = $admin_row['count'];
    }
    
    if ($admin_count == 0) {
        echo "<div class='error'>No admin users found in the database.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'admin') {
            // Create an admin user
            $admin_email = "admin@example.com";
            $admin_password = "admin123";
            $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
            $admin_first_name = "Admin";
            $admin_last_name = "User";
            $admin_type = "admin";
            $admin_dob = "1990-01-01";
            $admin_mobile = "1234567890";
            $admin_area = "Admin Area";
            $admin_city = "Admin City";
            $admin_state = "Admin State";
            $admin_country = "Country";
            $admin_pin = "123456";
            $admin_created_at = date('Y-m-d H:i:s');
            
            // Prepare the column name based on what exists
            $type_column = $user_type_exists ? 'user_type' : 'type';
            
            $sql = "INSERT INTO users (first_name, last_name, email, password, {$type_column}, dob, mobile_number, area, city, state, country, pin_code, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssssssss", $admin_first_name, $admin_last_name, $admin_email, $hashed_password, $admin_type, $admin_dob, $admin_mobile, $admin_area, $admin_city, $admin_state, $admin_country, $admin_pin, $admin_created_at);
            
            if ($stmt->execute()) {
                echo "<div class='success'>Created admin user with email: {$admin_email} and password: {$admin_password}</div>";
                $fixes_applied++;
            } else {
                echo "<div class='error'>Failed to create admin user: " . $stmt->error . "</div>";
                $errors_found++;
            }
            
            $stmt->close();
        } else {
            echo "<div class='info'>Will create an admin user when fix is applied.</div>";
            $errors_found++;
        }
    } else {
        echo "<div class='success'>Found {$admin_count} admin users in the database.</div>";
    }
    
    // Fix file permissions for uploads directory
    $image_dir = "images/";
    if (!file_exists($image_dir)) {
        echo "<div class='error'>Images directory does not exist.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'files') {
            if (mkdir($image_dir, 0755, true)) {
                echo "<div class='success'>Created images directory.</div>";
                $fixes_applied++;
            } else {
                echo "<div class='error'>Failed to create images directory.</div>";
                $errors_found++;
            }
        } else {
            echo "<div class='info'>Will create images directory when fix is applied.</div>";
            $errors_found++;
        }
    } else if (!is_writable($image_dir)) {
        echo "<div class='error'>Images directory is not writable.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'files') {
            if (chmod($image_dir, 0755)) {
                echo "<div class='success'>Fixed permissions for images directory.</div>";
                $fixes_applied++;
            } else {
                echo "<div class='error'>Failed to fix permissions for images directory.</div>";
                $errors_found++;
            }
        } else {
            echo "<div class='info'>Will fix permissions for images directory when fix is applied.</div>";
            $errors_found++;
        }
    } else {
        echo "<div class='success'>Images directory exists and is writable.</div>";
    }

    // Update all admin files to use the correct column name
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
    
    $files_to_fix = [];
    
    foreach ($admin_files as $file) {
        if (file_exists($file)) {
            $content = file_get_contents($file);
            
            // Check if file needs update based on what column exists in database
            if ($user_type_exists && strpos($content, "\$_SESSION['type']") !== false) {
                $files_to_fix[] = $file;
            }
            else if (!$user_type_exists && strpos($content, "\$_SESSION['user_type']") !== false) {
                $files_to_fix[] = $file;
            }
        }
    }
    
    if (count($files_to_fix) > 0) {
        echo "<div class='error'>" . count($files_to_fix) . " admin files need to be updated to use the correct column name.</div>";
        
        if (isset($_GET['fix']) && $_GET['fix'] == 'files') {
            $fixed_count = 0;
            
            foreach ($files_to_fix as $file) {
                $content = file_get_contents($file);
                
                if ($user_type_exists) {
                    // Replace 'type' with 'user_type'
                    $content = str_replace("\$_SESSION['type']", "\$_SESSION['user_type']", $content);
                    $content = str_replace("WHERE type =", "WHERE user_type =", $content);
                    $content = str_replace("SET type =", "SET user_type =", $content);
                } else {
                    // Replace 'user_type' with 'type'
                    $content = str_replace("\$_SESSION['user_type']", "\$_SESSION['type']", $content);
                    $content = str_replace("WHERE user_type =", "WHERE type =", $content);
                    $content = str_replace("SET user_type =", "SET type =", $content);
                }
                
                file_put_contents($file, $content);
                $fixed_count++;
            }
            
            echo "<div class='success'>Fixed {$fixed_count} admin files to use correct column name.</div>";
            $fixes_applied += $fixed_count;
        } else {
            echo "<div class='info'>Will fix admin files to use correct column name when fix is applied.</div>";
            $errors_found += count($files_to_fix);
        }
    } else {
        echo "<div class='success'>All admin files are using the correct column names.</div>";
    }
    
    // Summary
    echo "<h2>Summary</h2>";
    echo "<div class='info'>{$errors_found} issues found, {$fixes_applied} fixes applied.</div>";
    
    if ($errors_found > $fixes_applied) {
        echo "<div class='warning'>There are still " . ($errors_found - $fixes_applied) . " issues to fix.</div>";
        
        if (isset($_GET['fix'])) {
            echo "<a href='fix.php?fix=all' class='btn'>Fix All Remaining Issues</a>";
        } else {
            echo "<a href='fix.php?fix=columns' class='btn'>Fix Database Columns</a> ";
            echo "<a href='fix.php?fix=files' class='btn'>Fix Files</a> ";
            echo "<a href='fix.php?fix=admin' class='btn'>Create Admin User</a> ";
            echo "<a href='fix.php?fix=all' class='btn'>Fix All Issues</a>";
        }
    } else if ($errors_found == 0) {
        echo "<div class='success'>No issues found! Your system is working correctly.</div>";
    } else {
        echo "<div class='success'>All issues have been fixed! Your system should now be working correctly.</div>";
    }
    
    // If fix=all was specified, automatically apply all fixes
    if (isset($_GET['fix']) && $_GET['fix'] == 'all') {
        echo "<div class='info'>Applying all fixes...</div>";
        echo "<script>window.location.href = 'fix.php?fix=columns';</script>";
    }
    // After fixing columns, fix files
    else if (isset($_GET['fix']) && $_GET['fix'] == 'columns') {
        echo "<script>window.setTimeout(function() { window.location.href = 'fix.php?fix=files'; }, 2000);</script>";
    }
    // After fixing files, create admin user
    else if (isset($_GET['fix']) && $_GET['fix'] == 'files') {
        echo "<script>window.setTimeout(function() { window.location.href = 'fix.php?fix=admin'; }, 2000);</script>";
    }
    // After creating admin, show success
    else if (isset($_GET['fix']) && $_GET['fix'] == 'admin') {
        echo "<script>window.setTimeout(function() { window.location.href = 'fix.php'; }, 2000);</script>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>An error occurred: " . $e->getMessage() . "</div>";
}

echo "<br><p><a href='index.php'>Return to Homepage</a></p>";
echo "    </div>
</body>
</html>";
?>
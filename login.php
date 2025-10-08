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
            if (password_verify($password, $user['password'])) {
                // Password is correct, create session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['user_type'] = $user['user_type'];
                
                // Set welcome message
                $_SESSION['welcome_message'] = true;
                
                // Redirect based on user type
                if ($user['user_type'] == 'admin') {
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
            <div class="form-container">
                <h2 class="text-center mb-4">Login to Your Account</h2>
                
                <?php if (isset($errors['login'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $errors['login']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="login_id" class="form-label">Email Address or Mobile Number</label>
                        <input type="text" class="form-control <?php echo isset($errors['login_id']) ? 'is-invalid' : ''; ?>" id="login_id" name="login_id" value="<?php echo htmlspecialchars($login_id); ?>" required>
                        <?php if (isset($errors['login_id'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['login_id']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password" required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">Login</button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <p>Don't have an account? <a href="register.php">Register here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
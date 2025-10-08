<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Page title
$page_title = "Register";
$active_page = "register";

// Redirect if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once 'includes/db_connection.php';

// Initialize variables
$first_name = $last_name = $email = $mobile_number = $password = $confirm_password = '';
$dob = $area = $city = $state = $country = $pin_code = '';
$errors = [];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate first name
    if (empty($_POST['first_name'])) {
        $errors['first_name'] = "First name is required";
    } else {
        $first_name = trim($_POST['first_name']);
    }
    
    // Validate last name
    if (empty($_POST['last_name'])) {
        $errors['last_name'] = "Last name is required";
    } else {
        $last_name = trim($_POST['last_name']);
    }
    
    // Validate email
    if (empty($_POST['email'])) {
        $errors['email'] = "Email is required";
    } else {
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email format";
        } else {
            // Check if email already exists
            $check_email = "SELECT id FROM users WHERE email = ?";
            $stmt = $conn->prepare($check_email);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors['email'] = "Email already exists";
            }
            $stmt->close();
        }
    }
    
    // Validate mobile number
    if (empty($_POST['mobile_number'])) {
        $errors['mobile_number'] = "Mobile number is required";
    } else {
        $mobile_number = trim($_POST['mobile_number']);
        if (!preg_match("/^[0-9]{10}$/", $mobile_number)) {
            $errors['mobile_number'] = "Invalid mobile number format (10 digits required)";
        } else {
            // Check if mobile number already exists
            $check_mobile = "SELECT id FROM users WHERE mobile_number = ?";
            $stmt = $conn->prepare($check_mobile);
            $stmt->bind_param("s", $mobile_number);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors['mobile_number'] = "Mobile number already exists";
            }
            $stmt->close();
        }
    }
    
    // Validate password
    if (empty($_POST['password'])) {
        $errors['password'] = "Password is required";
    } else {
        $password = trim($_POST['password']);
        if (strlen($password) < 6) {
            $errors['password'] = "Password must be at least 6 characters";
        }
    }
    
    // Validate confirm password
    if (empty($_POST['confirm_password'])) {
        $errors['confirm_password'] = "Please confirm your password";
    } else {
        $confirm_password = trim($_POST['confirm_password']);
        if ($password != $confirm_password) {
            $errors['confirm_password'] = "Passwords do not match";
        }
    }
    
    // Validate date of birth
    if (empty($_POST['dob'])) {
        $errors['dob'] = "Date of birth is required";
    } else {
        $dob = trim($_POST['dob']);
        $date = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$date || $date->format('Y-m-d') != $dob) {
            $errors['dob'] = "Invalid date format";
        } else {
            $today = new DateTime();
            $age = $today->diff($date)->y;
            if ($age < 18) {
                $errors['dob'] = "You must be at least 18 years old";
            }
        }
    }
    
    // Validate area
    if (empty($_POST['area'])) {
        $errors['area'] = "Area is required";
    } else {
        $area = trim($_POST['area']);
    }
    
    // Validate city
    if (empty($_POST['city'])) {
        $errors['city'] = "City is required";
    } else {
        $city = trim($_POST['city']);
    }
    
    // Validate state
    if (empty($_POST['state'])) {
        $errors['state'] = "State is required";
    } else {
        $state = trim($_POST['state']);
    }
    
    // Validate country
    if (empty($_POST['country'])) {
        $errors['country'] = "Country is required";
    } else {
        $country = trim($_POST['country']);
    }
    
    // Validate pin code
    if (empty($_POST['pin_code'])) {
        $errors['pin_code'] = "PIN code is required";
    } else {
        $pin_code = trim($_POST['pin_code']);
        if (!preg_match("/^[0-9]{6}$/", $pin_code)) {
            $errors['pin_code'] = "Invalid PIN code format (6 digits required)";
        }
    }
    
    // If no errors, insert user into database
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Prepare insert statement
        $sql = "INSERT INTO users (first_name, last_name, email, mobile_number, password, dob, area, city, state, country, pin_code) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssss", $first_name, $last_name, $email, $mobile_number, $hashed_password, $dob, $area, $city, $state, $country, $pin_code);
        
        // Execute statement
        if ($stmt->execute()) {
            // Registration successful
            $success_message = "Registration successful! You can now login.";
            // Reset form fields
            $first_name = $last_name = $email = $mobile_number = $password = $confirm_password = '';
            $dob = $area = $city = $state = $country = $pin_code = '';
        } else {
            $errors['general'] = "Error: " . $stmt->error;
        }
        
        $stmt->close();
    }
}

$conn->close();

// Include header
include 'includes/header.php';
?>

<!-- Registration Form Section -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="form-container">
                <h2 class="text-center mb-4">Create an Account</h2>
                
                <?php if (isset($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $errors['general']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control <?php echo isset($errors['first_name']) ? 'is-invalid' : ''; ?>" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                            <?php if (isset($errors['first_name'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['first_name']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control <?php echo isset($errors['last_name']) ? 'is-invalid' : ''; ?>" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                            <?php if (isset($errors['last_name'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['last_name']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="mobile_number" class="form-label">Mobile Number</label>
                        <input type="tel" class="form-control <?php echo isset($errors['mobile_number']) ? 'is-invalid' : ''; ?>" id="mobile_number" name="mobile_number" value="<?php echo htmlspecialchars($mobile_number); ?>" required>
                        <?php if (isset($errors['mobile_number'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['mobile_number']; ?></div>
                        <?php endif; ?>
                        <div class="form-text">Enter a 10-digit mobile number</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" id="password" name="password" required>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                            <?php endif; ?>
                            <div class="form-text">Password must be at least 6 characters</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" id="confirm_password" name="confirm_password" required>
                            <?php if (isset($errors['confirm_password'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="dob" class="form-label">Date of Birth</label>
                        <input type="date" class="form-control <?php echo isset($errors['dob']) ? 'is-invalid' : ''; ?>" id="dob" name="dob" value="<?php echo htmlspecialchars($dob); ?>" required>
                        <?php if (isset($errors['dob'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['dob']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="area" class="form-label">Area/Street</label>
                        <input type="text" class="form-control <?php echo isset($errors['area']) ? 'is-invalid' : ''; ?>" id="area" name="area" value="<?php echo htmlspecialchars($area); ?>" required>
                        <?php if (isset($errors['area'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['area']; ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control <?php echo isset($errors['city']) ? 'is-invalid' : ''; ?>" id="city" name="city" value="<?php echo htmlspecialchars($city); ?>" required>
                            <?php if (isset($errors['city'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['city']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="state" class="form-label">State</label>
                            <input type="text" class="form-control <?php echo isset($errors['state']) ? 'is-invalid' : ''; ?>" id="state" name="state" value="<?php echo htmlspecialchars($state); ?>" required>
                            <?php if (isset($errors['state'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['state']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="country" class="form-label">Country</label>
                            <input type="text" class="form-control <?php echo isset($errors['country']) ? 'is-invalid' : ''; ?>" id="country" name="country" value="<?php echo htmlspecialchars($country); ?>" required>
                            <?php if (isset($errors['country'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['country']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="pin_code" class="form-label">PIN Code</label>
                            <input type="text" class="form-control <?php echo isset($errors['pin_code']) ? 'is-invalid' : ''; ?>" id="pin_code" name="pin_code" value="<?php echo htmlspecialchars($pin_code); ?>" required>
                            <?php if (isset($errors['pin_code'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['pin_code']; ?></div>
                            <?php endif; ?>
                            <div class="form-text">Enter a 6-digit PIN code</div>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">Register</button>
                    </div>
                    
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
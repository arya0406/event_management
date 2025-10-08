<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Page title
$page_title = "Admin Profile";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get user details
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Initialize variables
$status_message = '';
$status_type = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_profile'])) {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $mobile_number = trim($_POST['mobile_number']);
        $area = trim($_POST['area']);
        $city = trim($_POST['city']);
        $state = trim($_POST['state']);
        $country = trim($_POST['country']);
        $pin_code = trim($_POST['pin_code']);
        
        // Validate inputs
        $errors = [];
        
        if (empty($first_name)) {
            $errors[] = "First name is required";
        }
        
        if (empty($last_name)) {
            $errors[] = "Last name is required";
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Valid email is required";
        } else {
            // Check if email exists for another user
            $sql_check = "SELECT id FROM users WHERE email = ? AND id != ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("si", $email, $user_id);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            
            if ($result_check->num_rows > 0) {
                $errors[] = "Email is already in use by another account";
            }
            
            $stmt_check->close();
        }
        
        if (empty($mobile_number)) {
            $errors[] = "Mobile number is required";
        }
        
        if (empty($area)) {
            $errors[] = "Area is required";
        }
        
        if (empty($city)) {
            $errors[] = "City is required";
        }
        
        if (empty($state)) {
            $errors[] = "State is required";
        }
        
        if (empty($country)) {
            $errors[] = "Country is required";
        }
        
        if (empty($pin_code)) {
            $errors[] = "PIN code is required";
        }
        
        // If no errors, update profile
        if (empty($errors)) {
            $sql_update = "UPDATE users SET first_name = ?, last_name = ?, email = ?, mobile_number = ?, 
                          area = ?, city = ?, state = ?, country = ?, pin_code = ? 
                          WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("sssssssssi", $first_name, $last_name, $email, $mobile_number, 
                                    $area, $city, $state, $country, $pin_code, $user_id);
            
            if ($stmt_update->execute()) {
                $status_message = "Profile updated successfully.";
                $status_type = "success";
                
                // Update session variables
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name'] = $last_name;
                $_SESSION['email'] = $email;
                
                // Refresh user data
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
            } else {
                $status_message = "Error updating profile: " . $stmt_update->error;
                $status_type = "danger";
            }
            
            $stmt_update->close();
        } else {
            $status_message = "Please fix the following errors: <ul>";
            foreach ($errors as $error) {
                $status_message .= "<li>" . $error . "</li>";
            }
            $status_message .= "</ul>";
            $status_type = "danger";
        }
    }
    
    // Change password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate inputs
        $errors = [];
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = "Current password is incorrect";
        }
        
        // Validate new password
        if (strlen($new_password) < 6) {
            $errors[] = "New password must be at least 6 characters long";
        }
        
        // Confirm passwords match
        if ($new_password != $confirm_password) {
            $errors[] = "New passwords do not match";
        }
        
        // If no errors, update password
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $sql_update = "UPDATE users SET password = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt_update->execute()) {
                $status_message = "Password updated successfully.";
                $status_type = "success";
            } else {
                $status_message = "Error updating password: " . $stmt_update->error;
                $status_type = "danger";
            }
            
            $stmt_update->close();
        } else {
            $status_message = "Please fix the following errors: <ul>";
            foreach ($errors as $error) {
                $status_message .= "<li>" . $error . "</li>";
            }
            $status_message .= "</ul>";
            $status_type = "danger";
        }
    }
}

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Admin Profile Page -->
<div class="container-fluid py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-2 sidebar">
            <div class="position-sticky pt-3">
                <h6 class="sidebar-heading">MANAGEMENT</h6>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-2"></i>
                            Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="events.php">
                            <i class="fas fa-calendar-check me-2"></i>
                            Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="packages.php">
                            <i class="fas fa-box-open me-2"></i>
                            Packages
                        </a>
                    </li>
                </ul>
                
                <h6 class="sidebar-heading mt-4">ACCOUNT</h6>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user-circle me-2"></i>
                            Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-10 ms-auto px-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">My Profile</h1>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Account Information</h5>
                        </div>
                        <div class="card-body text-center">
                            <div class="avatar-circle mx-auto mb-3">
                                <span class="avatar-initials">
                                    <?php 
                                    echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); 
                                    ?>
                                </span>
                            </div>
                            <h4><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                            <p class="text-muted">
                                <span class="badge bg-danger">Administrator</span>
                            </p>
                            <p class="text-muted">Member since: <?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                            <hr>
                            <div class="text-start">
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['mobile_number']); ?></p>
                                <p><strong>Date of Birth:</strong> <?php echo date('M d, Y', strtotime($user['dob'])); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header bg-warning">
                            <h5 class="mb-0">Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="profile.php">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password *</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password *</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    <div class="form-text">Password must be at least 6 characters long.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fas fa-key me-1"></i> Change Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card mb-4">
                        <div class="card-header bg-info">
                            <h5 class="mb-0">Update Profile</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="profile.php">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="first_name" class="form-label">First Name *</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="last_name" class="form-label">Last Name *</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="mobile_number" class="form-label">Phone Number *</label>
                                        <input type="text" class="form-control" id="mobile_number" name="mobile_number" value="<?php echo htmlspecialchars($user['mobile_number']); ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="area" class="form-label">Address/Area *</label>
                                    <input type="text" class="form-control" id="area" name="area" value="<?php echo htmlspecialchars($user['area']); ?>" required>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="city" class="form-label">City *</label>
                                        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($user['city']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="state" class="form-label">State *</label>
                                        <input type="text" class="form-control" id="state" name="state" value="<?php echo htmlspecialchars($user['state']); ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="country" class="form-label">Country *</label>
                                        <input type="text" class="form-control" id="country" name="country" value="<?php echo htmlspecialchars($user['country']); ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="pin_code" class="form-label">PIN Code *</label>
                                        <input type="text" class="form-control" id="pin_code" name="pin_code" value="<?php echo htmlspecialchars($user['pin_code']); ?>" required>
                                    </div>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" name="update_profile" class="btn btn-info">
                                        <i class="fas fa-save me-1"></i> Update Profile
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0">Account Security Tips</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-lock text-warning me-2"></i> 
                                    Use a strong password with at least 8 characters including numbers, uppercase and lowercase letters.
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-sync-alt text-success me-2"></i> 
                                    Change your password regularly for better security.
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-user-shield text-primary me-2"></i> 
                                    Never share your login credentials with anyone.
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-sign-out-alt text-danger me-2"></i> 
                                    Always log out when using a shared or public computer.
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-envelope text-info me-2"></i> 
                                    Keep your email address updated to receive important notifications.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 100px;
    height: 100px;
    background-color: #4e73df;
    text-align: center;
    border-radius: 50%;
    -webkit-border-radius: 50%;
    -moz-border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
}

.avatar-initials {
    font-size: 40px;
    color: #fff;
    line-height: 1;
    font-weight: bold;
}
</style>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
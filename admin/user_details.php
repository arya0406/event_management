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

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = intval($_GET['id']);

// Page title
$page_title = "User Details";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get user details
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if user exists
if ($result->num_rows === 0) {
    header("Location: users.php");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Get user's bookings
$sql_bookings = "SELECT b.*, e.event_name, p.package_name, p.price 
                FROM bookings b
                JOIN events e ON b.event_id = e.id
                JOIN packages p ON b.package_id = p.id
                WHERE b.user_id = ?
                ORDER BY b.booking_date DESC";
$stmt_bookings = $conn->prepare($sql_bookings);
$stmt_bookings->bind_param("i", $user_id);
$stmt_bookings->execute();
$bookings_result = $stmt_bookings->get_result();
$bookings = [];

if ($bookings_result->num_rows > 0) {
    while($row = $bookings_result->fetch_assoc()) {
        $bookings[] = $row;
    }
}

$stmt_bookings->close();
$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- User Details Page -->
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
                        <a class="nav-link active" href="users.php">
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
                        <a class="nav-link" href="profile.php">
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
                <h1 class="h2">User Details</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="users.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Users
                    </a>
                </div>
            </div>
            
            <!-- User Information -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Personal Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-12 text-center mb-4">
                                    <div class="avatar-circle mx-auto">
                                        <span class="avatar-initials">
                                            <?php 
                                            echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); 
                                            ?>
                                        </span>
                                    </div>
                                    <h4 class="mt-3"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                                    <p class="text-muted">
                                        <span class="badge <?php echo $user['user_type'] == 'admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                            <?php echo ucfirst($user['user_type']); ?>
                                        </span>
                                    </p>
                                    <p class="text-muted">Member since: <?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Email:</strong><br> <?php echo htmlspecialchars($user['email']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Phone:</strong><br> <?php echo htmlspecialchars($user['mobile_number']); ?></p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Date of Birth:</strong><br> <?php echo date('M d, Y', strtotime($user['dob'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>User Type:</strong><br> <?php echo ucfirst($user['user_type']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Address Information</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Area:</strong><br> <?php echo htmlspecialchars($user['area']); ?></p>
                            <p><strong>City:</strong><br> <?php echo htmlspecialchars($user['city']); ?></p>
                            <p><strong>State:</strong><br> <?php echo htmlspecialchars($user['state']); ?></p>
                            <p><strong>Country:</strong><br> <?php echo htmlspecialchars($user['country']); ?></p>
                            <p><strong>Pin Code:</strong><br> <?php echo htmlspecialchars($user['pin_code']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- User Bookings -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Bookings History</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($bookings)): ?>
                        <div class="alert alert-info">This user has no bookings.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Event</th>
                                        <th>Package</th>
                                        <th>Date</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td><?php echo $booking['id']; ?></td>
                                        <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                        <td>$<?php echo number_format($booking['price'], 2); ?></td>
                                        <td>
                                            <?php if ($booking['status'] == 'pending'): ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php elseif ($booking['status'] == 'confirmed'): ?>
                                                <span class="badge bg-success">Confirmed</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Cancelled</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="booking_details.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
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
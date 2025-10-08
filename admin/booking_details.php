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

// Check if booking ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: bookings.php");
    exit;
}

$booking_id = intval($_GET['id']);

// Page title
$page_title = "Booking Details";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get booking details
$sql = "SELECT b.*, u.first_name, u.last_name, u.email, u.mobile_number, u.area, u.city, u.state, u.country, u.pin_code,
               e.event_name, e.description as event_description, p.package_name, p.price, p.description as package_description
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN events e ON b.event_id = e.id
        JOIN packages p ON b.package_id = p.id
        WHERE b.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if booking exists
if ($result->num_rows === 0) {
    header("Location: bookings.php");
    exit;
}

$booking = $result->fetch_assoc();
$stmt->close();

// Get services for the package
$sql_services = "SELECT * FROM services WHERE package_id = ?";
$stmt_services = $conn->prepare($sql_services);
$stmt_services->bind_param("i", $booking['package_id']);
$stmt_services->execute();
$services_result = $stmt_services->get_result();
$services = [];

if ($services_result->num_rows > 0) {
    while($row = $services_result->fetch_assoc()) {
        $services[] = $row;
    }
}

$stmt_services->close();

// Process form submission
$status_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_status'])) {
        // Update status
        $new_status = $_POST['status'];
        
        // Validate status
        if (in_array($new_status, ['pending', 'confirmed', 'cancelled'])) {
            // Update booking status
            $sql_update = "UPDATE bookings SET status = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $new_status, $booking_id);
            
            if ($stmt_update->execute()) {
                $status_message = "Booking status updated successfully.";
                $booking['status'] = $new_status;
            } else {
                $status_message = "Error updating status: " . $stmt_update->error;
            }
            
            $stmt_update->close();
        }
    }
}

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Booking Details Page -->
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
                        <a class="nav-link active" href="bookings.php">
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
                <h1 class="h2">Booking Details</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="bookings.php" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Back to Bookings
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <!-- Booking Status -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Booking Status</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center mb-3 mb-md-0">
                                <div class="me-3">
                                    <span class="badge bg-<?php 
                                        echo $booking['status'] == 'pending' ? 'warning text-dark' : 
                                            ($booking['status'] == 'confirmed' ? 'success' : 'danger');
                                    ?> p-2" style="font-size: 1rem;">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </div>
                                <div>
                                    <p class="mb-0">
                                        Booking ID: <strong>#<?php echo $booking['id']; ?></strong><br>
                                        Created: <strong><?php echo date('F j, Y, g:i a', strtotime($booking['created_at'])); ?></strong>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <form method="POST" action="booking_details.php?id=<?php echo $booking_id; ?>" class="d-flex justify-content-md-end">
                                <div class="input-group">
                                    <select name="status" class="form-select">
                                        <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Booking Details -->
            <div class="row">
                <!-- Customer Details -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Customer Details</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Name:</th>
                                    <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><?php echo htmlspecialchars($booking['email']); ?></td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td><?php echo htmlspecialchars($booking['mobile_number']); ?></td>
                                </tr>
                                <tr>
                                    <th>Address:</th>
                                    <td>
                                        <?php echo htmlspecialchars($booking['area']); ?>,<br>
                                        <?php echo htmlspecialchars($booking['city'] . ', ' . $booking['state']); ?>,<br>
                                        <?php echo htmlspecialchars($booking['country'] . ' - ' . $booking['pin_code']); ?>
                                    </td>
                                </tr>
                            </table>
                            
                            <div class="mt-3">
                                <a href="mailto:<?php echo htmlspecialchars($booking['email']); ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-envelope"></i> Send Email
                                </a>
                                <a href="tel:<?php echo htmlspecialchars($booking['mobile_number']); ?>" class="btn btn-sm btn-outline-success ms-2">
                                    <i class="fas fa-phone"></i> Call
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Event Details -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Event Details</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Event Type:</th>
                                    <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Event Date:</th>
                                    <td><?php echo date('F j, Y (l)', strtotime($booking['booking_date'])); ?></td>
                                </tr>
                                <tr>
                                    <th>Package:</th>
                                    <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Price:</th>
                                    <td>$<?php echo number_format($booking['price'], 2); ?></td>
                                </tr>
                            </table>
                            
                            <div class="mt-3">
                                <a href="../event_details.php?id=<?php echo $booking['event_id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                    <i class="fas fa-external-link-alt"></i> View Event
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Package Details -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Package Details</h5>
                </div>
                <div class="card-body">
                    <h6><?php echo htmlspecialchars($booking['package_name']); ?> - $<?php echo number_format($booking['price'], 2); ?></h6>
                    <p><?php echo htmlspecialchars($booking['package_description']); ?></p>
                    
                    <h6 class="mt-4">Services Included:</h6>
                    <?php if (empty($services)): ?>
                        <p>No specific services listed for this package.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($services as $service): ?>
                                <li><?php echo htmlspecialchars($service['service_name']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Admin Notes -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Admin Notes</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <textarea class="form-control" rows="4" placeholder="Add notes about this booking (for internal use only)"></textarea>
                    </div>
                    <button class="btn btn-primary">Save Notes</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
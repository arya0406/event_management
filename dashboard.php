<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Page title
$page_title = "My Dashboard";
$active_page = "dashboard";

// Include database connection
require_once 'includes/db_connection.php';

// Get user details
$user_id = $_SESSION['user_id'];
$sql_user = "SELECT * FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user = $user_result->fetch_assoc();
$stmt_user->close();

// Get user bookings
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

// Process booking cancellation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    
    // Verify booking belongs to user
    $sql_verify = "SELECT id FROM bookings WHERE id = ? AND user_id = ?";
    $stmt_verify = $conn->prepare($sql_verify);
    $stmt_verify->bind_param("ii", $booking_id, $user_id);
    $stmt_verify->execute();
    $verify_result = $stmt_verify->get_result();
    
    if ($verify_result->num_rows > 0) {
        // Update booking status
        $status = 'cancelled';
        $sql_update = "UPDATE bookings SET status = ? WHERE id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $status, $booking_id);
        
        if ($stmt_update->execute()) {
            // Refresh page to show updated status
            header("Location: dashboard.php?cancelled=1");
            exit;
        }
        
        $stmt_update->close();
    }
    
    $stmt_verify->close();
}

$conn->close();

// Include header
include 'includes/header.php';
?>

<!-- Dashboard Section -->
<div class="container py-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="avatar bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 100px; height: 100px; font-size: 2.5rem;">
                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                        </div>
                        <h4 class="mt-3"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item active">
                            <i class="fas fa-calendar-check me-2"></i> My Bookings
                        </li>
                        <li class="list-group-item">
                            <a href="profile.php" class="text-decoration-none text-dark d-block">
                                <i class="fas fa-user me-2"></i> My Profile
                            </a>
                        </li>
                        <li class="list-group-item">
                            <a href="events.php" class="text-decoration-none text-dark d-block">
                                <i class="fas fa-calendar-plus me-2"></i> Book New Event
                            </a>
                        </li>
                        <li class="list-group-item">
                            <a href="logout.php" class="text-decoration-none text-dark d-block">
                                <i class="fas fa-sign-out-alt me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h4 class="mb-0">My Bookings</h4>
                </div>
                <div class="card-body">
                    <?php if (isset($_GET['cancelled']) && $_GET['cancelled'] == 1): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        Your booking has been cancelled successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (empty($bookings)): ?>
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle me-2"></i> No Bookings Found</h5>
                        <p>You haven't booked any events yet. Explore our <a href="events.php">events</a> to book one.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-custom">
                            <thead>
                                <tr>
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
                                    <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                                    <td><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></td>
                                    <td>$<?php echo number_format($booking['price'], 2); ?></td>
                                    <td>
                                        <?php if ($booking['status'] == 'pending'): ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php elseif ($booking['status'] == 'confirmed'): ?>
                                            <span class="badge bg-success">Confirmed</span>
                                        <?php elseif ($booking['status'] == 'cancelled'): ?>
                                            <span class="badge bg-danger">Cancelled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($booking['status'] == 'pending'): ?>
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" name="cancel_booking" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-times"></i> Cancel
                                                </button>
                                            </form>
                                        <?php elseif ($booking['status'] == 'confirmed'): ?>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal<?php echo $booking['id']; ?>">
                                                <i class="fas fa-eye"></i> Details
                                            </button>
                                        <?php else: ?>
                                            <a href="event_details.php?id=<?php echo $booking['event_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-calendar-plus"></i> Rebook
                                            </a>
                                        <?php endif; ?>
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

<!-- Booking Details Modals -->
<?php foreach ($bookings as $booking): ?>
<?php if ($booking['status'] == 'confirmed'): ?>
<div class="modal fade" id="detailsModal<?php echo $booking['id']; ?>" tabindex="-1" aria-labelledby="detailsModalLabel<?php echo $booking['id']; ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailsModalLabel<?php echo $booking['id']; ?>">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="card border-0">
                    <div class="card-body p-0">
                        <table class="table table-borderless">
                            <tr>
                                <th>Event:</th>
                                <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Package:</th>
                                <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Date:</th>
                                <td><?php echo date('F j, Y', strtotime($booking['booking_date'])); ?></td>
                            </tr>
                            <tr>
                                <th>Price:</th>
                                <td>$<?php echo number_format($booking['price'], 2); ?></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td><span class="badge bg-success">Confirmed</span></td>
                            </tr>
                            <tr>
                                <th>Booked On:</th>
                                <td><?php echo date('F j, Y', strtotime($booking['created_at'])); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="alert alert-info mt-3">
                    <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i> Important Information</h6>
                    <p class="small mb-0">Our team will contact you 3 days before the event to confirm all arrangements. For any queries, please contact our support team at <strong>support@eventmanagement.com</strong> or call us at <strong>+1 234 567 8900</strong>.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endforeach; ?>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
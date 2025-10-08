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
$page_title = "Admin Dashboard";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get statistics
$stats = [
    'users' => 0,
    'bookings' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'cancelled' => 0
];

// Total users
$sql_users = "SELECT COUNT(*) as total FROM users WHERE user_type = 'user'";
$result_users = $conn->query($sql_users);
if ($result_users->num_rows > 0) {
    $stats['users'] = $result_users->fetch_assoc()['total'];
}

// Total bookings
$sql_bookings = "SELECT COUNT(*) as total FROM bookings";
$result_bookings = $conn->query($sql_bookings);
if ($result_bookings->num_rows > 0) {
    $stats['bookings'] = $result_bookings->fetch_assoc()['total'];
}

// Pending bookings
$sql_pending = "SELECT COUNT(*) as total FROM bookings WHERE status = 'pending'";
$result_pending = $conn->query($sql_pending);
if ($result_pending->num_rows > 0) {
    $stats['pending'] = $result_pending->fetch_assoc()['total'];
}

// Confirmed bookings
$sql_confirmed = "SELECT COUNT(*) as total FROM bookings WHERE status = 'confirmed'";
$result_confirmed = $conn->query($sql_confirmed);
if ($result_confirmed->num_rows > 0) {
    $stats['confirmed'] = $result_confirmed->fetch_assoc()['total'];
}

// Cancelled bookings
$sql_cancelled = "SELECT COUNT(*) as total FROM bookings WHERE status = 'cancelled'";
$result_cancelled = $conn->query($sql_cancelled);
if ($result_cancelled->num_rows > 0) {
    $stats['cancelled'] = $result_cancelled->fetch_assoc()['total'];
}

// Get recent bookings
$sql_recent = "SELECT b.*, u.first_name, u.last_name, e.event_name, p.package_name 
               FROM bookings b
               JOIN users u ON b.user_id = u.id
               JOIN events e ON b.event_id = e.id
               JOIN packages p ON b.package_id = p.id
               ORDER BY b.created_at DESC
               LIMIT 5";
$result_recent = $conn->query($sql_recent);
$recent_bookings = [];

if ($result_recent->num_rows > 0) {
    while($row = $result_recent->fetch_assoc()) {
        $recent_bookings[] = $row;
    }
}

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Admin Dashboard -->
<div class="container-fluid py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-2 sidebar">
            <div class="position-sticky pt-3">
                <h6 class="sidebar-heading">MANAGEMENT</h6>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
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
                <h1 class="h2">Dashboard</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary">Print</button>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="card border-left-primary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Users</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['users']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card border-left-success h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Total Bookings</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['bookings']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card border-left-warning h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Pending Bookings</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pending']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-clock fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-4">
                    <div class="card border-left-info h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Confirmed Bookings</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['confirmed']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Bookings -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Event</th>
                                    <th>Package</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_bookings)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No bookings found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recent_bookings as $booking): ?>
                                    <tr>
                                        <td><?php echo $booking['id']; ?></td>
                                        <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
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
                                            <a href="booking_details.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="text-center mt-3">
                        <a href="bookings.php" class="btn btn-primary">View All Bookings</a>
                    </div>
                </div>
            </div>
            
            <!-- Overview Charts -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Booking Status Overview</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <a href="add_package.php" class="card h-100 text-center py-4 text-decoration-none">
                                        <div class="card-body">
                                            <i class="fas fa-box-open fa-3x text-primary mb-3"></i>
                                            <h5>Add New Package</h5>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <a href="add_event.php" class="card h-100 text-center py-4 text-decoration-none">
                                        <div class="card-body">
                                            <i class="fas fa-calendar-plus fa-3x text-success mb-3"></i>
                                            <h5>Add New Event</h5>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <a href="bookings.php?filter=pending" class="card h-100 text-center py-4 text-decoration-none">
                                        <div class="card-body">
                                            <i class="fas fa-tasks fa-3x text-warning mb-3"></i>
                                            <h5>Manage Pending</h5>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <a href="reports.php" class="card h-100 text-center py-4 text-decoration-none">
                                        <div class="card-body">
                                            <i class="fas fa-chart-bar fa-3x text-info mb-3"></i>
                                            <h5>View Reports</h5>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Status Chart
var statusChartCtx = document.getElementById('statusChart').getContext('2d');
var statusChart = new Chart(statusChartCtx, {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Confirmed', 'Cancelled'],
        datasets: [{
            data: [<?php echo $stats['pending']; ?>, <?php echo $stats['confirmed']; ?>, <?php echo $stats['cancelled']; ?>],
            backgroundColor: [
                '#f6c23e',
                '#1cc88a',
                '#e74a3b'
            ]
        }]
    },
    options: {
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
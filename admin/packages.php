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
$page_title = "Manage Packages";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Process package deletion
$status_message = '';
$status_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_package'])) {
    $package_id = intval($_POST['package_id']);
    
    // Check if there are any bookings for this package
    $sql_check = "SELECT COUNT(*) as count FROM bookings WHERE package_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $package_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    
    if ($row_check['count'] > 0) {
        $status_message = "Error: Cannot delete this package as there are active bookings associated with it.";
        $status_type = "danger";
    } else {
        // Delete services associated with this package
        $sql_delete_services = "DELETE FROM services WHERE package_id = ?";
        $stmt_delete_services = $conn->prepare($sql_delete_services);
        $stmt_delete_services->bind_param("i", $package_id);
        $stmt_delete_services->execute();
        
        // Delete the package
        $sql_delete = "DELETE FROM packages WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $package_id);
        
        if ($stmt_delete->execute()) {
            $status_message = "Package successfully deleted.";
            $status_type = "success";
        } else {
            $status_message = "Error deleting package: " . $stmt_delete->error;
            $status_type = "danger";
        }
        
        $stmt_delete->close();
    }
    
    $stmt_check->close();
}

// Get filter parameter
$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
$where_clause = $event_id > 0 ? "WHERE p.event_id = " . $event_id : "";

// Get all packages
$sql = "SELECT p.*, e.event_name, 
        (SELECT COUNT(*) FROM services s WHERE s.package_id = p.id) as service_count
        FROM packages p
        JOIN events e ON p.event_id = e.id
        $where_clause
        ORDER BY p.event_id, p.price ASC";
$result = $conn->query($sql);
$packages = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $packages[] = $row;
    }
}

// Get all events for filter dropdown
$sql_events = "SELECT * FROM events ORDER BY event_name";
$result_events = $conn->query($sql_events);
$events = [];

if ($result_events->num_rows > 0) {
    while($row = $result_events->fetch_assoc()) {
        $events[] = $row;
    }
}

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Admin Packages Page -->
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
                        <a class="nav-link active" href="packages.php">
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
                <h1 class="h2">
                    <?php if ($event_id > 0 && !empty($events)): ?>
                        <?php foreach ($events as $event): ?>
                            <?php if ($event['id'] == $event_id): ?>
                                Packages for <?php echo htmlspecialchars($event['event_name']); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        Manage Packages
                    <?php endif; ?>
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="add_package.php<?php echo $event_id > 0 ? '?event_id=' . $event_id : ''; ?>" class="btn btn-sm btn-success">
                            <i class="fas fa-plus me-1"></i> Add New Package
                        </a>
                    </div>
                </div>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <!-- Filter By Event -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="packages.php" class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <label for="event_id" class="form-label">Filter by Event:</label>
                            <select class="form-select" id="event_id" name="event_id" onchange="this.form.submit()">
                                <option value="">All Events</option>
                                <?php foreach($events as $event): ?>
                                <option value="<?php echo $event['id']; ?>" <?php echo $event_id == $event['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($event['event_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <?php if ($event_id): ?>
                            <a href="packages.php" class="btn btn-secondary mt-4">Clear Filter</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Packages Grid -->
            <div class="row">
                <?php if (empty($packages)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">No packages found. <?php echo $event_id ? 'Create a new package for this event.' : 'Select an event or create a new package.'; ?></div>
                    </div>
                <?php else: ?>
                    <?php foreach ($packages as $package): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 package-card">
                            <div class="package-header">
                                <h5><?php echo htmlspecialchars($package['package_name']); ?></h5>
                                <div class="package-price">$<?php echo number_format($package['price'], 2); ?></div>
                                <small class="text-white"><?php echo htmlspecialchars($package['event_name']); ?></small>
                            </div>
                            <div class="package-features">
                                <p><?php echo strlen($package['description']) > 100 ? substr(htmlspecialchars($package['description']), 0, 100) . '...' : htmlspecialchars($package['description']); ?></p>
                                <p><i class="fas fa-list-ul me-1"></i> <?php echo $package['service_count']; ?> services included</p>
                            </div>
                            <div class="package-footer">
                                <div class="d-grid gap-2">
                                    <div class="btn-group">
                                        <a href="edit_package.php?id=<?php echo $package['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                        <a href="services.php?package_id=<?php echo $package['id']; ?>" class="btn btn-info">
                                            <i class="fas fa-list-ul me-1"></i> Services
                                        </a>
                                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $package['id']; ?>">
                                            <i class="fas fa-trash-alt me-1"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Delete Modal -->
                        <div class="modal fade" id="deleteModal<?php echo $package['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $package['id']; ?>" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="deleteModalLabel<?php echo $package['id']; ?>">Confirm Delete</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to delete the package "<strong><?php echo htmlspecialchars($package['package_name']); ?></strong>"?</p>
                                        <p><strong>Warning:</strong> This will also delete all associated services. This action cannot be undone.</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form method="POST" action="packages.php<?php echo $event_id ? '?event_id=' . $event_id : ''; ?>">
                                            <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                                            <button type="submit" name="delete_package" class="btn btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
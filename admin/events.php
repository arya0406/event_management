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
$page_title = "Manage Events";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Process form submission for deleting event
$status_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_event'])) {
    $event_id = intval($_POST['event_id']);
    
    // Check if there are any bookings for this event
    $sql_check = "SELECT COUNT(*) as count FROM bookings WHERE event_id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $event_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    
    if ($row_check['count'] > 0) {
        $status_message = "Error: Cannot delete this event as there are active bookings associated with it.";
        $status_type = "danger";
    } else {
        // Get the image name to delete
        $sql_image = "SELECT image FROM events WHERE id = ?";
        $stmt_image = $conn->prepare($sql_image);
        $stmt_image->bind_param("i", $event_id);
        $stmt_image->execute();
        $result_image = $stmt_image->get_result();
        
        if ($result_image->num_rows > 0) {
            $event_image = $result_image->fetch_assoc()['image'];
            $image_path = "../images/" . $event_image;
            
            // Delete all services of packages associated with this event
            $sql_delete_services = "DELETE s FROM services s 
                                    JOIN packages p ON s.package_id = p.id 
                                    WHERE p.event_id = ?";
            $stmt_delete_services = $conn->prepare($sql_delete_services);
            $stmt_delete_services->bind_param("i", $event_id);
            $stmt_delete_services->execute();
            
            // Delete packages associated with this event
            $sql_delete_packages = "DELETE FROM packages WHERE event_id = ?";
            $stmt_delete_packages = $conn->prepare($sql_delete_packages);
            $stmt_delete_packages->bind_param("i", $event_id);
            $stmt_delete_packages->execute();
            
            // Delete the event
            $sql_delete = "DELETE FROM events WHERE id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("i", $event_id);
            
            if ($stmt_delete->execute()) {
                // Delete the image file if it exists
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
                $status_message = "Event successfully deleted.";
                $status_type = "success";
            } else {
                $status_message = "Error deleting event: " . $stmt_delete->error;
                $status_type = "danger";
            }
            
            $stmt_delete->close();
        }
    }
}

// Get all events
$sql = "SELECT e.*, COUNT(p.id) as package_count 
        FROM events e 
        LEFT JOIN packages p ON e.id = p.event_id 
        GROUP BY e.id 
        ORDER BY e.id ASC";
$result = $conn->query($sql);
$events = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Admin Events Page -->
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
                        <a class="nav-link active" href="events.php">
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
                <h1 class="h2">Manage Events</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="add_event.php" class="btn btn-sm btn-success">
                        <i class="fas fa-plus me-1"></i> Add New Event
                    </a>
                </div>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <!-- Events Grid -->
            <div class="row">
                <?php if (empty($events)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">No events found. Create a new event to get started.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <img src="../images/<?php echo htmlspecialchars($event['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($event['event_name']); ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                                <p class="card-text"><?php echo strlen($event['description']) > 100 ? substr(htmlspecialchars($event['description']), 0, 100) . '...' : htmlspecialchars($event['description']); ?></p>
                                <p class="card-text"><small class="text-muted"><?php echo $event['package_count']; ?> packages available</small></p>
                            </div>
                            <div class="card-footer bg-transparent">
                                <div class="d-flex justify-content-between">
                                    <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </a>
                                    <a href="packages.php?event_id=<?php echo $event['id']; ?>" class="btn btn-info btn-sm">
                                        <i class="fas fa-box-open me-1"></i> Packages
                                    </a>
                                    <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $event['id']; ?>">
                                        <i class="fas fa-trash-alt me-1"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Delete Modal -->
                        <div class="modal fade" id="deleteModal<?php echo $event['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $event['id']; ?>" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="deleteModalLabel<?php echo $event['id']; ?>">Confirm Delete</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to delete the event "<strong><?php echo htmlspecialchars($event['event_name']); ?></strong>"?</p>
                                        <p><strong>Warning:</strong> This will also delete all associated packages and services. This action cannot be undone.</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <form method="POST" action="events.php">
                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                            <button type="submit" name="delete_event" class="btn btn-danger">Delete</button>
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
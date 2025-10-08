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

// Check if package ID is provided
if (!isset($_GET['package_id']) || empty($_GET['package_id'])) {
    header("Location: packages.php");
    exit;
}

$package_id = intval($_GET['package_id']);

// Page title
$page_title = "Manage Services";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get package details
$sql = "SELECT p.*, e.id as event_id, e.event_name 
        FROM packages p 
        JOIN events e ON p.event_id = e.id 
        WHERE p.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $package_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if package exists
if ($result->num_rows === 0) {
    header("Location: packages.php");
    exit;
}

$package = $result->fetch_assoc();
$stmt->close();

// Process form submissions
$status_message = '';
$status_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Add new service
    if (isset($_POST['add_service'])) {
        $service_name = trim($_POST['service_name']);
        $description = trim($_POST['description']);
        
        if (empty($service_name)) {
            $status_message = "Service name is required.";
            $status_type = "danger";
        } else {
            $sql_insert = "INSERT INTO services (package_id, service_name, description) VALUES (?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iss", $package_id, $service_name, $description);
            
            if ($stmt_insert->execute()) {
                $status_message = "Service added successfully.";
                $status_type = "success";
            } else {
                $status_message = "Error adding service: " . $stmt_insert->error;
                $status_type = "danger";
            }
            
            $stmt_insert->close();
        }
    }
    
    // Delete service
    if (isset($_POST['delete_service'])) {
        $service_id = intval($_POST['service_id']);
        
        $sql_delete = "DELETE FROM services WHERE id = ? AND package_id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("ii", $service_id, $package_id);
        
        if ($stmt_delete->execute()) {
            $status_message = "Service deleted successfully.";
            $status_type = "success";
        } else {
            $status_message = "Error deleting service: " . $stmt_delete->error;
            $status_type = "danger";
        }
        
        $stmt_delete->close();
    }
    
    // Update service
    if (isset($_POST['update_service'])) {
        $service_id = intval($_POST['service_id']);
        $service_name = trim($_POST['service_name']);
        $description = trim($_POST['description']);
        
        if (empty($service_name)) {
            $status_message = "Service name is required.";
            $status_type = "danger";
        } else {
            $sql_update = "UPDATE services SET service_name = ?, description = ? WHERE id = ? AND package_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("ssii", $service_name, $description, $service_id, $package_id);
            
            if ($stmt_update->execute()) {
                $status_message = "Service updated successfully.";
                $status_type = "success";
            } else {
                $status_message = "Error updating service: " . $stmt_update->error;
                $status_type = "danger";
            }
            
            $stmt_update->close();
        }
    }
}

// Get services for this package
$sql_services = "SELECT * FROM services WHERE package_id = ? ORDER BY id ASC";
$stmt_services = $conn->prepare($sql_services);
$stmt_services->bind_param("i", $package_id);
$stmt_services->execute();
$services_result = $stmt_services->get_result();
$services = [];

if ($services_result->num_rows > 0) {
    while($row = $services_result->fetch_assoc()) {
        $services[] = $row;
    }
}

$stmt_services->close();
$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Manage Services Page -->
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
                <h1 class="h2">Services for: <?php echo htmlspecialchars($package['package_name']); ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="packages.php?event_id=<?php echo $package['event_id']; ?>" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Packages
                    </a>
                </div>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <div class="row mb-4">
                <!-- Package Info Card -->
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Package Information</h5>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($package['package_name']); ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted">
                                Event: <?php echo htmlspecialchars($package['event_name']); ?>
                            </h6>
                            <p class="card-text"><?php echo htmlspecialchars($package['description']); ?></p>
                            <p class="card-text">
                                <strong>Price:</strong> $<?php echo number_format($package['price'], 2); ?>
                            </p>
                            <div class="d-grid">
                                <a href="edit_package.php?id=<?php echo $package_id; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit me-1"></i> Edit Package
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Add Service Form -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">Add New Service</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="services.php?package_id=<?php echo $package_id; ?>">
                                <div class="mb-3">
                                    <label for="service_name" class="form-label">Service Name *</label>
                                    <input type="text" class="form-control" id="service_name" name="service_name" required>
                                </div>
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                <button type="submit" name="add_service" class="btn btn-success">
                                    <i class="fas fa-plus me-1"></i> Add Service
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Services List -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Services List</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($services)): ?>
                        <div class="alert alert-info">No services found for this package. Add services using the form above.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Service Name</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($services as $index => $service): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                                        <td>
                                            <?php echo !empty($service['description']) ? htmlspecialchars($service['description']) : '<em class="text-muted">No description</em>'; ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $service['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $service['id']; ?>">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                            
                                            <!-- Edit Modal -->
                                            <div class="modal fade" id="editModal<?php echo $service['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $service['id']; ?>" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="editModalLabel<?php echo $service['id']; ?>">Edit Service</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form method="POST" action="services.php?package_id=<?php echo $package_id; ?>">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                                <div class="mb-3">
                                                                    <label for="edit_service_name<?php echo $service['id']; ?>" class="form-label">Service Name *</label>
                                                                    <input type="text" class="form-control" id="edit_service_name<?php echo $service['id']; ?>" name="service_name" value="<?php echo htmlspecialchars($service['service_name']); ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="edit_description<?php echo $service['id']; ?>" class="form-label">Description</label>
                                                                    <textarea class="form-control" id="edit_description<?php echo $service['id']; ?>" name="description" rows="3"><?php echo htmlspecialchars($service['description'] ?? ''); ?></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="update_service" class="btn btn-primary">Save Changes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Delete Modal -->
                                            <div class="modal fade" id="deleteModal<?php echo $service['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $service['id']; ?>" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="deleteModalLabel<?php echo $service['id']; ?>">Confirm Delete</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Are you sure you want to delete the service "<strong><?php echo htmlspecialchars($service['service_name']); ?></strong>"?</p>
                                                            <p>This action cannot be undone.</p>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form method="POST" action="services.php?package_id=<?php echo $package_id; ?>">
                                                                <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                                                <button type="submit" name="delete_service" class="btn btn-danger">Delete</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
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

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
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
$page_title = "Add New Package";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get pre-selected event if provided
$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;

// Initialize variables
$package_name = '';
$description = '';
$price = '';
$status_message = '';
$status_type = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $event_id = intval($_POST['event_id']);
    $package_name = trim($_POST['package_name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $services = isset($_POST['services']) ? $_POST['services'] : [];
    $service_descriptions = isset($_POST['service_descriptions']) ? $_POST['service_descriptions'] : [];
    
    // Validate inputs
    $errors = [];
    
    if ($event_id <= 0) {
        $errors[] = "Please select an event";
    }
    
    if (empty($package_name)) {
        $errors[] = "Package name is required";
    }
    
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    
    if (empty($price) || !is_numeric($price) || $price <= 0) {
        $errors[] = "Please enter a valid price";
    }
    
    if (empty($services)) {
        $errors[] = "At least one service is required";
    }
    
    // If no errors, insert package
    if (empty($errors)) {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Insert package
            $sql = "INSERT INTO packages (event_id, package_name, description, price) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("issd", $event_id, $package_name, $description, $price);
            
            if ($stmt->execute()) {
                $package_id = $stmt->insert_id;
                
                // Insert services
                $sql_service = "INSERT INTO services (package_id, service_name, description) VALUES (?, ?, ?)";
                $stmt_service = $conn->prepare($sql_service);
                
                for ($i = 0; $i < count($services); $i++) {
                    $service_name = trim($services[$i]);
                    $service_description = isset($service_descriptions[$i]) ? trim($service_descriptions[$i]) : '';
                    
                    if (!empty($service_name)) {
                        $stmt_service->bind_param("iss", $package_id, $service_name, $service_description);
                        $stmt_service->execute();
                    }
                }
                
                // Commit transaction
                $conn->commit();
                
                // Redirect to packages page
                header("Location: packages.php?status=added&event_id=" . $event_id);
                exit;
            } else {
                throw new Exception("Error inserting package: " . $stmt->error);
            }
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $status_message = $e->getMessage();
            $status_type = "danger";
        }
    } else {
        $status_message = "Please fix the following errors: <ul>";
        foreach ($errors as $error) {
            $status_message .= "<li>" . $error . "</li>";
        }
        $status_message .= "</ul>";
        $status_type = "danger";
    }
}

// Get all events for dropdown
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

<!-- Add Package Page -->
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
                <h1 class="h2">Add New Package</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="packages.php<?php echo $event_id ? '?event_id=' . $event_id : ''; ?>" class="btn btn-sm btn-secondary">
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
            
            <!-- Add Package Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="add_package.php">
                        <div class="mb-3">
                            <label for="event_id" class="form-label">Event *</label>
                            <select class="form-select" id="event_id" name="event_id" required>
                                <option value="">Select Event</option>
                                <?php foreach($events as $event): ?>
                                <option value="<?php echo $event['id']; ?>" <?php echo $event_id == $event['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($event['event_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="package_name" class="form-label">Package Name *</label>
                            <input type="text" class="form-control" id="package_name" name="package_name" value="<?php echo htmlspecialchars($package_name); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required><?php echo htmlspecialchars($description); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="price" class="form-label">Price ($) *</label>
                            <input type="number" class="form-control" id="price" name="price" min="0.01" step="0.01" value="<?php echo htmlspecialchars($price); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Services *</label>
                            <p class="form-text">Add at least one service included in this package.</p>
                            
                            <div id="services-container">
                                <div class="service-item mb-3 border p-3 rounded">
                                    <div class="mb-2">
                                        <label class="form-label">Service Name *</label>
                                        <input type="text" class="form-control" name="services[]" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Description (Optional)</label>
                                        <textarea class="form-control" name="service_descriptions[]" rows="2"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="button" class="btn btn-sm btn-secondary" id="add-service">
                                <i class="fas fa-plus me-1"></i> Add Another Service
                            </button>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Create Package
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Adding Services -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const addServiceButton = document.getElementById('add-service');
    const servicesContainer = document.getElementById('services-container');
    
    addServiceButton.addEventListener('click', function() {
        const serviceItem = document.createElement('div');
        serviceItem.className = 'service-item mb-3 border p-3 rounded';
        
        serviceItem.innerHTML = `
            <div class="d-flex justify-content-between mb-2">
                <h6 class="mb-0">Additional Service</h6>
                <button type="button" class="btn btn-sm btn-danger remove-service">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
            <div class="mb-2">
                <label class="form-label">Service Name *</label>
                <input type="text" class="form-control" name="services[]" required>
            </div>
            <div>
                <label class="form-label">Description (Optional)</label>
                <textarea class="form-control" name="service_descriptions[]" rows="2"></textarea>
            </div>
        `;
        
        servicesContainer.appendChild(serviceItem);
        
        // Add remove functionality
        const removeButtons = document.querySelectorAll('.remove-service');
        removeButtons.forEach(button => {
            button.addEventListener('click', function() {
                this.closest('.service-item').remove();
            });
        });
    });
});
</script>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
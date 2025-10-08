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
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: packages.php");
    exit;
}

$package_id = intval($_GET['id']);

// Page title
$page_title = "Edit Package";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Get package details
$sql = "SELECT p.*, e.event_name FROM packages p 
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

// Get services for this package
$sql_services = "SELECT * FROM services WHERE package_id = ?";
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

// Initialize variables
$package_name = $package['package_name'];
$description = $package['description'];
$price = $package['price'];
$event_id = $package['event_id'];
$status_message = '';
$status_type = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $package_name = trim($_POST['package_name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $existing_services = isset($_POST['existing_services']) ? $_POST['existing_services'] : [];
    $existing_descriptions = isset($_POST['existing_descriptions']) ? $_POST['existing_descriptions'] : [];
    $new_services = isset($_POST['new_services']) ? $_POST['new_services'] : [];
    $new_descriptions = isset($_POST['new_descriptions']) ? $_POST['new_descriptions'] : [];
    $deleted_services = isset($_POST['deleted_services']) ? $_POST['deleted_services'] : [];
    
    // Validate inputs
    $errors = [];
    
    if (empty($package_name)) {
        $errors[] = "Package name is required";
    }
    
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    
    if (empty($price) || !is_numeric($price) || $price <= 0) {
        $errors[] = "Please enter a valid price";
    }
    
    if (empty($existing_services) && empty($new_services)) {
        $errors[] = "At least one service is required";
    }
    
    // If no errors, update package
    if (empty($errors)) {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Update package
            $sql = "UPDATE packages SET package_name = ?, description = ?, price = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdi", $package_name, $description, $price, $package_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating package: " . $stmt->error);
            }
            
            // Update existing services
            $sql_update_service = "UPDATE services SET service_name = ?, description = ? WHERE id = ?";
            $stmt_update_service = $conn->prepare($sql_update_service);
            
            for ($i = 0; $i < count($existing_services); $i++) {
                if (isset($_POST['service_id'][$i])) {
                    $service_id = intval($_POST['service_id'][$i]);
                    $service_name = trim($existing_services[$i]);
                    $service_description = isset($existing_descriptions[$i]) ? trim($existing_descriptions[$i]) : '';
                    
                    if (!empty($service_name) && !in_array($service_id, $deleted_services)) {
                        $stmt_update_service->bind_param("ssi", $service_name, $service_description, $service_id);
                        if (!$stmt_update_service->execute()) {
                            throw new Exception("Error updating service: " . $stmt_update_service->error);
                        }
                    }
                }
            }
            
            // Delete services marked for deletion
            if (!empty($deleted_services)) {
                $placeholders = str_repeat('?,', count($deleted_services) - 1) . '?';
                $sql_delete = "DELETE FROM services WHERE id IN ($placeholders)";
                $stmt_delete = $conn->prepare($sql_delete);
                
                $types = str_repeat('i', count($deleted_services));
                $stmt_delete->bind_param($types, ...$deleted_services);
                
                if (!$stmt_delete->execute()) {
                    throw new Exception("Error deleting services: " . $stmt_delete->error);
                }
            }
            
            // Add new services
            if (!empty($new_services)) {
                $sql_add_service = "INSERT INTO services (package_id, service_name, description) VALUES (?, ?, ?)";
                $stmt_add_service = $conn->prepare($sql_add_service);
                
                for ($i = 0; $i < count($new_services); $i++) {
                    $service_name = trim($new_services[$i]);
                    $service_description = isset($new_descriptions[$i]) ? trim($new_descriptions[$i]) : '';
                    
                    if (!empty($service_name)) {
                        $stmt_add_service->bind_param("iss", $package_id, $service_name, $service_description);
                        if (!$stmt_add_service->execute()) {
                            throw new Exception("Error adding new service: " . $stmt_add_service->error);
                        }
                    }
                }
            }
            
            // Commit transaction
            $conn->commit();
            
            $status_message = "Package updated successfully";
            $status_type = "success";
            
            // Refresh services list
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

<!-- Edit Package Page -->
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
                <h1 class="h2">Edit Package: <?php echo htmlspecialchars($package_name); ?></h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="packages.php?event_id=<?php echo $event_id; ?>" class="btn btn-sm btn-secondary">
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
            
            <!-- Edit Package Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="edit_package.php?id=<?php echo $package_id; ?>" id="edit-package-form">
                        <div class="mb-3">
                            <label for="event_name" class="form-label">Event</label>
                            <input type="text" class="form-control" id="event_name" value="<?php echo htmlspecialchars($package['event_name']); ?>" disabled>
                            <div class="form-text">To change the event, you need to create a new package.</div>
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
                            <p class="form-text">Edit existing services or add new ones. At least one service is required.</p>
                            
                            <!-- Existing Services -->
                            <div id="existing-services-container">
                                <?php foreach ($services as $service): ?>
                                <div class="service-item mb-3 border p-3 rounded">
                                    <div class="d-flex justify-content-between mb-2">
                                        <h6 class="mb-0">Service #<?php echo $service['id']; ?></h6>
                                        <div class="form-check">
                                            <input class="form-check-input delete-service-check" type="checkbox" value="<?php echo $service['id']; ?>" id="delete-service-<?php echo $service['id']; ?>" name="deleted_services[]">
                                            <label class="form-check-label text-danger" for="delete-service-<?php echo $service['id']; ?>">
                                                Delete
                                            </label>
                                        </div>
                                    </div>
                                    <input type="hidden" name="service_id[]" value="<?php echo $service['id']; ?>">
                                    <div class="mb-2">
                                        <label class="form-label">Service Name *</label>
                                        <input type="text" class="form-control existing-service" name="existing_services[]" value="<?php echo htmlspecialchars($service['service_name']); ?>" required>
                                    </div>
                                    <div>
                                        <label class="form-label">Description (Optional)</label>
                                        <textarea class="form-control" name="existing_descriptions[]" rows="2"><?php echo htmlspecialchars($service['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- New Services -->
                            <div id="new-services-container"></div>
                            
                            <button type="button" class="btn btn-sm btn-secondary" id="add-service">
                                <i class="fas fa-plus me-1"></i> Add New Service
                            </button>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Managing Services -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const addServiceButton = document.getElementById('add-service');
    const newServicesContainer = document.getElementById('new-services-container');
    const form = document.getElementById('edit-package-form');
    const deleteCheckboxes = document.querySelectorAll('.delete-service-check');
    
    // Add new service field
    addServiceButton.addEventListener('click', function() {
        const serviceItem = document.createElement('div');
        serviceItem.className = 'service-item mb-3 border p-3 rounded';
        
        serviceItem.innerHTML = `
            <div class="d-flex justify-content-between mb-2">
                <h6 class="mb-0">New Service</h6>
                <button type="button" class="btn btn-sm btn-danger remove-service">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
            <div class="mb-2">
                <label class="form-label">Service Name *</label>
                <input type="text" class="form-control" name="new_services[]" required>
            </div>
            <div>
                <label class="form-label">Description (Optional)</label>
                <textarea class="form-control" name="new_descriptions[]" rows="2"></textarea>
            </div>
        `;
        
        newServicesContainer.appendChild(serviceItem);
        
        // Add remove functionality
        const removeButtons = document.querySelectorAll('.remove-service');
        removeButtons.forEach(button => {
            button.addEventListener('click', function() {
                this.closest('.service-item').remove();
            });
        });
    });
    
    // Handle delete checkboxes
    deleteCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const serviceItem = this.closest('.service-item');
            const nameInput = serviceItem.querySelector('.existing-service');
            
            if (this.checked) {
                nameInput.disabled = true;
                serviceItem.style.opacity = '0.6';
            } else {
                nameInput.disabled = false;
                serviceItem.style.opacity = '1';
            }
        });
    });
    
    // Form validation
    form.addEventListener('submit', function(e) {
        const allServices = document.querySelectorAll('input[name="existing_services[]"]:not(:disabled), input[name="new_services[]"]');
        let hasValidService = false;
        
        for (let i = 0; i < allServices.length; i++) {
            if (allServices[i].value.trim() !== '') {
                hasValidService = true;
                break;
            }
        }
        
        if (!hasValidService) {
            e.preventDefault();
            alert('At least one service is required for the package.');
        }
    });
});
</script>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
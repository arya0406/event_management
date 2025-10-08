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
$page_title = "Add New Event";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Initialize variables
$event_name = '';
$description = '';
$status_message = '';
$status_type = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $event_name = trim($_POST['event_name']);
    $description = trim($_POST['description']);
    
    // Validate inputs
    $errors = [];
    
    if (empty($event_name)) {
        $errors[] = "Event name is required";
    }
    
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    
    // Check if file is uploaded
    if (!isset($_FILES['event_image']) || $_FILES['event_image']['error'] == UPLOAD_ERR_NO_FILE) {
        $errors[] = "Event image is required";
    } else {
        $file = $_FILES['event_image'];
        
        // Validate file
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = "Only JPG, JPEG, and PNG files are allowed";
        }
        
        if ($file['size'] > $max_size) {
            $errors[] = "File size must be less than 2MB";
        }
    }
    
    // If no errors, insert event
    if (empty($errors)) {
        // Upload image
        $upload_dir = "../images/";
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('event_') . '.' . $file_extension;
        $upload_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            // Insert event
            $sql = "INSERT INTO events (event_name, description, image) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $event_name, $description, $file_name);
            
            if ($stmt->execute()) {
                // Redirect to events page
                header("Location: events.php?status=added");
                exit;
            } else {
                $status_message = "Error adding event: " . $stmt->error;
                $status_type = "danger";
                
                // Delete the uploaded file if event insertion failed
                if (file_exists($upload_path)) {
                    unlink($upload_path);
                }
            }
            
            $stmt->close();
        } else {
            $status_message = "Error uploading file";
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

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Add Event Page -->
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
                <h1 class="h2">Add New Event</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="events.php" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Events
                    </a>
                </div>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <!-- Add Event Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="add_event.php" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="event_name" class="form-label">Event Name *</label>
                            <input type="text" class="form-control" id="event_name" name="event_name" value="<?php echo htmlspecialchars($event_name); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($description); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="event_image" class="form-label">Event Image *</label>
                            <input type="file" class="form-control" id="event_image" name="event_image" accept="image/jpeg, image/png, image/jpg" required>
                            <div class="form-text">Recommended size: 800x600 pixels. Max size: 2MB. Allowed formats: JPG, JPEG, PNG</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Image Preview</label>
                            <div class="border rounded p-2">
                                <img id="image-preview" src="#" alt="Image Preview" style="max-width: 100%; max-height: 300px; display: none;">
                                <div id="no-preview" class="text-center p-5 text-muted">
                                    <i class="fas fa-image fa-3x mb-3"></i>
                                    <p>Select an image to see preview</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Add Event
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for Image Preview -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('event_image');
    const imagePreview = document.getElementById('image-preview');
    const noPreview = document.getElementById('no-preview');
    
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                noPreview.style.display = 'none';
            };
            
            reader.readAsDataURL(this.files[0]);
        } else {
            imagePreview.style.display = 'none';
            noPreview.style.display = 'block';
        }
    });
});
</script>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
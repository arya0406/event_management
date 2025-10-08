<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin')
{
    header("Location: ../login.php");
    exit;
}

// Page title
$page_title = "Manage Users";
$active_page = "admin";
$is_admin_page = true;

// Include database connection
require_once '../includes/db_connection.php';

// Handle user status update
$status_message = '';
$status_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['user_id']);
        
        // Check if user has bookings
        $sql_check = "SELECT COUNT(*) as count FROM bookings WHERE user_id = ?";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $row_check = $result_check->fetch_assoc();
        
        if ($row_check['count'] > 0) {
            $status_message = "Cannot delete user. This user has active bookings.";
            $status_type = "danger";
        } else {
            // Delete the user
            $sql_delete = "DELETE FROM users WHERE id = ? AND type = 'user'";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("i", $user_id);
            
            if ($stmt_delete->execute()) {
                $status_message = "User deleted successfully.";
                $status_type = "success";
            } else {
                $status_message = "Error deleting user: " . $stmt_delete->error;
                $status_type = "danger";
            }
            
            $stmt_delete->close();
        }
        
        $stmt_check->close();
    }
    
    if (isset($_POST['update_type'])) {
        $user_id = intval($_POST['user_id']);
        $new_type = $_POST['user_type'];
        
        // Validate type
        if (in_array($new_type, ['user', 'admin'])) {
            // Update user type
            $sql_update = "UPDATE users SET type = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $new_type, $user_id);
            
            if ($stmt_update->execute()) {
                $status_message = "User type updated successfully.";
                $status_type = "success";
            } else {
                $status_message = "Error updating user type: " . $stmt_update->error;
                $status_type = "danger";
            }
            
            $stmt_update->close();
        }
    }
}

// Get filter parameters
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build WHERE clause
$where_clause = "";
$params = [];
$types = "";

        if ($filter_type === 'admin') {
    $where_clause = "WHERE type = 'admin'";
} elseif ($filter_type === 'user') {
    $where_clause = "WHERE type = 'user'";
}if (!empty($search)) {
    $search_term = "%$search%";
    if (empty($where_clause)) {
        $where_clause = "WHERE (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR mobile_number LIKE ?)";
    } else {
        $where_clause .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR mobile_number LIKE ?)";
    }
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $types .= "ssss";
}

// Get all users
$sql = "SELECT * FROM users $where_clause ORDER BY id DESC";
$stmt = null;

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

$users = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

if ($stmt) {
    $stmt->close();
}

$conn->close();

// Include header
include '../includes/header.php';
?>

<!-- Admin Users Page -->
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
                <h1 class="h2">Manage Users</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="users.php" class="btn <?php echo $filter_type == '' ? 'btn-primary' : 'btn-outline-secondary'; ?>">All Users</a>
                        <a href="users.php?type=admin" class="btn <?php echo $filter_type == 'admin' ? 'btn-primary' : 'btn-outline-secondary'; ?>">Admins</a>
                        <a href="users.php?type=user" class="btn <?php echo $filter_type == 'user' ? 'btn-primary' : 'btn-outline-secondary'; ?>">Customers</a>
                    </div>
                </div>
            </div>
            
            <?php if ($status_message): ?>
            <div class="alert alert-<?php echo $status_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $status_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>
            
            <!-- Search Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="users.php" class="row g-3 align-items-center">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" name="search" placeholder="Search by name, email or phone..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <?php if ($filter_type): ?>
                            <input type="hidden" name="type" value="<?php echo htmlspecialchars($filter_type); ?>">
                        <?php endif; ?>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">Search</button>
                            <?php if (!empty($search) || !empty($filter_type)): ?>
                                <a href="users.php" class="btn btn-secondary">Clear Filters</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Location</th>
                                    <th>Type</th>
                                    <th>Registered On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">No users found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['mobile_number']); ?></td>
                                        <td><?php echo htmlspecialchars($user['city'] . ', ' . $user['state']); ?></td>
                                        <td>
                                            <form method="POST" action="users.php<?php echo !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="user_type" id="user-type" class="form-select form-select-sm" onchange="this.form.submit()" <?php echo $user['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                                                    <option value="user" <?php echo $user['type'] == 'user' ? 'selected' : ''; ?>>Customer</option>
                                                    <option value="admin" <?php echo $user['type'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                                <input type="hidden" name="update_type" value="1">
                                            </form>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <a href="user_details.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $user['id']; ?>">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                                
                                                <!-- Delete Modal -->
                                                <div class="modal fade" id="deleteModal<?php echo $user['id']; ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?php echo $user['id']; ?>" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="deleteModalLabel<?php echo $user['id']; ?>">Confirm Delete</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p>Are you sure you want to delete user "<strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>"?</p>
                                                                <p>This action cannot be undone.</p>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <form method="POST" action="users.php<?php echo !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''; ?>">
                                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                                    <button type="submit" name="delete_user" class="btn btn-danger">Delete</button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include '../includes/footer.php'; ?>
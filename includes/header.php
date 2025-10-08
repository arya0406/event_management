<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$logged_in = isset($_SESSION['user_id']) ? true : false;
$user_name = $logged_in ? $_SESSION['first_name'] : '';
$is_admin = $logged_in && isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - Event Management' : 'Event Management System'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../css/style.css' : 'css/style.css'; ?>">
</head>
<body>

<!-- Toast notification for welcome message -->
<?php if (isset($_SESSION['welcome_message'])): ?>
<div class="toast-container">
    <div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header bg-primary text-white">
            <strong class="me-auto">Welcome</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            Welcome <?php echo htmlspecialchars($_SESSION['first_name']); ?>!
        </div>
    </div>
</div>

<?php 
// Clear the welcome message after showing it
unset($_SESSION['welcome_message']); 
endif; 
?>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../index.php' : 'index.php'; ?>">Event Management</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($active_page) && $active_page == 'home' ? 'active' : ''; ?>" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../index.php' : 'index.php'; ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($active_page) && $active_page == 'events' ? 'active' : ''; ?>" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../events.php' : 'events.php'; ?>">Events</a>
                </li>
                
                <?php if ($logged_in): ?>
                    <?php if ($is_admin): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo isset($active_page) && $active_page == 'admin' ? 'active' : ''; ?>" href="<?php echo isset($is_admin_page) && $is_admin_page ? 'index.php' : 'admin/index.php'; ?>">Admin Dashboard</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo isset($active_page) && $active_page == 'dashboard' ? 'active' : ''; ?>" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../dashboard.php' : 'dashboard.php'; ?>">My Dashboard</a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../logout.php' : 'logout.php'; ?>">Logout</a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-light">Hello, <?php echo htmlspecialchars($user_name); ?></span>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo isset($active_page) && $active_page == 'login' ? 'active' : ''; ?>" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../login.php' : 'login.php'; ?>">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo isset($active_page) && $active_page == 'register' ? 'active' : ''; ?>" href="<?php echo isset($is_admin_page) && $is_admin_page ? '../register.php' : 'register.php'; ?>">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
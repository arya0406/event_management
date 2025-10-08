<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if event ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: events.php");
    exit;
}

$event_id = intval($_GET['id']);

// Include database connection
require_once 'includes/db_connection.php';

// Get event details
$sql = "SELECT * FROM events WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if event exists
if ($result->num_rows === 0) {
    header("Location: events.php");
    exit;
}

$event = $result->fetch_assoc();
$stmt->close();

// Get packages for this event
$sql_packages = "SELECT * FROM packages WHERE event_id = ?";
$stmt_packages = $conn->prepare($sql_packages);
$stmt_packages->bind_param("i", $event_id);
$stmt_packages->execute();
$packages_result = $stmt_packages->get_result();
$packages = [];

if ($packages_result->num_rows > 0) {
    while($row = $packages_result->fetch_assoc()) {
        $packages[] = $row;
    }
}

$stmt_packages->close();
$conn->close();

// Page title
$page_title = $event['event_name'];
$active_page = "events";

// Include header
include 'includes/header.php';
?>

<!-- Event Details Section -->
<div class="container py-5">
    <div class="row">
        <div class="col-lg-6">
            <img src="images/<?php echo htmlspecialchars($event['image']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($event['event_name']); ?>">
        </div>
        <div class="col-lg-6">
            <h1><?php echo htmlspecialchars($event['event_name']); ?></h1>
            <p class="lead"><?php echo htmlspecialchars($event['description']); ?></p>
            
            <div class="mt-4">
                <h4>What We Offer:</h4>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item">Professional event planning and coordination</li>
                    <li class="list-group-item">Customized decoration packages</li>
                    <li class="list-group-item">Catering services with diverse menu options</li>
                    <li class="list-group-item">Photography and videography services</li>
                    <li class="list-group-item">Venue selection assistance</li>
                </ul>
            </div>
            
            <div class="mt-4">
                <a href="book_event.php?id=<?php echo $event_id; ?>" class="btn btn-primary btn-lg">Book Now</a>
            </div>
        </div>
    </div>
    
    <!-- Packages Section -->
    <div class="mt-5">
        <h2 class="section-title">Our Packages</h2>
        <p class="text-center mb-5">Choose the package that best suits your needs and budget.</p>
        
        <div class="row">
            <?php foreach ($packages as $package): ?>
            <div class="col-md-4 mb-4">
                <div class="card package-card h-100">
                    <div class="package-header">
                        <h3><?php echo htmlspecialchars($package['package_name']); ?></h3>
                        <div class="package-price">$<?php echo number_format($package['price'], 2); ?></div>
                    </div>
                    <div class="package-features">
                        <p><?php echo htmlspecialchars($package['description']); ?></p>
                        
                        <?php
                        // Get services for this package
                        require_once 'includes/db_connection.php';
                        $sql_services = "SELECT * FROM services WHERE package_id = ?";
                        $stmt_services = $conn->prepare($sql_services);
                        $stmt_services->bind_param("i", $package['id']);
                        $stmt_services->execute();
                        $services_result = $stmt_services->get_result();
                        ?>
                        
                        <h5>Services Included:</h5>
                        <ul>
                            <?php if ($services_result->num_rows > 0): ?>
                                <?php while($service = $services_result->fetch_assoc()): ?>
                                    <li><?php echo htmlspecialchars($service['service_name']); ?></li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li>Basic services included</li>
                            <?php endif; ?>
                        </ul>
                        
                        <?php
                        $stmt_services->close();
                        $conn->close();
                        ?>
                    </div>
                    <div class="package-footer">
                        <a href="book_event.php?id=<?php echo $event_id; ?>&package=<?php echo $package['id']; ?>" class="btn btn-primary">Select Package</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
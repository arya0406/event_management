<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Page title
$page_title = "Events";
$active_page = "events";

// Include database connection
require_once 'includes/db_connection.php';

// Get all events
$sql = "SELECT * FROM events";
$result = $conn->query($sql);
$events = [];

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

$conn->close();

// Include header
include 'includes/header.php';
?>

<!-- Events Banner -->
<section class="py-5 bg-light">
    <div class="container text-center">
        <h1>Our Events</h1>
        <p class="lead">Discover our wide range of event management services</p>
    </div>
</section>

<!-- Events Listing -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <?php foreach ($events as $event): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <img src="images/<?php echo htmlspecialchars($event['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($event['event_name']); ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($event['description']); ?></p>
                    </div>
                    <div class="card-footer bg-transparent border-top-0">
                        <a href="event_details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">View Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-5 bg-primary text-white">
    <div class="container text-center">
        <h2>Ready to Create Unforgettable Memories?</h2>
        <p class="lead">Let us help you plan your perfect event today!</p>
        <a href="contact.php" class="btn btn-light btn-lg mt-3">Contact Us</a>
    </div>
</section>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Page title
$page_title = "Home";
$active_page = "home";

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

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row">
            <div class="col-md-12 text-center">
                <h1>Plan Your Perfect Event</h1>
                <p class="lead">We specialize in making your special moments unforgettable.</p>
                <a href="events.php" class="btn btn-primary btn-lg mt-4">Explore Events</a>
            </div>
        </div>
    </div>
</section>

<!-- Events Section -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title">Our Event Services</h2>
        <p class="text-center mb-5">We offer a wide range of event management services tailored to your needs.</p>
        
        <div class="row">
            <?php foreach ($events as $event): ?>
            <div class="col-md-4">
                <div class="card mb-4">
                    <img src="images/<?php echo htmlspecialchars($event['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($event['event_name']); ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($event['description']); ?></p>
                        <a href="event_details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">View Details</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="section-title">Why Choose Us</h2>
        <p class="text-center mb-5">We are dedicated to providing exceptional event planning services.</p>
        
        <div class="row">
            <div class="col-md-4">
                <div class="feature-box">
                    <i class="fas fa-calendar-check"></i>
                    <h4>Experienced Team</h4>
                    <p>Our team of event planners has years of experience in organizing successful events.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-box">
                    <i class="fas fa-star"></i>
                    <h4>Custom Packages</h4>
                    <p>We offer customizable event packages to suit your budget and preferences.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-box">
                    <i class="fas fa-hands-helping"></i>
                    <h4>24/7 Support</h4>
                    <p>Our dedicated support team is available round the clock to assist you.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5">
    <div class="container">
        <h2 class="section-title">What Our Clients Say</h2>
        <p class="text-center mb-5">We take pride in our service and the satisfaction of our clients.</p>
        
        <div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <div class="row justify-content-center">
                        <div class="col-md-8 text-center">
                            <p class="lead">"They made our wedding day absolutely perfect! The team was professional and took care of everything. Highly recommended!"</p>
                            <p class="fw-bold mt-3">- John & Sarah</p>
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="row justify-content-center">
                        <div class="col-md-8 text-center">
                            <p class="lead">"The corporate event was flawlessly executed. Our clients were impressed with the attention to detail and professional service."</p>
                            <p class="fw-bold mt-3">- Michael Thompson, CEO</p>
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="row justify-content-center">
                        <div class="col-md-8 text-center">
                            <p class="lead">"My daughter's baby shower was beautiful beyond words. The decorations and arrangements exceeded our expectations."</p>
                            <p class="fw-bold mt-3">- Patricia Wilson</p>
                        </div>
                    </div>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#testimonialCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#testimonialCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5 bg-primary text-white">
    <div class="container text-center">
        <h2>Ready to Plan Your Event?</h2>
        <p class="lead">Contact us today to get started with your event planning.</p>
        <a href="contact.php" class="btn btn-light btn-lg mt-3">Contact Us</a>
    </div>
</section>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
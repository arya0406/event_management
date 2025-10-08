<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page with return URL
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Check if event ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: events.php");
    exit;
}

$event_id = intval($_GET['id']);
$package_id = isset($_GET['package']) ? intval($_GET['package']) : null;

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

// Process form submission
$booking_date = '';
$errors = [];
$success = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate date
    if (empty($_POST['booking_date'])) {
        $errors['booking_date'] = "Booking date is required";
    } else {
        $booking_date = trim($_POST['booking_date']);
        $selected_date = new DateTime($booking_date);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if ($selected_date < $today) {
            $errors['booking_date'] = "Please select a future date";
        } else {
            // Check date availability
            $sql_check = "SELECT id FROM bookings WHERE booking_date = ? AND status != 'cancelled'";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("s", $booking_date);
            $stmt_check->execute();
            $check_result = $stmt_check->get_result();
            
            if ($check_result->num_rows > 0) {
                $errors['booking_date'] = "Sorry, this date is already booked";
            }
            
            $stmt_check->close();
        }
    }
    
    // Validate package
    if (empty($_POST['package_id'])) {
        $errors['package_id'] = "Please select a package";
    } else {
        $package_id = intval($_POST['package_id']);
        
        // Verify package belongs to this event
        $sql_verify = "SELECT id FROM packages WHERE id = ? AND event_id = ?";
        $stmt_verify = $conn->prepare($sql_verify);
        $stmt_verify->bind_param("ii", $package_id, $event_id);
        $stmt_verify->execute();
        $verify_result = $stmt_verify->get_result();
        
        if ($verify_result->num_rows === 0) {
            $errors['package_id'] = "Invalid package selected";
        }
        
        $stmt_verify->close();
    }
    
    // If no errors, create booking
    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];
        $status = 'pending';
        
        // Insert booking
        $sql_book = "INSERT INTO bookings (user_id, event_id, package_id, booking_date, status) 
                     VALUES (?, ?, ?, ?, ?)";
        
        $stmt_book = $conn->prepare($sql_book);
        $stmt_book->bind_param("iiiss", $user_id, $event_id, $package_id, $booking_date, $status);
        
        if ($stmt_book->execute()) {
            $success = true;
            $booking_id = $stmt_book->insert_id;
            
            // Reset form
            $booking_date = '';
            $package_id = null;
        } else {
            $errors['general'] = "Error creating booking: " . $stmt_book->error;
        }
        
        $stmt_book->close();
    }
}

// Page title
$page_title = "Book Event - " . $event['event_name'];
$active_page = "events";

// Include header
include 'includes/header.php';
?>

<!-- Booking Section -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="form-container">
                <h2 class="text-center mb-4">Book <?php echo htmlspecialchars($event['event_name']); ?></h2>
                
                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> Your booking has been created. Our team will contact you shortly to confirm the details.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                
                <div class="text-center my-4">
                    <a href="dashboard.php" class="btn btn-primary">View My Bookings</a>
                    <a href="events.php" class="btn btn-outline-primary ms-2">Explore More Events</a>
                </div>
                <?php else: ?>
                
                <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $errors['general']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <form action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="event_id" id="event_id" value="<?php echo $event_id; ?>">
                    
                    <!-- Event Details -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <img src="images/<?php echo htmlspecialchars($event['image']); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($event['event_name']); ?>">
                        </div>
                        <div class="col-md-8">
                            <h3><?php echo htmlspecialchars($event['event_name']); ?></h3>
                            <p><?php echo htmlspecialchars($event['description']); ?></p>
                        </div>
                    </div>
                    
                    <!-- Package Selection -->
                    <div class="mb-4">
                        <h4>Select Package</h4>
                        <div class="row">
                            <?php foreach ($packages as $pkg): ?>
                            <div class="col-md-4 mb-3">
                                <div class="card package-select <?php echo ($package_id == $pkg['id']) ? 'border-primary selected-package' : ''; ?>" 
                                     data-package-id="<?php echo $pkg['id']; ?>"
                                     data-package-name="<?php echo htmlspecialchars($pkg['package_name']); ?>"
                                     data-package-price="$<?php echo number_format($pkg['price'], 2); ?>">
                                    <div class="card-body text-center">
                                        <h5 class="card-title"><?php echo htmlspecialchars($pkg['package_name']); ?></h5>
                                        <h6 class="card-subtitle mb-2 text-muted">$<?php echo number_format($pkg['price'], 2); ?></h6>
                                        <p class="card-text small"><?php echo htmlspecialchars($pkg['description']); ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <input type="hidden" name="package_id" id="selected_package_id" value="<?php echo $package_id; ?>">
                        
                        <?php if (isset($errors['package_id'])): ?>
                        <div class="text-danger"><?php echo $errors['package_id']; ?></div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info mt-3">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-info-circle fa-2x"></i>
                                </div>
                                <div>
                                    <strong>Selected Package:</strong> <span id="selected-package-name"><?php echo $package_id ? "Package Selected" : "No package selected"; ?></span><br>
                                    <strong>Price:</strong> <span id="selected-package-price"><?php echo $package_id ? "Price included" : "-"; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Date Selection -->
                    <div class="mb-4">
                        <h4>Select Date</h4>
                        <div class="mb-3">
                            <label for="booking_date" class="form-label">Event Date</label>
                            <input type="date" class="form-control <?php echo isset($errors['booking_date']) ? 'is-invalid' : ''; ?>" 
                                   id="booking_date" name="booking_date" value="<?php echo htmlspecialchars($booking_date); ?>" required>
                            
                            <?php if (isset($errors['booking_date'])): ?>
                            <div class="invalid-feedback"><?php echo $errors['booking_date']; ?></div>
                            <?php else: ?>
                            <div class="invalid-feedback" id="date-feedback"></div>
                            <?php endif; ?>
                            
                            <div class="form-text">Please select your preferred event date. Only one event is allowed per day.</div>
                            <div id="date-availability" class="mt-2" style="display: none;"></div>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">terms and conditions</a>
                            </label>
                            <div class="invalid-feedback">
                                You must agree to the terms and conditions.
                            </div>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-lg" id="booking-submit">Book Now</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Terms and Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6>Booking Terms</h6>
                <p>By booking an event with us, you agree to the following terms and conditions:</p>
                <ul>
                    <li>A 25% non-refundable deposit is required to confirm your booking.</li>
                    <li>Full payment must be made at least 14 days before the event date.</li>
                    <li>Cancellations made less than 14 days before the event date are not eligible for refunds.</li>
                    <li>Rescheduling is subject to availability and must be requested at least 7 days in advance.</li>
                    <li>We reserve the right to use photos from your event for promotional purposes unless specified otherwise in writing.</li>
                </ul>
                
                <h6>Event Day Rules</h6>
                <p>On the day of the event:</p>
                <ul>
                    <li>Our team will arrive approximately 2-3 hours before the scheduled start time.</li>
                    <li>Any damages to equipment or property caused by attendees will be the client's responsibility.</li>
                    <li>The client must provide necessary access to the venue for setup and teardown.</li>
                    <li>Additional hours beyond the agreed time will incur extra charges.</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
            </div>
        </div>
    </div>
</div>

<!-- Include footer -->
<?php include 'includes/footer.php'; ?>
<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set headers for JSON response
header('Content-Type: application/json');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

// Check if required parameters are provided
if (!isset($_POST['date']) || empty($_POST['date'])) {
    echo json_encode(['error' => 'Date parameter is required']);
    exit;
}

$booking_date = trim($_POST['date']);

// Validate date format
if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $booking_date)) {
    echo json_encode(['error' => 'Invalid date format']);
    exit;
}

// Check if date is in the past
$selected_date = new DateTime($booking_date);
$today = new DateTime();
$today->setTime(0, 0, 0);

if ($selected_date < $today) {
    echo json_encode(['error' => 'Date cannot be in the past', 'available' => false]);
    exit;
}

// Include database connection
require_once 'includes/db_connection.php';

// Check date availability
$sql = "SELECT id FROM bookings WHERE booking_date = ? AND status != 'cancelled'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $booking_date);
$stmt->execute();
$result = $stmt->get_result();

// If result has rows, date is not available
$available = $result->num_rows === 0;

$stmt->close();
$conn->close();

// Return response
echo json_encode([
    'date' => $booking_date,
    'available' => $available
]);
exit;
?>
<?php
/**
 * Debug Test - Check-in functionality
 */

require_once 'config/database.php';
requireLogin();

echo "<h1>Debug Test - Check-in</h1>";

echo "<h2>POST Data:</h2>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

echo "<h2>Session Data:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = $_POST['booking_id'] ?? 0;
    
    echo "<h2>Action: $action, Booking ID: $bookingId</h2>";
    
    try {
        if ($action === 'checkin' && $bookingId > 0) {
            // Get booking details
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            
            echo "<h2>Booking Found:</h2>";
            echo "<pre>";
            print_r($booking);
            echo "</pre>";
            
            if ($booking && $booking['booking_status'] === 'confirmed') {
                // Update booking
                $update = $pdo->prepare("UPDATE bookings SET booking_status = 'checked_in', checked_in_at = NOW() WHERE booking_id = ?");
                $result = $update->execute([$bookingId]);
                
                echo "<h2>Update Result: " . ($result ? 'SUCCESS' : 'FAILED') . "</h2>";
                
                // Update room status
                $updateRoom = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?");
                $updateRoom->execute([$booking['room_id']]);
                
                echo "<p>Guest checked in successfully!</p>";
            } else {
                echo "<p>Booking not found or not in confirmed status!</p>";
            }
        }
    } catch (PDOException $e) {
        echo "<p>Error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>No POST request</p>";
}

// Show current bookings
echo "<h2>Current Bookings:</h2>";
$stmt = $pdo->query("SELECT booking_id, booking_reference, check_in_date, check_out_date, booking_status, room_id FROM bookings ORDER BY booking_id");
$bookings = $stmt->fetchAll();
echo "<pre>";
print_r($bookings);
echo "</pre>";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Test</title>
</head>
<body>
    <h2>Test Form</h2>
    <form method="POST" action="test_checkin.php">
        <input type="hidden" name="action" value="checkin">
        <input type="hidden" name="booking_id" value="1">
        <button type="submit">Test Check-in Booking 1</button>
    </form>
</body>
</html>

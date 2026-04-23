<?php
/**
 * Direct API Test for Check-in
 */

// Start session
session_start();

// Include database
require_once 'config/database.php';

// Simulate logged in user (for testing)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['username'] = 'admin';
    $_SESSION['full_name'] = 'Admin User';
    $_SESSION['role'] = 'admin';
}

header('Content-Type: application/json');

$bookingId = $_GET['booking_id'] ?? 1;
$action = $_GET['action'] ?? 'checkin';

try {
    if ($action === 'checkin') {
        // Get booking details first
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();
        
        echo json_encode([
            'success' => true, 
            'booking_before' => $booking,
            'message' => 'Found booking'
        ], JSON_PRETTY_PRINT);
        
        if ($booking && $booking['booking_status'] === 'confirmed') {
            // Update booking
            $update = $pdo->prepare("UPDATE bookings SET booking_status = 'checked_in', checked_in_at = NOW() WHERE booking_id = ?");
            $result = $update->execute([$bookingId]);
            
            // Update room
            $updateRoom = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?");
            $updateRoom->execute([$booking['room_id']]);
            
            // Get updated booking
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $updatedBooking = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'update_result' => $result,
                'booking_after' => $updatedBooking,
                'message' => 'Guest checked in successfully!'
            ], JSON_PRETTY_PRINT);
        }
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>

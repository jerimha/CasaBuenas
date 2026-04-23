<?php
/**
 * Setup Script - Add check-in/check-out columns and sample data
 */

require_once 'config/database.php';

try {
    // Add checked_in_at column if it doesn't exist
    $pdo->exec("ALTER TABLE bookings ADD COLUMN checked_in_at TIMESTAMP NULL AFTER booking_status");
    echo "Added checked_in_at column\n";
} catch (PDOException $e) {
    // Column might already exist
    echo "checked_in_at: " . $e->getMessage() . "\n";
}

try {
    // Add checked_out_at column if it doesn't exist  
    $pdo->exec("ALTER TABLE bookings ADD COLUMN checked_out_at TIMESTAMP NULL AFTER checked_in_at");
    echo "Added checked_out_at column\n";
} catch (PDOException $e) {
    // Column might already exist
    echo "checked_out_at: " . $e->getMessage() . "\n";
}

// Update sample bookings to have today's date for testing
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$yesterday = date('Y-m-d', strtotime('-1 day'));

// Update one booking to have today's check-in (for check-in testing)
$stmt = $pdo->prepare("UPDATE bookings SET check_in_date = ? WHERE booking_id = 1");
$stmt->execute([$today]);
echo "Updated booking 1 check-in date to today\n";

// Update another booking to have today's check-out (for check-out testing)
$stmt = $pdo->prepare("UPDATE bookings SET check_in_date = ?, check_out_date = ?, booking_status = 'checked_in' WHERE booking_id = 2");
$stmt->execute([$yesterday, $today]);
echo "Updated booking 2 for today's check-out\n";

echo "\nSetup complete! Now refresh the dashboard.\n";
echo "Booking 1 should appear in Today's Check-ins\n";
echo "Booking 2 should appear in Today's Check-outs\n";

<?php
/**
 * Setup Script: Add booking timestamp columns
 * Run this script once to add checked_in_at and checked_out_at columns
 */

require_once 'config/database.php';

echo "<h1>Booking Timestamps Setup</h1>";

try {
    // Check if columns exist
    $stmt = $pdo->query("DESCRIBE bookings");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Add checked_in_at if not exists
    if (!in_array('checked_in_at', $columns)) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN checked_in_at TIMESTAMP NULL AFTER updated_at");
        echo "<p>✓ Added 'checked_in_at' column</p>";
    } else {
        echo "<p>✓ 'checked_in_at' column already exists</p>";
    }
    
    // Add checked_out_at if not exists
    if (!in_array('checked_out_at', $columns)) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN checked_out_at TIMESTAMP NULL AFTER checked_in_at");
        echo "<p>✓ Added 'checked_out_at' column</p>";
    } else {
        echo "<p>✓ 'checked_out_at' column already exists</p>";
    }
    
    echo "<p>✓ Columns created/verified</p>";
    echo "<h2 style='color: green;'>Setup completed successfully!</h2>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Current System Date/Time:</h3>";
echo "<p>Date: " . date('Y-m-d') . "</p>";
echo "<p>Time: " . date('H:i:s') . "</p>";
echo "<p>DateTime: " . date('Y-m-d H:i:s') . "</p>";
?>


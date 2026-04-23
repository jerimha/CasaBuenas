<?php
/**
 * Debug Check-in Test - Shows all dates
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();

// Get PHP date
$phpToday = date('Y-m-d');
$phpNow = date('Y-m-d H:i:s');

echo "<h1>Debug: Date Comparison</h1>";
echo "<p><strong>PHP date:</strong> $phpToday $phpNow</p>";

// Get MySQL date
try {
    $stmt = $pdo->query("SELECT CURDATE() as mysql_today, NOW() as mysql_now");
    $mysqlDate = $stmt->fetch();
    echo "<p><strong>MySQL date:</strong> " . $_today'] . " " . $mysqlDate['mysqlmysqlDate['mysql_now'] . "</p>";
} catch (Exception $e) {
    echo "<p>MySQL error: " . $e->getMessage() . "</p>";
}

// Handle POST directly without redirect
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = intval($_POST['booking_id'] ?? 0);
    
    try {
        if ($action === 'checkin' && $bookingId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            
            if ($booking && $booking['booking_status'] === 'confirmed') {
                // Update booking
                $pdo->prepare("UPDATE bookings SET booking_status = 'checked_in', checked_in_at = NOW() WHERE booking_id = ?")->execute([$bookingId]);
                
                // Update room
                $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?")->execute([$booking['room_id']]);
                
                $message = "SUCCESS: Guest checked in!";
            } else {
                $message = "ERROR: Booking not found or not confirmed";
            }
        }
    } catch (PDOException $e) {
        $message = "ERROR: " . $e->getMessage();
    }
}

// Use PHP's date for queries
$today = $phpToday;

// Get ALL bookings to see what's available
echo "<h2>All Bookings:</h2>";
$stmt = $pdo->query("
    SELECT b.booking_id, b.check_in_date, b.check_out_date, b.booking_status, 
           g.first_name, g.last_name, r.room_number
    FROM bookings b
    LEFT JOIN guests g ON b.guest_id = g.guest_id
    LEFT JOIN rooms r ON b.room_id = r.room_id
    ORDER BY b.booking_id DESC
    LIMIT 5
");
$allBookings = $stmt->fetchAll();

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Guest</th><th>Room</th><th>Check In</th><th>Check Out</th><th>Status</th><th>Matches Today?</th></tr>";
foreach ($allBookings as $b) {
    $matchesToday = ($b['check_in_date'] === $today) ? "YES - IN" : 
                   (($b['check_out_date'] === $today) ? "YES - OUT" : "NO");
    echo "<tr>";
    echo "<td>" . $b['booking_id'] . "</td>";
    echo "<td>" . htmlspecialchars($b['first_name'] . ' ' . $b['last_name']) . "</td>";
    echo "<td>" . htmlspecialchars($b['room_number']) . "</td>";
    echo "<td>" . $b['check_in_date'] . "</td>";
    echo "<td>" . $b['check_out_date'] . "</td>";
    echo "<td>" . $b['booking_status'] . "</td>";
    echo "<td>$matchesToday</td>";
    echo "</tr>";
}
echo "</table>";

// Get check-ins for today
$stmt = $pdo->prepare("
    SELECT b.*, g.first_name, g.last_name, r.room_number, rt.type_name
    FROM bookings b
    LEFT JOIN guests g ON b.guest_id = g.guest_id
    LEFT JOIN rooms r ON b.room_id = r.room_id
    LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
    WHERE b.check_in_date = ? AND b.booking_status = 'confirmed'
    ORDER BY b.booking_id
");
$stmt->execute([$today]);
$todaysCheckins = $stmt->fetchAll();

echo "<h2>Check-ins for $today (" . count($todaysCheckins) . "):</h2>";
if (empty($todaysCheckins)) {
    echo "<p>No check-ins found for date $today</p>";
} else {
    foreach ($todaysCheckins as $checkin) {
        echo "<div style='background:#dcfce7;padding:10px;margin:5px 0;border-radius:5px'>";
        echo "<strong>" . htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']) . "</strong><br>";
        echo "Room: " . htmlspecialchars($checkin['room_number']) . "<br>";
        echo "Booking ID: " . $checkin['booking_id'] . "<br>";
        echo "<form method='POST'>";
        echo "<input type='hidden' name='action' value='checkin'>";
        echo "<input type='hidden' name='booking_id' value='" . $checkin['booking_id'] . "'>";
        echo "<button type='submit'>Check In</button>";
        echo "</form>";
        echo "</div>";
    }
}

if ($message) {
    echo "<h3 style='color:blue'>$message</h3>";
}
?>

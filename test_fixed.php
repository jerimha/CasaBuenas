<?php
/**
 * Fixed Check-in Test - Uses known date 2026-02-25
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();
$message = '';

// Use the date that matches the database
$today = '2026-02-25';

// Handle POST directly without redirect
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
                
                $message = "SUCCESS: Guest checked in! Booking ID: $bookingId";
            } else {
                $message = "ERROR: Booking not found or not confirmed. Status: " . ($booking['booking_status'] ?? 'unknown');
            }
        }
    } catch (PDOException $e) {
        $message = "ERROR: " . $e->getMessage();
    }
}

// Get check-ins for 2026-02-25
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

// Get check-outs for 2026-02-25
$stmt = $pdo->prepare("
    SELECT b.*, g.first_name, g.last_name, r.room_number, rt.type_name
    FROM bookings b
    LEFT JOIN guests g ON b.guest_id = g.guest_id
    LEFT JOIN rooms r ON b.room_id = r.room_id
    LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
    WHERE b.check_out_date = ? AND b.booking_status = 'checked_in'
    ORDER BY b.booking_id
");
$stmt->execute([$today]);
$todaysCheckouts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check-in Test - Fixed</title>
    <style>
        body { font-family: Arial; padding: 20px; max-width: 800px; margin: 0 auto; }
        .card { background: #f5f5f5; padding: 15px; margin: 10px 0; border-radius: 8px; }
        .success { background: #dcfce7; color: #16a34a; padding: 10px; border-radius: 5px; }
        .error { background: #fee2e2; color: #dc2626; padding: 10px; border-radius: 5px; }
        button { background: #2563eb; color: white; padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .info { background: #dbeafe; color: #1d4ed8; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h1>Check-in Test - Fixed Date</h1>
    
    <div class="info">
        <strong>Database Date:</strong> 2026-02-25 (this is what the system is using)<br>
        <strong>Logged in as:</strong> <?php echo htmlspecialchars($user['full_name']); ?>
    </div>
    
    <?php if ($message): ?>
        <?php if (strpos($message, 'SUCCESS') !== false): ?>
            <div class="success"><?php echo $message; ?></div>
        <?php else: ?>
            <div class="error"><?php echo $message; ?></div>
        <?php endif; ?>
    <?php endif; ?>
    
    <h2>Today's Check-ins (<?php echo count($todaysCheckins); ?>)</h2>
    <?php if (empty($todaysCheckins)): ?>
        <p>No check-ins for today.</p>
    <?php else: ?>
        <?php foreach ($todaysCheckins as $checkin): ?>
            <div class="card">
                <strong><?php echo htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']); ?></strong><br>
                Room: <?php echo htmlspecialchars($checkin['room_number']); ?> - <?php echo htmlspecialchars($checkin['type_name']); ?><br>
                Booking ID: <?php echo $checkin['booking_id']; ?><br>
                Status: <?php echo $checkin['booking_status']; ?>
                <form method="POST" style="margin-top: 10px;">
                    <input type="hidden" name="action" value="checkin">
                    <input type="hidden" name="booking_id" value="<?php echo $checkin['booking_id']; ?>">
                    <button type="submit">Check In This Guest</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <h2>Today's Check-outs (<?php echo count($todaysCheckouts); ?>)</h2>
    <?php if (empty($todaysCheckouts)): ?>
        <p>No check-outs for today.</p>
    <?php else: ?>
        <?php foreach ($todaysCheckouts as $checkout): ?>
            <div class="card">
                <strong><?php echo htmlspecialchars($checkout['first_name'] . ' ' . $checkout['last_name']); ?></strong><br>
                Room: <?php echo htmlspecialchars($checkout['room_number']); ?> - <?php echo htmlspecialchars($checkout['type_name']); ?><br>
                Booking ID: <?php echo $checkout['booking_id']; ?><br>
                Status: <?php echo $checkout['booking_status']; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <p><a href="index.php">Go to Dashboard</a></p>
</body>
</html>

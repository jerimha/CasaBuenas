<?php
/**
 * Bookings Management Page
 * Hotel Management System
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();

// Fetch data for the page
try {
    // Get bookings with guest and room info
    $stmt = $pdo->query("
        SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
               r.room_number, rt.type_name
        FROM bookings b
        LEFT JOIN guests g ON b.guest_id = g.guest_id
        LEFT JOIN rooms r ON b.room_id = r.room_id
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
        ORDER BY b.booking_id DESC
    ");
    $bookings = $stmt->fetchAll();
    
    // Get guests for dropdown
    $stmt = $pdo->query("SELECT * FROM guests ORDER BY guest_id DESC");
    $guests = $stmt->fetchAll();
    
    // Get rooms for dropdown (only available and reserved)
    $stmt = $pdo->query("SELECT r.*, rt.type_name FROM rooms r LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id WHERE r.status IN ('available', 'reserved') ORDER BY r.room_number");
    $rooms = $stmt->fetchAll();
    
    // Get all rooms for editing
    $stmt = $pdo->query("SELECT r.*, rt.type_name FROM rooms r LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id ORDER BY r.room_number");
    $allRooms = $stmt->fetchAll();
} catch (PDOException $e) {
    $bookings = [];
    $guests = [];
    $rooms = [];
    $allRooms = [];
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'create') {
            // Generate booking reference
            $bookingRef = 'BK' . date('Ymd') . rand(1000, 9999);
            
            $guestId = $_POST['guest_id'];
            $roomId = $_POST['room_id'];
            $checkIn = $_POST['check_in_date'];
            $checkOut = $_POST['check_out_date'];
            $numAdults = $_POST['num_adults'] ?? 1;
            $numChildren = $_POST['num_children'] ?? 0;
            $source = $_POST['booking_source'] ?? 'walk_in';
            $deposit = $_POST['deposit_amount'] ?? 0;
            $requests = $_POST['special_requests'] ?? '';
            
            // Calculate total amount
            $checkInDate = new DateTime($checkIn);
            $checkOutDate = new DateTime($checkOut);
            $nights = $checkInDate->diff($checkOutDate)->days;
            
            $stmt = $pdo->prepare("SELECT base_price FROM room_types rt 
                                   JOIN rooms r ON r.room_type_id = rt.room_type_id 
                                   WHERE r.room_id = ?");
            $stmt->execute([$roomId]);
            $room = $stmt->fetch();
            $totalAmount = $nights * ($room['base_price'] ?? 100);
            
            $stmt = $pdo->prepare("INSERT INTO bookings 
                (booking_reference, guest_id, room_id, check_in_date, check_out_date, 
                 num_adults, num_children, booking_status, booking_source, total_amount, 
                 deposit_amount, special_requests, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, ?, ?, ?)");
            $stmt->execute([
                $bookingRef, $guestId, $roomId, $checkIn, $checkOut,
                $numAdults, $numChildren, $source, $totalAmount, $deposit, $requests,
                $user['user_id']
            ]);
            
            $bookingId = $pdo->lastInsertId();
            
            // Create bill
            $invoiceNum = 'INV' . date('Ymd') . str_pad($bookingId, 5, '0', STR_PAD_LEFT);
            $taxAmount = $totalAmount * 0.10;
            $stmt = $pdo->prepare("INSERT INTO bills 
                (invoice_number, booking_id, guest_id, bill_date, due_date, 
                 subtotal, tax_amount, total_amount, amount_paid, balance_due, bill_status, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'partial', ?)");
            $stmt->execute([
                $invoiceNum, $bookingId, $guestId, date('Y-m-d'), $checkOut,
                $totalAmount, $taxAmount, $totalAmount + $taxAmount, $deposit,
                ($totalAmount + $taxAmount) - $deposit, $user['user_id']
            ]);
            
            // Update room status
            $stmt = $pdo->prepare("UPDATE rooms SET status = 'reserved' WHERE room_id = ?");
            $stmt->execute([$roomId]);
            
            $message = 'Booking created successfully!';
            $messageType = 'success';
            
        } elseif ($action === 'update') {
            $bookingId = $_POST['booking_id'];
            $guestId = $_POST['guest_id'];
            $roomId = $_POST['room_id'];
            $checkIn = $_POST['check_in_date'];
            $checkOut = $_POST['check_out_date'];
            $numAdults = $_POST['num_adults'] ?? 1;
            $numChildren = $_POST['num_children'] ?? 0;
            $status = $_POST['booking_status'];
            $source = $_POST['booking_source'];
            $requests = $_POST['special_requests'] ?? '';
            
            $stmt = $pdo->prepare("UPDATE bookings SET 
                guest_id = ?, room_id = ?, check_in_date = ?, check_out_date = ?,
                num_adults = ?, num_children = ?, booking_status = ?, booking_source = ?,
                special_requests = ? WHERE booking_id = ?");
            $stmt->execute([
                $guestId, $roomId, $checkIn, $checkOut,
                $numAdults, $numChildren, $status, $source, $requests, $bookingId
            ]);
            
            // Update room status based on booking status
            $roomStatus = 'available';
            if ($status === 'checked_in') $roomStatus = 'occupied';
            elseif ($status === 'confirmed') $roomStatus = 'reserved';
            elseif ($status === 'checked_out') $roomStatus = 'cleaning';
            
            $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE room_id = ?");
            $stmt->execute([$roomStatus, $roomId]);
            
            $message = 'Booking updated successfully!';
            $messageType = 'success';
            
        } elseif ($action === 'delete') {
            $bookingId = $_POST['booking_id'];
            
            // Get room_id before deleting
            $stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            $roomId = $booking ? $booking['room_id'] : null;
            
            // Get all bills for this booking
            $stmt = $pdo->prepare("SELECT bill_id FROM bills WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $bills = $stmt->fetchAll();
            
            // Delete payments for each bill first (to avoid foreign key constraint violation)
            foreach ($bills as $bill) {
                $stmt = $pdo->prepare("DELETE FROM payments WHERE bill_id = ?");
                $stmt->execute([$bill['bill_id']]);
            }
            
            // Delete bill line items
            foreach ($bills as $bill) {
                $stmt = $pdo->prepare("DELETE FROM bill_line_items WHERE bill_id = ?");
                $stmt->execute([$bill['bill_id']]);
            }
            
            // Delete related bills
            $stmt = $pdo->prepare("DELETE FROM bills WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            
            // Delete related feedback
            $stmt = $pdo->prepare("DELETE FROM guest_feedback WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            
            // Now delete the booking
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            
            // Finally, update the room status to available (only after booking is deleted)
            if ($roomId) {
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE room_id = ?");
                $stmt->execute([$roomId]);
            }
            
            $message = 'Booking deleted successfully!';
            $messageType = 'success';
        }
        
        // Refresh page after action
        if ($message) {
            header('Location: bookings.php?message=' . urlencode($message) . '&type=' . $messageType);
            exit;
        }
        
    } catch (PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Check for redirect message
if (isset($_GET['message'])) {
    $message = $_GET['message'];
    $messageType = $_GET['type'] ?? 'info';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings - Hotel Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:32px;height:32px">
                        <path d="M3 21h18M5 21V7l8-4 8 4v14M9 21v-6h6v6"/>
                    </svg>
                    Casa Buenas Hotel
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="index.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"/>
                            <rect x="14" y="3" width="7" height="7"/>
                            <rect x="14" y="14" width="7" height="7"/>
                            <rect x="3" y="14" width="7" height="7"/>
                        </svg>
                        Dashboard
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <a href="bookings.php" class="nav-item active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        Bookings
                    </a>
                    <a href="rooms.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                        Rooms
                    </a>
                    <a href="guests.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                        </svg>
                        Guests
                    </a>
                    <a href="bills.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                            <line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                        Bills & Payments
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Experience</div>
                    <a href="feedback.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        Feedback
                    </a>
                    <a href="analytics.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="20" x2="18" y2="10"/>
                            <line x1="12" y1="20" x2="12" y2="4"/>
                            <line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                        Analytics
                    </a>
                    <a href="reports.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                        Reports
                    </a>
                </div>
            </nav>
            
            <div class="sidebar-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="user-role"><?php echo ucfirst($user['role']); ?></div>
                </div>
                <a href="logout.php" class="logout-btn" title="Logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="page-header">
                <h1 class="page-title">Bookings Management</h1>
                <p class="page-subtitle">Manage all hotel reservations and bookings</p>
            </div>
            
            <!-- Message -->
            <?php if (!empty($message)): ?>
            <div class="toast-container">
                <div class="toast toast-<?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Toolbar -->
            <div class="toolbar">
                <div class="toolbar-row">
                    <div class="toolbar-actions">
                        <div class="search-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            <input type="text" id="searchInput" placeholder="Search bookings...">
                        </div>
                        <select id="filterStatus" class="filter-select">
                            <option value="all">All Status</option>
                            <option value="confirmed">Confirmed Reservation</option>
                            <option value="checked_in">Checked In</option>
                            <option value="checked_out">Checked Out</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('createModal')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        New Booking
                    </button>
                </div>
            </div>
            
            <!-- Bookings Table -->
            <div class="card">
                <div class="table-container">
                    <table class="table" id="bookingsTable">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($booking['booking_reference']); ?></strong></td>
                                <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['room_number']); ?></td>
                                <td><?php echo htmlspecialchars($booking['check_in_date']); ?></td>
                                <td><?php echo htmlspecialchars($booking['check_out_date']); ?></td>
                                <td>
                                    <?php 
                                    $statusClass = [
                                        'confirmed' => 'badge-blue',
                                        'checked_in' => 'badge-green',
                                        'checked_out' => 'badge-gray',
                                        'cancelled' => 'badge-red',
                                        'no_show' => 'badge-orange'
                                    ];
                                    $status = $booking['booking_status'];
                                    ?>
                                    <span class="badge <?php echo $statusClass[$status] ?? 'badge-gray'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                    </span>
                                </td>
                                <td>$<?php echo number_format($booking['total_amount'], 2); ?></td>
                                <td>
                                    <div class="table-actions">
                                        <button class="btn btn-icon btn-secondary" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($booking)); ?>)" title="View">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </button>
                                        <button class="btn btn-icon btn-secondary" onclick="editBooking(<?php echo htmlspecialchars(json_encode($booking)); ?>)" title="Edit">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                        </button>
                                        <button class="btn btn-icon btn-danger" onclick="deleteBooking(<?php echo $booking['booking_id']; ?>)" title="Delete">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                                <polyline points="3 6 5 6 21 6"/>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                            <line x1="16" y1="2" x2="16" y2="6"/>
                                            <line x1="8" y1="2" x2="8" y2="6"/>
                                            <line x1="3" y1="10" x2="21" y2="10"/>
                                        </svg>
                                        <h3>No bookings found</h3>
                                        <p>Create your first booking to get started</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Create Booking Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">New Booking</h2>
                <button class="modal-close" onclick="closeModal('createModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Guest</label>
                            <select name="guest_id" class="form-select" required>
                                <option value="">Select Guest</option>
                                <?php foreach ($guests as $guest): ?>
                                <option value="<?php echo $guest['guest_id']; ?>">
                                    <?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Room</label>
                            <select name="room_id" class="form-select" required>
                                <option value="">Select Room</option>
                                <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo $room['room_id']; ?>">
                                    <?php echo htmlspecialchars($room['room_number'] . ' - ' . $room['type_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Check-in Date</label>
                            <input type="date" name="check_in_date" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Check-out Date</label>
                            <input type="date" name="check_out_date" class="form-input" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Adults</label>
                            <input type="number" name="num_adults" class="form-input" value="1" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Children</label>
                            <input type="number" name="num_children" class="form-input" value="0" min="0">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Booking Source</label>
                            <select name="booking_source" class="form-select">
                                <option value="walk_in">Walk In</option>
                                <option value="phone">Phone</option>
                                <option value="email">Email</option>
                                <option value="website">Website</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deposit Amount</label>
                            <input type="number" name="deposit_amount" class="form-input" value="0" min="0" step="0.01">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Special Requests</label>
                        <textarea name="special_requests" class="form-textarea" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Booking</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Booking Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Edit Booking</h2>
                <button class="modal-close" onclick="closeModal('editModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="booking_id" id="edit_booking_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Guest</label>
                            <select name="guest_id" id="edit_guest_id" class="form-select" required>
                                <option value="">Select Guest</option>
                                <?php foreach ($guests as $guest): ?>
                                <option value="<?php echo $guest['guest_id']; ?>">
                                    <?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Room</label>
                            <select name="room_id" id="edit_room_id" class="form-select" required>
                                <option value="">Select Room</option>
                                <?php foreach ($allRooms as $room): ?>
                                <option value="<?php echo $room['room_id']; ?>">
                                    <?php echo htmlspecialchars($room['room_number'] . ' - ' . $room['type_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Check-in Date</label>
                            <input type="date" name="check_in_date" id="edit_check_in" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Check-out Date</label>
                            <input type="date" name="check_out_date" id="edit_check_out" class="form-input" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Adults</label>
                            <input type="number" name="num_adults" id="edit_adults" class="form-input" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Children</label>
                            <input type="number" name="num_children" id="edit_children" class="form-input" min="0">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="booking_status" id="edit_status" class="form-select">
                                <option value="confirmed">Confirmed Reservation</option>
                                <option value="checked_in">Checked In</option>
                                <option value="checked_out">Checked Out</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="no_show">No Show</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Booking Source</label>
                            <select name="booking_source" id="edit_source" class="form-select">
                                <option value="walk_in">Walk In</option>
                                <option value="phone">Phone</option>
                                <option value="email">Email</option>
                                <option value="website">Website</option>
                                <option value="third_party">Third Party</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Special Requests</label>
                        <textarea name="special_requests" id="edit_requests" class="form-textarea" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Booking</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Booking Modal -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Booking Details</h2>
                <button class="modal-close" onclick="closeModal('viewModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body" id="viewContent">
                <!-- Content populated by JavaScript -->
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h2 class="modal-title">Confirm Delete</h2>
                <button class="modal-close" onclick="closeModal('deleteModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="booking_id" id="delete_booking_id">
                <div class="modal-body">
                    <p>Are you sure you want to delete this booking? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        // Close modal on overlay click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
        
        // Edit booking
        function editBooking(booking) {
            document.getElementById('edit_booking_id').value = booking.booking_id;
            document.getElementById('edit_guest_id').value = booking.guest_id;
            document.getElementById('edit_room_id').value = booking.room_id;
            document.getElementById('edit_check_in').value = booking.check_in_date;
            document.getElementById('edit_check_out').value = booking.check_out_date;
            document.getElementById('edit_adults').value = booking.num_adults;
            document.getElementById('edit_children').value = booking.num_children;
            document.getElementById('edit_status').value = booking.booking_status;
            document.getElementById('edit_source').value = booking.booking_source;
            document.getElementById('edit_requests').value = booking.special_requests || '';
            openModal('editModal');
        }
        
        // View booking
        function viewBooking(booking) {
            const content = `
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Reference</label>
                        <p><strong>${booking.booking_reference}</strong></p>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <p><span class="badge badge-${getStatusClass(booking.booking_status)}">${booking.booking_status.replace('_', ' ')}</span></p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Guest</label>
                        <p>${booking.first_name} ${booking.last_name}</p>
                        <p class="text-gray-500">${booking.guest_email}</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Room</label>
                        <p>${booking.room_number}</p>
                        <p class="text-gray-500">${booking.type_name}</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Check-in</label>
                        <p>${booking.check_in_date}</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Check-out</label>
                        <p>${booking.check_out_date}</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Guests</label>
                        <p>${booking.num_adults} Adults, ${booking.num_children} Children</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Amount</label>
                        <p><strong>$${parseFloat(booking.total_amount).toFixed(2)}</strong></p>
                    </div>
                </div>
                ${booking.special_requests ? `<div class="form-group"><label class="form-label">Special Requests</label><p>${booking.special_requests}</p></div>` : ''}
            `;
            document.getElementById('viewContent').innerHTML = content;
            openModal('viewModal');
        }
        
        function getStatusClass(status) {
            const classes = {
                'confirmed': 'blue',
                'checked_in': 'green',
                'checked_out': 'gray',
                'cancelled': 'red',
                'no_show': 'orange'
            };
            return classes[status] || 'gray';
        }
        
        // Delete booking
        function deleteBooking(bookingId) {
            document.getElementById('delete_booking_id').value = bookingId;
            openModal('deleteModal');
        }
        
        // Search and filter
        document.getElementById('searchInput').addEventListener('input', filterTable);
        document.getElementById('filterStatus').addEventListener('change', filterTable);
        
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const filterStatus = document.getElementById('filterStatus').value;
            const rows = document.querySelectorAll('#bookingsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const status = row.querySelector('.badge')?.textContent.toLowerCase().replace(' ', '_') || '';
                
                const matchesSearch = text.includes(searchTerm);
                const matchesFilter = filterStatus === 'all' || status.includes(filterStatus);
                
                row.style.display = matchesSearch && matchesFilter ? '' : 'none';
            });
        }
        
        // Auto-open modal if action=new
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'new') {
            openModal('createModal');
        }
    </script>
</body>
</html>


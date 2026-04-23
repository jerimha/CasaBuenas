<?php


require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();


$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = $_POST['booking_id'] ?? 0;
    
    try {
        if ($action === 'checkin' && $bookingId > 0) {
            // Check in guest
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            
            if ($booking && $booking['booking_status'] === 'confirmed') {
                $pdo->prepare("UPDATE bookings SET booking_status = 'checked_in', checked_in_at = NOW() WHERE booking_id = ?")->execute([$bookingId]);
                $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?")->execute([$booking['room_id']]);
                $message = 'Guest checked in successfully!';
                $messageType = 'success';
            }
            
        } elseif ($action === 'checkout' && $bookingId > 0) {
            // Check out guest
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
                
            if ($booking && $booking['booking_status'] === 'checked_in') {
                $pdo->prepare("UPDATE bookings SET booking_status = 'checked_out', checked_out_at = NOW() WHERE booking_id = ?")->execute([$bookingId]);
                $pdo->prepare("UPDATE rooms SET status = 'cleaning' WHERE room_id = ?")->execute([$booking['room_id']]);
                $message = 'Guest checked out successfully!';
                $messageType = 'success';
            }
        }
        
        // Redirect to remove POST data
        if ($message) {
            header('Location: index.php?message=' . urlencode($message) . '&type=' . $messageType);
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

try {
    $today = date('Y-m-d');
    
    // Today's check-ins (count)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE check_in_date = ? AND booking_status = 'confirmed'");
    $stmt->execute([$today]);
    $todaysCheckins = $stmt->fetch()['count'] ?? 0;
    
    // Today's check-outs (count)
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE check_out_date = ? AND booking_status = 'checked_in'");
    $stmt->execute([$today]);
    $todaysCheckouts = $stmt->fetch()['count'] ?? 0;
    
    // Get today's check-ins (detailed list)
    $stmt = $pdo->prepare("
        SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
               r.room_number, rt.type_name
        FROM bookings b
        LEFT JOIN guests g ON b.guest_id = g.guest_id
        LEFT JOIN rooms r ON b.room_id = r.room_id
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
        WHERE b.check_in_date = ? AND b.booking_status = 'confirmed'
        ORDER BY b.check_in_date
    ");
    $stmt->execute([$today]);
    $todaysCheckinsList = $stmt->fetchAll();
    
    // Get today's check-outs (detailed list)
    $stmt = $pdo->prepare("
        SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
               r.room_number, rt.type_name
        FROM bookings b
        LEFT JOIN guests g ON b.guest_id = g.guest_id
        LEFT JOIN rooms r ON b.room_id = r.room_id
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
        WHERE b.check_out_date = ? AND b.booking_status = 'checked_in'
        ORDER BY b.check_out_date
    ");
    $stmt->execute([$today]);
    $todaysCheckoutsList = $stmt->fetchAll();
    
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'occupied'");
    $occupiedRooms = $stmt->fetch()['count'] ?? 0;
    
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'");
    $availableRooms = $stmt->fetch()['count'] ?? 0;
    
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status IN ('confirmed', 'checked_in')");
    $activeBookings = $stmt->fetch()['count'] ?? 0;
    
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid), 0) as total FROM bills WHERE bill_date = ?");
    $stmt->execute([$today]);
    $todaysRevenue = $stmt->fetch()['total'] ?? 0;
    
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bills WHERE bill_status IN ('pending', 'partial', 'overdue')");
    $pendingBills = $stmt->fetch()['count'] ?? 0;
    

} catch (PDOException $e) {
    $todaysCheckins = 0;
    $todaysCheckouts = 0;
    $occupiedRooms = 0;
    $availableRooms = 0;
    $activeBookings = 0;
    $todaysRevenue = 0;
    $pendingBills = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hotel Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="app-container">
        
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
                    <a href="index.php" class="nav-item active">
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
                    <a href="bookings.php" class="nav-item">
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
        
        
        <main class="main-content">
            <!-- Header -->
            <div class="page-header">
                <div class="hotel-info">
                    <h1 class="page-title">Casa Buenas Hotel</h1>
                    <div class="hotel-contact">
                        <div class="contact-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            <span>09563140937</span>
                        </div>
                        <div class="contact-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="2" y1="12" x2="22" y2="12"/>
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                            </svg>
                            <span>Casa Buenas Hotel - Bulan</span>
                        </div>
                        <div class="contact-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            <span>info@CBHBulan.com</span>
                        </div>
                        <div class="contact-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span>JV Bldg, Sitio Pawa, Brgy. Lajong, Bulan, Sorsogon</span>
                        </div>
                    </div>
                </div>
<p class="page-subtitle">Welcome back! Rooms are ready to shine!</p>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Confirmed Reservations</h3>
                        <p class="stat-value text-blue-600"><?php echo $todaysCheckins; ?></p>
                    </div>
                    <div class="stat-icon bg-blue-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Today's Check-outs</h3>
                        <p class="stat-value text-green-600"><?php echo $todaysCheckouts; ?></p>
                    </div>
                    <div class="stat-icon bg-green-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Occupied Rooms</h3>
                        <p class="stat-value text-orange-600"><?php echo $occupiedRooms; ?></p>
                    </div>
                    <div class="stat-icon bg-orange-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        </svg>
                    </div>
                </div>
                
                <div class="stat-card relative">
                    <div class="stat-info">
                        <h3>Available Rooms</h3>
                        <p id="availableCounter" class="stat-value text-emerald-600 clickable hover:text-emerald-700 cursor-pointer transition-colors" onclick="showAvailableRoomsDropdown()"><?php echo $availableRooms; ?></p>
                    </div>
                    <div class="stat-icon bg-emerald-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </div>
                    <div id="availableRoomsDropdown" class="rooms-dropdown hidden">
                        <div id="roomsLoading" class="p-4 text-center text-gray-500">Loading rooms...</div>
                        <ul id="roomsList" class="rooms-list"></ul>
                        <div class="dropdown-footer">
                            <button onclick="hideAvailableRoomsDropdown()" class="w-full py-2 text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-b-lg border-t">Close</button>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Active Bookings</h3>
                        <p class="stat-value text-purple-600"><?php echo $activeBookings; ?></p>
                    </div>
                    <div class="stat-icon bg-purple-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                        </svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Today's Revenue</h3>
                        <p class="stat-value text-green-600">$<?php echo number_format($todaysRevenue, 2); ?></p>
                    </div>
                    <div class="stat-icon bg-green-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="1" x2="12" y2="23"/>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Pending Bills</h3>
                        <p class="stat-value text-red-600"><?php echo $pendingBills; ?></p>
                    </div>
                    <div class="stat-icon bg-red-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                    </div>
                </div>
                
                <div class="stat-card relative">
                    <div class="stat-info">
                        <h3>Total Rooms</h3>
                        <p class="stat-value"><?php echo $occupiedRooms + $availableRooms; ?></p>
                    </div>
                    <div class="stat-icon clickable" style="background: linear-gradient(135deg, #3b82f6, #10b981); cursor: pointer;" onclick="window.location.href='rooms.php'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </div>
                </div>
            </div>
            
            <!-- Check-ins and Check-outs Lists -->
            <div class="dashboard-sections">
                <!-- Today's Check-ins -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Pending Check-ins</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($todaysCheckinsList)): ?>
                        <div class="empty-state-small">
                            <p>No check-ins scheduled for today</p>
                        </div>
                        <?php else: ?>
                        <div class="action-list">
                            <?php foreach ($todaysCheckinsList as $checkin): ?>
                            <div class="action-item">
                                <div class="action-info">
                                    <strong><?php echo htmlspecialchars($checkin['first_name'] . ' ' . $checkin['last_name']); ?></strong>
                                    <span>Room <?php echo htmlspecialchars($checkin['room_number']); ?> - <?php echo htmlspecialchars($checkin['type_name']); ?></span>
                                </div>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $checkin['booking_id']; ?>">
                                    <input type="hidden" name="action" value="checkin">
                                    <button type="submit" class="btn btn-primary btn-sm">Check In</button>
                                </form>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Today's Check-outs -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Today's Check-outs</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($todaysCheckoutsList)): ?>
                        <div class="empty-state-small">
                            <p>No check-outs scheduled for today</p>
                        </div>
                        <?php else: ?>
                        <div class="action-list">
                            <?php foreach ($todaysCheckoutsList as $checkout): ?>
                            <div class="action-item">
                                <div class="action-info">
                                    <strong><?php echo htmlspecialchars($checkout['first_name'] . ' ' . $checkout['last_name']); ?></strong>
                                    <span>Room <?php echo htmlspecialchars($checkout['room_number']); ?> - <?php echo htmlspecialchars($checkout['type_name']); ?></span>
                                </div>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo $checkout['booking_id']; ?>">
                                    <input type="hidden" name="action" value="checkout">
                                    <button type="submit" class="btn btn-success btn-sm">Check Out</button>
                                </form>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="bookings.php?action=new" class="quick-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="12" y1="9" x2="12" y2="15"/>
                                <line x1="9" y1="12" x2="15" y2="12"/>
                            </svg>
                            <h3>New Booking</h3>
                            <p>Create a new reservation</p>
                        </a>
                        <a href="bookings.php" class="quick-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            <h3>Check-in Guest</h3>
                            <p>Process guest arrival</p>
                        </a>
                        <a href="analytics.php" class="quick-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2">
                                <line x1="18" y1="20" x2="18" y2="10"/>
                                <line x1="12" y1="20" x2="12" y2="4"/>
                                <line x1="6" y1="20" x2="6" y2="14"/>
                            </svg>
                            <h3>View Analytics</h3>
                            <p>Check performance metrics</p>
                        </a>
                    </div>
                </div>
            </div>
        </main>
        <script>
            let roomsDropdownVisible = false;

            function showAvailableRoomsDropdown() {
                if (roomsDropdownVisible) return;
                roomsDropdownVisible = true;
                
                const dropdown = document.getElementById('availableRoomsDropdown');
                const counter = document.getElementById('availableCounter');
                const rect = counter.getBoundingClientRect();
                
                dropdown.style.top = (rect.bottom + window.scrollY) + 'px';
                dropdown.style.left = (rect.left + window.scrollX) + 'px';
                dropdown.classList.remove('hidden');
                
                document.getElementById('roomsLoading').style.display = 'block';
                document.getElementById('roomsList').innerHTML = '';
                
                fetch('api.php?action=get_available_rooms')
                    .then(response => response.json())
                    .then(rooms => {
                        document.getElementById('roomsLoading').style.display = 'none';
                        const list = document.getElementById('roomsList');
                        if (rooms.length === 0) {
                            list.innerHTML = '<li class="p-4 text-center text-gray-500 text-sm">No available rooms</li>';
                        } else {
                            rooms.forEach(room => {
                                const li = document.createElement('li');
                                li.className = 'room-item p-3 border-b last:border-b-0 hover:bg-gray-50 cursor-default';
                                li.innerHTML = `
                                    <div class="font-medium">${room.room_number}</div>
                                    <div class="text-xs text-emerald-600">${room.status || 'Available'}</div>
                                    <div class="text-sm">${room.type_name || 'N/A'} - ${room.bed_type}</div>
                                    ${room.floor_number ? `<div class="text-xs text-gray-500">Floor ${room.floor_number}</div>` : ''}
                                    ${room.price ? `<div class="text-xs font-semibold text-gray-900">₱${parseFloat(room.price).toLocaleString()}</div>` : ''}
                                `;
                                list.appendChild(li);
                            });
                        }
                    })
                    .catch(error => {
                        document.getElementById('roomsLoading').style.display = 'none';
                        document.getElementById('roomsList').innerHTML = '<li class="p-4 text-center text-red-500 text-sm">Error loading rooms</li>';
                    });
                
                // Close on outside click
                setTimeout(() => {
                    document.addEventListener('click', closeOnOutsideClick);
                }, 100);
            }

            function hideAvailableRoomsDropdown() {
                roomsDropdownVisible = false;
                document.getElementById('availableRoomsDropdown').classList.add('hidden');
                document.removeEventListener('click', closeOnOutsideClick);
            }

            function closeOnOutsideClick(e) {
                const dropdown = document.getElementById('availableRoomsDropdown');
                if (!dropdown.contains(e.target) && !document.getElementById('availableCounter').contains(e.target)) {
                    hideAvailableRoomsDropdown();
                }
            }

            // Close dropdown with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && roomsDropdownVisible) {
                    hideAvailableRoomsDropdown();
                }
            });
        </script>
    </div>
</body>
</html>


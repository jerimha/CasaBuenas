<?php
require_once 'layout.php';

// Require login
requireLogin();

// Fetch dashboard stats
try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(CASE WHEN DATE(check_in_date) = CURDATE() THEN 1 END) as todaysCheckins,
            COUNT(CASE WHEN DATE(check_out_date) = CURDATE() THEN 1 END) as todaysCheckouts,
            COUNT(CASE WHEN status = 'occupied' THEN 1 END) as occupiedRooms,
            COUNT(CASE WHEN status = 'available' THEN 1 END) as availableRooms,
            COUNT(CASE WHEN booking_status IN ('confirmed', 'checked_in') THEN 1 END) as activeBookings,
            COALESCE(SUM(total_amount), 0) as todaysRevenue,
            COUNT(CASE WHEN bill_status = 'pending' THEN 1 END) as pendingBills,
            COUNT(CASE WHEN status = 'new' THEN 1 END) as newFeedback
        FROM bookings b
        LEFT JOIN bills ON b.booking_id = bills.booking_id
        LEFT JOIN feedback f ON b.booking_id = f.booking_id
    ");
    $stats = $stmt->fetch();
} catch (PDOException $e) {
    $stats = [];
}

$todaysCheckinsQuery = $pdo->prepare("
    SELECT b.*, g.full_name as guest_name, r.room_number 
    FROM bookings b 
    JOIN guests g ON b.guest_id = g.guest_id 
    JOIN rooms r ON b.room_id = r.room_id 
    WHERE DATE(b.check_in_date) = CURDATE() AND b.booking_status = 'confirmed'
");
$todaysCheckinsQuery->execute();
$todaysCheckins = $todaysCheckinsQuery->fetchAll();

$todaysCheckoutsQuery = $pdo->prepare("
    SELECT b.*, g.full_name as guest_name, r.room_number 
    FROM bookings b 
    JOIN guests g ON b.guest_id = g.guest_id 
    JOIN rooms r ON b.room_id = r.room_id 
    WHERE DATE(b.check_out_date) = CURDATE() AND b.booking_status = 'checked_in'
");
$todaysCheckoutsQuery->execute();
$todaysCheckouts = $todaysCheckoutsQuery->fetchAll();
?>

            <div class="page-header">
                <div class="flex justify-between items-start">
                    <div>
                        <h1 class="page-title">Dashboard</h1>
                        <p class="page-subtitle">Welcome back! Here's what's happening today.</p>
                    </div>
                    <div class="text-right bg-white p-4 rounded-lg shadow-sm border">
                        <p class="text-sm text-gray-500 flex items-center gap-2">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            Today
                        </p>
                        <p class="font-semibold"><?php echo date('l, F j, Y'); ?></p>
                        <p class="text-sm opacity-75"><?php echo date('H:i:s'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div>
                        <h3>Today's Check-ins</h3>
                        <div class="stat-value"><?php echo $stats['todaysCheckins'] ?? 0; ?></div>
                    </div>
                    <div class="stat-icon bg-blue-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <polyline points="18 10 12 15 6 10"/>
                        </svg>
                    </div>
                </div>
                <div class="stat-card">
                    <div>
                        <h3>Today's Check-outs</h3>
                        <div class="stat-value"><?php echo $stats['todaysCheckouts'] ?? 0; ?></div>
                    </div>
                    <div class="stat-icon bg-green-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24">
                            <path d="M20 12a1 1 0 1 1-.993-.883L19 11a7 7 0 0 1-14 0l0-.117A1 1 0 0 1 5 11a1 1 0 0 1 1-1 7 7 0 0 1 14 0Z"/>
                            <path d="M8 7v6"/>
                            <path d="M16 7v6"/>
                            <path d="M12 7v6"/>
                            <path d="m3.34 19 1.35-1.35a3.42 3.42 0 0 1 4.94 0L11.34 19A3.42 3.42 0 0 0 16.66 19l1.35 1.35a3.42 3.42 0 0 1 4.94 0L21.66 19a3.42 3.42 0 0 1-4.94 0L13.66 19a3.42 3.42 0 0 1-4.94 0L3.34 19Z"/>
                        </svg>
                    </div>
                </div>
                <div class="stat-card">
                    <div>
                        <h3>Occupied Rooms</h3>
                        <div class="stat-value"><?php echo $stats['occupiedRooms'] ?? 0; ?></div>
                    </div>
                    <div class="stat-icon bg-orange-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                    </div>
                </div>
                <div class="stat-card">
                    <div>
                        <h3>Available Rooms</h3>
                        <div class="stat-value"><?php echo $stats['availableRooms'] ?? 0; ?></div>
                    </div>
                    <div class="stat-icon bg-emerald-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            <polyline points="9 22 9 12 15 12 15 22"/>
                            <circle cx="9" cy="12" r="1.05"/>
                            <circle cx="15" cy="12" r="1.05"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Today's Activity -->
            <div class="dashboard-sections">
                <div class="card">
                    <div class="card-header flex items-center justify-between">
                        <h2 class="card-title flex items-center gap-2">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m22 11-5-5v3a7 7 0 0 1-7 7H4"/>
                                <path d="M15 11V4h4l-5-5v7h2z"/>
                                <path d="M2 21v-6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6"/>
                                <path d="M22 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 1 0-8h7"/>
                            </svg>
                            Today's Check-ins (<?php echo count($todaysCheckins); ?>)
                        </h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($todaysCheckins)): ?>
                            <div class="empty-state-small">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="9" cy="21" r="1"/>
                                    <circle cx="20" cy="21" r="1"/>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                                </svg>
                                No check-ins scheduled for today
                            </div>
                        <?php else: ?>
                            <div class="action-list">
                                <?php foreach ($todaysCheckins as $booking): ?>
                                    <div class="action-item">
                                        <div class="action-info">
                                            <strong><?php echo htmlspecialchars($booking['guest_name']); ?></strong>
                                            <span>Room <?php echo htmlspecialchars($booking['room_number']); ?> • <?php echo $booking['booking_reference']; ?></span>
                                        </div>
                                        <a href="bookings.php?action=view&id=<?php echo $booking['booking_id']; ?>" class="btn btn-primary btn-sm">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                            Check In
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header flex items-center justify-between">
                        <h2 class="card-title flex items-center gap-2">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 12a1 1 0 1 1-.993-.883L19 11a7 7 0 0 1-14 0l0-.117A1 1 0 0 1 5 11a1 1 0 0 1 1-1 7 7 0 0 1 14 0Z"/>
                                <path d="M8 7v6"/>
                                <path d="M16 7v6"/>
                                <path d="M12 7v6"/>
                                <path d="m3.34 19 1.35-1.35a3.42 3.42 0 0 1 4.94 0L11.34 19A3.42 3.42 0 0 0 16.66 19l1.35 1.35a3.42 3.42 0 0 1 4.94 0L21.66 19a3.42 3.42 0 0 1-4.94 0L13.66 19a3.42 3.42 0 0 1-4.94 0L3.34 19Z"/>
                            </svg>
                            Today's Check-outs (<?php echo count($todaysCheckouts); ?>)
                        </h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($todaysCheckouts)): ?>
                            <div class="empty-state-small">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z"/>
                                </svg>
                                No check-outs scheduled for today
                            </div>
                        <?php else: ?>
                            <div class="action-list">
                                <?php foreach ($todaysCheckouts as $booking): ?>
                                    <div class="action-item">
                                        <div class="action-info">
                                            <strong><?php echo htmlspecialchars($booking['guest_name']); ?></strong>
                                            <span>Room <?php echo htmlspecialchars($booking['room_number']); ?> • <?php echo $booking['booking_reference']; ?></span>
                                        </div>
                                        <a href="bookings.php?action=view&id=<?php echo $booking['booking_id']; ?>" class="btn btn-success btn-sm">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                                <path d="M5 12h14M12 5l7 7-7 7"/>
                                            </svg>
                                            Check Out
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="bookings.php" class="quick-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="32">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            <h3>New Booking</h3>
                            <p>Create a new reservation</p>
                        </a>
                        <a href="rooms.php" class="quick-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="32">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            <h3>View Rooms</h3>
                            <p>Check room availability</p>
                        </a>
                        <a href="analytics.php" class="quick-action-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="32">
                                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                            </svg>
                            <h3>Analytics</h3>
                            <p>View performance metrics</p>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <?php else: ?>
        <script>window.location.href = 'login.php';</script>
    <?php endif; ?>

    <script>
        // Auto-update time
        function updateTime() {
            const now = new Date();
            document.querySelector('.text-right p:last-child').textContent = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        }
        setInterval(updateTime, 1000);
    </script>
</body>
</html>


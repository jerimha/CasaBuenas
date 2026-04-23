<?php
/**
 * Analytics Page
 * Hotel Management System
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();

// Fetch analytics data
try {
    // Revenue by day (last 30 days)
    $stmt = $pdo->query("
        SELECT DATE(bill_date) as date, SUM(total_amount) as revenue, COUNT(*) as bills
        FROM bills
        WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(bill_date)
        ORDER BY date
    ");
    $revenueData = $stmt->fetchAll();
    
    // Bookings by status
    $stmt = $pdo->query("
        SELECT booking_status, COUNT(*) as count
        FROM bookings
        GROUP BY booking_status
    ");
    $bookingsByStatus = $stmt->fetchAll();
    
    // Room occupancy
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count
        FROM rooms
        GROUP BY status
    ");
    $roomOccupancy = $stmt->fetchAll();
    
    // Feedback by rating
    $stmt = $pdo->query("
        SELECT rating, COUNT(*) as count
        FROM guest_feedback
        GROUP BY rating
        ORDER BY rating
    ");
    $feedbackByRating = $stmt->fetchAll();
    
    // Summary stats
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM rooms) as total_rooms,
            (SELECT COUNT(*) FROM bookings WHERE booking_status IN ('confirmed', 'checked_in')) as active_bookings,
            (SELECT COUNT(*) FROM guests) as total_guests,
            (SELECT COALESCE(SUM(total_amount), 0) FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as monthly_revenue
    ");
    $summary = $stmt->fetch();
    
} catch (PDOException $e) {
    $revenueData = [];
    $bookingsByStatus = [];
    $roomOccupancy = [];
    $feedbackByRating = [];
    $summary = ['total_rooms' => 0, 'active_bookings' => 0, 'total_guests' => 0, 'monthly_revenue' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Hotel Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .chart-box {
            min-height: 300px;
        }
        .bar-chart {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            height: 200px;
            padding: 20px 0;
        }
        .bar {
            flex: 1;
            background: linear-gradient(to top, #3b82f6, #60a5fa);
            border-radius: 4px 4px 0 0;
            min-height: 20px;
            transition: all 0.3s;
            position: relative;
        }
        .bar:hover {
            opacity: 0.8;
        }
        .bar-label {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 10px;
            color: #6b7280;
            white-space: nowrap;
        }
        .bar-value {
            position: absolute;
            top: -20px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 11px;
            font-weight: 600;
            color: #111827;
        }
        .donut-chart {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            position: relative;
            margin: 0 auto;
        }
        .stat-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
            margin-bottom: 32px;
        }
        @media (max-width: 1024px) {
            .stat-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"" style="width stroke-width="2:32px;height:32px">
                        <path d="M3 21h18M5 21V7l8-4 8 4v14M9 21v-6h6v6"/>
                    </svg>
                    Casa Buenas Hotel
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Main</div>
                    <a href="index.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        Dashboard
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <a href="bookings.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Bookings
                    </a>
                    <a href="rooms.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        Rooms
                    </a>
                    <a href="guests.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        Guests
                    </a>
                    <a href="bills.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        Bills & Payments
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Experience</div>
                    <a href="feedback.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        Feedback
                    </a>
                    <a href="analytics.php" class="nav-item active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        Analytics
                    </a>
                </div>
            </nav>
            
            <div class="sidebar-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="user-role"><?php echo ucfirst($user['role']); ?></div>
                </div>
                <a href="logout.php" class="logout-btn" title="Logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Analytics</h1>
                <p class="page-subtitle">Hotel performance metrics and insights</p>
            </div>
            
            <!-- Summary Stats -->
            <div class="stat-row">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Rooms</h3>
                        <p class="stat-value text-blue-600"><?php echo $summary['total_rooms']; ?></p>
                    </div>
                    <div class="stat-icon bg-blue-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Active Bookings</h3>
                        <p class="stat-value text-purple-600"><?php echo $summary['active_bookings']; ?></p>
                    </div>
                    <div class="stat-icon bg-purple-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Guests</h3>
                        <p class="stat-value text-green-600"><?php echo $summary['total_guests']; ?></p>
                    </div>
                    <div class="stat-icon bg-green-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Monthly Revenue</h3>
                        <p class="stat-value text-emerald-600">$<?php echo number_format($summary['monthly_revenue'], 0); ?></p>
                    </div>
                    <div class="stat-icon bg-emerald-500">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                </div>
            </div>
            
            <!-- Charts Grid -->
            <div class="chart-grid">
                <!-- Revenue Chart -->
                <div class="chart-box">
                    <h3>Revenue (Last 30 Days)</h3>
                    <div class="bar-chart">
                        <?php 
                        $maxRevenue = 0;
                        foreach ($revenueData as $rd) {
                            if ($rd['revenue'] > $maxRevenue) $maxRevenue = $rd['revenue'];
                        }
                        if ($maxRevenue == 0) $maxRevenue = 1;
                        
                        $displayData = array_slice($revenueData, -14);
                        foreach ($displayData as $rd): 
                            $height = ($rd['revenue'] / $maxRevenue) * 150;
                            $date = date('M d', strtotime($rd['date']));
                        ?>
                        <div class="bar" style="height: <?php echo max($height, 10); ?>px;">
                            <span class="bar-value">$<?php echo number_format($rd['revenue'], 0); ?></span>
                            <span class="bar-label"><?php echo $date; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Room Occupancy -->
                <div class="chart-box">
                    <h3>Room Status</h3>
                    <?php 
                    $totalRooms = 0;
                    $statusCounts = [];
                    foreach ($roomOccupancy as $ro) {
                        $totalRooms += $ro['count'];
                        $statusCounts[$ro['status']] = $ro['count'];
                    }
                    if ($totalRooms == 0) $totalRooms = 1;
                    
                    $colors = [
                        'available' => '#22c55e',
                        'occupied' => '#3b82f6',
                        'maintenance' => '#ef4444',
                        'cleaning' => '#f59e0b',
                        'reserved' => '#a855f7'
                    ];
                    ?>
                    <div style="display: flex; flex-wrap: wrap; gap: 16px; justify-content: center; padding: 20px;">
                        <?php foreach ($roomOccupancy as $ro): ?>
                        <?php $percentage = round(($ro['count'] / $totalRooms) * 100); ?>
                        <div style="text-align: center; padding: 16px; background: #f9fafb; border-radius: 12px; min-width: 120px;">
                            <div style="font-size: 32px; font-weight: 700; color: <?php echo $colors[$ro['status']] ?? '#6b7280'; ?>;">
                                <?php echo $ro['count']; ?>
                            </div>
                            <div style="font-size: 14px; color: #6b7280; text-transform: capitalize;"><?php echo $ro['status']; ?></div>
                            <div style="font-size: 12px; color: #9ca3af;"><?php echo $percentage; ?>%</div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Bookings by Status -->
                <div class="chart-box">
                    <h3>Bookings by Status</h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; padding: 20px;">
                        <?php 
                        $bookingColors = [
                            'confirmed' => '#3b82f6',
                            'checked_in' => '#22c55e',
                            'checked_out' => '#6b7280',
                            'cancelled' => '#ef4444',
                            'no_show' => '#f59e0b'
                        ];
                        $totalBookings = 0;
                        foreach ($bookingsByStatus as $bs) {
                            $totalBookings += $bs['count'];
                        }
                        if ($totalBookings == 0) $totalBookings = 1;
                        
                        foreach ($bookingsByStatus as $bs): 
                            $percentage = round(($bs['count'] / $totalBookings) * 100);
                        ?>
                        <div style="text-align: center; padding: 12px 20px; background: #f9fafb; border-radius: 8px;">
                            <div style="font-size: 24px; font-weight: 700; color: <?php echo $bookingColors[$bs['booking_status']] ?? '#6b7280'; ?>;">
                                <?php echo $bs['count']; ?>
                            </div>
                            <div style="font-size: 12px; color: #6b7280; text-transform: capitalize;"><?php echo str_replace('_', ' ', $bs['booking_status']); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Guest Satisfaction -->
                <div class="chart-box">
                    <h3>Guest Ratings</h3>
                    <div style="display: flex; flex-direction: column; gap: 12px; padding: 20px;">
                        <?php 
                        $ratingColors = ['#ef4444', '#f59e0b', '#eab308', '#84cc16', '#22c55e'];
                        $totalRatings = 0;
                        foreach ($feedbackByRating as $fr) {
                            $totalRatings += $fr['count'];
                        }
                        if ($totalRatings == 0) $totalRatings = 1;
                        
                        for ($i = 5; $i >= 1; $i--): 
                            $count = 0;
                            foreach ($feedbackByRating as $fr) {
                                if ($fr['rating'] == $i) $count = $fr['count'];
                            }
                            $percentage = round(($count / $totalRatings) * 100);
                        ?>
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 60px; font-size: 14px; color: #6b7280;"><?php echo $i; ?> ★</div>
                            <div style="flex: 1; height: 20px; background: #e5e7eb; border-radius: 4px; overflow: hidden;">
                                <div style="width: <?php echo $percentage; ?>%; height: 100%; background: <?php echo $ratingColors[$i-1]; ?>; border-radius: 4px;"></div>
                            </div>
                            <div style="width: 40px; font-size: 14px; color: #6b7280; text-align: right;"><?php echo $count; ?></div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>


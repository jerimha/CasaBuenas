<?php
/**
 * Reports Page - Printable Analytics Dashboard
 * Hotel Management System
 * Matches pages/Analytics.tsx structure
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();

// Fetch analytics data (same queries as analytics.php)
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
        SELECT booking_status as name, COUNT(*) as count
        FROM bookings
        GROUP BY booking_status
    ");
    $bookingsByStatus = $stmt->fetchAll();
    
    // Room occupancy
    $stmt = $pdo->query("
        SELECT status as name, COUNT(*) as value, COUNT(*) as count
        FROM rooms
        GROUP BY status
    ");
    $roomOccupancy = $stmt->fetchAll();
    
    // Feedback by rating
    $stmt = $pdo->query("
        SELECT category, AVG(rating) as rating
        FROM guest_feedback
        GROUP BY category
        ORDER BY rating DESC
    ");
    $feedbackByRating = $stmt->fetchAll();
    
    // Summary stats
    $stmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM rooms) as total_rooms,
            (SELECT COUNT(*) FROM bookings WHERE booking_status IN ('confirmed', 'checked_in')) as active_bookings,
            (SELECT COUNT(*) FROM guests) as total_guests,
            (SELECT COALESCE(SUM(total_amount), 0) FROM bills WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) as monthly_revenue,
            (SELECT COUNT(*) FROM rooms WHERE status = 'occupied') as occupied_rooms,
            (SELECT AVG(rating) FROM guest_feedback) as avg_rating
    ");
    $summary = $stmt->fetch();
    
} catch (PDOException $e) {
    $revenueData = [];
    $bookingsByStatus = [];
    $roomOccupancy = [];
    $feedbackByRating = [];
    $summary = [
        'total_rooms' => 0, 'active_bookings' => 0, 'total_guests' => 0, 
        'monthly_revenue' => 0, 'occupied_rooms' => 0, 'avg_rating' => 0
    ];
}

// Calculate occupancy rate
$totalRooms = $summary['total_rooms'];
$occupiedRooms = $summary['occupied_rooms'] ?? 0;
$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

// Add colors for charts
$colors = [
    'available' => '#22c55e', 'occupied' => '#ef4444', 'reserved' => '#a855f7',
    'maintenance' => '#f97316', 'cleaning' => '#3b82f6'
];
foreach ($roomOccupancy as &$room) {
    $room['color'] = $colors[$room['name']] ?? '#6b7280';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports Dashboard - Hotel Management</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        @media print {
            body { 
                font-size: 11pt; 
                margin: 0.5in; 
                line-height: 1.4;
                color: #333 !important;
            }
            .no-print, .sidebar, button, .action-buttons { display: none !important; }
            .print-section { 
                page-break-inside: avoid; 
                margin-bottom: 1.5rem; 
                box-shadow: none !important;
                border: 1px solid #ddd;
            }
            h1, h2, h3 { color: #000 !important; }
            table { 
                width: 100%; 
                font-size: 10pt; 
                border-collapse: collapse;
                page-break-inside: avoid;
            }
            th, td { 
                padding: 0.75rem 0.5rem !important; 
                border: 1px solid #ccc; 
                text-align: left;
            }
            th { background: #f5f5f5 !important; font-weight: bold; }
            .stat-card { 
                display: block !important; 
                page-break-inside: avoid; 
                break-inside: avoid;
            }
            .bar { background: #3b82f6 !important; }
        }
        
        .reports-container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 2rem 1rem;
        }
        .print-section { 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .stat-row { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
            gap: 1.5rem; 
        }
        .chart-box {
            min-height: 320px;
            position: relative;
        }
        .chart-container { 
            height: 350px; 
            position: relative; 
            background: #fafbfc;
        }
        
        .monthly-table {
            font-family: -apple-system, 'Segoe UI', system-ui, sans-serif;
            border-collapse: collapse;
            width: 100%;
            margin-top: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .monthly-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
            text-align: left;
            padding: 1.25rem 1rem;
            border-bottom: 3px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .monthly-table td {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        .monthly-table tr:nth-child(even) { background: #fafbfc; }
        .monthly-table tr:hover { background: #f0f9ff; }
        .growth-badge {
            padding: 0.5rem 0.875rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .growth-positive { 
            color: #059669; 
            background: #ecfdf5; 
            border: 1px solid #bbf7d0;
        }
        .growth-negative { 
            color: #dc2626; 
            background: #fef2f2; 
            border: 1px solid #fecaca;
        }
        .currency {
            font-variant-numeric: tabular-nums;
            font-feature-settings: 'tnum';
        }
        
        .print-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 3px solid #e5e7eb;
        }
        .print-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            color: #1f2937;
        }
        .print-date {
            font-size: 1.125rem;
            color: #6b7280;
        }
        
        @page { 
            margin: 0.75in;
            size: A4;
        }
        .btn-print {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border: none;
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-print:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }
        
        .metric-highlight {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar (same as analytics.php) -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:32px;height:32px">
                        <path d="M3 21h18M5 21V7l8-4 8 4v14M9 21v-6h6v6"/>
                    </svg>
                    Pauline's Haven Hotel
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
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 1-4 4v2"/>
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
                    <div class="nav-section-title">Reports</div>
                    <a href="analytics.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="20" x2="18" y2="10"/>
                            <line x1="12" y1="20" x2="12" y2="4"/>
                            <line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
                        Analytics
                    </a>
                    <a href="reports.php" class="nav-item active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="12" y1="18" x2="12" y2="12"/>
                            <line x1="16" y1="18" x2="16" y2="12"/>
                        </svg>
                        Reports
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
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title no-print">Analytics Reports Dashboard</h1>
                <p class="page-subtitle no-print">Printable summary of hotel performance metrics</p>
                <div class="no-print flex gap-3 mt-4 action-buttons">
                    <button onclick="window.print()" class="btn btn-primary" title="Print Summary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                            <polyline points="6 9 6 2 18 2 18 9"/>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h1.34"/>
                            <polyline points="14 2 18 6 22 6"/>
                            <path d="M15.05 8A6 6 0 0 1 12 8c-2.28 0-4.28.95-5.69 2.51L12 20l2.69-9.49A6 6 0 0 1 15.05 8z"/>
                        </svg>
                        🖨️ Print
                    </button>
                    <a href="download_excel.php" class="btn btn-success" style="background: linear-gradient(135deg, #10b981, #059669); color: white; border-color: #059669;" title="Download Excel report">
                        📊
                        Excel
                    </a>
                    <a href="?export=pdf" class="btn btn-secondary" title="Download PDF">
                        📄 PDF
                    </a>
                </div>
            </div>
            
            <div class="reports-container">
                <!-- Key Metrics -->
                <div class="print-section stat-row no-print">
                    <div class="stat-card">
                        <div class="stat-info">
                            <h3>Total Rooms</h3>
                            <p class="stat-value text-blue-600"><?php echo $summary['total_rooms']; ?></p>
                        </div>
                        <div class="stat-icon bg-blue-500">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-info">
                            <h3>Active Bookings</h3>
                            <p class="stat-value text-purple-600"><?php echo $summary['active_bookings']; ?></p>
                        </div>
                        <div class="stat-icon bg-purple-500">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-info">
                            <h3>Total Guests</h3>
                            <p class="stat-value text-green-600"><?php echo $summary['total_guests']; ?></p>
                        </div>
                        <div class="stat-icon bg-green-500">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-info">
                            <h3>Monthly Revenue</h3>
                            <p class="stat-value text-emerald-600">$<?php echo number_format($summary['monthly_revenue'], 0); ?></p>
                        </div>
                        <div class="stat-icon bg-emerald-500">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="12" y1="1" x2="12" y2="23"/>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Charts Grid (no-print for web, show summary for print) -->
                <div class="no-print chart-grid grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Revenue Bar Chart -->
                    <div class="print-section chart-box">
                        <h3 class="print:font-bold print:text-lg">Revenue Trend (Last 30 Days)</h3>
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
                    <div class="print-section chart-box">
                        <h3 class="print:font-bold print:text-lg">Room Status Distribution</h3>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 justify-center">
                            <?php foreach ($roomOccupancy as $ro): 
                                $percentage = $totalRooms > 0 ? round(($ro['count'] / $totalRooms) * 100) : 0;
                            ?>
                            <div class="text-center p-4 bg-gray-50 rounded-lg border print:border print:bg-white">
                                <div class="text-2xl font-bold text-<?php echo $ro['name'] === 'available' ? 'green' : 'red'; ?>-600 print:text-black">
                                    <?php echo $ro['count']; ?>
                                </div>
                                <div class="text-sm text-gray-600 print:text-black capitalize"><?php echo $ro['name']; ?></div>
                                <div class="text-xs text-gray-400"><?php echo $percentage; ?>%</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Bookings by Status -->
                    <div class="print-section chart-box col-span-2 lg:col-span-1">
                        <h3 class="print:font-bold print:text-lg">Bookings by Status</h3>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                            <?php $totalBookings = array_sum(array_column($bookingsByStatus, 'count')); ?>
                            <?php foreach ($bookingsByStatus as $bs): 
                                $percentage = $totalBookings > 0 ? round(($bs['count'] / $totalBookings) * 100) : 0;
                            ?>
                            <div class="text-center p-3 bg-gray-50 rounded-lg border">
                                <div class="font-bold text-lg"><?php echo $bs['count']; ?></div>
                                <div class="text-sm capitalize"><?php echo str_replace('_', ' ', $bs['name']); ?></div>
                                <div class="text-xs text-gray-500"><?php echo $percentage; ?>%</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Guest Satisfaction -->
                    <div class="print-section chart-box col-span-2 lg:col-span-1">
                        <h3 class="print:font-bold print:text-lg">Guest Satisfaction</h3>
                        <div class="space-y-3">
                            <?php foreach ($feedbackByRating as $fb): ?>
                            <div class="flex items-center gap-4 p-3 bg-gray-50 rounded-lg">
                                <div class="flex-1">
                                    <div class="font-semibold capitalize"><?php echo $fb['category']; ?></div>
                                    <div class="text-sm text-gray-500"><?php echo number_format($fb['rating'], 1); ?>/5</div>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-3">
                                    <div class="bg-green-500 h-3 rounded-full" style="width: <?php echo min(100, $fb['rating'] * 20); ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Monthly Performance Table - Print Primary -->
                <div class="print-section">
                    <div class="flex justify-between items-center mb-6 no-print">
                        <h2 class="text-2xl font-bold">Monthly Performance Report</h2>
                        <div class="flex gap-2">
                            <button onclick="window.print()" class="btn btn-primary">
                                🖨️ Print
                            </button>
                            <a href="reports.php?export=csv" class="btn btn-secondary">📥 CSV</a>
                        </div>
                    </div>
                    
                    <div class="bg-white shadow-xl rounded-xl border overflow-hidden print:shadow-none print:border">
                        <div class="p-6 bg-gradient-to-r from-blue-50 to-indigo-50 border-b print:bg-white">
                            <h2 class="text-2xl font-bold text-gray-900 print:underline">Monthly Performance Summary</h2>
                            <p class="text-gray-600 mt-2 print:text-sm">Revenue, Bookings, Average Value, Monthly Growth</p>
                            <p class="text-sm text-gray-500 mt-1 print:hidden">Generated: <?php echo date('Y-m-d H:i'); ?> | Period: Last 30 Days</p>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="monthly-table w-full">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th class="text-right">Revenue</th>
                                        <th class="text-right">Bills</th>
                                        <th class="text-right">Avg Bill Value</th>
                                        <th class="text-right">Growth</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($revenueData as $index => $month): ?>
                                    <?php 
                                    $revenue = $month['revenue'] ?? 0;
                                    $bills = $month['bills'] ?? 1;
                                    $avg = $revenue / $bills;
                                    $growth = $index > 0 ? round((($revenue - $revenueData[$index-1]['revenue']) / $revenueData[$index-1]['revenue']) * 100, 1) : 0;
                                    $monthName = date('M Y', strtotime($month['date']));
                                    $growthClass = $growth > 0 ? 'growth-positive' : 'growth-negative';
                                    ?>
                                    <tr>
                                        <td><?php echo $monthName; ?></td>
                                        <td class="text-right font-mono">$<?php echo number_format($revenue, 0); ?></td>
                                        <td class="text-right"><?php echo $bills; ?></td>
                                        <td class="text-right font-mono">$<?php echo number_format($avg, 0); ?></td>
                                        <td class="text-right">
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $growthClass; ?>">
                                                <?php echo $growth != 0 ? $growth . '%' : '-'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($revenueData)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-12 text-gray-500">No data available for the selected period</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Print Footer -->
                        <div class="p-6 border-t bg-gray-50 print:border-t-2 print:bg-transparent">
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 text-sm text-gray-600">
                                <div>
                                    <strong>Total Revenue:</strong> $<strong><?php echo number_format(array_sum(array_column($revenueData, 'revenue')), 0); ?></strong>
                                </div>
                                <div>
                                    <strong>Total Bills:</strong> <strong><?php echo array_sum(array_column($revenueData, 'bills')); ?></strong>
                                </div>
                                <div>
                                    <strong>Avg Bill Value:</strong> $<strong><?php echo number_format(array_sum(array_column($revenueData, 'revenue')) / max(1, array_sum(array_column($revenueData, 'bills'))), 0); ?></strong>
                                </div>
                                <div>
                                    <strong>Occupancy:</strong> <strong><?php echo $occupancyRate; ?>%</strong>
                                </div>
                            </div>
                            <div class="mt-4 pt-4 border-t text-xs text-gray-500 text-center print:text-right print:mt-8">
                                Generated on <?php echo date('F d, Y \\a\\t g:i A'); ?> | Pauline's Haven Hotel
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Print enhancements
        window.addEventListener('beforeprint', function() {
            document.body.classList.add('printing');
        });
        
        window.addEventListener('afterprint', function() {
            document.body.classList.remove('printing');
        });

        // CSV Export (basic)
        function exportToCSV() {
            let csv = 'Month,Revenue,Bills,Avg Bill,Growth\n';
            <?php foreach ($revenueData as $index => $month): ?>
            csv += '<?php echo addslashes(date('M Y', strtotime($month['date']))); ?>,<?php echo $month['revenue']; ?>,<?php echo $month['bills']; ?>,<?php echo round(($month['revenue'] / $month['bills']), 0); ?>,<?php echo $index > 0 ? round((($month['revenue'] - $revenueData[$index-1]['revenue']) / $revenueData[$index-1]['revenue']) * 100, 1) : 0; ?>\n';
            <?php endforeach; ?>
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'monthly-performance-<?php echo date('Y-m-d'); ?>.csv';
            a.click();
        }
    </script>
</body>
</html>


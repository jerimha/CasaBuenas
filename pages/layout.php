<?php
/**
 * Main Layout Template
 * Hotel Management System
 */

require_once __DIR__ . '/../config/database.php';

// Check if user is logged in
$user = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst(str_replace('-', ' ', $currentPage)); ?> - Hotel Management</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/charts.js" defer></script>
</head>
<body>
    <?php if ($user): ?>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1 class="sidebar-logo">🏨 Pauline's Haven</h1>
                <p class="text-xs opacity-75 mt-1">Management System</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item <?php echo ($currentPage == 'index' || $currentPage == 'dashboard') ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <path d="m3 13 8-4.5L19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <path d="M12 3v8l4 2.5"/>
                    </svg>
                    Dashboard
                </a>
                <a href="bookings.php" class="nav-item <?php echo $currentPage == 'bookings' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    Bookings
                </a>
                <a href="rooms.php" class="nav-item <?php echo $currentPage == 'rooms' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    Rooms
                </a>
                <a href="bill-payment.php" class="nav-item <?php echo $currentPage == 'bill-payment' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                    Bill Payment
                </a>
                <a href="guest-experience.php" class="nav-item <?php echo $currentPage == 'guest-experience' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    Guest Experience
                </a>
                <a href="analytics.php" class="nav-item <?php echo $currentPage == 'analytics' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
                    </svg>
                    Analytics
                </a>
                <a href="reports.php" class="nav-item <?php echo $currentPage == 'reports' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14,2 14,8 20,8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10,9 9,9 8,9"/>
                    </svg>
                    Reports
                </a>
            </nav>
            
            <div class="sidebar-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($user['full_name'] ?? 'A', 0, 2)); ?></div>
                <div>
                    <div class="user-name"><?php echo htmlspecialchars($user['full_name'] ?? 'Admin User'); ?></div>
                    <div class="user-role"><?php echo ucfirst($user['role'] ?? 'Admin'); ?></div>
                </div>
                <a href="../logout.php" class="logout-btn" title="Logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
    <?php endif; ?>

    <!-- Page Content Here -->


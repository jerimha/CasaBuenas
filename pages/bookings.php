<?php
require_once 'layout.php';
requireLogin();

$pageTitle = 'Bookings';

// Handle actions
$action = $_GET['action'] ?? '';
$bookingId = $_GET['id'] ?? 0;

if ($action === 'delete' && $bookingId) {
    try {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE booking_id = ?");
        $stmt->execute([$bookingId]);
        $success = "Booking deleted successfully!";
    } catch (PDOException $e) {
        $error = "Failed to delete booking.";
    }
}

// Fetch bookings, guests, rooms
try {
    $stmt = $pdo->query("
        SELECT b.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, r.room_number, rt.type_name 
        FROM bookings b 
        LEFT JOIN guests g ON b.guest_id = g.guest_id 
        LEFT JOIN rooms r ON b.room_id = r.room_id
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
        ORDER BY b.created_at DESC
    ");
    $bookings = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT guest_id, CONCAT(first_name, ' ', last_name) as name FROM guests ORDER BY name");
    $guests = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT room_id, room_number FROM rooms ORDER BY room_number");
    $rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    $bookings = $guests = $rooms = [];
}

// Filter logic
$searchTerm = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? 'all';

$filteredBookings = array_filter($bookings, function($booking) use ($searchTerm, $filterStatus) {
    $matchesSearch = stripos($booking['booking_reference'], $searchTerm) !== false ||
                     stripos($booking['guest_name'], $searchTerm) !== false ||
                     stripos($booking['room_number'], $searchTerm) !== false;
    
    $matchesFilter = $filterStatus === 'all' || $booking['booking_status'] === $filterStatus;
    
    return $matchesSearch && $matchesFilter;
});
?>

            <div class="page-header">
                <h1 class="page-title">Bookings Management</h1>
                <p class="page-subtitle">Manage all hotel reservations</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="toast toast-success" style="position: relative; right: auto; left: 50%; transform: translateX(-50%); margin-bottom: 24px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20">
                        <path d="m22 11-5-5v3a7 7 0 0 1-7 7H4"/>
                        <path d="M15 11V4h4l-5-5v7h2z"/>
                        <path d="M2 21v-6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6"/>
                        <path d="M22 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 1 0-8h7"/>
                    </svg>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- Toolbar -->
            <div class="toolbar">
                <div class="toolbar-row">
                    <div>
                        <form method="GET" class="flex gap-4 items-center flex-wrap">
                            <div class="search-box">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"/>
                                    <path d="m21 21-4.35-4.35"/>
                                </svg>
                                <input type="text" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>" placeholder="Search bookings..." class="form-input">
                            </div>
                            <select name="status" class="filter-select">
                                <option value="all" <?php echo $filterStatus=='all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="confirmed" <?php echo $filterStatus=='confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="checked_in" <?php echo $filterStatus=='checked_in' ? 'selected' : ''; ?>>Checked In</option>
                                <option value="checked_out" <?php echo $filterStatus=='checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                                <option value="cancelled" <?php echo $filterStatus=='cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                            <button type="submit" class="btn btn-secondary">Filter</button>
                        </form>
                    </div>
                    <a href="?new" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        New Booking
                    </a>
                </div>
            </div>

            <!-- Bookings Table -->
            <div class="card">
                <div class="table-container">
                    <table class="table">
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
                            <?php foreach ($filteredBookings as $booking): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($booking['booking_reference']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($booking['guest_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['room_number'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M j', strtotime($booking['check_in_date'])); ?></td>
                                    <td><?php echo date('M j', strtotime($booking['check_out_date'])); ?></td>
                                    <td>
                                        <?php 
                                        $status = $booking['booking_status'];
                                        $colorClass = match($status) {
                                            'confirmed' => 'badge-blue',
                                            'checked_in' => 'badge-green', 
                                            'checked_out' => 'badge-gray',
                                            'cancelled' => 'badge-red',
                                            default => 'badge-gray'
                                        };
                                        ?>
                                        <span class="<?php echo $colorClass; ?>"><?php echo ucwords(str_replace('_', ' ', $status)); ?></span>
                                    </td>
                                    <td><strong>₱<?php echo number_format($booking['total_amount']); ?></strong></td>
                                    <td class="table-actions">
                                        <a href="?action=view&id=<?php echo $booking['booking_id']; ?>" class="btn btn-icon bg-blue-50 text-blue-600 hover:bg-blue-100" title="View">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                                <circle cx="12" cy="12" r="5.5"/>
                                                <path d="m21.44 11.05-1.3 1.3M15.6 15.6l-1.3 1.3M6.7 6.7L5.4 8m13.6 3.9-1.3 1.3M8 8l-1.3 1.3"/>
                                            </svg>
                                        </a>
                                        <?php if (in_array($booking['booking_status'], ['confirmed', 'cancelled'])): ?>
                                            <a href="?action=edit&id=<?php echo $booking['booking_id']; ?>" class="btn btn-icon bg-green-50 text-green-600 hover:bg-green-100" title="Edit">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                            </a>
                                            <a href="?action=delete&id=<?php echo $booking['booking_id']; ?>" class="btn btn-icon bg-red-50 text-red-600 hover:bg-red-100" title="Delete" onclick="return confirm('Delete this booking?')">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    <line x1="10" y1="11" x2="10" y2="17"/>
                                                    <line x1="14" y1="11" x2="14" y2="17"/>
                                                </svg>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($filteredBookings)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-12 text-gray-500">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="48">
                                            <path d="M9 10v-4a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v4"/>
                                            <path d="M9 19v-4a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v4"/>
                                            <line x1="3" y1="13" x2="21" y2="13"/>
                                            <line x1="3" y1="5" x2="21" y2="5"/>
                                        </svg>
                                        <p class="mt-4">No bookings found</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

<?php require_once 'layout_footer.php'; // Add footer if needed ?>


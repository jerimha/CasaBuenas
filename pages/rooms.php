<?php
require_once 'layout.php';
requireLogin();

$searchTerm = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? 'all';

// Fetch rooms and room types
try {
    $roomsQuery = "
        SELECT r.*, rt.type_name, rt.base_price, rt.max_occupancy 
        FROM rooms r 
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
    ";
    if ($searchTerm || $filterStatus !== 'all') {
        $roomsQuery .= " WHERE 1=1";
        if ($searchTerm) $roomsQuery .= " AND (r.room_number LIKE ? OR rt.type_name LIKE ?)";
        if ($filterStatus !== 'all') $roomsQuery .= " AND r.status = ?";
    }
    $roomsQuery .= " ORDER BY r.room_number";

    $stmt = $pdo->prepare($roomsQuery);
    $params = [];
    if ($searchTerm) {
        $params[] = "%$searchTerm%";
        $params[] = "%$searchTerm%";
    }
    if ($filterStatus !== 'all') $params[] = $filterStatus;
    
    $stmt->execute($params);
    $rooms = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT * FROM room_types ORDER BY type_name");
    $roomTypes = $stmt->fetchAll();
} catch (PDOException $e) {
    $rooms = $roomTypes = [];
}

// Status counts
$statusCounts = [
    'available' => 0, 'occupied' => 0, 'reserved' => 0, 
    'cleaning' => 0, 'maintenance' => 0
];
foreach ($rooms as $room) {
    $statusCounts[$room['status']]++;
}
?>

            <div class="page-header">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="page-title">Rooms Management</h1>
                        <p class="page-subtitle">Manage room inventory and availability</p>
                    </div>
                    <button class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Add Room
                    </button>
                </div>
            </div>

            <!-- Status Overview -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8 p-6 bg-white rounded-xl shadow-sm border">
                <div>
                    <p class="text-sm text-gray-600 mb-1">Available</p>
                    <p class="text-2xl font-bold text-green-600"><?php echo $statusCounts['available']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Occupied</p>
                    <p class="text-2xl font-bold text-red-600"><?php echo $statusCounts['occupied']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Reserved</p>
                    <p class="text-2xl font-bold text-purple-600"><?php echo $statusCounts['reserved']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Cleaning</p>
                    <p class="text-2xl font-bold text-blue-600"><?php echo $statusCounts['cleaning']; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600 mb-1">Maintenance</p>
                    <p class="text-2xl font-bold text-orange-600"><?php echo $statusCounts['maintenance']; ?></p>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="toolbar">
                <div class="toolbar-row">
                    <form method="GET" class="flex gap-4 items-center">
                        <div class="search-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/>
                                <path d="m21 21-4.35-4.35"/>
                            </svg>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>" placeholder="Search rooms..." class="form-input">
                        </div>
                        <select name="status" class="filter-select">
                            <option value="all" <?php echo $filterStatus=='all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="available" <?php echo $filterStatus=='available' ? 'selected' : ''; ?>>Available</option>
                            <option value="occupied" <?php echo $filterStatus=='occupied' ? 'selected' : ''; ?>>Occupied</option>
                            <option value="reserved" <?php echo $filterStatus=='reserved' ? 'selected' : ''; ?>>Reserved</option>
                            <option value="cleaning" <?php echo $filterStatus=='cleaning' ? 'selected' : ''; ?>>Cleaning</option>
                            <option value="maintenance" <?php echo $filterStatus=='maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        </select>
                        <button type="submit" class="btn btn-secondary">Filter</button>
                    </form>
                </div>
            </div>

            <!-- Rooms Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($rooms as $room): ?>
                    <div class="card hover:shadow-md transition-shadow">
                        <div class="relative h-32 overflow-hidden">
                            <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400&fit=crop" alt="Room <?php echo $room['room_number']; ?>" class="w-full h-full object-cover">
                            <div class="absolute top-3 right-3 px-3 py-1 text-xs font-bold rounded-full bg-white/90 backdrop-blur-sm shadow-lg <?php 
                                $statusColor = match($room['status']) {
                                    'available' => 'text-green-700',
                                    'occupied' => 'text-red-700',
                                    'reserved' => 'text-purple-700',
                                    'cleaning' => 'text-blue-700',
                                    'maintenance' => 'text-orange-700',
                                    default => 'text-gray-700'
                                };
                            ?>">
                                <?php echo ucfirst($room['status']); ?>
                            </div>
                        </div>
                        <div class="p-6 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-bold"><?php echo htmlspecialchars($room['room_number']); ?></h3>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Type</p>
                                <p class="font-semibold"><?php echo htmlspecialchars($room['type_name'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-sm">
                                <div><span class="text-gray-600">Max Guests</span><br><?php echo $room['max_occupancy'] ?? 'N/A'; ?></div>
                                <div><span class="text-gray-600">Price/night</span><br>₱<?php echo number_format($room['base_price'] ?? 0); ?></div>
                            </div>
                            <div class="flex gap-2 pt-3 border-t">
                                <button class="flex-1 btn btn-secondary">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    </svg>
                                    Edit
                                </button>
                                <button class="flex-1 btn btn-danger">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16">
                                        <path d="M3 6h18"/>
                                    </svg>
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($rooms)): ?>
                    <div class="col-span-full text-center py-20">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-16 h-16 mx-auto mb-4 text-gray-400">
                            <rect x="3" y="3" width="7" height="7"/>
                            <rect x="14" y="3" width="7" height="7"/>
                            <rect x="14" y="14" width="7" height="7"/>
                            <rect x="3" y="14" width="7" height="7"/>
                        </svg>
                        <h3 class="text-lg font-semibold text-gray-900 mb-1">No rooms found</h3>
                        <p class="text-gray-500">Get started by creating your first room.</p>
                    </div>
                <?php endif; ?>
            </div>

<?php
// Close main content
if ($user): ?>
        </main>
    </div>
<?php endif; ?>
</body>
</html>


<?php
/**
 * Rooms Management Page
 * Hotel Management System
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();

// Fetch data
$dbError = '';
try {
    // First check if room_types has data, if not insert defaults
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM room_types");
    if ($stmt->fetch()['count'] == 0) {
        $pdo->exec("INSERT INTO room_types (type_name, description, base_price, max_occupancy, amenities) VALUES 
            ('Standard Room', 'Comfortable room with basic amenities', 2500, 2, 'WiFi, TV, AC'),
            ('Deluxe Room', 'Spacious room with premium amenities', 4500, 2, 'WiFi, Smart TV, AC, Mini-bar'),
            ('Suite', 'Luxurious suite with separate living area', 8500, 4, 'WiFi, Smart TV, AC, Mini-bar, Kitchenette'),
            ('Family Room', 'Large room designed for families', 5500, 5, 'WiFi, TV, AC, Extra beds')");
    }
    
    // Check if rooms has data, if not insert defaults
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms");
    if ($stmt->fetch()['count'] == 0) {
        $pdo->exec("INSERT INTO rooms (room_number, room_type_id, floor_number, status, bed_type, view_type, custom_price) VALUES 
            ('101', 1, 1, 'available', 'queen', 'Garden', 2500),
            ('102', 1, 1, 'available', 'double', 'Garden', 2500),
            ('103', 1, 1, 'available', 'queen', 'Garden', 2750),
            ('201', 2, 2, 'available', 'king', 'City', 4500),
            ('202', 2, 2, 'available', 'king', 'City', 4500),
            ('203', 2, 2, 'available', 'queen', 'City', 4750),
            ('301', 3, 3, 'available', 'king', 'Ocean', 8500),
            ('302', 3, 3, 'available', 'king', 'Ocean', 9000),
            ('401', 4, 4, 'available', 'king', 'Ocean', 5500),
            ('501', 1, 5, 'available', 'queen', 'Garden', 2500)");
    }
    
    $stmt = $pdo->query("
        SELECT r.*, rt.type_name, rt.base_price as type_base_price, rt.max_occupancy, rt.amenities,
               COALESCE(r.custom_price, rt.base_price) as display_price
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
        ORDER BY r.room_number
    ");
    $rooms = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT * FROM room_types ORDER BY room_type_id");
    $roomTypes = $stmt->fetchAll();
} catch (PDOException $e) {
    $rooms = [];
    $roomTypes = [];
    $dbError = $e->getMessage();
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'create') {
            // Check if room_number already exists - if yes, update it instead
            $stmt = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ?");
            $stmt->execute([$_POST['room_number']]);
            $existingRoom = $stmt->fetch();
            
            if ($existingRoom) {
                // Update existing room
                $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type_id = ?, floor_number = ?, status = 'available', bed_type = ? WHERE room_id = ?");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_type_id'],
                    $_POST['floor_number'] ?? 1,
                    $_POST['bed_type'] ?? 'queen',
                    $existingRoom['room_id']
                ]);
                $message = 'Room ' . htmlspecialchars($_POST['room_number']) . ' updated successfully!';
                $messageType = 'success';
            } else {
                // Insert new room
                $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, floor_number, status, bed_type, view_type) VALUES (?, ?, ?, 'available', ?, ?)");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_type_id'],
                    $_POST['floor_number'] ?? 1,
                    $_POST['bed_type'] ?? 'queen',
                    $_POST['view_type'] ?? ''
                ]);
                $message = 'Room created successfully!';
                $messageType = 'success';
            }
            
        } elseif ($action === 'update') {
            // Check if room_number already exists for another room
            $stmt = $pdo->prepare("SELECT room_id FROM rooms WHERE room_number = ? AND room_id != ?");
            $stmt->execute([$_POST['room_number'], $_POST['room_id']]);
            if ($stmt->fetch()) {
                $message = 'Error: Room number ' . htmlspecialchars($_POST['room_number']) . ' already exists!';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type_id = ?, floor_number = ?, status = ?, bed_type = ?, view_type = ? WHERE room_id = ?");
                $stmt->execute([
                    $_POST['room_number'],
                    $_POST['room_type_id'],
                    $_POST['floor_number'],
                    $_POST['status'],
                    $_POST['bed_type'],
                    $_POST['view_type'],
                    $_POST['room_id']
                ]);
                $message = 'Room updated successfully!';
                $messageType = 'success';
            }
            
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM rooms WHERE room_id = ?");
            $stmt->execute([$_POST['room_id']]);
            $message = 'Room deleted successfully!';
            $messageType = 'success';
        }
        
        if ($message) {
            header('Location: rooms.php?message=' . urlencode($message) . '&type=' . $messageType);
            exit;
        }
        
    } catch (PDOException $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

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
    <title>Rooms - Hotel Management System</title>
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
                    <a href="index.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                        </svg>
                        Dashboard
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <a href="bookings.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        Bookings
                    </a>
                    <a href="rooms.php" class="nav-item active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                        </svg>
                        Rooms
                    </a>
                    <a href="guests.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        </svg>
                        Guests
                    </a>
                    <a href="bills.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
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
                            <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                        </svg>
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
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Rooms Management</h1>
                <p class="page-subtitle">Manage hotel room inventory and availability</p>
            </div>
            
            <?php if (!empty($message)): ?>
            <div class="toast-container">
                <div class="toast toast-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($dbError)): ?>
            <div class="toast-container">
                <div class="toast toast-error">Database Error: <?php echo htmlspecialchars($dbError); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if (empty($dbError) && empty($rooms)): ?>
            <div class="toast-container">
                <div class="toast toast-info">No rooms in database. Please run setup_database.php first.</div>
            </div>
            <?php endif; ?>
            
            <div class="toolbar">
                <div class="toolbar-row">
                    <div class="toolbar-actions">
                        <div class="search-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            <input type="text" id="searchInput" placeholder="Search rooms...">
                        </div>
                        <select id="filterStatus" class="filter-select">
                            <option value="all">All Status</option>
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="cleaning">Cleaning</option>
                            <option value="reserved">Reserved</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('createModal')">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Add Room
                    </button>
                </div>
            </div>
            
            <div class="card">
                <div class="table-container">
                    <table class="table" id="roomsTable">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Types of Room</th>
                                <th>Floor</th>
                                <th>Bed Type</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($room['type_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($room['floor_number']); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($room['bed_type'])); ?></td>
                            <td>
                                <?php if (!empty($room['custom_price'])): ?>
                                    <span class="text-blue-600 font-semibold">₱<?php echo number_format($room['custom_price'], 2); ?></span>
                                    <?php if ($room['custom_price'] != $room['type_base_price']): ?>
                                        <span class="text-xs text-gray-400 line-through ml-1">₱<?php echo number_format($room['type_base_price'] ?? 0, 2); ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    ₱<?php echo number_format($room['type_base_price'] ?? 0, 2); ?>
                                <?php endif; ?>
                            </td>
                                <td>
                                    <?php 
                                    $statusClass = [
                                        'available' => 'badge-green',
                                        'occupied' => 'badge-blue',
                                        'maintenance' => 'badge-red',
                                        'cleaning' => 'badge-yellow',
                                        'reserved' => 'badge-purple'
                                    ];
                                    $status = $room['status'];
                                    ?>
                                    <span class="badge <?php echo $statusClass[$status] ?? 'badge-gray'; ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button class="btn btn-icon btn-secondary" onclick="editRoom(<?php echo htmlspecialchars(json_encode($room)); ?>)" title="Edit">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                        </button>
                                        <button class="btn btn-icon btn-danger" onclick="deleteRoom(<?php echo $room['room_id']; ?>)" title="Delete">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                                                <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($rooms)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                        </svg>
                                        <h3>No rooms found</h3>
                                        <p>Add your first room to get started</p>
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
    
    <!-- Create Room Modal -->
    <div class="modal-overlay" id="createModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Add New Room</h2>
                <button class="modal-close" onclick="closeModal('createModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Room Number</label>
                            <input type="text" name="room_number" class="form-input" required placeholder="e.g., 101">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Room Type</label>
                            <select name="room_type_id" id="create_room_type_id" class="form-select" required>
                                <option value="">Select Type</option>
                                <?php foreach ($roomTypes as $type): ?>
                                <option value="<?php echo $type['room_type_id']; ?>"><?php echo htmlspecialchars($type['type_name']); ?> - ₱<?php echo number_format($type['base_price'], 2); ?>/night</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Floor Number</label>
                            <input type="number" name="floor_number" class="form-input" value="1" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Custom Price (Optional)</label>
                            <input type="number" name="custom_price" class="form-input" step="0.01" min="0" placeholder="Leave empty to use room type price">
                            <small class="text-gray-500">Override the room type's base price</small>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Bed Type</label>
                            <select name="bed_type" class="form-select">
                                <option value="single">Single</option>
                                <option value="double">Double</option>
                                <option value="queen" selected>Queen</option>
                                <option value="king">King</option>
                                <option value="twin">Twin</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Room</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Room Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Edit Room</h2>
                <button class="modal-close" onclick="closeModal('editModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="room_id" id="edit_room_id">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Room Number</label>
                            <input type="text" name="room_number" id="edit_room_number" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Room Type</label>
                            <select name="room_type_id" id="edit_room_type_id" class="form-select" required>
                                <?php foreach ($roomTypes as $type): ?>
                                <option value="<?php echo $type['room_type_id']; ?>"><?php echo htmlspecialchars($type['type_name']); ?> - ₱<?php echo number_format($type['base_price'], 2); ?>/night</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Floor Number</label>
                            <input type="number" name="floor_number" id="edit_floor" class="form-input" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Custom Price (Optional)</label>
                            <input type="number" name="custom_price" id="edit_custom_price" class="form-input" step="0.01" min="0" placeholder="Leave empty to use room type price">
                            <small class="text-gray-500">Override the room type's base price</small>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="cleaning">Cleaning</option>
                                <option value="reserved">Reserved</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bed Type</label>
                            <select name="bed_type" id="edit_bed_type" class="form-select">
                                <option value="single">Single</option>
                                <option value="double">Double</option>
                                <option value="queen">Queen</option>
                                <option value="king">King</option>
                                <option value="twin">Twin</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Room</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h2 class="modal-title">Confirm Delete</h2>
                <button class="modal-close" onclick="closeModal('deleteModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="room_id" id="delete_room_id">
                <div class="modal-body">
                    <p>Are you sure you want to delete this room? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(modalId) { document.getElementById(modalId).classList.add('active'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }
        
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
        });
        
        function editRoom(room) {
            document.getElementById('edit_room_id').value = room.room_id;
            document.getElementById('edit_room_number').value = room.room_number;
            document.getElementById('edit_room_type_id').value = room.room_type_id;
            document.getElementById('edit_floor').value = room.floor_number;
            document.getElementById('edit_status').value = room.status;
            document.getElementById('edit_bed_type').value = room.bed_type;
            document.getElementById('edit_custom_price').value = room.custom_price || '';
            openModal('editModal');
        }
        
        function deleteRoom(roomId) {
            document.getElementById('delete_room_id').value = roomId;
            openModal('deleteModal');
        }
        
        document.getElementById('searchInput').addEventListener('input', filterTable);
        document.getElementById('filterStatus').addEventListener('change', filterTable);
        
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const filterStatus = document.getElementById('filterStatus').value;
            const rows = document.querySelectorAll('#roomsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const matchesSearch = text.includes(searchTerm);
                const matchesFilter = filterStatus === 'all' || text.includes(filterStatus);
                row.style.display = matchesSearch && matchesFilter ? '' : 'none';
            });
        }
    </script>
</body>
</html>

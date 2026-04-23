<?php
/**
 * Setup Script - Initialize rooms and room_types tables
 */

require_once 'config/database.php';

echo "<h1>Setting up Rooms Database...</h1>";

try {
    // Check if room_types table exists and has data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM room_types");
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        echo "No room types found. Inserting sample room types...<br>";
        
        // Insert room types
        $stmt = $pdo->prepare("INSERT INTO room_types (type_name, description, base_price, max_occupancy, amenities) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Standard Room', 'Comfortable room with basic amenities perfect for short stays', 2500.00, 2, 'WiFi, TV, AC, Mini-fridge']);
        $stmt->execute(['Family Room', 'Large room designed for families with connecting options', 4500.00, 5, 'WiFi, TV, AC, Mini-fridge, Extra beds']);
        $stmt->execute(['Twin Room', 'Room with two twin beds', 3500.00, 2, 'WiFi, TV, AC, Mini-fridge']);
        $stmt->execute(['King Room', 'Spacious room with king size bed', 5500.00, 2, 'WiFi, Smart TV, AC, Mini-bar, Balcony']);
        
        echo "Room types inserted successfully!<br>";
    } else {
        echo "Room types already exist ({$result['count']} types found).<br>";
    }
    
} catch (PDOException $e) {
    echo "Error with room_types: " . $e->getMessage() . "<br>";
}

try {
    // Check if rooms table exists and has data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms");
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        echo "No rooms found. Inserting sample rooms...<br>";
        
        // Insert rooms
        $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, floor_number, status, bed_type, view_type) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['101', 1, 1, 'available', 'queen', 'Garden']);
        $stmt->execute(['102', 1, 1, 'available', 'double', 'Garden']);
        $stmt->execute(['103', 1, 1, 'available', 'queen', 'Garden']);
        $stmt->execute(['201', 2, 2, 'available', 'king', 'City']);
        $stmt->execute(['202', 2, 2, 'available', 'king', 'City']);
        $stmt->execute(['203', 2, 2, 'available', 'queen', 'City']);
        $stmt->execute(['301', 3, 3, 'available', 'king', 'Ocean']);
        $stmt->execute(['302', 3, 3, 'available', 'king', 'Ocean']);
        $stmt->execute(['401', 4, 4, 'available', 'king', 'Ocean']);
        $stmt->execute(['501', 1, 5, 'available', 'queen', 'Garden']);
        
        echo "Rooms inserted successfully!<br>";
    } else {
        echo "Rooms already exist ({$result['count']} rooms found).<br>";
    }
    
} catch (PDOException $e) {
    echo "Error with rooms: " . $e->getMessage() . "<br>";
}

// Display current data
echo "<h2>Current Room Types:</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Type Name</th><th>Base Price</th><th>Max Occupancy</th></tr>";
try {
    $stmt = $pdo->query("SELECT * FROM room_types ORDER BY room_type_id");
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . $row['room_type_id'] . "</td>";
        echo "<td>" . $row['type_name'] . "</td>";
        echo "<td>₱" . number_format($row['base_price'], 2) . "</td>";
        echo "<td>" . $row['max_occupancy'] . "</td>";
        echo "</tr>";
    }
} catch (PDOException $e) {
    echo "<tr><td colspan='4'>Error: " . $e->getMessage() . "</td></tr>";
}
echo "</table>";

echo "<h2>Current Rooms:</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Room Number</th><th>Type ID</th><th>Floor</th><th>Status</th><th>Bed Type</th></tr>";
try {
    $stmt = $pdo->query("SELECT * FROM rooms ORDER BY room_id");
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . $row['room_id'] . "</td>";
        echo "<td>" . $row['room_number'] . "</td>";
        echo "<td>" . $row['room_type_id'] . "</td>";
        echo "<td>" . $row['floor_number'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['bed_type'] . "</td>";
        echo "</tr>";
    }
} catch (PDOException $e) {
    echo "<tr><td colspan='6'>Error: " . $e->getMessage() . "</td></tr>";
}
echo "</table>";

echo "<h2>Setup Complete!</h2>";
echo "<p>Now you can visit <a href='rooms.php'>rooms.php</a> to see the rooms.</p>";
?>

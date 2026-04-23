<?php
/**
 * Complete Database Setup Script
 * Run this once to initialize the hotel management database
 */

$dbHost = 'localhost';
$dbName = 'hotel_management';
$dbUser = 'root';
$dbPass = '';

echo "<h1>Hotel Management Database Setup</h1>";

try {
    // Connect without database first to create it
    $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbName");
    echo "<p>✓ Database '$dbName' created or already exists</p>";
    
    // Select the database
    $pdo->exec("USE $dbName");
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Create tables
echo "<h2>Creating tables...</h2>";

try {
    // Users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        user_id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role ENUM('admin', 'manager', 'receptionist') DEFAULT 'receptionist',
        profile_image VARCHAR(255),
        phone VARCHAR(20),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "<p>✓ Users table created</p>";
} catch (PDOException $e) {
    echo "<p>Users table: " . $e->getMessage() . "</p>";
}

try {
    // Room types table
    $pdo->exec("CREATE TABLE IF NOT EXISTS room_types (
        room_type_id INT PRIMARY KEY AUTO_INCREMENT,
        type_name VARCHAR(50) UNIQUE NOT NULL,
        description TEXT,
        base_price DECIMAL(10, 2) NOT NULL,
        max_occupancy INT NOT NULL,
        amenities TEXT,
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "<p>✓ Room types table created</p>";
} catch (PDOException $e) {
    echo "<p>Room types table: " . $e->getMessage() . "</p>";
}

try {
    // Rooms table
    $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
        room_id INT PRIMARY KEY AUTO_INCREMENT,
        room_number VARCHAR(20) UNIQUE NOT NULL,
        room_type_id INT NOT NULL,
        floor_number INT,
        status ENUM('available', 'occupied', 'maintenance', 'cleaning', 'reserved') DEFAULT 'available',
        bed_type ENUM('single', 'double', 'queen', 'king', 'twin') DEFAULT 'queen',
        smoking_allowed BOOLEAN DEFAULT FALSE,
        view_type VARCHAR(50),
        square_footage INT,
        last_maintenance_date DATE,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (room_type_id) REFERENCES room_types(room_type_id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "<p>✓ Rooms table created</p>";
} catch (PDOException $e) {
    echo "<p>Rooms table: " . $e->getMessage() . "</p>";
}

// Insert sample data if tables are empty
echo "<h2>Inserting sample data...</h2>";

// Check if room_types has data
$stmt = $pdo->query("SELECT COUNT(*) as count FROM room_types");
if ($stmt->fetch()['count'] == 0) {
    $stmt = $pdo->prepare("INSERT INTO room_types (type_name, description, base_price, max_occupancy, amenities) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['Standard Room', 'Comfortable room with basic amenities', 2500.00, 2, 'WiFi, TV, AC, Mini-fridge']);
    $stmt->execute(['Deluxe Room', 'Spacious room with premium amenities', 4500.00, 2, 'WiFi, Smart TV, AC, Mini-bar, Balcony']);
    $stmt->execute(['Suite', 'Luxurious suite with separate living area', 8500.00, 4, 'WiFi, Smart TV, AC, Mini-bar, Kitchenette, Balcony']);
    $stmt->execute(['Family Room', 'Large room designed for families', 5500.00, 5, 'WiFi, TV, AC, Mini-fridge, Extra beds']);
    echo "<p>✓ Room types sample data inserted</p>";
} else {
    echo "<p>✓ Room types already have data</p>";
}

// Check if rooms has data
$stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms");
if ($stmt->fetch()['count'] == 0) {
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
    echo "<p>✓ Rooms sample data inserted</p>";
} else {
    echo "<p>✓ Rooms already have data</p>";
}

// Check if users has data
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
if ($stmt->fetch()['count'] == 0) {
    // Insert default admin user (password: admin123)
    $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@hotel.com', $passwordHash, 'Administrator', 'admin', 'active']);
    echo "<p>✓ Default user inserted (admin/admin123)</p>";
} else {
    echo "<p>✓ Users already have data</p>";
}

// Display current data
echo "<h2>Current Rooms in Database:</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Room ID</th><th>Room Number</th><th>Type</th><th>Floor</th><th>Status</th><th>Bed Type</th><th>View</th></tr>";

$stmt = $pdo->query("
    SELECT r.room_id, r.room_number, rt.type_name, r.floor_number, r.status, r.bed_type, r.view_type 
    FROM rooms r 
    LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id 
    ORDER BY r.room_number
");

while ($row = $stmt->fetch()) {
    echo "<tr>";
    echo "<td>" . $row['room_id'] . "</td>";
    echo "<td><strong>" . $row['room_number'] . "</strong></td>";
    echo "<td>" . $row['type_name'] . "</td>";
    echo "<td>" . $row['floor_number'] . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "<td>" . $row['bed_type'] . "</td>";
    echo "<td>" . $row['view_type'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Setup Complete!</h2>";
echo "<p>You can now:</p>";
echo "<ul>";
echo "<li><a href='rooms.php'>Go to Rooms Management (PHP)</a></li>";
echo "<li><a href='index.php'>Go to Dashboard (PHP)</a></li>";
echo "</ul>";
echo "<p><strong>Note:</strong> If using the React app, make sure to run the development server and it will fetch rooms from the same database.</p>";
?>

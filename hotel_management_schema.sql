-- ============================================
-- Hotel Management System - MySQL Schema
-- Database: hotel_management
-- Version: 1.0
-- Date: 2026-02-18
-- ============================================

-- Drop database if exists (WARNING: This will delete all data!)
-- Uncomment the line below only if you want to recreate the database
-- DROP DATABASE IF EXISTS hotel_management;

-- Create database
CREATE DATABASE IF NOT EXISTS hotel_management;
USE hotel_management;

-- Set character set
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ============================================
-- TABLE CREATION
-- ============================================

-- Table 1: Users (Admin Authentication)
CREATE TABLE users (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 2: Guests
CREATE TABLE guests (
    guest_id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    id_number VARCHAR(50),
    id_type ENUM('passport', 'drivers_license', 'national_id') DEFAULT 'passport',
    address TEXT,
    city VARCHAR(100),
    country VARCHAR(100),
    postal_code VARCHAR(20),
    date_of_birth DATE,
    nationality VARCHAR(50),
    vip_status BOOLEAN DEFAULT FALSE,
    preferences TEXT,
    special_requests TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 3: Room Types
CREATE TABLE room_types (
    room_type_id INT PRIMARY KEY AUTO_INCREMENT,
    type_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    base_price DECIMAL(10, 2) NOT NULL,
    max_occupancy INT NOT NULL,
    amenities TEXT,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 4: Rooms
CREATE TABLE rooms (
    room_id INT PRIMARY KEY AUTO_INCREMENT,
    room_number VARCHAR(20) UNIQUE NOT NULL,
    room_type_id INT NOT NULL,
    floor_number INT,
    status ENUM('available', 'occupied', 'maintenance', 'cleaning', 'reserved') DEFAULT 'available',
    bed_type ENUM('single', 'double', 'queen', 'king', 'twin') DEFAULT 'queen',
    smoking_allowed BOOLEAN DEFAULT FALSE,
    view_type VARCHAR(50),
    square_footage INT,
    custom_price DECIMAL(10, 2) COMMENT 'Custom price for this specific room (overrides room type base price)',
    last_maintenance_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (room_type_id) REFERENCES room_types(room_type_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 5: Bookings
CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_reference VARCHAR(20) UNIQUE NOT NULL,
    guest_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    num_adults INT NOT NULL DEFAULT 1,
    num_children INT DEFAULT 0,
    booking_status ENUM('confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show') DEFAULT 'confirmed',
    booking_source ENUM('walk_in', 'phone', 'email', 'website', 'third_party') DEFAULT 'walk_in',
    total_amount DECIMAL(10, 2) NOT NULL,
    deposit_amount DECIMAL(10, 2) DEFAULT 0.00,
    special_requests TEXT,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    checked_in_at TIMESTAMP NULL,
    checked_out_at TIMESTAMP NULL,
    cancelled_at TIMESTAMP NULL,
    cancellation_reason TEXT,
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 6: Bills/Invoices
CREATE TABLE bills (
    bill_id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    booking_id INT NOT NULL,
    guest_id INT NOT NULL,
    bill_date DATE NOT NULL,
    due_date DATE NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    tax_amount DECIMAL(10, 2) DEFAULT 0.00,
    discount_amount DECIMAL(10, 2) DEFAULT 0.00,
    total_amount DECIMAL(10, 2) NOT NULL,
    amount_paid DECIMAL(10, 2) DEFAULT 0.00,
    balance_due DECIMAL(10, 2) NOT NULL,
    bill_status ENUM('paid', 'pending', 'partial', 'overdue', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cash', 'credit_card', 'debit_card', 'bank_transfer', 'mobile_payment', 'other'),
    payment_reference VARCHAR(100),
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    paid_at TIMESTAMP NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE RESTRICT,
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 7: Bill Line Items
CREATE TABLE bill_line_items (
    line_item_id INT PRIMARY KEY AUTO_INCREMENT,
    bill_id INT NOT NULL,
    item_type ENUM('room_charge', 'food_beverage', 'service', 'tax', 'other') NOT NULL,
    description VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10, 2) NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    date_charged DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bill_id) REFERENCES bills(bill_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 8: Payments
CREATE TABLE payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    bill_id INT NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('cash', 'credit_card', 'debit_card', 'bank_transfer', 'mobile_payment', 'other') NOT NULL,
    transaction_reference VARCHAR(100),
    card_last_four VARCHAR(4),
    payment_status ENUM('completed', 'pending', 'failed', 'refunded') DEFAULT 'completed',
    notes TEXT,
    processed_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bill_id) REFERENCES bills(bill_id) ON DELETE RESTRICT,
    FOREIGN KEY (processed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 9: Guest Feedback
CREATE TABLE guest_feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    guest_id INT NOT NULL,
    booking_id INT,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    category ENUM('room_quality', 'service', 'cleanliness', 'amenities', 'value', 'general') DEFAULT 'general',
    feedback_text TEXT,
    response_text TEXT,
    status ENUM('new', 'in_review', 'responded', 'resolved', 'archived') DEFAULT 'new',
    is_public BOOLEAN DEFAULT TRUE,
    sentiment ENUM('positive', 'neutral', 'negative'),
    responded_by INT,
    responded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL,
    FOREIGN KEY (responded_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table 10: Analytics Events (Optional)
CREATE TABLE analytics_events (
    event_id INT PRIMARY KEY AUTO_INCREMENT,
    event_type VARCHAR(50) NOT NULL,
    event_category VARCHAR(50),
    user_id INT,
    booking_id INT,
    room_id INT,
    guest_id INT,
    event_data JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE SET NULL,
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INDEXES FOR PERFORMANCE OPTIMIZATION
-- ============================================

-- Users indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_status ON users(status);

-- Guests indexes
CREATE INDEX idx_guests_email ON guests(email);
CREATE INDEX idx_guests_phone ON guests(phone);
CREATE INDEX idx_guests_name ON guests(last_name, first_name);

-- Rooms indexes
CREATE INDEX idx_rooms_status ON rooms(status);
CREATE INDEX idx_rooms_type ON rooms(room_type_id);
CREATE INDEX idx_rooms_floor ON rooms(floor_number);

-- Bookings indexes
CREATE INDEX idx_bookings_reference ON bookings(booking_reference);
CREATE INDEX idx_bookings_guest ON bookings(guest_id);
CREATE INDEX idx_bookings_room ON bookings(room_id);
CREATE INDEX idx_bookings_dates ON bookings(check_in_date, check_out_date);
CREATE INDEX idx_bookings_status ON bookings(booking_status);

-- Bills indexes
CREATE INDEX idx_bills_invoice ON bills(invoice_number);
CREATE INDEX idx_bills_booking ON bills(booking_id);
CREATE INDEX idx_bills_guest ON bills(guest_id);
CREATE INDEX idx_bills_status ON bills(bill_status);
CREATE INDEX idx_bills_date ON bills(bill_date);

-- Bill Line Items indexes
CREATE INDEX idx_line_items_bill ON bill_line_items(bill_id);

-- Payments indexes
CREATE INDEX idx_payments_bill ON payments(bill_id);
CREATE INDEX idx_payments_date ON payments(payment_date);

-- Guest Feedback indexes
CREATE INDEX idx_feedback_guest ON guest_feedback(guest_id);
CREATE INDEX idx_feedback_booking ON guest_feedback(booking_id);
CREATE INDEX idx_feedback_status ON guest_feedback(status);
CREATE INDEX idx_feedback_rating ON guest_feedback(rating);

-- Analytics Events indexes
CREATE INDEX idx_events_type ON analytics_events(event_type);
CREATE INDEX idx_events_date ON analytics_events(created_at);

-- ============================================
-- VIEWS FOR ANALYTICS
-- ============================================

-- View: Daily Revenue Summary
CREATE VIEW daily_revenue AS
SELECT 
    DATE(bill_date) as date,
    COUNT(DISTINCT bill_id) as total_bills,
    SUM(total_amount) as total_revenue,
    SUM(amount_paid) as collected_amount,
    SUM(balance_due) as pending_amount
FROM bills
GROUP BY DATE(bill_date)
ORDER BY date DESC;

-- View: Room Occupancy Statistics
CREATE VIEW room_occupancy_stats AS
SELECT 
    DATE(check_in_date) as date,
    COUNT(*) as bookings_count,
    COUNT(DISTINCT room_id) as rooms_occupied,
    (SELECT COUNT(*) FROM rooms WHERE status = 'available') as rooms_available
FROM bookings
WHERE booking_status IN ('confirmed', 'checked_in')
GROUP BY DATE(check_in_date);

-- View: Guest Satisfaction Summary
CREATE VIEW guest_satisfaction AS
SELECT 
    category,
    COUNT(*) as feedback_count,
    AVG(rating) as average_rating,
    SUM(CASE WHEN sentiment = 'positive' THEN 1 ELSE 0 END) as positive_count,
    SUM(CASE WHEN sentiment = 'negative' THEN 1 ELSE 0 END) as negative_count
FROM guest_feedback
GROUP BY category;

-- View: Current Room Status Overview
CREATE VIEW room_status_overview AS
SELECT 
    status,
    COUNT(*) as room_count,
    ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM rooms)), 2) as percentage
FROM rooms
GROUP BY status;

-- View: Today's Activities
CREATE VIEW todays_activities AS
SELECT 
    'check_in' as activity_type,
    COUNT(*) as count
FROM bookings
WHERE check_in_date = CURDATE() AND booking_status = 'confirmed'
UNION ALL
SELECT 
    'check_out' as activity_type,
    COUNT(*) as count
FROM bookings
WHERE check_out_date = CURDATE() AND booking_status = 'checked_in';

-- ============================================
-- TRIGGERS FOR AUTOMATION
-- ============================================

-- Trigger 1: Auto-update room status on check-in
DELIMITER //
CREATE TRIGGER update_room_on_checkin
AFTER UPDATE ON bookings
FOR EACH ROW
BEGIN
    IF NEW.booking_status = 'checked_in' AND OLD.booking_status = 'confirmed' THEN
        UPDATE rooms SET status = 'occupied' WHERE room_id = NEW.room_id;
    END IF;
END//
DELIMITER ;

-- Trigger 2: Auto-update room status on check-out
DELIMITER //
CREATE TRIGGER update_room_on_checkout
AFTER UPDATE ON bookings
FOR EACH ROW
BEGIN
    IF NEW.booking_status = 'checked_out' AND OLD.booking_status = 'checked_in' THEN
        UPDATE rooms SET status = 'cleaning' WHERE room_id = NEW.room_id;
    END IF;
END//
DELIMITER ;

-- Trigger 3: Auto-calculate bill balance
DELIMITER //
CREATE TRIGGER calculate_bill_balance
BEFORE UPDATE ON bills
FOR EACH ROW
BEGIN
    SET NEW.balance_due = NEW.total_amount - NEW.amount_paid;
    
    IF NEW.balance_due <= 0 THEN
        SET NEW.bill_status = 'paid';
    ELSEIF NEW.amount_paid > 0 THEN
        SET NEW.bill_status = 'partial';
    END IF;
END//
DELIMITER ;

-- Trigger 4: Automatically set overdue status for bills
DELIMITER //
CREATE TRIGGER check_bill_overdue
BEFORE UPDATE ON bills
FOR EACH ROW
BEGIN
    IF NEW.due_date < CURDATE() AND NEW.balance_due > 0 AND NEW.bill_status != 'paid' THEN
        SET NEW.bill_status = 'overdue';
    END IF;
END//
DELIMITER ;

-- ============================================
-- STORED PROCEDURES
-- ============================================

-- Procedure 1: Check room availability
DELIMITER //
CREATE PROCEDURE check_room_availability(
    IN p_check_in DATE,
    IN p_check_out DATE,
    IN p_room_type_id INT
)
BEGIN
    SELECT r.*, rt.type_name, rt.base_price
    FROM rooms r
    JOIN room_types rt ON r.room_type_id = rt.room_type_id
    WHERE r.room_type_id = p_room_type_id
    AND r.status = 'available'
    AND r.room_id NOT IN (
        SELECT room_id FROM bookings
        WHERE booking_status IN ('confirmed', 'checked_in')
        AND (
            (check_in_date <= p_check_in AND check_out_date > p_check_in)
            OR (check_in_date < p_check_out AND check_out_date >= p_check_out)
            OR (check_in_date >= p_check_in AND check_out_date <= p_check_out)
        )
    );
END//
DELIMITER ;

-- Procedure 2: Process payment
DELIMITER //
CREATE PROCEDURE process_payment(
    IN p_bill_id INT,
    IN p_amount DECIMAL(10,2),
    IN p_payment_method VARCHAR(50),
    IN p_transaction_ref VARCHAR(100),
    IN p_processed_by INT
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'Error processing payment' AS error;
    END;
    
    START TRANSACTION;
    
    -- Insert payment record
    INSERT INTO payments (bill_id, amount, payment_method, transaction_reference, processed_by)
    VALUES (p_bill_id, p_amount, p_payment_method, p_transaction_ref, p_processed_by);
    
    -- Update bill
    UPDATE bills 
    SET amount_paid = amount_paid + p_amount,
        balance_due = total_amount - (amount_paid + p_amount),
        bill_status = CASE 
            WHEN (amount_paid + p_amount) >= total_amount THEN 'paid'
            WHEN (amount_paid + p_amount) > 0 THEN 'partial'
            ELSE 'pending'
        END,
        paid_at = CASE 
            WHEN (amount_paid + p_amount) >= total_amount THEN CURRENT_TIMESTAMP
            ELSE paid_at
        END
    WHERE bill_id = p_bill_id;
    
    COMMIT;
    SELECT 'Payment processed successfully' AS success;
END//
DELIMITER ;

-- Procedure 3: Generate booking reference
DELIMITER //
CREATE PROCEDURE generate_booking_reference(
    OUT p_booking_ref VARCHAR(20)
)
BEGIN
    DECLARE ref_exists INT DEFAULT 1;
    DECLARE new_ref VARCHAR(20);
    
    WHILE ref_exists > 0 DO
        SET new_ref = CONCAT('BK', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(FLOOR(RAND() * 9999), 4, '0'));
        SELECT COUNT(*) INTO ref_exists FROM bookings WHERE booking_reference = new_ref;
    END WHILE;
    
    SET p_booking_ref = new_ref;
END//
DELIMITER ;

-- Procedure 4: Get dashboard statistics
DELIMITER //
CREATE PROCEDURE get_dashboard_stats()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM bookings WHERE booking_status = 'confirmed' AND check_in_date = CURDATE()) as todays_checkins,
        (SELECT COUNT(*) FROM bookings WHERE booking_status = 'checked_in' AND check_out_date = CURDATE()) as todays_checkouts,
        (SELECT COUNT(*) FROM rooms WHERE status = 'occupied') as occupied_rooms,
        (SELECT COUNT(*) FROM rooms WHERE status = 'available') as available_rooms,
        (SELECT COUNT(*) FROM bookings WHERE booking_status IN ('confirmed', 'checked_in')) as active_bookings,
        (SELECT SUM(total_amount) FROM bills WHERE bill_date = CURDATE()) as todays_revenue,
        (SELECT COUNT(*) FROM bills WHERE bill_status IN ('pending', 'overdue')) as pending_bills,
        (SELECT COUNT(*) FROM guest_feedback WHERE status = 'new') as new_feedback;
END//
DELIMITER ;

-- Procedure 5: Create complete booking with bill
DELIMITER //
CREATE PROCEDURE create_complete_booking(
    IN p_guest_id INT,
    IN p_room_id INT,
    IN p_check_in DATE,
    IN p_check_out DATE,
    IN p_num_adults INT,
    IN p_num_children INT,
    IN p_total_amount DECIMAL(10,2),
    IN p_deposit_amount DECIMAL(10,2),
    IN p_created_by INT,
    OUT p_booking_id INT,
    OUT p_bill_id INT
)
BEGIN
    DECLARE v_booking_ref VARCHAR(20);
    DECLARE v_invoice_num VARCHAR(20);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'Error creating booking' AS error;
    END;
    
    START TRANSACTION;
    
    -- Generate booking reference
    CALL generate_booking_reference(v_booking_ref);
    
    -- Create booking
    INSERT INTO bookings (
        booking_reference, guest_id, room_id, check_in_date, check_out_date,
        num_adults, num_children, total_amount, deposit_amount, created_by
    ) VALUES (
        v_booking_ref, p_guest_id, p_room_id, p_check_in, p_check_out,
        p_num_adults, p_num_children, p_total_amount, p_deposit_amount, p_created_by
    );
    
    SET p_booking_id = LAST_INSERT_ID();
    
    -- Generate invoice number
    SET v_invoice_num = CONCAT('INV', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(p_booking_id, 5, '0'));
    
    -- Create bill
    INSERT INTO bills (
        invoice_number, booking_id, guest_id, bill_date, due_date,
        subtotal, tax_amount, total_amount, balance_due, amount_paid, created_by
    ) VALUES (
        v_invoice_num, p_booking_id, p_guest_id, CURDATE(), p_check_out,
        p_total_amount, 0, p_total_amount, p_total_amount - p_deposit_amount, p_deposit_amount, p_created_by
    );
    
    SET p_bill_id = LAST_INSERT_ID();
    
    -- Update room status to reserved
    UPDATE rooms SET status = 'reserved' WHERE room_id = p_room_id;
    
    COMMIT;
    SELECT 'Booking created successfully' AS success, p_booking_id as booking_id, p_bill_id as bill_id;
END//
DELIMITER ;

-- ============================================
-- SAMPLE DATA FOR TESTING
-- ============================================

-- Insert sample admin user (password: admin123 - hashed with bcrypt)
INSERT INTO users (username, email, password_hash, full_name, role, status) VALUES
('admin', 'admin@hotelmanagement.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Administrator', 'admin', 'active'),
('manager', 'manager@hotelmanagement.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Manager', 'manager', 'active'),
('receptionist', 'reception@hotelmanagement.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mike Reception', 'receptionist', 'active');

-- Insert room types
INSERT INTO room_types (type_name, description, base_price, max_occupancy, amenities) VALUES
('Standard Room', 'Comfortable room with basic amenities perfect for short stays', 99.99, 2, 'WiFi, TV, AC, Mini-fridge, Coffee maker'),
('Deluxe Room', 'Spacious room with premium amenities and city views', 149.99, 2, 'WiFi, Smart TV, AC, Mini-bar, Balcony, Premium bedding'),
('Suite', 'Luxurious suite with separate living area and premium services', 249.99, 4, 'WiFi, Smart TV, AC, Mini-bar, Kitchenette, Balcony, Living area'),
('Presidential Suite', 'Top-tier luxury suite with exclusive amenities and services', 499.99, 6, 'All amenities + Butler service, Jacuzzi, Premium view, Dining area, Multiple bedrooms'),
('Family Room', 'Large room designed for families with connecting options', 179.99, 5, 'WiFi, TV, AC, Mini-fridge, Extra beds, Child-friendly amenities');

-- Insert sample rooms
INSERT INTO rooms (room_number, room_type_id, floor_number, status, bed_type, view_type) VALUES
('101', 1, 1, 'available', 'queen', 'Garden'),
('102', 1, 1, 'available', 'double', 'Garden'),
('103', 1, 1, 'available', 'queen', 'Garden'),
('201', 2, 2, 'available', 'king', 'City'),
('202', 2, 2, 'available', 'king', 'City'),
('203', 2, 2, 'available', 'queen', 'City'),
('301', 3, 3, 'available', 'king', 'Ocean'),
('302', 3, 3, 'available', 'king', 'Ocean'),
('401', 4, 4, 'available', 'king', 'Ocean'),
('501', 5, 5, 'available', 'queen', 'Garden');

-- Insert sample guests
INSERT INTO guests (first_name, last_name, email, phone, id_type, id_number, country, nationality, vip_status) VALUES
('John', 'Smith', 'john.smith@email.com', '+1234567890', 'passport', 'P123456', 'USA', 'American', FALSE),
('Sarah', 'Johnson', 'sarah.j@email.com', '+1234567891', 'drivers_license', 'DL987654', 'USA', 'American', TRUE),
('Michael', 'Brown', 'michael.b@email.com', '+1234567892', 'passport', 'P789012', 'Canada', 'Canadian', FALSE),
('Emma', 'Wilson', 'emma.w@email.com', '+1234567893', 'passport', 'P345678', 'UK', 'British', TRUE),
('David', 'Lee', 'david.lee@email.com', '+1234567894', 'national_id', 'N123456', 'Singapore', 'Singaporean', FALSE);

-- Insert sample bookings
-- Using dates relative to 2026-02-18 for dashboard check-in/check-out display
INSERT INTO bookings (booking_reference, guest_id, room_id, check_in_date, check_out_date, num_adults, num_children, booking_status, booking_source, total_amount, deposit_amount, created_by) VALUES
('BK2026021801', 1, 1, '2026-02-18', '2026-02-20', 2, 0, 'confirmed', 'website', 299.97, 100.00, 1),
('BK2026021802', 2, 4, '2026-02-18', '2026-02-19', 2, 1, 'checked_in', 'phone', 449.97, 150.00, 1),
('BK2026021803', 3, 7, '2026-02-20', '2026-02-22', 2, 2, 'confirmed', 'email', 749.97, 250.00, 1);

-- Insert sample bills
INSERT INTO bills (invoice_number, booking_id, guest_id, bill_date, due_date, subtotal, tax_amount, total_amount, balance_due, amount_paid, bill_status, created_by) VALUES
('INV2026021800001', 1, 1, '2026-02-18', '2026-02-23', 299.97, 29.99, 329.96, 229.96, 100.00, 'partial', 1),
('INV2026021800002', 2, 2, '2026-02-18', '2026-02-22', 449.97, 44.99, 494.96, 344.96, 150.00, 'partial', 1),
('INV2026021800003', 3, 3, '2026-02-18', '2026-03-01', 1249.95, 124.99, 1374.94, 874.94, 500.00, 'partial', 1);

-- Insert sample bill line items
INSERT INTO bill_line_items (bill_id, item_type, description, quantity, unit_price, total_price, date_charged) VALUES
(1, 'room_charge', 'Standard Room - 3 nights', 3, 99.99, 299.97, '2026-02-18'),
(1, 'tax', 'Room tax (10%)', 1, 29.99, 29.99, '2026-02-18'),
(2, 'room_charge', 'Deluxe Room - 3 nights', 3, 149.99, 449.97, '2026-02-18'),
(2, 'tax', 'Room tax (10%)', 1, 44.99, 44.99, '2026-02-18'),
(3, 'room_charge', 'Suite - 5 nights', 5, 249.99, 1249.95, '2026-02-18'),
(3, 'tax', 'Room tax (10%)', 1, 124.99, 124.99, '2026-02-18');

-- Insert sample payments
INSERT INTO payments (bill_id, amount, payment_method, transaction_reference, payment_status, processed_by) VALUES
(1, 100.00, 'credit_card', 'TXN123456', 'completed', 1),
(2, 150.00, 'debit_card', 'TXN123457', 'completed', 1),
(3, 500.00, 'bank_transfer', 'TXN123458', 'completed', 1);

-- Insert sample guest feedback
INSERT INTO guest_feedback (guest_id, booking_id, rating, category, feedback_text, status, sentiment) VALUES
(1, 1, 5, 'general', 'Excellent service and clean rooms. Staff was very helpful!', 'new', 'positive'),
(2, 2, 4, 'room_quality', 'Great room with beautiful view. Could improve breakfast options.', 'new', 'positive'),
(3, 3, 5, 'service', 'Outstanding experience! The suite was luxurious and staff exceeded expectations.', 'new', 'positive');

-- ============================================
-- COMPLETION MESSAGE
-- ============================================

SELECT 'Hotel Management System database created successfully!' AS Status;
SELECT 'Total tables created: 10' AS Info;
SELECT 'Sample data inserted for testing' AS Info;
SELECT 'Default admin credentials - Username: admin, Password: admin123' AS Info;

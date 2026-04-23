# Hotel Management System - Database Design Guide

## Overview
This guide provides a complete database schema for an Engagement Hotel Management System with 7 modules: Dashboard, Bookings, Rooms, Analytics, Guest Experience, and Bill Payment.

---

## Database Architecture

### Entity Relationship Diagram (ERD) Summary
```
Users (Admin) → Manages → Bookings, Rooms, Guests, Bills
Guests → Has Many → Bookings
Bookings → Belongs To → Guest, Room
Bookings → Has One → Bill
Rooms → Has Many → Bookings
Bills → Belongs To → Booking
Guest Experience (Feedback) → Belongs To → Guest, Booking
```

---

## Table Schemas

### 1. Users Table (Admin Authentication)
Stores admin user credentials and profile information.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_status ON users(status);
```

---

### 2. Guests Table
Stores guest/customer information.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_guests_email ON guests(email);
CREATE INDEX idx_guests_phone ON guests(phone);
CREATE INDEX idx_guests_name ON guests(last_name, first_name);
```

---

### 3. Room Types Table
Defines different categories of rooms available.

```sql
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
);
```

**Example Room Types:**
- Standard Room
- Deluxe Room
- Suite
- Presidential Suite
- Family Room

---

### 4. Rooms Table
Individual room inventory with status tracking.

```sql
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
    last_maintenance_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (room_type_id) REFERENCES room_types(room_type_id) ON DELETE RESTRICT
);
```

**Indexes:**
```sql
CREATE INDEX idx_rooms_status ON rooms(status);
CREATE INDEX idx_rooms_type ON rooms(room_type_id);
CREATE INDEX idx_rooms_floor ON rooms(floor_number);
```

---

### 5. Bookings Table
Core booking/reservation management.

```sql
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
    cancelled_at TIMESTAMP NULL,
    cancellation_reason TEXT,
    FOREIGN KEY (guest_id) REFERENCES guests(guest_id) ON DELETE RESTRICT,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);
```

**Indexes:**
```sql
CREATE INDEX idx_bookings_reference ON bookings(booking_reference);
CREATE INDEX idx_bookings_guest ON bookings(guest_id);
CREATE INDEX idx_bookings_room ON bookings(room_id);
CREATE INDEX idx_bookings_dates ON bookings(check_in_date, check_out_date);
CREATE INDEX idx_bookings_status ON bookings(booking_status);
```

---

### 6. Bills/Invoices Table
Financial transactions and billing information.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_bills_invoice ON bills(invoice_number);
CREATE INDEX idx_bills_booking ON bills(booking_id);
CREATE INDEX idx_bills_guest ON bills(guest_id);
CREATE INDEX idx_bills_status ON bills(bill_status);
CREATE INDEX idx_bills_date ON bills(bill_date);
```

---

### 7. Bill Line Items Table
Detailed breakdown of charges on each bill.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_line_items_bill ON bill_line_items(bill_id);
```

---

### 8. Payments Table
Individual payment transactions.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_payments_bill ON payments(bill_id);
CREATE INDEX idx_payments_date ON payments(payment_date);
```

---

### 9. Guest Experience/Feedback Table
Guest reviews and feedback management.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_feedback_guest ON guest_feedback(guest_id);
CREATE INDEX idx_feedback_booking ON guest_feedback(booking_id);
CREATE INDEX idx_feedback_status ON guest_feedback(status);
CREATE INDEX idx_feedback_rating ON guest_feedback(rating);
```

---

### 10. Analytics Events Table (Optional)
For tracking user actions and system events for analytics.

```sql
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
);
```

**Indexes:**
```sql
CREATE INDEX idx_events_type ON analytics_events(event_type);
CREATE INDEX idx_events_date ON analytics_events(created_at);
```

---

## Sample Data for Testing

### Insert Room Types
```sql
INSERT INTO room_types (type_name, description, base_price, max_occupancy, amenities) VALUES
('Standard Room', 'Comfortable room with basic amenities', 99.99, 2, 'WiFi, TV, AC, Mini-fridge'),
('Deluxe Room', 'Spacious room with premium amenities', 149.99, 2, 'WiFi, Smart TV, AC, Mini-bar, Balcony'),
('Suite', 'Luxurious suite with separate living area', 249.99, 4, 'WiFi, Smart TV, AC, Mini-bar, Kitchenette, Balcony'),
('Presidential Suite', 'Top-tier luxury suite with premium services', 499.99, 6, 'All amenities + Butler service, Jacuzzi, Premium view');
```

### Insert Sample Rooms
```sql
INSERT INTO rooms (room_number, room_type_id, floor_number, status, bed_type, view_type) VALUES
('101', 1, 1, 'available', 'queen', 'Garden'),
('102', 1, 1, 'available', 'double', 'Garden'),
('201', 2, 2, 'available', 'king', 'City'),
('202', 2, 2, 'occupied', 'king', 'City'),
('301', 3, 3, 'available', 'king', 'Ocean'),
('401', 4, 4, 'available', 'king', 'Ocean');
```

### Insert Sample Admin User
```sql
INSERT INTO users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@hotelmanagement.com', '$2y$10$example_hash_here', 'John Administrator', 'admin');
```

---

## Database Views for Analytics

### View: Daily Revenue Summary
```sql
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
```

### View: Room Occupancy Rate
```sql
CREATE VIEW room_occupancy_stats AS
SELECT 
    DATE(check_in_date) as date,
    COUNT(*) as bookings_count,
    COUNT(DISTINCT room_id) as rooms_occupied,
    (SELECT COUNT(*) FROM rooms WHERE status = 'available') as rooms_available
FROM bookings
WHERE booking_status IN ('confirmed', 'checked_in')
GROUP BY DATE(check_in_date);
```

### View: Guest Satisfaction Summary
```sql
CREATE VIEW guest_satisfaction AS
SELECT 
    category,
    COUNT(*) as feedback_count,
    AVG(rating) as average_rating,
    SUM(CASE WHEN sentiment = 'positive' THEN 1 ELSE 0 END) as positive_count,
    SUM(CASE WHEN sentiment = 'negative' THEN 1 ELSE 0 END) as negative_count
FROM guest_feedback
GROUP BY category;
```

---

## Common SQL Queries for CRUD Operations

### CREATE Operations

#### 1. Create New Booking
```sql
INSERT INTO bookings (
    booking_reference, guest_id, room_id, check_in_date, check_out_date, 
    num_adults, total_amount, created_by
) VALUES (
    'BK20260218001', 1, 101, '2026-03-01', '2026-03-05', 
    2, 399.96, 1
);
```

#### 2. Create New Guest
```sql
INSERT INTO guests (
    first_name, last_name, email, phone, id_type, id_number, country
) VALUES (
    'Jane', 'Doe', 'jane.doe@email.com', '+1234567890', 
    'passport', 'P123456', 'USA'
);
```

#### 3. Create New Bill
```sql
INSERT INTO bills (
    invoice_number, booking_id, guest_id, bill_date, due_date, 
    subtotal, tax_amount, total_amount, balance_due, created_by
) VALUES (
    'INV20260218001', 1, 1, '2026-02-18', '2026-02-18', 
    399.96, 39.99, 439.95, 439.95, 1
);
```

---

### READ Operations

#### 1. Get All Available Rooms
```sql
SELECT r.*, rt.type_name, rt.base_price, rt.max_occupancy
FROM rooms r
JOIN room_types rt ON r.room_type_id = rt.room_type_id
WHERE r.status = 'available'
ORDER BY r.room_number;
```

#### 2. Get Booking Details with Guest and Room Info
```sql
SELECT 
    b.*,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name,
    g.email, g.phone,
    r.room_number,
    rt.type_name as room_type
FROM bookings b
JOIN guests g ON b.guest_id = g.guest_id
JOIN rooms r ON b.room_id = r.room_id
JOIN room_types rt ON r.room_type_id = rt.room_type_id
WHERE b.booking_id = 1;
```

#### 3. Get All Pending Bills
```sql
SELECT 
    bi.*,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name,
    b.booking_reference,
    r.room_number
FROM bills bi
JOIN guests g ON bi.guest_id = g.guest_id
JOIN bookings b ON bi.booking_id = b.booking_id
JOIN rooms r ON b.room_id = r.room_id
WHERE bi.bill_status IN ('pending', 'partial', 'overdue')
ORDER BY bi.due_date;
```

#### 4. Get Today's Check-ins
```sql
SELECT 
    b.*,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name,
    g.phone,
    r.room_number,
    rt.type_name
FROM bookings b
JOIN guests g ON b.guest_id = g.guest_id
JOIN rooms r ON b.room_id = r.room_id
JOIN room_types rt ON r.room_type_id = rt.room_type_id
WHERE b.check_in_date = CURDATE()
AND b.booking_status = 'confirmed'
ORDER BY b.check_in_date;
```

#### 5. Get Guest Feedback Summary
```sql
SELECT 
    gf.*,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name,
    b.booking_reference
FROM guest_feedback gf
JOIN guests g ON gf.guest_id = g.guest_id
LEFT JOIN bookings b ON gf.booking_id = b.booking_id
WHERE gf.status = 'new'
ORDER BY gf.created_at DESC;
```

---

### UPDATE Operations

#### 1. Update Booking Status
```sql
UPDATE bookings 
SET booking_status = 'checked_in', 
    updated_at = CURRENT_TIMESTAMP 
WHERE booking_id = 1;
```

#### 2. Update Room Status
```sql
UPDATE rooms 
SET status = 'occupied', 
    updated_at = CURRENT_TIMESTAMP 
WHERE room_id = 101;
```

#### 3. Update Bill Payment
```sql
UPDATE bills 
SET amount_paid = amount_paid + 100.00,
    balance_due = total_amount - (amount_paid + 100.00),
    bill_status = CASE 
        WHEN (amount_paid + 100.00) >= total_amount THEN 'paid'
        WHEN (amount_paid + 100.00) > 0 THEN 'partial'
        ELSE 'pending'
    END,
    paid_at = CASE 
        WHEN (amount_paid + 100.00) >= total_amount THEN CURRENT_TIMESTAMP
        ELSE paid_at
    END
WHERE bill_id = 1;
```

#### 4. Update Guest Information
```sql
UPDATE guests 
SET phone = '+9876543210',
    address = '123 New Address St',
    city = 'New York',
    updated_at = CURRENT_TIMESTAMP
WHERE guest_id = 1;
```

#### 5. Respond to Guest Feedback
```sql
UPDATE guest_feedback 
SET response_text = 'Thank you for your feedback. We appreciate your comments.',
    status = 'responded',
    responded_by = 1,
    responded_at = CURRENT_TIMESTAMP
WHERE feedback_id = 1;
```

---

### DELETE Operations

#### 1. Cancel Booking (Soft Delete - Update Status)
```sql
UPDATE bookings 
SET booking_status = 'cancelled',
    cancelled_at = CURRENT_TIMESTAMP,
    cancellation_reason = 'Customer requested cancellation'
WHERE booking_id = 1;
```

#### 2. Delete Guest Feedback (Hard Delete)
```sql
DELETE FROM guest_feedback 
WHERE feedback_id = 1;
```

#### 3. Delete Room (Only if no active bookings)
```sql
DELETE FROM rooms 
WHERE room_id = 101 
AND NOT EXISTS (
    SELECT 1 FROM bookings 
    WHERE room_id = 101 
    AND booking_status IN ('confirmed', 'checked_in')
);
```

---

## Database Triggers (Optional but Recommended)

### 1. Auto-update Room Status on Check-in
```sql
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
```

### 2. Auto-update Room Status on Check-out
```sql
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
```

### 3. Auto-calculate Bill Balance
```sql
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
```

---

## Stored Procedures

### 1. Check Room Availability
```sql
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
```

### 2. Process Payment
```sql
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
```

---

## Security Considerations

### 1. User Roles and Permissions
```sql
-- Admin: Full access to all modules
-- Manager: Access to all modules except user management
-- Receptionist: Limited access to bookings, guests, and bills
```

### 2. Data Encryption
- Store passwords using bcrypt or Argon2 hashing
- Encrypt sensitive guest information (ID numbers, payment details)
- Use SSL/TLS for database connections

### 3. Audit Trail
Consider adding audit columns to critical tables:
```sql
ALTER TABLE bookings ADD COLUMN modified_by INT;
ALTER TABLE bookings ADD COLUMN modified_at TIMESTAMP;
```

---

## Backup and Maintenance

### Daily Backup Script
```bash
#!/bin/bash
mysqldump -u username -p hotel_management > backup_$(date +%Y%m%d).sql
```

### Archive Old Records (Run Monthly)
```sql
-- Archive bookings older than 2 years
INSERT INTO bookings_archive SELECT * FROM bookings WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
DELETE FROM bookings WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
```

---

## Performance Optimization Tips

1. **Indexing**: All foreign keys and frequently queried columns are indexed
2. **Partitioning**: Consider partitioning large tables (bookings, analytics_events) by date
3. **Caching**: Implement Redis or Memcached for frequently accessed data
4. **Connection Pooling**: Use connection pools to manage database connections efficiently
5. **Query Optimization**: Use EXPLAIN to analyze and optimize slow queries

---

## Migration Path

### For MySQL/MariaDB
1. Create database: `CREATE DATABASE hotel_management;`
2. Execute all CREATE TABLE statements in order
3. Create indexes
4. Create views
5. Create triggers and stored procedures
6. Insert sample data

### For PostgreSQL
- Change `AUTO_INCREMENT` to `SERIAL` or use `GENERATED ALWAYS AS IDENTITY`
- Change `ENUM` types to `CHECK` constraints or native PostgreSQL ENUMs
- Adjust trigger syntax for PostgreSQL

### For Supabase (PostgreSQL-based)
- Follow PostgreSQL syntax
- Use Supabase Dashboard to create tables
- Enable Row Level Security (RLS) policies
- Use Supabase Auth for user management

---

## API Endpoints Mapping (For Backend Development)

### Authentication
- POST `/api/auth/login` - User login
- POST `/api/auth/logout` - User logout
- GET `/api/auth/profile` - Get current user profile

### Guests
- GET `/api/guests` - List all guests
- POST `/api/guests` - Create new guest
- GET `/api/guests/:id` - Get guest details
- PUT `/api/guests/:id` - Update guest
- DELETE `/api/guests/:id` - Delete guest

### Rooms
- GET `/api/rooms` - List all rooms
- POST `/api/rooms` - Create new room
- GET `/api/rooms/:id` - Get room details
- PUT `/api/rooms/:id` - Update room
- DELETE `/api/rooms/:id` - Delete room
- GET `/api/rooms/available` - Check availability

### Bookings
- GET `/api/bookings` - List all bookings
- POST `/api/bookings` - Create new booking
- GET `/api/bookings/:id` - Get booking details
- PUT `/api/bookings/:id` - Update booking
- DELETE `/api/bookings/:id` - Cancel booking
- POST `/api/bookings/:id/checkin` - Check-in
- POST `/api/bookings/:id/checkout` - Check-out

### Bills
- GET `/api/bills` - List all bills
- POST `/api/bills` - Create new bill
- GET `/api/bills/:id` - Get bill details
- PUT `/api/bills/:id` - Update bill
- POST `/api/bills/:id/payment` - Process payment
- GET `/api/bills/:id/receipt` - Generate receipt

### Feedback
- GET `/api/feedback` - List all feedback
- POST `/api/feedback` - Submit feedback
- GET `/api/feedback/:id` - Get feedback details
- PUT `/api/feedback/:id` - Update/respond to feedback
- DELETE `/api/feedback/:id` - Delete feedback

### Analytics
- GET `/api/analytics/dashboard` - Dashboard statistics
- GET `/api/analytics/revenue` - Revenue reports
- GET `/api/analytics/occupancy` - Occupancy rates
- GET `/api/analytics/satisfaction` - Guest satisfaction metrics

---

## Conclusion

This database design provides a solid foundation for a complete Hotel Management System. It includes:

✅ Normalized structure to minimize data redundancy
✅ Proper relationships with foreign keys
✅ Indexes for performance optimization
✅ Sample queries for all CRUD operations
✅ Views for analytics and reporting
✅ Triggers for automation
✅ Stored procedures for complex operations
✅ Security considerations
✅ Scalability for future growth

**Next Steps:**
1. Set up your database server (MySQL, PostgreSQL, or Supabase)
2. Execute the schema creation scripts
3. Insert sample data for testing
4. Build your PHP backend or use this with React + Supabase
5. Implement the API endpoints
6. Test all CRUD operations
7. Deploy and monitor

Good luck with your Hotel Management System! 🏨
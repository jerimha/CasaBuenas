<?php
/**
 operations. * Unified API for Hotel Management System
 * Handles all CRUD operations via AJAX
 */

require_once 'config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Get JSON input for POST/PUT
$input = [];
if (in_array($method, ['POST', 'PUT'])) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
}

try {
    switch ($action) {
        // ============ AUTH ============
        case 'login':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $username = $input['username'] ?? '';
            $password = $input['password'] ?? '';
            
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Update last login
                $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                $updateStmt->execute([$user['user_id']]);
                
                unset($user['password_hash']);
                jsonResponse(['success' => true, 'user' => $user]);
            } else {
                jsonResponse(['success' => false, 'error' => 'Invalid credentials'], 401);
            }
            break;
            
        case 'logout':
            session_destroy();
            jsonResponse(['success' => true, 'message' => 'Logged out successfully']);
            break;
            
        case 'checkAuth':
            $user = getCurrentUser();
            if ($user) {
                jsonResponse(['success' => true, 'user' => $user]);
            } else {
                jsonResponse(['success' => false, 'error' => 'Not authenticated'], 401);
            }
            break;
            
        // ============ GUESTS ============
        case 'getGuests':
            $stmt = $pdo->query("SELECT * FROM guests ORDER BY guest_id DESC");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'createGuest':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("INSERT INTO guests (first_name, last_name, email, phone, id_type, id_number, address, city, country, nationality, vip_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $input['first_name'],
                $input['last_name'],
                $input['email'],
                $input['phone'],
                $input['id_type'] ?? 'passport',
                $input['id_number'] ?? null,
                $input['address'] ?? null,
                $input['city'] ?? null,
                $input['country'] ?? null,
                $input['nationality'] ?? null,
                $input['vip_status'] ?? false
            ]);
            
            $guestId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM guests WHERE guest_id = ?");
            $stmt->execute([$guestId]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'updateGuest':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("UPDATE guests SET first_name = ?, last_name = ?, email = ?, phone = ?, id_type = ?, id_number = ?, address = ?, city = ?, country = ?, nationality = ?, vip_status = ? WHERE guest_id = ?");
            $stmt->execute([
                $input['first_name'],
                $input['last_name'],
                $input['email'],
                $input['phone'],
                $input['id_type'] ?? 'passport',
                $input['id_number'] ?? null,
                $input['address'] ?? null,
                $input['city'] ?? null,
                $input['country'] ?? null,
                $input['nationality'] ?? null,
                $input['vip_status'] ?? false,
                $input['guest_id']
            ]);
            
            $stmt = $pdo->prepare("SELECT * FROM guests WHERE guest_id = ?");
            $stmt->execute([$input['guest_id']]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'deleteGuest':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $guestId = $input['guest_id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM guests WHERE guest_id = ?");
            $stmt->execute([$guestId]);
            jsonResponse(['success' => true, 'message' => 'Guest deleted successfully']);
            break;
            
        // ============ ROOMS ============
        case 'getRooms':
            $stmt = $pdo->query("SELECT r.*, rt.type_name, rt.base_price, rt.image_url FROM rooms r LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id ORDER BY r.room_id DESC");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'getRoomTypes':
            $stmt = $pdo->query("SELECT * FROM room_types ORDER BY room_type_id");
            jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
            break;
            
        case 'createRoomType':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("INSERT INTO room_types (type_name, description, base_price, max_occupancy, amenities, image_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $input['type_name'],
                $input['description'] ?? null,
                $input['base_price'],
                $input['max_occupancy'] ?? 2,
                $input['amenities'] ?? null,
                $input['image_url'] ?? null
            ]);
            
            $roomTypeId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM room_types WHERE room_type_id = ?");
            $stmt->execute([$roomTypeId]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'updateRoomType':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("UPDATE room_types SET type_name = ?, description = ?, base_price = ?, max_occupancy = ?, amenities = ?, image_url = ? WHERE room_type_id = ?");
            $stmt->execute([
                $input['type_name'],
                $input['description'] ?? null,
                $input['base_price'],
                $input['max_occupancy'] ?? 2,
                $input['amenities'] ?? null,
                $input['image_url'] ?? null,
                $input['room_type_id']
            ]);
            
            $stmt = $pdo->prepare("SELECT * FROM room_types WHERE room_type_id = ?");
            $stmt->execute([$input['room_type_id']]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'deleteRoomType':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $roomTypeId = $input['room_type_id'] ?? 0;
            
            // Check if there are rooms using this room type
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM rooms WHERE room_type_id = ?");
            $stmt->execute([$roomTypeId]);
            $roomCount = $stmt->fetch()['count'];
            
            if ($roomCount > 0) {
                jsonResponse(['success' => false, 'error' => 'Cannot delete room type. There are ' . $roomCount . ' rooms using this type.'], 400);
                break;
            }
            
            $stmt = $pdo->prepare("DELETE FROM room_types WHERE room_type_id = ?");
            $stmt->execute([$roomTypeId]);
            jsonResponse(['success' => true, 'message' => 'Room type deleted successfully']);
            break;
            
        case 'createRoom':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, floor_number, status, bed_type, view_type) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $input['room_number'],
                $input['room_type_id'],
                $input['floor_number'] ?? 1,
                $input['status'] ?? 'available',
                $input['bed_type'] ?? 'queen',
                $input['view_type'] ?? null
            ]);
            
            $roomId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT r.*, rt.type_name, rt.base_price FROM rooms r LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id WHERE r.room_id = ?");
            $stmt->execute([$roomId]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'updateRoom':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type_id = ?, floor_number = ?, status = ?, bed_type = ?, view_type = ? WHERE room_id = ?");
            $stmt->execute([
                $input['room_number'],
                $input['room_type_id'],
                $input['floor_number'],
                $input['status'],
                $input['bed_type'],
                $input['view_type'],
                $input['room_id']
            ]);
            
            $stmt = $pdo->prepare("SELECT r.*, rt.type_name, rt.base_price FROM rooms r LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id WHERE r.room_id = ?");
            $stmt->execute([$input['room_id']]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'deleteRoom':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $roomId = $input['room_id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM rooms WHERE room_id = ?");
            $stmt->execute([$roomId]);
            jsonResponse(['success' => true, 'message' => 'Room deleted successfully']);
            break;
            
        // ============ BOOKINGS ============
        case 'getBookings':
            $stmt = $pdo->query("
                SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
                       r.room_number, rt.type_name
                FROM bookings b
                LEFT JOIN guests g ON b.guest_id = g.guest_id
                LEFT JOIN rooms r ON b.room_id = r.room_id
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                ORDER BY b.booking_id DESC
            ");
            $bookings = $stmt->fetchAll();
            
            // Add guest_name to each booking
            foreach ($bookings as &$booking) {
                $booking['guest_name'] = $booking['first_name'] . ' ' . $booking['last_name'];
            }
            
            jsonResponse(['success' => true, 'data' => $bookings]);
            break;
            
        case 'createBooking':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            // Generate booking reference
            $bookingRef = 'BK' . date('Ymd') . rand(1000, 9999);
            
            // Calculate total amount
            $checkIn = new DateTime($input['check_in_date']);
            $checkOut = new DateTime($input['check_out_date']);
            $nights = $checkIn->diff($checkOut)->days;
            
            $stmt = $pdo->prepare("SELECT base_price FROM room_types WHERE room_type_id = ?");
            $stmt->execute([$input['room_id']]);
            $roomType = $stmt->fetch();
            $totalAmount = $nights * ($roomType['base_price'] ?? 100);
            
            $stmt = $pdo->prepare("INSERT INTO bookings (booking_reference, guest_id, room_id, check_in_date, check_out_date, num_adults, num_children, booking_status, booking_source, total_amount, deposit_amount, special_requests, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $bookingRef,
                $input['guest_id'],
                $input['room_id'],
                $input['check_in_date'],
                $input['check_out_date'],
                $input['num_adults'] ?? 1,
                $input['num_children'] ?? 0,
                $input['booking_status'] ?? 'confirmed',
                $input['booking_source'] ?? 'walk_in',
                $totalAmount,
                $input['deposit_amount'] ?? 0,
                $input['special_requests'] ?? null,
                $_SESSION['user_id'] ?? 1
            ]);
            
            $bookingId = $pdo->lastInsertId();
            
            // Create bill for the booking
            $invoiceNum = 'INV' . date('Ymd') . str_pad($bookingId, 5, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO bills (invoice_number, booking_id, guest_id, bill_date, due_date, subtotal, tax_amount, total_amount, amount_paid, balance_due, bill_status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $taxAmount = $totalAmount * 0.10;
            $stmt->execute([
                $invoiceNum,
                $bookingId,
                $input['guest_id'],
                date('Y-m-d'),
                $input['check_out_date'],
                $totalAmount,
                $taxAmount,
                $totalAmount + $taxAmount,
                $input['deposit_amount'] ?? 0,
                ($totalAmount + $taxAmount) - ($input['deposit_amount'] ?? 0),
                ($input['deposit_amount'] ?? 0) > 0 ? 'partial' : 'pending',
                $_SESSION['user_id'] ?? 1
            ]);
            
            // Update room status
            $stmt = $pdo->prepare("UPDATE rooms SET status = 'reserved' WHERE room_id = ?");
            $stmt->execute([$input['room_id']]);
            
            $stmt = $pdo->prepare("SELECT b.*, g.first_name, g.last_name, r.room_number FROM bookings b LEFT JOIN guests g ON b.guest_id = g.guest_id LEFT JOIN rooms r ON b.room_id = r.room_id WHERE b.booking_id = ?");
            $stmt->execute([$bookingId]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'updateBooking':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("UPDATE bookings SET guest_id = ?, room_id = ?, check_in_date = ?, check_out_date = ?, num_adults = ?, num_children = ?, booking_status = ?, booking_source = ?, special_requests = ? WHERE booking_id = ?");
            $stmt->execute([
                $input['guest_id'],
                $input['room_id'],
                $input['check_in_date'],
                $input['check_out_date'],
                $input['num_adults'],
                $input['num_children'],
                $input['booking_status'],
                $input['booking_source'],
                $input['special_requests'],
                $input['booking_id']
            ]);
            
            // Update room status based on booking status
            $roomStatus = 'available';
            if ($input['booking_status'] === 'checked_in') {
                $roomStatus = 'occupied';
            } elseif ($input['booking_status'] === 'confirmed') {
                $roomStatus = 'reserved';
            } elseif ($input['booking_status'] === 'checked_out') {
                $roomStatus = 'cleaning';
            }
            
            $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE room_id = ?");
            $stmt->execute([$roomStatus, $input['room_id']]);
            
            $stmt = $pdo->prepare("SELECT b.*, g.first_name, g.last_name, r.room_number FROM bookings b LEFT JOIN guests g ON b.guest_id = g.guest_id LEFT JOIN rooms r ON b.room_id = r.room_id WHERE b.booking_id = ?");
            $stmt->execute([$input['booking_id']]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'deleteBooking':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $bookingId = $input['booking_id'] ?? 0;
            
            // Get room_id before deleting
            $stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            
            if ($booking) {
                // Update room status to available
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE room_id = ?");
                $stmt->execute([$booking['room_id']]);
            }
            
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            jsonResponse(['success' => true, 'message' => 'Booking deleted successfully']);
            break;
            
        // ============ BILLS ============
        case 'getBills':
            $stmt = $pdo->query("
                SELECT b.*, g.first_name, g.last_name, g.email as guest_email,
                       bk.booking_reference
                FROM bills b
                LEFT JOIN guests g ON b.guest_id = g.guest_id
                LEFT JOIN bookings bk ON b.booking_id = bk.booking_id
                ORDER BY b.bill_id DESC
            ");
            $bills = $stmt->fetchAll();
            
            foreach ($bills as &$bill) {
                $bill['guest_name'] = $bill['first_name'] . ' ' . $bill['last_name'];
            }
            
            jsonResponse(['success' => true, 'data' => $bills]);
            break;
            
        case 'processPayment':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $billId = $input['bill_id'] ?? 0;
            $amount = floatval($input['amount'] ?? 0);
            $method = $input['payment_method'] ?? 'cash';
            
            // Get current bill
            $stmt = $pdo->prepare("SELECT * FROM bills WHERE bill_id = ?");
            $stmt->execute([$billId]);
            $bill = $stmt->fetch();
            
            if (!$bill) {
                jsonResponse(['success' => false, 'error' => 'Bill not found'], 404);
            }
            
            // Insert payment
            $transactionRef = 'TXN' . date('YmdHis') . rand(100, 999);
            $stmt = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, transaction_reference, payment_status, processed_by) VALUES (?, ?, ?, ?, 'completed', ?)");
            $stmt->execute([$billId, $amount, $method, $transactionRef, $_SESSION['user_id'] ?? 1]);
            
            // Update bill
            $newAmountPaid = $bill['amount_paid'] + $amount;
            $newBalanceDue = $bill['total_amount'] - $newAmountPaid;
            $newStatus = 'pending';
            if ($newBalanceDue <= 0) {
                $newStatus = 'paid';
            } elseif ($newAmountPaid > 0) {
                $newStatus = 'partial';
            }
            
            $stmt = $pdo->prepare("UPDATE bills SET amount_paid = ?, balance_due = ?, bill_status = ?, payment_method = ? WHERE bill_id = ?");
            $stmt->execute([$newAmountPaid, $newBalanceDue, $newStatus, $method, $billId]);
            
            jsonResponse(['success' => true, 'message' => 'Payment processed successfully', 'transaction_reference' => $transactionRef]);
            break;
            
        // ============ FEEDBACK ============
        case 'getFeedback':
            $stmt = $pdo->query("
                SELECT f.*, g.first_name, g.last_name, bk.booking_reference
                FROM guest_feedback f
                LEFT JOIN guests g ON f.guest_id = g.guest_id
                LEFT JOIN bookings bk ON f.booking_id = bk.booking_id
                ORDER BY f.feedback_id DESC
            ");
            $feedback = $stmt->fetchAll();
            
            foreach ($feedback as &$fb) {
                $fb['guest_name'] = $fb['first_name'] . ' ' . $fb['last_name'];
            }
            
            jsonResponse(['success' => true, 'data' => $feedback]);
            break;
            
        case 'createFeedback':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("INSERT INTO guest_feedback (guest_id, booking_id, rating, category, feedback_text, status) VALUES (?, ?, ?, ?, ?, 'new')");
            $stmt->execute([
                $input['guest_id'],
                $input['booking_id'] ?? null,
                $input['rating'],
                $input['category'] ?? 'general',
                $input['feedback_text']
            ]);
            
            $feedbackId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT f.*, g.first_name, g.last_name FROM guest_feedback f LEFT JOIN guests g ON f.guest_id = g.guest_id WHERE f.feedback_id = ?");
            $stmt->execute([$feedbackId]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'updateFeedback':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $stmt = $pdo->prepare("UPDATE guest_feedback SET response_text = ?, status = 'responded', responded_by = ?, responded_at = NOW() WHERE feedback_id = ?");
            $stmt->execute([
                $input['response_text'],
                $_SESSION['user_id'] ?? 1,
                $input['feedback_id']
            ]);
            
            $stmt = $pdo->prepare("SELECT f.*, g.first_name, g.last_name FROM guest_feedback f LEFT JOIN guests g ON f.guest_id = g.guest_id WHERE f.feedback_id = ?");
            $stmt->execute([$input['feedback_id']]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'deleteFeedback':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $feedbackId = $input['feedback_id'] ?? 0;
            $stmt = $pdo->prepare("DELETE FROM guest_feedback WHERE feedback_id = ?");
            $stmt->execute([$feedbackId]);
            jsonResponse(['success' => true, 'message' => 'Feedback deleted successfully']);
            break;
            
        // ============ CHECK-IN / CHECK-OUT ============
        case 'getTodaysCheckins':
            $today = date('Y-m-d');
            $stmt = $pdo->prepare("
                SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
                       r.room_number, rt.type_name
                FROM bookings b
                LEFT JOIN guests g ON b.guest_id = g.guest_id
                LEFT JOIN rooms r ON b.room_id = r.room_id
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                WHERE b.check_in_date = ? AND b.booking_status = 'confirmed'
                ORDER BY b.check_in_date
            ");
            $stmt->execute([$today]);
            $checkins = $stmt->fetchAll();
            
            foreach ($checkins as &$booking) {
                $booking['guest_name'] = $booking['first_name'] . ' ' . $booking['last_name'];
            }
            
            jsonResponse(['success' => true, 'data' => $checkins]);
            break;
            
        case 'getTodaysCheckouts':
            $today = date('Y-m-d');
            $stmt = $pdo->prepare("
                SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
                       r.room_number, rt.type_name
                FROM bookings b
                LEFT JOIN guests g ON b.guest_id = g.guest_id
                LEFT JOIN rooms r ON b.room_id = r.room_id
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                WHERE b.check_out_date = ? AND b.booking_status = 'checked_in'
                ORDER BY b.check_out_date
            ");
            $stmt->execute([$today]);
            $checkouts = $stmt->fetchAll();
            
            foreach ($checkouts as &$booking) {
                $booking['guest_name'] = $booking['first_name'] . ' ' . $booking['last_name'];
            }
            
            jsonResponse(['success' => true, 'data' => $checkouts]);
            break;
            
        case 'checkInGuest':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $bookingId = $input['booking_id'] ?? 0;
            
            // Get booking details
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            
            if (!$booking) {
                jsonResponse(['success' => false, 'error' => 'Booking not found'], 404);
            }
            
            if ($booking['booking_status'] !== 'confirmed') {
                jsonResponse(['success' => false, 'error' => 'Booking is not confirmed'], 400);
            }
            
            // Update booking status to checked_in
            $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'checked_in', checked_in_at = NOW() WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            
            // Update room status to occupied
            $stmt = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE room_id = ?");
            $stmt->execute([$booking['room_id']]);
            
            // Get updated booking
            $stmt = $pdo->prepare("
                SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
                       r.room_number, rt.type_name
                FROM bookings b
                LEFT JOIN guests g ON b.guest_id = g.guest_id
                LEFT JOIN rooms r ON b.room_id = r.room_id
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                WHERE b.booking_id = ?
            ");
            $stmt->execute([$bookingId]);
            $updatedBooking = $stmt->fetch();
            $updatedBooking['guest_name'] = $updatedBooking['first_name'] . ' ' . $updatedBooking['last_name'];
            
            jsonResponse(['success' => true, 'data' => $updatedBooking, 'message' => 'Guest checked in successfully']);
            break;
            
        case 'checkOutGuest':
            if ($method !== 'POST') {
                jsonResponse(['success' => false, 'error' => 'Invalid request method'], 405);
            }
            
            $bookingId = $input['booking_id'] ?? 0;
            
            // Get booking details
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();
            
            if (!$booking) {
                jsonResponse(['success' => false, 'error' => 'Booking not found'], 404);
            }
            
            if ($booking['booking_status'] !== 'checked_in') {
                jsonResponse(['success' => false, 'error' => 'Booking is not checked in'], 400);
            }
            
            // Update booking status to checked_out
            $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'checked_out', checked_out_at = NOW() WHERE booking_id = ?");
            $stmt->execute([$bookingId]);
            
            // Update room status to cleaning (needs cleaning after checkout)
            $stmt = $pdo->prepare("UPDATE rooms SET status = 'cleaning' WHERE room_id = ?");
            $stmt->execute([$booking['room_id']]);
            
            // Get updated booking
            $stmt = $pdo->prepare("
                SELECT b.*, g.first_name, g.last_name, g.email as guest_email, g.phone as guest_phone,
                       r.room_number, rt.type_name
                FROM bookings b
                LEFT JOIN guests g ON b.guest_id = g.guest_id
                LEFT JOIN rooms r ON b.room_id = r.room_id
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id
                WHERE b.booking_id = ?
            ");
            $stmt->execute([$bookingId]);
            $updatedBooking = $stmt->fetch();
            $updatedBooking['guest_name'] = $updatedBooking['first_name'] . ' ' . $updatedBooking['last_name'];
            
            jsonResponse(['success' => true, 'data' => $updatedBooking, 'message' => 'Guest checked out successfully']);
            break;
            
        // ============ DASHBOARD STATS ============
        case 'getReservationsReport':
            $stmt = $pdo->query("
                SELECT booking_status, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_amount
                FROM bookings 
                GROUP BY booking_status 
                ORDER BY count DESC
            ");
            $reservations = $stmt->fetchAll();
            
            $stmt = $pdo->query("SELECT COUNT(*) as total_bookings FROM bookings");
            $totalBookings = $stmt->fetch()['total_bookings'];
            
            jsonResponse([
                'success' => true, 
                'data' => [
                    'byStatus' => $reservations,
                    'total_bookings' => intval($totalBookings)
                ]
            ]);
            break;
            
        case 'getCheckinCheckoutReport':
            $today = date('Y-m-d');
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(CASE WHEN b.check_in_date = ? AND b.booking_status = 'confirmed' THEN 1 END) as todays_checkins,
                    COUNT(CASE WHEN b.check_out_date = ? AND b.booking_status = 'checked_in' THEN 1 END) as todays_checkouts,
                    COUNT(CASE WHEN b.booking_status IN ('confirmed', 'checked_in') THEN 1 END) as total_active
                FROM bookings b
            ");
            $stmt->execute([$today, $today]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch()]);
            break;
            
        case 'getRoomAvailabilityReport':
            $stmt = $pdo->query("
                SELECT status, COUNT(*) as count
                FROM rooms 
                GROUP BY status 
                ORDER BY count DESC
            ");
            $roomStatus = $stmt->fetchAll();
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM rooms");
            $totalRooms = $stmt->fetch()['total'];
            
            $available = 0;
            foreach ($roomStatus as $room) {
                if ($room['status'] === 'available') $available = $room['count'];
            }
            $availabilityRate = $totalRooms > 0 ? round(($available / $totalRooms) * 100, 0) : 0;
            
            jsonResponse([
                'success' => true, 
                'data' => [
                    'byStatus' => $roomStatus,
                    'availability_rate' => $availabilityRate
                ]
            ]);
            break;
            
        case 'getBillingReport':
            $stmt = $pdo->query("
                SELECT bill_status, COUNT(*) as count, 
                       COALESCE(SUM(total_amount), 0) as total,
                       COALESCE(SUM(balance_due), 0) as outstanding
                FROM bills 
                GROUP BY bill_status
            ");
            $billing = $stmt->fetchAll();
            
            $stmt = $pdo->query("SELECT COALESCE(SUM(balance_due), 0) as total_outstanding FROM bills WHERE balance_due > 0");
            $totalOutstanding = $stmt->fetch()['total_outstanding'];
            
            jsonResponse([
                'success' => true, 
                'data' => [
                    'byStatus' => $billing,
                    'total_outstanding' => floatval($totalOutstanding)
                ]
            ]);
            break;
            
        case 'getSalesReport':
            $stmt = $pdo->query("
                SELECT DATE(bill_date) as date, 
                       COALESCE(SUM(total_amount), 0) as daily_revenue,
                       COUNT(*) as bills
                FROM bills 
                WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(bill_date) 
                ORDER BY date DESC
            ");
            $dailyRevenue = $stmt->fetchAll();
            
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(total_amount), 0) as monthly_sales
                FROM bills 
                WHERE bill_status = 'paid' AND bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ");
            $monthlySales = $stmt->fetch()['monthly_sales'];
            
            jsonResponse([
                'success' => true, 
                'data' => [
                    'daily_revenue' => $dailyRevenue,
                    'monthly_sales' => floatval($monthlySales)
                ]
            ]);
            break;

        case 'getDashboardStats':
            $today = date('Y-m-d');
            
            // Today's check-ins
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE check_in_date = ? AND booking_status = 'confirmed'");
            $stmt->execute([$today]);
            $todaysCheckins = $stmt->fetch()['count'];
            
            // Today's check-outs
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE check_out_date = ? AND booking_status = 'checked_in'");
            $stmt->execute([$today]);
            $todaysCheckouts = $stmt->fetch()['count'];
            
            // Occupied rooms
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'occupied'");
            $occupiedRooms = $stmt->fetch()['count'];
            
            // Available rooms
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'");
            $availableRooms = $stmt->fetch()['count'];
            
            // Active bookings
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status IN ('confirmed', 'checked_in')");
            $activeBookings = $stmt->fetch()['count'];
            
            // Today's revenue
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid), 0) as total FROM bills WHERE bill_date = ?");
            $stmt->execute([$today]);
            $todaysRevenue = $stmt->fetch()['total'];
            
            // Pending bills
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bills WHERE bill_status IN ('pending', 'partial', 'overdue')");
            $pendingBills = $stmt->fetch()['count'];
            
            // New feedback
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM guest_feedback WHERE status = 'new'");
            $newFeedback = $stmt->fetch()['count'];
            
            // Additional stats for extended dashboard
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'confirmed'");
            $confirmedBookings = $stmt->fetch()['count'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'maintenance'");
            $maintenanceRooms = $stmt->fetch()['count'];

            $stmt = $pdo->query("SELECT COUNT(*) as count FROM rooms");
            $totalRooms = $stmt->fetch()['count'];

            // Count checked-out guests (all bookings with checked_out status - total historical count)
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'checked_out'");
            $checkedOutGuests = $stmt->fetch()['count'];

            // Count checked-in guests (all bookings with checked_in status)
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'checked_in'");
            $checkedInGuests = $stmt->fetch()['count'];

            // Count cancelled bookings
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'cancelled'");
            $cancelledBookings = $stmt->fetch()['count'];

            // Count no-show bookings
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'no_show'");
            $noShowBookings = $stmt->fetch()['count'];

            jsonResponse([
                'success' => true,
                'data' => [
                    'todaysCheckins' => intval($todaysCheckins),
                    'todaysCheckouts' => intval($todaysCheckouts),
                    'occupiedRooms' => intval($occupiedRooms),
                    'availableRooms' => intval($availableRooms),
                    'activeBookings' => intval($activeBookings),
                    'todaysRevenue' => floatval($todaysRevenue),
                    'pendingBills' => intval($pendingBills),
                    'newFeedback' => intval($newFeedback),
                    'confirmedBookings' => intval($confirmedBookings),
                    'checkedInGuests' => intval($checkedInGuests),
                    'checkedOutGuests' => intval($checkedOutGuests),
                    'cancelledBookings' => intval($cancelledBookings),
                    'noShowBookings' => intval($noShowBookings),
                    'totalRooms' => intval($totalRooms),
                    'maintenanceRooms' => intval($maintenanceRooms)
                ]
            ]);
            break;
            
        // ============ ANALYTICS ============
        case 'getReservationsReport':
            $stmt = $pdo->query("
                SELECT booking_status as status, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_amount
                FROM bookings 
                GROUP BY booking_status 
                ORDER BY count DESC
            ");
            $byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->query("SELECT COUNT(*) as total_bookings FROM bookings");
            $totalBookings = $stmt->fetch(PDO::FETCH_ASSOC)['total_bookings'];
            
            jsonResponse([
                'success' => true, 
                'byStatus' => $byStatus,
                'total_bookings' => intval($totalBookings)
            ]);
            break;
            
        case 'getCheckinCheckoutReport':
            $today = date('Y-m-d');
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(CASE WHEN check_in_date = ? AND booking_status = 'confirmed' THEN 1 END) as todays_checkins,
                    COUNT(CASE WHEN check_out_date = ? AND booking_status = 'checked_in' THEN 1 END) as todays_checkouts,
                    COUNT(CASE WHEN booking_status IN ('confirmed', 'checked_in') THEN 1 END) as total_active
                FROM bookings
            ");
            $stmt->execute([$today, $today]);
            jsonResponse(['success' => true, 'data' => $stmt->fetch(PDO::FETCH_ASSOC)]);
            break;
            
        case 'getRoomAvailabilityReport':
            $stmt = $pdo->query("
                SELECT status, COUNT(*) as count
                FROM rooms 
                GROUP BY status 
                ORDER BY count DESC
            ");
            $byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM rooms");
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            $available = 0;
            foreach ($byStatus as $room) {
                if ($room['status'] === 'available') $available = $room['count'];
            }
            $rate = $total > 0 ? round(($available / $total) * 100) : 0;
            
            jsonResponse([
                'success' => true,
                'byStatus' => $byStatus,
                'availability_rate' => $rate,
                'total_rooms' => intval($total)
            ]);
            break;
            
        case 'getBillingReport':
            $stmt = $pdo->query("
                SELECT bill_status as status, COUNT(*) as count, 
                       COALESCE(SUM(total_amount), 0) as total_amount,
                       COALESCE(SUM(balance_due), 0) as outstanding
                FROM bills 
                GROUP BY bill_status
            ");
            $byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->query("SELECT COALESCE(SUM(balance_due), 0) as total_outstanding FROM bills WHERE balance_due > 0");
            $totalOutstanding = $stmt->fetch(PDO::FETCH_ASSOC)['total_outstanding'];
            
            jsonResponse([
                'success' => true,
                'byStatus' => $byStatus,
                'total_outstanding' => floatval($totalOutstanding)
            ]);
            break;
            
        case 'getSalesReport':
            $stmt = $pdo->query("
                SELECT DATE(bill_date) as date, 
                       COALESCE(SUM(total_amount), 0) as revenue,
                       COUNT(*) as bills,
                       COALESCE(SUM(amount_paid), 0) as collected
                FROM bills 
                WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(bill_date) 
                ORDER BY date DESC
            ");
            $dailyRevenue = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(total_amount), 0) as monthly_revenue
                FROM bills 
                WHERE bill_status = 'paid' AND bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ");
            $monthlyRevenue = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_revenue'];
            
            jsonResponse([
                'success' => true,
                'daily_revenue' => $dailyRevenue,
                'monthly_sales' => floatval($monthlyRevenue)
            ]);
            break;
            
        case 'getAnalytics':
            // Revenue by day (last 30 days)
            $stmt = $pdo->query("
                SELECT DATE(bill_date) as date, SUM(total_amount) as revenue, COUNT(*) as bills
                FROM bills
                WHERE bill_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(bill_date)
                ORDER BY date
            ");
            $revenueData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Bookings by status
            $stmt = $pdo->query("
                SELECT booking_status as name, COUNT(*) as count
                FROM bookings
                GROUP BY booking_status
            ");
            $bookingsByStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Room occupancy
            $stmt = $pdo->query("
                SELECT status as name, COUNT(*) as value
                FROM rooms
                GROUP BY status
            ");
            $roomOccupancy = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Feedback by rating
            $stmt = $pdo->query("
                SELECT category, AVG(rating) as rating
                FROM guest_feedback
                GROUP BY category
                ORDER BY rating DESC
            ");
            $feedbackByRating = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            jsonResponse([
                'success' => true,
                'data' => [
                    'revenueData' => $revenueData,
                    'bookingsByStatus' => $bookingsByStatus,
                    'roomOccupancy' => $roomOccupancy,
                    'feedbackByRating' => $feedbackByRating
                ]
            ]);
            break;

        case 'get_available_rooms':
            $stmt = $pdo->query("
                SELECT r.room_number, r.bed_type, r.status, r.floor_number, 
                       rt.type_name, COALESCE(r.custom_price, rt.base_price) as price
                FROM rooms r 
                LEFT JOIN room_types rt ON r.room_type_id = rt.room_type_id 
                WHERE r.status = 'available' 
                ORDER BY r.floor_number, r.room_number
            ");
            $availableRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($availableRooms);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Unknown action: ' . $action], 400);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
}
?>


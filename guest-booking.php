    <?php
/**
 * Guest Booking - Website Style (PHP/HTML)
 * Multi-step form matching React version
 */

require_once 'config/database.php';

$message = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'booking' && isset($_POST['ajax_booking'])) {
        header('Content-Type: application/json');
        $response = ['success' => false, 'message' => ''];
        
        // Same kiosk logic
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $roomTypeId = (int)($_POST['room_type_id'] ?? 0);
        $checkIn = trim($_POST['check_in'] ?? '');
        $checkOut = trim($_POST['check_out'] ?? '');
        $feedback = trim($_POST['feedback'] ?? '');
        
        // Validation
        if (empty($firstName) || empty($lastName)) $response['message'] = 'Full name required';
        elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $response['message'] = 'Valid email required';
        elseif (empty($phone)) $response['message'] = 'Phone required';
        elseif ($roomTypeId < 1) $response['message'] = 'Select room type';
        elseif (empty($checkIn) || empty($checkOut)) $response['message'] = 'Dates required';
        elseif (new DateTime($checkIn) >= new DateTime($checkOut)) $response['message'] = 'Check-out after check-in';
        else {
            try {
                $pdo->beginTransaction();
                
                // Find room (same as kiosk)
                $stmt = $pdo->prepare("SELECT r.room_id, r.room_number, rt.base_price FROM rooms r JOIN room_types rt ON r.room_type_id = rt.room_type_id WHERE r.room_type_id = ? AND r.status = 'available' LIMIT 1");
                $stmt->execute([$roomTypeId]);
                $room = $stmt->fetch();
                
                if (!$room) {
                    $response['message'] = 'No available rooms';
                } else {
                    // Create guest
                    $stmt = $pdo->prepare("INSERT INTO guests (first_name, last_name, email, phone, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $stmt->execute([$firstName, $lastName, $email, $phone]);
                    $guestId = $pdo->lastInsertId();
                    
                    // Booking
                    $bookingRef = 'WEB' . date('YmdHis');
                    $nights = (new DateTime($checkOut))->diff(new DateTime($checkIn))->days;
                    $total = $nights * $room['base_price'];
                    
                    $stmt = $pdo->prepare("INSERT INTO bookings (booking_reference, guest_id, room_id, check_in_date, check_out_date, num_adults, booking_status, total_amount) VALUES (?, ?, ?, ?, ?, 1, 'confirmed', ?)");
                    $stmt->execute([$bookingRef, $guestId, $room['room_id'], $checkIn, $checkOut, $total]);
                    $bookingId = $pdo->lastInsertId();
                    
                    // Reserve room
                    $stmt = $pdo->prepare("UPDATE rooms SET status = 'reserved' WHERE room_id = ?");
                    $stmt->execute([$room['room_id']]);
                    
                    // Bill
                    $invoice = 'INV-WEB-' . $bookingId;
                    $stmt = $pdo->prepare("INSERT INTO bills (invoice_number, booking_id, guest_id, total_amount, balance_due, bill_status) VALUES (?, ?, ?, ?, ?, 'pending')");
                    $stmt->execute([$invoice, $bookingId, $guestId, $total, $total]);
                    
                    // Save feedback
                    if (!empty($feedback)) {
                        $stmt = $pdo->prepare("INSERT INTO guest_feedback (guest_id, booking_id, feedback_text, created_at) VALUES (?, ?, ?, NOW())");
                        $stmt->execute([$guestId, $bookingId, $feedback]);
                    }
                    
                    $pdo->commit();
                    $response = [
                        'success' => true,
                        'bookingRef' => $bookingRef,
                        'room' => $room['room_number'],
                        'total' => number_format($total, 2),
                        'message' => 'Booking confirmed!'
                    ];
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $response['message'] = 'Booking failed: ' . $e->getMessage();
            }
        }
        
        echo json_encode($response);
        exit;
    }
}

$roomTypes = $pdo->query("SELECT * FROM room_types ORDER BY base_price")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guest Booking - Pauline's Haven Hotel</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .booking-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
            gap: 1rem;
        }
        .step-dot {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }
        .step-dot.active {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        .step-dot.completed {
            background: #10b981;
            color: white;
        }
        .step-dot.inactive {
            background: #f3f4f6;
            color: #6b7280;
        }
        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .room-card {
            border: 2px solid #e5e7eb;
            border-radius: 1rem;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .room-card:hover {
            border-color: #2563eb;
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0,0, 0.1);
        }
        .room-card.selected {
            border-color: #10b981;
            background: #f0fdf4;
        }
        .summary-card {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border: 2px solid #f59e0b;
            border-radius: 1rem;
        }
        .total-price {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 to-blue-50">
    <div class="booking-container">
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-black bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent mb-4">
                🏨 Guest Booking
            </h1>
            <p class="text-xl text-gray-600 max-w-md mx-auto">
                Complete your booking in 4 easy steps. No account required.
            </p>
        </div>

        <!-- Progress Steps -->
        <div class="step-indicator mb-12">
            <div class="step-dot <?= $step >= 1 ? 'active' : 'inactive' ?>">1</div>
            <div class="step-dot <?= $step >= 2 ? 'active' : 'inactive' ?>">2</div>
            <div class="step-dot <?= $step >= 3 ? 'active' : 'inactive' ?>">3</div>
            <div class="step-dot <?= $step >= 4 ? 'active' : 'inactive' ?>">4</div>
        </div>

        <?php if ($message): ?>
            <div class="bg-emerald-50 border-2 border-emerald-200 rounded-2xl p-8 text-center mb-8">
                <div class="text-6xl mb-4">✅</div>
                <h2 class="text-3xl font-bold text-emerald-800 mb-2">Booking Confirmed!</h2>
                <div class="text-xl mb-6">
                    Reference: <strong style="color: #059669;"><?= htmlspecialchars($message) ?></strong>
                </div>
                <a href="?step=1" class="btn btn-primary w-full max-w-md mx-auto block">Book Again</a>
            </div>
        <?php endif; ?>

        <form id="bookingForm" method="POST">
            <input type="hidden" name="action" value="booking">
            <input type="hidden" name="ajax_booking" value="1">

            <?php if ($step === 1): ?>
                <!-- Step 1: Room Selection -->
    <div class="room-grid">
                        <?php foreach ($roomTypes as $type): ?>
                            <div class="room-card <?= (isset($_SESSION['selectedRoom']['id']) && $_SESSION['selectedRoom']['id'] == $type['room_type_id']) ? 'selected' : '' ?>" onclick="selectRoom(<?= $type['room_type_id'] ?>, '<?= addslashes($type['type_name']) ?>', <?= $type['base_price'] ?>)">
                                <div class="flex items-center justify-center w-16 h-16 bg-blue-100 rounded-xl mb-4 mx-auto">
                                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                                    </svg>
                                </div>
                                <h3 class="text-xl font-bold text-center mb-2"><?= htmlspecialchars($type['type_name']) ?></h3>
                                <div class="text-2xl font-black text-emerald-600 text-center mb-3">
                                    ₱<?= number_format($type['base_price']) ?>
                                </div>
                                <p class="text-sm text-gray-600 text-center"><?= htmlspecialchars($type['description'] ?? $type['amenities']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <div class="text-center mt-8">
                    <a href="login.php" class="btn inline-block px-8 py-4 text-lg font-bold bg-red-600 hover:bg-red-700 text-white rounded-xl shadow-lg transition-all duration-300">
                        ❌ Cancel Booking
                    </a>
                </div>

            <?php elseif ($step === 2): ?>
                <!-- Step 2: Dates -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    <div class="form-group">
                        <label class="label text-lg font-semibold mb-4 block">Check-in Date</label>
                        <input type="date" id="checkin" name="check_in" class="input text-xl p-6 rounded-xl border-2 border-gray-200 focus:border-blue-500 shadow-lg" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="label text-lg font-semibold mb-4 block">Check-out Date</label>
                        <input type="date" id="checkout" name="check_out" class="input text-xl p-6 rounded-xl border-2 border-gray-200 focus:border-blue-500 shadow-lg" required>
                    </div>
                </div>

                <div id="summary" class="summary-card p-8 rounded-2xl text-center mb-8 hidden">
                    <h3 class="text-2xl font-bold mb-4">Your Stay</h3>
                    <div class="grid grid-cols-2 gap-6 text-lg">
                        <div>Nights: <span id="nights" class="font-black text-2xl block text-emerald-600">-</span></div>
                        <div>Total: <span id="total" class="font-black text-3xl block text-orange-600">₱0</span></div>
                    </div>
                </div>

                <div class="flex gap-4 justify-center">
                    <a href="?step=1" class="btn btn-secondary px-12 py-4 text-xl font-bold rounded-xl shadow-lg">← Back</a>
                    <button type="button" onclick="nextStep(3)" class="btn btn-primary px-12 py-4 text-xl font-bold rounded-xl shadow-lg bg-gradient-to-r from-blue-600 to-indigo-600 hover:shadow-xl transform hover:-translate-y-1 transition-all">Next: Guest Info</button>
                </div>
                <div class="text-center mt-6">
                    <a href="login.php" class="btn inline-block px-12 py-4 text-xl font-bold bg-red-600 hover:bg-red-700 text-white rounded-xl shadow-lg transition-all">❌ Cancel</a>
                </div>

            <?php elseif ($step === 3): ?>
                <!-- Step 3: Guest Info -->
                <div class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label class="label text-lg font-semibold mb-4">First Name *</label>
                            <input type="text" name="first_name" class="input text-lg p-6 rounded-xl border-2 border-gray-200 focus:border-blue-500 shadow-lg" required>
                        </div>
                        <div class="form-group">
                            <label class="label text-lg font-semibold mb-4">Last Name *</label>
                            <input type="text" name="last_name" class="input text-lg p-6 rounded-xl border-2 border-gray-200 focus:border-blue-500 shadow-lg" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="label text-lg font-semibold mb-4">Email Address *</label>
                        <input type="email" name="email" class="input text-lg p-6 rounded-xl border-2 border-gray-200 focus:border-blue-500 shadow-lg" required>
                    </div>
                    <div class="form-group">
                        <label class="label text-lg font-semibold mb-4">Phone Number *</label>
                        <input type="tel" name="phone" class="input text-lg p-6 rounded-xl border-2 border-gray-200 focus:border-blue-500 shadow-lg" required>
                    </div>
                </div>

                <div class="flex gap-4 justify-center">
                    <a href="?step=2" class="btn btn-secondary px-12 py-4 text-xl font-bold rounded-xl shadow-lg">← Back</a>
                    <button type="button" onclick="nextStep(4)" class="btn btn-primary px-12 py-4 text-xl font-bold rounded-xl shadow-lg bg-gradient-to-r from-blue-600 to-indigo-600 hover:shadow-xl transform hover:-translate-y-1 transition-all">Review →</button>
                </div>
                <div class="text-center mt-6">
                    <a href="login.php" class="btn inline-block px-12 py-4 text-xl font-bold bg-red-600 hover:bg-red-700 text-white rounded-xl shadow-lg transition-all">❌ Cancel</a>
                </div>

            <?php elseif ($step === 4): ?>
                <!-- Step 4: Review -->
                <div class="text-center space-y-8">
                    <CheckCircle class="w-24 h-24 text-emerald-500 mx-auto" />
                    <h2 class="text-3xl font-bold text-gray-800">Review Your Booking</h2>
                    
                    <div class="summary-card p-8 rounded-2xl grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
                        <div>
                            <div class="text-sm text-gray-500 uppercase tracking-wide font-semibold mb-1">Room</div>
                            <div class="text-2xl font-bold" id="roomReview"><?= selectedRoom ? htmlspecialchars(selectedRoom) : '-' ?></div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 uppercase tracking-wide font-semibold mb-1">Nights</div>
                            <div class="text-2xl font-bold" id="nightsReview">-</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 uppercase tracking-wide font-semibold mb-1">Total</div>
                            <div class="total-price text-3xl font-black" id="totalReview">₱0</div>
                        </div>
                    </div>
                    
                    <div class="form-group max-w-2xl mx-auto">
                        <label class="label text-lg font-semibold mb-4 block text-center">Feedback (Optional)</label>
                        <textarea name="feedback" id="feedback" class="input text-lg p-6 rounded-xl border-2 border-gray-200 focus:border-emerald-500 shadow-lg resize-vertical min-h-[120px]" placeholder="Share your thoughts about the booking process..."></textarea>
                    </div>
                </div>

                <div class="flex gap-4 justify-center">
                    <a href="?step=3" class="btn btn-secondary px-12 py-4 text-xl font-bold rounded-xl shadow-lg">← Back</a>
                    <button type="submit" class="btn btn-primary px-12 py-4 text-xl font-bold rounded-xl shadow-lg bg-gradient-to-r from-emerald-600 to-green-600 hover:shadow-xl transform hover:-translate-y-1 transition-all">
                        Complete Booking
                    </button>
                </div>
                <div class="text-center mt-8">
                    <a href="login.php" class="btn inline-block px-12 py-4 text-xl font-bold bg-red-600 hover:bg-red-700 text-white rounded-xl shadow-lg transition-all">❌ Cancel</a>
                </div>
            <?php endif; ?>
        </form>

        <?php if (isset($_GET['success'])): ?>
            <!-- Success Modal Style -->
            <div style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; display: flex; align-items: center; justify-content: center;">
                <div class="bg-white rounded-2xl p-12 text-center max-w-md w-full mx-4 shadow-2xl" style="animation: bounceIn 0.5s;">
                    <div class="text-6xl mb-6">✅</div>
                    <h2 class="text-3xl font-bold text-emerald-800 mb-4">Booking Confirmed!</h2>
                    <div class="text-xl mb-8 p-6 bg-emerald-50 rounded-xl">
                        Reference: <strong id="successRef"></strong><br>
                        Room: <strong id="successRoom"></strong><br>
                        Total: <strong id="successTotal"></strong>
                    </div>
                    <a href="?step=1" class="btn btn-primary w-full py-4 text-xl font-bold rounded-xl shadow-lg bg-gradient-to-r from-emerald-600 to-green-600">Book Again</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let selectedRoom = null;
        let currentStep = <?= $step ?>;

        let selectedRoomData = <?= json_encode($_SESSION['selectedRoom'] ?? null) ?>;
        
        function selectRoom(id, name, price) {
            // Store in session
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'select_room', id, name, price})
            }).then(() => {
                window.location.href = '?step=2';
            });
        }

        function nextStep(step) {
            window.location.href = '?step=' + step;
        }

        // Update summary on date change
        document.addEventListener('DOMContentLoaded', function() {
            const checkin = document.getElementById('checkin');
            const checkout = document.getElementById('checkout');
            
            if (checkin && checkout) {
                [checkin, checkout].forEach(input => {
                    input.addEventListener('change', updateSummary);
                });
            }
        });

        function updateSummary() {
            const checkin = document.getElementById('checkin')?.value;
            const checkout = document.getElementById('checkout')?.value;
            
            if (checkin && checkout && selectedRoom) {
                const nights = Math.ceil((new Date(checkout) - new Date(checkin)) / (1000 * 60 * 60 * 24));
                const total = nights * selectedRoom.price;
                
                document.getElementById('nightsReview').textContent = nights;
                document.getElementById('totalReview').textContent = total.toLocaleString();
                document.getElementById('summary').classList.remove('hidden');
            }
        }

        // Form submission
        document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
            const roomTypeId = document.querySelector('input[name="room_type_id"]');
            if (!roomTypeId || !roomTypeId.value) {
                e.preventDefault();
                alert('Please select a room type');
                return;
            }
        });
    </script>

    <style>
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>
</body>
</html>

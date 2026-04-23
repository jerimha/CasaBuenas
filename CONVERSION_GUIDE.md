# Hotel Management System - React Frontend

## Overview
This is a complete **Hotel Management System** built with React, TypeScript, and Tailwind CSS. It includes all 7 modules with full CRUD functionality and can be easily converted to work with a PHP backend.

## Features

### ✅ Complete Modules
1. **Dashboard** - Real-time statistics and quick actions
2. **Bookings Management** - Create, view, edit, and delete bookings
3. **Rooms Management** - Manage room inventory and status
4. **Analytics** - Descriptive analytics with charts and metrics
5. **Guest Experience** - Feedback management and responses
6. **Bill Payment** - Invoice creation and payment processing

### ✅ Key Features
- Fixed left sidebar navigation
- Admin profile section with logout
- All action buttons have functional modals
- Complete CRUD operations for all modules
- Search and filter functionality
- Real-time status updates
- Responsive design
- Toast notifications

## Current State

### ✅ What Works NOW
- Full frontend with all 7 modules
- All modals are functional
- Mock data for testing
- All CRUD operations work with mock API
- Login/logout functionality
- Navigation between pages
- Charts and analytics visualizations

### ⚠️ What Needs PHP Backend
The system uses **mock data** stored in `/services/api.ts`. To make it fully functional with a database, you need to:

1. Replace mock API calls with actual PHP API endpoints
2. Connect to your MySQL database
3. Implement PHP backend endpoints

## File Structure

```
/
├── App.tsx                          # Main app component
├── routes.ts                        # React Router configuration
├── services/
│   └── api.ts                       # 🔴 MOCK API - Replace with PHP calls
├── components/
│   ├── Layout.tsx                   # Main layout with sidebar
│   ├── BookingModal.tsx             # Create/Edit booking modal
│   ├── ViewBookingModal.tsx         # View booking details
│   ├── RoomModal.tsx                # Create/Edit room modal
│   ├── FeedbackModal.tsx            # Submit feedback modal
│   ├── RespondFeedbackModal.tsx     # Respond to feedback
│   ├── ViewBillModal.tsx            # View invoice details
│   └── ProcessPaymentModal.tsx      # Process payment modal
└── pages/
    ├── Login.tsx                    # Login page
    ├── Dashboard.tsx                # Dashboard with stats
    ├── Bookings.tsx                 # Bookings management
    ├── Rooms.tsx                    # Rooms management
    ├── Analytics.tsx                # Analytics & charts
    ├── GuestExperience.tsx          # Feedback management
    └── BillPayment.tsx              # Bill & payment management
```

## Converting to PHP Backend

### Step 1: Review the Mock API Structure

Open `/services/api.ts` - This file contains ALL the data structures and API calls you need to implement in PHP.

Each function shows:
- What data it expects
- What data it returns
- Example endpoint paths (in comments marked with `// TODO`)

### Step 2: Create PHP API Endpoints

Based on the TODO comments in `/services/api.ts`, create these PHP files:

```
/api/
├── auth/
│   ├── login.php          # POST - Authenticate user
│   └── logout.php         # POST - Logout user
├── guests/
│   ├── list.php           # GET - Get all guests
│   ├── create.php         # POST - Create guest
│   ├── update.php         # PUT - Update guest
│   └── delete.php         # DELETE - Delete guest
├── rooms/
│   ├── list.php           # GET - Get all rooms
│   ├── types.php          # GET - Get room types
│   ├── create.php         # POST - Create room
│   ├── update.php         # PUT - Update room
│   └── delete.php         # DELETE - Delete room
├── bookings/
│   ├── list.php           # GET - Get all bookings
│   ├── create.php         # POST - Create booking
│   ├── update.php         # PUT - Update booking
│   └── delete.php         # DELETE - Delete booking
├── bills/
│   ├── list.php           # GET - Get all bills
│   ├── process_payment.php # POST - Process payment
│   └── receipt.php        # GET - Generate receipt
├── feedback/
│   ├── list.php           # GET - Get all feedback
│   ├── create.php         # POST - Submit feedback
│   ├── update.php         # PUT - Update/respond
│   └── delete.php         # DELETE - Delete feedback
└── analytics/
    └── dashboard.php      # GET - Dashboard statistics
```

### Step 3: Example PHP Implementation

**Example: `/api/guests/list.php`**

```php
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

try {
    $query = "SELECT * FROM guests ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    $guests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $guests
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
```

**Example: `/api/bookings/create.php`**

```php
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

try {
    // Generate booking reference
    $booking_ref = 'BK' . date('Ymd') . rand(1000, 9999);
    
    $query = "INSERT INTO bookings (
        booking_reference, guest_id, room_id, check_in_date, check_out_date,
        num_adults, num_children, booking_status, booking_source,
        total_amount, deposit_amount, special_requests, created_by
    ) VALUES (
        :booking_ref, :guest_id, :room_id, :check_in, :check_out,
        :num_adults, :num_children, :status, :source,
        :total_amount, :deposit_amount, :special_requests, :created_by
    )";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':booking_ref' => $booking_ref,
        ':guest_id' => $data['guest_id'],
        ':room_id' => $data['room_id'],
        ':check_in' => $data['check_in_date'],
        ':check_out' => $data['check_out_date'],
        ':num_adults' => $data['num_adults'],
        ':num_children' => $data['num_children'] ?? 0,
        ':status' => $data['booking_status'] ?? 'confirmed',
        ':source' => $data['booking_source'] ?? 'walk_in',
        ':total_amount' => $data['total_amount'],
        ':deposit_amount' => $data['deposit_amount'] ?? 0,
        ':special_requests' => $data['special_requests'] ?? null,
        ':created_by' => $_SESSION['user_id'] ?? 1
    ]);
    
    // Update room status to reserved
    $updateRoom = $pdo->prepare("UPDATE rooms SET status = 'reserved' WHERE room_id = :room_id");
    $updateRoom->execute([':room_id' => $data['room_id']]);
    
    echo json_encode([
        'success' => true,
        'booking_id' => $pdo->lastInsertId(),
        'booking_reference' => $booking_ref
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
```

### Step 4: Update Frontend API Calls

In `/services/api.ts`, replace each mock function with actual fetch calls:

**Before (Mock):**
```typescript
getGuests: async (): Promise<Guest[]> => {
  return new Promise((resolve) => setTimeout(() => resolve([...mockGuests]), 300));
},
```

**After (PHP API):**
```typescript
getGuests: async (): Promise<Guest[]> => {
  const response = await fetch('http://yourserver.com/api/guests/list.php');
  const data = await response.json();
  return data.data; // Assuming PHP returns { success: true, data: [...] }
},
```

### Step 5: Database Configuration

Create `/api/config/database.php`:

```php
<?php
$host = 'localhost';
$dbname = 'hotel_management';
$username = 'your_username';
$password = 'your_password';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
```

### Step 6: Authentication

Create `/api/auth/login.php`:

```php
<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');

require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

try {
    $query = "SELECT * FROM users WHERE username = :username AND status = 'active'";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':username' => $data['username']]);
    
    $user = $stmt->fetch();
    
    if ($user && password_verify($data['password'], $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = $user['role'];
        
        // Update last login
        $updateLogin = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = :id");
        $updateLogin->execute([':id' => $user['user_id']]);
        
        unset($user['password_hash']); // Don't send password to frontend
        
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid credentials'
        ]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
```

## Testing the System

### With Mock Data (Current):
1. Run the React app: `npm run dev`
2. Login with any username/password
3. Test all modules - everything works with mock data

### With PHP Backend:
1. Import the SQL schema from `/hotel_management_schema.sql`
2. Create PHP API endpoints
3. Update API URLs in `/services/api.ts`
4. Configure CORS on your PHP server
5. Test each endpoint individually
6. Integrate with React frontend

## Data Flow Example

### Creating a Booking:

**Frontend (Bookings.tsx):**
```typescript
const handleCreate = async (data) => {
  await api.createBooking(data);  // Calls api.ts
  await loadData();
  toast.success('Booking created!');
};
```

**API Layer (api.ts):**
```typescript
createBooking: async (booking) => {
  const response = await fetch('http://yourserver.com/api/bookings/create.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(booking)
  });
  return await response.json();
}
```

**Backend (PHP):**
```php
// Receives JSON, validates, inserts to database, returns result
```

## Security Considerations

When implementing PHP backend:

1. **Authentication**: Use sessions or JWT tokens
2. **Validation**: Validate all inputs server-side
3. **SQL Injection**: Use prepared statements (already in examples)
4. **XSS**: Sanitize outputs
5. **CSRF**: Implement CSRF tokens
6. **CORS**: Configure properly for your domain
7. **Password**: Use `password_hash()` and `password_verify()`

## Environment Variables

Create `.env` file:

```env
VITE_API_URL=http://yourserver.com/api
```

Then use in code:
```typescript
const API_URL = import.meta.env.VITE_API_URL;
```

## Next Steps

1. ✅ Test the React frontend with mock data
2. ⏳ Import SQL schema to your MySQL database
3. ⏳ Create PHP backend API endpoints
4. ⏳ Update `/services/api.ts` with real API URLs
5. ⏳ Test each module with real database
6. ⏳ Deploy to production server

## Tech Stack

- **Frontend**: React 18, TypeScript, Tailwind CSS
- **Routing**: React Router v7
- **Charts**: Recharts
- **Icons**: Lucide React
- **Notifications**: Sonner
- **Backend (To Implement)**: PHP 8+, MySQL 8+
- **Server**: Apache/Nginx

## Browser Support

- Chrome (recommended)
- Firefox
- Safari
- Edge

## Notes

- All mock data is stored in memory and resets on page refresh
- The system is designed to be easily converted to any backend (PHP, Node.js, Python, etc.)
- All TypeScript interfaces match the SQL database schema
- CORS needs to be configured on your PHP server for API calls to work

## Support

For questions about converting to PHP:
1. Check the TODO comments in `/services/api.ts`
2. Review the SQL schema in `/DATABASE_DESIGN_GUIDE.md`
3. See example PHP code above
4. Test endpoints with Postman before integrating

---

**The React frontend is 100% complete and ready to use!** 🎉

Just connect it to your PHP backend and you'll have a fully functional Hotel Management System.

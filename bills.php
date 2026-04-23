<?php
/**
 * Bills & Payments Management Page
 * Hotel Management System
 */

require_once 'config/database.php';
requireLogin();

$user = getCurrentUser();

// Fetch bills
try {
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
} catch (PDOException $e) {
    $bills = [];
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'process_payment') {
            $billId = $_POST['bill_id'];
            $amount = floatval($_POST['amount']);
            $method = $_POST['payment_method'];
            
            // Get current bill
            $stmt = $pdo->prepare("SELECT * FROM bills WHERE bill_id = ?");
            $stmt->execute([$billId]);
            $bill = $stmt->fetch();
            
            if ($bill) {
                // Insert payment
                $transactionRef = 'TXN' . date('YmdHis') . rand(100, 999);
                $stmt = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, transaction_reference, payment_status, processed_by) VALUES (?, ?, ?, ?, 'completed', ?)");
                $stmt->execute([$billId, $amount, $method, $transactionRef, $user['user_id']]);
                
                // Update bill
                $newAmountPaid = $bill['amount_paid'] + $amount;
                $newBalanceDue = $bill['total_amount'] - $newAmountPaid;
                $newStatus = 'pending';
                if ($newBalanceDue <= 0) $newStatus = 'paid';
                elseif ($newAmountPaid > 0) $newStatus = 'partial';
                
                $stmt = $pdo->prepare("UPDATE bills SET amount_paid = ?, balance_due = ?, bill_status = ?, payment_method = ? WHERE bill_id = ?");
                $stmt->execute([$newAmountPaid, $newBalanceDue, $newStatus, $method, $billId]);
                
                $message = 'Payment processed successfully! Transaction: ' . $transactionRef;
                $messageType = 'success';
            }
        }
        
        if ($message) {
            header('Location: bills.php?message=' . urlencode($message) . '&type=' . $messageType);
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
    <title>Bills & Payments - Hotel Management System</title>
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
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        Dashboard
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Management</div>
                    <a href="bookings.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Bookings
                    </a>
                    <a href="rooms.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        Rooms
                    </a>
                    <a href="guests.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        Guests
                    </a>
                    <a href="bills.php" class="nav-item active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        Bills & Payments
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Experience</div>
                    <a href="feedback.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        Feedback
                    </a>
                    <a href="analytics.php" class="nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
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
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Bills & Payments</h1>
                <p class="page-subtitle">Manage invoices and process payments</p>
            </div>
            
            <?php if (!empty($message)): ?>
            <div class="toast-container">
                <div class="toast toast-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
            </div>
            <?php endif; ?>
            
            <div class="toolbar">
                <div class="toolbar-row">
                    <div class="toolbar-actions">
                        <div class="search-box">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="text" id="searchInput" placeholder="Search bills...">
                        </div>
                        <select id="filterStatus" class="filter-select">
                            <option value="all">All Status</option>
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                            <option value="partial">Partial</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="table-container">
                    <table class="table" id="billsTable">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Guest</th>
                                <th>Booking</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bills as $bill): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($bill['invoice_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($bill['guest_name']); ?></td>
                                <td><?php echo htmlspecialchars($bill['booking_reference'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($bill['bill_date']); ?></td>
<td>₱<?php echo number_format($bill['total_amount'], 2); ?></td>
                                <td>₱<?php echo number_format($bill['amount_paid'], 2); ?></td>
                                <td>₱<?php echo number_format($bill['balance_due'], 2); ?></td>
                                <td>
                                    <?php 
                                    $statusClass = [
                                        'paid' => 'badge-green',
                                        'pending' => 'badge-yellow',
                                        'partial' => 'badge-blue',
                                        'overdue' => 'badge-red',
                                        'cancelled' => 'badge-gray'
                                    ];
                                    $status = $bill['bill_status'];
                                    ?>
                                    <span class="badge <?php echo $statusClass[$status] ?? 'badge-gray'; ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button class="btn btn-icon btn-success" onclick="processPayment(<?php echo htmlspecialchars(json_encode($bill)); ?>)" title="Process Payment">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                        </button>
                                        <button class="btn btn-icon btn-secondary" onclick="viewBill(<?php echo htmlspecialchars(json_encode($bill)); ?>)" title="View Details">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($bills)): ?>
                            <tr>
                                <td colspan="9" class="text-center">
                                    <div class="empty-state">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                                        <h3>No bills found</h3>
                                        <p>Bills will appear here when bookings are created</p>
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
    
    <!-- Process Payment Modal -->
    <div class="modal-overlay" id="paymentModal">
        <div class="modal" style="max-width: 450px;">
            <div class="modal-header">
                <h2 class="modal-title">Process Payment</h2>
                <button class="modal-close" onclick="closeModal('paymentModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="process_payment">
                <input type="hidden" name="bill_id" id="pay_bill_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Guest</label>
                        <p id="pay_guest_name" class="form-input" style="background:#f3f4f6"></p>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Total Amount</label>
                            <p id="pay_total" class="form-input" style="background:#f3f4f6"></p>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Balance Due</label>
                            <p id="pay_balance" class="form-input" style="background:#f3f4f6"></p>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Payment Amount</label>
                            <input type="number" name="amount" id="pay_amount" class="form-input" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Payment Method</label>
                            <select name="payment_method" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="credit_card">Credit Card</option>
                                <option value="debit_card">Debit Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="mobile_payment">Mobile Payment</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('paymentModal')">Cancel</button>
                    <button type="submit" class="btn btn-success">Process Payment</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Bill Modal -->
    <div class="modal-overlay" id="viewModal">
        <div class="modal">
            <div class="modal-header">
                <h2 class="modal-title">Bill Details</h2>
                <button class="modal-close" onclick="closeModal('viewModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="modal-body" id="viewContent"></div>
        </div>
    </div>
    
    <script>
        function openModal(modalId) { document.getElementById(modalId).classList.add('active'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }
        
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
        });
        
        function processPayment(bill) {
            document.getElementById('pay_bill_id').value = bill.bill_id;
            document.getElementById('pay_guest_name').textContent = bill.guest_name;
document.getElementById('pay_total').textContent = '₱' + parseFloat(bill.total_amount).toFixed(2);
            document.getElementById('pay_balance').textContent = '₱' + parseFloat(bill.balance_due).toFixed(2);
            document.getElementById('pay_amount').value = bill.balance_due;
            document.getElementById('pay_amount').max = bill.balance_due;
            openModal('paymentModal');
        }
        
        function viewBill(bill) {
            const content = `
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Invoice Number</label><p><strong>${bill.invoice_number}</strong></p></div>
                    <div class="form-group"><label class="form-label">Status</label><p><span class="badge badge-${getStatusClass(bill.bill_status)}">${bill.bill_status}</span></p></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Guest</label><p>${bill.guest_name}</p></div>
                    <div class="form-group"><label class="form-label">Booking</label><p>${bill.booking_reference || 'N/A'}</p></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Bill Date</label><p>${bill.bill_date}</p></div>
                    <div class="form-group"><label class="form-label">Due Date</label><p>${bill.due_date}</p></div>
                </div>
                <div class="form-row">
<div class="form-group"><label class="form-label">Subtotal</label><p>₱${parseFloat(bill.subtotal).toFixed(2)}</p></div>
                    <div class="form-group"><label class="form-label">Tax</label><p>₱${parseFloat(bill.tax_amount).toFixed(2)}</p></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Discount</label><p>₱${parseFloat(bill.discount_amount || 0).toFixed(2)}</p></div>
                    <div class="form-group"><label class="form-label">Total</label><p><strong>₱${parseFloat(bill.total_amount).toFixed(2)}</strong></p></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Amount Paid</label><p>₱${parseFloat(bill.amount_paid).toFixed(2)}</p></div>
                    <div class="form-group"><label class="form-label">Balance Due</label><p><strong>₱${parseFloat(bill.balance_due).toFixed(2)}</strong></p></div>
                </div>
            `;
            document.getElementById('viewContent').innerHTML = content;
            openModal('viewModal');
        }
        
        function getStatusClass(status) {
            const classes = { 'paid': 'green', 'pending': 'yellow', 'partial': 'blue', 'overdue': 'red', 'cancelled': 'gray' };
            return classes[status] || 'gray';
        }
        
        document.getElementById('searchInput').addEventListener('input', filterTable);
        document.getElementById('filterStatus').addEventListener('change', filterTable);
        
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const filterStatus = document.getElementById('filterStatus').value;
            const rows = document.querySelectorAll('#billsTable tbody tr');
            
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


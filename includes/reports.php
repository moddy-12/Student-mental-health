<?php
include 'includes/auth.php';
include 'includes/db.php';
include 'includes/mpesa.php';
// requireLogin(); // Uncomment when auth is ready

$userId = $_SESSION['user_id'] ?? 1;
$errors = [];
$success = '';
$paymentInitiated = false;

// Load available counselors
$counselors = $pdo->query("SELECT id, full_name FROM users WHERE role = 'counselor'")->fetchAll();

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'book') {
        $counselorId = (int)($_POST['counselor_id'] ?? 0);
        $date = sanitize($_POST['booking_date'] ?? '');
        $time = sanitize($_POST['booking_time'] ?? '');
        $sessionType = sanitize($_POST['session_type'] ?? 'online');
        $phone = sanitize($_POST['mpesa_phone'] ?? '');
        $notes = sanitize($_POST['notes'] ?? '');
        
        // Determine fee
        $fees = ['online' => 500, 'in-person' => 1000, 'group' => 300];
        $amount = $fees[$sessionType] ?? 500;
        
        // Validation
        if (!$counselorId) $errors[] = 'Please select a counselor.';
        if (!$date) $errors[] = 'Please select a date.';
        if (!$time) $errors[] = 'Please select a time slot.';
        if (!$phone || !preg_match('/^(07|01|2547|2541)\d{8,}$/', preg_replace('/\s+/', '', $phone))) {
            $errors[] = 'Enter a valid M-Pesa phone number (e.g. 0712345678).';
        }
        if (strtotime($date) < strtotime('today')) {
            $errors[] = 'Booking date cannot be in the past.';
        }
        
        // Check slot availability
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE counselor_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'");
            $stmt->execute([$counselorId, $date, $time]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'This time slot is already booked. Please choose another.';
            }
        }
        
        if (empty($errors)) {
            // Create booking
            $stmt = $pdo->prepare("INSERT INTO bookings (student_id, counselor_id, booking_date, booking_time, session_type, amount, notes, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid')");
            $stmt->execute([$userId, $counselorId, $date, $time, $sessionType, $amount, $notes]);
            $bookingId = $pdo->lastInsertId();
            
            // Initiate M-Pesa STK Push
            $ref = 'BK' . str_pad($bookingId, 6, '0', STR_PAD_LEFT);
            $result = initiateStkPush($phone, $amount, $ref, 'Counseling Session Booking');
            
            if (isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
                // Save payment record
                $stmt = $pdo->prepare("INSERT INTO payments (booking_id, amount, phone, checkout_request_id, merchant_request_id, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([
                    $bookingId, $amount, $phone,
                    $result['CheckoutRequestID'],
                    $result['MerchantRequestID']
                ]);
                
                $success = 'STK Push sent to your phone! Please enter your M-Pesa PIN to complete payment of KES ' . number_format($amount) . '.';
                $paymentInitiated = true;
                $_SESSION['last_checkout_id'] = $result['CheckoutRequestID'];
                $_SESSION['last_booking_id'] = $bookingId;
            } else {
                $errors[] = 'M-Pesa request failed: ' . ($result['errorMessage'] ?? $result['ResponseDescription'] ?? 'Unknown error');
                // Cancel the booking
                $pdo->prepare("DELETE FROM bookings WHERE id = ?")->execute([$bookingId]);
            }
        }
    }
    
    // Check payment status
    if ($_POST['action'] === 'check_status' && !empty($_SESSION['last_checkout_id'])) {
        $result = queryStkStatus($_SESSION['last_checkout_id']);
        if (isset($result['ResultCode'])) {
            if ($result['ResultCode'] == '0') {
                $success = '✅ Payment confirmed! Your booking is confirmed.';
            } elseif ($result['ResultCode'] == '1032') {
                $errors[] = 'Payment was cancelled by user.';
            } else {
                $errors[] = 'Payment status: ' . ($result['ResultDesc'] ?? 'Processing...');
            }
        } else {
            $errors[] = 'Unable to check status. Please wait a moment and try again.';
        }
    }
}

// Load user's bookings
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as counselor_name, p.status as pay_status, p.mpesa_receipt
    FROM bookings b 
    LEFT JOIN users u ON b.counselor_id = u.id 
    LEFT JOIN payments p ON p.booking_id = b.id
    WHERE b.student_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-container">
    <div class="text-center mb-8">
        <h1 class="section-title">📅 Book a Counseling Session</h1>
        <p class="text-muted">Schedule an appointment and pay securely via M-Pesa</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p>⚠ <?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <p><?= htmlspecialchars($success) ?></p>
            <?php if ($paymentInitiated): ?>
                <form method="POST" style="margin-top: 0.5rem;">
                    <input type="hidden" name="action" value="check_status">
                    <button type="submit" class="btn btn-outline btn-sm">🔄 Check Payment Status</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <!-- Booking Form -->
        <div class="card">
            <h2 class="font-bold mb-4">New Booking</h2>
            <form method="POST">
                <input type="hidden" name="action" value="book">

                <div class="form-group">
                    <label class="form-label">Counselor</label>
                    <select name="counselor_id" class="form-select" required>
                        <option value="">-- Select Counselor --</option>
                        <?php foreach ($counselors as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                        <?php endforeach; ?>
                        <?php if (empty($counselors)): ?>
                            <option value="2">Default Counselor</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Session Type</label>
                    <select name="session_type" class="form-select" id="sessionType" onchange="updateFee()">
                        <option value="online">Online Session - KES 500</option>
                        <option value="in-person">In-Person Session - KES 1,000</option>
                        <option value="group">Group Session - KES 300</option>
                    </select>
                </div>

                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="booking_date" class="form-input" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Time Slot</label>
                        <select name="booking_time" class="form-select" required>
                            <option value="">-- Select --</option>
                            <option value="08:00">8:00 AM</option>
                            <option value="09:00">9:00 AM</option>
                            <option value="10:00">10:00 AM</option>
                            <option value="11:00">11:00 AM</option>
                            <option value="12:00">12:00 PM</option>
                            <option value="14:00">2:00 PM</option>
                            <option value="15:00">3:00 PM</option>
                            <option value="16:00">4:00 PM</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">M-Pesa Phone Number</label>
                    <input type="tel" name="mpesa_phone" class="form-input" placeholder="e.g. 0712345678" required>
                    <p class="text-xs text-muted" style="margin-top: 0.25rem;">You'll receive an STK push on this number</p>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes (Optional)</label>
                    <textarea name="notes" class="form-input" rows="3" placeholder="Any specific concerns or preferences..."></textarea>
                </div>

                <div class="card" style="background: var(--muted); padding: 1rem; margin-bottom: 1rem;">
                    <div class="flex" style="justify-content: space-between; align-items: center;">
                        <span class="font-semibold">Total Amount:</span>
                        <span class="font-bold text-primary" id="feeDisplay" style="font-size: 1.25rem;">KES 500</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    📱 Pay with M-Pesa & Book
                </button>
            </form>
        </div>

        <!-- Booking History -->
        <div>
            <div class="card">
                <h2 class="font-bold mb-4">My Bookings</h2>
                <?php if (empty($bookings)): ?>
                    <p class="text-muted text-sm text-center" style="padding: 2rem 0;">No bookings yet. Create your first appointment!</p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Counselor</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $b): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($b['booking_date'])) ?></td>
                                        <td><?= date('h:i A', strtotime($b['booking_time'])) ?></td>
                                        <td><?= htmlspecialchars($b['counselor_name'] ?? 'N/A') ?></td>
                                        <td><?= ucfirst($b['session_type']) ?></td>
                                        <td>KES <?= number_format($b['amount']) ?></td>
                                        <td>
                                            <span class="badge <?= $b['status'] === 'confirmed' ? 'badge-safe' : ($b['status'] === 'cancelled' ? 'badge-danger' : 'badge-warning') ?>">
                                                <?= ucfirst($b['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($b['pay_status'] === 'completed'): ?>
                                                <span class="badge badge-safe">Paid</span>
                                                <?php if ($b['mpesa_receipt']): ?>
                                                    <br><span class="text-xs text-muted"><?= $b['mpesa_receipt'] ?></span>
                                                <?php endif; ?>
                                            <?php elseif ($b['pay_status'] === 'failed'): ?>
                                                <span class="badge badge-danger">Failed</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- M-Pesa Info -->
            <div class="card mt-4">
                <h3 class="font-semibold mb-2">💡 How M-Pesa Payment Works</h3>
                <ol class="text-sm text-muted" style="padding-left: 1.25rem; line-height: 1.8;">
                    <li>Fill in the booking form and enter your M-Pesa number</li>
                    <li>Click "Pay with M-Pesa & Book"</li>
                    <li>You'll receive an STK push notification on your phone</li>
                    <li>Enter your M-Pesa PIN to confirm payment</li>
                    <li>Your booking is confirmed once payment is received</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<script>
function updateFee() {
    const fees = { 'online': 500, 'in-person': 1000, 'group': 300 };
    const type = document.getElementById('sessionType').value;
    document.getElementById('feeDisplay').textContent = 'KES ' + (fees[type] || 500).toLocaleString();
}
</script>

<?php include 'includes/footer.php'; ?>
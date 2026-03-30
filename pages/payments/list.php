<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $booking_id = (int)$_POST['booking_id'];
        $amount = (float)$_POST['amount'];
        $payment_method = sanitize($_POST['payment_method']);
        $payment_date = $_POST['payment_date'];
        $notes = sanitize($_POST['notes']);
        
        $stmt = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_method, payment_status, payment_date, notes) VALUES (?, ?, ?, 'paid', ?, ?)");
        $stmt->execute([$booking_id, $amount, $payment_method, $payment_date, $notes]);
        $success = "Payment recorded successfully";
    } elseif ($_POST['action'] === 'update_status' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE payments SET payment_status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $_POST['id']]);
        $success = "Payment status updated";
    } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $success = "Payment deleted";
    }
}

$payments = $pdo->query("SELECT p.*, b.check_in, b.check_out, g.first_name, g.last_name, r.room_number 
    FROM payments p 
    JOIN bookings b ON p.booking_id = b.id 
    JOIN guests g ON b.guest_id = g.id 
    JOIN rooms r ON b.room_id = r.id 
    ORDER BY p.created_at DESC")->fetchAll();

$bookings = $pdo->query("SELECT b.id, g.first_name, g.last_name, r.room_number, b.total_amount, 
    (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = b.id AND payment_status = 'paid') as paid
    FROM bookings b 
    JOIN guests g ON b.guest_id = g.id 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.status IN ('confirmed', 'checked_in')")->fetchAll();

$totalReceived = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'paid'")->fetchColumn();
$totalPending = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'pending'")->fetchColumn();
?>
<h2 class="mb-4">Payments Management</h2>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted">Total Received</p>
            <h3 class="text-success">$<?= number_format($totalReceived, 2) ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <p class="text-muted">Pending Payments</p>
            <h3 class="text-warning">$<?= number_format($totalPending, 2) ?></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                <i class="fas fa-plus"></i> Record Payment
            </button>
        </div>
    </div>
</div>

<div class="table-card mb-4">
    <h5 class="mb-3">Payment History</h5>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Guest</th>
                <th>Room</th>
                <th>Check-in</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $payment): ?>
            <tr>
                <td><?= $payment['first_name'] . ' ' . $payment['last_name'] ?></td>
                <td><?= $payment['room_number'] ?></td>
                <td><?= date('M d, Y', strtotime($payment['check_in'])) ?></td>
                <td>$<?= number_format($payment['amount'], 2) ?></td>
                <td><span class="badge bg-secondary"><?= ucfirst($payment['payment_method']) ?></span></td>
                <td><?= date('M d, Y', strtotime($payment['payment_date'])) ?></td>
                <td>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $payment['id'] ?>">
                        <select name="status" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                            <option value="pending" <?= $payment['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="paid" <?= $payment['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                            <option value="refunded" <?= $payment['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                            <option value="failed" <?= $payment['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                        </select>
                    </form>
                </td>
                <td>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this payment?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $payment['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($payments)): ?>
            <tr><td colspan="8" class="text-center text-muted">No payments recorded</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="addPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Booking</label>
                        <select name="booking_id" class="form-select" required>
                            <option value="">Select Booking...</option>
                            <?php foreach ($bookings as $booking): ?>
                            <option value="<?= $booking['id'] ?>">
                                <?= $booking['first_name'] . ' ' . $booking['last_name'] ?> - Room <?= $booking['room_number'] ?> (Due: $<?= number_format($booking['total_amount'] - $booking['paid'], 2) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount ($)</label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="transfer">Bank Transfer</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

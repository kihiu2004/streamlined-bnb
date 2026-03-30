<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $success = "Booking deleted successfully";
    } elseif ($_POST['action'] === 'checkin' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $roomStmt = $pdo->prepare("UPDATE rooms r JOIN bookings b ON b.room_id = r.id SET r.status = 'occupied' WHERE b.id = ?");
        $roomStmt->execute([$_POST['id']]);
        $success = "Guest checked in successfully";
    } elseif ($_POST['action'] === 'checkout' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_out' WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $roomStmt = $pdo->prepare("UPDATE rooms r JOIN bookings b ON b.room_id = r.id SET r.status = 'available' WHERE b.id = ?");
        $roomStmt->execute([$_POST['id']]);
        $success = "Guest checked out successfully";
    } elseif ($_POST['action'] === 'cancel' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $success = "Booking cancelled";
    }
}

$filter = $_GET['filter'] ?? 'all';
$where = "";
if ($filter === 'confirmed') $where = "WHERE b.status = 'confirmed'";
elseif ($filter === 'checked_in') $where = "WHERE b.status = 'checked_in'";
elseif ($filter === 'checked_out') $where = "WHERE b.status = 'checked_out'";
elseif ($filter === 'cancelled') $where = "WHERE b.status = 'cancelled'";

$bookings = $pdo->query("SELECT b.*, g.first_name, g.last_name, g.email, g.phone, r.room_number, r.room_type 
    FROM bookings b 
    JOIN guests g ON b.guest_id = g.id 
    JOIN rooms r ON b.room_id = r.id 
    $where
    ORDER BY b.check_in DESC")->fetchAll();
?>
<h2 class="mb-4">Bookings Management</h2>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<div class="table-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="?page=bookings/list&filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
            <a href="?page=bookings/list&filter=confirmed" class="btn btn-sm <?= $filter === 'confirmed' ? 'btn-primary' : 'btn-outline-primary' ?>">Confirmed</a>
            <a href="?page=bookings/list&filter=checked_in" class="btn btn-sm <?= $filter === 'checked_in' ? 'btn-primary' : 'btn-outline-primary' ?>">Checked In</a>
            <a href="?page=bookings/list&filter=checked_out" class="btn btn-sm <?= $filter === 'checked_out' ? 'btn-primary' : 'btn-outline-primary' ?>">Checked Out</a>
            <a href="?page=bookings/list&filter=cancelled" class="btn btn-sm <?= $filter === 'cancelled' ? 'btn-primary' : 'btn-outline-primary' ?>">Cancelled</a>
        </div>
        <a href="?page=bookings/add" class="btn btn-primary"><i class="fas fa-plus"></i> New Booking</a>
    </div>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Guest</th>
                <th>Room</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Guests</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $booking): ?>
            <tr>
                <td>
                    <strong><?= $booking['first_name'] . ' ' . $booking['last_name'] ?></strong><br>
                    <small class="text-muted"><?= $booking['email'] ?></small>
                </td>
                <td><?= $booking['room_number'] ?> <span class="badge bg-secondary"><?= ucfirst($booking['room_type']) ?></span></td>
                <td><?= date('M d, Y', strtotime($booking['check_in'])) ?></td>
                <td><?= date('M d, Y', strtotime($booking['check_out'])) ?></td>
                <td><?= $booking['adults'] + $booking['children'] ?></td>
                <td>$<?= number_format($booking['total_amount'], 2) ?></td>
                <td><span class="badge badge-<?= $booking['status'] ?>"><?= ucfirst(str_replace('_', ' ', $booking['status'])) ?></span></td>
                <td>
                    <?php if ($booking['status'] === 'confirmed'): ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="checkin">
                        <input type="hidden" name="id" value="<?= $booking['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-success" title="Check In"><i class="fas fa-sign-in-alt"></i></button>
                    </form>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="id" value="<?= $booking['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-warning" title="Cancel" onclick="return confirm('Cancel this booking?');"><i class="fas fa-times"></i></button>
                    </form>
                    <?php elseif ($booking['status'] === 'checked_in'): ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="checkout">
                        <input type="hidden" name="id" value="<?= $booking['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-info" title="Check Out"><i class="fas fa-sign-out-alt"></i></button>
                    </form>
                    <?php endif; ?>
                    <a href="?page=bookings/edit&id=<?= $booking['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this booking?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $booking['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($bookings)): ?>
            <tr><td colspan="8" class="text-center text-muted">No bookings found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

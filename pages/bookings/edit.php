<?php
$id = $_GET['id'] ?? null;
$booking = $pdo->prepare("SELECT b.*, g.first_name, g.last_name, r.room_number, r.price_per_night 
    FROM bookings b 
    JOIN guests g ON b.guest_id = g.id 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.id = ?");
$booking->execute([$id]);
$booking = $booking->fetch();

if (!$booking) {
    die("Booking not found");
}

$guests = $pdo->query("SELECT * FROM guests ORDER BY first_name, last_name")->fetchAll();
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY room_number")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_id = (int)$_POST['guest_id'];
    $room_id = (int)$_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $adults = (int)$_POST['adults'];
    $children = (int)$_POST['children'];
    $notes = sanitize($_POST['notes']);
    
    $room = $pdo->prepare("SELECT price_per_night FROM rooms WHERE id = ?");
    $room->execute([$room_id]);
    $room = $room->fetch();
    
    $checkIn = new DateTime($check_in);
    $checkOut = new DateTime($check_out);
    $nights = $checkIn->diff($checkOut)->days;
    $total_amount = $nights * $room['price_per_night'];
    
    $stmt = $pdo->prepare("UPDATE bookings SET guest_id = ?, room_id = ?, check_in = ?, check_out = ?, adults = ?, children = ?, total_amount = ?, notes = ? WHERE id = ?");
    $stmt->execute([$guest_id, $room_id, $check_in, $check_out, $adults, $children, $total_amount, $notes, $id]);
    
    redirect('index.php?page=bookings/list');
}
?>
<h2 class="mb-4"><a href="?page=bookings/list" class="text-decoration-none"><i class="fas fa-arrow-left"></i></a> Edit Booking</h2>

<div class="table-card" style="max-width: 700px;">
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Guest</label>
            <select name="guest_id" class="form-select" required>
                <?php foreach ($guests as $guest): ?>
                <option value="<?= $guest['id'] ?>" <?= $guest['id'] == $booking['guest_id'] ? 'selected' : '' ?>>
                    <?= $guest['first_name'] . ' ' . $guest['last_name'] ?> (<?= $guest['email'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Room</label>
            <select name="room_id" class="form-select" required>
                <?php foreach ($rooms as $room): ?>
                <option value="<?= $room['id'] ?>" <?= $room['id'] == $booking['room_id'] ? 'selected' : '' ?>>
                    Room <?= $room['room_number'] ?> - <?= ucfirst($room['room_type']) ?> ($<?= number_format($room['price_per_night'], 2) ?>/night)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Check-in Date</label>
                <input type="date" name="check_in" class="form-control" value="<?= $booking['check_in'] ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Check-out Date</label>
                <input type="date" name="check_out" class="form-control" value="<?= $booking['check_out'] ?>" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Adults</label>
                <input type="number" name="adults" class="form-control" min="1" value="<?= $booking['adults'] ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Children</label>
                <input type="number" name="children" class="form-control" min="0" value="<?= $booking['children'] ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2"><?= $booking['notes'] ?></textarea>
        </div>
        <div class="mb-3">
            <strong>Total: $<?= number_format($booking['total_amount'], 2) ?></strong>
        </div>
        <button type="submit" class="btn btn-primary">Update Booking</button>
        <a href="?page=bookings/list" class="btn btn-secondary">Cancel</a>
    </form>
</div>

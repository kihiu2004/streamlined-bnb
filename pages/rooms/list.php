<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $success = "Room deleted successfully";
    } elseif ($_POST['action'] === 'update_status' && isset($_POST['id']) && isset($_POST['status'])) {
        $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $_POST['id']]);
        $success = "Room status updated";
    }
}

$rooms = $pdo->query("SELECT * FROM rooms ORDER BY room_number")->fetchAll();
?>
<h2 class="mb-4">Rooms Management</h2>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<div class="table-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">All Rooms</h5>
        <a href="?page=rooms/add" class="btn btn-primary"><i class="fas fa-plus"></i> Add Room</a>
    </div>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Room #</th>
                <th>Type</th>
                <th>Capacity</th>
                <th>Price/Night</th>
                <th>Status</th>
                <th>Amenities</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rooms as $room): ?>
            <tr>
                <td><strong><?= $room['room_number'] ?></strong></td>
                <td><span class="badge bg-secondary"><?= ucfirst($room['room_type']) ?></span></td>
                <td><?= $room['capacity'] ?> guests</td>
                <td>$<?= number_format($room['price_per_night'], 2) ?></td>
                <td>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $room['id'] ?>">
                        <select name="status" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="this.form.submit()">
                            <option value="available" <?= $room['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="occupied" <?= $room['status'] === 'occupied' ? 'selected' : '' ?>>Occupied</option>
                            <option value="maintenance" <?= $room['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                        </select>
                    </form>
                </td>
                <td><small><?= substr($room['amenities'], 0, 50) ?>...</small></td>
                <td>
                    <a href="?page=rooms/edit&id=<?= $room['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this room?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $room['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

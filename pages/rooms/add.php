<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_number = sanitize($_POST['room_number']);
    $room_type = sanitize($_POST['room_type']);
    $capacity = (int)$_POST['capacity'];
    $price_per_night = (float)$_POST['price_per_night'];
    $amenities = sanitize($_POST['amenities']);
    $description = sanitize($_POST['description']);
    
    $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type, capacity, price_per_night, amenities, description) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$room_number, $room_type, $capacity, $price_per_night, $amenities, $description]);
    
    redirect('index.php?page=rooms/list');
}
?>
<h2 class="mb-4"><a href="?page=rooms/list" class="text-decoration-none"><i class="fas fa-arrow-left"></i></a> Add New Room</h2>

<div class="table-card" style="max-width: 600px;">
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Room Number</label>
            <input type="text" name="room_number" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Room Type</label>
            <select name="room_type" class="form-select" required>
                <option value="standard">Standard</option>
                <option value="deluxe">Deluxe</option>
                <option value="suite">Suite</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Capacity (guests)</label>
            <input type="number" name="capacity" class="form-control" min="1" value="2" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Price per Night ($)</label>
            <input type="number" name="price_per_night" class="form-control" step="0.01" min="0" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Amenities</label>
            <textarea name="amenities" class="form-control" rows="3" placeholder="WiFi, TV, Air Conditioning, etc."></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Add Room</button>
        <a href="?page=rooms/list" class="btn btn-secondary">Cancel</a>
    </form>
</div>

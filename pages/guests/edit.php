<?php
$id = $_GET['id'] ?? null;
$guest = $pdo->prepare("SELECT * FROM guests WHERE id = ?");
$guest->execute([$id]);
$guest = $guest->fetch();

if (!$guest) {
    die("Guest not found");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $id_type = sanitize($_POST['id_type']);
    $id_number = sanitize($_POST['id_number']);
    $notes = sanitize($_POST['notes']);
    
    $stmt = $pdo->prepare("UPDATE guests SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, id_type = ?, id_number = ?, notes = ? WHERE id = ?");
    $stmt->execute([$first_name, $last_name, $email, $phone, $address, $id_type, $id_number, $notes, $id]);
    
    redirect('index.php?page=guests/list');
}
?>
<h2 class="mb-4"><a href="?page=guests/list" class="text-decoration-none"><i class="fas fa-arrow-left"></i></a> Edit Guest</h2>

<div class="table-card" style="max-width: 600px;">
    <form method="POST">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" value="<?= $guest['first_name'] ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" value="<?= $guest['last_name'] ?>" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= $guest['email'] ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= $guest['phone'] ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"><?= $guest['address'] ?></textarea>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">ID Type</label>
                <select name="id_type" class="form-select">
                    <option value="">Select...</option>
                    <option value="Passport" <?= $guest['id_type'] === 'Passport' ? 'selected' : '' ?>>Passport</option>
                    <option value="Driver's License" <?= $guest['id_type'] === "Driver's License" ? 'selected' : '' ?>>Driver's License</option>
                    <option value="National ID" <?= $guest['id_type'] === 'National ID' ? 'selected' : '' ?>>National ID</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">ID Number</label>
                <input type="text" name="id_number" class="form-control" value="<?= $guest['id_number'] ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2"><?= $guest['notes'] ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Update Guest</button>
        <a href="?page=guests/list" class="btn btn-secondary">Cancel</a>
    </form>
</div>

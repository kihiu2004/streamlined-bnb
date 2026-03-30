<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $id_type = sanitize($_POST['id_type']);
    $id_number = sanitize($_POST['id_number']);
    $notes = sanitize($_POST['notes']);
    
    $stmt = $pdo->prepare("INSERT INTO guests (first_name, last_name, email, phone, address, id_type, id_number, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$first_name, $last_name, $email, $phone, $address, $id_type, $id_number, $notes]);
    
    redirect('index.php?page=guests/list');
}
?>
<h2 class="mb-4"><a href="?page=guests/list" class="text-decoration-none"><i class="fas fa-arrow-left"></i></a> Add New Guest</h2>

<div class="table-card" style="max-width: 600px;">
    <form method="POST">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"></textarea>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">ID Type</label>
                <select name="id_type" class="form-select">
                    <option value="">Select...</option>
                    <option value="Passport">Passport</option>
                    <option value="Driver's License">Driver's License</option>
                    <option value="National ID">National ID</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">ID Number</label>
                <input type="text" name="id_number" class="form-control">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Add Guest</button>
        <a href="?page=guests/list" class="btn btn-secondary">Cancel</a>
    </form>
</div>

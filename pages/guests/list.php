<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM guests WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $success = "Guest deleted successfully";
    }
}

$search = $_GET['search'] ?? '';
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM guests WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY created_at DESC");
    $stmt->execute(["%$search%", "%$search%", "%$search%", "%$search%"]);
    $guests = $stmt->fetchAll();
} else {
    $guests = $pdo->query("SELECT * FROM guests ORDER BY created_at DESC")->fetchAll();
}
?>
<h2 class="mb-4">Guests Management</h2>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<div class="table-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">All Guests</h5>
        <div>
            <form method="GET" class="d-inline">
                <input type="hidden" name="page" value="guests/list">
                <input type="text" name="search" class="form-control form-control-sm d-inline-block" style="width: 200px;" placeholder="Search guests..." value="<?= $search ?>">
                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-search"></i></button>
            </form>
            <a href="?page=guests/add" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Guest</a>
        </div>
    </div>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>ID Type</th>
                <th>ID Number</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($guests as $guest): ?>
            <tr>
                <td><strong><?= $guest['first_name'] . ' ' . $guest['last_name'] ?></strong></td>
                <td><?= $guest['email'] ?: '-' ?></td>
                <td><?= $guest['phone'] ?: '-' ?></td>
                <td><?= $guest['id_type'] ?: '-' ?></td>
                <td><?= $guest['id_number'] ?: '-' ?></td>
                <td><small><?= substr($guest['address'], 0, 40) ?: '-' ?></small></td>
                <td>
                    <a href="?page=guests/edit&id=<?= $guest['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this guest?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $guest['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($guests)): ?>
            <tr><td colspan="7" class="text-center text-muted">No guests found</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

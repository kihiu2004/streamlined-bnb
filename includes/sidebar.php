<div class="sidebar">
    <h4 class="text-white text-center mb-4"><i class="fas fa-hotel"></i> B&B Manager</h4>
    <a href="index.php?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
        <i class="fas fa-tachometer-alt"></i> Dashboard
    </a>
    <a href="index.php?page=rooms/list" class="<?= strpos($page, 'rooms') === 0 ? 'active' : '' ?>">
        <i class="fas fa-bed"></i> Rooms
    </a>
    <a href="index.php?page=guests/list" class="<?= strpos($page, 'guests') === 0 ? 'active' : '' ?>">
        <i class="fas fa-users"></i> Guests
    </a>
    <a href="index.php?page=bookings/list" class="<?= strpos($page, 'bookings') === 0 ? 'active' : '' ?>">
        <i class="fas fa-calendar-alt"></i> Bookings
    </a>
    <a href="index.php?page=payments/list" class="<?= strpos($page, 'payments') === 0 ? 'active' : '' ?>">
        <i class="fas fa-credit-card"></i> Payments
    </a>
    <a href="index.php?page=reports/index" class="<?= strpos($page, 'reports') === 0 ? 'active' : '' ?>">
        <i class="fas fa-chart-bar"></i> Reports
    </a>
    <div class="mt-5 pt-5">
        <div class="text-white px-3">
            <small><i class="fas fa-user"></i> <?= $_SESSION['full_name'] ?></small>
        </div>
        <a href="auth/logout.php" class="mt-2"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<?php
$today = date('Y-m-d');

$totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$availableRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn();
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn();
$totalGuests = $pdo->query("SELECT COUNT(*) FROM guests")->fetchColumn();

$todayCheckins = $pdo->query("SELECT COUNT(*) FROM bookings WHERE check_in = '$today' AND status = 'confirmed'")->fetchColumn();
$todayCheckouts = $pdo->query("SELECT COUNT(*) FROM bookings WHERE check_out = '$today' AND status = 'checked_in'")->fetchColumn();

$monthRevenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'paid' AND MONTH(payment_date) = MONTH(CURRENT_DATE)")->fetchColumn();
$monthBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE MONTH(created_at) = MONTH(CURRENT_DATE)")->fetchColumn();

$recentBookings = $pdo->query("SELECT b.*, g.first_name, g.last_name, r.room_number 
    FROM bookings b 
    JOIN guests g ON b.guest_id = g.id 
    JOIN rooms r ON b.room_id = r.id 
    ORDER BY b.created_at DESC LIMIT 5")->fetchAll();

$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;
?>

<h2 class="mb-4">Dashboard</h2>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Total Rooms</p>
                    <h3><?= $totalRooms ?></h3>
                </div>
                <div class="stat-icon"><i class="fas fa-bed"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Available</p>
                    <h3><?= $availableRooms ?></h3>
                </div>
                <div class="stat-icon text-success"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Occupancy Rate</p>
                    <h3><?= $occupancyRate ?>%</h3>
                </div>
                <div class="stat-icon text-warning"><i class="fas fa-percentage"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Total Guests</p>
                    <h3><?= $totalGuests ?></h3>
                </div>
                <div class="stat-icon text-info"><i class="fas fa-users"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Today's Check-ins</p>
                    <h3 class="text-success"><?= $todayCheckins ?></h3>
                </div>
                <div class="stat-icon text-success"><i class="fas fa-sign-in-alt"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Today's Check-outs</p>
                    <h3 class="text-warning"><?= $todayCheckouts ?></h3>
                </div>
                <div class="stat-icon text-warning"><i class="fas fa-sign-out-alt"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">This Month Revenue</p>
                    <h3>$<?= number_format($monthRevenue, 2) ?></h3>
                </div>
                <div class="stat-icon text-primary"><i class="fas fa-dollar-sign"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted">Month Bookings</p>
                    <h3><?= $monthBookings ?></h3>
                </div>
                <div class="stat-icon text-info"><i class="fas fa-calendar"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="table-card">
            <h5 class="mb-3">Recent Bookings</h5>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Guest</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                    <tr>
                        <td><?= $booking['first_name'] . ' ' . $booking['last_name'] ?></td>
                        <td><?= $booking['room_number'] ?></td>
                        <td><?= date('M d, Y', strtotime($booking['check_in'])) ?></td>
                        <td><?= date('M d, Y', strtotime($booking['check_out'])) ?></td>
                        <td><span class="badge badge-<?= $booking['status'] ?>"><?= ucfirst($booking['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentBookings)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No bookings yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-md-4">
        <div class="table-card">
            <h5 class="mb-3">Room Status</h5>
            <div class="mb-3">
                <div class="d-flex justify-content-between mb-1">
                    <span>Available</span>
                    <span class="text-success"><?= $availableRooms ?></span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-success" style="width: <?= $totalRooms > 0 ? ($availableRooms/$totalRooms*100) : 0 ?>%"></div>
                </div>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between mb-1">
                    <span>Occupied</span>
                    <span class="text-warning"><?= $occupiedRooms ?></span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-warning" style="width: <?= $totalRooms > 0 ? ($occupiedRooms/$totalRooms*100) : 0 ?>%"></div>
                </div>
            </div>
            <div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Maintenance</span>
                    <span class="text-danger"><?= $totalRooms - $availableRooms - $occupiedRooms ?></span>
                </div>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-danger" style="width: <?= $totalRooms > 0 ? (($totalRooms - $availableRooms - $occupiedRooms)/$totalRooms*100) : 0 ?>%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

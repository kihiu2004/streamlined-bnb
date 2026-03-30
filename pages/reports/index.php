<?php
$reportType = $_GET['type'] ?? 'overview';

$totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$availableRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn();
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn();

$totalGuests = $pdo->query("SELECT COUNT(*) FROM guests")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

$today = date('Y-m-d');
$weekAgo = date('Y-m-d', strtotime('-7 days'));
$monthAgo = date('Y-m-d', strtotime('-30 days'));

$weeklyRevenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'paid' AND payment_date >= '$weekAgo'")->fetchColumn();
$monthlyRevenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'paid' AND payment_date >= '$monthAgo'")->fetchColumn();

$weeklyBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE created_at >= '$weekAgo'")->fetchColumn();
$monthlyBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE created_at >= '$monthAgo'")->fetchColumn();

$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;

$recentPayments = $pdo->query("SELECT p.*, g.first_name, g.last_name, r.room_number 
    FROM payments p 
    JOIN bookings b ON p.booking_id = b.id 
    JOIN guests g ON b.guest_id = g.id 
    JOIN rooms r ON b.room_id = r.id 
    WHERE p.payment_status = 'paid' 
    ORDER BY p.payment_date DESC LIMIT 10")->fetchAll();

$bookingsByStatus = $pdo->query("SELECT status, COUNT(*) as count FROM bookings GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$roomsByStatus = $pdo->query("SELECT status, COUNT(*) as count FROM rooms GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<h2 class="mb-4">Reports & Analytics</h2>

<div class="row g-4 mb-4">
    <div class="col-md-12">
        <div class="table-card">
            <h5 class="mb-3">Overview</h5>
            <div class="row">
                <div class="col-md-3">
                    <div class="text-center">
                        <h2 class="text-primary"><?= $totalRooms ?></h2>
                        <p class="text-muted mb-0">Total Rooms</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <h2 class="text-success"><?= $availableRooms ?></h2>
                        <p class="text-muted mb-0">Available</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <h2 class="text-warning"><?= $occupiedRooms ?></h2>
                        <p class="text-muted mb-0">Occupied</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <h2 class="text-info"><?= $occupancyRate ?>%</h2>
                        <p class="text-muted mb-0">Occupancy Rate</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="table-card">
            <h5 class="mb-3">Revenue</h5>
            <table class="table">
                <tr>
                    <td>Weekly Revenue</td>
                    <td class="text-end"><strong>$<?= number_format($weeklyRevenue, 2) ?></strong></td>
                </tr>
                <tr>
                    <td>Monthly Revenue</td>
                    <td class="text-end"><strong>$<?= number_format($monthlyRevenue, 2) ?></strong></td>
                </tr>
                <tr>
                    <td>Total Bookings</td>
                    <td class="text-end"><strong><?= $totalBookings ?></strong></td>
                </tr>
                <tr>
                    <td>Weekly Bookings</td>
                    <td class="text-end"><strong><?= $weeklyBookings ?></strong></td>
                </tr>
                <tr>
                    <td>Monthly Bookings</td>
                    <td class="text-end"><strong><?= $monthlyBookings ?></strong></td>
                </tr>
            </table>
        </div>
    </div>
    <div class="col-md-6">
        <div class="table-card">
            <h5 class="mb-3">Guest Statistics</h5>
            <table class="table">
                <tr>
                    <td>Total Guests</td>
                    <td class="text-end"><strong><?= $totalGuests ?></strong></td>
                </tr>
                <tr>
                    <td>Bookings Confirmed</td>
                    <td class="text-end"><strong><?= $bookingsByStatus['confirmed'] ?? 0 ?></strong></td>
                </tr>
                <tr>
                    <td>Currently Checked In</td>
                    <td class="text-end"><strong><?= $bookingsByStatus['checked_in'] ?? 0 ?></strong></td>
                </tr>
                <tr>
                    <td>Checked Out</td>
                    <td class="text-end"><strong><?= $bookingsByStatus['checked_out'] ?? 0 ?></strong></td>
                </tr>
                <tr>
                    <td>Cancelled</td>
                    <td class="text-end"><strong><?= $bookingsByStatus['cancelled'] ?? 0 ?></strong></td>
                </tr>
            </table>
        </div>
    </div>
</div>

<div class="table-card mb-4">
    <h5 class="mb-3">Recent Payments</h5>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Guest</th>
                <th>Room</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recentPayments as $payment): ?>
            <tr>
                <td><?= $payment['first_name'] . ' ' . $payment['last_name'] ?></td>
                <td><?= $payment['room_number'] ?></td>
                <td>$<?= number_format($payment['amount'], 2) ?></td>
                <td><?= ucfirst($payment['payment_method']) ?></td>
                <td><?= date('M d, Y', strtotime($payment['payment_date'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($recentPayments)): ?>
            <tr><td colspan="5" class="text-center text-muted">No recent payments</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="table-card">
    <div class="d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Export Data</h5>
        <div>
            <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>
    </div>
</div>

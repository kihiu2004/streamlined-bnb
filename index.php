<?php
session_start();
require_once 'config/database.php';
requireLogin();

$page = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B&B Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2C3E50; --secondary: #3498DB; --accent: #E74C3C; --success: #27AE60; --warning: #F39C12; }
        body { background: #F8F9FA; }
        .sidebar { background: var(--primary); min-height: 100vh; position: fixed; width: 250px; padding-top: 20px; }
        .sidebar a { color: white; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: var(--secondary); }
        .sidebar a i { width: 25px; }
        .main-content { margin-left: 250px; padding: 20px; }
        .stat-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-card h3 { color: var(--primary); font-size: 2rem; margin: 0; }
        .stat-card p { color: #666; margin: 0; }
        .stat-icon { font-size: 2rem; opacity: 0.3; }
        .table-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .badge-confirmed { background: var(--secondary); }
        .badge-checked_in { background: var(--success); }
        .badge-checked_out { background: #95A5A6; }
        .badge-cancelled { background: var(--accent); }
        .badge-available { background: var(--success); }
        .badge-occupied { background: var(--warning); }
        .badge-maintenance { background: var(--accent); }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include 'pages/' . $page . '.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

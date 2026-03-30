<?php
require_once 'config/database.php';

$password = password_hash('admin123', PASSWORD_DEFAULT);

$stmt = $pdo->prepare("DELETE FROM users WHERE username = 'admin'");
$stmt->execute();

$stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
$stmt->execute(['admin', $password, 'Administrator', 'admin']);

echo "Admin user created successfully!<br>";
echo "Username: admin<br>";
echo "Password: admin123<br>";
echo "Hash: " . $password;

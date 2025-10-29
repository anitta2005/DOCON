<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$admin_email = $_SESSION['admin_email'] ?? 'admin';

// ---------------- CONFIG ----------------
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("Database connection failed: " . $conn->connect_error);
}

// ✅ If you want to fetch some data for dashboard (example: counts)
$doctor_count = $appointment_count = $user_count = 0;

// Count doctors
$result = $conn->query("SELECT COUNT(*) AS total FROM doctors");
if ($result) {
    $doctor_count = $result->fetch_assoc()['total'];
}

// Count appointments
$result = $conn->query("SELECT COUNT(*) AS total FROM appointments");
if ($result) {
    $appointment_count = $result->fetch_assoc()['total'];
}

// Count users
$result = $conn->query("SELECT COUNT(*) AS total FROM users");
if ($result) {
    $user_count = $result->fetch_assoc()['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Hope Well Hospital - Admin Dashboard</title>
    <!-- ✅ Link external CSS -->
    <link rel="stylesheet" href="css/home.css">
</head>
<body>
<header>
    <nav>
        <div class="logo">Hope Well Hospital - Admin</div>
        <ul class="nav-links">
            <li><a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
        </ul>
    </nav>
</header>

<section class="hero">
    <h1>Welcome, Admin</h1>
</section>

<div class="dashboard-container">
    <h2>⚙️ Admin Controls</h2>
    <p>Select a module to manage:</p>
    
    <div class="btn-container">
        <a href="doctor.php" class="cta-button">👨‍⚕️ Doctor & Department</a>
        <a href="dashboard.php" class="cta-button">📅 Appointment</a>
        <a href="user.php" class="cta-button">👥 User</a>
        <a href="remainder.php" class="cta-button">📩 Reminder Report</a> <!-- ✅ NEW -->
    </div>

    <div class="stats">
        <div class="stat-box">👨‍⚕️ Doctors: <?= $doctor_count ?></div>
        <div class="stat-box">📅 Appointments: <?= $appointment_count ?></div>
        <div class="stat-box">👥 Users: <?= $user_count ?></div>
    </div>
</div>

</body>
</html>

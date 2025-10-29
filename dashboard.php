<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
  exit;
}

// ---------------- CONFIG ----------------
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("Database connection failed: " . $conn->connect_error);
}

// ✅ Cancel appointment request
if (isset($_GET['cancel_id'])) {
    $cancel_id = intval($_GET['cancel_id']);
    $user_id   = $_SESSION['user_id'];

    $stmt = $conn->prepare("
        UPDATE appointments a 
        JOIN users u ON a.email = u.email 
        SET a.status='Cancelled' 
        WHERE a.appointment_id=? 
          AND u.id=? 
          AND a.status NOT IN ('Cancelled')
    ");
    $stmt->bind_param("ii", $cancel_id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard.php?cancelled=1");
    exit;
}

// ✅ Get logged-in user details
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT full_name, email, phone, address FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ✅ Get appointment details for this user
$stmt = $conn->prepare("
    SELECT a.appointment_id, a.patient_name, a.appointment_date, a.appointment_time,
           a.status, d.doctor_name, dep.department_name
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
    LEFT JOIN departments dep ON a.department_id = dep.department_id
    WHERE a.email=? 
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->bind_param("s", $user['email']);
$stmt->execute();
$appointments = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Hope Well Hospital - Dashboard</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
<header>
    <nav>
        <div class="logo">Hope Well Hospital</div>
        <ul class="nav-links">
            <li><a href="home.php">Home</a></li>
            <li><a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
        </ul>
    </nav>
</header>

<!-- ✅ Success / Error Messages -->
<?php if (isset($_GET['booked']) && $_GET['booked'] == 1): ?>
    <div class="alert-success">✅ Your appointment request has been submitted! Please wait for admin confirmation.</div>
<?php endif; ?>

<?php if (isset($_GET['cancelled']) && $_GET['cancelled'] == 1): ?>
    <div class="alert-error">❌ Your appointment has been cancelled.</div>
<?php endif; ?>

<section class="hero">
    <h1>Welcome, <?= htmlspecialchars($user['full_name']) ?></h1>
    <p>Email: <?= htmlspecialchars($user['email']) ?> | Phone: <?= htmlspecialchars($user['phone']) ?></p>
    <p>Address: <?= htmlspecialchars($user['address']) ?></p>
    <a href="booking.php" class="cta-button">➕ Book New Appointment</a>
</section>

<div class="appointments-container">
    <h2>📅 My Appointments</h2>
    <?php if ($appointments->num_rows > 0): ?>
    <table class="appointments-table">
        <thead>
            <tr>
                <th>Patient</th>
                <th>Doctor</th>
                <th>Department</th>
                <th>Appointment</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $appointments->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['patient_name']) ?></td>
                <td><?= htmlspecialchars($row['doctor_name'] ?? "N/A") ?></td>
                <td><?= htmlspecialchars($row['department_name'] ?? "N/A") ?></td>
                <td>
                    <?php if ($row['appointment_date'] && $row['appointment_time']): ?>
                        <?= date("d F Y (l), h:i A", strtotime($row['appointment_date'].' '.$row['appointment_time'])) ?>
                    <?php elseif ($row['appointment_date']): ?>
                        <?= date("d F Y (l)", strtotime($row['appointment_date'])) ?>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </td>
                <td><span class="status <?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                <td>
                    <?php if (in_array($row['status'], ['Pending','Confirmed'])): ?>
                        <a href="dashboard.php?cancel_id=<?= $row['appointment_id'] ?>" class="cancel-btn" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                    <?php else: ?>
                        <span style="color:#999;">No action</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p>No appointments yet. <a href="booking.php">Book one here</a>.</p>
    <?php endif; ?>
</div>

</body>
</html>

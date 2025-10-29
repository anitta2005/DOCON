<?php
session_start();

// ✅ Only allow logged-in admins
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// ---------------- CONFIG ----------------
$host = "localhost"; 
$user = "root"; 
$pass = ""; 
$db   = "docon";
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Handle filter
$filter = $_GET['filter'] ?? 'upcoming';

if ($filter === 'all') {
    $sql = "
    SELECT appointment_id, patient_name, email, 
           appointment_date, appointment_time, 
           reminder_sent, updated_at AS last_reminder_sent_at
    FROM appointments
    ORDER BY appointment_date DESC, appointment_time DESC
    ";
} else {
    $sql = "
    SELECT appointment_id, patient_name, email, 
           appointment_date, appointment_time, 
           reminder_sent, updated_at AS last_reminder_sent_at
    FROM appointments
    WHERE appointment_date >= CURDATE()
    ORDER BY appointment_date ASC, appointment_time ASC
    ";
}
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reminder Report</title>
    <style>
        .back-btn { 
    background: #f39c12; 
    padding: 6px 12px; 
    border-radius: 6px; 
    color: white; 
    font-size: 14px; 
    text-decoration: none; 
}
.back-btn:hover { background: #d35400; }
        body { font-family: Arial, sans-serif; margin: 20px; background: #f8f9fa; }
        h2 { text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: center; }
        th { background: #007bff; color: white; }
        .badge { padding: 5px 10px; border-radius: 5px; color: white; font-weight: bold; }
        .green { background: #28a745; }
        .red { background: #dc3545; }
        .grey { background: #6c757d; }
        .past { background: #f0f0f0; color: #555; }
        form { text-align: center; margin-bottom: 20px; }
        select { padding: 5px; }
    </style>
</head>
<body>
    <h2>📩 Appointment Reminder Report</h2>
    <a href="home.php" class="back-btn">⬅ Back</a>

    <!-- Filter Dropdown -->
    <form method="get">
        <label><b>Filter:</b></label>
        <select name="filter" onchange="this.form.submit()">
            <option value="upcoming" <?= $filter === 'upcoming' ? 'selected' : '' ?>>Upcoming Appointments</option>
            <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All Appointments</option>
        </select>
    </form>

    <table>
        <tr>
            <th>Patient Name</th>
            <th>Patient Email</th>
            <th>Appointment Date</th>
            <th>Time</th>
            <th>Reminder Sent</th>
            <th>Last Sent At</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <?php
            $isPast = strtotime($row['appointment_date'] . ' ' . $row['appointment_time']) < time();
        ?>
        <tr class="<?= ($filter === 'all' && $isPast) ? 'past' : '' ?>">
            <td><?= htmlspecialchars($row['patient_name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['appointment_date'] ?></td>
            <td><?= $row['appointment_time'] ?></td>
            <td>
                <?php if ($row['reminder_sent']): ?>
                    <span class="badge green">Yes</span>
                <?php else: ?>
                    <span class="badge red">No</span>
                <?php endif; ?>
            </td>
            <td><?= $row['last_reminder_sent_at'] ?? '-' ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>

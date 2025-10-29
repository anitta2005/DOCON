<?php
session_start();

// ✅ Only allow logged-in admins
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// ================== DB CONFIG ==================
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("DB connection failed: " . $conn->connect_error);
}

// ================== PHPMailer ==================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

function sendAppointmentMail($toEmail, $patientName, $status, $appointmentDate, $appointmentTime, $doctorName) {
    $mail = new PHPMailer(true);
    try {
        // SMTP config
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'anitta50020704@gmail.com';       // 🔹 your Gmail
        $mail->Password   = 'kcyfxzjdmtcjxldf';               // 🔹 Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->SMTPDebug  = 0; // keep 0 so AJAX JSON is not corrupted

        // Sender + Receiver
        $mail->setFrom('anitta50020704@gmail.com', 'Hospital Admin');
        $mail->addAddress($toEmail, $patientName);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = "Appointment " . $status;

        $statusMessage = "";
        if ($status === "Confirmed") {
            $statusMessage = "✅ Your appointment has been confirmed.";
        } elseif ($status === "Cancelled") {
            $statusMessage = "❌ Your appointment has been cancelled.";
        } elseif ($status === "Completed") {
            $statusMessage = "✔️ Your appointment has been marked as completed.";
        }

        $mail->Body = "
            <h2>Appointment Update</h2>
            <p>Dear <strong>{$patientName}</strong>,</p>
            <p>{$statusMessage}</p>
            <p><b>Details:</b></p>
            <ul>
                <li>Date: {$appointmentDate}</li>
                <li>Time: {$appointmentTime}</li>
                <li>Doctor: Dr. {$doctorName}</li>
            </ul>
            <p>Thank you,<br>Hospital Admin</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo); // log to PHP error log
        return false;
    }
}

// ================== Handle AJAX status update ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'], $_POST['status'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $status = $_POST['status'];

    if (in_array($status, ['Confirmed', 'Cancelled', 'Completed'])) {
        // Fetch appointment details
        $stmt = $conn->prepare("SELECT a.patient_name, a.email, a.appointment_date, a.appointment_time, d.doctor_name 
                                FROM appointments a 
                                JOIN doctors d ON a.doctor_id = d.doctor_id
                                WHERE a.appointment_id=?");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $appointment = $result->fetch_assoc();
        $stmt->close();

        // Update DB
        $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE appointment_id=?");
        $stmt->bind_param("si", $status, $appointment_id);
        $stmt->execute();
        $stmt->close();

        // Send Email
        $email_sent = false;
        if ($appointment) {
            $email_sent = sendAppointmentMail(
                $appointment['email'],
                $appointment['patient_name'],
                $status,
                $appointment['appointment_date'],
                $appointment['appointment_time'],
                $appointment['doctor_name']
            );
        }

        // ✅ Return JSON
        header('Content-Type: application/json');
        echo json_encode([
            "status" => $status,
            "email_sent" => $email_sent
        ]);
        exit;
    }
}

// ================== Fetch Appointments ==================
$today = date('Y-m-d');
$query = "SELECT a.appointment_id, a.patient_name, a.phone, a.email,
                 a.appointment_date, a.appointment_time, a.status,
                 a.payment_method,
                 d.doctor_name, dep.department_name
          FROM appointments a
          JOIN doctors d ON a.doctor_id = d.doctor_id
          JOIN departments dep ON a.department_id = dep.department_id
          ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$result = $conn->query($query);

$upcoming = [];
$past = [];
while ($row = $result->fetch_assoc()) {
    if ($row['appointment_date'] >= $today) {
        $upcoming[] = $row;
    } else {
        $past[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Manage Appointments</title>
<link rel="stylesheet" href="css/appointment.css">
<script>
function updateStatus(id, status) {
    fetch("", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "appointment_id=" + id + "&status=" + status
    })
    .then(response => response.json())
    .then(data => {
        let cell = document.getElementById("status-" + id);
        let confirmBtn = document.getElementById("confirm-btn-" + id);
        let cancelBtn = document.getElementById("cancel-btn-" + id);

        if (data.status === "Confirmed") {
            cell.innerHTML = '<span class="status-confirmed">Confirmed</span>';
        } else if (data.status === "Cancelled") {
            cell.innerHTML = '<span class="status-cancelled">Cancelled</span>';
        } else if (data.status === "Completed") {
            cell.innerHTML = '<span class="status-completed">Completed</span>';
        }

        if (confirmBtn && cancelBtn) {
            confirmBtn.disabled = true;
            cancelBtn.disabled = true;
            confirmBtn.classList.remove("btn-confirm");
            cancelBtn.classList.remove("btn-cancel");
            confirmBtn.classList.add("btn-disabled");
            cancelBtn.classList.add("btn-disabled");
        }

        // ✅ Alert for email
        if (data.email_sent) {
            alert("Email sent to patient successfully!");
        } else {
            alert("Status updated, but email could not be sent.");
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert("Something went wrong!");
    });
}
</script>
</head>
<body>
<header>
  <button onclick="window.location.href='home.php'" class="back-btn">← Back</button>
  <h1>Admin - Manage Appointments</h1>
</header>

<div class="container">

<h2>Upcoming Appointments</h2>
<?php if ($upcoming): ?>
<table>
<tr>
  <th>ID</th><th>Patient</th><th>Phone</th><th>Email</th><th>Department</th><th>Doctor</th>
  <th>Date</th><th>Time</th><th>Payment</th><th>Status</th><th>Action</th>
</tr>
<?php foreach ($upcoming as $row): ?>
<tr>
  <td><?= $row['appointment_id'] ?></td>
  <td><?= htmlspecialchars($row['patient_name']) ?></td>
  <td><?= htmlspecialchars($row['phone']) ?></td>
  <td><?= htmlspecialchars($row['email']) ?></td>
  <td><?= htmlspecialchars($row['department_name']) ?></td>
  <td><?= htmlspecialchars($row['doctor_name']) ?></td>
  <td><?= htmlspecialchars($row['appointment_date']) ?></td>
  <td><?= htmlspecialchars($row['appointment_time']) ?></td>
  <td><?= htmlspecialchars($row['payment_method']) ?></td>
  <td id="status-<?= $row['appointment_id'] ?>">
      <?php if ($row['status'] == 'Pending') { ?>
        <span class="status-pending">Pending</span>
      <?php } elseif ($row['status'] == 'Confirmed') { ?>
        <span class="status-confirmed">Confirmed</span>
      <?php } elseif ($row['status'] == 'Completed') { ?>
        <span class="status-completed">Completed</span>
      <?php } else { ?>
        <span class="status-cancelled">Cancelled</span>
      <?php } ?>
  </td>
  <td>
      <?php if ($row['status'] == 'Pending'): ?>
          <button type="button" id="confirm-btn-<?= $row['appointment_id'] ?>" class="btn btn-confirm"
                  onclick="updateStatus(<?= $row['appointment_id'] ?>,'Confirmed')">Confirm</button>
          <button type="button" id="cancel-btn-<?= $row['appointment_id'] ?>" class="btn btn-cancel"
                  onclick="updateStatus(<?= $row['appointment_id'] ?>,'Cancelled')">Cancel</button>
      <?php else: ?>
          <span class="btn-disabled"><?= $row['status'] ?></span>
      <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p>No upcoming appointments.</p>
<?php endif; ?>

<h2>Past Appointments</h2>
<?php if ($past): ?>
<table>
<tr>
  <th>ID</th><th>Patient</th><th>Phone</th><th>Email</th><th>Department</th><th>Doctor</th>
  <th>Date</th><th>Time</th><th>Payment</th><th>Status</th>
</tr>
<?php foreach ($past as $row): ?>
<tr class="past-appointment">
  <td><?= $row['appointment_id'] ?></td>
  <td><?= htmlspecialchars($row['patient_name']) ?></td>
  <td><?= htmlspecialchars($row['phone']) ?></td>
  <td><?= htmlspecialchars($row['email']) ?></td>
  <td><?= htmlspecialchars($row['department_name']) ?></td>
  <td><?= htmlspecialchars($row['doctor_name']) ?></td>
  <td><?= htmlspecialchars($row['appointment_date']) ?></td>
  <td><?= htmlspecialchars($row['appointment_time']) ?></td>
  <td><?= htmlspecialchars($row['payment_method']) ?></td>
  <td>
      <?php if ($row['status'] == 'Confirmed') { ?>
        <span class="status-confirmed">Confirmed</span>
      <?php } elseif ($row['status'] == 'Completed') { ?>
        <span class="status-completed">Completed</span>
      <?php } elseif ($row['status'] == 'Cancelled') { ?>
        <span class="status-cancelled">Cancelled</span>
      <?php } else { ?>
        <span class="status-pending">Pending</span>
      <?php } ?>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p>No past appointments.</p>
<?php endif; ?>

</div>
</body>
</html>

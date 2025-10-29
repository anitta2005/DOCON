<?php
session_start();
// DB Config
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("DB connection failed: " . $conn->connect_error);
}

// ✅ Only allow logged-in doctors
if (!isset($_SESSION['doctor_logged_in']) || $_SESSION['doctor_logged_in'] !== true) {
    header("Location: doctor_login.php");
    exit;
}

$doctor_id = $_SESSION['doctor_id'];
$doctor_name = $_SESSION['doctor_name'];

// ==========================
// Fetch doctor details
// ==========================
$stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ==========================
// Handle profile update
// ==========================
$profile_msg = "";
if (isset($_POST['update_profile'])) {
    $name = trim($_POST['doctor_name']);
    $specialization = trim($_POST['specialization']);
    $qualification = trim($_POST['qualification']);
    $experience = trim($_POST['experience']);
    $bio = trim($_POST['bio']);
    $email = trim($_POST['email']);

    $sql = "UPDATE doctors 
            SET doctor_name=?, specialization=?, qualification=?, experience=?, bio=?, email=?
            WHERE doctor_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $name, $specialization, $qualification, $experience, $bio, $email, $doctor_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['doctor_name'] = $name;
    $profile_msg = "✅ Profile updated successfully!";
}

// ==========================
// Handle password change
// ==========================
$pwd_msg = "";
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (password_verify($current, $doctor['password'])) {
        if ($new === $confirm) {
            $new_hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE doctors SET password=? WHERE doctor_id=?");
            $stmt->bind_param("si", $new_hashed, $doctor_id);
            $stmt->execute();
            $stmt->close();
            $pwd_msg = "✅ Password changed successfully!";
        } else {
            $pwd_msg = "❌ New password and confirm password do not match.";
        }
    } else {
        $pwd_msg = "❌ Current password is incorrect.";
    }
}

// ==========================
// Handle appointment status update
// ==========================
if (isset($_GET['action']) && isset($_GET['appt_id'])) {
    $appt_id = intval($_GET['appt_id']);
    $action = $_GET['action'];
    if (in_array($action, ['Completed', 'Cancelled'])) {
        $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE appointment_id=? AND doctor_id=?");
        $stmt->bind_param("sii", $action, $appt_id, $doctor_id);
        $stmt->execute();
        $stmt->close();
        header("Location: doctor_dashboard.php"); // reload to see the updated status
        exit;
    }
}

// ==========================
// Fetch upcoming appointments
// ==========================
$appointments = $conn->prepare("
    SELECT * FROM appointments
    WHERE doctor_id = ? AND appointment_date >= CURDATE()
    ORDER BY appointment_date ASC, appointment_time ASC
");
$appointments->bind_param("i", $doctor_id);
$appointments->execute();
$appointments_result = $appointments->get_result();
$appointments->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Doctor Dashboard</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f9; margin:0; padding:0; }
header { background: linear-gradient(135deg,#2c5aa0,#1e3a5f); color:#fff; padding:1rem 2rem; font-size:1.2rem; display:flex; justify-content:space-between; align-items:center;}
.logout-btn { background:#e74c3c; padding:6px 12px; border-radius:6px; color:#fff; text-decoration:none;}
.logout-btn:hover { background:#c0392b; }
.container { max-width:1000px; margin:30px auto; padding:20px;}
.card { background:#fff; border-radius:12px; padding:20px; margin-bottom:25px; box-shadow:0 2px 8px rgba(0,0,0,0.1);}
h2 { margin-top:0; color:#2c3e50;}
input, textarea { width:100%; padding:8px; margin:6px 0 12px; border:1px solid #ccc; border-radius:6px;}
.btn { padding:8px 14px; background:#3498db; border:none; color:white; border-radius:6px; cursor:pointer; margin-bottom:10px;}
.btn:hover { background:#2980b9; }
table { width:100%; border-collapse:collapse; margin-top:15px; }
th, td { border:1px solid #ddd; padding:10px; text-align:left;}
th { background:#3498db; color:#fff; }
.msg { margin:8px 0; padding:6px 10px; border-radius:6px;}
.success { background:#2ecc71; color:white; }
.error { background:#e74c3c; color:white; }
.action-btn { padding:4px 8px; border-radius:4px; text-decoration:none; color:#fff; margin-right:5px;}
.complete { background:#27ae60; }
.complete:hover { background:#1e8449; }
.cancel { background:#e74c3c; }
.cancel:hover { background:#c0392b; }
.hidden-form { display:none; margin-top:10px; }

/* Status-based row colors */
tr.pending { background-color: #fff9c4; }      /* light yellow */
tr.completed { background-color: #c8e6c9; }    /* light green */
tr.cancelled { background-color: #e0e0e0; }    /* light gray */

/* Profile box styling */
.profile-box {
    background:#f0f4f8;
    padding:15px;
    border-radius:8px;
    margin-bottom:10px;
}
</style>
<script>
function toggleForm(id){
    var f = document.getElementById(id);
    if(f.style.display === 'none' || f.style.display === ''){
        f.style.display = 'block';
    } else {
        f.style.display = 'none';
    }
}
</script>
</head>
<body>
<header>
    <span>Welcome, Dr. <?= htmlspecialchars($doctor_name) ?></span>
    <a href="doctor_logout.php" class="logout-btn">Logout</a>
</header>
<div class="container">

    <!-- Profile Box -->
    <div class="card">
        <h2>My Profile</h2>
        <div class="profile-box">
            <p><strong>Name:</strong> <?= htmlspecialchars($doctor['doctor_name']) ?></p>
            <p><strong>Specialization:</strong> <?= htmlspecialchars($doctor['specialization']) ?></p>
            <p><strong>Qualification:</strong> <?= htmlspecialchars($doctor['qualification']) ?></p>
            <p><strong>Experience:</strong> <?= htmlspecialchars($doctor['experience']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($doctor['email']) ?></p>
            <p><strong>Bio:</strong> <?= htmlspecialchars($doctor['bio']) ?></p>
        </div>

        <!-- Buttons -->
        <button class="btn" onclick="toggleForm('profileForm')">Update Profile</button>
        <button class="btn" onclick="toggleForm('passwordForm')">Change Password</button>

        <!-- Update Profile Form -->
        <div id="profileForm" class="hidden-form">
            <?php if($profile_msg): ?><p class="msg success"><?= $profile_msg ?></p><?php endif; ?>
            <form method="POST">
                <label>Name</label>
                <input type="text" name="doctor_name" value="<?= htmlspecialchars($doctor['doctor_name']) ?>" required>
                <label>Specialization</label>
                <input type="text" name="specialization" value="<?= htmlspecialchars($doctor['specialization']) ?>" required>
                <label>Qualification</label>
                <input type="text" name="qualification" value="<?= htmlspecialchars($doctor['qualification']) ?>" required>
                <label>Experience</label>
                <input type="text" name="experience" value="<?= htmlspecialchars($doctor['experience']) ?>" required>
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($doctor['email']) ?>" required>
                <label>Bio</label>
                <textarea name="bio" rows="3" required><?= htmlspecialchars($doctor['bio']) ?></textarea>
                <button type="submit" name="update_profile" class="btn">Save Changes</button>
            </form>
        </div>

        <!-- Change Password Form -->
        <div id="passwordForm" class="hidden-form">
            <?php if($pwd_msg): ?><p class="msg <?= strpos($pwd_msg,'✅')!==false?'success':'error' ?>"><?= $pwd_msg ?></p><?php endif; ?>
            <form method="POST">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
                <label>New Password</label>
                <input type="password" name="new_password" required>
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
                <button type="submit" name="change_password" class="btn">Change Password</button>
            </form>
        </div>
    </div>

    <!-- Upcoming Appointments -->
    <div class="card">
        <h2>Upcoming Appointments</h2>
        <table>
            <tr>
                <th>Patient Name</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php if ($appointments_result->num_rows > 0): ?>
                <?php while ($appt = $appointments_result->fetch_assoc()): 
                    $row_class = '';
                    if ($appt['status'] === 'Pending') $row_class = 'pending';
                    elseif ($appt['status'] === 'Completed') $row_class = 'completed';
                    elseif ($appt['status'] === 'Cancelled') $row_class = 'cancelled';
                ?>
                    <tr class="<?= $row_class ?>">
                        <td><?= htmlspecialchars($appt['patient_name']) ?></td>
                        <td><?= htmlspecialchars($appt['appointment_date']) ?></td>
                        <td><?= htmlspecialchars($appt['appointment_time']) ?></td>
                        <td><?= htmlspecialchars($appt['status']) ?></td>
                        <td>
                            <?php if($appt['status'] === 'Pending'): ?>
                                <a href="?action=Completed&appt_id=<?= $appt['appointment_id'] ?>" class="action-btn complete">Complete</a>
                                <a href="?action=Cancelled&appt_id=<?= $appt['appointment_id'] ?>" class="action-btn cancel">Cancel</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5">No upcoming appointments.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</div>
</body>
</html>

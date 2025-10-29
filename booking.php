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

// ✅ Fetch logged-in user's details
$user_id = $_SESSION['user_id'];
$user_fullname = $user_email = $user_phone = '';
$res = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id=?");
$res->bind_param("i", $user_id);
$res->execute();
$res->bind_result($user_fullname, $user_email, $user_phone);
$res->fetch();
$res->close();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_name     = trim($_POST['patient_name']);
    $phone            = trim($_POST['phone']);
    $email            = trim($_POST['email']);
    $department_id    = intval($_POST['department_id']);
    $doctor_id        = intval($_POST['doctor_id']);
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $payment_method   = $_POST['payment_method'];

    // ✅ Prevent past date booking (server-side check)
    $today = date('Y-m-d');
    $now   = date('H:i:s');

    if ($appointment_date < $today) {
        $msg = "❌ You cannot book an appointment for a past date.";
    } elseif ($appointment_date === $today && $appointment_time <= $now) {
        // ✅ Prevent booking for past time today
        $msg = "❌ You cannot book an appointment for a past time today.";
    } elseif (!$appointment_time) {
        $msg = "❌ Please select an available time slot.";
    } else {
        // Check duplicate booking
        $check = $conn->prepare("SELECT * FROM appointments 
                                 WHERE doctor_id=? AND appointment_date=? AND appointment_time=? 
                                 AND status IN ('Pending','Booked')");
        $check->bind_param("iss", $doctor_id, $appointment_date, $appointment_time);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $msg = "❌ This time slot is already booked for the selected doctor.";
        } else {
            $stmt = $conn->prepare("INSERT INTO appointments 
                (patient_name, phone, email, department_id, doctor_id, appointment_date, appointment_time, payment_method, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
            $stmt->bind_param("sssissss", $patient_name, $phone, $email, $department_id, $doctor_id, $appointment_date, $appointment_time, $payment_method);
            if ($stmt->execute()) {
                $msg = "✅ Appointment booked successfully!";
            } else {
                $msg = "❌ Error: " . $stmt->error;
            }
        }
    }
}

// Fetch departments
$departments = $conn->query("SELECT * FROM departments");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Book Appointment</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f4f8ff; margin:0; padding:0; }
        header { display:flex; align-items:center; justify-content:space-between; background:#004080; color:white; padding:12px 20px; box-shadow:0 2px 6px rgba(0,0,0,0.2); }
        header h2 { margin:0; font-size:20px; }
        .back-btn { background:#fff; color:#004080; border:none; padding:6px 14px; border-radius:6px; font-size:14px; cursor:pointer; }
        .back-btn:hover { background:#cce0ff; }

        .container { max-width:560px; margin:20px auto; background:#fff; padding:20px; border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1); }
        label { display:block; margin-top:10px; font-weight:bold; }
        input, select { width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:5px; }
        .slots-grid { display:grid; grid-template-columns: repeat(4, 1fr); gap:10px; margin-top:10px; }
        .slot-btn { padding:12px; border:1px solid #007bff; border-radius:8px; background:#e9f2ff; color:#004080; text-align:center; cursor:pointer; user-select:none; }
        .slot-btn:hover { transform:translateY(-2px); background:#007bff; color:#fff; }
        .slot-btn.disabled { background:#eee; color:#888; border-color:#ddd; cursor:not-allowed; transform:none; }
        .slot-btn.active { background:#007bff; color:#fff; border:2px solid #004080; }
        button[type=submit] { margin-top:15px; padding:10px; width:100%; border:none; background:#007bff; color:white; font-size:16px; border-radius:5px; cursor:pointer; }
        button[type=submit]:hover { background:#0056b3; }
        .msg { text-align:center; margin:10px 0; font-weight:bold; }
        .success { color:green; }
        .error { color:red; }
    </style>
</head>
<body>
<header>
    <button class="back-btn" onclick="window.location.href='dashboard.php'">← Back</button>
    <h2>Book an Appointment</h2>
    <div></div>
</header>

<div class="container">
    <?php if ($msg) { ?>
        <div class="msg <?= strpos($msg, '✅') !== false ? 'success' : 'error' ?>"><?= $msg ?></div>
    <?php } ?>

    <form method="post" onsubmit="return validateBeforeSubmit();">
        <label>Patient Name</label>
        <input type="text" name="patient_name" value="<?= htmlspecialchars($user_fullname) ?>" readonly required>

        <label>Phone</label>
        <input type="text" name="phone" value="<?= htmlspecialchars($user_phone) ?>" readonly required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user_email) ?>" readonly required>

        <label>Department</label>
        <select name="department_id" id="department_id" required onchange="fetchDoctors(this.value)">
            <option value="">-- Select Department --</option>
            <?php while ($d = $departments->fetch_assoc()) { ?>
                <option value="<?= $d['department_id'] ?>"><?= htmlspecialchars($d['department_name']) ?></option>
            <?php } ?>
        </select>

        <label>Doctor</label>
        <select name="doctor_id" id="doctor_id" required onchange="resetSlotsAndFetchTimes()">
            <option value="">-- Select Doctor --</option>
        </select>

        <label>Date</label>
        <!-- ✅ min attribute prevents past dates -->
        <input type="date" id="appointment_date" name="appointment_date" 
               required onchange="fetchTimes()" min="<?= date('Y-m-d'); ?>">

        <label>Available Time Slots</label>
        <div id="time_slots" class="slots-grid">
            <div style="grid-column:1/-1;color:#666;">Select doctor & date to load slots</div>
        </div>

        <input type="hidden" name="appointment_time" id="appointment_time" required>

        <label>Payment Method</label>
        <select name="payment_method" required>
            <option value="">-- Select Payment --</option>
            <option value="Cash">Cash</option>
            <option value="Card">Card</option>
            <option value="UPI">UPI</option>
        </select>

        <button type="submit">Book Appointment</button>
    </form>
</div>

<script>
function fetchDoctors(deptId){
    document.getElementById('doctor_id').innerHTML = "<option>Loading...</option>";
    if(!deptId){
        document.getElementById('doctor_id').innerHTML = "<option value=''>-- Select Doctor --</option>";
        return;
    }
    fetch('get_doctors.php?dept_id='+deptId)
        .then(res => res.text())
        .then(data => document.getElementById('doctor_id').innerHTML = data);
}

function resetSlotsAndFetchTimes(){
    document.getElementById('time_slots').innerHTML = "<div style='grid-column:1/-1;color:#666;'>Select date to load slots</div>";
    document.getElementById('appointment_time').value = '';
    fetchTimes();
}

function fetchTimes(){
    let doctorId = document.getElementById('doctor_id').value;
    let date = document.getElementById('appointment_date').value;
    let slotsDiv = document.getElementById('time_slots');
    document.getElementById('appointment_time').value = '';

    if(!doctorId || !date){
        slotsDiv.innerHTML = "<div style='grid-column:1/-1;color:#666;'>Select doctor & date to load slots</div>";
        return;
    }

    slotsDiv.innerHTML = "<div style='grid-column:1/-1;color:#666;'>Loading slots...</div>";

    fetch(`get_times.php?doctor_id=${doctorId}&date=${date}`)
        .then(res => res.json())
        .then(data => {
            if(!Array.isArray(data) || data.length===0){
                slotsDiv.innerHTML = "<div style='grid-column:1/-1;color:red;'>No slots available</div>";
                return;
            }
            slotsDiv.innerHTML = '';
            let now = new Date();
            let today = new Date().toISOString().split("T")[0];

            data.forEach(slot=>{
                let btn = document.createElement('div');
                btn.className = 'slot-btn'+(slot.available?'':' disabled');
                btn.textContent = slot.label;
                btn.dataset.time = slot.time;

                // ✅ Block past times for today
                if(date === today && slot.time <= now.toTimeString().slice(0,5)){
                    btn.classList.add('disabled');
                    btn.onclick = null;
                } else if(slot.available){
                    btn.onclick = ()=>{
                        document.querySelectorAll('.slot-btn').forEach(b=>b.classList.remove('active'));
                        btn.classList.add('active');
                        document.getElementById('appointment_time').value = slot.time;
                    };
                }

                slotsDiv.appendChild(btn);
            });
        });
}

// ✅ Extra validation to block manual entry of old dates/times
function validateBeforeSubmit(){
    let selectedDate = document.getElementById('appointment_date').value;
    let today = new Date().toISOString().split("T")[0];
    let nowTime = new Date().toTimeString().slice(0,5);
    let selectedTime = document.getElementById('appointment_time').value;

    if(selectedDate < today){
        alert('❌ You cannot select a past date.');
        return false;
    }
    if(selectedDate === today && selectedTime <= nowTime){
        alert('❌ You cannot select a past time today.');
        return false;
    }
    if(!selectedTime){
        alert('Please select an available time slot.');
        return false;
    }
    return true;
}
</script>
</body>
</html>

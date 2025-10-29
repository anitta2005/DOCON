<?php
header('Content-Type: application/json');

$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    echo json_encode([]);
    exit;
}

$doctor_id = isset($_GET['doctor_id']) ? intval($_GET['doctor_id']) : 0;
$date      = isset($_GET['date']) ? $_GET['date'] : '';

if ($doctor_id <= 0 || $date === '') {
    echo json_encode([]);
    exit;
}

// build slots in HH:MM:SS values, label in human format
$start = strtotime("09:00");
$end   = strtotime("17:00");
$interval_seconds = 30 * 60; // 30-minute slots (change to 60*60 for 1-hour)

$all_slots = [];
for ($t = $start; $t <= $end; $t += $interval_seconds) {
    $all_slots[] = [
        'time' => date("H:i:s", $t),   // value for DB comparisons / insert
        'label' => date("g:i A", $t)   // shown to user
    ];
}

// get booked times (Pending or Confirmed)
$stmt = $conn->prepare("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND status IN ('Pending','Confirmed')");
$stmt->bind_param("is", $doctor_id, $date);
$stmt->execute();
$res = $stmt->get_result();

$booked = [];
while ($row = $res->fetch_assoc()) {
    // appointment_time stored as TIME, e.g., "09:00:00"
    $booked[] = $row['appointment_time'];
}

// prepare response
$response = [];
foreach ($all_slots as $s) {
    $response[] = [
        'time' => $s['time'],
        'label' => $s['label'],
        'available' => !in_array($s['time'], $booked)
    ];
}

echo json_encode($response);

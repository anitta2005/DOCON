<?php
$host = 'localhost';
$db   = 'docon';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_errno) {
    die("DB connection failed: " . $conn->connect_error);
}

if (isset($_GET['dept_id'])) {
    $dept_id = intval($_GET['dept_id']);
    $stmt = $conn->prepare("SELECT doctor_id, doctor_name FROM doctors WHERE department_id=? ORDER BY doctor_name ASC");
    $stmt->bind_param("i", $dept_id);
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<option value=''>-- Select Doctor --</option>";
    while ($row = $result->fetch_assoc()) {
        echo "<option value='" . $row['doctor_id'] . "'>" . $row['doctor_name'] . "</option>";
    }
}
?>

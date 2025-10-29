<?php
session_start();
if (!isset($_SESSION['doctor_logged_in'])) {
    header("Location: doctor_login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "docon");
$doctor_id = $_SESSION['doctor_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $doctor_name = $_POST['doctor_name'];
    $specialization = $_POST['specialization'];
    $qualification = $_POST['qualification'];
    $bio = $_POST['bio'];
    $email = $_POST['email'];

    $sql = "UPDATE doctors 
            SET doctor_name=?, specialization=?, qualification=?, bio=?, email=?
            WHERE doctor_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $doctor_name, $specialization, $qualification, $bio, $email, $doctor_id);
    $stmt->execute();

    echo "Profile updated successfully!";
}

// Fetch doctor profile
$sql = "SELECT * FROM doctors WHERE doctor_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
?>
<form method="post">
    Name: <input type="text" name="doctor_name" value="<?php echo $doctor['doctor_name']; ?>"><br>
    Email: <input type="email" name="email" value="<?php echo $doctor['email']; ?>"><br>
    Specialization: <input type="text" name="specialization" value="<?php echo $doctor['specialization']; ?>"><br>
    Qualification: <input type="text" name="qualification" value="<?php echo $doctor['qualification']; ?>"><br>
    Bio: <textarea name="bio"><?php echo $doctor['bio']; ?></textarea><br>
    <button type="submit">Update</button>
</form>

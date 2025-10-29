<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Make sure PHPMailer is installed with Composer

// DB connection
$host = "localhost"; 
$user = "root"; 
$pass = ""; 
$db   = "docon";
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// ✅ Find appointments within next 1 hour that have not been reminded
$sql = "
    SELECT appointment_id, patient_name, email, appointment_date, appointment_time
    FROM appointments
    WHERE reminder_sent = 0
      AND TIMESTAMP(appointment_date, appointment_time) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 HOUR)
";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $mail = new PHPMailer(true);

    try {
        // SMTP config
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'anitta50020704@gmail.com'; // 🔹 your Gmail
        $mail->Password   = 'kcyfxzjdmtcjxldf';   // 🔹 Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Sender & recipient
        $mail->setFrom('anitta50020704@gmail.com', 'Hospital Admin');
        $mail->addAddress($row['email'], $row['patient_name']);

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Appointment Reminder";
        $mail->Body    = "Dear {$row['patient_name']},<br><br>
                          This is a reminder that you have an appointment on 
                          <b>{$row['appointment_date']}</b> at <b>{$row['appointment_time']}</b>.<br><br>
                          Regards,<br>Hospital Team";

        $mail->send();

        // ✅ Update DB after sending
        $update = $conn->prepare("UPDATE appointments SET reminder_sent = 1, updated_at = NOW() WHERE appointment_id = ?");
        $update->bind_param("i", $row['appointment_id']);
        $update->execute();

        echo "Reminder sent to: {$row['patient_name']} ({$row['email']})<br>";

    } catch (Exception $e) {
        echo "Failed to send to {$row['email']}. Error: {$mail->ErrorInfo}<br>";
    }
}

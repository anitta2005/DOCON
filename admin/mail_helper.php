<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // PHPMailer

function sendAppointmentMail($toEmail, $patientName, $status, $appointmentDate, $appointmentTime, $doctorName) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Change if using another SMTP
        $mail->SMTPAuth   = true;
        $mail->Username   = 'anitta50020704@gmail.com'; // Your email
        $mail->Password   = 'kcyfxzjdmtcjxldf';    // App Password (not normal password)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('anitta50020704@gmail.com', 'Hospital Admin');
        $mail->addAddress($toEmail, $patientName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Appointment " . ucfirst($status);

        $statusMessage = ($status == "confirmed") 
            ? "✅ Your appointment has been confirmed." 
            : "❌ Unfortunately, your appointment has been cancelled.";

        $mail->Body = "
            <h2>Appointment Update</h2>
            <p>Dear <strong>{$patientName}</strong>,</p>
            <p>{$statusMessage}</p>
            <p><strong>Details:</strong></p>
            <ul>
                <li>Date: {$appointmentDate}</li>
                <li>Time: {$appointmentTime}</li>
                <li>Doctor: Dr. {$doctorName}</li>
            </ul>
            <p>Thank you for choosing our hospital.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

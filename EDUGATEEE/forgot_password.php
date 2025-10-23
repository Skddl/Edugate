<?php
include("db.php");
date_default_timezone_set('Asia/Manila'); // ✅ Ensure correct local time

require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);

    // Check if email exists in users table
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'student' LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Generate token and expiration
        $token = bin2hex(random_bytes(50));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Delete any old reset tokens for this email
        $del = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $del->bind_param("s", $email);
        $del->execute();

        // Insert new reset record
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $token, $expires_at);
        $stmt->execute();

        // Generate reset link (note: no /EDUGATEEE/ anymore)
        $resetLink = "http://localhost/Thesisbago/EDUGATEEE/reset_password.php?token=" . $token;

        // Send email using PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'adrian.jhelooo@gmail.com'; // 🔸 replace with your sender email
            $mail->Password = 'ehko brhw zqjx fvjt';     // 🔸 use Gmail App Password
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('adrian.jhelooo@gmail.com', 'MGMS Portal');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request';
            $mail->Body = "
                <h3>Password Reset Request</h3>
                <p>We received a request to reset your password. Click the link below to reset it:</p>
                <p><a href='$resetLink'>$resetLink</a></p>
                <p>This link will expire in 1 hour.</p>
                <p>If you didn’t request this, please ignore this email.</p>
            ";

            $mail->send();

            // ✅ Return simple text for AJAX
            echo "success";
        } catch (Exception $e) {
            // Return mailer error info for debugging (optional)
            echo "error";
        }
    } else {
        echo "notfound";
    }
}
?>
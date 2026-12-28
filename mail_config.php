<?php
// mail_config.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';   // ← this line (near top)

function send_otp_email($to_email, $to_name, $otp) {
    $mail = new PHPMailer(true);

    try {
        // SMTP settings (Gmail example)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'yourgmail@gmail.com';
        $mail->Password   = 'your_app_password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('yourgmail@gmail.com', 'GamePoint');
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = 'GamePoint - Your OTP Code';
        $mail->Body    = "
            <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:20px;background:#0a0e1a;color:#fff;border-radius:12px;'>
              <h2 style='color:#00e5ff;'>GamePoint Verification</h2>
              <p>Hello <strong>" . htmlspecialchars($to_name) . "</strong>,</p>
              <p>Your OTP code is:</p>
              <div style='font-size:32px;font-weight:bold;letter-spacing:8px;color:#00e5ff;padding:16px 0;'>$otp</div>
              <p style='color:#94a3b8;'>This code expires in <strong>10 minutes</strong>.</p>
              <p style='color:#64748b;font-size:13px;'>If you didn't request this, ignore this email.</p>
            </div>
        ";
        $mail->AltBody = "Your GamePoint OTP is: $otp (valid for 10 minutes)";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
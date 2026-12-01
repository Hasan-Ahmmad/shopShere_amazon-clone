
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// LOAD PHPMailer FILES
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

// LOAD SMTP CONFIGURATION
require_once __DIR__ . '/../config/mail.php';


// SEND OTP EMAIL
function sendOtpEmail(string $recipientEmail, string $otp): bool
{
    $mail = new PHPMailer(true);

    try {

        // SMTP SETTINGS
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;

        // SENDER INFORMATION
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);

        // RECEIVER INFORMATION
        $mail->addAddress($recipientEmail);

        // EMAIL CONTENT
        $mail->isHTML(true);
        $mail->Subject = 'Your ShopSphere Verification Code';

        $mail->Body = "
            <h2>ShopSphere Verification</h2>
            <p>Your verification code is:</p>
            <h1>{$otp}</h1>
            <p>This code will expire in 5 minutes.</p>
            <p>If you did not request this code, ignore this email.</p>
        ";

        $mail->AltBody = "Your ShopSphere verification code is: {$otp}. It expires in 5 minutes.";

        // SEND EMAIL
        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log('ShopSphere email error: ' . $mail->ErrorInfo);

        return false;
    }
}

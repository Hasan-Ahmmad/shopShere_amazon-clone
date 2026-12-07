
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


// LOAD PHPMailer FILES

require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';


// LOAD SMTP CONFIGURATION IF AVAILABLE

$mailConfigFile = __DIR__ . '/../config/mail.php';

if (file_exists($mailConfigFile)) {
    require_once $mailConfigFile;
}


// CHECK WHETHER SMTP CONFIGURATION IS AVAILABLE

function isMailConfigured(): bool
{
    return
        defined('SMTP_HOST') &&
        defined('SMTP_USERNAME') &&
        defined('SMTP_PASSWORD') &&
        defined('SMTP_PORT') &&
        defined('MAIL_FROM_EMAIL') &&
        defined('MAIL_FROM_NAME');
}


// SEND OTP EMAIL

function sendOtpEmail(string $recipientEmail, string $otp): bool
{
    if (!isMailConfigured()) {
        error_log('ShopSphere: SMTP configuration is missing.');
        return false;
    }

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

        $mail->AltBody =
            "Your ShopSphere verification code is: {$otp}. It expires in 5 minutes.";

        // SEND EMAIL
        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log('ShopSphere email error: ' . $mail->ErrorInfo);

        return false;
    }
}


// SEND PAYMENT SLIP EMAIL

function sendPaymentSlipEmail(
    string $recipientEmail,
    string $customerName,
    int $orderId,
    string $pdfContent
): bool {

    if (!isMailConfigured()) {
        error_log('ShopSphere: SMTP configuration is missing.');
        return false;
    }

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
        $mail->addAddress($recipientEmail, $customerName);

        // EMAIL CONTENT
        $mail->isHTML(true);
        $mail->Subject = 'ShopSphere - Payment Slip for Order #' . $orderId;

        $mail->Body = "
            <h2>Thank you for shopping with ShopSphere!</h2>

            <p>Hello " . htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8') . ",</p>

            <p>Your order has been placed successfully.</p>

            <p>Your payment slip for Order <strong>#" . $orderId . "</strong>
            is attached to this email as a PDF.</p>

            <p>Thank you for choosing ShopSphere.</p>
        ";

        $mail->AltBody =
            "Hello {$customerName}, your order #{$orderId} has been placed successfully. Your payment slip is attached.";

        // ATTACH PAYMENT SLIP PDF
        $mail->addStringAttachment(
            $pdfContent,
            'ShopSphere-Payment-Slip-' . $orderId . '.pdf',
            'base64',
            'application/pdf'
        );

        // SEND EMAIL
        $mail->send();

        return true;

    } catch (Exception $e) {

        error_log('ShopSphere payment slip email error: ' . $mail->ErrorInfo);

        return false;
    }
}

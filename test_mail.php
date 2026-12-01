
<?php

require __DIR__ . '/includes/mail.php';

// CHANGE THIS TO YOUR OWN EMAIL ADDRESS
$recipient = 'mdhasanahmmad335@gmail.com';

// GENERATE A TEST OTP
$otp = (string) random_int(100000, 999999);

// SEND TEST EMAIL
if (sendOtpEmail($recipient, $otp)) {

    echo "Email sent successfully!";

} else {

    echo "Email sending failed. Check the PHP error log.";
}

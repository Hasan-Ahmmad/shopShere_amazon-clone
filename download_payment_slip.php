
<?php

require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/payment_slip.php';

// CHECK WHETHER THE USER IS LOGGED IN
require_login();

// GET ORDER ID
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    http_response_code(400);
    exit('Invalid order ID.');
}

try {

    // GENERATE PAYMENT SLIP PDF
    $pdfContent = generatePaymentSlipPdf(
        $pdo,
        $orderId,
        (int) current_user()['id']
    );

    // DOWNLOAD PDF
    $filename = 'ShopSphere-Payment-Slip-' . $orderId . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdfContent));

    echo $pdfContent;
    exit;

} catch (RuntimeException $e) {

    http_response_code(404);
    exit($e->getMessage());

}


<?php

// LOAD DOMPDF
require_once __DIR__ . '/../dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;


// GENERATE PAYMENT SLIP PDF
function generatePaymentSlipPdf(
    PDO $pdo,
    int $orderId,
    int $userId
): string {

    // GET ORDER DETAILS
    $stmt = $pdo->prepare(
        'SELECT
            o.id,
            o.total_amount,
            o.shipping_address,
            o.payment_method,
            o.created_at,
            u.name,
            u.email
         FROM orders o
         JOIN users u ON u.id = o.user_id
         WHERE o.id = ? AND o.user_id = ?'
    );

    $stmt->execute([$orderId, $userId]);

    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }


    // GET ORDER ITEMS
    $stmt = $pdo->prepare(
        'SELECT product_name, quantity, unit_price
         FROM order_items
         WHERE order_id = ?'
    );

    $stmt->execute([$orderId]);

    $items = $stmt->fetchAll();

    if (!$items) {
        throw new RuntimeException('No order items found.');
    }


    // ESCAPE HTML OUTPUT
    $escape = function ($value): string {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    };


    // CREATE PRODUCT TABLE ROWS
    $productRows = '';

    foreach ($items as $item) {

        $subtotal = (float) $item['unit_price'] *
                    (int) $item['quantity'];

        $productRows .= '
            <tr>
                <td>' . $escape($item['product_name']) . '</td>
                <td>' . (int) $item['quantity'] . '</td>
                <td>৳' . number_format((float) $item['unit_price'], 2) . '</td>
                <td>৳' . number_format($subtotal, 2) . '</td>
            </tr>
        ';
    }


    // FORMAT ORDER DATE
    $orderDate = date(
        'd M Y, h:i A',
        strtotime($order['created_at'])
    );


    // CREATE PDF HTML
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">

        <style>
            body {
                font-family: DejaVu Sans, sans-serif;
                color: #333;
                font-size: 12px;
            }

            .header {
                background: #226eba;
                color: white;
                padding: 20px;
            }

            .header h1 {
                margin: 0;
            }

            .section {
                margin-top: 25px;
            }

            .details {
                width: 100%;
                border-collapse: collapse;
            }

            .details td {
                padding: 7px;
            }

            .products {
                width: 100%;
                border-collapse: collapse;
                margin-top: 15px;
            }

            .products th {
                background: #226eba;
                color: white;
            }

            .products th,
            .products td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
            }

            .total {
                margin-top: 20px;
                text-align: right;
                font-size: 18px;
                font-weight: bold;
                color: #226eba;
            }

            .footer {
                margin-top: 40px;
                text-align: center;
                color: #777;
            }
        </style>
    </head>

    <body>

        <div class="header">
            <h1>ShopSphere</h1>
            <p>ORDER PAYMENT SLIP</p>
        </div>

        <div class="section">
            <h3>Order Information</h3>

            <table class="details">
                <tr>
                    <td><strong>Order ID:</strong></td>
                    <td>#' . (int) $order['id'] . '</td>
                </tr>

                <tr>
                    <td><strong>Order Date:</strong></td>
                    <td>' . $escape($orderDate) . '</td>
                </tr>

                <tr>
                    <td><strong>Payment Method:</strong></td>
                    <td>' . $escape($order['payment_method']) . '</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <h3>Customer Information</h3>

            <table class="details">
                <tr>
                    <td><strong>Name:</strong></td>
                    <td>' . $escape($order['name']) . '</td>
                </tr>

                <tr>
                    <td><strong>Email:</strong></td>
                    <td>' . $escape($order['email']) . '</td>
                </tr>

                <tr>
                    <td><strong>Shipping Address:</strong></td>
                    <td>' . nl2br($escape($order['shipping_address'])) . '</td>
                </tr>
            </table>
        </div>

        <div class="section">
            <h3>Purchased Products</h3>

            <table class="products">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    ' . $productRows . '
                </tbody>
            </table>
        </div>

        <div class="total">
            Total Amount: ৳' . number_format((float) $order['total_amount'], 2) . '
        </div>

        <div class="footer">
            <p>Thank you for shopping with ShopSphere!</p>
            <p>This document is generated electronically.</p>
        </div>

    </body>
    </html>
    ';


    // GENERATE PDF
    $options = new Options();
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();


    // RETURN PDF CONTENT
    return $dompdf->output();
}

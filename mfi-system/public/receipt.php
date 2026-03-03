<?php
/**
 * Printable payment receipt (HTML). Use browser Print → Save as PDF for PDF.
 * ?id= payment_id
 */
require_once __DIR__ . '/../web_app/config/config.php';
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    die('Invalid receipt.');
}

require_once __DIR__ . '/../web_app/models/Payment.php';
$database = new Database();
$db = $database->getConnection();
$payment = new Payment($db);
$receipt = $payment->getById($id);
if (!$receipt) {
    die('Payment not found.');
}

$receiptDate = formatDate($receipt['payment_date']);
$amount = formatCurrency($receipt['amount']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt <?php echo htmlspecialchars($receipt['receipt_number'] ?? $receipt['payment_number']); ?></title>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
    <style>
        body { font-family: sans-serif; max-width: 400px; margin: 40px auto; padding: 20px; }
        .receipt { border: 2px solid #333; padding: 24px; }
        h1 { margin: 0 0 8px; font-size: 1.25rem; }
        .meta { color: #666; font-size: 0.9rem; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px 0; border-bottom: 1px solid #eee; }
        td:first-child { color: #666; }
        .total { font-size: 1.25rem; font-weight: bold; margin-top: 16px; }
        .print-btn { margin-top: 20px; padding: 10px 20px; background: #4a6cf7; color: white; border: none; border-radius: 6px; cursor: pointer; }
        @media print { .print-btn { display: none; } }
    </style>
</head>
<body>
    <div class="receipt">
        <h1><?php echo htmlspecialchars(APP_NAME); ?></h1>
        <p class="meta">Payment Receipt</p>
        <table>
            <tr><td>Receipt No.</td><td><?php echo htmlspecialchars($receipt['receipt_number'] ?? $receipt['payment_number']); ?></td></tr>
            <tr><td>Payment No.</td><td><?php echo htmlspecialchars($receipt['payment_number']); ?></td></tr>
            <tr><td>Loan No.</td><td><?php echo htmlspecialchars($receipt['loan_number']); ?></td></tr>
            <tr><td>Client</td><td><?php echo htmlspecialchars($receipt['first_name'] . ' ' . $receipt['last_name']); ?></td></tr>
            <tr><td>Date</td><td><?php echo $receiptDate; ?></td></tr>
            <tr><td>Method</td><td><?php echo ucfirst(str_replace('_', ' ', $receipt['payment_method'] ?? 'cash')); ?></td></tr>
            <?php if (!empty($receipt['reference_number'])): ?>
            <tr><td>Reference</td><td><?php echo htmlspecialchars($receipt['reference_number']); ?></td></tr>
            <?php endif; ?>
            <tr><td>Amount</td><td class="total"><?php echo $amount; ?></td></tr>
        </table>
        <p style="margin-top: 24px; font-size: 0.85rem; color: #666;">Thank you for your payment.</p>
    </div>
    <button type="button" class="print-btn" onclick="window.print();">Print / Save as PDF</button>
</body>
</html>

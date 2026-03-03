<?php
/**
 * Payment receipt for client portal. Only shows receipts for the logged-in client's payments.
 * ?id= payment_id
 */
require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    redirectCustomer('index.php');
}
if (mustActivateAccount()) {
    redirectCustomer('activate.php');
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    $_SESSION['receipt_error'] = 'Invalid receipt.';
    redirectCustomer('payments.php');
}

require_once __DIR__ . '/../web_app/models/Payment.php';
require_once __DIR__ . '/../web_app/models/Loan.php';
$database = new Database();
$db = $database->getConnection();
$paymentModel = new Payment($db);
$loanModel = new Loan($db);

$receipt = $paymentModel->getById($id);
if (!$receipt) {
    $_SESSION['receipt_error'] = 'Payment not found.';
    redirectCustomer('payments.php');
}

$loan = $loanModel->getById($receipt['loan_id']);
if (!$loan || (int)$loan['client_id'] !== (int)getClientId()) {
    $_SESSION['receipt_error'] = 'You can only view receipts for your own payments.';
    redirectCustomer('payments.php');
}

$receiptDate = formatDate($receipt['payment_date']);
$amount = formatCurrency($receipt['amount']);
$receiptNo = htmlspecialchars($receipt['receipt_number'] ?? $receipt['payment_number']);
$clientName = htmlspecialchars(trim($receipt['first_name'] . ' ' . $receipt['last_name']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?php echo $receiptNo; ?></title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <style>
        body { font-family: sans-serif; max-width: 420px; margin: 40px auto; padding: 20px; }
        .receipt { border: 2px solid #333; padding: 24px; }
        h1 { margin: 0 0 8px; font-size: 1.25rem; }
        .meta { color: #666; font-size: 0.9rem; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px 0; border-bottom: 1px solid #eee; }
        td:first-child { color: #666; }
        .total { font-size: 1.25rem; font-weight: bold; margin-top: 16px; }
        .actions { margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
        .btn { padding: 10px 20px; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 1rem; border: none; }
        .btn-print { background: #4a6cf7; color: white; }
        .btn-back { background: #e9ecef; color: #333; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <div class="receipt">
        <h1><?php echo htmlspecialchars(APP_NAME); ?></h1>
        <p class="meta">Payment Receipt</p>
        <table>
            <tr><td>Receipt No.</td><td><?php echo $receiptNo; ?></td></tr>
            <tr><td>Payment No.</td><td><?php echo htmlspecialchars($receipt['payment_number']); ?></td></tr>
            <tr><td>Loan No.</td><td><?php echo htmlspecialchars($receipt['loan_number']); ?></td></tr>
            <tr><td>Client</td><td><?php echo $clientName; ?></td></tr>
            <tr><td>Date</td><td><?php echo $receiptDate; ?></td></tr>
            <tr><td>Method</td><td><?php echo ucfirst(str_replace('_', ' ', $receipt['payment_method'] ?? 'cash')); ?></td></tr>
            <?php if (!empty($receipt['reference_number'])): ?>
            <tr><td>Reference</td><td><?php echo htmlspecialchars($receipt['reference_number']); ?></td></tr>
            <?php endif; ?>
            <tr><td>Amount</td><td class="total"><?php echo $amount; ?></td></tr>
        </table>
        <p style="margin-top: 24px; font-size: 0.85rem; color: #666;">Thank you for your payment.</p>
    </div>
    <div class="actions">
        <button type="button" class="btn btn-print" onclick="window.print();">Print / Save as PDF</button>
        <a href="#" class="btn btn-back" id="backToPaymentsLink">Back to Payments</a>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../public/assets/js/popups.js"></script>
    <script>
        document.getElementById('backToPaymentsLink').addEventListener('click', function(e) {
            e.preventDefault();
            swalConfirm('Are you sure you want to leave this page?').then(function(ok) { if (ok) location.href = 'payments.php'; });
        });
    </script>
</body>
</html>

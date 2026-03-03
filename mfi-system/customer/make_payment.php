<?php
header('Content-Type: application/json');

require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in.']);
    exit;
}

require_once __DIR__ . '/../web_app/models/Loan.php';
require_once __DIR__ . '/../web_app/models/Payment.php';

$loan_id = (int)($_POST['loan_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);
$method = trim($_POST['payment_method'] ?? 'cash');
$ref = trim($_POST['reference_number'] ?? '');
$idempotencyKey = trim($_POST['idempotency_key'] ?? '');

if ($loan_id < 1 || $amount < 0.01) {
    echo json_encode(['success' => false, 'message' => 'Please select a loan and enter amount.']);
    exit;
}

$database = new Database();
$db = $database->getConnection();
$loanModel = new Loan($db);
$paymentModel = new Payment($db);
$loan = $loanModel->getById($loan_id);

if (!$loan || (int)$loan['client_id'] !== (int)getClientId()) {
    echo json_encode(['success' => false, 'message' => 'Invalid loan.']);
    exit;
}

if ($loan['status'] !== 'disbursed') {
    echo json_encode(['success' => false, 'message' => 'Payments can only be made for disbursed loans.']);
    exit;
}
$totalAmount = (float)$loan['total_amount'];
$totalPaid = (float)($paymentModel->getTotalPaidByLoanIds([$loan_id])[$loan_id] ?? 0);
$balanceDue = max(0, $totalAmount - $totalPaid);
if ($amount > $balanceDue) {
    echo json_encode(['success' => false, 'message' => 'Payment amount cannot exceed balance due (' . number_format($balanceDue, 2) . ').']);
    exit;
}

$allowedMethods = ['cash', 'check', 'bank_transfer', 'mobile_money'];
if (!in_array($method, $allowedMethods)) {
    $method = 'cash';
}
if (in_array($method, ['bank_transfer', 'mobile_money', 'check'], true) && $ref === '') {
    echo json_encode(['success' => false, 'message' => 'Reference number is required for this payment method.']);
    exit;
}
if ($idempotencyKey === '') {
    echo json_encode(['success' => false, 'message' => 'Request expired. Please try again.']);
    exit;
}

$data = [
    'loan_id' => $loan_id,
    'amount' => $amount,
    'principal_portion' => 0,
    'interest_portion' => 0,
    'penalty_amount' => 0,
    'payment_date' => date('Y-m-d'),
    'payment_method' => $method,
    'reference_number' => $ref !== '' ? $ref : null,
    'idempotency_key' => $idempotencyKey,
    'received_by' => null,
    'notes' => 'Payment from client portal'
];

$ok = $paymentModel->create($data);
if ($ok && !$paymentModel->lastCreateWasDuplicate) {
    require_once __DIR__ . '/../web_app/config/config.php';
    $paymentId = (int)($paymentModel->lastCreatedPaymentId ?? 0);
    auditLog($db, 'OLTE_PAYMENT', 'payment', $paymentId, 'Client portal - Loan ' . $loan_id . ' Amount ' . $amount);
}
$msg = 'Failed to record payment.';
if ($ok) {
    $msg = $paymentModel->lastCreateWasDuplicate ? 'Payment already recorded.' : 'Payment recorded successfully.';
}
echo json_encode(['success' => $ok, 'message' => $msg]);
exit;

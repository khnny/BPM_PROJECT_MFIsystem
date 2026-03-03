<?php
header('Content-Type: application/json');

require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in.']);
    exit;
}

require_once __DIR__ . '/../web_app/models/Loan.php';
require_once __DIR__ . '/../web_app/models/LoanProduct.php';

$product_id = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
$principal = (float)($_POST['principal_amount'] ?? 0);
$term = (int)($_POST['term_months'] ?? 0);
$interest_rate = !empty($_POST['interest_rate']) ? (float)$_POST['interest_rate'] : DEFAULT_INTEREST_RATE;
$purpose = trim($_POST['purpose'] ?? '');

$database = new Database();
$db = $database->getConnection();

$min_amount = MIN_LOAN_AMOUNT;
$max_amount = MAX_LOAN_AMOUNT;
if ($product_id) {
    $loanProduct = new LoanProduct($db);
    $product = $loanProduct->getById($product_id);
    if ($product && $product['status'] === 'active') {
        $min_amount = (float)$product['min_amount'];
        $max_amount = (float)$product['max_amount'];
    }
}

if ($principal < $min_amount || $principal > $max_amount) {
    echo json_encode(['success' => false, 'message' => 'Amount must be between ' . number_format($min_amount) . ' and ' . number_format($max_amount) . '.']);
    exit;
}
if ($term < 1 || $term > 60) {
    echo json_encode(['success' => false, 'message' => 'Term must be 1–60 months.']);
    exit;
}

$loanModel = new Loan($db);

$eligibility = $loanModel->checkEligibility(getClientId(), $principal, $term, $interest_rate);
if (!($eligibility['eligible'] ?? false)) {
    echo json_encode(['success' => false, 'message' => $eligibility['reason'] ?? 'You are not eligible to apply at this time.']);
    exit;
}

$data = [
    'client_id' => getClientId(),
    'product_id' => $product_id,
    'principal_amount' => $principal,
    'interest_rate' => $interest_rate,
    'term_months' => $term,
    'purpose' => $purpose ?: null,
    'approved_by' => null
];

$ok = $loanModel->create($data);
if ($ok) {
    require_once __DIR__ . '/../web_app/config/config.php';
    $loanId = (int) $db->lastInsertId();
    $row = $db->query("SELECT loan_number FROM loans WHERE id = " . $loanId)->fetch(PDO::FETCH_ASSOC);
    auditLog($db, 'OLTE_LOAN_CREATE', 'loan', $loanId, 'Client portal - ' . ($row['loan_number'] ?? 'LN-' . $loanId));
}
echo json_encode(['success' => $ok, 'message' => $ok ? 'Loan application submitted. We will review it shortly.' : 'Failed to submit application.']);
exit;

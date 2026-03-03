<?php
class Payment {
    private $conn;
    private $table = 'payments';
    public $lastCreateWasDuplicate = false;
    public $lastCreatedPaymentId = null;
    public $lastCreatedReceiptNumber = null;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function generatePaymentNumber() {
        $query = "SELECT MAX(CAST(SUBSTRING(payment_number, 5) AS UNSIGNED)) as max_num FROM {$this->table}";
        $stmt = $this->conn->query($query);
        $result = $stmt->fetch();
        $nextNum = ($result['max_num'] ?? 0) + 1;
        return 'PAY-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }

    public function generateReceiptNumber() {
        return 'RCT-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function create($data) {
        $this->lastCreateWasDuplicate = false;
        $this->lastCreatedPaymentId = null;
        $this->lastCreatedReceiptNumber = null;

        $idempotencyKeyRaw = trim((string)($data['idempotency_key'] ?? ''));
        $idempotencyKey = $idempotencyKeyRaw !== '' ? $idempotencyKeyRaw : null;

        $payment_number = $this->generatePaymentNumber();
        $receipt_number = $this->generateReceiptNumber();
        $amount = (float) $data['amount'];
        $loanId = (int) $data['loan_id'];
        $paymentDate = $data['payment_date'] ?? date('Y-m-d');
        $referenceRaw = trim((string)($data['reference_number'] ?? ''));
        $referenceNumber = $referenceRaw !== '' ? $referenceRaw : null;

        try {
            $this->conn->beginTransaction();
            $query = "INSERT INTO {$this->table} 
                      (payment_number, receipt_number, idempotency_key, loan_id, amount, principal_portion, interest_portion, penalty_amount, payment_date, payment_method, reference_number, status, received_by, notes) 
                      VALUES (:payment_num, :receipt_num, :idempotency_key, :loan_id, :amount, :principal, :interest, :penalty, :date, :method, :ref, 'completed', :received_by, :notes)";
            $stmt = $this->conn->prepare($query);
            $result = false;
            try {
                $result = $stmt->execute([
                    ':payment_num' => $payment_number,
                    ':receipt_num' => $receipt_number,
                    ':idempotency_key' => $idempotencyKey,
                    ':loan_id' => $loanId,
                    ':amount' => $amount,
                    ':principal' => $data['principal_portion'] ?? 0,
                    ':interest' => $data['interest_portion'] ?? 0,
                    ':penalty' => $data['penalty_amount'] ?? 0,
                    ':date' => $paymentDate,
                    ':method' => $data['payment_method'] ?? 'cash',
                    ':ref' => $referenceNumber,
                    ':received_by' => $data['received_by'],
                    ':notes' => $data['notes'] ?? ''
                ]);
            } catch (PDOException $e) {
                $isDuplicate = ((string)$e->getCode() === '23000' || (int)($e->errorInfo[1] ?? 0) === 1062);
                $looksLikeIdempotencyDup = $idempotencyKey !== null && (stripos($e->getMessage(), 'idempotency') !== false || stripos($e->getMessage(), 'uniq_payment_idempotency') !== false);
                if ($isDuplicate && $looksLikeIdempotencyDup) {
                    if ($this->conn->inTransaction()) {
                        $this->conn->rollBack();
                    }
                    $this->lastCreateWasDuplicate = true;
                    $get = $this->conn->prepare("SELECT id, receipt_number FROM {$this->table} WHERE idempotency_key = :k LIMIT 1");
                    $get->execute([':k' => $idempotencyKey]);
                    $row = $get->fetch(PDO::FETCH_ASSOC) ?: null;
                    if ($row) {
                        $this->lastCreatedPaymentId = (int)($row['id'] ?? 0) ?: null;
                        $this->lastCreatedReceiptNumber = $row['receipt_number'] ?? null;
                    }
                    return true;
                }
                throw $e;
            }
            if (!$result) {
                $this->conn->rollBack();
                return false;
            }
            $this->lastCreatedPaymentId = (int)$this->conn->lastInsertId();
            $this->lastCreatedReceiptNumber = $receipt_number;
            $this->allocatePaymentToSchedules($loanId, $amount, $paymentDate);
            $this->updateLoanStatus($loanId);
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /** Allocate payment amount to loan_schedules (oldest unpaid/partial first). Updates paid_amount, paid_date, status. */
    private function allocatePaymentToSchedules($loanId, $amount, $paymentDate) {
        $remaining = (float) $amount;
        if ($remaining <= 0) return;
        $stmt = $this->conn->prepare("SELECT id, total_due, COALESCE(paid_amount, 0) as paid_amount FROM loan_schedules WHERE loan_id = :loan_id ORDER BY installment_number ASC");
        $stmt->execute([':loan_id' => $loanId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $updateStmt = $this->conn->prepare("UPDATE loan_schedules SET paid_amount = :paid_amount, paid_date = COALESCE(paid_date, :paid_date), status = :status WHERE id = :id");
        foreach ($rows as $row) {
            if ($remaining <= 0) break;
            $totalDue = (float) $row['total_due'];
            $paidAmt = (float) $row['paid_amount'];
            $dueRemaining = $totalDue - $paidAmt;
            if ($dueRemaining <= 0) continue;
            $apply = min($remaining, $dueRemaining);
            $newPaid = $paidAmt + $apply;
            $status = $newPaid >= $totalDue ? 'paid' : 'partial';
            $updateStmt->execute([
                ':paid_amount' => $newPaid,
                ':paid_date' => $paymentDate,
                ':status' => $status,
                ':id' => $row['id']
            ]);
            $remaining -= $apply;
        }
    }

    private function updateLoanStatus($loanId) {
        $query = "SELECT SUM(amount) as paid FROM {$this->table} WHERE loan_id = :loan_id AND status = 'completed'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':loan_id' => $loanId]);
        $paid = $stmt->fetch()['paid'] ?? 0;

        $query = "SELECT total_amount FROM loans WHERE id = :loan_id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':loan_id' => $loanId]);
        $total = $stmt->fetch()['total_amount'] ?? 0;

        if ($paid >= $total) {
            $query = "UPDATE loans SET status = 'completed' WHERE id = :loan_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':loan_id' => $loanId]);
        }
    }

    public function getAll($search = '', $page = 1, $perPage = 10, $createdBy = null) {
        $conditions = [];
        $params = [];
        if ($search) {
            $conditions[] = "(p.payment_number LIKE :search OR p.receipt_number LIKE :search2 OR c.first_name LIKE :search3 OR c.last_name LIKE :search4)";
            $s = "%{$search}%";
            $params[':search'] = $s;
            $params[':search2'] = $s;
            $params[':search3'] = $s;
            $params[':search4'] = $s;
        }
        if ($createdBy !== null && $createdBy > 0) {
            $conditions[] = "c.created_by = :created_by";
            $params[':created_by'] = (int) $createdBy;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $offset = ($page - 1) * $perPage;
        $query = "SELECT p.*, l.loan_number, c.client_code, c.first_name, c.last_name FROM {$this->table} p LEFT JOIN loans l ON p.loan_id = l.id LEFT JOIN clients c ON l.client_id = c.id {$where} ORDER BY p.payment_date DESC, p.created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCount($search = '', $createdBy = null) {
        $conditions = [];
        $params = [];
        if ($search) {
            $conditions[] = "(p.payment_number LIKE :search OR c.first_name LIKE :search2)";
            $s = "%{$search}%";
            $params[':search'] = $s;
            $params[':search2'] = $s;
        }
        if ($createdBy !== null && $createdBy > 0) {
            $conditions[] = "c.created_by = :created_by";
            $params[':created_by'] = (int) $createdBy;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $query = "SELECT COUNT(*) as total FROM {$this->table} p LEFT JOIN loans l ON p.loan_id = l.id LEFT JOIN clients c ON l.client_id = c.id {$where}";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getById($id) {
        $query = "SELECT p.*, l.loan_number, c.client_code, c.first_name, c.last_name FROM {$this->table} p LEFT JOIN loans l ON p.loan_id = l.id LEFT JOIN clients c ON l.client_id = c.id WHERE p.id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getDailyCollection($date = '') {
        $date = $date ?? date('Y-m-d');
        $query = "SELECT p.*, l.loan_number, c.first_name, c.last_name FROM {$this->table} p LEFT JOIN loans l ON p.loan_id = l.id LEFT JOIN clients c ON l.client_id = c.id WHERE p.payment_date = :date AND p.status = 'completed' ORDER BY p.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':date' => $date]);
        return $stmt->fetchAll();
    }

    public function getStatistics() {
        $query = "SELECT COUNT(*) as total_payments, SUM(amount) as total_amount, SUM(interest_portion) as total_interest FROM {$this->table} WHERE status = 'completed'";
        $stmt = $this->conn->query($query);
        return $stmt->fetch();
    }

    /** Get all payments for a client (via their loans) - for customer portal */
    public function getPaymentsByClientId($client_id) {
        $query = "SELECT p.*, l.loan_number FROM {$this->table} p
                  INNER JOIN loans l ON p.loan_id = l.id
                  WHERE l.client_id = :client_id
                  ORDER BY p.payment_date DESC, p.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':client_id' => $client_id]);
        return $stmt->fetchAll();
    }

    /** Get total amount paid per loan (for customer portal loan details). Returns [loan_id => total_paid]. */
    public function getTotalPaidByLoanIds(array $loanIds) {
        if (empty($loanIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($loanIds), '?'));
        $query = "SELECT loan_id, COALESCE(SUM(amount), 0) AS total_paid FROM {$this->table} WHERE loan_id IN ($placeholders) AND status = 'completed' GROUP BY loan_id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute(array_values($loanIds));
        $result = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $result[(int)$row['loan_id']] = (float)$row['total_paid'];
        }
        return $result;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    $payment = new Payment($db);

    if ($_POST['action'] === 'create') {
        $_POST['loan_id'] = (int)$_POST['loan_id'];
        $_POST['amount'] = (float)$_POST['amount'];
        $_POST['payment_method'] = trim($_POST['payment_method'] ?? 'cash');
        $_POST['reference_number'] = trim($_POST['reference_number'] ?? '');
        $_POST['idempotency_key'] = trim($_POST['idempotency_key'] ?? '');
        
        if (empty($_POST['loan_id']) || empty($_POST['amount'])) {
            echo json_encode(['success' => false, 'message' => 'Please fill in required fields']);
            exit;
        }
        $loanCheck = $db->prepare("SELECT status, client_id FROM loans WHERE id = ?");
        $loanCheck->execute([$_POST['loan_id']]);
        $loanRow = $loanCheck->fetch();
        if (!$loanRow) {
            echo json_encode(['success' => false, 'message' => 'Loan not found.']);
            exit;
        }
        if ($loanRow['status'] !== 'disbursed') {
            echo json_encode(['success' => false, 'message' => 'Payments can only be recorded for disbursed loans.']);
            exit;
        }
        if (getCreatedByFilter() !== null) {
            $chk = $db->prepare("SELECT c.created_by FROM loans l JOIN clients c ON l.client_id = c.id WHERE l.id = ?");
            $chk->execute([$_POST['loan_id']]);
            $row = $chk->fetch();
            if (!$row || (int)$row['created_by'] !== (int)getUserId()) {
                echo json_encode(['success' => false, 'message' => 'You can only record payments for loans of clients you registered.']);
                exit;
            }
        }

        $allowedMethods = ['cash', 'check', 'bank_transfer', 'mobile_money'];
        if (!in_array($_POST['payment_method'], $allowedMethods, true)) {
            $_POST['payment_method'] = 'cash';
        }
        if (in_array($_POST['payment_method'], ['bank_transfer', 'mobile_money', 'check'], true) && $_POST['reference_number'] === '') {
            echo json_encode(['success' => false, 'message' => 'Reference number is required for this payment method.']);
            exit;
        }
        if ($_POST['idempotency_key'] === '') {
            echo json_encode(['success' => false, 'message' => 'Request expired. Please try again.']);
            exit;
        }

        // Cap amount at current balance due (prevents accidental overpayment).
        $stmt = $db->prepare("SELECT total_amount FROM loans WHERE id = ?");
        $stmt->execute([$_POST['loan_id']]);
        $loanTotal = (float)($stmt->fetch()['total_amount'] ?? 0);
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total_paid FROM payments WHERE loan_id = ? AND status = 'completed'");
        $stmt->execute([$_POST['loan_id']]);
        $alreadyPaid = (float)($stmt->fetch()['total_paid'] ?? 0);
        $balanceDue = max(0, $loanTotal - $alreadyPaid);
        if ((float)$_POST['amount'] > $balanceDue) {
            echo json_encode(['success' => false, 'message' => 'Payment amount cannot exceed balance due (' . number_format($balanceDue, 2) . ').']);
            exit;
        }
        
        $_POST['received_by'] = $_SESSION['user_id'] ?? 1;
        $result = $payment->create($_POST);
        if ($result && !$payment->lastCreateWasDuplicate) {
            $paymentId = (int)($payment->lastCreatedPaymentId ?? 0);
            auditLog($db, 'OLTE_PAYMENT', 'payment', $paymentId, 'Loan ' . (int)$_POST['loan_id'] . ' Amount ' . $_POST['amount']);
        }
        $msg = 'Failed to record payment';
        if ($result) {
            $msg = $payment->lastCreateWasDuplicate ? 'Payment already recorded.' : 'Payment recorded successfully';
        }
        echo json_encode(['success' => $result, 'message' => $msg]);
        exit;
    }
}

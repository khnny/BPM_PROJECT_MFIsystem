<?php
class Loan {
    private $conn;
    private $table = 'loans';

    public function __construct($db) {
        $this->conn = $db;
    }

    /** Format: LN-YYYYMMDD-NNNN. Sequence is the 4-digit part after the second dash (position 13). */
    public function generateLoanNumber() {
        $prefix = 'LN-' . date('Ymd') . '-';
        $query = "SELECT MAX(CAST(SUBSTRING(loan_number, 13) AS UNSIGNED)) as max_num FROM {$this->table} WHERE loan_number LIKE :prefix";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':prefix' => $prefix . '%']);
        $result = $stmt->fetch();
        $nextNum = ($result['max_num'] ?? 0) + 1;
        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function create($data) {
        $interest = ($data['principal_amount'] * $data['interest_rate'] / 100) * ($data['term_months'] / 12);
        $total_amount = $data['principal_amount'] + $interest;
        $monthly_payment = $total_amount / $data['term_months'];
        $maturity_date = date('Y-m-d', strtotime("+{$data['term_months']} months"));
        $product_id = !empty($data['product_id']) ? (int)$data['product_id'] : null;

        $query = "INSERT INTO {$this->table} 
                  (loan_number, client_id, product_id, principal_amount, interest_rate, term_months, total_amount, monthly_payment, purpose, status, application_date, maturity_date, approved_by) 
                  VALUES (:loan_number, :client_id, :product_id, :principal, :rate, :term, :total, :monthly, :purpose, 'pending', :app_date, :maturity, :approved_by)";
        $stmt = $this->conn->prepare($query);
        $params = [
            ':client_id' => $data['client_id'], ':product_id' => $product_id,
            ':principal' => $data['principal_amount'], ':rate' => $data['interest_rate'], ':term' => $data['term_months'],
            ':total' => $total_amount, ':monthly' => $monthly_payment, ':purpose' => $data['purpose'] ?? '',
            ':app_date' => date('Y-m-d'), ':maturity' => $maturity_date, ':approved_by' => $data['approved_by']
        ];

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $loan_number = $this->generateLoanNumber();
            $params[':loan_number'] = $loan_number;
            try {
                $result = $stmt->execute($params);
                if ($result) {
                    $loan_id = $this->conn->lastInsertId();
                    $this->generateSchedule($loan_id, $data['principal_amount'], $data['interest_rate'], $data['term_months'], $total_amount);
                }
                return $result;
            } catch (PDOException $e) {
                if ($e->getCode() == 23000 && strpos($e->getMessage(), 'loan_number') !== false && $attempt < 2) {
                    continue; // duplicate loan_number, retry with new number
                }
                throw $e;
            }
        }
        return false;
    }

    private function generateSchedule($loan_id, $principal, $rate, $months, $total) {
        $balance = $total;
        $monthlyPrincipal = $principal / $months;
        $monthlyInterest = ($principal * $rate / 100) / 12;

        for ($i = 1; $i <= $months; $i++) {
            $dueDate = date('Y-m-d', strtotime("+{$i} months"));
            $balance -= ($monthlyPrincipal + $monthlyInterest);

            $query = "INSERT INTO loan_schedules (loan_id, installment_number, due_date, principal_due, interest_due, total_due, balance) 
                      VALUES (:loan_id, :num, :due, :principal, :interest, :total, :balance)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':loan_id' => $loan_id, ':num' => $i, ':due' => $dueDate,
                ':principal' => $monthlyPrincipal, ':interest' => $monthlyInterest,
                ':total' => $monthlyPrincipal + $monthlyInterest, ':balance' => max(0, $balance)
            ]);
        }
    }

    public function getAll($search = '', $status = '', $page = 1, $perPage = 10, $createdBy = null) {
        $conditions = ['1=1'];
        $params = [];
        if ($search) { $conditions[] = "(l.loan_number LIKE :search OR c.first_name LIKE :search2 OR c.last_name LIKE :search3)"; $params[':search'] = "%{$search}%"; $params[':search2'] = "%{$search}%"; $params[':search3'] = "%{$search}%"; }
        if ($status) { $conditions[] = "l.status = :status"; $params[':status'] = $status; }
        if ($createdBy !== null && $createdBy > 0) { $conditions[] = "c.created_by = :created_by"; $params[':created_by'] = (int) $createdBy; }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $offset = ($page - 1) * $perPage;
        $query = "SELECT l.*, c.client_code, c.first_name, c.last_name, c.phone, c.email FROM {$this->table} l LEFT JOIN clients c ON l.client_id = c.id {$where} ORDER BY l.created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCount($search = '', $status = '', $createdBy = null) {
        $conditions = ['1=1'];
        $params = [];
        if ($search) { $conditions[] = "(l.loan_number LIKE :search OR c.first_name LIKE :search2)"; $params[':search'] = "%{$search}%"; $params[':search2'] = "%{$search}%"; }
        if ($status) { $conditions[] = "l.status = :status"; $params[':status'] = $status; }
        if ($createdBy !== null && $createdBy > 0) { $conditions[] = "c.created_by = :created_by"; $params[':created_by'] = (int) $createdBy; }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $query = "SELECT COUNT(*) as total FROM {$this->table} l LEFT JOIN clients c ON l.client_id = c.id {$where}";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getById($id) {
        $query = "SELECT l.*, c.client_code, c.first_name, c.last_name, c.phone, c.email, c.address FROM {$this->table} l LEFT JOIN clients c ON l.client_id = c.id WHERE l.id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Check if a client is eligible to apply for a new loan. Used by portal and optionally admin.
     * Returns ['eligible' => true] or ['eligible' => false, 'reason' => '...'].
     * Optionally returns ['eligible' => true, 'max_principal' => ...] when income-based max is computed.
     * OLRT: Eligibility is always computed from current DB; no caching.
     * @param int $clientId
     * @param float|null $principal requested loan amount (for income-based affordability check)
     * @param int|null $term_months requested term in months
     * @param float|null $interest_rate interest rate % (default from DEFAULT_INTEREST_RATE)
     */
    public function checkEligibility($clientId, $principal = null, $term_months = null, $interest_rate = null) {
        $clientId = (int) $clientId;
        if ($clientId < 1) {
            return ['eligible' => false, 'reason' => 'Invalid client.'];
        }
        $stmt = $this->conn->prepare("SELECT id, status, monthly_income FROM clients WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $clientId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$client) {
            return ['eligible' => false, 'reason' => 'Client not found.'];
        }
        if (($client['status'] ?? '') !== 'active') {
            return ['eligible' => false, 'reason' => 'Client account is not active. Contact the office.'];
        }

        $income = isset($client['monthly_income']) && $client['monthly_income'] !== null && (float)$client['monthly_income'] > 0
            ? (float) $client['monthly_income'] : null;
        if ($income === null || $income <= 0) {
            return ['eligible' => false, 'reason' => 'Monthly income is required to apply for a loan. Please update your profile with your monthly income.'];
        }

        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM {$this->table} WHERE client_id = :cid AND status = 'disbursed' AND maturity_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $stmt->execute([':cid' => $clientId]);
        if ((int) $stmt->fetch()['c'] > 0) {
            return ['eligible' => false, 'reason' => 'You have an overdue loan (30+ days). Please clear it before applying for a new loan.'];
        }
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM {$this->table} WHERE client_id = :cid AND status = 'pending'");
        $stmt->execute([':cid' => $clientId]);
        if ((int) $stmt->fetch()['c'] > 0) {
            return ['eligible' => false, 'reason' => 'You already have a pending application. Wait for it to be reviewed before applying again.'];
        }
        if (!defined('MAX_ACTIVE_DISBURSED_LOANS_PER_CLIENT')) {
            define('MAX_ACTIVE_DISBURSED_LOANS_PER_CLIENT', 2);
        }
        $maxDisbursed = (int) MAX_ACTIVE_DISBURSED_LOANS_PER_CLIENT;
        $stmt = $this->conn->prepare("SELECT COUNT(*) as c FROM {$this->table} WHERE client_id = :cid AND status = 'disbursed'");
        $stmt->execute([':cid' => $clientId]);
        if ((int) $stmt->fetch()['c'] >= $maxDisbursed) {
            return ['eligible' => false, 'reason' => 'You have the maximum number of active loans. Repay or complete one before applying again.'];
        }

        $ratio = defined('MAX_PAYMENT_TO_INCOME_RATIO') ? (float) MAX_PAYMENT_TO_INCOME_RATIO : 0.4;
        $maxMonthsIncome = defined('MAX_LOAN_TO_INCOME_MONTHS') ? (float) MAX_LOAN_TO_INCOME_MONTHS : 12;
        $maxPrincipalByIncome = $income * $maxMonthsIncome;
        $maxMonthlyPayment = $income * $ratio;

        $existingMonthly = 0;
        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(monthly_payment), 0) as total FROM {$this->table} WHERE client_id = :cid AND status = 'disbursed'");
        $stmt->execute([':cid' => $clientId]);
        $existingMonthly = (float) $stmt->fetch()['total'];

        if ($principal !== null && $principal > 0 && $term_months !== null && $term_months > 0) {
            if ($principal > $maxPrincipalByIncome) {
                return ['eligible' => false, 'reason' => 'Based on your monthly income of ' . number_format($income, 2) . ', the maximum loan amount you can avail is ' . number_format($maxPrincipalByIncome, 2) . ' (up to ' . (int)$maxMonthsIncome . ' months of income). Please reduce the amount.'];
            }
            $rate = $interest_rate !== null && $interest_rate !== '' ? (float) $interest_rate : (defined('DEFAULT_INTEREST_RATE') ? DEFAULT_INTEREST_RATE : 10);
            $interest = ($principal * $rate / 100) * ($term_months / 12);
            $totalAmount = $principal + $interest;
            $newMonthly = $totalAmount / $term_months;
            $totalMonthly = $existingMonthly + $newMonthly;
            if ($totalMonthly > $maxMonthlyPayment) {
                return ['eligible' => false, 'reason' => 'Based on your monthly income of ' . number_format($income, 2) . ', your total loan payments cannot exceed ' . number_format($maxMonthlyPayment, 2) . ' per month. Current obligations: ' . number_format($existingMonthly, 2) . '. Reduce the amount or extend the term.'];
            }
        }

        return ['eligible' => true];
    }

    public function approve($id, $userId) {
        $query = "UPDATE {$this->table} SET status = 'approved', approval_date = :date, approved_by = :user WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id, ':date' => date('Y-m-d'), ':user' => $userId]);
    }

    public function reject($id, $notes) {
        $query = "UPDATE {$this->table} SET status = 'rejected', notes = :notes WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id, ':notes' => $notes]);
    }

    public function disburse($id) {
        $query = "UPDATE {$this->table} SET status = 'disbursed', disbursement_date = :date WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id, ':date' => date('Y-m-d')]);
    }

    public function getSchedule($loanId) {
        $query = "SELECT * FROM loan_schedules WHERE loan_id = :loan_id ORDER BY installment_number";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':loan_id' => $loanId]);
        return $stmt->fetchAll();
    }

    /** Upcoming scheduled payments for a client (disbursed loans only) – for client portal */
    public function getScheduledPaymentsByClientId($client_id, $limit = 15) {
        $query = "SELECT s.id, s.loan_id, s.installment_number, s.due_date, s.total_due, s.paid_amount, s.paid_date, s.status as schedule_status, l.loan_number
                  FROM loan_schedules s
                  JOIN loans l ON s.loan_id = l.id
                  WHERE l.client_id = :client_id AND l.status = 'disbursed'
                  ORDER BY s.due_date ASC
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':client_id', (int) $client_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Get all loans for a client (customer portal) */
    public function getByClientId($client_id) {
        $query = "SELECT l.* FROM {$this->table} l WHERE l.client_id = :client_id ORDER BY l.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':client_id' => $client_id]);
        return $stmt->fetchAll();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_eligibility' && isset($_GET['client_id'])) {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        echo json_encode(['eligible' => false, 'reason' => 'Not logged in.']);
        exit;
    }
    $database = new Database();
    $db = $database->getConnection();
    $loan = new Loan($db);
    $clientId = (int) $_GET['client_id'];
    $principal = isset($_GET['principal_amount']) && $_GET['principal_amount'] !== '' ? (float) $_GET['principal_amount'] : null;
    $termMonths = isset($_GET['term_months']) && $_GET['term_months'] !== '' ? (int) $_GET['term_months'] : null;
    $interestRate = isset($_GET['interest_rate']) && $_GET['interest_rate'] !== '' ? (float) $_GET['interest_rate'] : null;
    echo json_encode($loan->checkEligibility($clientId, $principal, $termMonths, $interestRate));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    $loan = new Loan($db);

    if ($_POST['action'] === 'create') {
        $_POST['client_id'] = (int)$_POST['client_id'];
        $_POST['product_id'] = !empty($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        $_POST['principal_amount'] = (float)$_POST['principal_amount'];
        $_POST['interest_rate'] = (float)$_POST['interest_rate'];
        $_POST['term_months'] = (int)$_POST['term_months'];
        $_POST['purpose'] = isset($_POST['purpose']) ? trim($_POST['purpose']) : '';

        if (empty($_POST['client_id']) || empty($_POST['principal_amount'])) {
            echo json_encode(['success' => false, 'message' => 'Please fill in required fields']);
            exit;
        }
        if (getCreatedByFilter() !== null) {
            $c = $db->prepare("SELECT id FROM clients WHERE id = ? AND created_by = ?");
            $c->execute([$_POST['client_id'], getUserId()]);
            if (!$c->fetch()) {
                echo json_encode(['success' => false, 'message' => 'You can only create loans for clients you registered.']);
                exit;
            }
        }

        $_POST['approved_by'] = getUserId() ?? 1;
        $eligibility = $loan->checkEligibility(
            $_POST['client_id'],
            $_POST['principal_amount'],
            $_POST['term_months'],
            isset($_POST['interest_rate']) && $_POST['interest_rate'] !== '' ? (float)$_POST['interest_rate'] : null
        );
        if (!($eligibility['eligible'] ?? false)) {
            echo json_encode(['success' => false, 'message' => $eligibility['reason'] ?? 'Client is not eligible for this loan.']);
            exit;
        }
        try {
            $result = $loan->create($_POST);
            if ($result) {
                $loanId = (int) $db->lastInsertId();
                $row = $db->query("SELECT loan_number FROM loans WHERE id = " . $loanId)->fetch(PDO::FETCH_ASSOC);
                auditLog($db, 'OLTE_LOAN_CREATE', 'loan', $loanId, $row['loan_number'] ?? 'LN-' . $loanId);
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Loan application submitted' : 'Failed to create loan']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'approve' && isset($_POST['id'])) {
        if (!canApproveLoans()) {
            echo json_encode(['success' => false, 'message' => 'Only managers and admins can approve loans.']);
            exit;
        }
        $id = (int) $_POST['id'];
        $result = $loan->approve($id, $_SESSION['user_id'] ?? 1);
        if ($result) {
            auditLog($db, 'OLTE_LOAN_APPROVE', 'loan', $id, 'Approved');
        }
        echo json_encode(['success' => $result, 'message' => $result ? 'Loan approved' : 'Failed']);
        exit;
    }

    if ($_POST['action'] === 'reject' && isset($_POST['id'])) {
        if (!canApproveLoans()) {
            echo json_encode(['success' => false, 'message' => 'Only managers and admins can reject loans.']);
            exit;
        }
        $id = (int) $_POST['id'];
        $result = $loan->reject($id, $_POST['notes'] ?? '');
        if ($result) {
            auditLog($db, 'OLTE_LOAN_REJECT', 'loan', $id, 'Rejected');
        }
        echo json_encode(['success' => $result, 'message' => $result ? 'Loan rejected' : 'Failed']);
        exit;
    }

    if ($_POST['action'] === 'disburse' && isset($_POST['id'])) {
        if (!canApproveLoans()) {
            echo json_encode(['success' => false, 'message' => 'Only managers and admins can disburse loans.']);
            exit;
        }
        $id = (int) $_POST['id'];
        $result = $loan->disburse($id);
        if ($result) {
            auditLog($db, 'OLTE_LOAN_DISBURSE', 'loan', $id, 'Disbursed');
        }
        echo json_encode(['success' => $result, 'message' => $result ? 'Loan disbursed' : 'Failed']);
        exit;
    }
}

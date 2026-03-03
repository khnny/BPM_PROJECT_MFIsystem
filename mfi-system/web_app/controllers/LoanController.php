<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Loan.php';

class LoanController {
    private $db;
    private $loan;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->loan = new Loan($this->db);
    }

    public function index() {
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $perPage = DEFAULT_PAGE_SIZE;

        $loans = $this->loan->getAll($search, $status, $page, $perPage);
        $total = $this->loan->getCount($search, $status);
        $totalPages = ceil($total / $perPage);

        return [
            'loans' => $loans,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => $totalPages
            ]
        ];
    }

    public function create() {
        $this->loan->client_id = (int)($_POST['client_id'] ?? 0);
        $this->loan->principal_amount = (float)($_POST['principal_amount'] ?? 0);
        $this->loan->interest_rate = (float)($_POST['interest_rate'] ?? DEFAULT_INTEREST_RATE);
        $this->loan->term_months = (int)($_POST['term_months'] ?? 1);
        $this->loan->purpose = sanitize($_POST['purpose'] ?? '');
        $this->loan->status = 'pending';
        $this->loan->approved_by = getUserId();

        if (empty($this->loan->client_id) || empty($this->loan->principal_amount)) {
            return ['success' => false, 'message' => 'Please fill in required fields'];
        }

        if ($this->loan->principal_amount < MIN_LOAN_AMOUNT || $this->loan->principal_amount > MAX_LOAN_AMOUNT) {
            return ['success' => false, 'message' => 'Loan amount must be between ' . formatCurrency(MIN_LOAN_AMOUNT) . ' and ' . formatCurrency(MAX_LOAN_AMOUNT)];
        }

        if ($this->loan->create()) {
            logActivity('CREATE_LOAN', "Created loan: {$this->loan->loan_number}");
            return ['success' => true, 'message' => 'Loan application submitted', 'loan_number' => $this->loan->loan_number];
        }

        return ['success' => false, 'message' => 'Failed to create loan'];
    }

    public function approve($id) {
        $this->loan->id = $id;
        
        if ($this->loan->approve(getUserId())) {
            logActivity('APPROVE_LOAN', "Approved loan ID: {$id}");
            return ['success' => true, 'message' => 'Loan approved successfully'];
        }
        return ['success' => false, 'message' => 'Failed to approve loan'];
    }

    public function reject($id, $notes) {
        $this->loan->id = $id;
        
        if ($this->loan->reject($notes)) {
            logActivity('REJECT_LOAN', "Rejected loan ID: {$id}");
            return ['success' => true, 'message' => 'Loan rejected'];
        }
        return ['success' => false, 'message' => 'Failed to reject loan'];
    }

    public function disburse($id) {
        $this->loan->id = $id;
        
        if ($this->loan->disburse()) {
            logActivity('DISBURSE_LOAN', "Disbursed loan ID: {$id}");
            return ['success' => true, 'message' => 'Loan disbursed successfully'];
        }
        return ['success' => false, 'message' => 'Failed to disburse loan'];
    }

    public function update() {
        $this->loan->id = (int)($_POST['id'] ?? 0);
        $this->loan->client_id = (int)($_POST['client_id'] ?? 0);
        $this->loan->principal_amount = (float)($_POST['principal_amount'] ?? 0);
        $this->loan->interest_rate = (float)($_POST['interest_rate'] ?? DEFAULT_INTEREST_RATE);
        $this->loan->term_months = (int)($_POST['term_months'] ?? 1);
        $this->loan->purpose = sanitize($_POST['purpose'] ?? '');
        $this->loan->notes = sanitize($_POST['notes'] ?? '');

        if (empty($this->loan->id)) {
            return ['success' => false, 'message' => 'Invalid loan data'];
        }

        $existing = $this->loan->getById($this->loan->id);
        if ($existing && $existing['status'] !== 'pending') {
            return ['success' => false, 'message' => 'Cannot update loan that is not in pending status'];
        }

        $this->loan->calculateLoan();
        
        $query = "UPDATE loans SET 
                  client_id = :client_id, principal_amount = :principal_amount,
                  interest_rate = :interest_rate, term_months = :term_months,
                  total_amount = :total_amount, monthly_payment = :monthly_payment,
                  purpose = :purpose, notes = :notes, maturity_date = :maturity_date
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        if ($stmt->execute([
            ':id' => $this->loan->id,
            ':client_id' => $this->loan->client_id,
            ':principal_amount' => $this->loan->principal_amount,
            ':interest_rate' => $this->loan->interest_rate,
            ':term_months' => $this->loan->term_months,
            ':total_amount' => $this->loan->total_amount,
            ':monthly_payment' => $this->loan->monthly_payment,
            ':purpose' => $this->loan->purpose,
            ':notes' => $this->loan->notes,
            ':maturity_date' => $this->loan->maturity_date
        ])) {
            $this->loan->generateSchedule();
            logActivity('UPDATE_LOAN', "Updated loan ID: {$this->loan->id}");
            return ['success' => true, 'message' => 'Loan updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update loan'];
    }

    public function delete($id) {
        $loan = $this->loan->getById($id);
        if ($loan && $loan['status'] !== 'pending') {
            return ['success' => false, 'message' => 'Can only delete pending loans'];
        }

        if ($this->loan->delete($id)) {
            logActivity('DELETE_LOAN', "Deleted loan ID: {$id}");
            return ['success' => true, 'message' => 'Loan deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete loan'];
    }

    public function getById($id) {
        return $this->loan->getById($id);
    }

    public function getSchedule($loanId) {
        return $this->loan->getSchedule($loanId);
    }

    public function getPendingLoans() {
        return $this->loan->getPendingLoans();
    }

    public function getStatistics() {
        return $this->loan->getStatistics();
    }
}

if (isset($_POST['action'])) {
    $controller = new LoanController();
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'create') {
        echo json_encode($controller->create());
        exit;
    }
    
    if ($_POST['action'] === 'update') {
        echo json_encode($controller->update());
        exit;
    }
    
    if ($_POST['action'] === 'approve' && isset($_POST['id'])) {
        echo json_encode($controller->approve($_POST['id']));
        exit;
    }
    
    if ($_POST['action'] === 'reject' && isset($_POST['id'])) {
        echo json_encode($controller->reject($_POST['id'], $_POST['notes'] ?? ''));
        exit;
    }
    
    if ($_POST['action'] === 'disburse' && isset($_POST['id'])) {
        echo json_encode($controller->disburse($_POST['id']));
        exit;
    }
    
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        echo json_encode($controller->delete($_POST['id']));
        exit;
    }
}

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Loan.php';

class PaymentController {
    private $db;
    private $payment;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->payment = new Payment($this->db);
    }

    public function index() {
        $search = $_GET['search'] ?? '';
        $loanId = $_GET['loan_id'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $perPage = DEFAULT_PAGE_SIZE;

        $payments = $this->payment->getAll($search, $loanId, $page, $perPage);
        $total = $this->payment->getCount($search, $loanId);
        $totalPages = ceil($total / $perPage);

        return [
            'payments' => $payments,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => $totalPages
            ]
        ];
    }

    public function create() {
        $this->payment->loan_id = (int)($_POST['loan_id'] ?? 0);
        $this->payment->amount = (float)($_POST['amount'] ?? 0);
        $this->payment->principal_portion = (float)($_POST['principal_portion'] ?? 0);
        $this->payment->interest_portion = (float)($_POST['interest_portion'] ?? 0);
        $this->payment->penalty_amount = (float)($_POST['penalty_amount'] ?? 0);
        $this->payment->payment_date = sanitize($_POST['payment_date'] ?? date('Y-m-d'));
        $this->payment->payment_method = sanitize($_POST['payment_method'] ?? 'cash');
        $this->payment->reference_number = sanitize($_POST['reference_number'] ?? '');
        $this->payment->notes = sanitize($_POST['notes'] ?? '');
        $this->payment->received_by = getUserId();
        $this->payment->status = 'completed';

        if (empty($this->payment->loan_id) || empty($this->payment->amount)) {
            return ['success' => false, 'message' => 'Please fill in required fields'];
        }

        $loan = new Loan($this->db);
        $loanData = $loan->getById($this->payment->loan_id);
        
        if (!$loanData) {
            return ['success' => false, 'message' => 'Loan not found'];
        }

        if (!in_array($loanData['status'], ['approved', 'disbursed'])) {
            return ['success' => false, 'message' => 'Loan must be approved or disbursed to accept payments'];
        }

        if ($this->payment->amount <= 0) {
            return ['success' => false, 'message' => 'Payment amount must be greater than zero'];
        }

        if (empty($this->payment->principal_portion) && empty($this->payment->interest_portion)) {
            $totalPaid = $this->payment->amount - $this->payment->penalty_amount;
            $totalDue = $loanData['total_amount'];
            
            $query = "SELECT SUM(amount) as paid FROM payments WHERE loan_id = :loan_id AND status = 'completed'";
            $stmt = $this->db->prepare($query);
            $stmt->execute([':loan_id' => $this->payment->loan_id]);
            $alreadyPaid = $stmt->fetch()['paid'] ?? 0;
            
            $remainingBalance = $totalDue - $alreadyPaid;
            
            if ($totalPaid >= $remainingBalance) {
                $this->payment->principal_portion = $remainingBalance;
                $this->payment->interest_portion = 0;
            } else {
                $interestRatio = ($loanData['total_amount'] - $loanData['principal_amount']) / $loanData['total_amount'];
                $this->payment->interest_portion = $totalPaid * $interestRatio;
                $this->payment->principal_portion = $totalPaid - $this->payment->interest_portion;
            }
        }

        if ($this->payment->create()) {
            logActivity('CREATE_PAYMENT', "Payment: {$this->payment->payment_number} for loan: {$loanData['loan_number']}");
            return ['success' => true, 'message' => 'Payment recorded successfully', 'receipt' => $this->payment->receipt_number];
        }

        return ['success' => false, 'message' => 'Failed to record payment'];
    }

    public function delete($id) {
        $payment = $this->payment->getById($id);
        if (!$payment) {
            return ['success' => false, 'message' => 'Payment not found'];
        }

        if ($this->payment->delete($id)) {
            logActivity('DELETE_PAYMENT', "Deleted payment ID: {$id}");
            return ['success' => true, 'message' => 'Payment deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete payment'];
    }

    public function getById($id) {
        return $this->payment->getById($id);
    }

    public function getByLoanId($loanId) {
        return $this->payment->getByLoanId($loanId);
    }

    public function getStatistics($startDate = '', $endDate = '') {
        return $this->payment->getStatistics($startDate, $endDate);
    }

    public function getDailyCollection($date = '') {
        return $this->payment->getDailyCollection($date);
    }

    public function getLoanBalance($loanId) {
        $loan = new Loan($this->db);
        $loanData = $loan->getById($loanId);
        
        if (!$loanData) {
            return null;
        }

        $query = "SELECT SUM(amount) as total_paid FROM payments WHERE loan_id = :loan_id AND status = 'completed'";
        $stmt = $this->db->prepare($query);
        $stmt->execute([':loan_id' => $loanId]);
        $totalPaid = $stmt->fetch()['total_paid'] ?? 0;

        return [
            'loan' => $loanData,
            'total_paid' => $totalPaid,
            'balance' => $loanData['total_amount'] - $totalPaid,
            'next_payment' => $loanData['monthly_payment']
        ];
    }
}

if (isset($_POST['action'])) {
    $controller = new PaymentController();
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'create') {
        echo json_encode($controller->create());
        exit;
    }
    
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        echo json_encode($controller->delete($_POST['id']));
        exit;
    }
}

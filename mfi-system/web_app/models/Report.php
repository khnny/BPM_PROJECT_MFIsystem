<?php
class Report {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getDashboardStats() {
        $stats = [];

        $stmt = $this->conn->query("SELECT COUNT(*) as total FROM clients WHERE status = 'active'");
        $stats['active_clients'] = $stmt->fetch()['total'];

        $stmt = $this->conn->query("SELECT COUNT(*) as total, COALESCE(SUM(principal_amount), 0) as amount FROM loans WHERE status = 'disbursed'");
        $result = $stmt->fetch();
        $stats['active_loans'] = $result['total'];
        $stats['total_disbursed'] = $result['amount'];

        $stmt = $this->conn->query("SELECT COUNT(*) as total FROM loans WHERE status = 'pending'");
        $stats['pending_loans'] = $stmt->fetch()['total'];

        $stmt = $this->conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed' AND payment_date = CURDATE()");
        $stats['today_collection'] = $stmt->fetch()['total'];

        $stmt = $this->conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed' AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $stats['monthly_collection'] = $stmt->fetch()['total'];

        return $stats;
    }

    public function getLoanPortfolio() {
        $query = "SELECT status, COUNT(*) as count, COALESCE(SUM(principal_amount), 0) as principal, COALESCE(SUM(total_amount), 0) as total FROM loans GROUP BY status";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    public function getOverdueLoans() {
        $query = "SELECT l.id, l.loan_number, l.principal_amount, l.total_amount, l.maturity_date, c.client_code, c.first_name, c.last_name, c.phone, c.email, DATEDIFF(CURDATE(), l.maturity_date) as days_overdue FROM loans l LEFT JOIN clients c ON l.client_id = c.id WHERE l.status = 'disbursed' AND l.maturity_date < CURDATE() ORDER BY days_overdue DESC";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    /** Upcoming scheduled payments (installments) for admin dashboard – disbursed loans only */
    public function getUpcomingScheduledPayments($limit = 15, $createdBy = null) {
        $conditions = "l.status = 'disbursed'";
        $params = [':limit' => (int) $limit];
        if ($createdBy !== null && (int) $createdBy > 0) {
            $conditions .= " AND c.created_by = :created_by";
            $params[':created_by'] = (int) $createdBy;
        }
        $query = "SELECT s.id, s.loan_id, s.installment_number, s.due_date, s.total_due, s.status as schedule_status,
                  l.loan_number, c.first_name, c.last_name, c.client_code
                  FROM loan_schedules s
                  JOIN loans l ON s.loan_id = l.id
                  JOIN clients c ON l.client_id = c.id
                  WHERE {$conditions}
                  ORDER BY s.due_date ASC
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, $k === ':limit' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCollectionReport($startDate, $endDate) {
        $query = "SELECT DATE(p.payment_date) as date, COUNT(*) as count, SUM(p.amount) as total, SUM(p.principal_portion) as principal, SUM(p.interest_portion) as interest, SUM(p.penalty_amount) as penalty FROM payments p WHERE p.status = 'completed' AND p.payment_date BETWEEN :start AND :end GROUP BY DATE(p.payment_date) ORDER BY date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':start' => $startDate, ':end' => $endDate]);
        return $stmt->fetchAll();
    }

    public function getTopClients($limit = 10) {
        $query = "SELECT c.id, c.client_code, c.first_name, c.last_name, c.phone, COUNT(l.id) as loan_count, COALESCE(SUM(l.principal_amount), 0) as total_borrowed FROM clients c LEFT JOIN loans l ON c.id = l.client_id AND l.status IN ('disbursed', 'completed') WHERE c.status = 'active' GROUP BY c.id ORDER BY total_borrowed DESC LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getMonthlyTrend($months = 6) {
        $query = "SELECT DATE_FORMAT(application_date, '%Y-%m') as month, COUNT(*) as applications, COALESCE(SUM(principal_amount), 0) as disbursed FROM loans WHERE application_date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH) AND status IN ('approved', 'disbursed', 'completed') GROUP BY DATE_FORMAT(application_date, '%Y-%m') ORDER BY month ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':months' => $months]);
        return $stmt->fetchAll();
    }

    /** Loan statistics for admin dashboard: this month and YTD. */
    public function getLoanStatsForDashboard() {
        $stats = [];
        $stmt = $this->conn->query("SELECT COUNT(*) as c FROM loans WHERE application_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
        $stats['applications_this_month'] = (int) $stmt->fetch()['c'];
        $stmt = $this->conn->query("SELECT COUNT(*) as c FROM loans WHERE approval_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND status IN ('approved', 'disbursed', 'completed')");
        $stats['approved_this_month'] = (int) $stmt->fetch()['c'];
        $stmt = $this->conn->query("SELECT COUNT(*) as c, COALESCE(SUM(principal_amount), 0) as amt FROM loans WHERE disbursement_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND status = 'disbursed'");
        $row = $stmt->fetch();
        $stats['disbursed_this_month_count'] = (int) $row['c'];
        $stats['disbursed_this_month_amount'] = (float) $row['amt'];
        $stmt = $this->conn->query("SELECT COALESCE(SUM(principal_amount), 0) as amt FROM loans WHERE disbursement_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') AND status = 'disbursed'");
        $stats['disbursed_ytd_amount'] = (float) $stmt->fetch()['amt'];
        $stmt = $this->conn->query("SELECT COUNT(*) as c FROM loans WHERE status = 'rejected' AND application_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
        $stats['rejected_this_month'] = (int) $stmt->fetch()['c'];
        return $stats;
    }

    public function getClientListReport() {
        $query = "SELECT c.client_code, c.first_name, c.last_name, c.email, c.phone, c.occupation, c.status, COUNT(l.id) as total_loans, COALESCE(SUM(l.principal_amount), 0) as total_borrowed FROM clients c LEFT JOIN loans l ON c.id = l.client_id GROUP BY c.id ORDER BY c.last_name, c.first_name";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    /** Portfolio at Risk (PAR) - critical MFI report: % of disbursed portfolio that is overdue */
    public function getPARReport() {
        $stmt = $this->conn->query("SELECT COALESCE(SUM(total_amount), 0) as total_portfolio FROM loans WHERE status = 'disbursed'");
        $total = (float) $stmt->fetch()['total_portfolio'];
        $stmt = $this->conn->query("SELECT COALESCE(SUM(l.total_amount), 0) as at_risk FROM loans l WHERE l.status = 'disbursed' AND l.maturity_date < CURDATE()");
        $atRisk = (float) $stmt->fetch()['at_risk'];
        $stmt = $this->conn->query("SELECT l.id, l.loan_number, l.principal_amount, l.total_amount, l.maturity_date, c.client_code, c.first_name, c.last_name, DATEDIFF(CURDATE(), l.maturity_date) as days_overdue FROM loans l LEFT JOIN clients c ON l.client_id = c.id WHERE l.status = 'disbursed' AND l.maturity_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $par30Loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return [
            'total_portfolio' => $total,
            'amount_at_risk' => $atRisk,
            'par_percent' => $total > 0 ? round(($atRisk / $total) * 100, 2) : 0,
            'par30_loans' => $par30Loans
        ];
    }

    /** Cash flow: money in (repayments) vs money out (disbursements) by period */
    public function getCashFlowReport($startDate, $endDate) {
        $stmt = $this->conn->prepare("SELECT DATE(p.payment_date) as date, SUM(p.amount) as cash_in FROM payments p WHERE p.status = 'completed' AND p.payment_date BETWEEN :start AND :end GROUP BY DATE(p.payment_date) ORDER BY date");
        $stmt->execute([':start' => $startDate, ':end' => $endDate]);
        $cashIn = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $this->conn->prepare("SELECT DATE(l.disbursement_date) as date, SUM(l.principal_amount) as cash_out FROM loans l WHERE l.disbursement_date IS NOT NULL AND l.disbursement_date BETWEEN :start AND :end GROUP BY DATE(l.disbursement_date) ORDER BY date");
        $stmt->execute([':start' => $startDate, ':end' => $endDate]);
        $cashOut = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed' AND payment_date BETWEEN :start AND :end");
        $stmt->execute([':start' => $startDate, ':end' => $endDate]);
        $totalIn = (float) $stmt->fetch()['total'];
        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(principal_amount), 0) as total FROM loans WHERE disbursement_date IS NOT NULL AND disbursement_date BETWEEN :start AND :end");
        $stmt->execute([':start' => $startDate, ':end' => $endDate]);
        $totalOut = (float) $stmt->fetch()['total'];
        return [
            'cash_in_by_date' => $cashIn,
            'cash_out_by_date' => $cashOut,
            'total_cash_in' => $totalIn,
            'total_cash_out' => $totalOut,
            'net_cash_flow' => $totalIn - $totalOut
        ];
    }

    /** Client statement: all loans and payments for a client (for download) */
    public function getClientStatement($clientId, $startDate = null, $endDate = null) {
        $client = $this->conn->prepare("SELECT * FROM clients WHERE id = :id LIMIT 1");
        $client->execute([':id' => $clientId]);
        $client = $client->fetch(PDO::FETCH_ASSOC);
        if (!$client) return null;
        $loans = $this->conn->prepare("SELECT * FROM loans WHERE client_id = :id ORDER BY application_date DESC");
        $loans->execute([':id' => $clientId]);
        $loans = $loans->fetchAll(PDO::FETCH_ASSOC);
        $payments = [];
        foreach ($loans as $l) {
            $q = "SELECT p.*, l.loan_number FROM payments p JOIN loans l ON p.loan_id = l.id WHERE p.loan_id = :loan_id";
            $params = [':loan_id' => $l['id']];
            if ($startDate) { $q .= " AND p.payment_date >= :start"; $params[':start'] = $startDate; }
            if ($endDate) { $q .= " AND p.payment_date <= :end"; $params[':end'] = $endDate; }
            $q .= " ORDER BY p.payment_date DESC";
            $st = $this->conn->prepare($q);
            $st->execute($params);
            $payments[$l['id']] = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        return ['client' => $client, 'loans' => $loans, 'payments_by_loan' => $payments];
    }
}

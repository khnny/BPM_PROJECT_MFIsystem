<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Report.php';

class ReportController {
    private $db;
    private $report;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->report = new Report($this->db);
    }

    public function getDashboard() {
        return $this->report->getDashboardStats();
    }

    public function getLoanPortfolio() {
        return $this->report->getLoanPortfolio();
    }

    public function getCollectionReport() {
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');
        
        return $this->report->getCollectionReport($startDate, $endDate);
    }

    public function getClientLoanReport($clientId) {
        return $this->report->getClientLoanReport($clientId);
    }

    public function getOverdueLoans() {
        return $this->report->getOverdueLoans();
    }

    public function getLoanStatusSummary() {
        return $this->report->getLoanStatusSummary();
    }

    public function getMonthlyTrend($months = 6) {
        return $this->report->getMonthlyTrend($months);
    }

    public function getTopClients($limit = 10) {
        return $this->report->getTopClients($limit);
    }

    public function getClientListReport() {
        $status = $_GET['status'] ?? '';
        return $this->report->getClientListReport($status);
    }
}

if (isset($_GET['action'])) {
    $controller = new ReportController();
    header('Content-Type: application/json');
    
    $action = $_GET['action'];
    
    if ($action === 'dashboard') {
        echo json_encode($controller->getDashboard());
        exit;
    }
    
    if ($action === 'loan_portfolio') {
        echo json_encode($controller->getLoanPortfolio());
        exit;
    }
    
    if ($action === 'collection') {
        echo json_encode($controller->getCollectionReport());
        exit;
    }
    
    if ($action === 'overdue') {
        echo json_encode($controller->getOverdueLoans());
        exit;
    }
    
    if ($action === 'loan_status') {
        echo json_encode($controller->getLoanStatusSummary());
        exit;
    }
    
    if ($action === 'monthly_trend') {
        echo json_encode($controller->getMonthlyTrend($_GET['months'] ?? 6));
        exit;
    }
    
    if ($action === 'top_clients') {
        echo json_encode($controller->getTopClients($_GET['limit'] ?? 10));
        exit;
    }
    
    if ($action === 'client_list') {
        echo json_encode($controller->getClientListReport());
        exit;
    }
}

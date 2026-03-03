<?php
require_once __DIR__ . '/../web_app/config/config.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// OLRT: Stats are read from DB on each load; no long-lived cache.
$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

require_once __DIR__ . '/../web_app/views/components/header.php';
?>

<div class="dashboard-hero">
    <h1><?php echo $pageTitle; ?></h1>
    <p class="hero-subtitle">Monitor loans, collections, and portfolio at a glance.</p>
</div>

<?php
$stats = ['active_clients' => 0, 'active_loans' => 0, 'total_disbursed' => 0, 'pending_loans' => 0, 'today_collection' => 0];
$loanStats = ['applications_this_month' => 0, 'approved_this_month' => 0, 'disbursed_this_month_count' => 0, 'disbursed_this_month_amount' => 0, 'rejected_this_month' => 0];
$monthlyTrend = [];
$portfolio = [];
$overdue = [];
$scheduledPayments = [];
$parReport = null;
$dashboardError = null;
try {
    require_once __DIR__ . '/../web_app/models/Report.php';
    $database = new Database();
    $db = $database->getConnection();
    $report = new Report($db);
    $stats = $report->getDashboardStats();
    $loanStats = $report->getLoanStatsForDashboard();
    $monthlyTrend = $report->getMonthlyTrend(6);
    $portfolio = $report->getLoanPortfolio();
    $overdue = $report->getOverdueLoans();
    $scheduledPayments = $report->getUpcomingScheduledPayments(15, getCreatedByFilter());
    $parReport = canAccessReports() ? $report->getPARReport() : null;
} catch (Throwable $e) {
    $dashboardError = $e->getMessage();
}
?>

<?php if (!empty($dashboardError)): ?>
<div class="alert alert-warning border-0 shadow-sm mb-4">Could not load some dashboard data. <?php echo htmlspecialchars($dashboardError); ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card stat-primary mb-0 border-0 shadow-sm">
            <div class="card-body">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <p class="stat-value"><?php echo number_format($stats['active_clients'] ?? 0); ?></p>
                <p class="stat-label">Active Clients</p>
                <p class="stat-trend"><i class="fas fa-users text-white-50 small"></i> Total registered</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card stat-success mb-0 border-0 shadow-sm">
            <div class="card-body">
                <div class="stat-icon"><i class="fas fa-money-check-alt"></i></div>
                <p class="stat-value"><?php echo number_format($stats['active_loans'] ?? 0); ?></p>
                <p class="stat-label">Active Loans</p>
                <p class="stat-trend"><?php echo formatCurrency($stats['total_disbursed'] ?? 0); ?> disbursed</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card stat-warning mb-0 border-0 shadow-sm">
            <div class="card-body">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <p class="stat-value"><?php echo number_format($stats['pending_loans'] ?? 0); ?></p>
                <p class="stat-label">Pending</p>
                <p class="stat-trend">Awaiting approval</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card stat-info mb-0 border-0 shadow-sm">
            <div class="card-body">
                <div class="stat-icon"><i class="fas fa-hand-holding-usd"></i></div>
                <p class="stat-value"><?php echo formatCurrency($stats['today_collection'] ?? 0); ?></p>
                <p class="stat-label">Today's Collection</p>
                <p class="stat-trend"><i class="fas fa-arrow-right small"></i> Collections</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <h5 class="mb-2">Loan statistics</h5>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card mb-0 border-0 shadow-sm">
            <div class="card-body py-3">
                <p class="stat-value mb-0" style="font-size: 1.5rem;"><?php echo number_format($loanStats['applications_this_month'] ?? 0); ?></p>
                <p class="stat-label mb-0 small text-muted">Applications this month</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card mb-0 border-0 shadow-sm">
            <div class="card-body py-3">
                <p class="stat-value mb-0" style="font-size: 1.5rem;"><?php echo number_format($loanStats['approved_this_month'] ?? 0); ?></p>
                <p class="stat-label mb-0 small text-muted">Approved this month</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card mb-0 border-0 shadow-sm">
            <div class="card-body py-3">
                <p class="stat-value mb-0" style="font-size: 1.5rem;"><?php echo number_format($loanStats['disbursed_this_month_count'] ?? 0); ?></p>
                <p class="stat-label mb-0 small text-muted">Disbursed this month · <?php echo formatCurrency($loanStats['disbursed_this_month_amount'] ?? 0); ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="card mb-0 border-0 shadow-sm">
            <div class="card-body py-3">
                <p class="stat-value mb-0" style="font-size: 1.5rem;"><?php echo number_format($loanStats['rejected_this_month'] ?? 0); ?></p>
                <p class="stat-label mb-0 small text-muted">Rejected this month</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center pt-3">
                <span class="fw-semibold"><i class="fas fa-bell me-2 text-primary"></i>Upcoming dues</span>
                <a href="pages/payments/index.php" class="btn btn-success btn-sm"><i class="fas fa-hand-holding-usd me-1"></i>Record Payment</a>
            </div>
            <div class="card-body pt-0">
                <?php if (empty($scheduledPayments)): ?>
                    <p class="text-muted small mb-0">No upcoming payments. Disbursed loans will show here.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach (array_slice($scheduledPayments, 0, 5) as $s): ?>
                        <li class="d-flex justify-content-between align-items-center py-2 border-bottom border-light">
                            <span class="small"><?php echo htmlspecialchars($s['loan_number']); ?> · <?php echo formatDate($s['due_date']); ?></span>
                            <span class="small fw-semibold"><?php echo formatCurrency($s['total_due']); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($monthlyTrend)): ?>
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header"><i class="fas fa-chart-line me-2"></i>Loan trend (last 6 months)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover mb-0">
                        <thead><tr><th>Month</th><th>Applications</th><th>Disbursed (principal)</th></tr></thead>
                        <tbody>
                            <?php foreach ($monthlyTrend as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['month']); ?></td>
                                <td><?php echo number_format($row['applications'] ?? 0); ?></td>
                                <td><?php echo formatCurrency($row['disbursed'] ?? 0); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($parReport !== null): ?>
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-warning">
            <div class="card-body py-3">
                <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                <strong>Portfolio at risk:</strong> <?php echo number_format($parReport['par_percent'], 1); ?>% (<?php echo formatCurrency($parReport['amount_at_risk']); ?> of <?php echo formatCurrency($parReport['total_portfolio']); ?>)
                <a href="<?php echo APP_URL; ?>/public/pages/reports/index.php?type=par" class="ms-2">View PAR report</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header">Loan Portfolio</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover mb-0">
                        <thead><tr><th>Status</th><th>Count</th><th>Principal</th></tr></thead>
                        <tbody>
                            <?php foreach ($portfolio as $p): ?>
                            <tr>
                                <td><span class="badge bg-<?php echo $p['status']=='disbursed'?'success':($p['status']=='pending'?'warning':($p['status']=='completed'?'primary':'secondary')); ?>"><?php echo ucfirst($p['status']); ?></span></td>
                                <td><?php echo $p['count']; ?></td>
                                <td><?php echo formatCurrency($p['principal']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Overdue Loans</div>
            <div class="card-body p-0" style="max-height: 320px; overflow-y: auto;">
                <?php if (empty($overdue)): ?>
                    <p class="text-muted text-center py-5 mb-0">No overdue loans</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-modern table-hover mb-0">
                            <thead><tr><th>Loan #</th><th>Client</th><th>Days</th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($overdue, 0, 10) as $o): ?>
                                <tr>
                                    <td><?php echo $o['loan_number']; ?></td>
                                    <td><?php echo $o['first_name'].' '.$o['last_name']; ?></td>
                                    <td><span class="badge bg-danger"><?php echo $o['days_overdue']; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-0">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header"><i class="fas fa-calendar-check me-2"></i>Scheduled Payments</div>
            <div class="card-body p-0" style="max-height: 320px; overflow-y: auto;">
                <?php if (empty($scheduledPayments)): ?>
                    <p class="text-muted text-center py-5 mb-0">No scheduled payments. Disbursed loans will show installments here.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-modern table-hover mb-0">
                            <thead><tr><th>Loan #</th><th>Client</th><th>Installment</th><th>Due Date</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($scheduledPayments as $s): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['loan_number']); ?></td>
                                    <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                    <td><?php echo (int) $s['installment_number']; ?></td>
                                    <td><?php echo formatDate($s['due_date']); ?></td>
                                    <td><?php echo formatCurrency($s['total_due']); ?></td>
                                    <td><span class="badge bg-<?php echo ($s['schedule_status'] ?? 'pending') === 'paid' ? 'success' : (($s['schedule_status'] ?? '') === 'overdue' ? 'danger' : (($s['schedule_status'] ?? '') === 'partial' ? 'warning' : 'secondary')); ?>"><?php echo ucfirst($s['schedule_status'] ?? 'pending'); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../web_app/views/components/footer.php'; ?>

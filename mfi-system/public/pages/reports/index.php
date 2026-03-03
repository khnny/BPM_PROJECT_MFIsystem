<?php
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/models/Report.php';

if (!isLoggedIn()) {
    redirect('index.php');
}
if (!canAccessReports()) {
    redirect('dashboard.php');
}

$pageTitle = 'Reports';
$reportType = $_GET['type'] ?? 'dashboard';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="view-transition" content="same-origin">
    <title><?php echo $pageTitle; ?> - LenDen</title>
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-app navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../dashboard.php"><img src="../../assets/images/logo.png" alt="LenDen" class="app-logo" height="38" class="d-inline-block align-text-top"></a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="#" onclick="event.preventDefault(); swalConfirm('Are you sure you want to log out?').then(function(ok){ if(ok) location.href='../../logout.php'; }); return false;"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link" href="../../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="../clients/index.php"><i class="fas fa-users me-2"></i>Clients</a></li>
                        <li class="nav-item"><a class="nav-link" href="../groups/index.php"><i class="fas fa-users-cog me-2"></i>Groups</a></li>
                        <li class="nav-item"><a class="nav-link" href="../loans/index.php"><i class="fas fa-money-check-alt me-2"></i>Loans</a></li>
                        <li class="nav-item"><a class="nav-link" href="../payments/index.php"><i class="fas fa-hand-holding-usd me-2"></i>Payments</a></li>
                        <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li>
                        <?php if (canManageUsers()): ?><li class="nav-item"><a class="nav-link" href="../users/index.php"><i class="fas fa-user-cog me-2"></i>Users</a></li><?php endif; ?>
                        <li class="nav-item"><a class="nav-link" href="../profile/index.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="page-header">
                    <h1><?php echo $pageTitle; ?></h1>
                </div>

                <ul class="nav nav-pills mb-3">
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='dashboard'?'active':''; ?>" href="?type=dashboard">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='par'?'active':''; ?>" href="?type=par">PAR</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='cashflow'?'active':''; ?>" href="?type=cashflow">Cash Flow</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='clients'?'active':''; ?>" href="?type=clients">Clients</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='collection'?'active':''; ?>" href="?type=collection">Collection</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='overdue'?'active':''; ?>" href="?type=overdue">Overdue</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo $reportType==='statement'?'active':''; ?>" href="?type=statement">Client Statement</a></li>
                </ul>

                <?php
                $database = new Database();
                $db = $database->getConnection();
                $report = new Report($db);
                ?>

                <?php if ($reportType === 'dashboard'): ?>
                    <?php $stats = $report->getDashboardStats(); ?>
                    <div class="row">
                        <div class="col-md-3"><div class="card bg-primary text-white mb-3"><div class="card-body"><h5>Active Clients</h5><h2><?php echo number_format($stats['active_clients']); ?></h2></div></div></div>
                        <div class="col-md-3"><div class="card bg-success text-white mb-3"><div class="card-body"><h5>Active Loans</h5><h2><?php echo number_format($stats['active_loans']); ?></h2></div></div></div>
                        <div class="col-md-3"><div class="card bg-warning text-dark mb-3"><div class="card-body"><h5>Pending Loans</h5><h2><?php echo number_format($stats['pending_loans']); ?></h2></div></div></div>
                        <div class="col-md-3"><div class="card bg-info text-white mb-3"><div class="card-body"><h5>Monthly Collection</h5><h2><?php echo formatCurrency($stats['monthly_collection']); ?></h2></div></div></div>
                    </div>
                <?php endif; ?>

                <?php if ($reportType === 'par'): ?>
                    <?php
                    try { $par = $report->getPARReport(); } catch (Throwable $e) { $par = ['total_portfolio' => 0, 'amount_at_risk' => 0, 'par_percent' => 0, 'par30_loans' => []]; }
                    ?>
                    <div class="card mb-4">
                        <div class="card-header">Portfolio at Risk (PAR)</div>
                        <div class="card-body">
                            <p class="mb-0">Total disbursed portfolio: <strong><?php echo formatCurrency($par['total_portfolio']); ?></strong></p>
                            <p class="mb-0">Amount overdue (at risk): <strong><?php echo formatCurrency($par['amount_at_risk']); ?></strong></p>
                            <p class="mb-0">PAR: <strong><?php echo $par['par_percent']; ?>%</strong></p>
                        </div>
                    </div>
                    <h5>Loans 30+ days overdue (PAR 30)</h5>
                    <?php if (empty($par['par30_loans'])): ?>
                        <p class="text-muted">None.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-modern table-striped">
                                <thead><tr><th>Loan #</th><th>Client</th><th>Principal</th><th>Total</th><th>Days Overdue</th></tr></thead>
                                <tbody>
                                    <?php foreach ($par['par30_loans'] as $o): ?>
                                    <tr><td><?php echo htmlspecialchars($o['loan_number']); ?></td><td><?php echo htmlspecialchars($o['first_name'].' '.$o['last_name']); ?></td><td><?php echo formatCurrency($o['principal_amount']); ?></td><td><?php echo formatCurrency($o['total_amount']); ?></td><td><span class="badge bg-danger"><?php echo $o['days_overdue']; ?></span></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($reportType === 'cashflow'): ?>
                    <form method="GET" class="row mb-3 g-2">
                        <input type="hidden" name="type" value="cashflow">
                        <div class="col-md-3"><input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>"></div>
                        <div class="col-md-3"><input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>"></div>
                        <div class="col-md-2"><button class="btn btn-primary">Generate</button></div>
                    </form>
                    <?php try { $cf = $report->getCashFlowReport($startDate, $endDate); } catch (Throwable $e) { $cf = ['total_cash_in' => 0, 'total_cash_out' => 0, 'net_cash_flow' => 0]; } ?>
                    <div class="row mb-4">
                        <div class="col-md-4"><div class="card stat-card stat-success mb-0"><div class="card-body"><p class="stat-label">Cash In (Repayments)</p><p class="stat-value"><?php echo formatCurrency($cf['total_cash_in']); ?></p></div></div></div>
                        <div class="col-md-4"><div class="card stat-card stat-primary mb-0"><div class="card-body"><p class="stat-label">Cash Out (Disbursements)</p><p class="stat-value"><?php echo formatCurrency($cf['total_cash_out']); ?></p></div></div></div>
                        <div class="col-md-4"><div class="card mb-0"><div class="card-body"><p class="stat-label">Net Cash Flow</p><p class="stat-value"><?php echo formatCurrency($cf['net_cash_flow']); ?></p></div></div></div>
                    </div>
                <?php endif; ?>

                <?php if ($reportType === 'statement'): ?>
                    <form method="GET" class="row mb-3 g-2">
                        <input type="hidden" name="type" value="statement">
                        <div class="col-md-4">
                            <?php
                            require_once __DIR__ . '/../../../web_app/models/Client.php';
                            $clientModel = new Client($db);
                            $allClients = $clientModel->getActiveClients();
                            ?>
                            <select name="client_id" class="form-select" required>
                                <option value="">Select client</option>
                                <?php foreach ($allClients as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo (isset($_GET['client_id']) && (int)$_GET['client_id'] === (int)$c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['client_code'].' - '.$c['first_name'].' '.$c['last_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2"><input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>"></div>
                        <div class="col-md-2"><input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>"></div>
                        <div class="col-md-2"><button class="btn btn-primary">Generate</button></div>
                    </form>
                    <?php
                    if (!empty($_GET['client_id'])) {
                        $stmt = $report->getClientStatement((int)$_GET['client_id'], $startDate, $endDate);
                        if ($stmt): $c = $stmt['client']; $loans = $stmt['loans']; $paymentsByLoan = $stmt['payments_by_loan'];
                            $pdfUrl = 'client_statement_pdf.php?' . http_build_query(['client_id' => (int)$_GET['client_id'], 'start_date' => $startDate, 'end_date' => $endDate]);
                    ?>
                    <div class="card mb-3">
                        <div class="card-body text-center py-4">
                            <h5 class="card-title"><?php echo htmlspecialchars($c['client_code'] . ' – ' . $c['first_name'] . ' ' . $c['last_name']); ?></h5>
                            <p class="text-muted mb-2"><?php echo count($loans); ?> loan(s) · Period: <?php echo formatDate($startDate); ?> to <?php echo formatDate($endDate); ?></p>
                            <a href="<?php echo htmlspecialchars($pdfUrl); ?>" class="btn btn-primary btn-lg" download><i class="fas fa-file-pdf me-2"></i>Download client statement (PDF)</a>
                            <p class="small text-muted mt-2 mb-0">Structured PDF with client details, loans, and payments.</p>
                        </div>
                    </div>
                    <?php else: ?>
                        <p class="text-muted">Client not found.</p>
                    <?php endif; ?>
                    <?php } else { ?>
                    <p class="text-muted">Select a client and click Generate to view statement.</p>
                    <?php } ?>
                <?php endif; ?>

                <?php if ($reportType === 'clients'): ?>
                    <?php $clients = $report->getClientListReport(); ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Total Loans</th><th>Total Borrowed</th></tr></thead>
                            <tbody>
                                <?php foreach ($clients as $c): ?>
                                <tr><td><?php echo $c['client_code']; ?></td><td><?php echo $c['first_name'].' '.$c['last_name']; ?></td><td><?php echo $c['phone']; ?></td><td><?php echo $c['total_loans']; ?></td><td><?php echo formatCurrency($c['total_borrowed']); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($reportType === 'collection'): ?>
                    <form method="GET" class="row mb-3">
                        <input type="hidden" name="type" value="collection">
                        <div class="col-md-3"><input type="date" name="start_date" class="form-control" value="<?php echo $startDate; ?>"></div>
                        <div class="col-md-3"><input type="date" name="end_date" class="form-control" value="<?php echo $endDate; ?>"></div>
                        <div class="col-md-2"><button class="btn btn-primary">Generate</button></div>
                    </form>
                    <?php $collections = $report->getCollectionReport($startDate, $endDate); ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead><tr><th>Date</th><th>Count</th><th>Total</th><th>Principal</th><th>Interest</th></tr></thead>
                            <tbody>
                                <?php foreach ($collections as $c): ?>
                                <tr><td><?php echo formatDate($c['date']); ?></td><td><?php echo $c['count']; ?></td><td><?php echo formatCurrency($c['total']); ?></td><td><?php echo formatCurrency($c['principal']); ?></td><td><?php echo formatCurrency($c['interest']); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if ($reportType === 'overdue'): ?>
                    <?php $overdue = $report->getOverdueLoans(); ?>
                    <?php if (empty($overdue)): ?>
                        <div class="alert alert-success">No overdue loans!</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-modern table-striped">
                                <thead><tr><th>Loan #</th><th>Client</th><th>Principal</th><th>Days Overdue</th></tr></thead>
                                <tbody>
                                    <?php foreach ($overdue as $o): ?>
                                    <tr><td><?php echo $o['loan_number']; ?></td><td><?php echo $o['first_name'].' '.$o['last_name']; ?></td><td><?php echo formatCurrency($o['principal_amount']); ?></td><td><span class="badge bg-danger"><?php echo $o['days_overdue']; ?></span></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/popups.js"></script>
</body>
</html>

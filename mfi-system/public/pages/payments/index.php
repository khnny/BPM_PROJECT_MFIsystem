<?php
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/models/Payment.php';
require_once __DIR__ . '/../../../web_app/models/Report.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Payments';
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
                        <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-hand-holding-usd me-2"></i>Payments</a></li>
                        <?php if (canAccessReports()): ?><li class="nav-item"><a class="nav-link" href="../reports/index.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li><?php endif; ?>
                        <?php if (canManageUsers()): ?><li class="nav-item"><a class="nav-link" href="../users/index.php"><i class="fas fa-user-cog me-2"></i>Users</a></li><?php endif; ?>
                        <li class="nav-item"><a class="nav-link" href="../profile/index.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="page-header">
                    <h1><?php echo $pageTitle; ?></h1>
                </div>

                <?php
                $database = new Database();
                $db = $database->getConnection();
                $payment = new Payment($db);
                $report = new Report($db);
                $payments = $payment->getAll('', 1, 50, getCreatedByFilter());
                $stats = $payment->getStatistics();
                $today = $payment->getDailyCollection();
                $scheduledPayments = $report->getUpcomingScheduledPayments(20, getCreatedByFilter());
                ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card stat-success mb-0">
                            <div class="card-body">
                                <div class="stat-icon"><i class="fas fa-coins"></i></div>
                                <p class="stat-value"><?php echo formatCurrency(array_sum(array_column($today, 'amount'))); ?></p>
                                <p class="stat-label">Today's Collection</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card stat-primary mb-0">
                            <div class="card-body">
                                <div class="stat-icon"><i class="fas fa-hand-holding-usd"></i></div>
                                <p class="stat-value"><?php echo formatCurrency($stats['total_amount'] ?? 0); ?></p>
                                <p class="stat-label">Total Collected</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card stat-info mb-0">
                            <div class="card-body">
                                <div class="stat-icon"><i class="fas fa-percent"></i></div>
                                <p class="stat-value"><?php echo formatCurrency($stats['total_interest'] ?? 0); ?></p>
                                <p class="stat-label">Total Interest</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><i class="fas fa-calendar-check me-2"></i>Scheduled Payments</div>
                    <div class="card-body p-0" style="max-height: 280px; overflow-y: auto;">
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

                <div class="card">
                    <div class="card-header">Payment history</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-modern table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Loan #</th>
                                <th>Client</th>
                                <th>Amount</th>
                                <th>Interest</th>
                                <th>Date</th>
                                <th>Method</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-5">No payments found</td></tr>
                            <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?php echo $p['receipt_number'] ?? $p['payment_number']; ?></td>
                                <td><?php echo $p['loan_number']; ?></td>
                                <td><?php echo htmlspecialchars($p['first_name'].' '.$p['last_name']); ?></td>
                                <td><strong><?php echo formatCurrency($p['amount']); ?></strong></td>
                                <td><?php echo formatCurrency($p['interest_portion']); ?></td>
                                <td><?php echo formatDate($p['payment_date']); ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $p['payment_method'] ?? 'cash')); ?></td>
                                <td><a href="../../receipt.php?id=<?php echo (int)$p['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">Receipt</a></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/popups.js"></script>
</body>
</html>

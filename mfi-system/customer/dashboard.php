<?php
require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    redirectCustomer('index.php');
}
if (mustActivateAccount()) {
    redirectCustomer('activate.php');
}

// OLRT: Stats are read from DB on each load; no long-lived cache.
require_once __DIR__ . '/../web_app/models/Loan.php';
require_once __DIR__ . '/../web_app/models/Payment.php';

$database = new Database();
$db = $database->getConnection();
$loanModel = new Loan($db);
$paymentModel = new Payment($db);

$client_id = getClientId();
$myLoans = $loanModel->getByClientId($client_id);
$myPayments = $paymentModel->getPaymentsByClientId($client_id);

$loanIds = array_column($myLoans, 'id');
$totalPaidByLoan = $paymentModel->getTotalPaidByLoanIds($loanIds);
$scheduledPayments = $loanModel->getScheduledPaymentsByClientId($client_id, 15);

$activeLoans = array_filter($myLoans, function ($l) { return in_array($l['status'], ['pending', 'approved', 'disbursed']); });
$pendingCount = count(array_filter($myLoans, function ($l) { return $l['status'] === 'pending'; }));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Client Portal</title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-app navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><img src="../public/assets/images/logo.png" alt="LenDen" class="app-logo d-inline-block align-text-top me-3" height="38"><span class="ms-1">Client Portal</span></a>
            <div class="navbar-nav">
                <a class="nav-link active" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="loans.php">My Loans</a>
                <a class="nav-link" href="payments.php">Payments</a>
                <a class="nav-link" href="profile.php">Profile</a>
            </div>
            <div class="navbar-nav ms-auto">
                <span class="nav-link"><?php echo htmlspecialchars(getClientCode()); ?></span>
                <a class="nav-link" href="#" onclick="event.preventDefault(); swalConfirm('Are you sure you want to log out?').then(function(ok){ if(ok) location.href='logout.php'; }); return false;"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="page-header mb-4">
            <h1>Dashboard</h1>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card stat-card stat-primary mb-0">
                    <div class="card-body">
                        <div class="stat-icon"><i class="fas fa-money-check-alt"></i></div>
                        <p class="stat-value"><?php echo count($activeLoans); ?></p>
                        <p class="stat-label">Active Loans</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card stat-warning mb-0">
                    <div class="card-body">
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                        <p class="stat-value"><?php echo $pendingCount; ?></p>
                        <p class="stat-label">Pending Applications</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card stat-success mb-0">
                    <div class="card-body">
                        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                        <p class="stat-value"><?php echo count($myPayments); ?></p>
                        <p class="stat-label">Total Payments Made</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>My Loans</span>
                        <a href="loans.php" class="btn btn-sm btn-primary">View all / Apply</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($myLoans)): ?>
                            <p class="text-muted text-center py-4 mb-0">No loans yet. <a href="loans.php">Apply for a loan</a>.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-modern table-hover mb-0">
                                    <thead><tr><th>Loan #</th><th>Principal</th><th>Amount Paid</th><th>Balance Due</th><th>Status</th><th>Monthly</th></tr></thead>
                                    <tbody>
                                        <?php foreach (array_slice($myLoans, 0, 5) as $l):
                                            $total = (float)($l['total_amount'] ?? 0);
                                            $paid = $totalPaidByLoan[(int)$l['id']] ?? 0;
                                            $balance = max(0, $total - $paid);
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($l['loan_number']); ?></td>
                                            <td><?php echo formatCurrency($l['principal_amount']); ?></td>
                                            <td><?php echo formatCurrency($paid); ?></td>
                                            <td><strong class="text-<?php echo $balance > 0 ? 'danger' : 'success'; ?>"><?php echo formatCurrency($balance); ?></strong></td>
                                            <td><span class="badge bg-<?php echo $l['status'] === 'disbursed' ? 'success' : ($l['status'] === 'pending' ? 'warning' : ($l['status'] === 'completed' ? 'primary' : 'secondary')); ?>"><?php echo ucfirst($l['status']); ?></span></td>
                                            <td><?php echo formatCurrency($l['monthly_payment']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Recent Payments</span>
                        <a href="payments.php" class="btn btn-sm btn-primary">Make payment</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($myPayments)): ?>
                            <p class="text-muted text-center py-4 mb-0">No payments yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-modern table-hover mb-0">
                                    <thead><tr><th>Receipt</th><th>Loan #</th><th>Amount</th><th>Date</th></tr></thead>
                                    <tbody>
                                        <?php foreach (array_slice($myPayments, 0, 5) as $p): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($p['receipt_number'] ?? $p['payment_number']); ?></td>
                                            <td><?php echo htmlspecialchars($p['loan_number']); ?></td>
                                            <td><?php echo formatCurrency($p['amount']); ?></td>
                                            <td><?php echo formatDate($p['payment_date']); ?></td>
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
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-calendar-check me-2"></i>Scheduled Payments</span>
                        <a href="payments.php" class="btn btn-sm btn-outline-primary">View all</a>
                    </div>
                    <div class="card-body p-0" style="max-height: 280px; overflow-y: auto;">
                        <?php if (empty($scheduledPayments)): ?>
                            <p class="text-muted text-center py-4 mb-0">No scheduled payments. Your disbursed loan installments will appear here.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-modern table-hover mb-0">
                                    <thead><tr><th>Loan #</th><th>Installment</th><th>Due Date</th><th>Amount</th><th>Status</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($scheduledPayments as $s):
                                            $isClickable = in_array($s['schedule_status'] ?? '', ['paid', 'partial'], true);
                                            $paidAmt = (float)($s['paid_amount'] ?? 0);
                                            $totalDue = (float)($s['total_due'] ?? 0);
                                            $paidDate = !empty($s['paid_date']) ? formatDate($s['paid_date']) : '';
                                        ?>
                                        <tr class="<?php echo $isClickable ? 'schedule-row-clickable' : ''; ?>"
                                            <?php if ($isClickable): ?> data-total-due="<?php echo number_format($totalDue, 2, '.', ''); ?>"
                                            data-paid-amount="<?php echo number_format($paidAmt, 2, '.', ''); ?>"
                                            data-paid-date="<?php echo htmlspecialchars($paidDate); ?>"
                                            data-loan-number="<?php echo htmlspecialchars($s['loan_number']); ?>"
                                            data-installment="<?php echo (int)$s['installment_number']; ?>"
                                            data-status="<?php echo htmlspecialchars($s['schedule_status'] ?? 'pending'); ?>"
                                            role="button" tabindex="0" title="Click to see payment details"<?php endif; ?>>
                                            <td><?php echo htmlspecialchars($s['loan_number']); ?></td>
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
    </div>

    <!-- Modal: installment payment details (for paid/partial rows) -->
    <div class="modal fade" id="scheduleDetailModal" tabindex="-1" aria-labelledby="scheduleDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scheduleDetailModalLabel">Installment payment details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-borderless mb-0">
                        <tr><td class="text-muted">Loan #</td><td id="modalLoanNumber">—</td></tr>
                        <tr><td class="text-muted">Installment</td><td id="modalInstallment">—</td></tr>
                        <tr><td class="text-muted">Status</td><td id="modalStatus">—</td></tr>
                        <tr><td class="text-muted">Amount due</td><td id="modalTotalDue">—</td></tr>
                        <tr><td class="text-muted">Amount paid</td><td id="modalPaidAmount">—</td></tr>
                        <tr><td class="text-muted">Paid on</td><td id="modalPaidDate">—</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .schedule-row-clickable { cursor: pointer; }
        .schedule-row-clickable:hover { background-color: rgba(0,0,0,.04); }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../public/assets/js/popups.js"></script>
    <script>
        function formatPhp(n) {
            return 'PHP ' + parseFloat(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        $(document).on('click', '.schedule-row-clickable', function() {
            var $row = $(this);
            var status = $row.attr('data-status');
            $('#modalLoanNumber').text($row.attr('data-loan-number') || '—');
            $('#modalInstallment').text($row.attr('data-installment') || '—');
            $('#modalStatus').html('<span class="badge bg-' + (status === 'paid' ? 'success' : 'warning') + '">' + (status === 'paid' ? 'Paid' : 'Partial') + '</span>');
            $('#modalTotalDue').text(formatPhp($row.attr('data-total-due')));
            $('#modalPaidAmount').text(formatPhp($row.attr('data-paid-amount')));
            $('#modalPaidDate').text($row.attr('data-paid-date') || '—');
            new bootstrap.Modal(document.getElementById('scheduleDetailModal')).show();
        });
        $(document).on('keydown', '.schedule-row-clickable', function(e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).click(); }
        });
    </script>
</body>
</html>

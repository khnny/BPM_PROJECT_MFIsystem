<?php
require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    redirectCustomer('index.php');
}
if (mustActivateAccount()) {
    redirectCustomer('activate.php');
}

require_once __DIR__ . '/../web_app/models/Loan.php';
require_once __DIR__ . '/../web_app/models/Payment.php';

$database = new Database();
$db = $database->getConnection();
$loanModel = new Loan($db);
$paymentModel = new Payment($db);

$client_id = getClientId();
$myLoans = $loanModel->getByClientId($client_id);
$disbursedLoans = array_filter($myLoans, function ($l) { return $l['status'] === 'disbursed'; });
$loanIds = array_column($disbursedLoans, 'id');
$totalPaidByLoan = !empty($loanIds) ? $paymentModel->getTotalPaidByLoanIds($loanIds) : [];
$balanceAndNextDue = [];
foreach ($disbursedLoans as $l) {
    $total = (float)($l['total_amount'] ?? 0);
    $paid = (float)($totalPaidByLoan[$l['id']] ?? 0);
    $balance = max(0, $total - $paid);
    $schedules = $loanModel->getSchedule($l['id']);
    $nextDue = (float)($l['monthly_payment'] ?? 0);
    $upcomingDues = [];
    foreach ($schedules as $s) {
        $paidAmt = (float)($s['paid_amount'] ?? 0);
        $totalDue = (float)($s['total_due'] ?? 0);
        if ($totalDue > 0 && $paidAmt < $totalDue) {
            $upcomingDues[] = $totalDue - $paidAmt;
            if (count($upcomingDues) === 1) $nextDue = $totalDue;
        }
    }
    $balanceAndNextDue[$l['id']] = ['balance' => $balance, 'next_due' => $nextDue, 'upcoming_dues' => $upcomingDues];
}
$myPayments = $paymentModel->getPaymentsByClientId($client_id);
$scheduledPayments = $loanModel->getScheduledPaymentsByClientId($client_id, 20);
$receiptError = $_SESSION['receipt_error'] ?? '';
if (isset($_SESSION['receipt_error'])) unset($_SESSION['receipt_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Client Portal</title>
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
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="loans.php">My Loans</a>
                <a class="nav-link active" href="payments.php">Payments</a>
                <a class="nav-link" href="profile.php">Profile</a>
            </div>
            <div class="navbar-nav ms-auto">
                <span class="nav-link"><?php echo htmlspecialchars(getClientCode()); ?></span>
                <a class="nav-link" href="#" onclick="event.preventDefault(); swalConfirm('Are you sure you want to log out?').then(function(ok){ if(ok) location.href='logout.php'; }); return false;"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="page-header">
            <h1>Payments</h1>
        </div>

        <?php if ($receiptError): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($receiptError); ?></div>
        <?php endif; ?>
        <div id="alertMessage"></div>

        <?php if (!empty($disbursedLoans)): ?>
        <div class="card mb-4">
            <div class="card-header">Make a payment</div>
            <div class="card-body">
                <form id="payForm">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Select loan *</label>
                            <select name="loan_id" id="pay_loan_id" class="form-select" required>
                                <option value="">Choose loan</option>
                                <?php foreach ($disbursedLoans as $l):
                                    $bd = $balanceAndNextDue[$l['id']] ?? ['balance' => 0, 'next_due' => $l['monthly_payment'], 'upcoming_dues' => []];
                                    $upcomingJson = htmlspecialchars(json_encode($bd['upcoming_dues'] ?? []), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <option value="<?php echo $l['id']; ?>" data-balance="<?php echo number_format($bd['balance'], 2, '.', ''); ?>" data-next-due="<?php echo number_format($bd['next_due'], 2, '.', ''); ?>" data-monthly="<?php echo number_format($l['monthly_payment'], 2, '.', ''); ?>" data-upcoming-dues="<?php echo $upcomingJson; ?>"><?php echo htmlspecialchars($l['loan_number']); ?> – <?php echo formatCurrency($l['monthly_payment']); ?>/mo</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Amount (partial or full) *</label>
                            <input type="number" name="amount" id="pay_amount" class="form-control" required min="0.01" step="0.01" placeholder="Amount">
                            <small class="text-muted">You can pay any amount up to the balance due. Use the buttons to pay the next due, next 2 or 3 installments, or full balance; or enter a partial amount (minimum PHP 0.01).</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Payment method</label>
                            <select name="payment_method" class="form-select">
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="mobile_money">Mobile money</option>
                                <option value="check">Check</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end gap-1 flex-wrap">
                            <div class="btn-group flex-wrap" role="group">
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="payNextDueBtn" title="Fill amount with next installment due">Next due</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="payNext2Btn" title="Pay next 2 installments">Next 2</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="payNext3Btn" title="Pay next 3 installments">Next 3</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="payFullBalanceBtn" title="Pay full balance due">Full balance</button>
                            </div>
                            <button type="submit" class="btn btn-primary flex-grow-1">Submit</button>
                        </div>
                    </div>
                    <div id="loanSummary" class="mt-2 p-2 bg-light rounded small d-none">
                        <span id="summaryBalance">Balance due: —</span><br>
                        <span id="summaryNextDue">Next installment due: —</span>
                    </div>
                    <div class="mt-2">
                        <label class="form-label">Reference / notes (optional)</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Reference number or note">
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header"><i class="fas fa-calendar-check me-2"></i>Scheduled Payments</div>
            <div class="card-body p-0" style="max-height: 300px; overflow-y: auto;">
                <?php if (empty($scheduledPayments)): ?>
                    <p class="text-muted text-center py-5 mb-0">No scheduled payments. Your disbursed loan installments will appear here.</p>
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

        <div class="card">
            <div class="card-header">Payment history</div>
            <div class="card-body p-0">
                <?php if (empty($myPayments)): ?>
                    <p class="text-muted text-center py-5 mb-0">No payments recorded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-modern table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Receipt #</th>
                                    <th>Loan #</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myPayments as $p): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['receipt_number'] ?? $p['payment_number']); ?></td>
                                    <td><?php echo htmlspecialchars($p['loan_number']); ?></td>
                                    <td><?php echo formatCurrency($p['amount']); ?></td>
                                    <td><?php echo formatDate($p['payment_date']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $p['payment_method'] ?? 'cash')); ?></td>
                                    <td><a href="receipt.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"><i class="fas fa-receipt me-1"></i>Receipt</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../public/assets/js/popups.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        function formatPhp(n) {
            return 'PHP ' + parseFloat(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        var currentPayIdempotencyKey = null;
        function newIdempotencyKey() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return window.crypto.randomUUID();
            }
            return 'pay_' + Date.now() + '_' + Math.random().toString(16).slice(2);
        }
        function updateLoanSummary() {
            var opt = $('#pay_loan_id option:selected');
            var balance = opt.data('balance');
            var nextDue = opt.data('next-due');
            if (opt.val()) {
                $('#summaryBalance').text('Balance due: ' + formatPhp(balance));
                $('#summaryNextDue').text('Next installment due: ' + formatPhp(nextDue));
                $('#loanSummary').removeClass('d-none');
                $('#payNextDueBtn, #payNext2Btn, #payNext3Btn, #payFullBalanceBtn').prop('disabled', false);
            } else {
                $('#loanSummary').addClass('d-none');
                $('#payNextDueBtn, #payNext2Btn, #payNext3Btn, #payFullBalanceBtn').prop('disabled', true);
            }
        }
        $('#pay_loan_id').on('change', updateLoanSummary);
        updateLoanSummary();
        function setAmountFromUpcoming(count) {
            var opt = $('#pay_loan_id option:selected');
            if (!opt.val()) return;
            var raw = opt.attr('data-upcoming-dues');
            var arr = raw ? (typeof raw === 'string' ? JSON.parse(raw) : raw) : [];
            var sum = 0;
            for (var i = 0; i < count && i < arr.length; i++) sum += parseFloat(arr[i]) || 0;
            if (sum > 0) $('#pay_amount').val(sum.toFixed(2));
        }
        function setAmountToBalance() {
            var opt = $('#pay_loan_id option:selected');
            if (!opt.val()) return;
            var balance = parseFloat(opt.data('balance')) || 0;
            if (balance > 0) $('#pay_amount').val(balance.toFixed(2));
        }
        $('#payNextDueBtn').on('click', function() {
            var opt = $('#pay_loan_id option:selected');
            if (!opt.val()) return;
            var nextDue = opt.data('next-due');
            if (nextDue != null && nextDue > 0) $('#pay_amount').val(parseFloat(nextDue).toFixed(2));
        });
        $('#payNext2Btn').on('click', function() { setAmountFromUpcoming(2); });
        $('#payNext3Btn').on('click', function() { setAmountFromUpcoming(3); });
        $('#payFullBalanceBtn').on('click', function() { setAmountToBalance(); });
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
        $('#payForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to submit this payment?').then(function(ok) {
                if (!ok) return;
                if (!currentPayIdempotencyKey) currentPayIdempotencyKey = newIdempotencyKey();
                var $btn = $(self).find('button[type=submit]').prop('disabled', true);
                $.ajax({
                    url: 'make_payment.php',
                    type: 'POST',
                    data: {
                        loan_id: $(self).find('select[name=loan_id]').val(),
                        amount: $(self).find('input[name=amount]').val(),
                        payment_method: $(self).find('select[name=payment_method]').val(),
                        reference_number: $(self).find('input[name=reference_number]').val(),
                        idempotency_key: currentPayIdempotencyKey
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.success) {
                            currentPayIdempotencyKey = null;
                            swalSuccess(res.message).then(function() { location.reload(); });
                        } else {
                            swalError(res.message);
                        }
                    },
                    error: function() { swalError('Request failed.'); },
                    complete: function() { $btn.prop('disabled', false); }
                });
            });
        });
    </script>
</body>
</html>

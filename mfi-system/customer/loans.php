<?php
require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    redirectCustomer('index.php');
}
if (mustActivateAccount()) {
    redirectCustomer('activate.php');
}

require_once __DIR__ . '/../web_app/models/Loan.php';
require_once __DIR__ . '/../web_app/models/LoanProduct.php';
require_once __DIR__ . '/../web_app/models/Payment.php';

$database = new Database();
$db = $database->getConnection();
$loanModel = new Loan($db);
$loanProduct = new LoanProduct($db);
$paymentModel = new Payment($db);
$myLoans = $loanModel->getByClientId(getClientId());
$loanProducts = $loanProduct->getActiveForDropdown();
$eligibility = $loanModel->checkEligibility(getClientId());
$canApply = !empty($eligibility['eligible']);

// Total paid per loan (for "Nabayad" / "Kulang" columns)
$loanIds = array_column($myLoans, 'id');
$totalPaidByLoan = $paymentModel->getTotalPaidByLoanIds($loanIds);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Loans - Client Portal</title>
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
                <a class="nav-link active" href="loans.php">My Loans</a>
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
        <div class="page-header d-flex justify-content-between flex-wrap align-items-center">
            <h1>My Loans</h1>
            <button type="button" class="btn btn-primary" id="applyLoanBtn" data-bs-toggle="modal" data-bs-target="#applyModal" <?php echo $canApply ? '' : 'disabled'; ?>><i class="fas fa-plus me-1"></i>Apply for loan</button>
        </div>
        <?php if ($canApply): ?>
            <p class="text-success small mb-2"><i class="fas fa-check-circle me-1"></i>You are eligible to apply for a new loan.</p>
        <?php else: ?>
            <p class="text-warning small mb-2"><i class="fas fa-info-circle me-1"></i>You cannot apply right now: <?php echo htmlspecialchars($eligibility['reason'] ?? 'See office for details.'); ?></p>
        <?php endif; ?>

        <div id="alertMessage"></div>

        <p class="text-muted small mb-2"><strong>How balance is calculated:</strong> <em>Principal</em> is the amount you borrowed. <em>Total</em> is what you must repay in full (principal + interest). <em>Balance Due</em> = Total − Amount Paid. So if you borrowed 500,000 and Total is 620,000 (including interest), after paying 200,000 your balance is 420,000—not 300,000—because the 200,000 is applied against the full 620,000.</p>

        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($myLoans)): ?>
                    <p class="text-muted text-center py-5 mb-0">You have no loans. Click "Apply for loan" to submit an application.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-modern table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Loan #</th>
                                    <th>Principal</th>
                                    <th>Rate</th>
                                    <th>Term</th>
                                    <th>Monthly</th>
                                    <th>Total</th>
                                    <th>Amount Paid</th>
                                    <th>Balance Due</th>
                                    <th>Status</th>
                                    <th>Applied</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myLoans as $l):
                                    $total = (float)($l['total_amount'] ?? 0);
                                    $paid = $totalPaidByLoan[(int)$l['id']] ?? 0;
                                    $balance = max(0, $total - $paid);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($l['loan_number']); ?></td>
                                    <td><?php echo formatCurrency($l['principal_amount']); ?></td>
                                    <td><?php echo $l['interest_rate']; ?>%</td>
                                    <td><?php echo $l['term_months']; ?> mo</td>
                                    <td><?php echo formatCurrency($l['monthly_payment']); ?></td>
                                    <td><?php echo formatCurrency($total); ?></td>
                                    <td><?php echo formatCurrency($paid); ?></td>
                                    <td><strong class="text-<?php echo $balance > 0 ? 'danger' : 'success'; ?>"><?php echo formatCurrency($balance); ?></strong></td>
                                    <td><span class="badge bg-<?php echo $l['status'] === 'disbursed' ? 'success' : ($l['status'] === 'pending' ? 'warning' : ($l['status'] === 'rejected' ? 'danger' : ($l['status'] === 'completed' ? 'primary' : 'secondary'))); ?>"><?php echo ucfirst($l['status']); ?></span></td>
                                    <td><?php echo formatDate($l['application_date']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="applyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Apply for a loan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="applyForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Loan Product *</label>
                            <select name="product_id" id="product_id" class="form-select" required>
                                <option value="">— Select a product —</option>
                                <?php foreach ($loanProducts as $p): ?>
                                <option value="<?php echo (int)$p['id']; ?>"
                                    data-rate="<?php echo htmlspecialchars($p['interest_rate']); ?>"
                                    data-term="<?php echo (int)$p['default_term_months']; ?>"
                                    data-min="<?php echo (float)$p['min_amount']; ?>"
                                    data-max="<?php echo (float)$p['max_amount']; ?>">
                                    <?php echo htmlspecialchars($p['product_name'] . ' — ' . $p['interest_rate'] . '% / ' . $p['default_term_months'] . ' mo (PHP ' . number_format($p['min_amount']) . ' – ' . number_format($p['max_amount']) . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="text-muted small" id="productInfo">Select a product to see rate and limits.</p>
                        <div class="mb-3">
                            <label class="form-label">Amount (PHP) *</label>
                            <input type="number" name="principal_amount" id="principal_amount" class="form-control" required min="<?php echo MIN_LOAN_AMOUNT; ?>" max="<?php echo MAX_LOAN_AMOUNT; ?>" step="0.01" placeholder="e.g. 50000">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Term (months) *</label>
                            <input type="number" name="term_months" id="term_months" class="form-control" required min="1" max="60" value="12" placeholder="e.g. 12">
                        </div>
                        <input type="hidden" name="interest_rate" id="interest_rate" value="<?php echo DEFAULT_INTEREST_RATE; ?>">
                        <div class="mb-3">
                            <label class="form-label">Purpose (optional)</label>
                            <textarea name="purpose" class="form-control" rows="2" placeholder="e.g. Business capital"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" id="applyModalCancelBtn">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../public/assets/js/popups.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        $('#applyModalCancelBtn').on('click', function() {
            swalConfirm('Are you sure you want to cancel? Your application will not be submitted.').then(function(ok) {
                if (ok) $('#applyModal').modal('hide');
            });
        });
        $('#product_id').on('change', function() {
            var opt = $(this).find('option:selected');
            if (opt.val()) {
                var rate = opt.data('rate'), term = opt.data('term'), min = opt.data('min'), max = opt.data('max');
                $('#interest_rate').val(rate);
                $('#term_months').val(term);
                $('#principal_amount').attr('min', min).attr('max', max);
                $('#productInfo').text('Interest rate: ' + rate + '% per annum. Min: ' + min.toLocaleString() + ', Max: ' + max.toLocaleString() + '.');
            } else {
                $('#productInfo').text('Select a product to see rate and limits.');
            }
        });

        $('#applyForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to submit this loan application?').then(function(ok) {
                if (!ok) return;
                var $btn = $(self).find('button[type=submit]').prop('disabled', true);
                $.ajax({
                    url: 'apply_loan.php',
                    type: 'POST',
                    data: {
                        product_id: $('#product_id').val(),
                        interest_rate: $('#interest_rate').val(),
                        principal_amount: $('input[name=principal_amount]').val(),
                        term_months: $('input[name=term_months]').val(),
                        purpose: $('textarea[name=purpose]').val()
                    },
                    dataType: 'json',
                    success: function(res) {
                        if (res.success) {
                            swalSuccess(res.message).then(function() { $('#applyModal').modal('hide'); location.reload(); });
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

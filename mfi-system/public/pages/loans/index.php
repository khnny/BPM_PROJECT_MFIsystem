<?php
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/models/Client.php';
require_once __DIR__ . '/../../../web_app/models/Loan.php';
require_once __DIR__ . '/../../../web_app/models/LoanProduct.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Loans';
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
                        <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-money-check-alt me-2"></i>Loans</a></li>
                        <li class="nav-item"><a class="nav-link" href="../payments/index.php"><i class="fas fa-hand-holding-usd me-2"></i>Payments</a></li>
                        <?php if (canAccessReports()): ?><li class="nav-item"><a class="nav-link" href="../reports/index.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li><?php endif; ?>
                        <?php if (canManageUsers()): ?><li class="nav-item"><a class="nav-link" href="../users/index.php"><i class="fas fa-user-cog me-2"></i>Users</a></li><?php endif; ?>
                        <li class="nav-item"><a class="nav-link" href="../profile/index.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="page-header d-flex justify-content-between flex-wrap align-items-center">
                    <h1><?php echo $pageTitle; ?></h1>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#loanModal">
                        <i class="fas fa-plus me-1"></i> New Loan
                    </button>
                </div>

                <form method="GET" class="row mb-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo ($_GET['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo ($_GET['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="disbursed" <?php echo ($_GET['status'] ?? '') === 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary" type="submit">Search</button>
                    </div>
                </form>

                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                    <table class="table table-modern table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Loan #</th>
                                <th>Client</th>
                                <th>Principal</th>
                                <th>Rate</th>
                                <th>Term</th>
                                <th>Monthly</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $database = new Database();
                            $db = $database->getConnection();
                            $loan = new Loan($db);
                            $client = new Client($db);
                            $loanProduct = new LoanProduct($db);
                            $search = $_GET['search'] ?? '';
                            $status = $_GET['status'] ?? '';
                            $loans = $loan->getAll($search, $status, 1, 50, getCreatedByFilter());
                            $clients = $client->getActiveClients(getCreatedByFilter());
                            $loanProducts = $loanProduct->getActiveForDropdown();
                            if (empty($loans)):
                            ?>
                            <tr><td colspan="8" class="text-center text-muted">No loans found</td></tr>
                            <?php else: ?>
                            <?php foreach ($loans as $l): ?>
                            <tr>
                                <td><?php echo $l['loan_number']; ?></td>
                                <td><?php echo htmlspecialchars($l['first_name'].' '.$l['last_name']); ?></td>
                                <td><?php echo formatCurrency($l['principal_amount']); ?></td>
                                <td><?php echo $l['interest_rate']; ?>%</td>
                                <td><?php echo $l['term_months']; ?> mo</td>
                                <td><?php echo formatCurrency($l['monthly_payment']); ?></td>
                                <td><span class="badge bg-<?php echo $l['status']=='pending'?'warning':($l['status']=='approved'?'info':($l['status']=='disbursed'?'success':($l['status']=='completed'?'primary':'secondary'))); ?>"><?php echo ucfirst($l['status']); ?></span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="openLoanDetails(<?php echo $l['id']; ?>, '<?php echo htmlspecialchars(addslashes($l['loan_number'])); ?>', '<?php echo htmlspecialchars(addslashes($l['first_name'].' '.$l['last_name'])); ?>')" title="Details &amp; Collateral"><i class="fas fa-list"></i></button>
                                    <?php if (canApproveLoans()): ?>
                                    <?php if ($l['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="approveLoan(<?php echo $l['id']; ?>)"><i class="fas fa-check"></i></button>
                                    <button class="btn btn-sm btn-danger" onclick="rejectLoan(<?php echo $l['id']; ?>)"><i class="fas fa-times"></i></button>
                                    <?php elseif ($l['status'] === 'approved'): ?>
                                    <button class="btn btn-sm btn-primary" onclick="disburseLoan(<?php echo $l['id']; ?>)"><i class="fas fa-hand-holding-usd"></i></button>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($l['status'] === 'disbursed'): ?>
                                    <button class="btn btn-sm btn-info text-white" onclick="makePayment(<?php echo $l['id']; ?>)"><i class="fas fa-dollar-sign"></i></button>
                                    <?php endif; ?>
                                </td>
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

    <div class="modal fade" id="loanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">New Loan Application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="loanForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Client *</label>
                            <select name="client_id" id="loanForm_client_id" class="form-select" required>
                                <option value="">Select Client</option>
                                <?php foreach ($clients as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $c['client_code'].' - '.$c['first_name'].' '.$c['last_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div id="loanEligibilityWarning" class="alert alert-warning mt-2 small mb-0 d-none" role="alert"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Loan Product</label>
                            <select name="product_id" id="product_id" class="form-select">
                                <option value="">— Select product (optional) —</option>
                                <?php foreach ($loanProducts as $p): ?>
                                <option value="<?php echo (int)$p['id']; ?>"
                                    data-rate="<?php echo htmlspecialchars($p['interest_rate']); ?>"
                                    data-term="<?php echo (int)$p['default_term_months']; ?>"
                                    data-min="<?php echo (float)$p['min_amount']; ?>"
                                    data-max="<?php echo (float)$p['max_amount']; ?>">
                                    <?php echo htmlspecialchars($p['product_name'] . ' (' . $p['interest_rate'] . '% / ' . $p['default_term_months'] . ' mo)'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Selecting a product will fill rate and term.</small>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Principal Amount *</label>
                                <input type="number" name="principal_amount" id="principal_amount" class="form-control" required min="1000" step="0.01">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Interest Rate (%)</label>
                                <input type="number" name="interest_rate" id="interest_rate" class="form-control" value="10" step="0.1">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Term (Months) *</label>
                            <input type="number" name="term_months" id="term_months" class="form-control" required value="12" min="1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Purpose</label>
                            <input type="text" name="purpose" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="loanDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Loan details — <span id="detail_loan_number"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3"><span id="detail_client_name"></span></p>
                    <h6 class="border-bottom pb-2 mb-2">Collateral</h6>
                    <div id="collateralList" class="mb-3">
                        <p class="text-muted small">Loading…</p>
                    </div>
                    <form id="collateralForm" class="border rounded p-3 bg-light">
                        <input type="hidden" name="loan_id" id="collateral_loan_id">
                        <h6 class="mb-2">Add collateral</h6>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small">Description *</label>
                                <input type="text" name="description" class="form-control form-control-sm" required placeholder="e.g. Land title">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Type</label>
                                <input type="text" name="collateral_type" class="form-control form-control-sm" placeholder="e.g. Real estate">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small">Estimated value (PHP)</label>
                                <input type="number" name="estimated_value" class="form-control form-control-sm" step="0.01" min="0" placeholder="Optional">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Notes</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary">Add</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="paymentForm">
                    <input type="hidden" name="loan_id" id="payment_loan_id">
                    <input type="hidden" name="idempotency_key" id="payment_idempotency_key">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Amount (partial or full) *</label>
                            <input type="number" name="amount" class="form-control" required min="0.01" step="0.01">
                            <small class="text-muted">Client can pay any amount up to the balance due; partial payments are applied to installments (oldest first).</small>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Date</label>
                                <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Method</label>
                                <select name="payment_method" class="form-select">
                                    <option value="cash">Cash</option>
                                    <option value="check">Check</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/popups.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        $('#product_id').on('change', function() {
            var opt = $(this).find('option:selected');
            if (opt.val()) {
                $('#interest_rate').val(opt.data('rate'));
                $('#term_months').val(opt.data('term'));
                var min = opt.data('min'), max = opt.data('max');
                $('#principal_amount').attr('min', min);
                if (max > 0) $('#principal_amount').attr('max', max);
            }
        });

        function checkClientEligibility() {
            var cid = $('#loanForm_client_id').val();
            var $w = $('#loanEligibilityWarning');
            if (!cid) { $w.addClass('d-none').text(''); return; }
            var params = { action: 'get_eligibility', client_id: cid };
            var principal = $('#principal_amount').val();
            var term = $('#term_months').val();
            var rate = $('#interest_rate').val();
            if (principal) params.principal_amount = principal;
            if (term) params.term_months = term;
            if (rate) params.interest_rate = rate;
            $.get('../../../web_app/models/Loan.php', params, function(r) {
                if (r && r.eligible === false && r.reason) {
                    $w.removeClass('d-none').text(r.reason);
                } else {
                    $w.addClass('d-none').text('');
                }
            }, 'json').fail(function() { $w.addClass('d-none').text(''); });
        }
        $('#loanForm_client_id').on('change', checkClientEligibility);
        $('#principal_amount, #term_months, #interest_rate').on('change keyup', checkClientEligibility);
        $('#loanModal').on('show.bs.modal', function() { checkClientEligibility(); });

        $('#loanForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to create this loan application?').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Loan.php',
                    type: 'POST',
                    data: $(self).serialize() + '&action=create',
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.message) swalAlert(response.message);
                        if (response && response.success) location.reload();
                    },
                    error: function(xhr) {
                        var msg = 'Request failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        else if (xhr.responseText && xhr.responseText.length < 200) msg = xhr.responseText;
                        swalError(msg);
                    }
                });
            });
        });

        $('#paymentForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to record this payment?').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Payment.php',
                    type: 'POST',
                    data: $(self).serialize() + '&action=create',
                    dataType: 'json',
                    success: function(response) {
                        swalAlert(response.message).then(function() {
                            if (response.success) location.reload();
                        });
                    }
                });
            });
        });

        function approveLoan(id) {
            swalConfirm('Are you sure you want to approve this loan?').then(function(ok) {
                if (!ok) return;
                $.ajax({ url: '../../../web_app/models/Loan.php', type: 'POST', data: { action: 'approve', id: id },
                    success: function(r) { swalAlert(r.message).then(function() { if(r.success) location.reload(); }); } });
            });
        }
        function rejectLoan(id) {
            Swal.fire({ title: 'Reject loan', text: 'Reason for rejection (optional):', input: 'textarea', inputPlaceholder: 'Optional reason...', showCancelButton: true, confirmButtonText: 'Reject', cancelButtonText: 'Cancel' }).then(function(r) {
                if (!r.isConfirmed) return;
                var notes = (r.value && r.value.trim()) ? r.value.trim() : '';
                $.ajax({ url: '../../../web_app/models/Loan.php', type: 'POST', data: { action: 'reject', id: id, notes: notes },
                    success: function(res) { swalAlert(res.message).then(function() { if(res.success) location.reload(); }); } });
            });
        }
        function disburseLoan(id) {
            swalConfirm('Are you sure you want to disburse this loan?').then(function(ok) {
                if (!ok) return;
                $.ajax({ url: '../../../web_app/models/Loan.php', type: 'POST', data: { action: 'disburse', id: id },
                    success: function(r) { swalAlert(r.message).then(function() { if(r.success) location.reload(); }); } });
            });
        }
        function makePayment(loanId) {
            $('#payment_loan_id').val(loanId);
            var key = (window.crypto && typeof window.crypto.randomUUID === 'function')
                ? window.crypto.randomUUID()
                : ('pay_' + Date.now() + '_' + Math.random().toString(16).slice(2));
            $('#payment_idempotency_key').val(key);
            $('#paymentModal').modal('show');
        }

        function openLoanDetails(loanId, loanNumber, clientName) {
            $('#collateral_loan_id').val(loanId);
            $('#detail_loan_number').text(loanNumber);
            $('#detail_client_name').text(clientName);
            $('#collateralList').html('<p class="text-muted small">Loading…</p>');
            $('#loanDetailsModal').modal('show');
            loadCollateral(loanId);
        }

        function loadCollateral(loanId) {
            $.get('../../../web_app/models/Collateral.php', { action: 'get', loan_id: loanId }, function(r) {
                if (r.success && r.collateral && r.collateral.length > 0) {
                    var html = '<div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Description</th><th>Type</th><th>Est. value</th><th>Notes</th><th></th></tr></thead><tbody>';
                    r.collateral.forEach(function(c) {
                        var val = c.estimated_value != null ? 'PHP ' + parseFloat(c.estimated_value).toLocaleString('en-PH', { minimumFractionDigits: 2 }) : '—';
                        html += '<tr><td>' + escapeHtml(c.description) + '</td><td>' + escapeHtml(c.collateral_type || '—') + '</td><td>' + val + '</td><td>' + escapeHtml((c.notes || '—').substring(0, 40)) + '</td><td><button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteCollateral(' + c.id + ', ' + loanId + ')"><i class="fas fa-trash"></i></button></td></tr>';
                    });
                    html += '</tbody></table></div>';
                    $('#collateralList').html(html);
                } else {
                    $('#collateralList').html('<p class="text-muted small">No collateral recorded. Add one below.</p>');
                }
            }, 'json').fail(function() {
                $('#collateralList').html('<p class="text-danger small">Failed to load collateral.</p>');
            });
        }

        function escapeHtml(s) {
            if (!s) return '';
            var div = document.createElement('div');
            div.textContent = s;
            return div.innerHTML;
        }

        function deleteCollateral(id, loanId) {
            swalConfirm('Are you sure you want to remove this collateral?').then(function(ok) {
                if (!ok) return;
                $.post('../../../web_app/models/Collateral.php', { action: 'delete', id: id }, function(r) {
                    swalAlert(r.message).then(function() { if (r.success) loadCollateral(loanId); });
                }, 'json');
            });
        }

        $('#collateralForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            var loanId = $('#collateral_loan_id').val();
            swalConfirm('Are you sure you want to add this collateral?').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Collateral.php',
                    type: 'POST',
                    data: $(self).serialize() + '&action=create',
                    dataType: 'json',
                    success: function(r) {
                        swalAlert(r.message).then(function() {
                            if (r.success) {
                                $('#collateralForm')[0].reset();
                                $('#collateral_loan_id').val(loanId);
                                loadCollateral(loanId);
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>

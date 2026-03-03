<?php
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/models/Client.php';
require_once __DIR__ . '/../../../web_app/models/Group.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Clients';
$currentPage = 'clients';

$database = new Database();
$db = $database->getConnection();
$client = new Client($db);
$groupModel = new Group($db);
$groupsForDropdown = $groupModel->getActiveForDropdown();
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
                        <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-users me-2"></i>Clients</a></li>
                        <li class="nav-item"><a class="nav-link" href="../groups/index.php"><i class="fas fa-users-cog me-2"></i>Groups</a></li>
                        <li class="nav-item"><a class="nav-link" href="../loans/index.php"><i class="fas fa-money-check-alt me-2"></i>Loans</a></li>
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
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#clientModal">
                        <i class="fas fa-plus me-1"></i> Add Client
                    </button>
                </div>

                <form method="GET" class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" placeholder="Search clients..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                            <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </form>

                <?php if (canApproveLoans()): $pendingList = $client->getPending(50); if (!empty($pendingList)): ?>
                <div class="card mb-3 border-warning">
                    <div class="card-header bg-warning bg-opacity-25">
                        <h5 class="mb-0"><i class="fas fa-clock me-1"></i> Pending registrations (<?php echo count($pendingList); ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingList as $p): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($p['client_code']); ?></td>
                                        <td><?php echo htmlspecialchars($p['first_name'].' '.$p['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($p['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($p['email'] ?? '-'); ?></td>
                                        <td><?php echo !empty($p['created_at']) ? date('M j, Y', strtotime($p['created_at'])) : '-'; ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-success me-1" onclick="approveClient(<?php echo (int)$p['id']; ?>)"><i class="fas fa-check"></i> Approve</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectClient(<?php echo (int)$p['id']; ?>)"><i class="fas fa-times"></i> Reject</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; endif; ?>

                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                    <table class="table table-modern table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Group</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Occupation</th>
                                <th>Status</th>
                                <th>Portal</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $search = $_GET['search'] ?? '';
                            $clients = $client->getAll($search, 1, 50, getCreatedByFilter());
                            if (empty($clients)):
                            ?>
                            <tr><td colspan="9" class="text-center text-muted">No clients found</td></tr>
                            <?php else: ?>
                            <?php foreach ($clients as $c): ?>
                            <?php $portalActivated = !isset($c['must_change_password']) || (int)$c['must_change_password'] === 0; ?>
                            <tr>
                                <td><?php echo $c['client_code']; ?></td>
                                <td><?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['group_name'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($c['phone']); ?></td>
                                <td><?php echo htmlspecialchars($c['email'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($c['occupation'] ?? '-'); ?></td>
                                <td><span class="badge bg-<?php echo $c['status']=='active'?'success':($c['status']=='inactive'?'warning':'danger'); ?>"><?php echo ucfirst($c['status']); ?></span></td>
                                <td><span class="badge bg-<?php echo $portalActivated ? 'success' : 'secondary'; ?>"><?php echo $portalActivated ? 'Activated' : 'Not activated'; ?></span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editClient(<?php echo $c['id']; ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteClient(<?php echo $c['id']; ?>)"><i class="fas fa-trash"></i></button>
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

    <div class="modal fade" id="clientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="clientForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input type="text" name="phone" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Occupation</label>
                                <input type="text" name="occupation" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Employer</label>
                                <input type="text" name="employer" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Monthly Income *</label>
                            <input type="number" name="monthly_income" class="form-control" step="0.01" min="0.01" required>
                            <small class="text-muted">Required for loan eligibility (max loan based on income).</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group (solidarity circle)</label>
                            <select name="group_id" class="form-select">
                                <option value="">— None —</option>
                                <?php foreach ($groupsForDropdown as $g): ?>
                                <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['group_code'] . ' - ' . $g['group_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <hr class="my-2">
                        <h6 class="mb-2">Emergency &amp; household</h6>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Emergency contact name</label>
                                <input type="text" name="emergency_contact_name" class="form-control" placeholder="Full name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Emergency contact phone</label>
                                <input type="text" name="emergency_contact_phone" class="form-control" placeholder="Phone">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Dependents count</label>
                            <input type="number" name="dependents_count" class="form-control" min="0" value="0" placeholder="0">
                        </div>
                        <hr class="my-2">
                        <h6 class="mb-2">Client portal, photo &amp; ID</h6>
                        <p class="small text-muted mb-2">An <strong>activation key</strong> will be generated after save. Give the client their code and key so they can log in once and set their own password.</p>
                        <div class="mb-3">
                            <label class="form-label">Photo (optional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ID / Photo attachment *</label>
                            <input type="file" name="id_attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                            <small class="text-muted">Valid ID document or photo. JPG, PNG or PDF. Max 5MB. Required.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Client</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="activationModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Client created – give these details to the client</h5>
                    <button type="button" class="btn-close btn-close-white" id="activationModalCloseBtn" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">They will use these to log in to the <strong>client portal</strong> once. Then they must set their own password and complete their profile.</p>
                    <div class="mb-3 p-3 bg-light rounded">
                        <div class="mb-2">
                            <label class="form-label small text-muted mb-0">Username (client code)</label>
                            <div class="input-group">
                                <input type="text" class="form-control font-monospace" id="activation_client_code" readonly>
                                <button class="btn btn-outline-secondary" type="button" onclick="copyActivation('activation_client_code')"><i class="fas fa-copy"></i></button>
                            </div>
                        </div>
                        <div>
                            <label class="form-label small text-muted mb-0">Password (activation key – one-time use)</label>
                            <div class="input-group">
                                <input type="text" class="form-control font-monospace" id="activation_key" readonly>
                                <button class="btn btn-outline-secondary" type="button" onclick="copyActivation('activation_key')"><i class="fas fa-copy"></i></button>
                            </div>
                        </div>
                    </div>
                    <p class="small text-warning mb-0"><i class="fas fa-exclamation-triangle"></i> Save or copy this key now. It cannot be shown again.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="activationModalDoneBtn">Done</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editClientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editClientForm" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name *</label>
                                <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Phone *</label>
                                <input type="text" name="phone" id="edit_phone" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" id="edit_email" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Occupation</label>
                                <input type="text" name="occupation" id="edit_occupation" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Employer</label>
                                <input type="text" name="employer" id="edit_employer" class="form-control">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Monthly Income</label>
                                <input type="number" name="monthly_income" id="edit_monthly_income" class="form-control" step="0.01">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" id="edit_status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="blocked">Blocked</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group</label>
                            <select name="group_id" id="edit_group_id" class="form-select">
                                <option value="">— None —</option>
                                <?php foreach ($groupsForDropdown as $g): ?>
                                <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['group_code'] . ' - ' . $g['group_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <hr class="my-2">
                        <h6 class="mb-2">Emergency &amp; household</h6>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Emergency contact name</label>
                                <input type="text" name="emergency_contact_name" id="edit_emergency_contact_name" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Emergency contact phone</label>
                                <input type="text" name="emergency_contact_phone" id="edit_emergency_contact_phone" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Dependents count</label>
                            <input type="number" name="dependents_count" id="edit_dependents_count" class="form-control" min="0" value="0">
                        </div>
                        <hr class="my-2">
                        <h6 class="mb-2">Client portal, photo &amp; ID</h6>
                        <div class="mb-3">
                            <label class="form-label">New portal password (optional)</label>
                            <input type="text" name="portal_password" id="edit_portal_password" class="form-control" placeholder="Leave blank to keep current">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Photo (optional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                        </div>
                        <div class="mb-3" id="editIdAttachmentWrap">
                            <label class="form-label">Replace ID attachment <span id="editIdRequiredNote" class="text-danger">(required if not yet provided)</span></label>
                            <input type="file" name="id_attachment" id="edit_id_attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-muted">JPG, PNG or PDF. Leave blank to keep current. Required if client has no ID on file.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Client</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/popups.js"></script>
    <script>
        $('#clientForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to add this client?').then(function(ok) {
                if (!ok) return;
                var fd = new FormData(self);
                fd.append('action', 'create');
                $.ajax({
                    url: '../../../web_app/models/Client.php',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.message && !response.activation_key) swalAlert(response.message);
                        if (response && response.success) {
                        if (response.activation_key && response.client_code) {
                            $('#clientModal').modal('hide');
                            $('#activationModal .modal-title').text('Client created – give these details to the client');
                            $('#activation_client_code').val(response.client_code);
                            $('#activation_key').val(response.activation_key);
                            $('#activationModal').modal('show');
                        } else {
                            location.reload();
                        }
                    }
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

        function closeActivationModalIfConfirmed() {
            swalConfirm('Have you finished saving or copying the activation details for the client? This cannot be shown again.').then(function(ok) {
                if (ok) { $('#activationModal').modal('hide'); location.reload(); }
            });
        }
        $('#activationModalCloseBtn').on('click', closeActivationModalIfConfirmed);
        $('#activationModalDoneBtn').on('click', closeActivationModalIfConfirmed);

        function editClient(id) {
            $.get('../../../web_app/models/Client.php', { action: 'get', id: id }, function(r) {
                if (!r || !r.success || !r.client) { swalError('Could not load client'); return; }
                var c = r.client;
                $('#edit_id').val(c.id);
                $('#edit_first_name').val(c.first_name || '');
                $('#edit_last_name').val(c.last_name || '');
                $('#edit_phone').val(c.phone || '');
                $('#edit_email').val(c.email || '');
                $('#edit_address').val(c.address || '');
                $('#edit_occupation').val(c.occupation || '');
                $('#edit_employer').val(c.employer || '');
                $('#edit_monthly_income').val(c.monthly_income != null ? c.monthly_income : '');
                $('#edit_status').val(c.status || 'active');
                $('#edit_group_id').val(c.group_id || '');
                $('#edit_emergency_contact_name').val(c.emergency_contact_name || '');
                $('#edit_emergency_contact_phone').val(c.emergency_contact_phone || '');
                $('#edit_dependents_count').val(c.dependents_count != null ? c.dependents_count : 0);
                $('#edit_portal_password').val('');
                var hasId = !!(c.id_attachment_path && c.id_attachment_path.trim() !== '');
                $('#edit_id_attachment').prop('required', !hasId);
                $('#editIdRequiredNote').toggle(!hasId);
                $('#editClientModal').modal('show');
            }, 'json');
        }

        $('#editClientForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to update this client?').then(function(ok) {
                if (!ok) return;
                var fd = new FormData(self);
                fd.append('action', 'update');
                $.ajax({
                    url: '../../../web_app/models/Client.php',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.message) swalAlert(response.message);
                        if (response && response.success) { $('#editClientModal').modal('hide'); location.reload(); }
                    },
                    error: function(xhr) {
                        var msg = 'Request failed.';
                        if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                        swalError(msg);
                    }
                });
            });
        });

        function copyActivation(id) {
            var el = document.getElementById(id);
            el.select();
            el.setSelectionRange(0, 99999);
            navigator.clipboard && navigator.clipboard.writeText(el.value);
        }

        function deleteClient(id) {
            swalConfirm('Are you sure you want to delete this client? This cannot be undone.').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Client.php',
                    type: 'POST',
                    data: { action: 'delete', id: id },
                    dataType: 'json',
                    success: function(response) {
                        swalAlert(response.message).then(function() {
                            if (response.success) location.reload();
                        });
                    }
                });
            });
        }

        function approveClient(id) {
            swalConfirm('Approve this registration? An activation key will be generated. Give the client their code and key to sign in.').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Client.php',
                    type: 'POST',
                    data: { action: 'approve_client', id: id },
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.success && response.client_code && response.activation_key) {
                            $('#activation_client_code').val(response.client_code);
                            $('#activation_key').val(response.activation_key);
                            $('#activationModal .modal-title').text('Client approved – give these details to the client');
                            $('#activationModal').modal('show');
                        } else {
                            swalAlert(response && response.message ? response.message : 'Done').then(function() { location.reload(); });
                        }
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Request failed';
                        swalError(msg);
                    }
                });
            });
        }

        function rejectClient(id) {
            swalConfirm('Reject this registration? The client will not be able to sign in.').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Client.php',
                    type: 'POST',
                    data: { action: 'reject_client', id: id },
                    dataType: 'json',
                    success: function(response) {
                        swalAlert(response && response.message ? response.message : 'Rejected').then(function() {
                            if (response && response.success) location.reload();
                        });
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Request failed';
                        swalError(msg);
                    }
                });
            });
        }
    </script>
</body>
</html>

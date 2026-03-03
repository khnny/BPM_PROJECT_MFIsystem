<?php
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/models/Group.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'Groups';
$currentPage = 'groups';

$database = new Database();
$db = $database->getConnection();
$groupModel = new Group($db);
$groups = $groupModel->getAll(null);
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
                        <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-users-cog me-2"></i>Groups</a></li>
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
                    <?php if (canManageGroups()): ?>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#groupModal">
                        <i class="fas fa-plus me-1"></i> Add Group
                    </button>
                    <?php endif; ?>
                </div>

                <div id="alertMessage"></div>

                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-modern table-striped table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Group name</th>
                                        <th>Description</th>
                                        <th>Members</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($groups)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-5">No groups yet. Click "Add Group" to create a solidarity circle.</td></tr>
                                    <?php else: ?>
                                    <?php foreach ($groups as $g): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($g['group_code']); ?></td>
                                        <td><?php echo htmlspecialchars($g['group_name']); ?></td>
                                        <td><?php echo htmlspecialchars($g['description'] ?? '-'); ?></td>
                                        <td><?php echo (int)($g['member_count'] ?? 0); ?></td>
                                        <td><span class="badge bg-<?php echo ($g['status'] ?? '') === 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($g['status'] ?? 'active'); ?></span></td>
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

    <div class="modal fade" id="groupModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Group (Solidarity Circle)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="groupForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Group name *</label>
                            <input type="text" name="group_name" class="form-control" required placeholder="e.g. Barangay 1 Circle">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description (optional)</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Group</button>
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
        $('#groupForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to save this group?').then(function(ok) {
                if (!ok) return;
                $.ajax({
                    url: '../../../web_app/models/Group.php',
                    type: 'POST',
                    data: $(self).serialize() + '&action=create',
                    dataType: 'json',
                    success: function(res) {
                        if (res.success) { swalSuccess(res.message).then(function() { $('#groupModal').modal('hide'); location.reload(); }); }
                        else { swalError(res.message); }
                    }
                });
            });
        });
    </script>
</body>
</html>
